# Impact Challenge 2.3.0 — déploiement serveur (DZSecurity) puis application

À faire **uniquement sur décision du propriétaire**. Aucun agent ne fusionne dans `main`, n'agit sur cPanel ni ne
publie sur Google Play (`AGENTS.md` § 3). État au 2026-12-12 : rien fusionné, rien déployé, rien publié.

- Serveur : branche `claude/impact-2-3-0` de `dehini31/dehini-com` (depuis `main` `c17aa1f`).
- Application : branche `claude/impact-2-3-0` de `dehini31/impact-challenge-android` (depuis `e88d6d0`), 2.3.0 /
  versionCode 8, `com.dehini.defiimpact` ; notes de version et rapport de tests : `docs/RELEASE_2.3.0.md` de ce dépôt.

## 1. Ordre obligatoire : serveur d'abord, application ensuite

L'application 2.3.0 appelle des actions qui n'existent que dans le serveur 2.3.0 (`play_themes`, `play_suggest`,
`play_quick`…). Publier l'app avant le serveur casserait la création de défis. À l'inverse, le serveur 2.3.0 reste
compatible avec les apps déjà installées (2.1.x / 2.2.x), avec ces limites connues :

- un lien de défi « Rapide » ouvre l'ancien écran de défi : « S'inscrire » échoue avec un message générique et le
  statut affiché est « Annulé » (la page Web `/impact/defi.php` fonctionne pour tout le monde) ;
- les nouveaux codes d'invitation Between Us (`invite_used`, `invite_closed`, `own_invite`, `session_closed`,
  `already_joined`) s'affichent comme une erreur générique ;
- la vidéo d'introduction et les groupes de questions sont ignorés (champs supplémentaires, sans effet).

## 2. Ce qui change sur le serveur (liste exacte)

Fichiers modifiés ou ajoutés sous `impact/` (aucun autre projet touché) :

| Fichier | Changement |
|---|---|
| `impact/lib/bootstrap.php` | migration **v15** (additive) ; `IMPACT_INTRO_MAX_MB` (défaut 40) ; groupes de questions |
| `impact/lib/data/question-groups.json` | **nouveau** : groupes thématiques par plages d'identifiants (métadonnées seules) |
| `impact/lib/play.php` | Do You Know Me? simplifié : thèmes, suggestions sans répétition, défis Quick, lancement Live par l'hôte |
| `impact/lib/duo.php` | Between Us : pack au hasard, pas de question rejouée par le même duo, erreurs d'invitation précises |
| `impact/lib/intro.php` | **nouveau** : vidéo d'introduction (stockage, validation, diffusion) |
| `impact/api.php` | actions `play_themes`, `play_suggest`, `play_start`, `play_quick`, `play_quick_submit`, `circle_themes_set`, `intro_video`, `mod_intro*` ; champs `config.intro`, `questions.groups` |
| `impact/admin.html` | onglet « Vidéo d'introduction » (envoi MP4, aperçu, remplacer, activer/désactiver, supprimer) |
| `impact/defi.php` | défis Quick jouables sur le Web |
| `impact/go.php` | Between Us Web : « Au hasard », messages d'invitation précis |

**Migration v15** (automatique à la première requête après le déploiement, comme les précédentes) : colonnes
`circles.themes`, `games.kind` (`'live'` par défaut pour toutes les parties existantes), `duo_sessions.no_repeat`
(0 pour toutes les sessions existantes) ; tables `dykm_used`, `quick_results`. Aucune ligne existante modifiée.

**Nouveau dossier de données** : `~/impact-data/intro/` (à côté de `impact.sqlite`, hors de `public_html`), créé
au premier envoi (droits 0750, fichiers 0640, nommés par leur SHA-256). Les vidéos ne sont jamais exécutables ni
servies directement : seulement par `api.php?action=intro_video` en `video/mp4` avec `nosniff`.

Aucun changement de `config.php`, `.htaccess`, clé, client OAuth ou interrupteur (`IMPACT_BETWEEN_US_ENABLED`,
`IMPACT_OUR_IMPACT_ENABLED` inchangés ; Our Impact reste éteint).

## 3. Avant la fusion (propriétaire, cPanel)

1. Sauvegarde de la base :
   ```bash
   php ~/dehini-com/tools/impact/sauvegarde.php
   ```
2. Limite d'envoi PHP (seulement pour la vidéo) : l'onglet « Vidéo d'introduction » affiche la limite réelle
   (« Fichier MP4 (H.264), X Mo au plus » = le plus petit de `IMPACT_INTRO_MAX_MB`, `upload_max_filesize` et
   `post_max_size`). Si elle est trop basse, cPanel → « MultiPHP INI Editor » → `upload_max_filesize` et
   `post_max_size` à `64M` par exemple. Optionnel : `define('IMPACT_INTRO_MAX_MB', 60);` dans `config.php`.

## 4. Déployer et vérifier (lecture seule)

Fusionner la PR du serveur, attendre ~10 minutes et un `~/deploy-dehini.log` vide, puis :

```bash
curl -s 'https://dehini.com/impact/api.php?action=config' | head -c 300
```
Attendu : `"intro":null` présent (le serveur 2.3.0 répond).

```bash
curl -s 'https://dehini.com/impact/api.php?action=play_themes&lang=fr' | head -c 200
```
Attendu : `{"ok":true,"themes":[...]}` avec dix thèmes.

Dans le navigateur : `/impact/admin.html` → onglet « Vidéo d'introduction » visible (état « Aucune »). Les robots
de vérification sont souvent arrêtés par la page « One moment, please... » de l'hébergeur : vérifier à la main.

Vidéo : envoyer un MP4 (H.264), vérifier l'aperçu, puis « Activer ». Les appareils la téléchargent en arrière-plan
au prochain passage au premier plan et la montrent **au lancement suivant**, une seule fois par version.

## 5. Application (après le serveur)

Construire l'AAB signé 2.3.0 / 8 avec la clé d'upload habituelle (jamais dans le dépôt), vérifier sur Play Console
que le versionCode 8 est libre, puis piste de test fermé. Détails : `docs/RELEASE_2.3.0.md` du dépôt Android.

## 6. Retour arrière

- **Code seul** : revenir au commit précédent de `main` (revert de la fusion). L'ancien code ignore les colonnes et
  tables v15 : vérifié avec `tests/impact/migration.sh <dossier> c17aa1f`, étape 4 « ancien code sur la base
  migrée » 11/0 (les autres étapes de ce script supposent une base v7 de départ et ne s'appliquent pas ici).
- **Base** : restaurer la sauvegarde de l'étape 3.1 seulement en cas de nécessité (les données créées depuis
  seraient perdues).
- **Vidéo** : « Désactiver » ou « Supprimer » dans l'admin suffit ; les appareils vident leur copie au passage
  suivant au premier plan.
