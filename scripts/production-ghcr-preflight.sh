#!/usr/bin/env bash
set -Eeuo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")/.."
sha="${1:-}"
digest="${2:-}"
[[ "$sha" =~ ^[a-f0-9]{40}$ && "$digest" =~ ^sha256:[a-f0-9]{64}$ ]] || { echo "Usage: $0 GIT_SHA sha256:DIGEST" >&2; exit 2; }
image="ghcr.io/rami-aouinti/shopware-bro-world@$digest"
id=$(docker compose ps -q shopware)
[[ -n "$id" && "$(docker inspect -f '{{.State.Health.Status}}' "$id")" == healthy ]]
echo "Active runtime: $(docker inspect -f '{{.Config.Image}}' "$id")"
echo "Disk available:"
df -h /var/lib/docker
docker pull "$image"
[[ "$(docker image inspect -f '{{index .Config.Labels "org.opencontainers.image.revision"}}' "$image")" == "$sha" ]]
docker run --rm --network none --entrypoint bash "$image" -ec '
cd /var/www/html
test -r vendor/autoload.php
test ! -e shopware.tar.zst
for plugin in BroWorldAdvancedPricing BroWorldCustomerLoyalty BroWorldProductRecommendation BroWorldErpConnector BroWorldPimConnector BroWorldImportExport BroWorldOrderAutomation BroWorldCampaignManager BroWorldTracking BroWorldAnalytics BroWorldTheme; do
    test -r "custom/plugins/$plugin/composer.json"
done
test -n "$(find public/bundles -type f -name "*.js" -print -quit)"
test -n "$(find vendor/shopware/storefront/Resources/app/storefront/dist/storefront -type f -name "*.js" -print -quit)"
'
echo "Candidate verified: $image"
echo "Existing mounts masking image content:"
docker inspect -f '{{range .Mounts}}{{println .Destination}}{{end}}' "$id" | grep -E '^/var/www/html/(custom/plugins|public/bundles|vendor/shopware/storefront/Resources/app/storefront/dist/storefront)$'
echo "Preflight only: live container and database unchanged."
