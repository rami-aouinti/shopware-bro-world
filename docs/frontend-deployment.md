# Frontend deployment (Strato)

Use the successful GitHub Actions artifact for the exact source revision. Download with an authenticated GitHub CLI (actions:read) or from the GitHub run UI; do not put tokens in the shell history. Example:

    sha=845756bebc3add5b182241265a9d569193de5f55
    gh run download 48455155094 --name "shopware-assets-$sha" --dir ".production/downloads/$sha" --repo rami-aouinti/shopware-bro-world
    bash scripts/production-frontend-deploy.sh ".production/downloads/$sha" "$sha"

Preparation copies and verifies the artifact, checks allowed archive roots, source compatibility, Shopware version and persistence mount. It never writes live assets. An authenticated download from the successful workflow is required: checksums alone do not authenticate an artifact.

After successful preparation and during an operator-confirmed maintenance window (keep the existing IP restriction, no concurrent deployments or container recreation), rerun with --maintenance-confirmed. This does not itself enable maintenance mode. The script takes the existing production backup plus a targeted asset archive, replaces only validated asset roots, recompiles the assigned theme, clears cache and checks local HTTP. On command failure it restores the prior asset archive and recompiles. It does not restore the live database. A power loss or SIGKILL requires manual recovery using the retained stage and backup; inspect the browser and admin login afterwards.

The public bundles and theme directories are persistent, plugin assets are host bind-mounted, but core storefront dist lives in the current container writable layer. Do not recreate the container without reapplying a compatible release. Durable core assets via a versioned runtime image/overlay are a separate next step. This first importer and rollback must be validated on Strato; HTTP status alone does not establish JS or browser correctness.

Strato smoke checks run from the host at 127.0.0.1:8190, using the storefront Host and X-Forwarded-Proto headers. Both endpoints must return exactly HTTP 200 before any asset replacement, after deployment and after rollback. Container-local storefront requests do not traverse the trusted Docker gateway and may return 400. Do not broaden trusted proxies to make that test pass.
