# Strato protected Shopware deployment

The existing Dockware container is a protected demonstration, not a production-ready image. Apache terminates TLS and proxies to 127.0.0.1:8190. Keep the existing IP allowlist and blocked development endpoints. Do not use Basic Auth in front of the administration API, which uses Bearer tokens.

## Stage 1: non-destructive backup

From the repository on Strato:

```bash
git pull --ff-only origin main
bash scripts/production-audit.sh
bash scripts/production-backup.sh
```

The backup includes a transactional MySQL dump, runtime configuration (including JWT keys when stored under config), media, themes and files if present. It contains credentials and must stay private; copy encrypted backups offsite. The script validates gzip/tar and records SHA-256 checksums. These checks do not prove restorability: test a restore in a separate environment. Database and files are not an atomic snapshot; avoid writes during backup. No automatic deletion or container recreation is performed.

Verify with `sha256sum -c SHA256SUMS` inside the generated backup directory. Keep the existing Plesk configuration and TLS backups separately.

## Stage 2: persistence migration (not yet enabled)

Review audit paths and initialize host storage from the live container before introducing mounts. Never mount empty directories over existing media or config; preserve ownership and JWT keys. Dockware startup behavior must be tested separately before recreating the existing container. Do not run compose down -v. Keep MySQL's existing named volume. Do not expose Dockware publicly merely by setting APP_ENV=prod.

## Stage 3

Test restore, schedule backups, migrate to a supported production image, validate plugins and build assets in CI rather than on the small VPS.
