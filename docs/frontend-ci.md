# Shopware frontend CI

The Shopware frontend build workflow runs on relevant pushes to main or manually using workflow_dispatch. It builds on an ephemeral GitHub runner with a disposable Dockware database and installs all eleven plugins. It uses the container's non-login Node 22 environment (fails if the major differs), then runs the upstream administration and storefront build scripts sequentially. CI is unset inside the container so the upstream scripts use bin/console rather than bin/ci.

The versioned artifact contains compiled plugin public resources and installed public bundles, revision, Shopware version and SHA256SUMS. No live database, production environment or credentials are provided. The workflow retains artifacts for 14 days. The checks require JS output in both administration plugins and in the campaign storefront resource path; actual asset layouts must be verified on the first successful build.

No automatic deployment yet. Do not extract the artifact directly over live storage. Next implement a release importer that verifies commit/version/checksums, validates archive entries, stages files, preserves permissions, backs up current assets and provides rollback. Compile the assigned theme against the deployed storefront assets and smoke test in the browser. The CI build and artifact layout have not yet been runtime validated.
