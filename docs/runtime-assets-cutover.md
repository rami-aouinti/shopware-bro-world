# Runtime assets cutover

The optional compose.runtime-assets.yaml adds two bind mounts without changing the existing default overlay. Run scripts/production-runtime-assets-preflight.sh on Strato first. It compares staged assets byte for byte with the running container and validates Compose without restarting anything.

Do not enable the new overlay until a maintenance window, verified backup, and recovery plan are ready. Stop the messenger/scheduler timers and allow current services and container PHP worker processes to finish before recreation. Do not stop or remove the database volume. Preserve the current private release and rollback archives. The later activation must use the existing persistence image without a rebuild or pull, and check worker configuration, assets, trusted-host HTTP and scheduled tasks. Save the original host Compose configuration for rollback.

Existing production backup covers config (including the worker override), but does not include core storefront dist or plugin compiled resources. Keep the authenticated versioned CI artifact and the staged storage separately; backup coverage of these files and a complete recreation/recovery drill remain follow-up work. Do not treat this preflight as a tested recovery.
