# GHCR release staging

Run scripts/production-stage-ghcr-release.sh with the verified Git SHA and registry digest. It extracts the candidate's plugins, public bundles and core storefront dist into a release-specific directory. The generated Compose overlay replaces only those three bind mounts and the image reference. Other persistent mounts remain as before. Existing plugin directories must exist in the candidate; if demo plugins are missing, stop and resolve explicitly rather than silently dropping installed plugins.

The staging command does not start the candidate entrypoint, switch .env, restart Shopware or run migrations. The archive and checksum manifest are retained privately. The stage must remain readable by Docker; its parent directory is root-private. Do not edit the staged sources or run git pull inside them.

Activation requires a separate maintenance operation: drain workers, stop external writes, verify backup, test migrations on a disposable restored database, switch the Compose overlay, run plugin lifecycle operations and theme compilation, validate HTTP and resume workers. Retain the previous image and mounts. Database rollback is not automatic. The staging procedure has not yet been executed on Strato.

## Candidate rehearsal

Run bash scripts/production-ghcr-release-drill.sh RELEASE_SHA. This creates a fresh backup and restores it into an isolated container with a new DB volume and private copies of candidate assets, no network, a 768 MiB memory cap and 0.75 CPU. The script reuses the previously tested recovery procedure and adds the actual candidate plugin lifecycle and theme compilation. It records drill-ok only on success. No live mounts or database are modified. A low-memory host may reject or fail the rehearsal; use an isolated runner or larger host rather than dropping the guard. The lifecycle updates installed BroWorld plugins only when their composer version increases, refuses downgrades, and does not automatically install new plugins. Version bumps must accompany schema changes. The scripts are not yet runtime-validated. A separate activation engine and external traffic gate remain required; no automatic database rollback is provided.

## Memory guard

The rehearsal uses 768 MiB RAM and at most 768 MiB additional swap (1536 MiB combined Docker limit), with at least 1.2 GiB available host RAM and 1.5 GiB free swap before startup. The initial no-swap rehearsal encountered a confirmed cgroup OOM kill of mysqld during plugin refresh. These limits are for the isolated container only; production resources are unchanged. If the rehearsal fails again, move it off the shared VPS rather than repeatedly increasing its resource limits.
