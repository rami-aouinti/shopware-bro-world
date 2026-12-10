#!/usr/bin/env bash
set -Eeuo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")/.."
[[ "${GITHUB_ACTIONS:-}" == true ]]
sha=$(git rev-parse HEAD)
[[ "$sha" == "${GITHUB_SHA:?}" ]]
release=.production/ci-release
python3 scripts/validate-frontend-release.py "$release" "$sha"
stage=$(mktemp -d)
trap 'rm -rf -- "$stage"' EXIT
mkdir "$stage/runtime"
# Never copy the running CI container or its database, env, configuration or credentials.
git archive "$sha" custom/plugins | tar -xf - -C "$stage/runtime"
tar -xzf "$release/assets.tar.gz" --no-same-owner --no-same-permissions -C "$stage/runtime"
cp Dockerfile.runtime "$stage/Dockerfile"
image="ghcr.io/rami-aouinti/shopware-bro-world:$sha"
docker build --build-arg RELEASE_SHA="$sha" --tag "$image" "$stage"
docker run --rm --network none --entrypoint bash "$image" -ec '
cd /var/www/html
test -f vendor/autoload.php
test ! -e shopware.tar.zst
for plugin in BroWorldAdvancedPricing BroWorldCustomerLoyalty BroWorldProductRecommendation BroWorldErpConnector BroWorldPimConnector BroWorldImportExport BroWorldOrderAutomation BroWorldCampaignManager BroWorldTracking BroWorldAnalytics BroWorldTheme; do
  test -r "custom/plugins/$plugin/composer.json"
done
test -n "$(find custom/plugins/BroWorldCampaignManager/src/Resources/public/administration -type f -name "*.js" -print -quit)"
test -n "$(find custom/plugins/BroWorldTheme/src/Resources/public/administration -type f -name "*.js" -print -quit)"
test -n "$(find vendor/shopware/storefront/Resources/app/storefront/dist/storefront -type f -name "*.js" -print -quit)"
'
docker push "$image"
digest=$(docker image inspect "$image" --format '{{range .RepoDigests}}{{println .}}{{end}}' | grep -F 'ghcr.io/rami-aouinti/shopware-bro-world@sha256:' | head -1)
test -n "$digest"
printf '### Runtime image\n\n`%s`\n\n`%s`\n' "$image" "$digest" >> "${GITHUB_STEP_SUMMARY:?}"

# Publish an exact digest contract for the pull-based deployment agent.
mkdir -p .production/runtime-release
printf '%s\n%s\n' "$sha" "$digest" > .production/runtime-release/release.txt
