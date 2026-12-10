#!/usr/bin/env bash
set -Eeuo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")/.."
umask 077
sha="${1:-}"
[[ "$(id -u)" == 0 && "$sha" =~ ^[a-f0-9]{40}$ && "${2:-}" == --maintenance-confirmed ]] || { echo "Usage (root): $0 SHA --maintenance-confirmed" >&2; exit 2; }
unset COMPOSE_FILE COMPOSE_PROJECT_NAME
base=compose.yaml:compose.persistence.yaml:compose.runtime-assets.yaml
release="$PWD/.production/releases/$sha"
exec 9>.production/.cutover.lock
flock -n 9
exec 8>.production/frontend/deploy.lock
flock -n 8
(cd "$release" && sha256sum -c SHA256SUMS)
image=$(cat "$release/image")
[[ "$image" =~ ^ghcr\.io/rami-aouinti/shopware-bro-world@sha256:[a-f0-9]{64}$ ]]
[[ "$(cat "$release/revision")" == "$sha" && "$(cat "$release/drill-ok")" == "$image" ]]
[[ "$(docker image inspect -f '{{index .Config.Labels "org.opencontainers.image.revision"}}' "$image")" == "$sha" ]]
# Stable release code is isolated in versioned mounts; only host infrastructure must match.
git merge-base --is-ancestor "$sha" HEAD
git diff --quiet "$sha" HEAD -- compose.yaml compose.persistence.yaml compose.runtime-assets.yaml infrastructure/mock-api/erp
git diff --quiet HEAD -- custom/plugins Dockerfile Dockerfile.runtime Dockerfile.persistence compose.yaml
[[ "$(grep -c '^COMPOSE_FILE=' .env)" == 1 ]]
old=$(sed -n 's/^COMPOSE_FILE=//p' .env)
[[ "$old" == "$base" || "$old" =~ ^"$base":\.production/releases/[a-f0-9]{40}/compose\.release\.yaml$ ]]
new="$base:.production/releases/$sha/compose.release.yaml"
[[ "$old" != "$new" ]] || { echo "Release already configured"; exit 1; }
id=$(docker compose ps -q shopware)
[[ "$(docker inspect -f '{{.State.Health.Status}}' "$id")" == healthy ]]
db=$(docker inspect -f '{{range .Mounts}}{{if eq .Destination "/var/lib/mysql"}}{{.Source}}{{end}}{{end}}' "$id")
gateway=$(docker inspect -f '{{range .NetworkSettings.Networks}}{{println .Gateway}}{{end}}' "$id")
[[ -n "$db" && -n "$gateway" ]]
mkdir -p .production/deployments
state=$(mktemp -d "$PWD/.production/deployments/$sha-XXXXXX")
cp -p .env "$state/host.env"
docker inspect -f '{{.Config.Image}} {{.Image}}' "$id" > "$state/previous-image"
printf '%s\n' "$sha" > "$state/revision"
printf '%s\n' "$image" > "$state/image"
# Dedicated Apache gate: operator must install it in the HTTPS vhost first.
# It must block all proxied paths, including admin/API, without blocking ACME.
gate=/var/www/vhosts/system/bro-world.shop/conf/bro_world_deploy_gate.conf
[[ -f "$gate" && ! -L "$gate" && ! -s "$gate" ]]
grep -Fx "Include $gate" /var/www/vhosts/system/bro-world.shop/conf/vhost_ssl.conf >/dev/null
apachectl configtest
timers=(shopware-backup.timer shopware-messenger.timer shopware-scheduler.timer)
for timer in "${timers[@]}"; do systemctl is-active --quiet "$timer"; done
phase=before
cleanup() {
  local rc=$?
  if [[ "$phase" == before || "$phase" == success ]]; then
    if ! truncate -s 0 "$gate" || ! apachectl configtest || ! systemctl reload apache2 || ! systemctl start "${timers[@]}"; then
      echo "Failed to reopen traffic or resume timers; inspect $state" >&2
      rc=1
    fi
  else
    echo "Activation interrupted. Keep traffic gated and timers stopped. Recovery metadata: $state" >&2
  fi
  return "$rc"
}
trap cleanup EXIT
trap 'exit 130' INT
trap 'exit 143' TERM
cat > "$gate" <<'GATE'
<LocationMatch "^/(?!\.well-known/acme-challenge/)">
    AuthMerging Off
    Require all denied
</LocationMatch>
GATE
apachectl configtest
systemctl reload apache2
# Wait for the old Apache workers to finish outstanding requests, within configured proxy timeout.
sleep 125
systemctl stop "${timers[@]}"
for i in {1..150}; do
  idle=true
  for svc in shopware-backup.service shopware-messenger.service shopware-scheduler.service; do
    [[ "$(systemctl show -p ActiveState --value "$svc")" == inactive ]] || idle=false
  done
  if $idle; then break; fi
  sleep 2
done
[[ "$idle" == true ]]
docker compose exec -T shopware bash -ec 'if pgrep -f "^php .*bin/console (messenger:consume|scheduled-task:run)" >/dev/null; then exit 1; fi'
BACKUP_ROOT="$state/backups" bash scripts/production-backup.sh
# Preserve the old bind-mounted application code separately, even if the checkout moves.
docker compose exec -T shopware tar -czf - -C /var/www/html custom/plugins vendor/shopware/storefront/Resources/app/storefront/dist/storefront > "$state/previous-code.tar.gz"
gzip -t "$state/previous-code.tar.gz"
docker compose exec -T erp-mock tar -czf - -C /data . > "$state/erp-mock.tar.gz"
gzip -t "$state/erp-mock.tar.gz"
(cd "$state" && sha256sum previous-code.tar.gz erp-mock.tar.gz > SHA256SUMS)
phase=switch
sed -i "s|^COMPOSE_FILE=.*|COMPOSE_FILE=$new|" .env
chmod 600 .env
docker compose config --quiet
docker compose up -d --no-deps --no-build --pull never --wait --wait-timeout 300 shopware
current=$(docker compose ps -q shopware)
[[ "$(docker inspect -f '{{.Image}}' "$current")" == "$(docker image inspect -f '{{.Id}}' "$image")" ]]
[[ "$(docker inspect -f '{{range .Mounts}}{{if eq .Destination "/var/lib/mysql"}}{{.Source}}{{end}}{{end}}' "$current")" == "$db" ]]
[[ "$(docker inspect -f '{{range .NetworkSettings.Networks}}{{println .Gateway}}{{end}}' "$current")" == "$gateway" ]]
for path in custom/plugins public/bundles vendor/shopware/storefront/Resources/app/storefront/dist/storefront; do
  actual=$(docker inspect -f '{{range .Mounts}}{{println .Source .Destination}}{{end}}' "$current" | awk -v target="/var/www/html/$path" '$2 == target {print $1}')
  [[ "$actual" == "$release/runtime/$path" ]]
done
docker compose exec -T -u www-data shopware bash -s < scripts/production-release-lifecycle.sh
for path in /admin /; do
  status=$(curl --noproxy '*' -sS --max-time 30 -o /dev/null -w '%{http_code}' -H 'Host: bro-world.shop' -H 'X-Forwarded-Proto: https' "http://127.0.0.1:8190$path")
  echo "$path HTTP: $status"
  [[ "$status" == 200 ]]
done
docker compose exec -T shopware php bin/console messenger:stats
touch "$state/technical-ok"
phase=success
echo "Release technical activation passed: $state"
