#!/usr/bin/env bash
# Test de la migration v7 → v8 du défi Impact et du retour arrière, sur un faux hébergement (jamais la production) :
#   tests/impact/migration.sh [dossier] [commit v7]   (par défaut : un dossier temporaire, 31083fa = dernier main en v7)
# 1. l'ancien code crée une base v7 et y écrit des données (comptes, réponses, récits, réaction, signalement,
#    suppression de compte) ; 2. sauvegarde (tools/impact/sauvegarde.php) ; 3. le code actuel migre la base :
#    v8, intégrité, chaque table d'avant inchangée, nouvelles fonctions sur les comptes v7 ; 4. l'ancien code
#    fonctionne encore sur la base v8 (retour arrière du code seul) ; 5. la sauvegarde restaurée redonne la v7.
set -uo pipefail
HERE=$(cd "$(dirname "$0")" && pwd)
REPO=$(cd "$HERE/../.." && pwd)
M=${1:-$(mktemp -d)}
OLD=${2:-31083fa}
B=$HERE/migration
D=$M/data
rm -rf "$M/old" "$M/new" "$D" && mkdir -p "$M/old" "$M/new" "$D/bk"
git -C "$REPO" archive "$OLD" impact | tar -x -C "$M/old"
cp -R "$REPO/impact" "$M/new/impact"
for d in old new; do
  rm -f "$M/$d/impact/config.php"
  printf "<?php\ndefine('IMPACT_DB_PATH', '%s');\n" "$D/impact.sqlite" > "$M/$d/impact/config.php"
done
for p in 8121 8122; do if curl -s -o /dev/null "http://127.0.0.1:$p/"; then echo "Le port $p est déjà utilisé."; exit 1; fi; done
# Chaque serveur dans son propre groupe de processus (setsid) ; stop() tue le groupe entier (maître + workers)
# et le trap arrête le serveur en cours quelle que soit la sortie (échec, Ctrl-C, timeout).
start() { PHP_CLI_SERVER_WORKERS=4 setsid php -S 127.0.0.1:$2 -t "$M/$1" >"$D/$1-$2.log" 2>&1 </dev/null & echo $!; }
wait_up() { for _ in $(seq 1 30); do curl -s -o /dev/null "http://127.0.0.1:$1/impact/api.php?action=config" && return; sleep 0.2; done; }
stop() {
  [ -n "${1:-}" ] || return 0
  kill -TERM -- "-$1" 2>/dev/null || kill -TERM "$1" 2>/dev/null
  for _ in $(seq 1 20); do ps -o pid= -g "$1" >/dev/null 2>&1 || break; sleep 0.1; done
  kill -KILL -- "-$1" 2>/dev/null; P=
}
P=
trap 'stop "$P"; for p in 8121 8122; do pkill -f "php -S 127.0.0.1:$p " 2>/dev/null; done' EXIT
trap 'exit 130' INT TERM
# Chaque étape PHP : 120 secondes au plus.
PHPBIN=$(command -v php)
php() { timeout -k 5 120 "$PHPBIN" "$@"; }
RC=0
echo "== 1. Ancien code ($OLD, v7) : base et données d'exemple"
P=$(start old 8121); wait_up 8121
php "$B/seed.php" http://127.0.0.1:8121/impact/api.php "$D/impact.sqlite" || RC=1
stop "$P"
echo "== 2. Sauvegarde avant migration"
php "$REPO/tools/impact/sauvegarde.php" "$D/impact.sqlite" "$D/bk" || RC=1
cp "$D"/bk/impact-*.sqlite "$D/impact-v7-backup.sqlite"
php "$B/snap.php" "$D/impact.sqlite" > "$D/snap-v7.json"
echo "== 3. Code actuel sur la base v7"
P=$(start new 8122); wait_up 8122
php "$B/upgrade.php" http://127.0.0.1:8122/impact/api.php "$D/impact.sqlite" "$D/snap-v7.json" || RC=1
stop "$P"
echo "== 4. Retour arrière du code seul : ancien code sur la base v8"
P=$(start old 8121); wait_up 8121
php "$B/rollback.php" http://127.0.0.1:8121/impact/api.php "$D/impact.sqlite" || RC=1
stop "$P"
echo "== 5. Restauration de la sauvegarde v7"
cp "$D/impact-v7-backup.sqlite" "$D/impact.sqlite"
P=$(start old 8121); wait_up 8121
php "$B/restore.php" http://127.0.0.1:8121/impact/api.php "$D/impact.sqlite" "$D/snap-v7.json" || RC=1
stop "$P"
if grep -hiE "PHP (Fatal|Warning|Notice|Deprecated)" "$D"/*.log; then RC=1; fi
echo "RÉSULTAT : $([ $RC = 0 ] && echo 'migration et retour arrière OK' || echo ÉCHEC)"
exit $RC
