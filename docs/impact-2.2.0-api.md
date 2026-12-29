# Impact 2.2.0 — API serveur « Between Us » / Our Impact / bibliothèque / notifications

Référence des actions ajoutées par les incréments 1-5b (`docs/impact-2.2.0-spec.md`), pour les clients Web et
Android qui n'en consomment encore aucune. Toutes passent par `impact/api.php` (`?action=<nom>`, POST JSON sauf
indication contraire). `fail(code, http_status)` répond `{"error": code}` (plus `fields` pour un échec de
validation de champ, voir `duo_fail_fields()`), `ok(data)` répond `{"ok": true, ...data}`.

**Auto-vérification** : 12 `case` dans `duo_route()` + 2 actions pré-auth (`duo_guest_join`, `duo_invite_peek`
traitées avant le `switch`) = 14 actions duo_*. 22 `case` dans `ourimpact_route()` = 22 actions ourimpact_*.
3 `case` dans `notify_route()` = 3 actions notify_*. 4 `case` dans `lib_route()`'s switch + 1 action admin
(`mod_lib_reimport`, traitée avant le `switch`) = 5 actions lib_*/mod_lib_*. Plus `play_draft_from_pack`
(dans `play_route()`). **Total : 14 + 22 + 3 + 5 + 1 = 45 actions.**

Vérifié avec `grep -c "case '" impact/lib/duo.php impact/lib/ourimpact.php impact/lib/notify.php
impact/lib/library.php` → 12, 22, 3, 4 (= 41), plus les 4 hors-switch ci-dessus = 45. Chaque table ci-dessous
compte le même total par fichier (14 lignes duo_*, 22 lignes ourimpact_*, 3 notify_*, 5 lib_*/mod_lib_*, 1
play_draft_from_pack — hors ligne « défaut »).

## Gating par drapeau

`IMPACT_BETWEEN_US_ENABLED` (constante, `impact/lib/bootstrap.php`, défaut `false`) coupe en **404 `disabled`**
toutes les actions duo_*, ourimpact_*, notify_*, et les 4 actions lib_* du switch (`lib_templates`,
`lib_template`, `lib_packs`, `lib_pack`), ainsi que `play_draft_from_pack`. **Exception : `mod_lib_reimport`
n'est jamais gatée** — l'admin peut réimporter la bibliothèque même avec la fonctionnalité désactivée côté
joueurs (c'est voulu : préparer le contenu avant l'activation).

`IMPACT_OUR_IMPACT_ENABLED` (défaut `false`) : **Our Impact est reporté après 2.2.0**. Ses 20 actions `ourimpact_*`
exigent les **deux** constantes ; avec Between Us actif et Our Impact éteint, elles répondent 404 `disabled` et
aucune notification `ourimpact.*` n'est émise. Les clients 2.2.0 (Web `go.php`, Android) n'affichent ni entrée ni
proposition Our Impact ; le code reste en place. Activation en production : `docs/impact-2.2.0-activation.md`.

## Authentification

- **Tout POST** exige l'en-tête `X-Requested-With: impact` (sinon 403 `generic`), et pour un compte connecté
  l'en-tête `X-CSRF` égal au `csrf` reçu à la connexion ou via `me` (sinon 401 `auth`). Session : cookie
  `impact_sid` (Web) ou en-tête `X-Impact-Token` + `X-Impact-App: 1` (Android). `ok()` = `{"ok": true, ...}`,
  `fail()` = `{"error": code}` (+ `fields` pour la validation de champ).
- `rate(clé, max, fenêtre)` compte **par IP** (la clé est toujours suffixée par un hachage de l'IP) ; dépassement
  = 429 `rate`.
- `require_user()` — compte connecté (cookie de session), sans condition de rôle.
- `require_admin()` — session admin (mot de passe unique, pas de rôles — voir limite notée dans HANDOFF pour
  l'incrément 5c).
- Pré-auth (aucun compte requis) : `duo_guest_join` (crée le compte invité et ouvre sa session dans le même
  appel), `duo_invite_peek` (aperçu minimal avant de décider).
- `play_draft_from_pack` utilise `social_user()` (pas `require_user()`) — même règle d'auth que le reste de
  `play.php` pour les actions liées au contenu social/jeu.

## `DUO_MODES` (6, `impact/lib/duo.php`)

`how_well_do_you_know_me`, `what_connects_us`, `do_you_remember`, `things_i_never_told_you`,
`our_impact_on_each_other`, `mixed` (composition libre de modèles ; jamais disponible comme pack, voir
`duo_build_questions()`). `OURIMPACT_PROMPT_MODES` (`ourimpact.php`) reprend les 5 premiers, sans `mixed`
(un prompt "question du jour" n'est jamais mixte). `DUO_PLAY_MODES` : `direct`, `async`, `single_phone` — trois
façons de jouer la même session côté serveur, différence purement d'interface client.

## Notifications effectivement émises (14 sur 24, `impact/lib/notify.php`)

Émis en temps réel aujourd'hui : `duo.invitation_received`, `duo.invitation_accepted`, `duo.invitation_declined`,
`duo.invitation_revoked`, `duo.session_started` (hôte + partenaire), `duo.session_canceled`,
`duo.session_completed` (hôte + partenaire), `ourimpact.space_proposed`, `ourimpact.space_accepted`,
`ourimpact.space_declined`, `ourimpact.space_closed`, `ourimpact.memory_proposed`, `ourimpact.goal_updated`,
`ourimpact.message_received`.

**10 différés** (cron ou anti-spam non construits) : `duo.invitation_expiring`, `duo.invitation_expired`,
`duo.session_reminder`, `duo.resume_available` (scan cron) ; `duo.partner_answered`, `duo.reveal_ready`,
`duo.next_question` (anti-spam/regroupement) ; `ourimpact.daily_question`, `ourimpact.weekly_challenge` (tick
cron quotidien). `duo.session_ready` existe dans le registre mais n'est jamais émis séparément — fusionné dans
`duo.session_started`, donc **pas compté dans les 14**.

**Important pour tout client** : `notify_list.items[].text` est déjà rendu (ar/fr/en) par `notify_render()` et
**contient un nom choisi par l'utilisateur** (pseudonyme ou nom de profil, substitué depuis `ref.actor`) — à
afficher comme texte brut, jamais injecté comme HTML.

---

## `duo_*` (`impact/lib/duo.php`, dispatch `duo_route()`)

| Action | Auth | Méthode | Paramètres | `fail()` possibles |
|---|---|---|---|---|
| `duo_guest_join` | aucune (pré-auth) | POST | `token`, `terms` (truthy), `birth_date` (`AAAA-MM-JJ`, ≥ `DUO_MIN_AGE`=16), `pseudonym`, `lang`? | `not_found`(404) jeton invalide/expiré/pas externe ; `invalid`(400, `fields`) conditions/âge/pseudo manquants ; `invalid`(400) session plus « invited » (annulée/déjà rejointe — vérifié **avant** de créer le compte invité), déjà hôte ou déjà participant ; `full`(409) session déjà à 2 ; `rate`(429, 30/60 s par IP) |
| `duo_invite_peek` | aucune (pré-auth) | GET | `token` | `invalid`(400) token vide ; `not_found`(404) invalide/expiré |
| `duo_create` | user | POST | `mode` (∈ `DUO_MODES`), `play_mode` (∈ `DUO_PLAY_MODES`), `pack_id`? ou `template_ids[]`, `relation`?, `lang`? | `invalid`(400, `fields`) mode/play_mode invalides ; `invalid`(400) `mixed`+pack_id, ou aucun template ; `not_found`(404) pack/template introuvable ou sans version publiée |
| `duo_my` | user | GET | — | — |
| `duo_invite_internal` | user, hôte | POST | `session` (id ou code), `target_uid` | `auth`(403) pas l'hôte ; `invalid`(400) session pas `draft` ; `invalid`(400, `fields`) cible manquante/soi-même ; `not_found`(404) session/cible introuvable ; `blocked`(403) blocage existant |
| `duo_invite_external` | user, hôte | POST | `session` | `auth`(403) pas l'hôte ; `invalid`(400) session pas `draft` ; `not_found`(404) |
| `duo_invite_revoke` | user, hôte | POST | `invite_id` | `not_found`(404) ; `auth`(403) pas l'hôte |
| `duo_invites_pending` | user | GET | — | — |
| `duo_accept` | user | POST | `invite_id` (interne) OU `token` (externe) | `not_found`(404) invitation introuvable/expirée/révoquée ; `auth`(403) token interne pour un autre destinataire ; `invalid`(400) session plus « invited », déjà hôte/participant ; `blocked`(403) blocage entre hôte et invité ; `full`(409) session déjà à 2 |
| `duo_decline` | user | POST | `invite_id` OU `token` | `not_found`(404) |
| `duo_state` | user, participant | GET | `session`, `lang`? | `not_found`(404) ; `auth`(403) pas participant |
| `duo_answer` | user, participant | POST | `session`, `ord`, `option_key`? (requis si `single_choice`/`impact`), `text`? (requis si `open`), `share`? (`private`\|`shared`, défaut `shared`), `lang`? | `not_found`(404) session/rang/option ; `auth`(403) pas participant ; `invalid`(400) session pas `in_progress` ; `invalid`(400, `fields`) option/texte manquant ou option inconnue ; `locked`(409) déjà verrouillé |
| `duo_skip` | user, participant | POST | `session`, `ord` | `not_found`(404) ; `auth`(403) ; `invalid`(400) session pas `in_progress` ; `locked`(409) |
| `duo_cancel` | user, participant | POST | `session` | `not_found`(404) ; `auth`(403) ; `invalid`(400) session pas `draft`/`invited`/`in_progress` (ex. déjà `completed`/`canceled`). Révoque aussi toute invitation encore `pending` |
| *(défaut)* | — | — | — | `unknown`(404) |

Réponses : `duo_session_public()` (`id`, `code`, `mode`, `play_mode`, `relation`, `lang`, `status`, `role`,
`is_host`, `has_partner`, `total`, `my_progress`) enveloppe toute session renvoyée (`duo_create`, `duo_my.items[]`,
`duo_accept`, `duo_state.session`). `duo_question_for()` (dans `duo_state.questions[]`, `duo_answer.question`,
`duo_skip` n'en renvoie pas) : `ord`, `template_id`, `stable_id`, `mode`, `type`, `text`, `options[]`,
`mine[]` (mes réponses verrouillées à ce rang), `partner_locked` (bool), `revealed` (bool — jamais vrai avant
que les deux aient verrouillé **et** jamais si bloqué), `partner[]` (vide tant que non révélé, filtré sur
`share != 'private'` ensuite). `duo_invite_external` → `{token, link, expires_at}`. `duo_invite_internal` →
`{invite_id}`. `duo_invites_pending` → `{items: [{invite_id, session_id, code, mode, play_mode, relation, lang,
host_name}]}`.

Statuts de session : `draft` → `invited` → `in_progress` → `completed`/`canceled`. `duo_guest_join` connecte
automatiquement le nouveau compte invité (`signed_in()`), la réponse suit le format standard de connexion, pas
`ok()`.

---

## `ourimpact_*` (`impact/lib/ourimpact.php`, dispatch `ourimpact_route()`)

Toutes les 20 actions exigent `require_user()`, sans exception pré-auth ; toutes gatées par
`IMPACT_BETWEEN_US_ENABLED` **et** `IMPACT_OUR_IMPACT_ENABLED` (reporté, éteint en 2.2.0).

| Action | Méthode | Paramètres | `fail()` possibles |
|---|---|---|---|
| `ourimpact_propose` | POST | `session` (session duo `completed`) | `not_found`(404) ; `invalid`(400) session pas `completed` ou sans partenaire ; `exists`(409) espace déjà `proposed`/`active` entre ces deux comptes |
| `ourimpact_accept` | POST | `space` | `not_found`/`auth` (membre requis) ; `invalid`(400) espace pas `proposed`, ou l'auteur de la proposition tente d'accepter lui-même |
| `ourimpact_decline` | POST | `space` | idem `ourimpact_accept` |
| `ourimpact_leave` | POST | `space` | `invalid`(400) espace pas `proposed`/`active` |
| `ourimpact_my` | GET | — | — |
| `ourimpact_get` | GET | `space` (nom réel du paramètre GET : `?space=`) | `not_found`/`auth` |
| `ourimpact_history` | GET | `space` | `not_found`/`auth` |
| `ourimpact_settings` | POST | `space`, `daily_question`?, `weekly_challenge`? (bool) | `invalid`(400) espace pas `active` |
| `ourimpact_memories_list` | GET | `space`, `limit`? (≤50), `offset`? | `not_found`/`auth` |
| `ourimpact_memory_add` | POST | `space`, `title`?, `text`?, `memory_date`? (`AAAA-MM-JJ`) | `invalid`(400) espace pas `active` ; `invalid`(400, `fields`) date invalide, ou titre+texte vides |
| `ourimpact_memory_edit` | POST | `id`, `title`?, `text`?, `memory_date`? | `not_found`(404) ; `auth`(403) pas l'auteur ; `invalid`(400, `fields`) date invalide |
| `ourimpact_memory_delete` | POST | `id` | `not_found`(404) ; `auth`(403) pas l'auteur |
| `ourimpact_goals_list` | GET | `space` | `not_found`/`auth` |
| `ourimpact_goal_add` | POST | `space`, `title`, `target_date`? | `invalid`(400) espace pas `active` ; `invalid`(400, `fields`) titre vide ou date invalide |
| `ourimpact_goal_done` | POST | `id` | `not_found`(404) ; `auth`(403) pas membre ; `invalid`(400) espace pas `active` ou objectif pas `active` |
| `ourimpact_goal_abandon` | POST | `id` | `not_found`/`auth` ; `invalid`(400) déjà `abandoned` |
| `ourimpact_messages_list` | GET | `space`, `limit`? (≤50), `before_id`? | `not_found`/`auth` |
| `ourimpact_message_send` | POST | `space`, `text` | `invalid`(400) espace pas `active` ; `invalid`(400, `fields`) texte vide ; `rate`(429, 30/60 s par IP) |
| `ourimpact_message_delete` | POST | `id` | `not_found`(404) ; `auth`(403) pas membre ou pas l'expéditeur |
| `ourimpact_prompt` | GET | `space`, `kind` (`daily`\|`weekly`), `lang`? | `invalid`(400) `kind` invalide ou espace pas `active` ; `disabled`(404) opt-in pas accordé **des deux côtés** (≠ drapeau coupé : le client se fie à `daily_question && daily_question_partner` de `ourimpact_get`) ; `not_found`(404) aucun modèle disponible (pool épuisé ou toutes versions archivées) |
| `ourimpact_prompt_answer` | POST | `space`, `kind`, `option_key`?, `text`?, `lang`? | `invalid`(400) espace pas `active`, `kind` invalide ; `not_found`(404) prompt pas encore créé (appeler `ourimpact_prompt` d'abord) ; `invalid`(400, `fields`) option/texte manquant ; `locked`(409) déjà verrouillé |
| `ourimpact_export` | GET | `space` | `not_found`/`auth` |
| *(défaut)* | — | — | `unknown`(404) |

Réponses : `ourimpact_public()` (toute action qui renvoie `space`) : `id`, `status` (`proposed`/`active`/
`declined`/`closed`), `relation`, `lang`, `is_proposer`, `partner_name`, `daily_question`/`_partner`,
`weekly_challenge`/`_partner` (opt-in de chaque côté), `created`, `accepted_at`, `closed_at`, `close_reason`.
`ourimpact_prompt_view()` (dans `ourimpact_prompt`/`ourimpact_prompt_answer`) : même structure de révélation
différée que `duo_question_for()` — `mine`, `partner_locked`, `revealed`, `partner` (`null` tant que non révélé).
`ourimpact_export` renvoie `{space, memories[], goals[], messages[]}` — lecture seule, pas de suppression.

---

## `notify_*` (`impact/lib/notify.php`, dispatch `notify_route()`)

Toutes exigent `require_user()`, gatées par `IMPACT_BETWEEN_US_ENABLED`.

| Action | Méthode | Paramètres | `fail()` possibles |
|---|---|---|---|
| `notify_list` | GET | `lang`?, `limit`? (≤100, défaut 30), `offset`? | `disabled`(404) seulement (pas d'autre échec propre à l'action) |
| `notify_mark_read` | POST | `all`? (bool, marque tout) OU `id` (une seule) | `generic`(405) si appelée en GET |
| `notify_prefs` | GET ou POST | (POST, champs absents = inchangés) `quiet_start`?, `quiet_end`? (minutes depuis minuit, -1..1439, -1 = désactivé), `mute`? (array de `kind` à couper) | `invalid`(400) plage d'heures hors -1..1439 |
| *(défaut)* | — | — | `unknown`(404) |

Réponses : `notify_list` → `{items: [{id, kind, text, ref, created, read}], unread}` — `text` déjà rendu, voir
avertissement plus haut. `notify_prefs` (GET comme après un POST) → `{quiet_start, quiet_end, mute[], events[]}`
(`events` = liste complète des 24 clés `NOTIFY_EVENTS`, pour construire l'UI de préférences même pour les
10 événements pas encore émis). **Les heures calmes (`quiet_start`/`quiet_end`) sont stockées mais pas encore
appliquées** — `notify()` ne les consulte pas aujourd'hui.

---

## `lib_*` / `mod_lib_*` (`impact/lib/library.php`, dispatch `lib_route()`)

| Action | Auth | Gating | Méthode | Paramètres | `fail()` possibles |
|---|---|---|---|---|---|
| `mod_lib_reimport` | `require_admin()` | **jamais gatée** | POST | — | `generic`(405) si GET |
| `lib_templates` | aucune (lecture publique) | gatée | GET | `mode`?, `limit`? (≤100), `offset`?, `lang`? | — |
| `lib_template` | aucune | gatée | GET | `id`, `lang`? | `not_found`(404) introuvable, pas publié, ou plus aucune version publiée |
| `lib_packs` | aucune | gatée | GET | `mode`?, `lang`? | — |
| `lib_pack` | aucune | gatée | GET | `id` ou `slug`, `lang`? | `not_found`(404) pack introuvable, ou un item du pack sans version publiée |
| *(défaut)* | — | — | — | — | `unknown`(404) |

Réponses : `lib_templates` → `{items: [...résumé], total, limit, offset}` (résumé = `id`, `stable_id`, `mode`,
`type`, `theme`, `sensitivity`, `text`). `lib_template`/`lib_pack`'s items → détail complet (`lib_template_detail()`:
ajoute `min_age`, `version`, `version_id`, `options[]`). `lib_packs` → `{items: [{id, slug, mode, size, name}]}`.
`lib_pack` → `{item: {id, slug, mode, size, name, questions: [...détail]}}`. `mod_lib_reimport` → `{stats}`
(statistiques de `impact_seed_library()` — compteurs d'insertion/mise à jour).

**Statut de version (incrément 5b)** : toute sélection « nouvelle session/prompt » (`lib_latest_version()`,
les listes `lib_templates`/`lib_template`/`lib_pack`, les sélecteurs de `duo_build_questions()` et
`ourimpact_pick_template()`) ne considère que `lib_versions.status = 'published'`. Une session déjà démarrée ou
un prompt déjà créé (`duo_question_for`, `ourimpact_prompt_view`) continue de lire sa version figée par
`version_id`, **sans ce filtre** — une version archivée après coup reste lisible dans l'historique déjà créé.

---

## `play_draft_from_pack` (`impact/lib/play.php`, dispatch `play_route()`)

| Action | Auth | Gating | Méthode | Paramètres | `fail()` possibles |
|---|---|---|---|---|---|
| `play_draft_from_pack` | `social_user()` | gatée | POST | `id` (brouillon `DRAFT` existant, créé via `play_draft_save`), `pack_id`, `correct` (map `stable_id => option_key`, vraies réponses de l'hôte), `lang`? | `disabled`(404) ; `invalid`(400) `id` manquant ; `not_found`(404)/`auth` via `own_game()` ; `locked`(409) brouillon pas `DRAFT` ; `rate`(429, 600/h par compte et par IP) ; erreurs de `group_pack_questions()` (ex. `not_found` si un modèle du pack n'a plus de version publiée) |

Gèle le texte et le mélange des options du pack à cet instant précis (`group_pack_questions()`), écrit dans le
même `games.draft` que la saisie manuelle de brouillon (même moteur de partie, aucun changement). Réponse :
`{id, saved_at, draft, errors}` (même forme que `play_draft_save`).

## Détection côté client

La production est en DB v8, sans aucune de ces routes : une action inconnue y répond 404 `not_found`. Drapeau coupé : 404 `disabled`. Un client (Web ou Android) traite les deux de la même façon — il masque l'interface 2.2.0 et laisse les écrans existants intacts.
