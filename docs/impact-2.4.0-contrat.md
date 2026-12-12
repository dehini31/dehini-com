# Impact Challenge 2.4.0 — contrat serveur « Between Us » (parcours synchronisé)

Contrat commun à l'application Android et à la page Web `impact/go.php`. Code : `impact/lib/duo.php`
(`duo_sync_*`, `duo_ready_action`, `duo_react`, `duo_ping`), migration `migrate_v16` dans `impact/lib/bootstrap.php`.
Tests : `tests/impact/duo_sync.php` (DUO-01 à DUO-14), `tests/impact/migration_v16.sh` (REG-04).

## 1. Principe

- Between Us reste **strictement privé entre deux personnes** (quels que soient leur genre ou leur relation).
- **Progression synchronisée** : le rang N+1 n'existe pour personne tant que les deux n'ont pas confirmé leur
  réponse au rang N, vu la révélation et dit « je suis prêt·e à continuer ».
- Le serveur est la seule source de vérité du rang (`duo_sessions.cur_ord`) ; aucun client ne peut le contourner
  (API directe comprise).
- Aucun brouillon, aucun texte en cours de saisie, aucune longueur ne quitte jamais l'appareil : « est en train
  d'écrire » est un simple drapeau à durée de vie courte.
- Aucune note de compatibilité, aucun export, aucun audio, aucune promesse de chiffrement de bout en bout ni de
  notification push : seules les notifications internes existantes (centre de notifications et e-mail selon les
  préférences) sont utilisées.

## 2. Versions de protocole et compatibilité

| Élément | Valeur |
|---|---|
| En-tête envoyé par les clients 2.4.0 (Android et Web) | `X-Impact-Duo: 2` sur **chaque** appel |
| `duo_sessions.flow` | `0` = historique (chacun avance à son rythme : toutes les sessions d'avant 2.4.0) ; `1` = synchronisé |
| Création | `duo_create` crée `flow = 1` si l'en-tête vaut ≥ 2 **et** `IMPACT_DUO_SYNC_ENABLED` (vrai par défaut) ; sinon `flow = 0` |
| Client 2.3.0 sur une session `flow = 1` | **426 `update_required`** pour `duo_state`, `duo_answer`, `duo_skip`, `duo_accept`, `duo_guest_join` (vérifié avant toute écriture : l'invitation n'est pas consommée, aucun compte invité créé) et les nouvelles actions. `duo_my`, `duo_cancel`, `duo_invite_*` restent permis |
| Client 2.4.0 sur une session `flow = 0` | ancienne forme inchangée (`questions[]`, chacun à son rythme) ; `session.flow = 0` permet d'afficher la mention « session d'avant la mise à jour » |
| Suspension | `define('IMPACT_DUO_SYNC_ENABLED', false);` dans `impact/config.php` : nouvelles sessions en `flow 0` pour tout le monde ; les parcours synchronisés déjà commencés continuent, rien n'est effacé |

## 3. Phases d'une session synchronisée

`journey.phase`, calculée par le serveur pour la personne qui demande :

| Phase | Sens |
|---|---|
| `invite` | session créée, partenaire pas encore arrivé |
| `answer` | rang N ouvert, je n'ai pas encore confirmé |
| `waiting` | j'ai confirmé N, mon partenaire pas encore (« ta réponse est enregistrée ») |
| `reveal` | les deux ont confirmé N : révélation, réactions, « je suis prêt·e » |
| `done` | les deux ont dit prêt au dernier rang |
| `closed` | annulée, ou partenaire bloqué : plus aucun contenu |

## 4. Actions

Toutes en `POST` JSON (sauf `duo_state` en `GET`), avec session Impact et CSRF comme les autres actions `duo_*`.

| Action | Corps | Réponse | Erreurs |
|---|---|---|---|
| `duo_state` | `?session=ID&lang=fr` | charge utile synchronisée (§ 5) | 426, 403, 404 |
| `duo_answer` | `{session, ord, option_key \| text, share: shared \| private}` | charge utile synchronisée | `not_current` 409 (rang ≠ N), `locked` 409 (déjà confirmée : le client la traite comme déjà enregistrée), `invalid` 400 |
| `duo_skip` | `{session, ord}` | charge utile synchronisée | idem |
| `duo_ready` | `{session, ord}` | charge utile synchronisée | `not_revealed` 409 (avant les deux verrous), `not_current` 409 ; idempotent pour un rang passé ou une session terminée |
| `duo_react` | `{session, ord, emoji}` ; `emoji` ∈ `❤️ 😊 🤗 😮 👏`, `''` retire | `{ord, reactions: {mine, partner}}` | `not_revealed` 409, `invalid` 400 ; 60/min |
| `duo_ping` | `{session, ord, typing: bool, leave: bool}` | `{now}` | 120/min ; `typing` ignoré hors du rang courant ou après confirmation |

Transitions (sous `BEGIN IMMEDIATE`, `UPDATE … WHERE cur_ord = N`) : la seconde confirmation révèle N une seule
fois ; le second « prêt » fait passer les deux à N+1 une seule fois, ou termine la session au dernier rang.
Deux appels simultanés ne produisent jamais deux transitions ni deux notifications (vérifié en parallèle).

## 5. Charge utile synchronisée (`duo_state`, `duo_answer`, `duo_skip`, `duo_ready`)

```json
{
  "session": { "id": 12, "flow": 1, "ord": 2, "phase": "answer", "me_ready": false,
               "shared_progress": 1, "partner_name": "Lina", "total": 5, "status": "in_progress", "…": "…" },
  "questions": [],
  "total": 5,
  "journey": {
    "flow": 1, "phase": "answer", "ord": 2, "total": 5, "done": 1,
    "me": { "locked": false, "ready": false },
    "partner": { "joined": true, "name": "Lina", "locked": true, "ready": false,
                 "typing": false, "presence": "online" },
    "reactions": ["❤️", "😊", "🤗", "😮", "👏"],
    "typing_ttl": 12, "presence_ttl": 45, "now": 1797104761
  },
  "current": { "ord": 2, "text": "…", "type": "single_choice", "options": [{"id": "1", "text": "…"}],
               "mine": [], "partner_locked": true, "partner": [], "revealed": false, "partner_share": null, "reactions": { "mine": null, "partner": null } },
  "history": [ { "ord": 1, "…": "rangs déjà révélés, du plus récent au plus ancien" } ]
}
```

- `current` : la question du rang N (absente hors `in_progress`). `partner` reste vide tant que `revealed` est faux.
- `partner_share` : `shared`, `private` ou `skip` après révélation — un **statut** seulement ; le contenu d'une
  réponse privée ne sort jamais.
- `history` : rangs < N, décroissants ; tous les rangs (décroissants) une fois terminée ; vide si annulée/bloquée.
- `partner.presence` : `online` si un signe de vie a moins de `presence_ttl` s ; `offline` s'il est plus ancien ;
  `unknown` si aucun signe n'a jamais été reçu (jamais de faux « en ligne »).
- `partner.typing` : vrai seulement pendant `typing_ttl` s après le dernier `duo_ping typing=true` au rang N, et
  jamais après confirmation.
- `duo_invite_peek` ajoute `host_name` et `flow` ; `duo_my` donne pour chaque session `flow`, `ord`, `phase`,
  `me_ready`, `shared_progress`, `partner_name` (null si bloqué ou pas encore arrivé) et `updated`.

## 6. Notifications (types existants, textes génériques, sans contenu)

| Type | Destinataire | Déduplication |
|---|---|---|
| `duo.reveal_ready` | la personne qui avait confirmé la première, quand l'autre confirme | `session:ID:reveal:N` |
| `duo.next_question` | la personne qui attendait, quand le rang suivant s'ouvre | `session:ID:next:N+1` |
| `duo.session_completed` | les deux | `session:ID:completed` |

Les réactions et la saisie ne notifient jamais. Un compte bloqué ou une notification coupée n'est jamais notifié.

## 7. Données (migration v16, additive)

- `duo_sessions.flow`, `duo_sessions.cur_ord` (INTEGER NOT NULL DEFAULT 0) : toute session existante reste `0`.
- `duo_participants.typing_ord`, `typing_until` ; `last_seen` (déjà présent depuis v10) est enfin écrit.
- `duo_ready(session_id, ord, uid, at)` et `duo_reactions(session_id, ord, uid, emoji, at)`, clé primaire
  `(session_id, ord, uid)`, `ON DELETE CASCADE` : supprimer un compte ou une session les supprime.

## 8. Retour arrière

- **Code seul** : l'ancien code ignore les nouvelles colonnes et tables ; un parcours synchronisé devient une
  session historique (aucune réponse perdue, aucune révélation anticipée : l'ancien code ne révèle un rang que
  lorsque les deux y ont répondu). Vérifié par `tests/impact/migration_v16.sh` (code de production `1137484` sur
  une base v16).
- **Base** : restaurer la sauvegarde prise avant la mise à jour (`tools/impact/sauvegarde.php`) ; vérifié
  identique, table par table.
- **Suspension sans retour arrière** : `IMPACT_DUO_SYNC_ENABLED` à `false` (§ 2).
