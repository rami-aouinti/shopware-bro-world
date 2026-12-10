# Protected Strato cutover

Combined recovery passed in an isolated runtime, but browser login and storefront remain untested. This preparation does not activate the overlay.

Run bash scripts/production-prepare-cutover.sh. The script records the active container, original image and gateway and privately backs up the host environment. It refuses to overwrite an existing preparation.

## Activation checklist

Reserve a maintenance window, close admin/storefront sessions, stop the backup timer temporarily, and ensure scheduled tasks and all other writers are stopped. Take a final verified backup while MySQL is still running. Preserve the current runtime by committing the stopped original container to a private local rollback image (contains application secrets, excludes mounted DB and plugins; never push it). Confirm disk space. Extract the final backup into a new staging directory, including .env, .env.local, config/jwt, proxy YAML, media, thumbnails, themes, bundles, sitemap and files, preserving numeric ownership. Move the previous staging directory aside rather than deleting it. Validate the candidate overlay and image before any recreation. Keep the existing named MySQL volume; do not run down -v.

The activation must use the candidate image with both Compose files and --no-build --pull never. Ensure the network gateway remains trusted. After activation verify the actual container image and mounts, admin, storefront and browser login. Persist COMPOSE_FILE in the host .env so later routine Compose commands retain the overlay. Keep writes disabled until validation is complete. Resume the backup timer and perform a fresh backup.

Rollback before accepting writes: use the original base Compose configuration plus a local rollback image override, without the persistence overlay, preserving the existing MySQL volume. Restore the original host .env. Verify health, browser login and storefront before resuming writes. Do not automatically restore SQL over the active volume. If writes occurred, reconcile runtime changes and database compatibility before rollback; never assume a stale snapshot is safe.

The actual cutover and rollback are not yet executed or validated. The Dockware development image must remain behind the existing access restriction.
