# GHCR release staging

Run scripts/production-stage-ghcr-release.sh with the verified Git SHA and registry digest. It extracts the candidate's plugins, public bundles and core storefront dist into a release-specific directory. The generated Compose overlay replaces only those three bind mounts and the image reference. Other persistent mounts remain as before. Existing plugin directories must exist in the candidate; if demo plugins are missing, stop and resolve explicitly rather than silently dropping installed plugins.

The staging command does not start the candidate entrypoint, switch .env, restart Shopware or run migrations. The archive and checksum manifest are retained privately. The stage must remain readable by Docker; its parent directory is root-private. Do not edit the staged sources or run git pull inside them.

Activation requires a separate maintenance operation: drain workers, stop external writes, verify backup, test migrations on a disposable restored database, switch the Compose overlay, run plugin lifecycle operations and theme compilation, validate HTTP and resume workers. Retain the previous image and mounts. Database rollback is not automatic. The staging procedure has not yet been executed on Strato.
