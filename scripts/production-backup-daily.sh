#!/usr/bin/env bash
set -Eeuo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")/.."
umask 077
root="${BACKUP_ROOT:-$PWD/backups}"
mkdir -p "$root"
root="$(realpath "$root")"
chmod 700 "$root"
exec 8>"$root/.daily.lock"
flock -n 8 || { echo "Daily backup already running" >&2; exit 1; }
days="${RETENTION_DAYS:-14}"
[[ "$days" =~ ^[1-9][0-9]?$ ]] || { echo "Invalid retention days" >&2; exit 1; }
export BACKUP_ROOT="$root"
bash scripts/production-backup.sh
# Prune only after a successful new backup. Keep at least two snapshots.
mapfile -d '' -t snapshots < <(find "$root" -mindepth 1 -maxdepth 1 -type d -name 'shopware-????????T??????Z' -printf '%f\0' | sort -zr)
[[ "${#snapshots[@]}" -ge 2 ]] || exit 0
for ((i=2; i<${#snapshots[@]}; i++)); do
    name="${snapshots[i]}"
    [[ "$name" =~ ^shopware-[0-9]{8}T[0-9]{6}Z$ ]] || continue
    path="$root/$name"
    [[ -d "$path" && ! -L "$path" ]] || continue
    # Incomplete or damaged snapshots require manual review, not deletion.
    if [[ -n "$(find "$path" -maxdepth 0 -mtime "+$((days-1))" -print)" ]] &&
        (cd "$path" && sha256sum --status -c SHA256SUMS); then
        if [[ "${PRUNE_DRY_RUN:-0}" == 1 ]]; then
            printf 'Would prune: %s\n' "$name"
        else
            rm -rf -- "$path"
            printf 'Pruned: %s\n' "$name"
        fi
    fi
done
