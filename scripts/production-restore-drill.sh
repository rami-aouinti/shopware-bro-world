#!/usr/bin/env bash
set -Eeuo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")/.."
umask 077
backup="$(realpath "${1:?Usage: bash scripts/production-restore-drill.sh BACKUP_DIR mysql:VERSION}")"
image="${2:?Specify a matching MySQL image tag from the preflight}"
[[ "$image" =~ ^mysql:[0-9]+\.[0-9]+\.[0-9]+$ ]] || { echo "Use an explicit matching mysql:major.minor.patch tag" >&2; exit 1; }
bash scripts/production-verify-backup.sh "$backup"
available="$(awk '/MemAvailable:/ {print $2}' /proc/meminfo)"
(( available >= 1258291 )) || { echo "At least 1.2 GiB available RAM required; run on another host if necessary." >&2; exit 1; }
mkdir -p .production
exec 9>.production/.restore-drill.lock
flock -n 9
docker image inspect "$image" >/dev/null || { echo "Pull matching image manually first: $image" >&2; exit 1; }
name="broworld-shopware-restore-$(openssl rand -hex 6)"
secret="$(mktemp .production/.restore-secret-XXXXXX)"
cleanup() {
  docker rm -fv "$name" >/dev/null 2>&1 || true
  rm -f -- "$secret"
}
trap cleanup EXIT
trap 'exit 130' INT
trap 'exit 143' TERM
password="$(openssl rand -hex 32)"
printf 'MYSQL_ROOT_PASSWORD=%s\nMYSQL_DATABASE=restore_drill\n' "$password" > "$secret"
docker run -d --name "$name" --network none --memory 768m --memory-swap 768m --cpus 0.75 --env-file "$secret" "$image" --innodb-buffer-pool-size=128M --max-connections=20 >/dev/null
# The official image creates a private anonymous volume, removed by the trap.
# Wait for final server on TCP, not the initialization-only socket server.
ready=0
for ((i=0;i<120;i++)); do
  if docker exec "$name" sh -ec 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -h127.0.0.1 -uroot -Nse "SELECT 1"' >/dev/null 2>&1; then ready=1; break; fi
  sleep 2
done
[[ "$ready" == 1 ]] || { docker logs --tail 30 "$name" >&2; exit 1; }
gzip -dc "$backup/database.sql.gz" | docker exec -i "$name" sh -ec 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot restore_drill'
docker exec "$name" sh -ec 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot restore_drill -e "
SELECT COUNT(*) AS products FROM product;
SELECT COUNT(*) AS customers FROM customer;
SELECT COUNT(*) AS orders_count FROM \`order\`;
SELECT url FROM sales_channel_domain;
"'
echo "Isolated SQL restore completed. Shopware application boot and media recovery still require a separate test."
