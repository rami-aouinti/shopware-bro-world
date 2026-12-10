# Runtime persistence candidate and recovery drill

The overlay compose.persistence.yaml describes bind mounts for the audited staged paths. It is NOT enabled by the normal compose command. The preflight validates paths, backup integrity and Compose configuration without changing the container. Run:

```bash
bash scripts/production-storage-preflight.sh
```

Record the exact MySQL server version. On a suitable host with sufficient memory, pull the matching official mysql image and run:

```bash
bash scripts/production-restore-drill.sh backups/shopware-YYYYMMDDTHHMMSSZ mysql:MAJOR.MINOR.PATCH
```

The drill starts a disposable isolated MySQL container with no public ports, no network and no live volumes. It imports the dump, counts key entities and reports sales channel URLs. It automatically removes its container and anonymous volume on normal exit or handled signals. If killed forcibly, inspect and remove only the named drill container and its volume. It does not test the Shopware application, runtime files, login or media. The live server has limited RAM; prefer a separate host for the drill when possible.

Never apply the overlay to the live instance yet. Dockware can unpack its bundled application at startup; mounted files may interfere with startup. Test a separate instance with a restored database, private network, isolated plugin copy, no outbound integrations, and matching Shopware version first. Refresh runtime storage and take a fresh backup immediately before cutover. Retain the current container and data until verification and rollback have been tested. Do not use down -v. A dedicated supported production image remains the target.
