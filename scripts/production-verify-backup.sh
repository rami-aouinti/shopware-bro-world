#!/usr/bin/env bash
set -Eeuo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")/.."
backup="${1:?Usage: bash scripts/production-verify-backup.sh BACKUP_DIRECTORY}"
cd "$backup"
sha256sum -c SHA256SUMS
gzip -t database.sql.gz
tar -tzf runtime.tar.gz >/dev/null
echo "Archive integrity verified; database restore has not been tested."
