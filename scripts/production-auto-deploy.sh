#!/usr/bin/env bash
set -Eeuo pipefail
umask 077
cd /opt/projects/shopware-bro-world
unset COMPOSE_FILE COMPOSE_PROJECT_NAME
export GH_PROMPT_DISABLED=1 GIT_TERMINAL_PROMPT=0
repo=rami-aouinti/shopware-bro-world
mkdir -p .production/deploy-agent
state="$PWD/.production/deploy-agent"
exec 9>"$state/agent.lock"
flock -n 9 || exit 0
[[ -f "$state/enabled" ]] || { echo "Automatic deployment disabled."; exit 0; }
[[ ! -e "$state/activation-hold" ]] || { echo "Deployment held: inspect previous activation and recovery metadata." >&2; exit 1; }
gate=/var/www/vhosts/system/bro-world.shop/conf/bro_world_deploy_gate.conf
[[ -f "$gate" && ! -s "$gate" ]] || { echo "Maintenance gate not open; refusing deployment." >&2; exit 1; }
[[ "$(git branch --show-current)" == main ]]
[[ -z "$(git status --porcelain --untracked-files=no)" ]] || { echo "Tracked checkout modified; refusing deployment." >&2; exit 1; }
git fetch origin main
head=$(git rev-parse refs/remotes/origin/main)
git merge-base --is-ancestor HEAD "$head" || { echo "Checkout diverged from origin/main." >&2; exit 1; }
# Only successful main push workflows; cancelled, pending and failed builds are excluded.
result=$(gh run list --repo "$repo" --workflow frontend-build.yml --branch main --event push --status success --limit 1 --json databaseId,headSha,conclusion)
sha=$(jq -r '.[0].headSha // empty' <<< "$result")
run=$(jq -r '.[0].databaseId // empty' <<< "$result")
[[ "$sha" =~ ^[a-f0-9]{40}$ && "$run" =~ ^[0-9]+$ ]] || { echo "No successful release found."; exit 0; }
git merge-base --is-ancestor "$sha" "$head"
paths=(custom/plugins Dockerfile Dockerfile.runtime Dockerfile.persistence compose.yaml scripts/ci-frontend-build.sh scripts/ci-runtime-image.sh .github/workflows/frontend-build.yml)
if ! git diff --quiet "$sha" "$head" -- "${paths[@]}"; then
  echo "Latest successful image does not match current main application sources; no deployment."
  exit 0
fi
id=$(docker compose ps -q shopware)
[[ -n "$id" && "$(docker inspect -f '{{.State.Health.Status}}' "$id")" == healthy ]]
active=$(docker inspect -f '{{index .Config.Labels "org.opencontainers.image.revision"}}' "$id")
if [[ "$active" == "$sha" ]]; then echo "Release $sha already active."; exit 0; fi
if [[ "$active" =~ ^[a-f0-9]{40}$ ]]; then
  git merge-base --is-ancestor "$active" "$sha" || { echo "Refusing older or divergent release." >&2; exit 1; }
fi
for ref in "$sha" "$head"; do
  validation=$(gh run list --repo "$repo" --workflow validate.yml --branch main --event push --commit "$ref" --status success --limit 1 --json conclusion)
  [[ "$(jq -r '.[0].conclusion // empty' <<< "$validation")" == success ]] || { echo "Development validation not successful for $ref; no deployment."; exit 0; }
done
available=$(awk '/MemAvailable:/ {print $2}' /proc/meminfo)
swap_free=$(awk '/SwapFree:/ {print $2}' /proc/meminfo)
disk=$(df -Pk /var/lib/docker | awk 'NR==2 {print $4}')
(( available >= 1258291 && swap_free >= 1572864 && disk >= 12582912 )) || { echo "Insufficient headroom; defer deployment."; exit 0; }
tmp=$(mktemp -d "$state/.manifest-XXXXXX")
trap 'rm -rf -- "$tmp"' EXIT
gh run download "$run" --repo "$repo" --name "shopware-runtime-$sha" --dir "$tmp"
mapfile -t manifest < "$tmp/release.txt"
[[ "${#manifest[@]}" == 2 && "${manifest[0]}" == "$sha" ]]
image="${manifest[1]}"
[[ "$image" =~ ^ghcr\.io/rami-aouinti/shopware-bro-world@sha256:[a-f0-9]{64}$ ]]
digest="${image##*@}"
# Main is a trusted deployment source; validated operational scripts are updated by fast-forward only.
git merge --ff-only "$head"
release="$PWD/.production/releases/$sha"
if [[ ! -e "$release" ]]; then
  bash scripts/production-stage-ghcr-release.sh "$sha" "$digest"
else
  [[ "$(cat "$release/image")" == "$image" ]]
  (cd "$release" && sha256sum -c SHA256SUMS)
fi
rm -f "$release/drill-ok"
bash scripts/production-ghcr-release-drill.sh "$sha"
# A newer application commit arriving during the rehearsal must not be deployed stale.
git fetch origin main
latest=$(git rev-parse refs/remotes/origin/main)
if ! git diff --quiet "$sha" "$latest" -- "${paths[@]}"; then
  echo "New application changes arrived during rehearsal; skip activation."
  exit 0
fi
# Persist a hold before any live change; never retry activation blindly after failure or interruption.
printf '%s %s\n' "$sha" "$image" > "$state/activation-hold"
bash scripts/production-activate-ghcr-release.sh "$sha" --maintenance-confirmed
id=$(docker compose ps -q shopware)
[[ "$(docker inspect -f '{{.Config.Image}}' "$id")" == "$image" ]]
[[ "$(docker inspect -f '{{.State.Health.Status}}' "$id")" == healthy && ! -s "$gate" ]]
for timer in shopware-backup.timer shopware-messenger.timer shopware-scheduler.timer; do systemctl is-active --quiet "$timer"; done
printf '%s %s %s\n' "$(date -u +%FT%TZ)" "$sha" "$image" >> "$state/history"
rm -f "$state/activation-hold"
echo "Automatic deployment successful: $sha"
