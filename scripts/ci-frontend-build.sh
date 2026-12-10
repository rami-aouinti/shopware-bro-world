#!/usr/bin/env bash
set -Eeuo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")/.."
[[ "${GITHUB_ACTIONS:-}" == true ]] || { echo "Run on an ephemeral GitHub Actions runner only." >&2; exit 1; }
[[ ! -e .env ]] || { echo "Unexpected host environment file" >&2; exit 1; }
export COMPOSE_PROJECT_NAME=shopware-frontend-ci
cp .env.example .env
printf '\nERP_MOCK_TOKEN=%s\n' "$(openssl rand -hex 32)" >> .env
chmod 600 .env
# Checkout permissions must allow the container's www-data user to build plugin assets.
sudo chown -R 33:33 custom/plugins
docker compose up -d --build --wait --wait-timeout 900 shopware erp-mock
docker compose exec -T shopware php bin/console plugin:refresh
plugins=(BroWorldAdvancedPricing BroWorldCustomerLoyalty BroWorldProductRecommendation BroWorldErpConnector BroWorldPimConnector BroWorldImportExport BroWorldOrderAutomation BroWorldCampaignManager BroWorldTracking BroWorldAnalytics BroWorldTheme)
for plugin in "${plugins[@]}"; do
  docker compose exec -T shopware php bin/console plugin:install --activate --skip-asset-build "$plugin"
done
docker compose exec -T shopware php bin/console cache:clear
# Parse every custom theme template before investing in asset compilation.
docker compose exec -T shopware php bin/console lint:twig custom/plugins/BroWorldTheme/src/Resources/views
# Load Dockware login-shell Node and validate the supported major explicitly.
docker compose exec -T shopware bash -lc '
set -Eeuo pipefail
cd /var/www/html
unset CI
node -v
npm -v
major=$(node -p "process.versions.node.split(String.fromCharCode(46))[0]")
case "$major" in
  22|24) ;;
  *) echo "Unsupported Node major for this pipeline: $major" >&2; exit 1 ;;
esac
export NODE_OPTIONS=--max-old-space-size=4096
bash bin/build-administration.sh
bash bin/build-storefront.sh
'
mkdir -p .production/ci-release
# Export compiled public bundles plus storefront dist needed by theme:compile.
# Never export .env, database, config, theme cache or node_modules.
echo "========== ASSET VERIFICATION =========="
docker compose exec -T shopware bash -c '
set -Eeuo pipefail
cd /var/www/html
require_js() {
  local dir="$1"
  echo "Checking $dir"
  if [[ ! -d "$dir" ]] || [[ -z "$(find "$dir" -type f -name "*.js" -print -quit)" ]]; then
    echo "Missing compiled JavaScript in $dir" >&2
    exit 1
  fi
}
for plugin in BroWorldCampaignManager BroWorldTheme; do
  require_js "custom/plugins/$plugin/src/Resources/public/administration"
done
require_js custom/plugins/BroWorldCampaignManager/src/Resources/app/storefront/dist/storefront
require_js vendor/shopware/storefront/Resources/app/storefront/dist/storefront
'
echo "========== ASSET PACKAGING =========="
docker compose exec -T shopware bash -c '
set -Eeuo pipefail
cd /var/www/html
paths=(public/bundles vendor/shopware/storefront/Resources/app/storefront/dist/storefront custom/plugins/BroWorldCampaignManager/src/Resources/app/storefront/dist/storefront)
for plugin in custom/plugins/BroWorld*; do
  if [[ -d "$plugin/src/Resources/public" ]]; then paths+=("$plugin/src/Resources/public"); fi
done
printf "Packaging %s\\n" "${paths[@]}" >&2
tar -czf - "${paths[@]}"
' > .production/ci-release/assets.tar.gz
tar -tzf .production/ci-release/assets.tar.gz >/dev/null
git rev-parse HEAD > .production/ci-release/revision
printf '6.7.2.2\n' > .production/ci-release/shopware-version
(cd .production/ci-release && sha256sum assets.tar.gz revision shopware-version > SHA256SUMS)
echo "Versioned frontend artifact prepared."
