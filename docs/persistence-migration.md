# Persistence migration — protected Strato instance

Stage only; this procedure does not recreate or restart Shopware.

1. Run a fresh production backup while application writes are paused.
2. Run as root on the VPS to preserve numeric file ownership:
   `bash scripts/production-stage-storage.sh backups/shopware-YYYYMMDDTHHMMSSZ`
3. Inspect the staged paths under .production/storage. This directory is excluded from Git and must never be exposed by Apache.
4. Verify the backup with scripts/production-verify-backup.sh.

The staged storage contains the audited environment override, proxy configuration, JWT directory, media, thumbnails, themes, bundles, sitemap and files. The existing MySQL named volume is unchanged. The stage script refuses to overwrite an existing stage. It assumes a trusted locally generated archive; checksums are not signatures.

Do not mount this snapshot into the live service yet. Dockware can unpack its bundled application at startup; its startup behavior, key persistence, asset ownership and database compatibility must first be tested using a separate container and a separate restored database. Never share the live MySQL volume between two database processes. Refresh the snapshot before the eventual migration so intervening changes are not lost. The intended production image should avoid development tools and support persistent storage explicitly.

Backup integrity is not a restore test. Keep encrypted offsite copies and test recovery before any cutover.
