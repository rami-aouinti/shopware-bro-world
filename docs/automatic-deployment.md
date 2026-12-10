# Automatic deployment on Strato

The GitHub frontend workflow publishes a two-line manifest (Git SHA and full registry digest) as an artifact after building and pushing the image. The local Systemd agent polls successful main push runs, requires successful development validation for the release and current main, rejects older/divergent or stale application revisions, checks host resource headroom, downloads that exact manifest, fast-forwards the trusted checkout, stages the image, rehearses the release using an isolated copy of the database, and activates through the maintenance gate. No Node or Docker builds on Strato. A fresh rehearsal is required for every activation. The agent's installed copy is intentionally not replaced by git pull; update it explicitly when operational changes require it.

Install as root after reviewing the code. Root needs existing read-only GitHub Actions/artifact access, git fetch access and GHCR pull access. Use existing authenticated gh CLI and Docker credential configuration; never put tokens in unit files. Repository write access is effectively production deployment access, so restrict it. Do not run manual theme builds or deployment scripts concurrently with the agent. Enable only on the private IP-restricted shop after checking maintenance gate and active release.

```bash
git pull --ff-only origin main
bash -n scripts/production-auto-deploy.sh
install -d -m 755 /usr/local/lib/broworld-shopware
install -m 755 scripts/production-auto-deploy.sh /usr/local/lib/broworld-shopware/auto-deploy.sh
install -m 644 infrastructure/systemd/shopware-deploy.{service,timer} /etc/systemd/system/
systemctl daemon-reload
install -d -m 700 .production/deploy-agent
touch .production/deploy-agent/enabled
systemctl enable --now shopware-deploy.timer
systemctl start --no-block shopware-deploy.service
```

Check journalctl -u shopware-deploy.service -n 80 --no-pager and systemctl list-timers shopware-deploy.timer. Disable with systemctl disable --now shopware-deploy.timer and remove .production/deploy-agent/enabled; do not interrupt a running deployment. An activation-hold file persists across failure or interruption and must not be removed until a human verifies the runtime, database, gate and workers. Automatic database rollback is deliberately not implemented. Retain prior images and backups. No automatic pruning of release directories yet; disk headroom guard prevents new deployments when space is low. This agent is not yet validated end-to-end. The first manifest-enabled CI run is required before automatic deployment can occur. The runtime remains Dockware-derived and private.

## Stable release policy

Deploy the newest successful immutable runtime even if later plugin commits are pending or failing. The agent still checks ancestry, prevents downgrades, requires successful validation of the release and operational checkout, verifies the manifest/digest, rehearses the candidate, and refuses changes to host Compose or ERP mock infrastructure. New plugin commits during rehearsal no longer cancel activation. The active runtime uses release-specific mounts, not the checkout. Install the updated agent explicitly after ensuring no deployment is running. This policy does not bypass migration, resource or maintenance gates.
