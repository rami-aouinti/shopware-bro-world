#!/usr/bin/env bash
set -Eeuo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")/.."
version="${SHOPWARE_VERSION:-6.7.2.2}"
[[ "$version" =~ ^[0-9]+\.[0-9]+\.[0-9]+\.[0-9]+$ ]]
tag="shopware-bro-world-persistence:$version"
available="$(awk '/MemAvailable:/ {print $2}' /proc/meminfo)"
(( available >= 1048576 )) || { echo "At least 1 GiB available memory required" >&2; exit 1; }
# No live mounts, no live database, no overwrite of the current service image.
docker build --file Dockerfile.persistence --build-arg "SHOPWARE_VERSION=$version" --tag "$tag" .
docker run --rm --network none --memory 256m --entrypoint /bin/sh "$tag" -ec '
cd /var/www/html
test ! -e shopware.tar.zst
test -f vendor/autoload.php
test -f public/index.php
test -f bin/console
php -r "require \"vendor/autoload.php\"; echo \"Autoload OK\\n\";"
'
echo "Candidate image verified: $tag (no application startup tested)"
