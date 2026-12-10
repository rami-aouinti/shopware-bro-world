#!/usr/bin/env bash
set -Eeuo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")/.."
case "${1:-}" in
  consumer) args=(messenger:consume async erp_async low_priority --time-limit=120 --memory-limit=128M --failure-limit=3 --no-interaction) ;;
  scheduler) args=(scheduled-task:run --no-wait --no-interaction) ;;
  *) echo "Usage: $0 consumer|scheduler" >&2; exit 2 ;;
esac
mkdir -p .production/workers
exec 9>".production/workers/$1.lock"
flock -n 9 || exit 0
exec docker compose exec -T -u www-data shopware php bin/console "${args[@]}"
