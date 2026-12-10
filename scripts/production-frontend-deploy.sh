#!/usr/bin/env bash
set -Eeuo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")/.."
umask 077
[[ $# -ge 2 && $# -le 3 ]] || { echo "Usage: $0 RELEASE_DIRECTORY COMMIT_SHA [--maintenance-confirmed]" >&2; exit 1; }
release="$(realpath "$1")"
revision="$2"
mode="${3:---prepare-only}"
[[ "$mode" == --prepare-only || "$mode" == --maintenance-confirmed ]]
[[ "$revision" =~ ^[a-f0-9]{40}$ ]]
git cat-file -e "$revision^{commit}"
git diff --quiet "$revision" HEAD -- custom/plugins Dockerfile Dockerfile.persistence compose.yaml compose.persistence.yaml || { echo "Release source differs from checkout" >&2; exit 1; }
git diff --quiet HEAD -- custom/plugins || { echo "Local tracked plugin changes" >&2; exit 1; }
mkdir -p .production/frontend
exec 9>.production/frontend/deploy.lock
flock -n 9 || { echo "Another frontend deployment is running" >&2; exit 1; }
stage="$(mktemp -d "$PWD/.production/frontend/release-XXXXXX")"
cp -- "$release"/{assets.tar.gz,revision,shopware-version,SHA256SUMS} "$stage/"
python3 scripts/validate-frontend-release.py "$stage" "$revision" > "$stage/roots"
cat "$stage/roots"
for root in $(cat "$stage/roots"); do
  [[ -z "$(git ls-files -- "$root")" ]] || { echo "Refusing to overwrite tracked source: $root" >&2; exit 1; }
done
docker compose exec -T shopware php bin/console --version | grep -F 'Shopware 6.7.2.2'
cid="$(docker compose ps -q shopware)"
[[ -n "$cid" ]]
docker inspect --format '{{range .Mounts}}{{println .Destination}}{{end}}' "$cid" | grep -Fx /var/www/html/public/bundles
echo "Validated private stage: $stage"
[[ "$mode" == --maintenance-confirmed ]] || { echo "Prepare only: no runtime assets changed."; exit 0; }
# Asset roots are fixed by the validator; all commands target the existing container only.
mapfile -t roots < "$stage/roots"
docker compose exec -T -u root shopware bash -ec '
cd /var/www/html
for p in "$@"; do
  q="$p"
  while [[ "$q" != "." ]]; do
    [[ ! -L "$q" ]] || { echo "Symlink asset ancestor: $q" >&2; exit 1; }
    q=$(dirname "$q")
  done
  [[ ! -e "$p" || -d "$p" ]]
done
' bash "${roots[@]}"
smoke_check() {
  local status
  status=$(curl --noproxy '*' --max-time 30 -sS -o /dev/null -w '%{http_code}' http://127.0.0.1:8190/admin) || return 1
  echo "Admin HTTP: $status"
  [[ "$status" == 200 ]] || return 1
  status=$(curl --noproxy '*' --max-time 30 -sS -o /dev/null -w '%{http_code}' -H 'Host: bro-world.shop' -H 'X-Forwarded-Proto: https' http://127.0.0.1:8190/) || return 1
  echo "Storefront HTTP: $status"
  [[ "$status" == 200 ]]
}
echo '========== BASELINE HTTP =========='
smoke_check
bash scripts/production-backup.sh
docker compose exec -T -u root shopware bash -ec '
cd /var/www/html
paths=()
for p in "$@"; do [[ ! -d "$p" ]] || paths+=("$p"); done
tar -czf - "${paths[@]}"
' bash "${roots[@]}" > "$stage/previous.tar.gz"
tar -tzf "$stage/previous.tar.gz" >/dev/null
clear_roots() {
  docker compose exec -T -u root shopware bash -ec '
  cd /var/www/html
  for p in "$@"; do
    if [[ -d "$p" ]]; then find "$p" -mindepth 1 -maxdepth 1 -exec rm -rf -- {} +; fi
  done
  ' bash "${roots[@]}"
}
extract_assets() {
  docker compose exec -T -u root shopware tar -xzf - -C /var/www/html --no-same-owner < "$1"
  docker compose exec -T -u root shopware bash -ec '
  cd /var/www/html
  for p in "$@"; do [[ ! -d "$p" ]] || chown -R 33:33 "$p"; done
  ' bash "${roots[@]}"
}
compile_and_check() {
  docker compose exec -T shopware php bin/console theme:compile --active-only &&
  docker compose exec -T shopware php bin/console cache:clear &&
  smoke_check
}
rollback() {
  trap - ERR
  echo "Deployment failed; restoring previous assets from $stage" >&2
  if clear_roots && extract_assets "$stage/previous.tar.gz" && compile_and_check; then
    echo "Asset rollback completed" >&2
  else
    echo "Rollback incomplete; retain $stage and production backup" >&2
  fi
  exit 1
}
trap rollback ERR
clear_roots
extract_assets "$stage/assets.tar.gz"
compile_and_check
trap - ERR
printf '%s\n' "$revision" > "$stage/activated"
echo "Activated $revision; backup and release retained at $stage"
echo "Core storefront dist resides in the current container; reapply after container recreation."
