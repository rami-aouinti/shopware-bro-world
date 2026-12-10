# Combined recovery drill

Run scripts/production-full-recovery-drill.sh with a verified backup directory. It starts the candidate image with copied runtime files, a private plugin copy, no network and an independent MySQL volume. Imports the SQL dump into the isolated local database, verifies entity counts and expected domain, clears cache, checks the admin HTTP shell and compares a sample media file. It never mounts the live database. The helper is exclusively for use inside the drill container; never run it against the live service.

The dump is imported over the candidate's initial same-version database; this is not a clean empty database restoration (the separate SQL drill already checks that). Browser authentication, storefront rendering, and HTTP media delivery are not verified. The sample media check is a filesystem check. Keep the live instance unchanged until the cutover plan and rollback are ready.
