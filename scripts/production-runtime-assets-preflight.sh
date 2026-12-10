#!/usr/bin/env bash
set -Eeuo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")/.."
core=vendor/shopware/storefront/Resources/app/storefront/dist/storefront
config=config/packages/bro_world_workers.yaml
test -f ".production/storage/$config"
test -d .production/storage/core-storefront-dist
grep -Eq '^[[:space:]]*enable_admin_worker:[[:space:]]*false[[:space:]]*$' ".production/storage/$config"
docker compose exec -T shopware cat "$config" | cmp - ".production/storage/$config"
stage=$(mktemp -d)
trap 'rm -rf -- "$stage"' EXIT
(cd .production/storage/core-storefront-dist && find . -type f -print0 | sort -z | xargs -0 -r sha256sum) > "$stage/host"
docker compose exec -T shopware bash -ec 'cd "$1"; find . -type f -print0 | sort -z | xargs -0 -r sha256sum' bash "$core" > "$stage/container"
test -s "$stage/host"
cmp "$stage/host" "$stage/container"
echo "Core asset checksums match ($(wc -l < "$stage/host") files)"
docker compose -f compose.yaml -f compose.persistence.yaml -f compose.runtime-assets.yaml config --quiet
echo "Candidate Compose configuration valid; no runtime changes."
