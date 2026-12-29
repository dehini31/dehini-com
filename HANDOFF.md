## 2026-12-29 | Claude Code | claude/funny-fermi-v7vhfr (Impact : « Between Us » retiré du menu)

Demande du propriétaire : ne plus montrer « Between Us » dans la navigation du site. Décision I18. Retiré de l'en-tête et du
bas de page de `impact/index.html` ; `go.php` et l'API inchangés ; `tests/impact/web.js` vérifie l'absence du lien (suite
`web` déjà en échec plus loin avant ce changement, non relancée). Vérifié en local : 18 affichages (fr/ar/en, 375 à 1916 px),
`baynana_web.py` (invité sans compte sur mobile) et `baynana_pair.py` OK. **PR dehini31/dehini-com#123
(menu et emails) fusionnée par le propriétaire le 29/12, en ligne** (vérifié à 13:20 UTC : menu, images, désabonnement). À trancher par le propriétaire : sur Android sans l'application, `go.php?duo=` et `defi.php?c=` renvoient
vers Google Play (commit 5364867 du 18/12) au lieu d'ouvrir le jeu dans le navigateur ; iPhone et ordinateur jouent sur le web.

## 2026-12-29 | Claude Code | claude/funny-fermi-v7vhfr (Impact : emails au thème de l'application)

Demande du propriétaire : « Refaire les emails ». Décision I17, README « Défi Impact › 19 ». Base origin/main 7f7dc57.
`lib/mailer.php` (couleurs, formes, bouton, en-tête avec logo et collines), `lib/automations.php`, `lib/campaigns.php`,
`lib/sofizpay.php`, pages de désabonnement dans `api.php` (`mail_page()`), images `assets/mail/`. Textes, liens, objets,
version texte, en-têtes et envoi inchangés ; aucun schéma ni donnée modifiés.
Vérifié en local, **sans aucun envoi réel** : 84 emails (28 modèles, fr/ar/en), textes et liens identiques à l'ancienne
version, 320/375/680 px, clair, sombre et sans images : aucun débordement, contrastes ≥ 4,5:1, 15 Ko au plus. Trois
pages de désabonnement testées jusqu'à l'enregistrement. `tests/impact/run.sh` : mêmes résultats que le code d'origine
(mêmes suites en échec que ci-dessous). Rendu vérifié dans Chromium seulement : **pas testé dans Gmail ni Outlook**.
**PR dehini31/dehini-com#123 fusionnée et en ligne le 29/12.** Reste au propriétaire : « M'envoyer un test »
dans l'administration (onglet Emails) vers Gmail, puis regarder s'il arrive bien en boîte de réception.

## 2026-12-29 | Claude Code | claude/funny-fermi-v7vhfr (Impact : thème de l'application)

Demande du propriétaire : le site Impact doit avoir le thème de la dernière version de l'application (Android 2.5.4,
« Gouache calme »). Décision I16, README « Défi Impact › 19 ». Base origin/main 01015b8. Feuille commune
`impact/assets/gouache.css`, polices et images locales, `index.html`, `page.php`, `defi.php`, `go.php`, pages légales,
favicon et image de partage. Aucune API, donnée, adresse ni schéma modifiés ; `lib/seo.php` : `asset_url()` et
`theme_head()` ajoutés.
Vérifié en local : 23 écrans en fr/ar/en, téléphone et ordinateur (erreurs JS, débordement, contraste), 320 à 1024 px,
parcours répondre / soutien / défi rapide. `tests/impact/run.sh` lancé suite par suite : mêmes résultats que le code
d'origine. `duo`, `duo_sync`, `ourimpact`, `notify` et `web` échouent **aussi sans ce changement** (modes Between Us
retirés le 17/12, tests à migrer) ; `baynana_web.py` et `baynana_pair.py` passent (copies adaptées à Linux).
Le commit de fusion d7854cd reprend l'arbre de `main` : les 5 anciens commits de la branche (application Expo et son
serveur push) restent dans l'historique, mais leur code n'est pas repris.
**PR dehini31/dehini-com#122 fusionnée par le propriétaire le 29/12, en ligne** (vérifié : `/impact/`, `gouache.css`, polices,
image de partage). Non fait : administration, encore aux anciennes couleurs. À faire par le propriétaire : ouvrir /impact/, /impact/ar/questions
et un lien de défi, puis rafraîchir l'aperçu de partage sur Facebook (image en cache).

## 2026-12-18 | Claude Code | claude/confident-hamilton-t99rbn (parcours de découverte)

Demande du propriétaire : ne plus présenter un expert, laisser le visiteur découvrir ce dont il a besoin puis le
contacter. Décision D9, README « Mise en page › Parcours de découverte ». Accueil : 9 situations
(`situations()` dans `site/lib/content.php`), un panneau à la fois (`home.js`), contact pré-rempli
`/contact?situation=<clé>` (`index.php` `page_contact`, `contact.php`), WhatsApp avec la situation ; « Expertises »
→ « Solutions » titrées par le besoin (adresses inchangées) ; en-tête et pied : « Me contacter ». Textes en/ar
ajoutés. Aucun schéma, aucune donnée, aucune adresse supprimés. Tests : `tests/site/run.sh` OK (55 unitaires,
114 e2e dont 8 nouveaux), aucun débordement 360–1024 px en fr/en/ar. Commit poussé ; **PR dehini31/dehini-com#117 ouverte
(non fusionnée, pas de déploiement)** : le propriétaire fusionne. Le titre SEO et le JSON-LD (« Consultant… ») sont inchangés.

## 2026-12-18 | Claude Code | claude/confident-hamilton-t99rbn

Refonte de la mise en page de dehini.com (demande « redesign », réponses : refonte complète, mêmes couleurs).
Base origin/main 5a90de2. Fichiers : `site/assets/site.css`, `site/views/layout.php`, `home.php`, `_parts.php`,
`site/lib/view.php` (ordre du menu), `site/assets/home.js` (libellés du curseur traduits), `site/lib/i18n/*.json`.
Aucun changement de données, d'adresse, de formulaire ni de schéma. Décision D8 (docs/DECISIONS.md), README
« Mise en page ». Tests : `tests/site/run.sh` OK (unitaires + 107 e2e), aucun débordement 360–1440 px en fr/en/ar.
Commit poussé sur la branche, **pas de PR ni de déploiement** : le propriétaire valide d'abord.
Suite : PR seulement si le propriétaire la demande ; vérifier /, /en, /ar et l'admin après sa fusion.

## 2026-12-18 | Codex | codex/baynana-groups-1218

Groupes privés entre 2 et 100 comptes sociaux. Schéma additif v20, pas de changement des duos. Tests locaux comparaison et devinettes à 100 comptes, devinettes à 3, migration v19 et restauration v18, API duo et navigateur OK. Vérifier la disponibilité publique après intégration. Pas de test de charge en production.

## 2026-12-18 | Codex | codex/baynana-two-20261217

Retrait temporaire de la création impact_letters (catalogue, invitation web, validation API). Aucune migration ni suppression de messages. PHP -l OK, baynana_pair et baynana_web OK en local. Vérifier le catalogue après déploiement. Deux joueurs par session.

## 2026-12-17 - Codex - codex/baynana-deploy-20261217
Base 97d23b9. Livraison ciblee de Entre nous approuvee : trois modes, invitations entre deux
appareils, anciens parcours retires sans purge. Aucun changement de schema ni de impact/index.html.
Validation isolee : PHP, 11 manches, refus ancien mode, lien unique, confidentialite et invite web mobile.
Les anciens tests de creation des cinq modes retires restent a migrer. Verifier go.php et lib_packs
apres passage du cron, puis une partie sur deux appareils. Retour par revert de cette livraison.

## 2026-12-16 - Impact hosting hardening

Base 081e848, branch codex/impact-hosting-hardening-20261216. Impact only, no migration.
HTTPS and headers, restricted uploads, private PHP log, generic DB error. No Play release.
Check HTTPS, redirects, API and public assets after merge. Verify server permissions and 2FA in cPanel.

## 2026-12-16 - Impact performance checkpoint, local only

Branch codex/impact-rc-remediation-20261215 from abb80a8, Android d0573b2. No push or deployment.
GET chat dependencies reduced, empty circle shortcut, conditional answers, public assets only.
Mixed test 10k: 1426 -> 1564 served of 10000 scheduled, p95 worse, database OK. Not certified.
Tests and next steps in tools/impact/RC-VALIDATION.md. Verify Linux web runtime and sustained capacity.

## Current state - 2026-12-16 / Impact hosting audit (local)

- Backend branch codex/impact-rc-remediation-20261215 at base checkpoint 5cc4dfe; test/docs checkpoint local only. No production mutation/deployment/push.
- cPanel read-only verified shared CPU 100%, RAM 1 GiB, EP20, NPROC250, IOPS1024, no faults past 24h. OPcache selected but web SAPI unverified. HTTP /impact/ returns 200 without HTTPS redirect; HSTS/CSP/frame protection absent on Impact homepage. cPanel 2FA off. SSH refused, terminal inoperable; Linux permissions/backup recency remain unverified.
- Isolated local load fixture v19, 10k accounts, 4 PHP workers, 20 client-side cap, 1 poll/user/20s. 100/500/1000 all served; 2500: 1592, 5000: 942, 10000: 1360 served, remaining dropped at cap. No error on sent requests; DB quick_check OK, FK zero. Not production capacity certification. See tools/impact/RC-VALIDATION.md and PC rc-host-load-10000.log.
- Next: owner enables 2FA, approve compatible HTTPS/header/log remediation; Linux backup/rights/OPcache verification and staging sustained mixed load with hosting provider. No public-release recommendation pending these gates.

## Current state - 2026-12-15 / Impact RC remediation (local)

- Local branch `codex/impact-rc-remediation-20261215` from production `033ce21`. Additive schema v19, adult/owner voice policy, atomic rate limit/account deletion, backup safeguards, no idle receipt writes.
- Local media 82 checks + password 17, 11 PHP suites successful after fixture retries, v19 migration/restore successful. A/B 2500 requests: 0 unnecessary receipt writes (was 2500). See `tools/impact/RC-VALIDATION.md`.
- Production untouched. Linux permissions, OPcache web SAPI, hosting resources and real concurrency still unverified; SSH refused. Test staging and backup before owner-approved deployment. Android final regression not yet certified.

# HANDOFF — read first, update last

Short shared state for Claude Code and Codex (`AGENTS.md` § 6): current state, done, in progress, next. Keep it
under ~80 lines; older detail goes to `docs/handoff-archive.md` (full log, incl. this file as it stood before the
2.3.0 checkpoint). No secrets; mark anything not verified *(unverified)*.

## Current state — 2026-12-13 (Claude Code, Impact Challenge 2.5.1)

- **Server branch `claude/impact-2-5-1`** from `origin/main` `6e33a23` (2.5.0, PR #110), **draft PR #111**. Pushed;
  **not merged, not deployed**. Rollback: `6e33a23` + SQLite backup. Map: `docs/DEVELOPMENT_HANDOVER.md`; deploy:
  `docs/impact-2.5.1-deploiement.md`; decisions I14 (deletion), I15 (conversation).
- **Server done**: soft deletion owner-only (`circle_delete`, `play_delete`, `duo_delete`), members hide closed items
  (`play_hide_game`, `duo_hide`); Between Us conversation separate from the reveal (`duo_msgs`, `duo_msg_send`,
  `duo_msg_delete`; voice gate no longer tied to the reveal); schema **v18** additive; web buttons + conversation
  card in `go.php`.
- **Android branch `claude/impact-2-5-1`** at `f9b74bb`, pushed, no PR (repo `impact-challenge-android`) from `d852ef5` (= `codex/impact-2-5-0-sound`,
  2.5.0 / 10): delete / hide menus (circle, challenge live + quick, journey), Between Us system-bar overlap fixed,
  conversation card (`DuoChat.kt`), strings `tools/i18n/strings_251.py`, **2.5.1 / versionCode 11**. Debug APK built,
  nothing signed or published. The owner's PC branch `codex/impact-2-6-0-experience` (uncommitted 2.6.0 work) was
  not touched.
- **Voice**: production `IMPACT_MEDIA_ENABLED` is off (`media_voice_list` + `X-Impact-Media: 1` → 404), so the mic
  is hidden by design. Owner enables it in the private config after the backup. No code forces it.
- **Tests 2026-12-13 (all green)**: `tests/impact/run.sh` exit 0 (play 151, library 41, duo 88, duo_sync 114,
  ourimpact 56, notify 60, group_pack 36, web.js 53, delete 73, google 31, password 17, v230 69, admin cookie);
  `migration.sh`, `migration_v16.sh`, `migration_v17.py`, `migration_v18.py`, `media_local.py` OK. Android against a
  local copy of this branch: full `testDebugUnitTest` 131 tests, 0 failures, 2 skipped by design (incl. new
  `DeleteChatE2ETest`, screenshot `12_conversation` fr/ar/en); `lintRelease` 0 errors, no new warning; debug APKs
  (production API, and a `-PimpactLocalApi` variant for a local server via `adb reverse`): sizes and SHA-256 in the
  Android `docs/RELEASE_2.5.1.md` § 4. **No real-device test** (no ADB from the cloud session).
  The Python tests ran through a Linux wrapper around `php` kept in the scratchpad only.
- **Next (owner)**: install the debug APK (`adb install -r`), validate; review PR #111; backup, merge, enable media;
  sign and publish 2.5.1 / 11. Not done: images in the conversation, native push (no provider; needs approval).

## Current state - 2026-12-13 (ChatGPT, Impact Challenge 2.5.0)

- Feature branch codex/impact-2-5-0-sound from main 7946bf1; Android companion branch same name. Owner requested server update; prepare PR for owner merge only, backup first. Production unchanged.
- Password change with reauthentication/session revocation, reset conditional/transactional. Photos/voice notes, additive v17, media flag off by default. See docs/impact-2.5.0-deploiement.md.
- Confirmed isolated checks: 53 media, 17 password, 12 migration and rollback, 151 legacy game/circle/profile. Google test blocked at fixture OpenSSL certificate creation; full regression and two-device acceptance pending. PHP isolated runtime.
- Android Release 2.5.0 / 10 built unsigned, 16,804,109 bytes. Sign with original upload key; Play code availability not verified. Before owner merges, require cPanel backup, then verify migration, PHP/GD and activate media flag.

## Current state — 2026-12-12

| | |
|---|---|
| Latest work (other branch) | **dehini.com 2027 site — merged and live**: PR #98 merged into `main` (`06668a4`); the owner ran `deploy.sh` and the new site answers on https://dehini.com (checked 2026-12-12 from outside: new title, `/diagnostic`, `/site/assets/*`, new admin files). **Admin issue found**: « Impossible de charger le contenu » after login in the owner's usual browser only (a private window works) = a stale duplicate `dehini_admin` cookie sent first. Fix (cookie `path=/` + `Lax`; duplicates: signed-in one kept, others erased) pushed on `claude/confident-hamilton-t99rbn`, **not merged** (see the Log entry of 2026-12-12) |
| Parallel work (other branch) | **ELBAHI FERTI multi-page site** (2026-12-03) on **`claude/el-bahi-com`** — since merged into `main` (PR #97, `740cb15`, seen in `git log` on 2026-12-08; see the Log entry of 2026-12-03): independent of Studioma, touches only `elbahiferti/`, `tests/elbahiferti/`, docs |
| Last agent | Claude Code (cloud session) |
| Branch | **`claude/trusting-keller-rynk1j`** (tracks `origin/claude/trusting-keller-rynk1j`): fast-forwarded to `main` `4aba1c1` (M3 merged, PR #95), then the **M4 Onboarding commits** on top. **No open pull request** for M4 (not asked yet) |
| Base code | `main` @ `4aba1c1` (Studioma M1 + M2 + M3, DB **v17**). **`main` = production, deployed automatically**: the README « Installation › 4 » cron runs every 5 minutes on the server (verified 2026-12-02 in the owner's `crontab -l`; errors in `~/deploy-dehini.log`), so **a merge into `main` is live within 5 minutes, migrations included, for every user**. Nightly SQLite backup at 03:17 to `~/backups/studioma-<day>.sqlite` (7 days). M2/M3 live state after PR #93/#95: *(unverified from this session)* |
| Checkpoint | the commit that last changed this file: `git log -1 --format='%H %s' -- HANDOFF.md` |
| Uncommitted work at checkpoint | none |
| In progress | **Studioma evolution program** (decision S42): M1, M2, M6 (« Module 03 ») done and merged; **M8 Onboarding = owner's « Module 04 » done** (decision S46, DB **v18**) — committed and pushed on the branch, **not merged, not deployed**. Stopped as the program requires; waiting for the owner's review (merging deploys it within 5 minutes) and the next module prompt (recommended order: M7 Reports) |
| Last task changed application code? | **yes** — Studioma (onboarding server + UI, migration v18, welcome replaced, admin funnel, tests, docs) |
| Codex access | **not verified** — Codex has not been run on this repository from this session |

## Current state — 2026-12-12 (Claude, Impact Challenge 2.4.0)

- **`origin/main` = production**: `1137484` (contains Impact 2.3.0, PR #108 `10c1b1e`, schema v15; live state
  *(unverified)*). Android `main` = `998d7ff` (2.3.0 / 8).
- **Impact Challenge 2.4.0 « Social Experiences & Shared Journey » — code complete, waiting for the owner**: branch
  **`claude/impact-2-4-0-journey`** here (from `1137484`) and in `dehini31/impact-challenge-android` (from
  `998d7ff`), committed and pushed, **draft PRs** dehini31/dehini-com#109 and dehini31/impact-challenge-android#6,
  **not merged, nothing deployed, nothing signed or published**. Decision I13.
- Docs: contract `docs/impact-2.4.0-contrat.md`; deployment `docs/impact-2.4.0-deploiement.md` (**server before
  app**, backup, read-only check, suspension `IMPACT_DUO_SYNC_ENABLED false`, rollback); README Impact § 17;
  Android `docs/RELEASE_2.4.0.md` (release notes ar/fr/en ≤ 500 chars + test report).
- Old 2.3.0 sections of this file: `docs/handoff-archive.md` (entry of 2026-12-12).

## Done — 2.4.0 (verified 2026-12-12)

- **Server** (`86f25ce`, `c38a8f8`, `83622db`, `e96988e` + docs): migration **v16** additive; Between Us synced
  (`flow 1`, `cur_ord`, `duo_ready`, `duo_react`, `duo_ping`, 426 for old clients); `go.php` synced journey (ar/fr/en,
  RTL); DYKM default title; **real bug fixed**: `500 database is locked` under concurrent writes (open read cursor;
  `closeCursor()` in `rate()` and duo writes; deterministic test fails before, passes after).
- **Tests**: `tests/impact/run.sh` exit 0 — play 151/0, library 41/0, duo 88/0, **duo_sync 114/0**, ourimpact 56/0,
  notify 60/0, group_pack 36/0, web.js 49 ok, google 31/0, v230 69/0. `migration_v16.sh` OK (2.4.0 on v15 24/0,
  production code on v16 12/0, restore 3/0). `migration.sh` OK (v7 data 14/0, migration 105/0, old code 11/0,
  restore 3/0).
- **Android** (2.4.0 / **versionCode 9**): full `testDebugUnitTest` against a local 2.4.0 server with Between Us on:
  **115 tests, 0 failures**, 2 skipped by design (reviewer credentials; flag-off case), on `9719812`; after the
  Arabic-neutral strings (`4e57bba`) the Duo/Social/Accessibility classes again 16 tests, 0 failures. Flag off, E2E
  only: 21 tests, 0 failures, 7 flag-on cases skipped (run before the final polish commit). `lintRelease`: no issues. Debug APK + **unsigned** release AAB built;
  bundletool: `com.dehini.defiimpact`, 2.4.0 / 9, fr/ar/en, `validate` OK, no signature files.
- Screenshots (real, from the tests): Android `duo`, `dykm`, `social` in fr/ar/en; Web `go.php` 11 shots.

## Not verified / known limits

- No real phone or emulator: RTL, presence/typing timing, intro video fit on real screens and the full journeys are
  covered only by Robolectric tests against a local server, browser tests and screenshots.
- versionCode 9 free on Play Console *(unverified)*. Live 6 h automatic start: explained in the lobby, rule unchanged.
- A 2.3.0 app opening a 2.4.0 synced session shows its generic error (426); the browser link works.
- `impact/lib/play.php` `BEGIN IMMEDIATE` sites not audited for the open-cursor issue (no failure seen).

## Waiting on the owner (only the owner can do these)

1. Review draft PRs #109 (server) and app #6; backup, then merge the server PR (= deploy within 5 minutes).
2. Read-only check of `docs/impact-2.4.0-deploiement.md` § 4; then Android: check versionCode 9, sign the AAB with
   the upload key (never in the repo), closed test on a real phone (Arabic, two accounts, journey end to end).
- Still open from before: Between Us activation (2.2.0 doc), provisional game rules (I5), voice service (I3),
  Studioma next module (M7), PayPal questions — see `docs/handoff-archive.md`.

## Next step

**M1 — points for the owner to confirm** (decided without asking, as the module prompt required; easy to change)
1. **Existing accounts stay in Advanced**, even in Studios they create after the upgrade, until they pick Simple
   (button above the board, or Settings › Studio view). Alternative: Simple for every new standard Studio.
2. **Studios created before v15 are not mapped**: their columns have no stored stage, so the Simple view shows their
   real columns until an owner/manager confirms « Match stages » (suggestions pre-filled). A new account joining such a
   Studio sees that real-column layout; a manager who stays in Advanced gets no prompt. Possible follow-up (not done,
   needs the owner's go): a one-time backfill of stages for Studios whose columns are still exactly a template's.
3. **Approvals**: Studioma has no server-side approval gate; Simple adds a confirmation before moving a card that awaits
   approval, and otherwise behaves exactly like Advanced (crossing a level cancels the pending request, as before).

**PayPal — still open (outside the program)**
- Sandbox, 2026-11-26: with the **Algerian (DZ)** sandbox seller every approval failed on PayPal's page; with a **US
  sandbox seller** (app « Studioma US test », webhook `6YW32179BD764180N`) the first payment **succeeded**
  (`BILLING.SUBSCRIPTION.ACTIVATED` + `PAYMENT.SALE.COMPLETED` processed). Last step seen: the owner switched the server
  back to the DZ sandbox seller with new plans to retest with a US buyer — **result not reported**. Server config
  backups outside the web root: `~/studioma-config-dz.php`, `~/studioma-config-us.php` *(as instructed; unverified)*.
- Owner to ask PayPal whether an Algerian business account can receive subscription payments (likely blocker for live).
- Delete the sandbox app « Studioma US test » after testing (its secret was pasted in chat once; sandbox only).
- Pending fix offered, not done: a member who pays during the 30-day trial does not see the PayPal subscription
  (nor Cancel) in « Plan & billing » until the trial ends.
- Webhook IDs (not secrets): sandbox DZ `7D705505XL3910920`, live `74L10208VA199193E`. Never write secrets here.

**Owner decisions still open** (§ 11 of the evolution doc): Q1 AI via MCP only or built-in LLM; Q2 Arabic RTL-safe
only or full translation; Q3 one opportunity system; Q5 client reports; Q6 plan gating. Q4 answered by the M1 prompt.

**Next recommended action**

1. **Owner**: review M2 on the branch (or ask for a pull request); merging deploys it to everyone within 5 minutes (the
   database upgrades itself to v16). Then send the next module prompt (recommended order: **M6 Templates**).
2. **Agent**: implement only the next module following § 14 of `docs/studioma-evolution.md`, then stop.

**Blockers**: none for the program. Live payments: PayPal country question (owner).

**Validation at this checkpoint** (2026-12-02, branch code with M2, each suite on a fresh fake hosting):
- New **`cards.js`: 99 checks, 0 failures** (incl. plan enforcement switched on: no approval offered on Free, an idea over
  the monthly card limit stays in the inbox; every panel action clicked; a 4xx save shows its message without Retry). First regression run on M2 code: 14 suites at their baseline counts; 3
  failures, all explained: `quality-e2e` (editor label renamed on purpose), `modes` (Simple board label « Start
  production » on purpose) — both assertions updated — and `e2e` « jeton personnel supprimé » (pre-existing timing race
  in the test, AI page untouched; passed on re-run; test now waits for the revoked row). Re-runs: e2e 206, modes 87,
  quality-e2e 36, all green.
- axe-core (WCAG A/AA) on the card panel (Simple, Simple done, phone, **Advanced**, Advanced done), capture dialog and idea
  inbox, light and dark:
  **0 new violations** (only the pre-existing `label-content-name-mismatch` on avatar / members / « Mine » buttons).
- `php -l` on every PHP file and `node --check` on every Studioma and test JS file: 0 errors. Database v16 = 71 tables.
- **Official full `tests/studioma/run.sh` on `9459d2d` (final M2 code): exit code 0, 1,905 checks, 0 failures** (18 suites
  + billing-config 13/13; = 1,806 before M2 + 99 in `cards.js`). An earlier official run on `0316474` stopped at one
  `modes.js` check (« défaut du compte : Advanced », a toast awaited while axe scans ran in parallel on the same
  machine); that check passed in every other run, including this final one run alone.

## Log (newest first)

### 2026-12-12 — Claude Code — Impact Challenge 2.4.0 (Between Us synchronised journey)

- Branch `claude/impact-2-4-0-journey` (here and in the app repository); see « Current state (Impact 2.4.0) » and
  « Done — 2.4.0 » above. Tests run and results are listed there; nothing merged, deployed, signed or published.
- The Arabic partner statuses were made gender-neutral at the end (`e96988e` here, `4e57bba` in the app); web.js
  and the Android Duo screenshots were re-run after it.

### 2026-12-12 — Claude Code — dehini.com: targeted fixes (réalisations in 3 sections, en/ar + RTL, admin translations)

- Branch `claude/confident-hamilton-t99rbn`, **not merged**. Réalisations: Carrière / Projets — Cas réels / Projets
  personnels (keys `experience` / `client` / `product` unchanged), online platforms shown inside their section, cards
  with Problème / Solution / Résultat (from existing case data, nothing invented). `/en` and `/ar` (RTL) for home,
  Réalisations, Contact, Merci (decision D6 updated); other pages 302 to French; hreflang, canonical, og:locale,
  sitemap, robots. Admin tab « Traductions (EN, AR) » (overrides in `~/dehini-data/i18n-<lang>.json`). Responsive
  fixes: header at 320 px, honeypot causing RTL overflow, two grids overflowing at 320 px. Form errors translated.
- Tests: `tests/site/run.sh` 54/54 + 106/106; overflow check 15 pages × 5 widths: none.
- Next step: owner review; PR only when asked. Untranslated (fr only): approche, services, secteurs, case pages,
  à propos, diagnostic, insights, confidentialité.

### 2026-12-12 — Claude Code — dehini.com 2027: live; admin cookie fix

- **Cause found (second message of the owner)**: in a private window the admin works (login, `action=data` returns
  `data.json`); in the owner's usual browser `action=data` answers `{"error":"Session expirée, reconnecte-toi."}`
  right after a successful login. So the browser holds a **stale `dehini_admin` cookie** with another path or domain,
  sent before the fresh one; PHP reads only the first. Where it came from: *(unverified)*. The live host answers
  `path=/` even though the merged code asked `/admin/` (other cookies keep their sub-path, e.g. `ef_lang` on
  `/elbahiferti/`, so it is specific to the session cookie).
- Reproduced locally (Playwright: cookie `dehini_admin` on `/admin/`, then login) → the exact toast « Impossible de
  charger le contenu ». **Fix** in `admin/api.php`: when the Cookie header carries several `dehini_admin`, the
  signed-in session among them is opened (probe with `read_and_close`); then, and at every login / logout, every
  variant that can reach `/admin/api.php` (paths `/admin`, `/admin/`, `/admin/api.php`; `Domain=<host>` with `/` too)
  is expired and the good cookie (host only, `/`) is set again last — from a `header_register_callback`, because
  `session_regenerate_id()` strips earlier `Set-Cookie: dehini_admin=` headers. Two e2e tests added (HTTP: two
  cookies → 200 + deletion; browser: stale `/admin/` cookie → login works, one cookie left on `/`). The JS-error check
  now ignores Chromium's « Transition was aborted… ViewTransition » notice (CSS `@view-transition`, seen once when
  the test navigates fast; not site code). `tests/site/run.sh`: 54/54 + 98/98, three runs (the first had only that
  Chromium notice).
- Immediate workaround given to the owner: delete the `dehini.com` cookies in that browser (logs out of the other
  platforms too), or keep using a private window until the fix is merged.

- PR #98 merged by the owner (`06668a4`); the owner ran `cd ~/dehini-com && git pull && bash deploy.sh` in the cPanel
  terminal (a first `git pull` collided with the cron's own pull: `cannot lock ref`, harmless). Live checks from outside:
  home title is the new one, `/diagnostic`, `/site/assets/site.css`, `/admin/crm.js` answer 200, `robots.txt` has the
  new lines. Whether the cron line was replaced by `deploy.sh` (and the old one removed): *(unverified)* — asked the owner
  for `crontab -l`.
- **Owner report**: `/admin/` shows « Impossible de charger le contenu » after login (`boot()` → `action=data` not OK).
  Login itself succeeds. Cause **not confirmed**: asked the owner to open `/admin/api.php?action=data` after logging in
  and to retry in a private window. Live headers show the admin cookie as `path=/; secure; HttpOnly; SameSite=Strict`
  although the code asked for `path=/admin/` (host or proxy rewrites the path *(unverified)*).
- **Fix pushed (not merged)**: `admin/api.php` cookie back to `path=/` and `SameSite=Lax`. Reason: the `dehini_admin`
  session is shared with Marketing, Impact, Maillage, Stats Meta KPIs and the Studioma admin; `/admin/` would hide it
  from them on hosts that honour the path, and `Strict` drops it on returns from other sites (Marketing's Meta OAuth
  callback), where those platforms would then start a fresh session and overwrite the admin cookie. e2e test updated;
  `tests/site/run.sh` 54/54 + 96/96.
- **Next step**: open the pull request of `claude/confident-hamilton-t99rbn` → `main` only when the owner asks; once
  merged, the cron / `deploy.sh` copies it within 5 minutes; then the owner logs in once in the usual browser (the
  login erases the stale cookie). Still to get from the owner: `crontab -l` and `~/deploy-dehini.log`.

### 2026-12-08 — Claude Code — dehini.com: 2027 redesign (consulting site, diagnostic, leads, admin)

- **Branch** `claude/confident-hamilton-t99rbn`, base `main` @ `31083fa`; commits `4b29818` (site) + the finishing
  commit of this entry (fixes, report, docs). Pushed; **no pull request** (not asked); **not merged, not deployed**.
- **Request** (owner, French, « Refonte stratégique de DEHINI.COM — 2027 »): turn the portfolio into a client-acquisition
  site (« Révéler votre valeur. Construire votre place sur le marché. »), audit first, keep every platform and URL,
  real photos only, no invented figures, interactive 8-dimension diagnostic, conversion + UTM, SEO, performance,
  consent-respecting analytics, security; dedicated branch; **wait for validation before production**. The « maquette
  jointe » was **not received** (said in the report).
- **Done**: `index.php` + `site/` (server-rendered, 33 sitemap URLs: home, approach, 4 expertises, 4 sectors,
  réalisations + 10 case studies labelled experience / own product / client, about, Insights, diagnostic, contact,
  thanks, privacy, 404); SQLite `~/dehini-data/site.sqlite` (v1: leads, lead_log, diagnostics, posts, settings,
  rate); admin `admin/site.php` + `admin/crm.js` (leads with status/notes/history/CSV, diagnostics stats, articles,
  settings), `admin/api.php` hardened (cookie flags, login rate limit, POST logout) with fallback when `site/` is
  absent; root `.htaccess` block merged by `deploy.sh`; `robots.txt` (+ `/api/`, `/merci`); decisions **D1–D6**.
- **Finishing pass (this commit)**: lead drawer was white-on-white in the admin (it inherited the sidebar `aside`
  style) → `div` + explicit colour, covered by a new e2e check; expertise lists always in 01→04 order; diagnostic
  form posts to `#resultat`; brand link accessible name; WhatsApp button inside a landmark; method-step contrast;
  `tools/site-captures.js` (desktop + mobile captures).
- **Tests**: `tests/site/run.sh` → **54/54 unit, 96/96 e2e** (2026-12-08). axe-core 0 violations (34 page × viewport
  combinations + result page). Lighthouse 12.8 local (PHP server, gzip mirrored): mobile 99–100 perf, 100 a11y / BP /
  SEO on 7 pages, LCP 1.7–2.2 s, CLS 0; old home same conditions: mobile 70 (CLS 0.539), desktop 76. Live old site:
  mobile 81, desktop 61 (CLS 0.644). Transition simulated: with the **old** cron line the admin still works
  (`site:false`, placeholders), only `admin/*` and `robots.txt` change. **Not verified**: real Apache `.htaccess`
  behaviour (apache install refused here), mod_deflate/mod_expires on the host, `mail()` deliverability, INP.
- **Owner to decide / do** (report § 11): validate texts and look; ELBAHI FERTI as client work?; retention durations;
  real photos for case studies; booking link; GA4/GTM/Pixel/GSC ids; CAPI token file; 2 draft articles; add
  `~/dehini-data/` to the nightly backup.
- **Exact next step**: wait for the owner's feedback. If approved: owner merges, then replaces the cron line with
  `cd ~/dehini-com && bash deploy.sh 2>> ~/deploy-dehini.log` and checks the pages listed in README « Site dehini.com
  (version 2027) › Activer ». Agents must not touch the server.

### 2026-12-03 — Claude Code — ELBAHI FERTI: multi-page site, appointments + WhatsApp, doctors space, admin
- Owner's request (screenshot): remove « L'émotion avant l'acte médical » (video) and « Notre campagne, en 9 visuels »;
  1) admin to manage appointments and accounts; 2) professional space for doctors / clinics (register, log in);
  3) appointment request with a phone number and sending by WhatsApp with a prepared message (analyses + request);
  4) pages instead of one page: home / analyses / « page didier au marier » (read as **page dédiée aux mariés** →
  `/couples`) / blog / others as needed (contact, privacy, appointment, pro space).
- Done (decisions E1–E6): `elbahiferti/` is now PHP 8 + SQLite (`index.php`, `api.php`, `admin/`, `lib/`,
  `templates/`, `media.php`, `.htaccess`), fr + `/ar/`; old `index.html`, `assets/campagne/`, logo video removed.
  Data in `~/elbahiferti-data/` (setup code for the first admin there). WhatsApp number defaults to 0655 28 48 68,
  editable in Admin → Réglages. dehini.com copy = read-only mirror.
- Tests: `tests/elbahiferti/run.sh` (new) — **152 passed, 0 failed**; `php -l` and `node --check` clean; subfolder
  mirror (Host dehini.com, `/elbahiferti/`) checked by hand with curl. Not tested: real e-mail delivery (`mail()` on
  el-bahi.com) *(unverified)*, real WhatsApp app (only the `wa.me` URL is checked).
- Git: committed on top of `main` `774ac1a` and **pushed to the new branch `claude/el-bahi-com`** (owner's choice,
  2026-12-03). The old `origin/claude/nifty-bohr-lojw3d` (`8cc20bc`, 14 pre-rewrite commits, no common history with
  `main`) was left untouched: a force push was refused by the session's safety check. No pull request (not asked).
  Not merged (merging only updates the dehini.com read-only copy; el-bahi.com is updated by ZIP upload). ZIP for
  el-bahi.com built in the session scratchpad and sent to the owner.
- **Next step**: owner uploads the ZIP to el-bahi.com, opens `/admin/` with the setup code, checks Réglages; open a
  pull request from `claude/el-bahi-com` if the owner asks; then answer the owner's feedback.


### 2026-12-02 — Claude Code — Studioma M4 (program M8): goal-based onboarding (DB v18)
- Owner's module prompt « MODULE 04 — GOAL-BASED USER ONBOARDING »: goal question with skip; first workspace with only
  name, optional category and a recommended template with preview; creation through the existing project and template
  services with Simple Mode and a few example cards; one useful first action; progressive tips; existing users not
  forced and a reusable wizard; persisted progress, resume, no duplicates on retry, plan limits and permissions, empty /
  loading / error states, RTL, first-party activation metrics without sensitive content.
- Before branching: PR #95 (M3) merged by the owner (`4aba1c1`); branch fast-forwarded (no rewrite); PR #95 watch and
  check-in removed.
- Work: see « Current state › M4 ». Commits `4148e52` (module), `5b4e552` (review fixes), then docs/handoff.
- Review pass (stronger reviewer) before the full run found and fixed: step 2 re-rendered on every change (focus and
  keyboard lost) → in-place updates; onboarding stayed active if the person left without step 3 → completes on first
  real work; « Request an approval » without any approver → opens Share; archived first Studio would loop → new creation
  id; tips fetched for everyone → `tips` flag and a light GET; wizard kept a stale « ready » screen → state dropped.
  Earlier, in design: id drawn with the row (not lazily), step 3 sticky, wizard writes nothing, nothing posted before
  terms, e2e keeps its fixture through the Skip path and the usual screens.
- Bugs found by the tests and fixed: `setup` was outside `me.user` (`setMe` drops it), a tip query used `ai_tokens.uid`
  (no such column → 500), non-existent `wrap` class (phone overflow; `row-wrap`), card title read from a textarea.
- Tests: `onboarding.js` alone 107/107; `e2e.js` 207, `modes.js` 88, `meta.js` 73, `templates.js` 179 alone; full
  `run.sh` on `5b4e552`: stopped in `modes.js` at « défaut du compte : Advanced » (1,600 passed, 1 failed). Root cause
  in the test (server log: `GET me` before `POST account_save`): a « Saved » toast from step 12 was still on screen, so
  the check read the account before the save — the same intermittent failure seen in M2's run. Fixed in `785fae9`
  (stale toasts removed, saved state awaited; no app change); `modes.js` 88/88. Full `run.sh` on `785fae9`: *running at this checkpoint; result in the next commit*.
- Not done (owner's choice needed): translations (Q2), company profile step in onboarding, onboarding analytics export,
  per-goal tip tuning.

### 2026-12-02 — Claude Code — Studioma M3 (program M6): Smart Template System (DB v17)
- Owner's module prompt « MODULE 03 — SMART TEMPLATE SYSTEM »: reusable templates for people and external AI
  assistants (official, personal, AI-generated; community designed for later, never public automatically), validated
  versioned definitions, 8 official templates, library with filters and preview, Use Template with customization and
  optional example cards, save a Studio as a template, safe instantiation (new ids, handoffs, permissions, plan limits,
  relative dates and timezone, no duplicates on retry, transactions, no private data), MCP tools with the same services,
  AI flow « prepare → validate & preview → user authorizes → instantiate », no built-in LLM.
- Owner then asked again to merge the base into the branch without rewriting history and open a PR for the newer work: `main` had nothing new (merge « Already up to date »), PR **#95** opened.
- Before branching: PR #93 (M2) merged by the owner; branch fast-forwarded to `907f91b`; later the owner's sync merge
  `2d09ea3` (PR #94, `main` → branch, no content change) was merged in (`cd540f1`, no rewrite).
- Work: see « Current state › M3 ». Commits `d169cad` (module), `8cefeea` (review fixes), then docs/handoff.
- Review pass (stronger reviewer) found and fixed before the full run: official workflows whose final column was the
  review column (an automatic handoff would skip the review) → final column = approved gate, review before it, client
  approval « Changes requested » before « Waiting for client » (next step from waiting = Approved), validator warnings;
  an assistant could overwrite an approved template → new draft instead; manager could copy project card titles into a
  personal library → project owner only; `array_is_list` (PHP 8.1) replaced; single-column level principal kept
  (`level_fix_principal`); duplicate keeps `sample`; account deletion cleans templates; stored definitions re-validated.
  New test: a card walks every official template to « done ».
- Bugs found by the tests and fixed: journey prefilter parenthesis (SQL error), validator not idempotent on its own
  output (`publish_time` ''), legacy definitions not normalized, submit buttons without `type`, axe (heading order,
  two contrasts).
- Tests: `templates.js` alone 179/179; full `run.sh` on `cd540f1` (alone, 19 suites): **rc 0, 2,084 checks, 0 failures** (= M2's 1,905 unchanged + 179 templates) + billing-config 13/13.
- Not done (owner's choice needed): company-scoped templates, community sharing/moderation, editing a definition in a
  form (personal templates are created from a Studio or by an assistant, then approved/deleted).

### 2026-12-02 — Claude Code — Studioma M2: Smart Card (DB v16)
- Owner's module prompt « MODULE 02 — SMART CARD EXPERIENCE »: quick creation with only a title and optional types,
  progressive sections (Overview, Content, Planning, Collaboration, Results, History), a shared contextual-action
  mechanism adapting to custom workflows (never « published » without confirmation), Simple / Advanced integration on
  the same record, quick capture without exposing ideas, save state, no data loss, mobile, RTL, MCP compatibility.
- Read card panel, card API, MCP card tools, Journey/Meta hooks and test selectors first; plan reviewed with the advisor
  (fields only if read separately, resolver advisory and executed through existing endpoints, old suites as the
  « existing cards still work » test, failed save must keep text, one rule for where ideas land).
- Implementation, tests and docs: see « M2 — what was done ». Bugs found while testing and fixed: section state named
  like the `open()` method (second card never opened), editor selectors (the `data-rich` attribute sits on the editor),
  portfolio lookup compared a text id with a JSON integer, Simple « More details » used a class instead of hiding;
  after the advisor's final review: « Address the requested changes » pointed to a section name the panel does not use
  (`collaboration` vs `collab`), a server refusal (4xx, e.g. invalid link) left a useless « Retry » with the message
  hidden — now the message shows and short fields revert —, and a quick-added card waited for the next poll to get its
  next step (board reloaded).
- Committed and pushed on the branch; not merged; not deployed.

### 2026-12-02 — Claude Code — Studioma M1: Simple Mode / Advanced Mode (DB v15)
- Owner's module prompt « MODULE 01 — SIMPLE MODE & ADVANCED MODE »: two presentations of the same Studio data,
  reliable column → stage mapping (not from names), managers configure custom workflows, real columns when unmapped,
  never bypass approvals/permissions/handoffs, switching changes no data, Simple default for new users and new
  standard Studios, existing users keep their experience, preference per user and per Studio, mobile and RTL.
- Branch fast-forwarded to `origin/main` `86930d5` (PRs #88, #89 merged by the owner) before starting.
- Design reviewed with the advisor (precedence order, stored stages, hints only for managers, view resolved after the
  `rev` short-circuit, restore paths keep a Studio mapped, filters kept in Simple).
- Implementation, tests and docs: see « M1 — what was done » above. Committed and pushed; pull request #90 opened at
  the owner's request (after merging `main` into the branch: already up to date); not merged; not deployed.
- Then `main` moved (PR #91, boolean ARIA states, from the owner's other session) and #90 showed a conflict in
  `HANDOFF.md`: merged `origin/main` into the branch (merge commit, no rebase), kept both sessions' notes; the
  `board.js` changes of #91 merged cleanly with M1's (same `'true'`/`'false'` rule). Full `run.sh` on the merged code:
  1,806 checks, 0 failures.
- The owner merged #90 (`69e2f4b`); branch fast-forwarded to `main`; deployment commands given in chat (backup,
  pull, copy, syntax check, migration to v15, checks, rollback). **Deployed by the owner** the same day: DB v15 and
  API 200 on the server, `simple.js` 200 from outside. Auto-deploy cron and nightly backup commands given (the owner
  asked for publishing without typing commands). **Verified active**: both lines in `crontab -l`, `~/deploy-dehini.log`
  created at 11:00 server time by the first run, 0 bytes (no error). PR #92 (docs) merged by the owner (`56924e7`).
  `AGENTS.md` § 3, PROJECT_CONTEXT and ROADMAP updated: merging into `main` deploys automatically again.

### 2026-12-02 — Claude Code — Studioma: boolean ARIA states written in full
- Owner's request: `aria-pressed="${bool}"` rendered as `aria-pressed=""` (the `html` template's `piece()` prints
  booleans as nothing); fix the two known cases in `board.js` and any other boolean `aria-*` binding in
  `studioma/assets/*.js`, without changing the template; add a browser assertion on the « Mine » button.
- Searched every `aria-*="${…}"` in `studioma/`: 11 bindings received booleans (API fields `liked` / `saved` are PHP
  `bool`). Numbers (`aria-valuenow`…) and labels were already correct. Replaced with `${x ? 'true' : 'false'}`.
- Found on the way: the Like, Save (posts and publication pages share the handlers in `social.js`) and « Save
  professional » handlers toggled only the `is-on` class, so `aria-pressed` would have gone stale after a click: they
  now set it too (same pattern as the existing « Show » button of guest links in `studio.js`).
- `e2e.js` (« Sélection multiple et filtres »): « Mine » is `"false"` before the click, `"true"` after, `"false"`
  again once removed; card select buttons are `"true"` on the two selected cards and `"false"` on the others.
- Note: the « Simple/Advanced mode switch » mentioned in the request does not exist in this code yet (module M1).
- Tests: see « Validation ». Commit `07269fe` pushed; no pull request; not merged.

### 2026-12-01 — Claude Code — Studioma evolution program: audit (documentation only)
- Owner's master instructions: evolve Studioma (future brand OManagers, not applied) through eight approved modules
  (Modes, Smart Card, Network, Reputation, AI & Automation via MCP, Templates, Reports, Onboarding); first task =
  audit only, documentation-only changes, then stop.
- Inspected routes (180 actions), schema (69 tables, v14), 21 lib files, 19 UI scripts, MCP (44 tools, generated
  inventory), permissions, guests, files, jobs, i18n (none, no RTL), tests. Found duplicated domains (two opportunity
  systems; three achievement-like concepts), no server-side confirmation for sensitive MCP actions, single MCP scope.
- Baseline run on unmodified code: 16 suites green (see Validation). Wrote the three new docs and updated the shared
  docs. No application code, schema or data changed.

### 2026-11-26 — Claude Code — ELBAHI FERTI: official address el-bahi.com
- Owner: « i need it in el-bahi.com … easy solution ». el-bahi.com is a separate dzSecurity service (own cPanel),
  currently serving the dzSecurity default page; not reached by dehini.com's deployment.
- `elbahiferti/index.html`: canonical, Open Graph and JSON-LD URLs → `https://el-bahi.com/` (the dehini.com copy
  stays for the projects showcase and now points search engines to el-bahi.com); `sitemap.xml`: dehini.com copy
  removed. README: new section « Mettre en ligne ELBAHI FERTI sur el-bahi.com » (ZIP upload through cPanel).
- Tested: ZIP extracted at a site root and served locally → no 404, no JS error. Branch `claude/nifty-bohr-lojw3d`
  restarted from `origin/main` `ed3341d` (PR #4 already merged). The remote branch still holds pre-rewrite history,
  so publishing it needs a force push or a new branch name: **waiting for the owner's choice; not pushed**.
  Upload to el-bahi.com: owner, **not done / unverified**.

### 2026-11-23 — Claude Code — Studioma: PayPal replaces Paddle
- Owner: « change Paddle to PayPal payment » (developer.paypal.com/checkout) and pasted sandbox and live API
  credentials in the chat — **not used, not stored**; owner told to rotate them.
- Owner's choices (AskUserQuestion): no tax added; upgrade applies right away. PayPal docs read: revise = new price
  from the next billing cycle, no proration; webhook verification API; event names.
- Server-created subscriptions with redirect approval (no PayPal JS, strict CSP on the return page); plan only from
  PayPal's API answer or a PayPal-verified webhook; DB v14 for downgrades; account deletion blocked while subscribed
  (gap that also existed with Paddle). Paddle code removed (never live). Legal pages updated (Studioma is the seller).
- Tests: see « Validation ». Committed and pushed; not merged; real PayPal untested.


### 2026-11-23 — Claude Code — Studioma: Terms of Service, Privacy Policy, Refund Policy
- Owner's request: « add Terms of service, Privacy policy, Refund policy ». Choices asked and answered: legal name
  Mohammed Dehini, contact@dehini.com, Algeria, 14-day money-back guarantee, minimum age 16.
- Server-rendered pages in `p.php` (no database needed), linked from every public page, the landing, the app's
  sign-up and terms gate, the pricing FAQ and the checkout page; sitemap; overridable constants. Texts derived from
  what the code actually does (cookies, processors, retention). Decision S40.
- Found and fixed while testing: the legal article (a grid item) widened the page at 320 px (`min-width: 0`); the
  refund policy did not name the governing law.
- Tests: see « Validation ». Committed and pushed; merged by the owner as PR #85 (`666e21c`); not deployed at
  2026-11-23 11:00 UTC (live `passport.css` = PR #84 version).


### 2026-11-22 — Claude Code — Studioma: quality, mobile, opportunities on Home, SEO and performance
- Owner's brief: audit then fix mobile usability, make published opportunities appear in the public Home feed, improve
  UX/UI consistency and accessibility, technical SEO, performance; measure before / after; no rebuild, no payment
  change, no deployment.
- Audit (`docs/studioma-quality-audit.md`): 240-page mobile sweep (8 viewports), axe-core on 30 page scans,
  Lighthouse locally and read-only on production (Meta pixel blocked). Only Chromium available (WebKit not tested).
- Root causes: opportunities had no feed post and `feed_pubs()` ignored them; tall dialogs on phones were bottom-aligned
  in a scroll container so their top was unreachable (publish form); a flex-shrunk Create button; grid tab bar and
  fixed-width buttons overflowing at 320 px; an absolutely positioned element escaping the pricing table's scroll box;
  light design tokens under 4.5:1; render-blocking Google Fonts and parser-blocking scripts.
- Decisions S36–S39. Production already serves Brotli over HTTP/2 and HTTP/3 (local « no compression » warning is a
  test-server artifact).
- Tests: see « Validation ». Committed and pushed; not merged.


### 2026-11-21 — Claude Code — Studioma: Creator Journey & verified achievements (DB v12)
- Owner's brief: My Achievements, server-side XP engine with anti-abuse, six achievements, six Creator levels,
  verification categories, details page, public verification links, PNG sharing, Creator Passport, celebrations,
  next milestone, client reputation, timeline, admin, no paywall, no payment change, tests, no deployment.
- Audit: completion = cards in a `done` column (`cards.done_at`); approvals in `card_approvals` but an owner could
  decide for the approver and the decider was not stored (fixed: `decided_by`, `decider_role`, backfilled from card
  history); projects had no completion state (added, server-checked); invitations and verified guests give real
  collaboration evidence; no gamification existed.
- Done: see « Current state ». Decisions S31 (ledger, idempotency, revocation), S32 (eligible work, caps, credit),
  S33 (client approvals), S34 (project completion, levels), S35 (privacy of public pages).
- Fixed on the way: a SQL comparison with a parameter bound as text (`length(body) >= ?`) was always false
  (now `CAST(? AS INTEGER)`); a mobile overflow of the timeline filters.
- QR encoder compared module by module with Python `qrcode` (7 texts × 8 masks, v1–10, UTF-8): identical.
- Tests: see « Validation ». Committed and pushed; not merged.


### 2026-11-21 — Claude Code — Studioma: launch offer (30 days free, refer 10 friends for 1 year, no card)
- Owner's brief: 30 days of full Team access without any card, referral program (unique link, clicks, unique
  visitors, verified referrals, 10 → 12 months free once), pricing page CTAs, dashboard banners, Refer & Earn,
  landing sections, admin analytics, security, no payment ever; reuse the existing entitlement system.
- Audit: `account_plan()` already centralised plans (paid + admin-offered); five places mark an email verified;
  public POSTs need no CSRF (landing can record clicks); signup rate limit is per IP.
- Done: see « Current state ». Decisions S28 (offer = `promo` subscription rows, never Paddle), S29 (one trial and
  one reward per account, unique constraint, reward after the trial), S30 (referral counting rules, abuse review, no
  IP in clicks, no fingerprinting).
- Fixed on the way: admin « users who reached 10 » counted 0 (threshold bound as text in a `HAVING`); logged-out
  header overflow on phones (from PR #80).
- Tests: see « Validation ». Committed and pushed; not merged.


### 2026-11-21 — Claude Code — Studioma: Share & publish (card sharing, Community, proposals)
- Owner's brief: share individual cards with guests (public, email-restricted, edit requests, revoke, expiry),
  publish unfinished cards as opportunities (proposals with approach, price, timeline, portfolio) and completed
  cards as achievements (likes, comments, sharing, profile), Community area, links to the source card, security,
  notifications, tests; reuse existing systems; dedicated feature branch.
- Audit: Studio sharing (links, verified guests, requests, emails), company opportunities (`opps`, tied to a
  company by FK), posts with likes/comments, portfolio case studies, notifications, file copies already existed —
  all reused. Columns of kind `done` / `cancelled` give the card stage.
- Branch `claude/card-share-publish` from `origin/main` `f5ff9f3` (PR #79 had been merged by the owner; local
  `claude/trusting-keller-rynk1j` fast-forwarded to it).
- Done: see « Current state ». Decisions S25 (card sharing reuses Studio sharing, separate scopes), S26 (only chosen
  copies are published; one per kind per card; `edit` to publish, author or Studio manager to manage), S27 (opportunity
  lifecycle; acceptance grants nothing; company jobs listed beside card opportunities).
- Fixed on the way: avatar initials in post bylines were top-aligned (`.post-by > .avatar`); guest board thumbnail
  hidden when its image isn't a shared attachment.
- Tests: see « Validation at this checkpoint ». Committed and pushed; not merged.


### 2026-11-21 — Claude Code — handoff checkpoint for Codex
- Branch `claude/trusting-keller-rynk1j`, base `550f1a6` (= `origin` branch; 4 commits above `origin/main`
  `7b703d3`); open PR #79 from this branch (not merged). Working tree was clean.
- Verified: `CLAUDE.md` imports `@AGENTS.md` (unchanged); `AGENTS.md` tells both agents to read `HANDOFF.md`,
  inspect Git and update the handoff after each task. Added step 1.5 (fetch, start from the branch named here,
  beware a stale local `main`, check open PRs). Corrected the deployment facts without removing the rule: the
  5-minute cron is documented but was absent from the server crontab on 2026-11-20 (`AGENTS.md` § 3,
  `docs/PROJECT_CONTEXT.md`).
- `.gitignore`: also ignores SSH keys (`id_rsa*`, `id_ed25519*`, `*.ppk`) and `credentials.json`; no tracked file
  became ignored. Secret scan of tracked files: only fake test fixtures (e.g. `tests/swanbida/run.sh` dummy token).
- HANDOFF « Current state » rewritten: start steps, done-on-branch list, unfinished work, owner choices pending.
- Tests: see « Validation at this checkpoint » (Studioma 1,036 + 15, SWANBIDA 119 passed; Maillage 180/181, known).
- No application code changed. Codex access not verified.

### 2026-11-21 — Claude Code — Studioma: Paddle sandbox → live migration preparation
- Owner's brief: verify sandbox first, audit live read-only, prepare the live setup without publishing or taking a
  real payment; never delete/recreate/rotate live entities; never expose credentials.
- MCP: no `paddle-sandbox` / `paddle-live` servers in the repo or session. The owner connected the claude.ai **Paddle**
  connector: it is the **live** account (`environment: production`) with **read-only** scopes. No sandbox connector.
- Sandbox: **not passed** — the billing code was never deployed and no sandbox credentials exist anywhere; the only
  evidence is the fake-Paddle suite. No live entity created.
- Live audit (read-only, nothing changed): no products, prices, discounts, notification destinations, API keys,
  client tokens, checkout domains; default payment link not set; website `https://dehini.com/studioma/`; tax mode
  `location`; balance currency USD; card, PayPal, Apple Pay, Bancontact enabled (Google Pay off); statement
  descriptor `STUDIOMA`; legal name and email filled, display name empty; onboarding verification **in progress**
  (account setup step; automated review pending) — not started or changed by the agent.
- Code: `billing_config_check()` / `billing_config_problems()` (`studioma/lib/billing.php`) keep payment closed on a
  sandbox/live mix-up and list problems by name in admin › Billing (`lib/admin.php`, `assets/admin.js`, `.notice-list`
  in `app.css`); `.env.example` (names + placeholders only); `docs/billing.md` § 8 (guard, staging sandbox test, live
  audit, ID mapping, go-live checklist); DECISIONS S24; ROADMAP.
- Tests: new `tests/studioma/billing-config.php` (15 checks, run first by `run.sh`); `billing.js` +1 check (no config
  problem with the test settings). `tests/studioma/run.sh`: **1,036 checks, 7 suites + 15 unit checks — all passed**.
- Gaps found for Paddle's website review: no Terms of Service / Privacy Policy / Refund Policy pages, no contact
  address on the Studioma landing page or pricing page.

### 2026-11-21 — Claude Code — Studioma: SaaS plans and Paddle billing
- Owner's brief: complete subscription system with Free / Solo ($12 / $120) / Team ($29 / $290), server-side limits,
  Paddle Billing, pricing page, Plan & billing settings, upgrade/downgrade, admin analytics, tests.
- Audit: no billing existed; PHP 8 + SQLite, no package manager (no Paddle SDK — REST v1 via curl); ownership =
  `projects.owner_uid`; roles in `lib/access.php`. Branch fast-forwarded to `main` 7b703d3 first.
- Checkpoints: `a267cfc` backend (schema v9, `lib/plans.php`, `lib/billing.php`, `lib/paddle.php`,
  `paddle-webhook.php`, hooks in access/studio/cards/collab/share/admin, MCP), `4c9af1e` UI (`assets/billing.js`,
  `pay/`, admin Billing), then docs (`docs/billing.md`, README « Studioma › 8 », DECISIONS S20–S23, ROADMAP,
  PROJECT_CONTEXT, `config.example.php`, tests README).
- Tests: new `tests/studioma/billing.js` (106 checks, fake Paddle `tests/studioma/fake-paddle.php` routed by
  `router.php`, setup with `BILLING=1`); other suites run with `STM_PLANS_ENFORCED` false. Two e2e waits fixed
  (redraw race; the new « Plan & billing » link shares the `.ai-link` class).
- Committed and pushed on this branch; not merged.

### 2026-11-21 — Claude Code — Studioma admin: Studios and real-time visitors
- Owner: « as admin i need to see studios created … and numbers of visiters in realtime and who is active ».
- Admin **Studios** page (`#/studios`, `api_admin_studios`, `api_admin_studio`): name, project, owner, cards,
  team, sharing, dates, search/filter/sort; record with team and roles, levels, counts. Card contents never shown
  (decision S19 supersedes S14 for Studio names).
- **Visitors**: DB **v8** `visitors`, `visit_days`; `ping` route (public POST) called by `app.js` (each screen +
  every 60 s while visible) and `landing.js`; anonymous visitor = daily salted hash of IP + UA (no cookie); only
  the screen type stored. Overview: tile *Visitors now*, panel *Who's here now* (person or « Visitor », screen,
  device, since), per-screen chips, chart *Visitors (unique per day)*.
- Fixed: hovering directly on a chart bar showed no value (`pointer-events: none` on bars).
- Tests: full `tests/studioma/run.sh` **929 checks — passed** (admin: pings, bot ignored, unknown screen,
  dedup, Studios list/search/filter/record without card titles; e2e: tile, panel, Studios page and record).
- Committed and pushed on this branch; not merged.

### 2026-11-21 — Claude Code — Studioma: terms of use after Google sign-in (replaces the locked button)
- Owner: the locked Google button was not practical; wanted the terms under « Create my account » and, for Google,
  a pop-up after getting into the account.
- Removed the checkbox, the lock and its styles. Sign up: sentence « By creating your account, you agree… » under
  the button (hidden `accept=1`, still required by `api_signup`). Google: non-dismissible « One last step » pop-up
  (`SM.termsGate`, new `locked` option of `SM.modal` in `core.js`), « I agree and continue » or « Not now — sign
  out »; opened on boot, after sign-in, and on any `terms` API error.
- Server: DB **v7** `users.terms_at` (existing non-Google accounts backfilled as accepted); `terms_accept` route;
  every user POST refused with `terms` (403) until accepted, except `terms_accept`, `logout`, `account_delete`;
  `me_view` exposes `terms`; email sign-up sets it; Google account taken back from a squatter resets it. Admin
  record shows « Terms accepted ». Decision S18.
- Tests: full `tests/studioma/run.sh` **914 checks, 6 suites — passed** (new API checks: refused before
  acceptance, accept, email sign-up accepted, squatter reset, company with Google; e2e: sentence under the
  button, pop-up after Google sign-in, Escape / outside click do not close it, server refusal, accept, sign out,
  pop-up again at next sign-in). Screenshots light/dark, desktop/mobile.
- Committed and pushed on this branch; not merged.

### 2026-11-21 — Claude Code — Studioma sign-up: Google button locked until the terms are accepted
- Owner's report: on Sign up, choosing a Google account first, then « Please accept the terms » appeared (and
  Google had already notified the account). The Google button is in Google's iframe, so the click cannot be
  checked before Google opens.
- `studioma/assets/app.js` (`signupLock`, `signupNudge`, `signup-gate`): on Sign up the Google button is covered by
  a transparent gate, greyed and `inert` until the terms box is ticked (and the company name entered for a
  company); a click on it shakes and highlights what is missing, focuses it and shows a message; the email form
  does the same instead of the old error at the bottom. `app.css`: gate, lock hint, shake and highlight (reduced
  motion respected by the existing global rule). Login page unchanged.
- Tests: `e2e.js` 199 checks — passed (new: locked button, nudge of company name then terms, focus, no Google
  request before acceptance, unlock). Screenshots light and dark. README « Studioma › 3 » updated.
- Committed and pushed on this branch; not merged.

### 2026-11-21 — Claude Code — Studioma admin: compact Live activity
- Owner's feedback on the live admin: « Live activity take all the screen » (30 rows, many identical « added a
  card to a Studio »).
- `studioma/assets/admin.js`: consecutive repeated actions of one person are grouped (« added 12 cards to
  Studios »; cards, messages, applications, Studios, projects, guests), 25 lines at most, redrawn only when it
  changes; layout: Online now + Emails stacked beside Live activity, charts, then Platform totals full width.
  `admin.css`: feed of fixed height (440 px) with its own scroll, online list capped. `lib/admin.php`: the feed
  sends 80 raw events so grouping still fills the list.
- Tests: `tests/studioma/admin.js` 103 checks and `e2e.js` 195 checks — passed; screenshots desktop and mobile
  (no horizontal scroll). Committed and pushed on this branch; not merged.

### 2026-11-20 — Claude Code — no deployment cron on the server
- Owner's terminal output: server clone `~/dehini-com` was on `claude/trusting-keller-rynk1j` at `1a498c7`, clean;
  `git pull` fast-forwarded it to `fed2b58`. `crontab -l` lists **no `dehini-com` deployment line** (only other
  sites' jobs). Live site had PR #69 images and PR #72 files, so earlier deployments were copied by hand.
- `cron.php` "Could not open input file": the file had not been copied to `public_html` yet (expected).
- Gave the owner the commands to return the clone to `main`, copy `studioma/` + `admin/index.html`, and add the
  deployment and Studioma cron jobs (optional, owner's decision).

### 2026-11-20 — Claude Code — admin merged but not deployed
- Owner merged PR #74 (`5a0b124`) at 23:15 UTC and ran the `cron.php` command by hand (output hidden by
  `>/dev/null`; the file was not on the server yet). Live check at 23:18–23:25 UTC: `/studioma/admin/`,
  `assets/admin.js`, `unsubscribe.php` → 404, `assets/app.js` → 200: the deployment cron did not copy `main`.
- This branch fast-forwarded to `origin/main`. No code change.

### 2026-11-20 — Claude Code — Studioma: platform administration
- Branch `claude/trusting-keller-rynk1j`, base `main` @ `1218970`; committed and pushed (commit after `56d6fc9`).
- Owner's request: « adminstration for studioma … reeltime stats and gestion accounts and anythink helped me and
  also the part of emailing ».
- Done: `studioma/admin/` (+ `assets/admin.{js,css}`) — Live overview (online now, DAU/WAU/MAU, today's activity,
  6 charts over 30 days, live feed, totals, email health; polls every 10 s), Accounts (search, filters, sort, CSV
  export, record drawer: usage counts, active days, emails received, admin history; actions: email the person,
  reset link, confirmation link / mark confirmed, sign out everywhere, disconnect AI, news opt-out, suspend /
  lift, delete), Moderation (posts, comments, opportunities, companies, case studies), Emails (campaigns with live
  preview, audiences, test send, batched sending with pause/resume/cancel/duplicate; email log; sending settings
  and test; cron status), System (versions, DB, storage, integrations, admin log).
- Backend: `studioma/lib/admin.php` (routes with access `admin` in `ROUTES`, `require_admin()` = `/admin`
  session + CSRF); DB **v6** (`users.suspended`/`suspend_note`, `activity_days`, `mail_log`, `campaigns`,
  `mail_queue`, `admin_log`); suspension enforced in `current_user()`, `start_session()`, `api_login`,
  `api_forgot`, `api_reset`, `bearer_user()` (MCP), hidden in profile/search/suggestions/talent/feed;
  `mail_send_logged()` logs every email; `send_mail()` accepts extra headers; `account_destroy()` extracted from
  `api_account_delete` (also fixes: a solo-owned company was deleted before a later check could refuse);
  `user_seen()` (last_seen every minute + activity_days); `studioma/unsubscribe.php`; `studioma/cron.php`; setting
  `email_news` (+ toggle in Settings); link from `/admin`.
- Files: `studioma/{api.php,cron.php,unsubscribe.php,config.example.php}`, `studioma/lib/{admin,core,auth,oauth,social,talent}.php`,
  `studioma/admin/index.html`, `studioma/assets/{admin.js,admin.css,app.js}`, `admin/index.html`,
  `tests/studioma/{admin.js,e2e.js,run.sh,setup.sh,README.md}`, `README.md` (Studioma § 7 Administration, sections
  renumbered 8–10), `AGENTS.md`, `docs/{DECISIONS,ROADMAP,PROJECT_CONTEXT}.md`.
- Decisions: S13–S17 in `docs/DECISIONS.md`.
- Tests: see « Validation at this checkpoint » above. UI checked by screenshots (desktop 1360 px, mobile 390 px,
  no horizontal scroll).
- Uncommitted / unpushed: nothing.
- Exact next step: owner opens/merges the PR, then the post-merge actions in « Next recommended action ».

### 2026-11-20 — Claude Code — server clone must stay on `main`
- The owner switched the server's deployment clone (`~/dehini-com` on `oort-shared`) to
  `claude/trusting-keller-rynk1j` and tried to start `codex` there (not installed). Live site unaffected: that
  branch had the same code as `main` after PR #73. Asked the owner to `git checkout main` there.
- Added the rule « never run agents or switch branches in the server clone » to `AGENTS.md` § 3,
  `docs/PROJECT_CONTEXT.md`, `docs/DECISIONS.md` (R10) and `docs/ROADMAP.md` (owner action).
- PR #73 (shared agent setup) was merged by the owner: `main` @ `1218970`. This branch was fast-forwarded to it.
- Docs only; no tests needed (no code changed).

### 2026-11-20 — Claude Code — shared Claude Code / Codex setup (this checkpoint)
- Added `AGENTS.md` (canonical shared instructions), `CLAUDE.md` (imports `@AGENTS.md`), `HANDOFF.md`,
  `docs/PROJECT_CONTEXT.md`, `docs/DECISIONS.md`, `docs/ROADMAP.md`, a read-only Claude Code SessionStart hook
  (`.claude/settings.json`, `.claude/hooks/session-start.sh`), and protective `.gitignore` patterns (env files,
  keys, tokens, local databases, dependencies, temp files). No tracked file became ignored.
- Fast-forwarded this branch to `origin/main` (`6aa8755`) first; nothing was lost (the branch had no commit
  outside `main`).
- No application code, UI, schema or API changed.
- Tests: Studioma 788 checks (5 suites), SWANBIDA 119, Maillage 181 — all passed; `php -l` (108 files) and
  `node --check` (47 files) clean. Hook validated: exits 0 in ~20 ms, changes nothing, survives a bad path.

### 2026-11-20 — Claude Code — Studioma: Meta Pixel + Conversions API (`1a498c7`, PR #72, live)
- `studioma/lib/meta.php`, `studioma/assets/meta.js`, hooks in `api.php`, `lib/auth.php` (`_meta` in responses),
  `lib/core.php` (config), CSP in `studioma/.htaccess`, tests `tests/studioma/meta.js` + e2e checks.
- Dataset `1718566156353795`; token read from `~/studioma-data/meta-token.txt` (not in Git). Event list and
  privacy rules: README « Studioma › 6 », `docs/DECISIONS.md` S10–S12.

### 2026-11-20 — Claude Code — Studioma: guest sharing + secure links (`7427e19`, `241ccdf`, PR #71, live)
- Guests without account: `studioma/lib/share.php`, `GUEST_ROUTES` in `studioma/api.php`, hooks in `access.php`,
  `studio.php`, `cards.php`, `files.php`; UI `assets/guest.js`, Share dialog in `assets/studio.js`; DB schema v5.
- Clean links `https://dehini.com/studioma/s/<key>` via `studioma/s.php`; tests `tests/studioma/share.js`.

### 2026-11-20 — other session — « Projets » showcase of the platforms (`3f8e9f5`, PR #69, live)
- `index.html` (`SHOWCASE`), `img/projets/*.webp`, `tools/vitrine/captures.js`.

### 2026-11-17 — Claude Code — Studioma MCP server, 44 tools (`f9e8ef1`, PR #68, live)

## Template for the next entry

```
### YYYY-MM-DD — <Claude Code | Codex> — <task>
- Branch / base commit / checkpoint commit (or "uncommitted"):
- Done:
- Files changed:
- Decisions (also add to docs/DECISIONS.md):
- Tests run and results:
- Uncommitted / unpushed:
- Blockers / open questions:
- Exact next step:
```
Owner decides on deployment. Agents: no further 2.3.0 work planned; fix only what the owner reports.


## 2026-12-27 — revue pré-publication Google Play
Branche locale `codex/impact-play-compliance-20261227`, base `da1f37ba1a27afa414ad3a304a3368357c5e71a0`. Aucun merge ni déploiement. Android : `codex/play-compliance-20261227` (base `1385551`), candidat 2.5.4/14.
- API report : 404 pour contenu absent/non publié ; mise à jour atomique conditionnée au statut publié ; notification du modérateur au premier signalement (et au seuil de masquage) ; ancien limiteur IP conservé.
- Politique de confidentialité FR/AR/EN révisée : réponses de santé facultatives synchronisées, récits privés, identifiant invité, médias conditionnels, sauvegardes/journaux. Confirmer durée de rétention réelle et flux média authentifié avant publication.
- PHP 8.5.12 : `php -l impact/api.php` OK ; `run_local.py --suite report` 7 vérifications OK ; `--suite account_deletion` 7 vérifications OK (compte, session, réponse, récit privé, refus mauvais mot de passe). Tests isolés, aucun utilisateur réel.
- `--suite delete` : 47 succès, 29 échecs des parcours/chat duo, identiques sur le worktree détaché au commit de base. Cause non établie ; à investiguer. `--suite web` retourne 0 mais parcours non exécuté (Playwright introuvable) : non validé.
- À faire avant mise en production : validation blocage des auteurs anonymes (UGC), âge dans tous parcours, modération opérationnelle, rétention des sauvegardes et journaux, nettoyage des contenus média, tests authentifiés. La collecte de données de santé/UGC ne doit pas être omise dans Play Data Safety.

**Suite delete résolue :** les 29 échecs historiques venaient de `do_you_remember`, mode retiré. La fixture utilise désormais `impact_compare` et le pack virtuel 810005 (validé par BAY_PACKS), sans réactivation de mode ni modification du produit. Relance : 76/76 vérifications, code de sortie 0.
