#!/usr/bin/env bash
# Lance toute la batterie de tests de Studioma sur un faux hébergement neuf :
#   tests/studioma/run.sh [dossier] [port]   (par défaut : un dossier temporaire, port 8097)
# D'abord l'API seule (api.js), le partage avec des invités sans compte (share.js), le suivi Meta (meta.js), puis le serveur MCP
# et son OAuth (mcp.js), l'administration (admin.js), les formules et abonnements avec un faux PayPal (billing.js, limites
# appliquées, et billing-config.php pour le contrôle des réglages sandbox / production), le partage d'une carte et sa
# publication dans la communauté (publish.js, puis publish-e2e.js dans un navigateur), l'offre de lancement sans carte
# (promo.js, promo-e2e.js), le parcours du créateur (journey.js, journey-e2e.js : XP, réalisations vérifiées, niveaux, pages
# publiques), la qualité (quality.js, quality-e2e.js : opportunités dans le fil, pages publiques, référencement, téléphone),
# les pages légales (legal.js : conditions, confidentialité, remboursements, liens, téléphone),
# le Mode Simple et le Mode Avancé d'un Studio (modes.js, SIMPLE=1 : API et navigateur, téléphone, droite à gauche),
# la carte intelligente (cards.js, SIMPLE=1 : contenu, prochaines actions, enregistrement sans perte, boîte à idées),
# les modèles de Studio (templates.js, SIMPLE=1 : bibliothèque, aperçu, création sans doublon, définitions d'assistants IA,
# brouillons à approuver, Studio enregistré comme modèle sans donnée privée, formules, MCP, navigateur),
# les premiers pas guidés (onboarding.js, SIMPLE=1 : objectif, premier espace, première action, reprise, passage, aucun
# doublon, comptes existants, assistant de nouveau projet, mesures d'activation, conseils, navigateur),
# puis l'application dans un navigateur (e2e.js, Playwright / Chromium).
set -euo pipefail
HERE=$(cd "$(dirname "$0")" && pwd)
REPO=$(cd "$HERE/../.." && pwd)
DIR=${1:-$(mktemp -d)}
PORT=${2:-8097}
if curl -s -o /dev/null "http://127.0.0.1:$PORT/"; then echo "Le port $PORT est déjà utilisé : choisir un autre port (2e argument)."; exit 1; fi
# Le serveur et ses processus de travail sont arrêtés ensemble, et on attend leur fin (port libéré).
P1=""
cleanup() { [ -n "$P1" ] || return 0; pkill -P "$P1" 2>/dev/null || true; kill "$P1" 2>/dev/null || true; wait "$P1" 2>/dev/null || true; P1=""; }
trap cleanup EXIT
fresh() {
  cleanup
  BILLING=${1:-0} PROMO=${PROMO:-0} SIMPLE=${SIMPLE:-0} "$HERE/setup.sh" "$DIR" "$PORT" >/dev/null
  php -r '$i = imagecreatetruecolor(900, 600); imagefill($i, 0, 0, imagecolorallocate($i, 91, 75, 255)); imagefilledellipse($i, 450, 300, 380, 380, imagecolorallocate($i, 255, 122, 89)); imagepng($i, $argv[1]);' "$DIR/photo.png"
  echo "pas une image" > "$DIR/faux.jpg"
  echo "Notes de tournage" > "$DIR/notes.txt"
  PHP_CLI_SERVER_WORKERS=4 php -S 127.0.0.1:$PORT -t "$DIR/public_html" "$HERE/router.php" >"$DIR/server.log" 2>&1 & P1=$!
  for _ in 1 2 3 4 5 6 7 8 9 10; do curl -s -o /dev/null "http://127.0.0.1:$PORT/studioma/assets/favicon.svg" && break; sleep 0.3; done
}
cd "$REPO"
php "$HERE/billing-config.php"   # contrôle des réglages PayPal (sandbox / live), sans serveur
fresh
node "$HERE/api.js" "http://127.0.0.1:$PORT" "$DIR"
fresh
node "$HERE/share.js" "http://127.0.0.1:$PORT" "$DIR"
fresh
node "$HERE/meta.js" "http://127.0.0.1:$PORT" "$DIR"
fresh
node "$HERE/mcp.js" "http://127.0.0.1:$PORT" "$DIR"
fresh
node "$HERE/admin.js" "http://127.0.0.1:$PORT" "$DIR"
fresh 1
node "$HERE/billing.js" "http://127.0.0.1:$PORT" "$DIR"
PROMO=1 fresh
node "$HERE/promo.js" "http://127.0.0.1:$PORT" "$DIR"
PROMO=1 fresh
node "$HERE/promo-e2e.js" "http://127.0.0.1:$PORT" "$DIR"
fresh
node "$HERE/journey.js" "http://127.0.0.1:$PORT" "$DIR"
fresh
node "$HERE/journey-e2e.js" "http://127.0.0.1:$PORT" "$DIR"
fresh
node "$HERE/publish.js" "http://127.0.0.1:$PORT" "$DIR"
fresh
node "$HERE/publish-e2e.js" "http://127.0.0.1:$PORT" "$DIR"
fresh
node "$HERE/quality.js" "http://127.0.0.1:$PORT" "$DIR"
fresh
node "$HERE/quality-e2e.js" "http://127.0.0.1:$PORT" "$DIR"
fresh
node "$HERE/legal.js" "http://127.0.0.1:$PORT" "$DIR"
SIMPLE=1 fresh
node "$HERE/modes.js" "http://127.0.0.1:$PORT" "$DIR"
SIMPLE=1 fresh
node "$HERE/cards.js" "http://127.0.0.1:$PORT" "$DIR"
SIMPLE=1 fresh
node "$HERE/templates.js" "http://127.0.0.1:$PORT" "$DIR"
SIMPLE=1 fresh
node "$HERE/onboarding.js" "http://127.0.0.1:$PORT" "$DIR"
fresh
node "$HERE/e2e.js" "http://127.0.0.1:$PORT" "$DIR"
