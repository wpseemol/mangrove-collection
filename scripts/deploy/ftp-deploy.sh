#!/usr/bin/env bash
# Usage: ftp-deploy.sh <local zip> <remote dir>
# Uploads the zip to the FTP login folder, then calls receiver.php on the site domain,
# which extracts it, replaces the old files in <remote dir>, runs the Laravel deploy
# commands (migrate, seed, storage:link, optimize) and deletes the zip.
# Env: FTP_HOST, FTP_USERNAME, FTP_PASSWORD, SITE_URL
# Optional: FTP_KEEP_DIRS (comma list of folders, relative to the FTP login folder, that must survive
#           the deploy and whose uploads are copied over on the first deploy, e.g. the old api. folder)
set -euo pipefail

trim() { local v=$1; v=${v//$'\r'/}; v=${v//$'\n'/}; v=${v#"${v%%[![:space:]]*}"}; printf '%s' "${v%"${v##*[![:space:]]}"}"; }
FTP_HOST=$(trim "$FTP_HOST"); FTP_HOST=${FTP_HOST#ftp://}; FTP_HOST=${FTP_HOST%/}
FTP_USERNAME=$(trim "$FTP_USERNAME")
# lftp --env-password only reads LFTP_PASSWORD.
export LFTP_PASSWORD=$(trim "${FTP_PASSWORD:-${LFTP_PASSWORD:-}}")

target=app
zip=$1
dir=${2%/}
SITE_URL=${SITE_URL%/}

id=$(openssl rand -hex 16)
token=$(openssl rand -hex 32)
receiver="deploy-${id}.php"
remote_zip=".deploy-${target}-${id}.zip"

sed "s/__DEPLOY_TOKEN__/${token}/" "$(dirname "$0")/receiver.php" > "/tmp/${receiver}"

ftp() {
  lftp --env-password -u "$FTP_USERNAME" "$FTP_HOST" -e "
    set ftp:ssl-allow yes;
    set ssl:verify-certificate ${FTP_VERIFY_CERT:-no};
    set net:max-retries 3;
    set net:timeout 30;
    $1
    bye"
}

# Folders that may be the site's document root, relative to the FTP login folder.
# The last two cover an FTP account whose login folder is the site folder itself.
candidates=("$dir/public" "$dir" "public_html/$dir/public" "public_html/$dir" public .)
receiver_path=""

cleanup() {
  ftp "rm -f '$remote_zip'; ${receiver_path:+rm -f '$receiver_path';}" >/dev/null 2>&1 || true
}
trap cleanup ERR

# ::error:: lines become run annotations, which are readable without signing in to GitHub.
echo "Uploading $zip ($(du -h "$zip" | cut -f1)) for $target"
if ! out=$(ftp "pwd; cls -1 -a; put '$zip' -o '$remote_zip';" 2>&1); then
  echo "$out"
  echo "::error title=FTP upload failed ($target)::$(echo "$out" | tail -n 3 | tr '\n' ' ')"
  exit 1
fi
echo "$out"
listing=$(tr '\n' ' ' <<<"$out" | cut -c1-400)

for candidate in "${candidates[@]}"; do
  ftp "cd '$candidate'" >/dev/null 2>&1 || continue
  receiver_path="$candidate/$receiver"
  ftp "put '/tmp/$receiver' -o '$receiver_path';" >/dev/null
  echo "Calling the receiver in $candidate/"
  status=0
  body=$(curl -sS --max-time 1800 -w '\nHTTP %{http_code}' \
    -H "X-Deploy-Token: $token" \
    --data-urlencode "target=$target" \
    --data-urlencode "dir=$dir" \
    --data-urlencode "zip=$remote_zip" \
    --data-urlencode "protect=${FTP_KEEP_DIRS:-}" \
    "$SITE_URL/$receiver" 2>&1) || status=$?
  if [ "$status" -eq 0 ] && grep -q '^HTTP 404$' <<<"$body"; then
    ftp "rm -f '$receiver_path';" >/dev/null 2>&1 || true
    receiver_path=""
    continue
  fi
  echo "$body"
  if [ "$status" -ne 0 ] || ! grep -q "^OK: $target deployed" <<<"$body"; then
    echo "::error title=Server step failed ($target)::$(echo "$body" | tail -n 4 | tr '\n' ' ' | cut -c1-500)"
    false
  fi
  health=$(curl -sS --max-time 30 -w '\nHTTP %{http_code}' "$SITE_URL/api-health" 2>&1) || true
  echo "$health"
  if ! grep -q '^HTTP 200$' <<<"$health"; then
    echo "::error title=Health check failed::$(tr '\n' ' ' <<<"$health" | cut -c1-500)"
    exit 1
  fi
  exit 0
done

echo "::error title=Site document root not found::$SITE_URL did not serve a file uploaded to any of: ${candidates[*]} (relative to the FTP login folder). FTP login folder contains: $listing"
false
