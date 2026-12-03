#!/usr/bin/env bash
# Prépare un faux hébergement el-bahi.com : le contenu de elbahiferti/ à la racine de public_html,
# les données (base SQLite, sessions, images, setup-code.txt) dans elbahiferti-data/ à côté.
#   tests/elbahiferti/setup.sh <dossier>
set -euo pipefail
HERE=$(cd "$(dirname "$0")" && pwd)
REPO=$(cd "$HERE/../.." && pwd)
DIR=${1:?dossier}
rm -rf "$DIR/public_html" "$DIR/elbahiferti-data" "$DIR/mail.jsonl"
mkdir -p "$DIR/public_html"
cp -r "$REPO/elbahiferti/." "$DIR/public_html/"
rm -f "$DIR/public_html/config.php"
cat > "$DIR/public_html/config.php" <<PHP
<?php
define('EF_DATA_DIR', '$DIR/elbahiferti-data');
define('EF_MAIL_LOG', '$DIR/mail.jsonl');
PHP
echo "$DIR"
