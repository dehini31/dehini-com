#!/usr/bin/env bash
# Migration v15 → v16 (Between Us 2.4.0) et retour arrière, sur un faux hébergement (jamais la production) :
#   tests/impact/migration_v16.sh [dossier] [commit v15]   (par défaut : un dossier temporaire, 1137484 = main en v15)
# 1. le code de production (2.3.0) crée une base v15 avec de vraies sessions Between Us (A = 5 / B = 2, invitation
#    en attente) ; 2. sauvegarde (tools/impact/sauvegarde.php) ; 3. le code 2.4.0 migre : v16, données intactes,
#    clients 2.3.0 et 2.4.0 mêlés, parcours synchronisé ; 4. l'ancien code sur la base v16 (retour arrière du code
#    seul) : rien de perdu, aucune révélation anticipée ; 5. la sauvegarde restaurée redonne la base v15.
set -uo pipefail
HERE=$(cd "$(dirname "$0")" && pwd)
REPO=$(cd "$HERE/../.." && pwd)
M=${1:-$(mktemp -d)}
OLD=${2:-1137484}
B=$HERE/migration
D=$M/data
rm -rf "$M/old" "$M/new" "$D" && mkdir -p "$M/old" "$M/new" "$D/bk"
git -C "$REPO" archive "$OLD" impact | tar -x -C "$M/old"
cp -R "$REPO/impact" "$M/new/impact"
for d in old new; do
  rm -f "$M/$d/impact/config.php"
  printf "<?php\ndefine('IMPACT_DB_PATH', '%s');\ndefine('IMPACT_BETWEEN_US_ENABLED', true);\n" "$D/impact.sqlite" > "$M/$d/impact/config.php"
done
for p in 8123 8124; do if curl -s -o /dev/null "http://127.0.0.1:$p/"; then echo "Le port $p est déjà utilisé."; exit 1; fi; done
start() { PHP_CLI_SERVER_WORKERS=4 setsid php -S 127.0.0.1:$2 -t "$M/$1" >"$D/$1-$2.log" 2>&1 </dev/null & echo $!; }
wait_up() { for _ in $(seq 1 30); do curl -s -o /dev/null "http://127.0.0.1:$1/" && return; sleep 0.2; done; }
stop() {
  [ -n "${1:-}" ] || return 0
  kill -TERM -- "-$1" 2>/dev/null || kill -TERM "$1" 2>/dev/null
  for _ in $(seq 1 20); do ps -o pid= -g "$1" >/dev/null 2>&1 || break; sleep 0.1; done
  kill -KILL -- "-$1" 2>/dev/null; P=
}
P=
trap 'stop "$P"; for p in 8123 8124; do pkill -f "php -S 127.0.0.1:$p " 2>/dev/null; done' EXIT
trap 'exit 130' INT TERM
PHPBIN=$(command -v php)
php() { timeout -k 5 120 "$PHPBIN" "$@"; }
RC=0
echo "== 1. Code de production ($OLD, v15) : données Between Us"
P=$(start old 8123); wait_up 8123
php "$B/v16.php" seed http://127.0.0.1:8123/impact/api.php "$D/impact.sqlite" "$D" || RC=1
stop "$P"
echo "== 2. Sauvegarde avant migration"
php "$REPO/tools/impact/sauvegarde.php" "$D/impact.sqlite" "$D/bk" || RC=1
cp "$D"/bk/impact-*.sqlite "$D/impact-v15-backup.sqlite"
php -r 'require $argv[1]; echo json_encode(snapshot(pdo($argv[2])));' "$B/lib.php" "$D/impact.sqlite" > "$D/snap-v15-full.json"
echo "== 3. Code 2.4.0 sur la base v15"
P=$(start new 8124); wait_up 8124
php "$B/v16.php" upgrade http://127.0.0.1:8124/impact/api.php "$D/impact.sqlite" "$D" || RC=1
stop "$P"
echo "== 4. Retour arrière du code seul : code de production sur la base v16"
P=$(start old 8123); wait_up 8123
php "$B/v16.php" rollback http://127.0.0.1:8123/impact/api.php "$D/impact.sqlite" "$D" || RC=1
stop "$P"
echo "== 5. Restauration de la sauvegarde v15"
cp "$D/impact-v15-backup.sqlite" "$D/impact.sqlite"
P=$(start old 8123); wait_up 8123
php "$B/v16.php" restore http://127.0.0.1:8123/impact/api.php "$D/impact.sqlite" "$D" || RC=1
stop "$P"
if grep -hiE "PHP (Fatal|Warning|Notice|Deprecated)" "$D"/*.log; then RC=1; fi
echo "RÉSULTAT : $([ $RC = 0 ] && echo 'migration v16 et retour arrière OK' || echo ÉCHEC)"
exit $RC
