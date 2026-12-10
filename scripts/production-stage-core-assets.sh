#!/usr/bin/env bash
set -Eeuo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")/.."
umask 077
mkdir -p .production/frontend
exec 9>.production/frontend/deploy.lock
flock -n 9 || { echo "Frontend deployment already running" >&2; exit 1; }
path=vendor/shopware/storefront/Resources/app/storefront/dist/storefront
dest="$PWD/.production/storage/core-storefront-dist"
[[ ! -e "$dest" ]] || { echo "Core asset stage already exists; inspect before replacing" >&2; exit 1; }
stage=$(mktemp -d "$PWD/.production/frontend/core-dist-XXXXXX")
trap 'rm -rf -- "$stage"' EXIT
docker compose exec -T shopware tar -czf - -C "/var/www/html/$path" . > "$stage/core.tar.gz"
mkdir "$stage/files"
tar -xzf "$stage/core.tar.gz" -C "$stage/files" --no-same-owner
test -n "$(find "$stage/files" -type f -name '*.js' -print -quit)"
if [[ -n "$(find "$stage/files" ! -type f ! -type d -print -quit)" ]]; then
  echo "Unexpected non-regular asset entry" >&2; exit 1
fi
chown -R 33:33 "$stage/files"
find "$stage/files" -type d -exec chmod 755 {} +
find "$stage/files" -type f -exec chmod 644 {} +
mv -T "$stage/files" "$dest"
du -sh "$dest"
echo "Staged core storefront assets; no container restart or mount changes."
