#!/usr/bin/env bash
# Lance les tests d'ELBAHI FERTI sur un faux hébergement neuf :
#   tests/elbahiferti/run.sh [dossier] [port]   (par défaut : un dossier temporaire, port 8099)
set -euo pipefail
HERE=$(cd "$(dirname "$0")" && pwd)
REPO=$(cd "$HERE/../.." && pwd)
DIR=${1:-$(mktemp -d)}
DIR=$(mkdir -p "$DIR" && cd "$DIR" && pwd)
PORT=${2:-8099}
"$HERE/setup.sh" "$DIR" >/dev/null
php -r '$i = imagecreatetruecolor(1200, 750); imagefill($i, 0, 0, imagecolorallocate($i, 231, 47, 120)); imagejpeg($i, $argv[1], 85);' "$DIR/cover.jpg"
echo "pas une image" > "$DIR/faux.jpg"
if curl -s -o /dev/null "http://127.0.0.1:$PORT/"; then echo "Le port $PORT est déjà utilisé : choisir un autre port (2e argument)."; exit 1; fi
cleanup() { pkill -P "${P1:-0}" 2>/dev/null || true; kill "${P1:-0}" 2>/dev/null || true; wait "${P1:-0}" 2>/dev/null || true; }
trap cleanup EXIT
PHP_CLI_SERVER_WORKERS=4 php -S 127.0.0.1:$PORT -t "$DIR/public_html" "$HERE/router.php" >"$DIR/server.log" 2>&1 & P1=$!
for _ in 1 2 3 4 5 6 7 8 9 10; do curl -s -o /dev/null "http://127.0.0.1:$PORT/assets/favicon-64.png" && break; sleep 0.3; done
cd "$REPO" && node "$HERE/e2e.js" "http://127.0.0.1:$PORT" "$DIR"
