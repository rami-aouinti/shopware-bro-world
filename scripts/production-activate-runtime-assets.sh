#!/usr/bin/env bash
set -Eeuo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")/.."
umask 077
[[ "$(id -u)" == 0 && "${1:-}" == --maintenance-confirmed ]] || { echo "Root and confirmed maintenance window required" >&2; exit 1; }
unset COMPOSE_FILE COMPOSE_PROJECT_NAME
old=compose.yaml:compose.persistence.yaml
new=$old:compose.runtime-assets.yaml
grep -Fx "COMPOSE_FILE=$old" .env >/dev/null
[[ "$(grep -c '^COMPOSE_FILE=' .env)" == 1 ]]
exec 9>.production/.cutover.lock
flock -n 9
exec 8>.production/frontend/deploy.lock
flock -n 8
bash scripts/production-runtime-assets-preflight.sh
id=$(docker compose ps -q shopware)
[[ "$(docker inspect -f '{{.State.Health.Status}}' "$id")" == healthy ]]
image=$(docker inspect -f '{{.Image}}' "$id")
[[ "$image" == "$(docker image inspect -f '{{.Id}}' shopware-bro-world-persistence:6.7.2.2)" ]]
gateway=$(docker inspect -f '{{range .NetworkSettings.Networks}}{{println .Gateway}}{{end}}' "$id")
db=$(docker inspect -f '{{range .Mounts}}{{if eq .Destination "/var/lib/mysql"}}{{.Source}}{{end}}{{end}}' "$id")
[[ -n "$db" && -n "$gateway" ]]
stage=$(mktemp -d "$PWD/.production/runtime-cutover-XXXXXX")
cp -p .env "$stage/host.env"
printf '%s\n' "$id" > "$stage/original-container"
timers=(shopware-backup.timer shopware-messenger.timer shopware-scheduler.timer)
for timer in "${timers[@]}"; do systemctl is-active --quiet "$timer"; done
phase=before
cleanup() {
  local rc=$?
  if [[ "$phase" == before || "$phase" == success ]]; then
    systemctl start "${timers[@]}" || true
  else
    echo "Cutover interrupted. Timers remain stopped. Recovery metadata: $stage" >&2
  fi
  return "$rc"
}
trap cleanup EXIT
systemctl stop "${timers[@]}"
for i in {1..150}; do
  idle=true
  for svc in shopware-backup.service shopware-messenger.service shopware-scheduler.service; do
    [[ "$(systemctl show -p ActiveState --value "$svc")" == inactive ]] || idle=false
  done
  if $idle; then break; fi
  sleep 2
done
[[ "$idle" == true ]] || { echo "Services did not drain" >&2; exit 1; }
docker compose exec -T shopware bash -ec 'if pgrep -f "^php .*bin/console (messenger:consume|scheduled-task:run)" >/dev/null; then exit 1; fi'
bash scripts/production-backup.sh
# Keep the existing database volume and use only the already-installed image.
phase=switch
sed -i "s|^COMPOSE_FILE=.*|COMPOSE_FILE=$new|" .env
chmod 600 .env
docker compose up -d --no-deps --no-build --pull never --wait --wait-timeout 300 shopware
current=$(docker compose ps -q shopware)
[[ "$(docker inspect -f '{{.Image}}' "$current")" == "$image" ]]
[[ "$(docker inspect -f '{{range .Mounts}}{{if eq .Destination "/var/lib/mysql"}}{{.Source}}{{end}}{{end}}' "$current")" == "$db" ]]
[[ "$(docker inspect -f '{{range .NetworkSettings.Networks}}{{println .Gateway}}{{end}}' "$current")" == "$gateway" ]]
for path in /var/www/html/vendor/shopware/storefront/Resources/app/storefront/dist/storefront /var/www/html/config/packages/bro_world_workers.yaml; do
  docker inspect -f '{{range .Mounts}}{{println .Destination}}{{end}}' "$current" | grep -Fx "$path"
done
bash scripts/production-runtime-assets-preflight.sh
docker compose exec -T shopware php bin/console cache:clear
for path in /admin /; do
  status=$(curl --noproxy '*' -sS --max-time 30 -o /dev/null -w '%{http_code}' -H 'Host: bro-world.shop' -H 'X-Forwarded-Proto: https' "http://127.0.0.1:8190$path")
  echo "$path HTTP: $status"
  [[ "$status" == 200 ]]
done
touch "$stage/technical-ok"
phase=success
echo "Runtime cutover verified. Recovery metadata: $stage"
