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
# Vraie administration du site (connexion par mot de passe), pour vérifier que son cookie atteint /impact/.
rm -rf "$DIR/public_html/admin" && mkdir -p "$DIR/public_html/admin" && cp "$REPO/admin/api.php" "$DIR/public_html/admin/"
php -r 'echo "<?php\ndefine(\"ADMIN_PASSWORD_HASH\", " . var_export(password_hash("essai-local", PASSWORD_DEFAULT), true) . ");\n";' > "$DIR/public_html/admin/config.php"
if curl -s -o /dev/null "http://127.0.0.1:$PORT/"; then echo "Le port $PORT est déjà utilisé : choisir un autre port (2e argument)."; exit 1; fi
cleanup() { pkill -P "${P1:-0}" 2>/dev/null || true; kill "${P1:-0}" 2>/dev/null || true; wait "${P1:-0}" 2>/dev/null || true; }
trap cleanup EXIT
PHP_CLI_SERVER_WORKERS=6 php -S 127.0.0.1:$PORT -t "$DIR/public_html" >"$DIR/server.log" 2>&1 & P1=$!
for _ in $(seq 1 20); do curl -s -o /dev/null "http://127.0.0.1:$PORT/impact/api.php?action=me" && break; sleep 0.3; done
php "$HERE/play.php" "http://127.0.0.1:$PORT/impact/api.php" "$DIR/impact-data/impact.sqlite"
php "$HERE/library.php" "http://127.0.0.1:$PORT/impact/api.php" "$DIR/impact-data/impact.sqlite" "$DIR" "$PORT"
php "$HERE/duo.php" "http://127.0.0.1:$PORT/impact/api.php" "$DIR/impact-data/impact.sqlite" "$DIR" "$PORT"
php "$HERE/ourimpact.php" "http://127.0.0.1:$PORT/impact/api.php" "$DIR/impact-data/impact.sqlite" "$DIR" "$PORT"
php "$HERE/notify.php" "http://127.0.0.1:$PORT/impact/api.php" "$DIR/impact-data/impact.sqlite" "$DIR" "$PORT"
php "$HERE/group_pack.php" "http://127.0.0.1:$PORT/impact/api.php" "$DIR/impact-data/impact.sqlite" "$DIR" "$PORT"

# Connexion réelle à /admin puis file de modération d'Impact, avec un pot à cookies qui respecte leur
# chemin (comme un navigateur) : le cookie « dehini_admin » doit être envoyé aussi à /impact/api.php.
JAR="$DIR/cookies.txt"; rm -f "$JAR"
curl -s -c "$JAR" -b "$JAR" -H 'Content-Type: application/json' -d '{"password":"essai-local"}' \
  "http://127.0.0.1:$PORT/admin/api.php?action=login" | grep -q '"ok":true' \
  || { echo "ÉCHEC : connexion à /admin/api.php"; exit 1; }
CODE=$(curl -s -o "$DIR/mod.json" -w '%{http_code}' -c "$JAR" -b "$JAR" "http://127.0.0.1:$PORT/impact/api.php?action=mod_social")
if [ "$CODE" = 200 ] && grep -q '"ok":true' "$DIR/mod.json"; then
  echo "ok - session de /admin reconnue par la file de modération d'Impact (cookie de chemin /)"
else
  echo "ÉCHEC : après connexion à /admin, /impact/api.php?action=mod_social répond $CODE"; exit 1
fi
