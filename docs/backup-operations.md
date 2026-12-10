# Backup operations on Strato

Run the daily wrapper manually first: PRUNE_DRY_RUN=1 bash scripts/production-backup-daily.sh. It creates a new backup even in dry-run mode; only pruning is simulated. Retention defaults to 14 days and keeps the newest two timestamped snapshots even when old. Earlier manual configuration backups and damaged archives are not removed.

Install the systemd units from infrastructure/systemd into /etc/systemd/system, run systemctl daemon-reload, start shopware-backup.service, inspect its journal and only then enable --now shopware-backup.timer. It runs daily at 04:15 UTC with up to five minutes of jitter, separate from the existing 03:00 backup. Review logs using journalctl -u shopware-backup.service and monitor disk usage. Backups remain local; encrypted offsite copies are required for host failure.

Restore drill: use a separate isolated environment with matching MySQL and Shopware versions, a new empty database, separate volumes and no public ports. Verify SHA256SUMS, import database.sql.gz into the isolated database, restore runtime.tar.gz with preserved ownership, configure isolated credentials and URL, then check data counts, login, storefront and media. Never restore over the running database as a test. Keep outbound mail and ERP calls disabled. Archive checks alone do not prove recoverability.
