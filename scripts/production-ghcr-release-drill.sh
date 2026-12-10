#!/usr/bin/env bash
set -Eeuo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")/.."
umask 077
sha="${1:?Usage: $0 RELEASE_SHA}"
[[ "$sha" =~ ^[a-f0-9]{40}$ ]]
release="$PWD/.production/releases/$sha"
(cd "$release" && sha256sum -c SHA256SUMS)
image=$(cat "$release/image")
[[ "$image" =~ ^ghcr\.io/rami-aouinti/shopware-bro-world@sha256:[a-f0-9]{64}$ ]]
[[ "$(docker image inspect -f '{{index .Config.Labels "org.opencontainers.image.revision"}}' "$image")" == "$sha" ]]
export BACKUP_ROOT="$PWD/backups/ghcr-drill-$(date -u +%Y%m%dT%H%M%SZ)"
bash scripts/production-backup.sh
mapfile -t snapshots < <(find "$BACKUP_ROOT" -maxdepth 1 -type d -name 'shopware-*')
[[ "${#snapshots[@]}" == 1 ]]
backup="${snapshots[0]}"
bash scripts/production-verify-backup.sh "$backup"
docker image inspect "$image" >/dev/null
available="$(awk '/MemAvailable:/ {print $2}' /proc/meminfo)"
swap_free="$(awk '/SwapFree:/ {print $2}' /proc/meminfo)"
(( swap_free >= 1572864 )) || { echo "Insufficient free swap for isolated rehearsal." >&2; exit 1; }
(( available >= 1258291 )) || { echo "Insufficient available RAM; use a larger host." >&2; exit 1; }
mkdir -p .production
exec 9>.production/.runtime-drill.lock
flock -n 9
stage="$(mktemp -d "$PWD/.production/.runtime-drill-XXXXXX")"
name="broworld-runtime-drill-$(openssl rand -hex 6)"
volume="$name-db"
cleanup() {
  local rc=$?
  if (( rc != 0 )); then
    docker inspect -f 'Status={{.State.Status}} OOM={{.State.OOMKilled}} Exit={{.State.ExitCode}}' "$name" >&2 || true
    docker stats --no-stream "$name" >&2 || true
    echo "Rehearsal failed; check kernel cgroup OOM events. Live volumes were not mounted." >&2
  fi
  docker rm -fv "$name" >/dev/null 2>&1 || true
  docker volume rm "$volume" >/dev/null 2>&1 || true
  rm -rf -- "$stage"
  return "$rc"
}
trap cleanup EXIT
trap 'exit 130' INT
trap 'exit 143' TERM
paths=(.env .env.local config/jwt config/packages/bro_world_proxy.yaml config/packages/bro_world_workers.yaml public/media public/thumbnail public/theme public/sitemap files)
tar -xzf "$backup/runtime.tar.gz" --numeric-owner --same-permissions -C "$stage" "${paths[@]}"
# Use a private plugin copy: never let the drill modify the checkout.
cp -a "$release/runtime/custom/plugins" "$stage/plugins"
cp -a "$release/runtime/public/bundles" "$stage/bundles"
cp -a "$release/runtime/vendor/shopware/storefront/Resources/app/storefront/dist/storefront" "$stage/core-dist"
chown -R 33:33 "$stage/plugins" "$stage/bundles" "$stage/core-dist"
args=()
for p in "${paths[@]}"; do
  [[ -e "$stage/$p" && ! -L "$stage/$p" ]]
  args+=(--mount "type=bind,src=$stage/$p,dst=/var/www/html/$p")
done
sha256sum "$stage/.env" "$stage/.env.local" "$stage/config/packages/bro_world_proxy.yaml" > "$stage/config.sha256"
docker volume create "$volume" >/dev/null
docker run -d --name "$name" --network none --memory 768m --memory-swap 1536m --cpus 0.75 \
  -e XDEBUG_ENABLED=0 -e SHOP_DOMAIN=localhost -e SW_TASKS_ENABLED=0 -e SUPERVISOR_ENABLED=0 \
  --mount "type=volume,src=$volume,dst=/var/lib/mysql" \
  --mount "type=bind,src=$stage/plugins,dst=/var/www/html/custom/plugins" \
  --mount "type=bind,src=$stage/bundles,dst=/var/www/html/public/bundles" \
  --mount "type=bind,src=$stage/core-dist,dst=/var/www/html/vendor/shopware/storefront/Resources/app/storefront/dist/storefront" \
  "${args[@]}" "$image" >/dev/null
ready=0
for ((i=0;i<120;i++)); do
  if docker exec "$name" curl -fsS --max-time 5 http://127.0.0.1/admin >/dev/null 2>&1; then ready=1; break; fi
  if [[ "$(docker inspect -f '{{.State.Running}}' "$name")" != true ]]; then break; fi
  sleep 2
done
[[ "$ready" == 1 ]] || { docker inspect -f 'Status={{.State.Status}} OOM={{.State.OOMKilled}} Exit={{.State.ExitCode}}' "$name" >&2; echo "Isolated startup failed; no live data modified." >&2; exit 1; }
sha256sum --status -c "$stage/config.sha256"
docker exec "$name" php /var/www/html/bin/console --version
# Restore only into the isolated container's own MySQL database.
# Use DBAL credentials from its mounted backup environment without printing secrets.
docker exec -i "$name" sh -ec 'cat > /tmp/broworld-restore.php; chmod 600 /tmp/broworld-restore.php' < scripts/production-import-isolated.php
gzip -dc "$backup/database.sql.gz" | docker exec -i "$name" php /tmp/broworld-restore.php
docker exec "$name" rm -f /tmp/broworld-restore.php
docker exec -i -u www-data "$name" bash -s < scripts/production-release-lifecycle.sh
docker exec "$name" php /var/www/html/bin/console cache:clear --no-warmup
docker exec "$name" php /var/www/html/bin/console sales-channel:list
docker exec "$name" curl -fsS --max-time 30 -H 'Host: bro-world.shop' -H 'X-Forwarded-Proto: https' http://127.0.0.1/admin >/dev/null
# Media test: compare one actual nonempty file against the backup copy.
media="$(find "$stage/public/media" -type f -size +0c -print -quit)"
if [[ -n "$media" ]]; then
  relative="${media#"$stage/"}"
  expected="$(sha256sum "$media" | cut -d ' ' -f1)"
  actual="$(docker exec "$name" sha256sum "/var/www/html/$relative" | cut -d ' ' -f1)"
  [[ "$actual" == "$expected" ]]
  echo "Sample media checksum verified"
fi
docker exec "$name" sh -ec '
cd /var/www/html
test ! -e shopware.tar.zst
test -r public/index.php
test -r .env.local
test -d public/media
test -d files
curl -fsS http://127.0.0.1/admin >/dev/null
'
printf '%s\n' "$image" > "$release/drill-ok.tmp"
mv "$release/drill-ok.tmp" "$release/drill-ok"
echo "Candidate startup, isolated SQL restore and plugin/theme lifecycle passed. Live activation not performed."
