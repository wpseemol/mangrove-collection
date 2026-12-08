#!/usr/bin/env bash
# Usage: ftp-deploy.sh <local zip> <remote dir>
# Snapshots the zip, uploads it (curl, then lftp retries) to the FTP login folder,
# uploads receiver.php, and calls it on the site domain. The receiver extracts the
# zip, replaces the old files in <remote dir> (keeping storage/uploads), runs the
# Laravel deploy commands (migrate, seed, storage:link, optimize) and deletes the zip.
# Env: FTP_HOST, FTP_USERNAME, FTP_PASSWORD, SITE_URL
# Optional: FTP_KEEP_DIRS (comma list of folders, relative to the FTP login folder, that must survive
#           the deploy and whose uploads are copied over on the first deploy, e.g. the old api. folder)
set -euo pipefail

trim() { local v=$1; v=${v//$'\r'/}; v=${v//$'\n'/}; v=${v#"${v%%[![:space:]]*}"}; printf '%s' "${v%"${v##*[![:space:]]}"}"; }
FTP_HOST=$(trim "$FTP_HOST"); FTP_HOST=${FTP_HOST#ftp://}; FTP_HOST=${FTP_HOST%/}
FTP_USERNAME=$(trim "$FTP_USERNAME")
# lftp --env-password only reads LFTP_PASSWORD.
export LFTP_PASSWORD=$(trim "${FTP_PASSWORD:-${LFTP_PASSWORD:-}}")
FTP_PASSWORD=$(trim "${FTP_PASSWORD:-${LFTP_PASSWORD:-}}")

target=app
source_zip=$1
dir=${2%/}
SITE_URL=${SITE_URL%/}

id=$(openssl rand -hex 16)
token=$(openssl rand -hex 32)
receiver="deploy-${id}.php"
remote_zip=".deploy-${target}-${id}.zip"
snapshot="/tmp/deploy-${id}.zip"

sed "s/__DEPLOY_TOKEN__/${token}/" "$(dirname "$0")/receiver.php" > "/tmp/${receiver}"

ftp() {
  lftp --env-password -u "$FTP_USERNAME" "$FTP_HOST" -e "
    set ftp:ssl-allow yes;
    set ftp:passive-mode yes;
    set ssl:verify-certificate ${FTP_VERIFY_CERT:-no};
    set net:max-retries 5;
    set net:timeout 120;
    set net:reconnect-interval-base 5;
    set net:reconnect-interval-multiplier 2;
    set xfer:clobber on;
    $1
    bye"
}

# Folders that may be the site's document root, relative to the FTP login folder.
# The last two cover an FTP account whose login folder is the site folder itself.
candidates=("$dir/public" "$dir" "public_html/$dir/public" "public_html/$dir" public .)
receiver_path=""

cleanup() {
  rm -f "$snapshot" >/dev/null 2>&1 || true
  ftp "rm -f '$remote_zip'; ${receiver_path:+rm -f '$receiver_path';}" >/dev/null 2>&1 || true
}
trap cleanup ERR

# Snapshot the zip so nothing can grow the file while curl/lftp reads it.
if [ ! -f "$source_zip" ]; then
  echo "::error title=Package missing::Expected zip at $source_zip"
  exit 1
fi
cp -f "$source_zip" "$snapshot"
sync "$snapshot" 2>/dev/null || sync
zip_size=$(stat -c%s "$snapshot" 2>/dev/null || stat -f%z "$snapshot")
if [ "${zip_size:-0}" -le 0 ]; then
  echo "::error title=Empty package::Snapshot $snapshot is empty"
  exit 1
fi
check_size=$(stat -c%s "$snapshot" 2>/dev/null || stat -f%z "$snapshot")
if [ "$check_size" != "$zip_size" ]; then
  echo "::error title=Package changed::Zip size changed from $zip_size to $check_size before upload"
  exit 1
fi

echo "FTP login folder listing:"
listing=$(ftp "pwd; cls -1 -a" 2>&1) || true
echo "$listing"
listing=$(tr '\n' ' ' <<<"$listing" | cut -c1-400)

upload_zip_curl() {
  local verify_args=()
  if [ "${FTP_VERIFY_CERT:-no}" = "no" ]; then
    verify_args=(-k)
  fi
  curl -sS --fail --show-error \
    "${verify_args[@]}" \
    --ftp-ssl \
    --ftp-pasv \
    --connect-timeout 30 \
    --max-time 3600 \
    --retry 3 \
    --retry-delay 5 \
    --retry-all-errors \
    -u "${FTP_USERNAME}:${FTP_PASSWORD}" \
    -T "$snapshot" \
    "ftp://${FTP_HOST}/${remote_zip}"
}

upload_zip_lftp() {
  ftp "put '$snapshot' -o '$remote_zip'"
}

echo "Uploading $snapshot ($(du -h "$snapshot" | cut -f1), ${zip_size} bytes) for $target"
upload_err=""
if ! upload_err=$(upload_zip_curl 2>&1); then
  echo "curl FTP upload failed, retrying with lftp: $upload_err"
  attempt=1
  max_attempts=3
  while [ "$attempt" -le "$max_attempts" ]; do
    echo "lftp upload attempt $attempt/$max_attempts"
    if out=$(upload_zip_lftp 2>&1); then
      echo "$out"
      break
    fi
    echo "$out"
    if [ "$attempt" -eq "$max_attempts" ]; then
      echo "::error title=FTP upload failed ($target)::$(echo "$out" | tail -n 5 | tr '\n' ' ' | cut -c1-500)"
      exit 1
    fi
    sleep $((attempt * 5))
    attempt=$((attempt + 1))
  done
else
  echo "curl FTP upload completed"
fi

# Confirm the remote zip is present before calling the receiver.
if ! ftp "cls -1 '$remote_zip'" >/dev/null 2>&1; then
  echo "::error title=FTP upload missing::$remote_zip was not found on the server after upload"
  exit 1
fi
rm -f "$snapshot" >/dev/null 2>&1 || true

for candidate in "${candidates[@]}"; do
  ftp "cd '$candidate'" >/dev/null 2>&1 || continue
  receiver_path="$candidate/$receiver"
  ftp "put '/tmp/$receiver' -o '$receiver_path'" >/dev/null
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
    ftp "rm -f '$receiver_path'" >/dev/null 2>&1 || true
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
