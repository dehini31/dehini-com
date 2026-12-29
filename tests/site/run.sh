#!/usr/bin/env bash
# Lance les tests du site dehini.com sur un faux hébergement neuf (déployé par deploy.sh) :
#   tests/site/run.sh [dossier] [port]   (par défaut : un dossier temporaire, port 8095)
set -euo pipefail
HERE=$(cd "$(dirname "$0")" && pwd)
REPO=$(cd "$HERE/../.." && pwd)
DIR=${1:-$(mktemp -d)}
DIR=$(mkdir -p "$DIR" && cd "$DIR" && pwd)
PORT=${2:-8095}
if curl -s -o /dev/null "http://127.0.0.1:$PORT/"; then echo "Le port $PORT est déjà utilisé : choisir un autre port (2e argument)."; exit 1; fi
"$HERE/setup.sh" "$DIR" "$PORT" >/dev/null
echo "Déploiement de test : $( [ -s "$DIR/deploy.log" ] && cat "$DIR/deploy.log" || echo 'aucune erreur' )"
php "$HERE/unit.php" "$DIR"
cleanup() { pkill -P "${P1:-0}" 2>/dev/null || true; kill "${P1:-0}" 2>/dev/null || true; wait "${P1:-0}" 2>/dev/null || true; }
trap cleanup EXIT
PHP_CLI_SERVER_WORKERS=4 php -S 127.0.0.1:$PORT -t "$DIR/public_html" "$HERE/router.php" >"$DIR/server.log" 2>&1 & P1=$!
for _ in 1 2 3 4 5 6 7 8 9 10; do curl -s -o /dev/null "http://127.0.0.1:$PORT/site/assets/img/favicon.svg" && break; sleep 0.3; done
cd "$REPO" && node "$HERE/e2e.js" "http://127.0.0.1:$PORT" "$DIR"
