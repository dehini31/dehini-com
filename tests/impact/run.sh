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
# Ports : $PORT pour le serveur principal, $PORT+10 à $PORT+18 pour le second serveur propre à chaque suite
# Between Us (tests/impact/server2.php) — aucun n'est partagé, aucun ne doit être déjà occupé.
for p in "$PORT" $(seq $((PORT + 10)) $((PORT + 18))); do
  if curl -s -o /dev/null "http://127.0.0.1:$p/"; then echo "Le port $p est déjà utilisé (serveur resté vivant ?) : le libérer ou choisir un autre port (2e argument)."; exit 1; fi
done
# Le serveur principal tourne dans son propre groupe de processus (setsid) : le trap tue le groupe entier
# (maître + workers), quelle que soit la façon dont le script se termine (succès, échec, Ctrl-C, timeout).
cleanup() {
  # Secours : un serveur de suite (port $PORT+10 à +18) qui aurait survécu à sa suite.
  for p in $(seq $((PORT + 10)) $((PORT + 18))); do pkill -f "php -S 127.0.0.1:$p " 2>/dev/null || true; done
  [ -n "${P1:-}" ] || return 0
  kill -TERM -- "-$P1" 2>/dev/null || kill -TERM "$P1" 2>/dev/null || true
  for _ in $(seq 1 20); do ps -o pid= -g "$P1" >/dev/null 2>&1 || break; sleep 0.1; done
  kill -KILL -- "-$P1" 2>/dev/null || true
}
trap cleanup EXIT
trap 'exit 130' INT TERM
PHP_CLI_SERVER_WORKERS=6 setsid php -S 127.0.0.1:$PORT -t "$DIR/public_html" >"$DIR/server.log" 2>&1 </dev/null & P1=$!
for _ in $(seq 1 20); do curl -s -o /dev/null "http://127.0.0.1:$PORT/impact/api.php?action=me" && break; sleep 0.3; done
# Chaque suite : 120 secondes au plus (timeout tue la suite, son serveur propre s'arrête avec elle).
API="http://127.0.0.1:$PORT/impact/api.php"; DB="$DIR/impact-data/impact.sqlite"
suite() { local f=$1; shift; timeout -k 5 120 php "$HERE/$f" "$@" || { local c=$?; [ $c -eq 124 ] && echo "ÉCHEC : $f a dépassé 120 s"; exit $c; }; }
suite play.php "$API" "$DB"
for f in library duo duo_sync ourimpact notify group_pack web delete; do suite "$f.php" "$API" "$DB" "$DIR" "$PORT"; done
suite google.php "$API" "$DB"
suite password_change.php "$API" "$DB"
suite v230.php "$API" "$DB" "$DIR"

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
