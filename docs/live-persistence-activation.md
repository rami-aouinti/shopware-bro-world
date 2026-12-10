# Live persistence activation (protected preview only)

Run during a maintenance window as root, with all browser sessions closed and external writers/jobs stopped. Do not run if any unmanaged writers are active. Run bash scripts/production-activate-persistence.sh --maintenance-confirmed. This causes downtime. The script stops the backup timer temporarily, stops the internal Apache and known schedulers, takes a fresh backup, preserves a private local rollback image, refreshes runtime storage and recreates only Shopware with the existing DB volume. It records the Compose overlay in .env. The dedicated cutover backup is outside ordinary daily pruning. The script assumes the audited 6.7.2.2 candidate and original container. It does not prevent an authorized browser from reconnecting once Apache starts: keep sessions closed and coordinate access. Do not enable public access.

Check docker compose ps, storefront and admin login from the allowed IP, media delivery, and the next backup. If technical activation fails after the switch or browser validation fails, do not accept new writes. Rollback below is only for the pre-write validation window:

```bash
cd /opt/projects/shopware-bro-world
systemctl stop shopware-backup.timer
cp -p .production/cutover/host.env .env
chmod 600 .env
docker compose -f compose.yaml -f .production/cutover/rollback.compose.yaml up -d --no-deps --no-build --pull never --wait --wait-timeout 300 shopware
# Keep rollback override for routine commands until a new migration is planned:
printf '\\nCOMPOSE_FILE=compose.yaml:.production/cutover/rollback.compose.yaml\\n' >> .env
systemctl start shopware-backup.timer
docker compose ps
```

If failure occurred before the rollback image was created, the script attempts to restart the original container. Inspect before retrying; activation-started is a deliberate retry guard. No SQL import into the live database is performed. Once new writes have occurred, rollback requires reconciliation of runtime changes and DB compatibility. Never push the private rollback image or run docker compose down -v. This remains a Dockware preview, not production-ready. Actual cutover and rollback have not yet been tested.
