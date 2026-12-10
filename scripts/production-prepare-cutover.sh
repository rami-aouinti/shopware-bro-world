#!/usr/bin/env bash
set -Eeuo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")/.."
umask 077
mkdir -p .production
exec 9>.production/.cutover.lock
flock -n 9
[[ ! -e .production/cutover ]] || { echo "Existing cutover preparation; review it before proceeding." >&2; exit 1; }
[[ -f .env && ! -L .env ]]
! grep -Eq '^[[:space:]]*(export[[:space:]]+)?COMPOSE_FILE=' .env || { echo "Existing COMPOSE_FILE setting; review manually." >&2; exit 1; }
id="$(docker compose -f compose.yaml ps -q shopware)"
[[ -n "$id" && "$(docker inspect -f '{{.State.Health.Status}}' "$id")" == healthy ]]
image="shopware-bro-world-persistence:${SHOPWARE_VERSION:-6.7.2.2}"
docker image inspect "$image" >/dev/null
# Preserve the original live container ID and the host environment, never print secrets.
stage="$(mktemp -d "$PWD/.production/.cutover-XXXXXX")"
trap 'rm -rf -- "$stage"' EXIT
cp -p .env "$stage/host.env"
chmod 600 "$stage/host.env"
printf '%s\n' "$id" > "$stage/original-container"
docker inspect -f '{{.Image}}' "$id" > "$stage/original-image"
docker inspect -f '{{range .NetworkSettings.Networks}}{{println .Gateway}}{{end}}' "$id" > "$stage/gateway"
docker compose -f compose.yaml -f compose.persistence.yaml config --quiet
mv -T "$stage" .production/cutover
trap - EXIT
echo "Cutover metadata prepared. No container or storage changed."
