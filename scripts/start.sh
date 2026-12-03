#!/usr/bin/env bash
set -Eeuo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")/.."
docker compose version >/dev/null
docker info >/dev/null
[[ -f .env ]] || cp .env.example .env
mkdir -p custom/plugins
docker compose config --quiet
docker compose up -d --build --wait --wait-timeout 900
docker compose exec -T shopware bin/console plugin:refresh
docker compose ps
echo "Shopware: see published port in docker compose ps (/admin for administration)"
