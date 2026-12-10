#!/usr/bin/env bash
set -Eeuo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")/.."
umask 077
root="${BACKUP_ROOT:-$PWD/backups}"
mkdir -p "$root"
chmod 700 "$root"
exec 9>"$root/.backup.lock"
flock -n 9 || { echo "Backup already running" >&2; exit 1; }
stamp="$(date -u +%Y%m%dT%H%M%SZ)"
stage="$(mktemp -d "$root/.partial-$stamp-XXXXXX")"
trap 'rm -rf -- "$stage"' EXIT
docker compose exec -T shopware php < scripts/production-dump.php | gzip -1 > "$stage/database.sql.gz"
gzip -t "$stage/database.sql.gz"
# Archive runtime paths, preserving permissions; do not capture source/vendor.
docker compose exec -T -u root shopware sh -ec '
cd /var/www/html
set --
for p in .env .env.local .env.local.php config public/media public/thumbnail public/theme public/bundles public/sitemap files; do
    if [ -e "$p" ]; then set -- "$@" "$p"; fi
done
tar -czf - "$@"
' > "$stage/runtime.tar.gz"
tar -tzf "$stage/runtime.tar.gz" >/dev/null
git rev-parse HEAD > "$stage/revision"
(cd "$stage" && sha256sum database.sql.gz runtime.tar.gz revision > SHA256SUMS)
dest="$root/shopware-$stamp"
[[ ! -e "$dest" ]]
mv -T "$stage" "$dest"
trap - EXIT
echo "Backup verified: $dest"
