# Controlled Dockware bootstrap candidate

The live Dockware entrypoint extracts shopware.tar.zst into /var/www/html when that archive exists. This conflicts with bind-mounted runtime files. Dockerfile.persistence moves extraction into the image build, retaining the upstream entrypoint and user. This is a separate candidate image, not the live image and not a supported production distribution.

Run bash scripts/production-build-candidate.sh on a host with sufficient memory/disk. The script builds a separate tag and performs an isolated filesystem/autoload check without starting MySQL or mounting any production data. Prefer CI or a larger host if memory is tight.

Do not apply compose.persistence.yaml to the active service yet. Next test full startup using a separate restored database, copied runtime paths and plugin directory, no public port and no outbound integrations. Verify OAuth key storage (config/jwt currently contains only .gitignore), the actual environment, database credentials, media and domain. Keep SHOP_DOMAIN=localhost to avoid Dockware's automatic domain updater; the database already contains the desired domain. Verify the trusted proxy gateway at cutover. Refresh the snapshot before cutover.

The Docker build context excludes backups, staged production storage and local environment files so private data is not sent to the builder. Do not copy production credentials into images.
