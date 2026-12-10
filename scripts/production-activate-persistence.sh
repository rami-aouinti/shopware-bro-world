#!/usr/bin/env bash
set -Eeuo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")/.."
umask 077
[[ "${1:-}" == --maintenance-confirmed ]] || { echo "Close all sessions and stop all external writers; pass --maintenance-confirmed only in a maintenance window." >&2; exit 1; }
[[ "$(id -u)" == 0 ]]
unset COMPOSE_FILE COMPOSE_PROJECT_NAME
exec 9>.production/.cutover.lock
flock -n 9
meta=.production/cutover
[[ -d "$meta" && ! -e "$meta/activation-started" ]]
id="$(docker compose -f compose.yaml ps -q shopware)"
[[ "$id" == "$(cat "$meta/original-container")" ]]
[[ "$(docker inspect -f '{{.State.Health.Status}}' "$id")" == healthy ]]
cmp -s .env "$meta/host.env"
docker image inspect shopware-bro-world-persistence:6.7.2.2 >/dev/null
# Require explicit operator assurance that no jobs or external writes are active.
systemctl stop shopware-backup.timer
trap 'systemctl start shopware-backup.timer || true' EXIT
[[ "$(systemctl show -p ActiveState --value shopware-backup.service)" == inactive ]]
stamp="$(date -u +%Y%m%dT%H%M%SZ)"
rollback="shopware-bro-world-local-rollback:$stamp"
stage="$(mktemp -d "$PWD/.production/.cutover-storage-XXXXXX")"
# Stop web and background schedulers, leaving MySQL available for the final dump.
# On any pre-switch failure, restart the original container.
phase=quiesce
failure() {
  code=$?
  trap - ERR
  if [[ "$phase" == quiesce ]]; then
    docker restart "$id" >/dev/null || true
  else
    echo "Cutover interrupted. Keep clients closed; follow docs/live-persistence-activation.md for rollback." >&2
  fi
  exit "$code"
}
trap failure ERR
touch "$meta/activation-started"
docker exec -u root "$id" sh -ec '
service apache2 stop
for svc in cron supervisor; do
  if service "$svc" status >/dev/null 2>&1; then service "$svc" stop; fi
done
'
# Use a dedicated backup directory to avoid selecting an unrelated snapshot.
export BACKUP_ROOT="$PWD/backups/cutover-$stamp"
bash scripts/production-backup.sh
mapfile -t snapshots < <(find "$BACKUP_ROOT" -maxdepth 1 -type d -name 'shopware-*')
[[ "${#snapshots[@]}" == 1 ]]
backup="${snapshots[0]}"
bash scripts/production-verify-backup.sh "$backup"
paths=(.env .env.local config/jwt config/packages/bro_world_proxy.yaml public/media public/thumbnail public/theme public/bundles public/sitemap files)
tar -xzf "$backup/runtime.tar.gz" --numeric-owner --same-permissions -C "$stage" "${paths[@]}"
for p in "${paths[@]}"; do [[ -e "$stage/$p" && ! -L "$stage/$p" ]]; done
printf '%s\n' "$backup" > "$stage/.source-backup"
docker stop --time 60 "$id" >/dev/null
# The rollback image contains private runtime configuration. NEVER push it.
docker commit "$id" "$rollback" >/dev/null
printf '%s\n' "$rollback" > "$meta/rollback-image"
printf 'services:\n  shopware:\n    image: %s\n' "$rollback" > "$meta/rollback.compose.yaml"
phase=switch
mv .production/storage ".production/storage-before-$stamp"
mv "$stage" .production/storage
docker compose -f compose.yaml -f compose.persistence.yaml config --quiet
printf '\nCOMPOSE_FILE=compose.yaml:compose.persistence.yaml\n' >> .env
chmod 600 .env
docker compose up -d --no-deps --no-build --pull never --wait --wait-timeout 300 shopware
new="$(docker compose ps -q shopware)"
[[ "$(docker inspect -f '{{.Image}}' "$new")" == "$(docker image inspect -f '{{.Id}}' shopware-bro-world-persistence:6.7.2.2)" ]]
[[ "$(docker inspect -f '{{range .NetworkSettings.Networks}}{{println .Gateway}}{{end}}' "$new")" == "$(cat "$meta/gateway")" ]]
docker compose exec -T shopware php bin/console --version
docker compose exec -T shopware php bin/console sales-channel:list
docker inspect "$new" --format '{{range .Mounts}}{{println .Destination .Type}}{{end}}'
touch "$meta/activation-technical-ok"
echo "Technical activation passed. Keep clients closed until browser login and storefront validation."
