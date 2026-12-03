#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")/.."
docker compose exec -T shopware curl -fsS http://localhost/admin >/dev/null
docker compose exec -T shopware bin/console plugin:list
