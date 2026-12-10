# Continuous deployment on Strato

## Phase 1 — candidate verification

Only use a successfully published image digest from the GHCR job summary, together with its exact Git SHA. Authenticate Docker to GHCR with read-only package credentials if required; never print tokens. Run scripts/production-ghcr-preflight.sh SHA sha256:DIGEST. It pulls the candidate, checks the OCI revision and performs offline file checks without starting Shopware's entrypoint or modifying live volumes. Pulling consumes disk space. This is not a startup test.

## Phase 2 — release activation design

The current Compose configuration masks the image's plugins, public bundles and core storefront dist with host mounts. Do not simply replace the image tag. A versioned release must switch all three paths coherently, retain previous paths and image digest, preserve MySQL/media/config/theme mounts, and handle plugin installation/update and theme compilation. Verify the migration plan against a disposable restored database before activation. Stop timers and drain workers, block external writes, take a verified backup, activate the release, check HTTP and workers, then resume traffic. Never automatically restore a database after accepting new writes; incompatible migrations require an explicit recovery decision.

## Phase 3 — automation

Prefer a local Systemd pull-based deploy agent with read-only GHCR credentials and a narrowly scoped release manifest from successful CI, rather than unrestricted SSH or a general-purpose self-hosted GitHub runner on production. Serialize deployments, reject stale releases, persist history and alert on failure. Enable only after manual candidate activation and recovery drill succeed. This commit contains no automatic activation and changes no live configuration.
