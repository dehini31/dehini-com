#!/usr/bin/env bash
# Tests du moteur « Do You Know Me? », des cercles et des profils sociaux du défi Impact, sur un faux
# hébergement neuf (jamais la base de production) :
#   tests/impact/run.sh [dossier] [port]   (par défaut : un dossier temporaire, port 8095)
set -euo pipefail
HERE=$(cd "$(dirname "$0")" && pwd)
REPO=$(cd "$HERE/../.." && pwd)
DIR=${1:-$(mktemp -d)}
PORT=${2:-8095}
mkdir -p "$DIR/public_html" "$DIR/impact-data"
rm -rf "$DIR/public_html/impact" && cp -R "$REPO/impact" "$DIR/public_html/impact"
rm -f "$DIR/impact-data/impact.sqlite"
cat > "$DIR/public_html/impact/config.php" <<PHP
<?php
define('IMPACT_DB_PATH', '$DIR/impact-data/impact.sqlite');
define('IMPACT_SITE_URL', 'http://127.0.0.1:$PORT/impact/');
PHP
# Session d'administration de test (faux hébergement seulement) : renvoie l'identifiant de session à utiliser.
cat > "$DIR/public_html/test-admin.php" <<'PHP'
<?php
session_name('dehini_admin');
session_start();
$_SESSION['admin'] = true;
$_SESSION['login_at'] = time();
$_SESSION['csrf'] = 'test-admin-csrf';
echo session_id();
PHP
if curl -s -o /dev/null "http://127.0.0.1:$PORT/"; then echo "Le port $PORT est déjà utilisé : choisir un autre port (2e argument)."; exit 1; fi
cleanup() { pkill -P "${P1:-0}" 2>/dev/null || true; kill "${P1:-0}" 2>/dev/null || true; wait "${P1:-0}" 2>/dev/null || true; }
trap cleanup EXIT
PHP_CLI_SERVER_WORKERS=6 php -S 127.0.0.1:$PORT -t "$DIR/public_html" >"$DIR/server.log" 2>&1 & P1=$!
for _ in $(seq 1 20); do curl -s -o /dev/null "http://127.0.0.1:$PORT/impact/api.php?action=me" && break; sleep 0.3; done
php "$HERE/play.php" "http://127.0.0.1:$PORT/impact/api.php" "$DIR/impact-data/impact.sqlite"
