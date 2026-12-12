# Impact Challenge 2.4.0 — déploiement serveur (DZSecurity) puis application

À faire **uniquement sur décision du propriétaire**. Aucun agent ne fusionne dans `main`, n'agit sur cPanel ni ne
publie sur Google Play (`AGENTS.md` § 3). État au 2026-12-12 : **serveur fusionné par le propriétaire** (PR #109,
`7946bf1`, 22:39 UTC) et en ligne (contrôle du § 4 réussi à 22:40 UTC) ; application fusionnée (PR #6), **ni
signée ni publiée**.

- Serveur : branche `claude/impact-2-4-0-journey` de `dehini31/dehini-com` (depuis `main` `1137484`, qui contient
  2.3.0, schéma v15).
- Application : branche `claude/impact-2-4-0-journey` de `dehini31/impact-challenge-android` (depuis `main`
  `998d7ff`, 2.3.0), **2.4.0 / versionCode 9**, `com.dehini.defiimpact` ; notes de version et rapport de tests :
  `docs/RELEASE_2.4.0.md` de ce dépôt.
- Contrat commun Android / Web : `docs/impact-2.4.0-contrat.md`.

## 1. Ordre obligatoire : serveur d'abord, application ensuite

L'application 2.4.0 appelle `duo_ready`, `duo_react` et `duo_ping`, qui n'existent que dans le serveur 2.4.0, et
envoie `X-Impact-Duo: 2`. Publier l'app avant le serveur casserait Between Us (les sessions resteraient
« chacun à son rythme » et le bouton « Je suis prêt·e » échouerait).

Le serveur 2.4.0 reste compatible avec les apps déjà installées (2.1.x à 2.3.0), avec ces limites connues :

- **Sessions existantes** (`flow = 0`) : inchangées pour tout le monde, chacun avance à son rythme comme avant ;
  l'app 2.4.0 les marque « Avant la mise à jour ».
- **Nouvelles sessions créées depuis une app 2.4.0 ou depuis la page Web** (`flow = 1`, parcours synchronisé) :
  une app 2.3.0 ou plus ancienne reçoit **426 `update_required`** et affiche son message d'erreur générique (elle
  ne connaît pas ce code). L'invitation n'est pas consommée : la personne peut ouvrir le même lien dans le
  navigateur (`/impact/go.php`) ou mettre l'application à jour.
- **Nouvelles sessions créées depuis une app 2.3.0** : `flow = 0` (ancien parcours), jouables par tous.
- Do You Know Me? : seul changement serveur, le titre par défaut d'un défi créé sans titre (« Connais-tu
  Mohammed ? », « هل تعرف محمد؟ », « Do you know Mohammed? ») ; les titres existants ne changent pas.

Between Us n'est visible que si `IMPACT_BETWEEN_US_ENABLED` est vrai sur le serveur (`docs/impact-2.2.0-activation.md`) ;
2.4.0 ne change pas cet interrupteur.

## 2. Ce qui change sur le serveur (liste exacte)

| Fichier | Changement |
|---|---|
| `impact/lib/bootstrap.php` | migration **v16** (additive) ; interrupteur `IMPACT_DUO_SYNC_ENABLED` (vrai par défaut) |
| `impact/lib/duo.php` | parcours synchronisé : rang commun, révélation quand les deux ont confirmé, « prêt » des deux avant le rang suivant, réactions, saisie et présence ; 426 pour les anciens clients sur une session synchronisée |
| `impact/api.php` | routes `duo_ready`, `duo_react`, `duo_ping` ; `rate()` referme sa lecture avant d'écrire (voir § 7) |
| `impact/lib/play.php` | `dykm_default_title` (titre par défaut dans la langue du défi, prénom de l'hôte seulement) |
| `impact/go.php` | page Web Between Us : parcours synchronisé, stations, réponses empilées, historique du plus récent au plus ancien, réactions, états d'attente et de reprise (ar/fr/en, RTL) |

Aucun changement de `config.php`, `.htaccess`, clé, client OAuth, Google ou interrupteur existant.

**Migration v16** (automatique à la première requête après le déploiement) : colonnes `duo_sessions.flow`,
`duo_sessions.cur_ord`, `duo_participants.typing_ord`, `duo_participants.typing_until` (toutes `DEFAULT 0` : chaque
session existante reste « historique ») ; tables `duo_ready` et `duo_reactions` (`ON DELETE CASCADE`). Aucune ligne
existante modifiée, aucune donnée supprimée. Testé : `tests/impact/migration_v16.sh` (code 2.4.0 sur une base v15
remplie par le code de production, puis code de production sur la base v16, puis restauration de la sauvegarde).

## 3. Avant la fusion (propriétaire, cPanel)

1. Sauvegarde de la base :
   ```bash
   php ~/dehini-com/tools/impact/sauvegarde.php
   ```
2. Rien d'autre : pas de nouvelle limite PHP, pas de nouveau dossier, pas de clé.

## 4. Déployer et vérifier (lecture seule)

Fusionner la PR du serveur, attendre ~10 minutes et un `~/deploy-dehini.log` vide, puis :

```bash
curl -s 'https://dehini.com/impact/go.php' | grep -c 'X-Impact-Duo'
```
Attendu : un nombre supérieur à `0` (la page Web 2.4.0 est en ligne ; l'ancienne page donne `0`). Les actions
`duo_*` répondent `401` sans session, quelle que soit la version : elles ne permettent pas ce contrôle sans compte.

Dans le navigateur, avec deux comptes de test (jamais un vrai lien d'invitation d'un utilisateur) : créer un
parcours sur `/impact/go.php`, l'ouvrir avec le second compte, répondre des deux côtés : la révélation n'apparaît
qu'après les deux confirmations, et la station suivante seulement après les deux « Je suis prêt·e ». Les robots de
vérification sont souvent arrêtés par la page « One moment, please... » de l'hébergeur : vérifier à la main.

## 5. Application (après le serveur)

1. Vérifier sur Play Console que le **versionCode 9** est libre (8 = 2.3.0 ; non vérifié depuis la session de
   développement).
2. Construire l'AAB signé 2.4.0 / 9 avec la clé d'upload habituelle (jamais dans le dépôt) : l'AAB livré par la
   session est **non signé**, il sert seulement de contrôle.
3. Piste de test fermé, puis production. Notes de version (≤ 500 caractères, ar/fr/en) : `docs/RELEASE_2.4.0.md`.

## 6. Suspendre ou revenir en arrière

- **Suspendre le parcours synchronisé sans redéployer** : ajouter dans `impact/config.php` du serveur
  ```php
  define('IMPACT_DUO_SYNC_ENABLED', false);
  ```
  Les nouvelles sessions redeviennent « chacun à son rythme » pour tout le monde (y compris les anciennes apps) ; les
  parcours synchronisés déjà commencés continuent ; rien n'est effacé. Retirer la ligne pour réactiver.
- **Code seul** : revenir au commit précédent de `main` (revert de la fusion). L'ancien code ignore les colonnes et
  tables v16 ; un parcours synchronisé y devient une session historique, sans réponse perdue ni révélation
  anticipée (vérifié par `migration_v16.sh`, code de production `1137484` sur une base v16 : 12/0).
- **Base** : restaurer la sauvegarde de l'étape 3.1 seulement en cas de nécessité (les données créées depuis
  seraient perdues ; restauration vérifiée identique table par table : 3/0).
- **Application** : une app 2.4.0 face à un serveur revenu en arrière voit ses nouvelles sessions en parcours
  historique ; `duo_ready`, `duo_react` et `duo_ping` échouent alors (404) : il faut donc suspendre l'app sur Play
  ou redéployer le serveur 2.4.0.

## 7. Correctif inclus : « database is locked »

La recette Web de 2.4.0 a trouvé un vrai défaut de concurrence : quand deux requêtes écrivaient en même temps (par
exemple deux confirmations simultanées), SQLite renvoyait parfois `500 database is locked`. Cause : une requête
`SELECT` lue sur une seule ligne (`fetch`) garde une lecture ouverte ; l'écriture suivante dans la même connexion
échoue alors immédiatement, sans attendre (`busy_timeout` ignoré). Correction : `closeCursor()` avant d'écrire dans
`rate()` (`impact/api.php`, utilisé par toutes les actions limitées) et dans `duo_answer`, `duo_skip`, `duo_react`.
Test déterministe : `tests/impact/duo_sync.php` bloque la base depuis une autre connexion pendant 0,8 s et vérifie
que réponse, saisie, prêt, réaction et présence attendent puis réussissent (échouait avant la correction).

**Non traité (risque connu)** : `impact/lib/play.php` contient aussi des écritures sous `BEGIN IMMEDIATE` qui n'ont
pas été auditées pour ce même défaut ; aucun échec observé dans ses tests.
