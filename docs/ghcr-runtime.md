# GHCR runtime candidate

The frontend workflow builds and validates the existing versioned asset artifact, then a separate main-only job assembles a Dockware-derived runtime candidate using tracked plugin sources and the validated archive. It never commits a running CI container or copies its database or environment. Images are published to ghcr.io/rami-aouinti/shopware-bro-world with the full Git SHA tag and the registry digest reported in the job summary. Use the digest for future deployments; SHA tags can technically be overwritten on reruns. No latest tag is published.

This is a transitional Dockware-derived image, not a hardened public production runtime. The image's upstream default configuration and demo components remain; keep the existing IP restrictions. The offline checks verify file presence, not startup, migrations or browser functionality. GHCR permissions must permit GITHUB_TOKEN package writes.

Do not deploy this image yet: the current Strato overlays bind-mount plugins, bundles and core storefront dist over image contents. A controlled release activation must reconcile these mounts, preserve the database and runtime data, apply plugin migrations, compile themes, and coordinate workers and rollback. Backup coverage of generated assets and a disposable startup test remain required. No Strato credentials or SSH access are needed for this publishing stage.
