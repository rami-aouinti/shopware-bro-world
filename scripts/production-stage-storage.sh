#!/usr/bin/env bash
set -Eeuo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")/.."
umask 077
backup="${1:?Usage: bash scripts/production-stage-storage.sh BACKUP_DIRECTORY}"
backup="$(realpath "$backup")"
(cd "$backup" && sha256sum -c SHA256SUMS)
gzip -t "$backup/database.sql.gz"
mkdir -p .production
chmod 700 .production
exec 9>.production/.storage.lock
flock -n 9
[[ ! -e .production/storage ]] || { echo "Storage already staged; refusing overwrite" >&2; exit 1; }
stage="$(mktemp -d .production/.storage-XXXXXX)"
trap 'rm -rf -- "$stage"' EXIT
# Extract only the expected runtime paths from our own verified backup.
tar -xzf "$backup/runtime.tar.gz" --numeric-owner --same-permissions -C "$stage" \
  .env.local config/jwt config/packages/bro_world_proxy.yaml \
  public/media public/thumbnail public/theme public/bundles public/sitemap files
for p in .env.local config/packages/bro_world_proxy.yaml; do
  [[ -s "$stage/$p" && ! -L "$stage/$p" ]]
done
for p in config/jwt public/media public/thumbnail public/theme public/bundles public/sitemap files; do
  [[ -d "$stage/$p" && ! -L "$stage/$p" ]]
done
printf '%s\n' "$backup" > "$stage/.source-backup"
mv -T "$stage" .production/storage
trap - EXIT
echo "Storage staged at .production/storage; running container unchanged."
du -sh .production/storage
