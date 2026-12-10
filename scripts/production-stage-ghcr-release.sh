#!/usr/bin/env bash
set -Eeuo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")/.."
umask 077
sha="${1:-}"
digest="${2:-}"
[[ "$(id -u)" == 0 && "$sha" =~ ^[a-f0-9]{40}$ && "$digest" =~ ^sha256:[a-f0-9]{64}$ ]] || { echo "Usage (root): $0 SHA sha256:DIGEST" >&2; exit 2; }
unset COMPOSE_FILE COMPOSE_PROJECT_NAME
mkdir -p .production/releases
exec 9>.production/.cutover.lock
flock -n 9
exec 8>.production/frontend/deploy.lock
flock -n 8
bash scripts/production-ghcr-preflight.sh "$sha" "$digest"
image="ghcr.io/rami-aouinti/shopware-bro-world@$digest"
dest="$PWD/.production/releases/$sha"
[[ ! -e "$dest" ]] || { echo "Release already staged: $dest"; exit 1; }
stage=$(mktemp -d "$PWD/.production/releases/.stage-XXXXXX")
trap 'rm -rf -- "$stage"' EXIT
mkdir "$stage/runtime"
# Extract only release code/assets, never start the image entrypoint.
docker run --rm --network none --entrypoint bash "$image" -ec '
cd /var/www/html
tar -czf - custom/plugins public/bundles vendor/shopware/storefront/Resources/app/storefront/dist/storefront
' > "$stage/assets.tar.gz"
tar -xzf "$stage/assets.tar.gz" --no-same-owner -C "$stage/runtime"
# Compare plugin directory availability against the live runtime.
for plugin in custom/plugins/*/composer.json; do
  [[ -f "$plugin" ]] || continue
  [[ -f "$stage/runtime/$plugin" ]] || { echo "Candidate lacks existing plugin: $plugin" >&2; exit 1; }
done
chown -R 33:33 "$stage/runtime"
chmod 755 "$stage/runtime"
printf '%s\n' "$sha" > "$stage/revision"
printf '%s\n' "$image" > "$stage/image"
# Compose merges volumes by target, preserving all other existing mounts.
cat > "$stage/compose.release.yaml" <<EOF
services:
  shopware:
    image: $image
    volumes:
      - type: bind
        source: $dest/runtime/custom/plugins
        target: /var/www/html/custom/plugins
        bind:
          create_host_path: false
      - type: bind
        source: $dest/runtime/public/bundles
        target: /var/www/html/public/bundles
        bind:
          create_host_path: false
      - type: bind
        source: $dest/runtime/vendor/shopware/storefront/Resources/app/storefront/dist/storefront
        target: /var/www/html/vendor/shopware/storefront/Resources/app/storefront/dist/storefront
        bind:
          create_host_path: false
EOF
docker compose -f compose.yaml -f compose.persistence.yaml -f compose.runtime-assets.yaml -f "$stage/compose.release.yaml" config --quiet
(cd "$stage" && sha256sum assets.tar.gz revision image compose.release.yaml > SHA256SUMS)
mv -T "$stage" "$dest"
echo "Staged release: $dest"
echo "No live container, database, or Compose environment changed."
