# Impact Challenge 2.2.0 — activer « Between Us » en production (procédure propriétaire)

À faire **uniquement sur décision explicite du propriétaire**. Aucun agent n'active la fonctionnalité, ne modifie
`config.php` sur le serveur ni ne lance de commande sur l'hébergement (`AGENTS.md` § 3).

## 0. État de départ (vérifié le 2026-12-11, lecture seule)

- Le code serveur 2.2.0 est en production depuis la fusion de la PR #103 (`b85be0d`). La base a dû migrer seule
  (v13) et la migration importe la bibliothèque (150 modèles + packs de départ) — *déduit du code, pas vérifié* :
  le contrôle `lib_packs` du § 3 le confirme.
- Drapeau éteint : `lib_packs`, `duo_my`, `ourimpact_list`, `notify_list` répondent `{"error":"disabled"}` (404).
- La branche de release (Our Impact derrière son propre interrupteur, proposition masquée sur le Web) a été
  **fusionnée** (PR #104, `cf22342`, 2026-12-12 00:22 UTC). Attendre au moins 10 minutes après la fusion et que
  `~/deploy-dehini.log` soit vide avant d'activer. Les robots de vérification sont souvent arrêtés par la page
  « One moment, please... » de l'hébergeur : dans votre navigateur, le code source de `/impact/go.php` doit
  contenir `var OUR_IMPACT = false`.

## 1. Ce que l'activation change

- `IMPACT_BETWEEN_US_ENABLED = true` ouvre `duo_*`, `lib_*` (lecture), `notify_*` et `play_draft_from_pack`.
- **Visible par tout le monde sur le Web** dès l'activation : lien « Between Us » dans l'en-tête et le pied de
  page de `/impact/`, page `/impact/go.php`. L'app Android 2.2.0 affiche son entrée dès que `lib_packs` répond ;
  l'app 2.1.0 n'appelle aucune de ces actions (aucun effet sur elle).
- Our Impact reste éteint (`IMPACT_OUR_IMPACT_ENABLED` absent = `false`) : `ourimpact_*` → 404 `disabled`.
- Aucun email ni push : les notifications Between Us sont uniquement dans l'application. Aucune migration de base.

## 2. Activer (cPanel, ~5 minutes, période calme)

1. **Sauvegarde de la base** (Terminal cPanel) :
   ```bash
   php ~/dehini-com/tools/impact/sauvegarde.php
   ```
   Elle écrit une copie vérifiée dans `~/backups/impact/`. Ne rien modifier dans `~/dehini-com`.
2. **Sauvegarde de la configuration** :
   ```bash
   cp ~/public_html/impact/config.php ~/backups/impact/config-avant-2.2.0.php
   ```
3. **Ajouter le drapeau** : Gestionnaire de fichiers cPanel → `public_html/impact/config.php` → Modifier, ajouter
   cette ligne à la fin (avant un éventuel `?>`) :
   ```php
   define('IMPACT_BETWEEN_US_ENABLED', true);
   ```
   Ne pas ajouter `IMPACT_OUR_IMPACT_ENABLED`. Ce fichier n'est jamais dans Git : le cron de déploiement ne le
   touche pas, la valeur reste en place après chaque fusion.
4. **Contrôle de syntaxe** :
   ```bash
   php -l ~/public_html/impact/config.php
   ```
   Attendu : `No syntax errors detected`. Sinon, remettre la copie de l'étape 2 immédiatement.

## 3. Vérifier (lecture seule, depuis n'importe quel ordinateur)

```bash
curl -s 'https://dehini.com/impact/api.php?action=me'
```
Attendu : `{"ok":true,...}` (le site répond toujours).

```bash
curl -s 'https://dehini.com/impact/api.php?action=lib_packs' | head -c 300
```
Attendu : `{"ok":true,"items":[{...` avec **au moins un pack** (Between Us actif). Une liste vide (`"items":[]`)
signifie que la bibliothèque n'a pas été importée : retirer le drapeau (§ 4) et demander une vérification
(l'action admin `mod_lib_reimport` réimporte sans rien écraser).

```bash
curl -s 'https://dehini.com/impact/api.php?action=ourimpact_my'
```
Attendu : `{"error":"disabled"}` (Our Impact toujours éteint). **Ce contrôle prouve aussi que le code de la PR #104
est en ligne** : avec l'ancien code, Our Impact suivrait le drapeau Between Us et répondrait autre chose (par
exemple `{"error":"auth"}`, 401). Toute autre réponse que `disabled` : retirer le drapeau immédiatement (§ 4).

Puis, dans un navigateur : `https://dehini.com/impact/` affiche le lien « Between Us » ; une partie complète
entre deux comptes de test (créer, partager le lien, rejoindre en invité, répondre, révélations, terminer) ;
aucune proposition Our Impact en fin de partie. Sur Android 2.2.0 (test fermé) : l'entrée « Between Us »
apparaît dans « Jouer », le lien `go.php?duo=…` ouvre l'app.

Surveiller 24 h : `~/impact-data/` (taille de la base), journal d'erreurs PHP de cPanel, file de modération.

## 4. Retour arrière (immédiat, sans perte de données)

Supprimer la ligne `define('IMPACT_BETWEEN_US_ENABLED', true);` de `public_html/impact/config.php` (ou remettre
`~/backups/impact/config-avant-2.2.0.php`). Effet immédiat : toutes les actions repassent en 404 `disabled`, le lien
Web et l'entrée Android disparaissent ; les parties, invitations et notifications déjà créées restent dans la base
et réapparaissent à la réactivation. Restaurer la sauvegarde de la base n'est utile qu'en cas de corruption
(procédure : `docs/impact-2.1.0-migration-v8.md` § retour arrière).

## 5. Our Impact (plus tard)

Reporté après 2.2.0. Son activation demandera une version des clients qui ré-affiche ses entrées (Web :
`OUR_IMPACT` dans `impact/go.php` ; Android : constante équivalente) puis
`define('IMPACT_OUR_IMPACT_ENABLED', true);` en plus du drapeau Between Us.
