#!/usr/bin/env bash
set -Eeuo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")/.."
docker compose ps
docker compose exec -T shopware php bin/console --version
docker compose exec -T shopware php bin/console sales-channel:list
docker compose exec -T shopware sh -ec '
cd /var/www/html
for p in .env.local config/jwt config/packages/bro_world_proxy.yaml public/media public/thumbnail public/theme public/bundles public/sitemap files; do
  if [ -e "$p" ]; then ls -ld "$p"; du -sh "$p"; else printf "Missing: %s\n" "$p"; fi
done
command -v mysqldump
'
docker inspect "$(docker compose ps -q shopware)" --format '{{range .Mounts}}{{println .Destination .Type}}{{end}}'
free -h
df -h .
