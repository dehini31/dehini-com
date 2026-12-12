# Impact Challenge 2.1.0 — sauvegarde et migration v8 sur le serveur dzSecurity

Procédure à suivre par le propriétaire, dans le **Terminal cPanel** du compte `dehini91`, pour la pull request de la
branche `claude/impact-do-you-know-me` (moteur « Do You Know Me? », cercles, profils sociaux, `defi.php`, âge minimal
16 ans, modération, `assetlinks.json`, cookie de l'admin). Préparée le 2026-12-11.

**Règle : ne pas fusionner la pull request avant les étapes 1 à 4** (sauvegarde vérifiée, répétition réussie sur une
copie de la base de production). La fusion dans `main` est une mise en production : le cron copie le code dans
`public_html` en moins de 5 minutes et la base d'Impact passe en v8 **toute seule au premier appel**.

## 0. Ce qui change dans la base

- Version du schéma : **7 → 8** (`PRAGMA user_version`), fonction `migrate_v8()` de `impact/lib/bootstrap.php`.
- **Ajouts seulement** : 13 nouvelles tables (`profiles`, `follows`, `blocks`, `user_goals`, `social_reports`,
  `circles`, `circle_members`, `circle_msgs`, `games`, `game_questions`, `game_players`, `game_answers`,
  `game_chat`) et leurs index. Aucune table existante n'est modifiée, aucune donnée n'est réécrite.
- L'ancien code (celui de `main` aujourd'hui) fonctionne sur une base v8 : un retour arrière du code seul ne perd
  rien (testé).
- Base : `~/impact-data/impact.sqlite`, hors de `public_html`, jamais touchée par le déploiement.
- Rien à faire côté Android : **aucune clé ne change, l'AAB 2.1.0 (versionCode 4) n'est pas à reconstruire**.
  `assetlinks.json` est un fichier du serveur.

## 1. Vérifications préalables (lecture seule)

```bash
php -v | head -1
```

```bash
php -m | grep -i -E '^(sqlite3|pdo_sqlite)$'
```

Attendu : `sqlite3` **et** `pdo_sqlite`. (Sans `sqlite3`, voir « Sauvegarde de secours » à l'étape 3.)

```bash
git -C ~/dehini-com status --short --branch && git -C ~/dehini-com log -1 --oneline
```

Attendu : `## main...origin/main`, aucun fichier modifié, dernier commit = celui de `main` (`06668a4` ou plus
récent). Ne rien modifier dans `~/dehini-com` (voir `AGENTS.md` § 3).

```bash
php -r '$p = new PDO("sqlite:" . getenv("HOME") . "/impact-data/impact.sqlite", null, null, [PDO::SQLITE_ATTR_OPEN_FLAGS => PDO::SQLITE_OPEN_READONLY]); echo "user_version = ", $p->query("PRAGMA user_version")->fetchColumn(), "\nprofiles = ", $p->query("SELECT COUNT(*) FROM sqlite_master WHERE name = \"profiles\"")->fetchColumn(), "\n";'
```

Attendu : `user_version = 7` et `profiles = 0`. **Si la version vaut déjà 8, s'arrêter** et le signaler : la v8 de
cette branche a été modifiée avant sa sortie (`birth_year` → `birth_date`, décision I4) ; une base déjà en v8 demanderait
une migration v9.

## 2. Télécharger les outils et le code de la branche (sans toucher `~/dehini-com`)

Le dépôt est public : on télécharge l'archive **épinglée au commit** `02e3f2f` (dernier commit de code de la pull
request) dans un dossier de travail hors de `public_html`.

```bash
SHA=02e3f2f4f0d362035f70be0be75327c09ce41ba4; E=~/impact-essai; mkdir -p "$E/code" ~/backups/impact && chmod 700 "$E" ~/backups/impact
```

```bash
curl -fsSL "https://codeload.github.com/dehini31/dehini-com/tar.gz/$SHA" -o "$E/code.tar.gz" && tar -xzf "$E/code.tar.gz" -C "$E/code" --strip-components=1 "dehini-com-$SHA/impact" "dehini-com-$SHA/tools/impact" && rm -f "$E/code.tar.gz"
```

Contrôle d'intégrité des fichiers utilisés :

```bash
cd ~/impact-essai/code && sha256sum tools/impact/sauvegarde.php tools/impact/verifier-migration.php impact/lib/bootstrap.php impact/lib/play.php
```

Attendu (calculé depuis Git sur `02e3f2f`) :

```
e23ef92aac5f9e074c9d455243b54aecbe17d2b9f7759063440577784d77f7ca  tools/impact/sauvegarde.php
ef08f4ee84214240400214a5ade382ee1617d4c47f3d6f58e4da0a0e4cc0fa16  tools/impact/verifier-migration.php
484694d2864c5d61a7ac5fb7f225f1e9d197c14f86bf73ee6e9959bb6144bc5e  impact/lib/bootstrap.php
08a1141b197320735649f474bf31a691f4e57a64153210a2ddc1fd93f59a67c8  impact/lib/play.php
```

Si une empreinte diffère : s'arrêter.

## 3. Sauvegarde de la base de production

```bash
php ~/impact-essai/code/tools/impact/sauvegarde.php
```

L'outil utilise l'API de sauvegarde en ligne de SQLite (copie exacte même si le site écrit au même moment), ouvre la
base **en lecture seule**, écrit `~/backups/impact/impact-AAAAMMJJ-HHMMSS-v7.sqlite` (droits 600) et affiche :
`version du schéma : 7`, `integrity_check : ok`, le nombre de comptes, la taille et le SHA-256. Code de sortie 0
seulement si tout est bon. **Noter le nom du fichier et son SHA-256.**

Recommandé : télécharger aussi cette copie sur un ordinateur (cPanel → Gestionnaire de fichiers →
`backups/impact/` → Télécharger). Sauvegarde complète facultative des logos des pages pro (la v8 ne les touche pas) :

```bash
if [ -d ~/public_html/impact/uploads ]; then tar -czf ~/backups/impact/uploads-$(date +%Y%m%d-%H%M%S).tgz -C ~/public_html/impact uploads && echo "logos sauvegardés"; else echo "pas de dossier impact/uploads"; fi
```

**Sauvegarde de secours** (seulement si `sqlite3` manque à l'étape 1) : `VACUUM INTO` fait aussi une copie
cohérente sans modifier la base (SQLite 3.27 ou plus) :

```bash
php -r '$p = new PDO("sqlite:" . getenv("HOME") . "/impact-data/impact.sqlite"); $p->exec("PRAGMA busy_timeout = 15000"); $f = getenv("HOME") . "/backups/impact/impact-" . date("Ymd-His") . "-v" . $p->query("PRAGMA user_version")->fetchColumn() . ".sqlite"; $p->exec("VACUUM INTO " . $p->quote($f)); chmod($f, 0600); $c = new PDO("sqlite:" . $f); echo $f, "\nintegrity_check : ", $c->query("PRAGMA integrity_check")->fetchColumn(), "\nuser_version : ", $c->query("PRAGMA user_version")->fetchColumn(), "\n";'
```

## 4. Répétition de la migration sur une copie de la base de production

Jamais sur la base en service : sur une copie, dans `~/impact-essai/` (hors de `public_html`, rien n'est servi).

```bash
B=$(ls -t ~/backups/impact/impact-*-v7.sqlite | head -1); echo "$B"; cp "$B" ~/impact-essai/impact.sqlite && chmod 600 ~/impact-essai/impact.sqlite
```

```bash
php ~/impact-essai/code/tools/impact/verifier-migration.php ~/impact-essai/code/impact ~/impact-essai/impact.sqlite; echo "code de sortie : $?"
```

L'outil charge le **nouveau** code (sans `config.php` : aucun email, aucun appel extérieur), ouvre la copie (ce qui
applique la migration comme au premier appel du site), puis compare chaque table d'avant avec celle d'après.
Résultat attendu :

```
Version du schéma : 7 → 8
integrity_check : ok
foreign_key_check : aucune anomalie
  answers   …  inchangée          (une ligne par table existante, toutes « inchangée »)
  …
  blocks    0 ligne(s)  nouvelle table   (13 nouvelles tables)
  …
RÉSULTAT : migration sans perte.
code de sortie : 0
```

**Validation** = `7 → 8`, `integrity_check : ok`, aucune table « MODIFIÉE », `RÉSULTAT : migration sans perte.`,
code de sortie 0. Copier la sortie dans la pull request (elle ne contient que des noms de tables et des nombres de
lignes, aucune donnée personnelle).

Si `foreign_key_check` signale des anomalies, vérifier si elles existaient **déjà en v7** (lecture seule sur la
sauvegarde) avant de conclure :

```bash
php -r '$p = new PDO("sqlite:" . $argv[1], null, null, [PDO::SQLITE_ATTR_OPEN_FLAGS => PDO::SQLITE_OPEN_READONLY]); foreach ($p->query("PRAGMA foreign_key_check") as $r) echo implode(" | ", $r), "\n"; echo "fin\n";' "$(ls -t ~/backups/impact/impact-*-v7.sqlite | head -1)"
```

Des anomalies présentes avant la migration ne viennent pas d'elle (la v8 ne touche aucune ligne existante) : les
signaler, ne pas fusionner, et décider avant d'aller plus loin. En cas d'autre échec : ne pas fusionner.

## 5. Fusion (propriétaire seulement, après validation de l'étape 4)

1. Juste avant de fusionner, **refaire une sauvegarde fraîche** (étape 3) : celle de l'étape 3 peut dater de
   plusieurs heures et la base continue de recevoir des réponses.
2. Vérifier que la pull request est toujours fusionnable sans conflit et que son dernier commit de code est
   `02e3f2f` (les commits suivants, s'il y en a, ne touchent que la documentation).
3. Fusionner sur GitHub. Le cron (`git pull` + copie, ancienne ligne ou `deploy.sh`) déploie dans les 5 minutes :
   `impact/`, `.well-known/` (dont `assetlinks.json`) et `admin/api.php` sont copiés par les deux versions du cron.
4. Le premier appel à Impact applique la v8 (quelques millisecondes : création de tables vides).

## 6. Contrôles après déploiement

```bash
git -C ~/dehini-com log -1 --oneline; tail -5 ~/deploy-dehini.log
```

Attendu : le commit de fusion ; aucune nouvelle erreur dans le journal.

```bash
grep -c 'function migrate_v8' ~/public_html/impact/lib/bootstrap.php
```

Attendu : `1` (le nouveau code est en place). Puis provoquer le premier appel et relire la version :

```bash
curl -s -o /dev/null -w '%{http_code}\n' 'https://dehini.com/impact/api.php?action=config'
```

```bash
php -r '$p = new PDO("sqlite:" . getenv("HOME") . "/impact-data/impact.sqlite", null, null, [PDO::SQLITE_ATTR_OPEN_FLAGS => PDO::SQLITE_OPEN_READONLY]); echo "user_version = ", $p->query("PRAGMA user_version")->fetchColumn(), "\nintegrity_check = ", $p->query("PRAGMA integrity_check")->fetchColumn(), "\ncomptes = ", $p->query("SELECT COUNT(*) FROM users")->fetchColumn(), "\n";'
```

Attendu : `200`, puis `user_version = 8`, `integrity_check = ok`, le même nombre de comptes qu'à la sauvegarde (ou
plus).

App Links :

```bash
curl -sI https://dehini.com/.well-known/assetlinks.json | grep -i -E '^(HTTP|content-type|location)'
```

Attendu : `HTTP/… 200`, `content-type: application/json`, **aucune** ligne `location` (Google refuse les
redirections). Contrôle par Google :
`https://digitalassetlinks.googleapis.com/v1/statements:list?source.web.site=https://dehini.com&relation=delegate_permission/common.handle_all_urls`
doit lister `com.dehini.defiimpact`. Les deux empreintes du fichier (`9B:01:…:00:A4`, `B3:51:…:0B:C6`) doivent être
celles de la Play Console (Intégrité de l'application → Signature d'application). Aucun changement de clé, aucune
reconstruction de l'AAB : sur un téléphone de test déjà installé, la vérification se refait à la prochaine mise à jour
de l'application, ou tout de suite avec `adb shell pm verify-app-links --re-verify com.dehini.defiimpact`.

Administration (correction du cookie, décision D7) : se connecter à `https://dehini.com/admin/`, puis ouvrir
`https://dehini.com/impact/admin.html` → onglet **Récits** → la section « Signalements des défis et des cercles »
s'affiche (pas de « non connecté »). Les administrations de Studioma, Maillage, Marketing et Stats Meta KPIs doivent
aussi s'ouvrir sans nouvelle connexion.

Alertes de modération : `IMPACT_NOTIFY_EMAIL` doit être réglé.

```bash
grep -c "IMPACT_NOTIFY_EMAIL" ~/public_html/impact/config.php
```

Attendu : `1` ou plus ; sinon ajouter la ligne `define('IMPACT_NOTIFY_EMAIL', '…');` dans ce fichier.

Après quelques jours sans problème, le dossier de travail peut être supprimé (il sert au retour arrière B ; la
sauvegarde reste dans `~/backups/impact/`) :

```bash
rm -rf ~/impact-essai
```

## 7. Retour arrière

**A. Code seulement (recommandé, aucune perte de données).** Sur GitHub, bouton « Revert » de la pull request
fusionnée, puis fusionner la pull request de retour : le cron remet l'ancien code dans les 5 minutes. L'ancien code
fonctionne sur la base v8 (testé : `tests/impact/migration.sh`, étape 4) ; les tables v8 restent, inutilisées. Ce retour
arrière annule aussi la correction du cookie de l'admin (D7) et `assetlinks.json`. Pour refusionner plus tard, il
faudra « reverter le revert ».

**B. Restauration de la base (seulement si la base est abîmée).** Toute écriture faite après la sauvegarde est
perdue. Dans cet ordre :

1. Faire d'abord le retour arrière A et attendre le déploiement (sinon le nouveau code remigrerait la base en v8).
2. Garder une copie de l'état actuel (v8) : `php ~/impact-essai/code/tools/impact/sauvegarde.php` (si
   `~/impact-essai/code` n'existe plus, refaire d'abord l'étape 2).
3. Restaurer la sauvegarde v7 notée à l'étape 5 par l'API de sauvegarde de SQLite (copie cohérente, avec verrous) :

```bash
php -r '$s = new SQLite3($argv[1], SQLITE3_OPEN_READONLY); $d = new SQLite3($argv[2]); $d->busyTimeout(15000); $ok = $s->backup($d); echo $ok ? "restauré\n" : "échec\n"; echo "user_version = ", $d->querySingle("PRAGMA user_version"), "\nintegrity_check = ", $d->querySingle("PRAGMA integrity_check"), "\n"; exit($ok ? 0 : 1);' ~/backups/impact/impact-AAAAMMJJ-HHMMSS-v7.sqlite ~/impact-data/impact.sqlite
```

Attendu : `restauré`, `user_version = 7`, `integrity_check = ok`.

## 8. Ce qui a été vérifié avant la pull request (2026-12-11, session Claude Code)

- Bundle `impact-do-you-know-me.bundle` : `git bundle verify` OK ; il contient `claude/impact-do-you-know-me` =
  `02e3f2f`, six commits sur `main` `06668a4` (cinq commits + une fusion de `main`) ; `git fsck --full --strict` sans
  erreur ; la branche envoyée sur GitHub a exactement ce commit.
- Compatibilité avec `main` : la base de fusion est `main` lui-même (`06668a4`), donc fusion sans conflit. La fusion de
  `main` dans la branche (`4686348`) n'avait de conflits que dans `HANDOFF.md` et `docs/DECISIONS.md`, résolus en
  gardant les deux côtés (toutes les lignes ajoutées par `main` dans `DECISIONS.md`, `README.md`, `ROADMAP.md` sont
  présentes ; dans `HANDOFF.md`, seule la ligne d'état « refonte 2027 non fusionnée » a été mise à jour en « fusionnée »).
  Aucun fichier de code n'avait de conflit. Le code d'Impact est identique entre `31083fa` et `06668a4`.
- Fichiers hors d'Impact touchés : `admin/api.php` (cookie de session sur `/`, D7), `.well-known/` (App Links), docs.
- Aucun secret, aucune clé, aucun AAB/APK ni `config.php` dans les commits.
- Tests : `php -l` sans erreur sur tout le dépôt ; `tests/impact/run.sh` 151/151 + contrôle du cookie de l'admin ;
  `tests/impact/migration.sh` (ancien code = `main` `06668a4`) 100/100 (données v7 14, migration 72, ancien code sur v8
  11, restauration 3) ; `verifier-migration.php` sur une base v7 remplie par l'ancien code : « migration sans perte »,
  26 tables inchangées, 13 nouvelles ; archive GitHub épinglée de l'étape 2 téléchargée et ses empreintes comparées à
  Git. Autres suites sur `02e3f2f`, toutes vertes : `tests/site/run.sh` (54 + 96), `tests/maillage/run.sh`,
  `tests/elbahiferti/run.sh` (152), `tests/swanbida/run.sh`, `tests/studioma/run.sh` (20 suites + `billing-config`).
- Non vérifié depuis cette session (pas d'accès au serveur) : version de PHP et extensions du terminal cPanel, état
  réel de la base de production, ligne de cron active.
