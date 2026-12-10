#!/usr/bin/env bash
set -Eeuo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")/.."
umask 077
backup="$(realpath "${1:?Usage: bash scripts/production-runtime-drill.sh BACKUP_DIRECTORY}")"
image="shopware-bro-world-persistence:${SHOPWARE_VERSION:-6.7.2.2}"
bash scripts/production-verify-backup.sh "$backup"
docker image inspect "$image" >/dev/null
available="$(awk '/MemAvailable:/ {print $2}' /proc/meminfo)"
(( available >= 1258291 )) || { echo "Insufficient available RAM; use a larger host." >&2; exit 1; }
mkdir -p .production
exec 9>.production/.runtime-drill.lock
flock -n 9
stage="$(mktemp -d "$PWD/.production/.runtime-drill-XXXXXX")"
name="broworld-runtime-drill-$(openssl rand -hex 6)"
volume="$name-db"
cleanup() {
  docker rm -fv "$name" >/dev/null 2>&1 || true
  docker volume rm "$volume" >/dev/null 2>&1 || true
  rm -rf -- "$stage"
}
trap cleanup EXIT
trap 'exit 130' INT
trap 'exit 143' TERM
paths=(.env.local config/jwt config/packages/bro_world_proxy.yaml public/media public/thumbnail public/theme public/bundles public/sitemap files)
tar -xzf "$backup/runtime.tar.gz" --numeric-owner --same-permissions -C "$stage" "${paths[@]}"
# Use a private plugin copy: never let the drill modify the checkout.
cp -a custom/plugins "$stage/plugins"
args=()
for p in "${paths[@]}"; do
  [[ -e "$stage/$p" && ! -L "$stage/$p" ]]
  args+=(--mount "type=bind,src=$stage/$p,dst=/var/www/html/$p")
done
sha256sum "$stage/.env.local" "$stage/config/packages/bro_world_proxy.yaml" > "$stage/config.sha256"
docker volume create "$volume" >/dev/null
docker run -d --name "$name" --network none --memory 768m --memory-swap 768m --cpus 0.75 \
  -e XDEBUG_ENABLED=0 -e SHOP_DOMAIN=localhost -e SW_TASKS_ENABLED=0 -e SUPERVISOR_ENABLED=0 \
  --mount "type=volume,src=$volume,dst=/var/lib/mysql" \
  --mount "type=bind,src=$stage/plugins,dst=/var/www/html/custom/plugins" \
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
# This test deliberately uses the candidate image's own database.
# The SQL restore has a separate validated drill; full combined recovery is still pending.
docker exec "$name" sh -ec '
cd /var/www/html
test ! -e shopware.tar.zst
test -r public/index.php
test -r .env.local
test -d public/media
test -d files
curl -fsS http://127.0.0.1/admin >/dev/null
'
echo "Isolated runtime startup and config preservation verified. Combined database/application recovery not tested."
