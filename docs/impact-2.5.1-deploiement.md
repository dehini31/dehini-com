# Impact Challenge 2.5.1 : déploiement du serveur

Branche `claude/impact-2-5-1` (dépôt `dehini31/dehini-com`), partie de `main` `6e33a23` (2.5.0, base v17).
**Point de retour** : `6e33a23` (code) et la sauvegarde SQLite prise juste avant la fusion (données).
Rien n'est déployé tant que le propriétaire n'a pas fusionné. Fusionner dans `main`, c'est déployer : le cron
copie le code en moins de 5 minutes.

## Ce qui change

- **Suppression pour tous** (propriétaire seulement) : `circle_delete` (cercle personnel), `play_delete` (défi,
  quel que soit son état), `duo_delete` (parcours Between Us, hôte). Un élément encore ouvert est d'abord annulé
  comme avant : défis du cercle annulés, joueurs prévenus, invitations Between Us révoquées, partenaire prévenu une
  fois (`duo.session_canceled`).
- **Retrait de son propre historique** (membres) : `play_hide_game` (défi terminé ou annulé), `duo_hide` (parcours
  clos). Pour un élément en cours, la réponse est `409 active` : on le quitte d'abord avec `circle_leave`,
  `play_leave` ou `duo_cancel`, qui existent déjà.
- **Suppression douce** : rien n'est effacé de la base. Les lignes supprimées ne sont plus servies à personne :
  listes, liens directs, messages et notes vocales répondent `404`. Un tiers reçoit `403` ou `404`.
- Nouveaux champs **additifs** `can_delete` / `can_hide` dans les cartes de cercle, de défi et de parcours.
  L'application 2.5.0 les ignore (`ignoreUnknownKeys` : vérifié dans le code 2.4.0, *non vérifié* dans 2.5.0, dont
  le code source n'est pas sur GitHub).
- Web `/impact/go.php` : bouton « Supprimer » (hôte) ou « Retirer » (partenaire, parcours clos), avec
  confirmation, en ar/fr/en.
- **Conversation Between Us** (décision I15) : texte (`duo_msgs`, `duo_msg_send`, `duo_msg_delete`) et notes vocales
  existantes, ouvertes **avant la réponse, pendant l'attente et après la fin**, dès que deux personnes sont dans le
  parcours (statut `in_progress` ou `completed`, pas de blocage, pas « un seul téléphone »). La conversation est
  **séparée de la révélation** : elle ne lit ni n'envoie aucune réponse, et ne change ni la progression ni le score.
  Le partenaire reçoit au plus une notification dans l'application par heure et par parcours
  (`duo.message_received`, sans le contenu). Pas de push natif. Champs additifs `chat` (conversation ouverte) et
  `unread` (messages et notes vocales non lus) dans la carte du parcours.
- Migration **v18** additive et idempotente : colonnes `deleted` (horodatage, 0 = visible) sur `circles`, `games`
  et `duo_sessions`, la table `user_hidden`, la table `duo_msgs` (supprimée en cascade avec sa session) et la
  colonne `duo_participants.chat_seen`. Aucune ligne existante n'est modifiée.

Contrat des actions (toutes en `POST`, session, en-tête CSRF) :

| Action | Corps | Qui | Réponses |
|---|---|---|---|
| `circle_delete` | `{id}` | propriétaire d'un cercle personnel | `ok`, 403 `forbidden`, 404 |
| `play_delete` | `{id}` | organisateur | `ok`, 404 |
| `play_hide_game` | `{id}` | organisateur ou joueur, défi `FINISHED`/`CANCELLED` | `ok`, 409 `active`, 404 |
| `duo_delete` | `{session}` | hôte (`host_uid`) | `ok`, 403 `forbidden`/`auth`, 404 |
| `duo_hide` | `{session}` | participant, session close | `ok`, 409 `active`, 403, 404 |
| `duo_msgs` (GET) | `?session=&after=&read=1` | participant, conversation ouverte | `{items, partner_seen, now, voice}`, 403 `chat_closed`/`auth`, 404 |
| `duo_msg_send` | `{session, body ≤ 1000, nonce 32 hex}` | idem ; idempotent par `nonce` ; 120/heure | `{msg}`, 422, 429, 403, 404 |
| `duo_msg_delete` | `{session, id}` | auteur du message | `ok`, 404 |

## Avant la fusion (propriétaire)

1. Sauvegarde, dans le terminal cPanel :

   ```bash
   php ~/dehini-com/tools/impact/sauvegarde.php
   ```

   Vérifier `integrity_check : ok` et `version du schéma : 17`, puis noter le chemin et l'empreinte. Ne pas fusionner si
   la sauvegarde échoue.
2. Facultatif, conseillé : répéter la migration sur une **copie** de la sauvegarde (hors `public_html`, sans
   `config.php` dans le dossier de code) avec `tools/impact/verifier-migration.php`, en suivant l'exemple en tête du
   fichier. Attendu : tables d'avant identiques, schéma 18, `integrity_check : ok`.
3. Relire la PR et les résultats de tests (`HANDOFF.md`).

## Après la fusion (lecture seule)

```bash
tail -n 20 ~/deploy-dehini.log
```

```bash
curl -s https://dehini.com/impact/go.php | grep -c duo_delete
```

```bash
php -r '$d = new PDO("sqlite:" . getenv("HOME") . "/impact-data/impact.sqlite", null, null, [PDO::SQLITE_ATTR_OPEN_FLAGS => PDO::SQLITE_OPEN_READONLY]); echo $d->query("PRAGMA user_version")->fetchColumn(), " ", $d->query("PRAGMA integrity_check")->fetchColumn(), "\n";'
```

Attendu : aucune erreur dans le journal, `1` (nouveau `go.php` en ligne), puis `18 ok` une fois qu'une requête a
été faite sur le site. La base migre toute seule à la première requête ; la commande ci-dessus ouvre la base en
lecture seule. Si `IMPACT_DB_PATH` est défini ailleurs dans `config.php`, utiliser ce chemin.

## Messages vocaux : action du propriétaire (cause de « pas de micro » en 2.5.0)

Constat du 2026-12-13, en lecture seule : en production, `media_voice_list` avec `X-Impact-Media: 1` répond
`404 not_found`. Le serveur a donc `IMPACT_MEDIA_ENABLED` désactivé : `me` renvoie `voice_notes: false` et
l'application cache le micro, comme prévu. Ce n'est pas un bug, et le code ne force pas la capacité à vrai.
Pour activer les médias (guide 2.5.0) : vérifier PHP/GD (`php -m`), faire une sauvegarde, puis ajouter
`define('IMPACT_MEDIA_ENABLED', true);` dans le fichier privé `~/public_html/impact/config.php` et vérifier sa syntaxe
avec `php -l`. Ne jamais mettre `config.php` dans Git. Ensuite :

- **Cercles** : la voix est désactivée par défaut à la création ; le propriétaire du cercle l'active.
- **Between Us** : deux comptes enregistrés (pas d'invité), pas en mode « un seul téléphone », parcours en cours ou
  terminé. Depuis 2.5.1 (I15), l'envoi ne dépend plus de la révélation : une note vocale est un message de la
  conversation, pas une réponse, et l'application 2.5.1 montre le micro dans la carte « Conversation ».
- L'application doit envoyer `X-Impact-Media: 1` (et `X-Impact-Duo: 2` pour Between Us).

## Suspension et retour arrière

- **Code seul** : revenir à `6e33a23`. L'ancien code ouvre la base v18 sans migration descendante (testé :
  `tests/impact/migration_v18.py`). Les éléments supprimés entre-temps **réapparaissent** alors (les cercles
  supprimés réapparaissent archivés), sans perte de données. Les retraits d'historique sont ignorés ; les messages
  de conversation restent dans `duo_msgs` sans être servis, et l'envoi de notes vocales Between Us redevient
  limité à après la révélation.
- **Données** : restaurer la sauvegarde seulement sur décision explicite, car les écritures faites après la
  sauvegarde seraient perdues.

## Tests (faux hébergement, jamais la production)

- `tests/impact/run.sh` : toutes les suites, dont la nouvelle `delete.php` (73 contrôles : suppression,
  masquage, conversation) et `web.js` (bouton web, conversation entre deux navigateurs).
- Application : `DeleteChatE2ETest` (dépôt Android) contre une copie locale de ce serveur
  (`tools/e2e/impact-server.sh`).
- Migrations : `tests/impact/migration.sh`, `tests/impact/migration_v16.sh`, `python3 tests/impact/migration_v17.py <php>`,
  `python3 tests/impact/migration_v18.py <php>`, et `python3 tests/impact/media_local.py <php>`.
