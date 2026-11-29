#!/bin/bash
# Deploy VirusTotal Dashboard als Plesk extension op een Plesk-server
# Usage: VT_DEPLOY_HOST=root@your-plesk-server bash deploy.sh
set -e

SERVER="${VT_DEPLOY_HOST:?Set VT_DEPLOY_HOST, e.g. VT_DEPLOY_HOST=root@your-plesk-server bash deploy.sh}"
HOSTNAME_ONLY="${SERVER#*@}"
EXT_ID="stingyscan"
SCRIPT_DIR="$(cd "$(dirname "$0")" && pwd)"

echo "→ Bouwen van extensie-pakket..."
ZIP_FILE="$SCRIPT_DIR/$(bash "$SCRIPT_DIR/build.sh")"

echo "→ Uitpakken en syncen naar $SERVER..."
BUILD_TMP="$(mktemp -d)"
trap 'rm -rf "$BUILD_TMP"' EXIT
unzip -q "$ZIP_FILE" -d "$BUILD_TMP"
PLIB_SRC="$BUILD_TMP/$EXT_ID/plib"
HTDOCS_SRC="$BUILD_TMP/$EXT_ID/htdocs"
SBIN_SRC="$BUILD_TMP/$EXT_ID/sbin"
META_SRC="$BUILD_TMP/$EXT_ID/meta.xml"
PLIB_DST="root@${HOSTNAME_ONLY}:/usr/local/psa/admin/plib/modules/${EXT_ID}/"
HTDOCS_DST="root@${HOSTNAME_ONLY}:/usr/local/psa/admin/htdocs/modules/${EXT_ID}/"
SBIN_DST="root@${HOSTNAME_ONLY}:/usr/local/psa/admin/plib/modules/${EXT_ID}/scripts/"
rsync -rlptz --delete "$PLIB_SRC/" "$PLIB_DST"
rsync -rlptz --delete "$HTDOCS_SRC/" "$HTDOCS_DST"
rsync -rlptz "$SBIN_SRC/" "$SBIN_DST"
scp -q "$META_SRC" "root@${HOSTNAME_ONLY}:/usr/local/psa/admin/plib/modules/${EXT_ID}/meta.xml"

echo "→ OPcache legen (PHP FPM herstarten)..."
ssh "$SERVER" "systemctl restart plesk-php82-fpm plesk-php83-fpm plesk-php85-fpm 2>/dev/null; true"

echo ""
echo "✓ Geïnstalleerd!"
echo "→ Zichtbaar in Plesk onder: Tools & Settings → Extensions → Stingy Reputation Scanner"
echo "→ Direct URL: https://${HOSTNAME_ONLY}:8443/modules/stingyscan/"
