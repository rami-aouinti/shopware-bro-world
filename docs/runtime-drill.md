# Isolated runtime startup drill

Run as root, on a host with enough available memory:

```bash
bash scripts/production-runtime-drill.sh backups/shopware-YYYYMMDDTHHMMSSZ
```

This tests the pre-extracted image with copied runtime bind mounts and copied plugins, a fresh private MySQL volume, no network and no published port. Scheduled tasks and Supervisor are disabled; the live volume and files are never mounted. The drill checks the admin HTTP endpoint, console version and configuration checksums. It cleans up the temporary container, volume and staging directory. A forced kill may require manual cleanup of the specifically named drill resources.

The database is the image's initial database, not the restored production dump. A successful test therefore validates bootstrap and mount compatibility only, not full production recovery, storefront login or media retrieval. The separate SQL drill already validates import. Before live cutover, test the combined restored database/application and prepare a fresh snapshot and rollback. Dockware is still a development image and must remain protected.
