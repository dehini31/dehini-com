#!/usr/bin/env bash
# Déploiement de dehini.com : met à jour le dépôt puis copie le code dans ~/public_html.
#
# Remplace l'ancienne longue commande cron (README « Installation › 4 »). Tâche cron cPanel, toutes les
# 5 minutes :
#     cd ~/dehini-com && bash deploy.sh 2>> ~/deploy-dehini.log
#
# Principes :
#   - chaque copie est indépendante : si l'une échoue, les autres plateformes sont quand même déployées,
#     et l'erreur est écrite dans ~/deploy-dehini.log (vide = tout va bien) ;
#   - jamais de données : data.json, uploads/, les config.php et les dossiers ~/<projet>-data/ ne sont
#     jamais touchés ;
#   - ~/public_html/.htaccess : seul le bloc « # BEGIN dehini.com … # END dehini.com » est remplacé
#     (ajouté à la fin la première fois, avec une copie de sécurité .htaccess.avant-dehini) ;
#   - l'ancienne page unique ~/public_html/index.html n'est pas supprimée : elle n'est plus servie (le
#     bloc .htaccess envoie / vers index.php) et sert de retour arrière (README « Site dehini.com »).
#
# Variables (tests) : DEPLOY_DEST (défaut ~/public_html), DEPLOY_NO_PULL=1 (ne pas faire git pull).
set -u

SRC="$(cd "$(dirname "$0")" && pwd)"
DEST="${DEPLOY_DEST:-$HOME/public_html}"
cd "$SRC" || exit 1

if [ "${DEPLOY_NO_PULL:-}" != 1 ]; then
  git pull -q || { echo "$(date '+%F %T') deploy: git pull a échoué, rien n'est copié" >&2; exit 1; }
fi
[ -d "$DEST" ] || { echo "$(date '+%F %T') deploy: dossier $DEST introuvable" >&2; exit 1; }

status=0
run() {
  "$@" || { echo "$(date '+%F %T') deploy: échec de : $*" >&2; status=1; }
}

# Remplace (ou ajoute) le bloc « dehini.com » du .htaccess racine, sans toucher au reste du fichier.
merge_htaccess() {
  local target="$DEST/.htaccess" tmp
  grep -q '^# BEGIN dehini.com$' .htaccess && grep -q '^# END dehini.com$' .htaccess || return 1
  [ -f "$target" ] || : > "$target" || return 1
  [ -f "$DEST/.htaccess.avant-dehini" ] || grep -q '^# BEGIN dehini.com$' "$target" \
    || cp -p "$target" "$DEST/.htaccess.avant-dehini" || return 1
  tmp="$(mktemp "$DEST/.htaccess.tmp.XXXXXX")" || return 1
  awk '
    FNR == NR {
      if ($0 == "# BEGIN dehini.com") inb = 1
      if (inb) blk = blk $0 "\n"
      if ($0 == "# END dehini.com") inb = 0
      next
    }
    $0 == "# BEGIN dehini.com" { if (!done) printf "%s", blk; done = 1; skip = 1; next }
    skip { if ($0 == "# END dehini.com") skip = 0; next }
    { print; last = $0 }
    END { if (!done) { if (last != "") printf "\n"; printf "%s", blk } }
  ' .htaccess "$target" > "$tmp" || { rm -f "$tmp"; return 1; }
  if cmp -s "$tmp" "$target"; then rm -f "$tmp"; return 0; fi
  chmod 644 "$tmp" && mv -f "$tmp" "$target"
}

# --- Site dehini.com (pages, diagnostic, formulaires) -----------------------------------------------
run mkdir -p "$DEST/site"
run cp -f index.php "$DEST/index.php"
run cp -rf site/assets site/lib site/views "$DEST/site/"
run cp -f site/.htaccess site/config.example.php "$DEST/site/"
run merge_htaccess
run cp -f robots.txt "$DEST/robots.txt"

# --- Admin du site (data.json, demandes, articles, réglages) -----------------------------------------
run mkdir -p "$DEST/admin"
run cp -f admin/index.html admin/api.php admin/site.php admin/crm.js admin/.htaccess admin/.user.ini "$DEST/admin/"
run cp -f uploads/.htaccess "$DEST/uploads/.htaccess"
run cp -rf img "$DEST/"

# --- Autres plateformes du domaine (inchangé par rapport à l'ancienne commande cron) ----------------
for p in elbahiferti impact metakpis swanbida marketing maillage studioma .well-known; do
  run cp -rf "$p" "$DEST/"
done

exit $status
