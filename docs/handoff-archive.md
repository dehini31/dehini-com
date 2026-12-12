# HANDOFF archive (until 2026-12-11)

Full text of `HANDOFF.md` as it was on 2026-12-11, before it was shortened. History only: the current state is in
`HANDOFF.md`. Read an entry here only when a task needs that detail.

## Current state — 2026-12-11

| | |
|---|---|
| Latest work (other branch) | **dehini.com 2027 redesign** (2026-12-08) on **`claude/confident-hamilton-t99rbn`** (from `main` `31083fa`; pushed; no pull request — not asked): new server-rendered personal/consulting site `index.php` + `site/`, admin tabs (leads, diagnostics, articles, settings), `deploy.sh`, `tests/site/`. **Merged into `main`** (PR #98, `06668a4`, 2026-12-08, seen in `git log` on 2026-12-09); whether the cron line was switched to `deploy.sh` is *(unverified)* (see the Log entry of 2026-12-08). Touches no other platform |
| Parallel work (other branch) | **ELBAHI FERTI multi-page site** (2026-12-03) on **`claude/el-bahi-com`** — since merged into `main` (PR #97, `740cb15`, seen in `git log` on 2026-12-08; see the Log entry of 2026-12-03): independent of Studioma, touches only `elbahiferti/`, `tests/elbahiferti/`, docs |
| Parallel work (Impact) | **Impact « Do You Know Me? », circles, social profiles, shared-link page `impact/defi.php`** (2026-12-08), then **minimum age 16 from the full date of birth + legal pages** (2026-12-09), then **release 2.1.0 finalisation: `.well-known/assetlinks.json`, social-report moderation queue in the admin, terms (moderation, protection of minors), v7 → v8 migration test, backup and migration-check tools**, then **`main` merged in and the `/admin` cookie path fixed for every platform (D7)** (2026-12-09), on branch **`claude/impact-do-you-know-me`** (from `main` `31083fa`, now includes `main` `06668a4`): imported from the owner's bundle and **pushed on 2026-12-11** (code head `02e3f2f`), **pull request #99 merged into `main` by the owner on 2026-12-11 08:47 UTC (`0755764`) and deployed** (live checks below); whether the backup and the rehearsal on a copy (`docs/impact-2.1.0-migration-v8.md` steps 1–4) were done before the merge is *(unverified)*; touches only `impact/`, `tests/impact/`, `.well-known/`, `tools/impact/`, `admin/api.php` (cookie path), docs. See the Log entries of 2026-12-08 to 2026-12-11 |
| Last agent | Claude Code (cloud session) |
| Branch | **`claude/trusting-keller-rynk1j`** (tracks `origin/claude/trusting-keller-rynk1j`): fast-forwarded to `main` `4aba1c1` (M3 merged, PR #95), then the **M4 Onboarding commits** on top. **No open pull request** for M4 (not asked yet) |
| Base code | `main` @ `4aba1c1` (Studioma M1 + M2 + M3, DB **v17**). **`main` = production, deployed automatically**: the README « Installation › 4 » cron runs every 5 minutes on the server (verified 2026-12-02 in the owner's `crontab -l`; errors in `~/deploy-dehini.log`), so **a merge into `main` is live within 5 minutes, migrations included, for every user**. Nightly SQLite backup at 03:17 to `~/backups/studioma-<day>.sqlite` (7 days). M2/M3 live state after PR #93/#95: *(unverified from this session)* |
| Checkpoint | the commit that last changed this file: `git log -1 --format='%H %s' -- HANDOFF.md` |
| Uncommitted work at checkpoint | none |
| In progress | **Studioma evolution program** (decision S42): M1, M2, M6 (« Module 03 ») done and merged; **M8 Onboarding = owner's « Module 04 » done** (decision S46, DB **v18**) — committed and pushed on the branch, **not merged, not deployed**. Stopped as the program requires; waiting for the owner's review (merging deploys it within 5 minutes) and the next module prompt (recommended order: M7 Reports) |
| Last task changed application code? | **yes** — Studioma (onboarding server + UI, migration v18, welcome replaced, admin funnel, tests, docs) |
| Codex access | **not verified** — Codex has not been run on this repository from this session |

**Start here (Codex or Claude)**

1. `git fetch origin`, then `git switch claude/trusting-keller-rynk1j` (or `git switch -c codex/<topic> origin/claude/trusting-keller-rynk1j`).
2. Read **`docs/studioma-evolution.md`** (§ 12 progress, § 13 acceptance, § 14 rules), DECISIONS **S46** (onboarding),
   S45, S44, S43 and S42, then `docs/studioma-security.md` (§ 7 bis–quinquies) and `docs/studioma-mcp-tools.md`.
3. Program protocol (one module per prompt, audit → plan → implement → tests → docs → **stop**): § 14 of
   `docs/studioma-evolution.md` and `CLAUDE.md` « Studioma evolution program ».
4. Checks: `AGENTS.md` § 5 (lint, then `tests/studioma/run.sh`, ~45 min, **20 suites** + `billing-config.php`).

**M4 (program M8) Goal-based onboarding — what was done (2026-12-02)**
- Server: `studioma/lib/onboarding.php` (new). Goals (content, clients, team, career, projects) → up to 3 recommended
  official templates (category can promote ecommerce / video / approval); first actions (idea, plan, approval — only with
  the `approvals` feature; opens Share when nobody can approve yet —, portfolio — portfolio template). Routes:
  `onboarding` (GET: state, goals, categories, choices; with `where` only a tip), `onboarding_save` (progress, resume,
  skipped → active), `onboarding_create` (through `api_template_apply` with `project_name`, `company_id`,
  `examples_max` 4, params from the name; Simple Mode as the person's `studio_views` choice when
  `STM_SIMPLE_MODE_DEFAULT`; id drawn once with the row; reused Studio; new id if that Studio is archived/lost; wizard =
  client id, no state, no preference), `onboarding_finish` (action or skip), `onboarding_tip` (dismiss / off).
  `onboarding_after` (api.php): first card, first meaningful action, and completion if still active. Admin
  `admin_live.onboarding` funnel (30 days). `me.user.setup` {status, eligible, step, tips}. Migration **v18**
  (`onboarding`, `meta.onboarding_since`). Templates (additive): `examples_max`, `company_id` pass-through; Meta
  `template_apply` company category fixed; `onboarding_create` in `JOURNEY_ACTIONS` and `meta_after`.
- UI: `assets/onboarding.js` (new): `#/welcome` 3 steps (goal cards; name / category / template radios with preview
  « Choose this template » / example cards / « More options » Studio name; ready screen with first actions), in-place
  updates (no re-render on template/category change), nothing posted before terms are accepted; `#/setup` wizard (state
  in sessionStorage, fresh request id, dropped once done); Home resume banner; one tip on Home and on the onboarding
  Studio; « Create an idea » focuses Simple quick add (`?first=idea`); card panel `?part=collab`; board `?share=team`.
  Old welcome removed from `app.js`; « Guided setup » on empty Projects and in « New project »; admin « Guided setup »
  panel. `templates.js` exposes `SM.templatePreview(ref, {choose})` and `SM.templateUtil`. CSS logical properties,
  `.ico-dir` flipped in RTL. axe-core: 0 violations on the three steps (light and dark).
- Tests: `tests/studioma/onboarding.js` (new, **107 checks**, API + browser + phone); `e2e.js` takes the Skip path, then
  the profile dialog and « New project » (same fixture « Vélora / Social 2026 »); `modes.js` uses the new step 2; schema
  18 in `admin.js` / `billing.js`; `templates.js` still 179/179.
- Docs: README « Studioma › 19 » (+ accounts line, file map, tests), DECISIONS S46, evolution § 12 (M6 merged, M8 done),
  ROADMAP, PROJECT_CONTEXT (v18, 74 tables), security § 7 quinquies, MCP doc (no new tool), tests README (20 suites).

**M4 — points for the owner to confirm** (decided without asking; easy to change)
1. Owner's « Module 04 » is the program's **M8 Onboarding**.
2. **The old welcome is replaced**: no profile step (Home keeps « Complete your profile »), and company accounts no
   longer get the « what does your company do » step (company page editable as before).
3. **Simple Mode follows the existing switch** `STM_SIMPLE_MODE_DEFAULT` (on in production): if you turn Simple off
   site-wide, onboarding does not force it.
4. **Existing accounts** (created before the deployment of v18) never see the onboarding; they can use the wizard.
5. **Languages**: the Studioma UI is English only — « existing languages » = English + RTL-safe layout (Q2 still open).
6. **Analytics**: first-party funnel in the admin (keys and dates); no new Meta events (existing CreateProject /
   CreateStudio / CreateCard already cover project and card creation).
7. Recommended templates per goal and the 10 business categories are a first proposal.

**M3 Smart Template System (decision S45, DB v17)** — merged in `main` by the owner (PR #95, `4aba1c1`). Details: README
« Studioma › 18 » and its Log entry. Owner points still open: company-scoped and community templates not built; drafts
must be approved in the app; example cards count toward the Free plan's monthly cards; only the project owner can include
example cards when saving a Studio as a template; official template contents are a first proposal.

**M2 Smart Card (decision S44, DB v16)** — merged in `main` by the owner (PR #93, `907f91b`). Details: its Log entry
and README « Studioma › 17 ». Owner points still open: three new card fields, « Mark as published » confirmed in the app
only (drag and drop / MCP unchanged), idea inbox not exposed to MCP.

**M1 — what was done (2026-12-02)**
- Server: `studioma/lib/views.php` (new) — `view_resolve` (one rule: Studio choice › account default › switch off ›
  account created before `meta.views_since` = Advanced › Studio default › Simple), stage helpers (stored
  `cols.stage`, never inferred from names; done/cancelled from `cols.kind`), default stage for new / duplicated /
  restored columns of an already-mapped Studio, template-based **suggestions** for managers, `api_studio_view_save`
  (personal, no `rev` change), `api_studio_simple_save` (manage only, enum-validated, foreign column → 409).
  `lib/core.php` migration **v15** (additive) + `STM_SIMPLE_MODE_DEFAULT`; `lib/studio.php` templates carry stages
  and a default view, `col_view` exposes `stage`, `board_data` adds `view` / `simple` for members only (not guests);
  `api.php` routes + `account_save` `settings.ui_mode` (a new default clears per-Studio choices); `lib/auth.php`
  default `ui_mode`; `views.php` required by `api.php`, `mcp.php`, `cron.php`.
- UI: `assets/simple.js` (new: lanes, quick add, next step through `card_move` / `card_handoff`, confirmation when an
  approval is pending, cancelled cards folded, unmapped Studio = real columns + « Match stages », « Simple mode
  stages… » dialog, Move-to grouped by stage, phone stage chips), `assets/board.js` (Simple / Advanced switch,
  hooks, drag and bulk only in Advanced), `assets/app.js` (Settings › Studio view), `assets/app.css` (logical
  properties, RTL arrow), `app/index.html` (script tag).
- Tests: `tests/studioma/modes.js` (new, API + browser, desktop / 375 / 320 px / RTL), `setup.sh` (`SIMPLE=1`;
  historical suites run with `STM_SIMPLE_MODE_DEFAULT` false = today's board), `run.sh`, schema 15 in `admin.js` and
  `billing.js`.
- Docs: README « Studioma › 16 » (+ organisation, tests), DECISIONS S43, evolution doc § 11 (Q4 answered) and § 12,
  ROADMAP, PROJECT_CONTEXT (v15), security § 7 bis, MCP doc (no new tool), tests README, `config.example.php`.
- Interpretation recorded in S43: accounts created before the deployment of v15 stay in Advanced everywhere (even in
  new standard Studios) until they choose — « preserve the current experience for existing users » wins; new accounts
  get Simple in standard Studios, Advanced in a blank Studio.
- Rollback: deploy the previous code; the v15 columns/table are ignored by it; nothing to drop. Backup before deploy:
  copy `~/studioma-data/` (README « Studioma › 14 »).
- Found outside the module and suggested as a separate task: the `html` template drops booleans, so existing
  `aria-pressed="${bool}"` bindings rendered empty. **Fixed by the owner's other session** (branch
  `claude/fervent-dirac-yegtfo`, PR #91, merged into `main` and into this branch — see its Log entry): new UI writes
  boolean `aria-*` values as `${on ? 'true' : 'false'}`, as `simple.js` and the mode switch already do.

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

### 2026-12-11 — Claude Code — Impact 2.1.0 merged and live (pull request #99)
- The owner merged pull request #99 at 08:47:48 UTC (merge commit `0755764`; code head `02e3f2f` + two doc commits).
  Read-only public checks at 08:57 UTC, after the cron: `https://dehini.com/.well-known/assetlinks.json` **200**,
  `application/json`, no redirect, `com.dehini.defiimpact` with the two Play fingerprints (`9B:01…00:A4`,
  `B3:51…0B:C6`); `/admin/api.php?action=session` now sets `dehini_admin` with **`path=/`** (was `/admin/` at 08:48,
  so D7 is live); `/impact/api.php?action=config` 200 (the first Impact request runs the v8 migration);
  `/impact/defi.php` without a code 404 as designed.
- **Not verified (no server access)**: whether steps 1–4 (backup, rehearsal on a copy) were run before the merge;
  `user_version = 8` and `integrity_check = ok` on `~/impact-data/impact.sqlite`; the platform admins opening after a
  real `/admin` login; `IMPACT_NOTIFY_EMAIL`. **Next step (owner)**: step 6 of `docs/impact-2.1.0-migration-v8.md`
  in the cPanel terminal, and a backup now if none was taken (step 3).

### 2026-12-11 — Claude Code — Impact 2.1.0: bundle imported, verified, pushed; pull request #99; v8 procedure
- Owner's request: import `claude/impact-do-you-know-me` from `impact-do-you-know-me.bundle`, check the commits and
  the compatibility with `main`, push, open a pull request to `main`, prepare the backup and v8 migration procedure for
  the dzSecurity server. **No new development**, no merge before the backup and the validation on a copy of the
  production database, no Android key change, no AAB rebuild (2.1.0, versionCode 4).
- **Integrity**: `git bundle verify` OK (prerequisites `06668a4`, `31083fa` present); head `02e3f2f`, six commits on
  `main` `06668a4` (five + the merge of `main`); `git fsck --full --strict` clean; GitHub head = `02e3f2f` after push.
- **Compatibility with `main`**: merge base = `origin/main` `06668a4` itself → no conflict. The internal merge
  `4686348` had conflicts only in `HANDOFF.md` and `docs/DECISIONS.md`, resolved keeping both sides (re-merge
  recomputed; every line `main` added to `DECISIONS.md`, `README.md`, `ROADMAP.md` is present; in `HANDOFF.md` only
  the « redesign not merged » row was updated to « merged »). No code conflict. `impact/` identical between `31083fa`
  and `06668a4`. No secret, key, `config.php`, AAB/APK or keystore in the commits.
- **Tests on `02e3f2f`** (fake hostings): `php -l` whole repo clean; `tests/impact/run.sh` 151/151 + admin-cookie
  check; `tests/impact/migration.sh` with old code = `06668a4`: 100/100; `verifier-migration.php` on a v7 database
  filled by the old code: « migration sans perte » (26 tables unchanged, 13 new); `tests/site/run.sh` 54 + 96;
  `tests/maillage/run.sh` green; `tests/elbahiferti/run.sh` 152/152; `tests/swanbida/run.sh` green;
  `tests/studioma/run.sh`: exit 0, 20 suites + `billing-config` 13/13, 0 failures (2,193 passed checks).
- **Procedure** `docs/impact-2.1.0-migration-v8.md` (new, documentation only, + a pointer in README « Défi Impact ›
  14 »): read-only pre-checks (`user_version = 7`, stop if already 8), tools and branch code downloaded from GitHub
  **pinned to `02e3f2f`** into `~/impact-essai/` (never touching `~/dehini-com`) with SHA-256 checks, backup
  (`sauvegarde.php`, `VACUUM INTO` fallback), rehearsal on a copy (`verifier-migration.php`), fresh backup just
  before merging, post-deploy checks (schema 8, `assetlinks.json`, admin cookie, `IMPACT_NOTIFY_EMAIL`), rollback
  (code-only revert, or SQLite-backup-API restore). Every PHP command was run against a fake `$HOME`. One read-only
  public GET to `https://dehini.com/impact/api.php?action=config` was made while testing the commands (200).
- Not verified (no server access): the server's PHP CLI version and extensions, the real production schema, which
  cron line is active, the Play Console fingerprints.
- **Next step (owner)**: run steps 1–4 of the procedure on the server and post the `verifier-migration.php` output
  on pull request #99; if « migration sans perte », fresh backup, merge, then the step 6 checks.

### 2026-12-09 — Claude Code — Impact 2.1.0: main merged in, `/admin` session cookie fixed for every platform
- Branch `claude/impact-do-you-know-me` (local, **not pushed, not merged, not deployed**): merge of `origin/main`
  `06668a4` (2027 redesign, PR #98) — conflicts only in `HANDOFF.md` and `docs/DECISIONS.md`, both sides kept — so
  the branch merges into `main` without conflict. `deploy.sh` still copies `impact/` and `.well-known/`; the root
  `.htaccess` rewrites neither.
- **Production regression found (from PR #98, already in `main`)**: `admin/api.php` set the `dehini_admin` cookie with
  `path=/admin/`, so browsers stopped sending it to `/impact/api.php`, `/studioma/…`, `/maillage/…`, `/marketing/…`,
  `/metakpis/…`, which read the same session (S13): their admins answer 401 right after a successful login.
  Reproduced locally with `main`'s code (login 200 on `/admin/`, then `impact/api.php?action=mod_list` 401; same
  session id sent by hand: 200). **Live: confirmed** on 2026-12-09 that `https://dehini.com/admin/api.php?action=session`
  (no login) answers `Set-Cookie: dehini_admin=…; path=/admin/` — so the live platform admins are affected now
  (the effect after a real login was not observed: it needs the owner's password).
- **Fix (D7)**: cookie path `/` (HttpOnly, Secure, SameSite=Strict kept); at `login` and `session` the old
  `/admin/`-scoped cookie is erased and the session re-set on `/`, so an already logged-in browser recovers on its
  next admin page load without a new login (checked with a cookie jar holding only the old cookie). Regression
  check added at the end of `tests/impact/run.sh` (real login through `/admin/api.php`, then `mod_social` with a
  path-aware cookie jar): fails on `main`'s code, passes now. Same evidence for Maillage: `tests/maillage/run.sh`
  on `main`'s code stops at « Validation par le propriétaire du site » (its admin stays closed after the `/admin`
  login, real Chromium); with the fix the whole suite is green.
- **Tests (2026-12-09)**: `tests/impact/run.sh` 151/151 + admin-cookie check; `tests/impact/migration.sh` 100/100;
  `tests/site/run.sh` 54/54 unit, 96/96 e2e; `tests/maillage/run.sh` all green; `tests/studioma/run.sh` all green;
  `php -l` clean.
- **Next step**: owner pushes the branch from the bundle and merges it (deploy plan in the Android project's
  `docs/DEPLOIEMENT_SERVEUR_2.1.0.md`); the cookie fix alone could also be merged first, since every platform
  admin is affected now.

### 2026-12-09 — Claude Code — Impact: release 2.1.0 finalisation (App Links, moderation, migration safety)
- Fourth commit on local branch `claude/impact-do-you-know-me` (base `main` `31083fa`), **not pushed, not merged,
  not deployed**. Owner's request: finalise Impact Challenge 2.1.0 for the existing closed test track, no new
  feature, no deployment or Play publication without approval, no key change (no PEPK).
- **App Links**: `.well-known/assetlinks.json` (new) declares `com.dehini.defiimpact` with the **two Google Play
  SHA-256** given by the owner (Play app-signing key `9B:01:…:00:A4` and the extra fingerprint of the Play Console
  file `B3:51:…:0B:C6`). The upload key (the Android project's « DEV » key) is **not** included (owner: not on the
  production domain without explicit validation). `.well-known/.htaccess`: `AddType application/json .json`. The live
  URL answered **404** on 2026-12-09 (no other app's association to preserve); the cron copies `.well-known/`.
- **Moderation** (Google Play UGC policy): reports from challenges and circles were stored (`social_reports`) but no
  page showed them. `impact/admin.html`, tab Récits: new section « Signalements des défis et des cercles » using the
  existing `mod_social` / `mod_social_set` actions (hide and close, close, delete the author's account through the
  existing `mod_user_delete`). `impact/lib/play.php`: `notify_social_report()` emails `IMPACT_NOTIFY_EMAIL` (at most
  one email per 15 minutes, `meta` key `social_report_mail`).
- **Terms** (`impact/conditions.html`, fr/ar/en, § 5): reports reviewed by the publisher, content hidden or removed,
  author's account may be deleted; **protection of minors** clause (child sexual abuse and exploitation prohibited,
  content removed, account deleted, facts reported to the authorities as the law requires). The Android app now
  shows « you accept the terms of use » with a link before account creation, before publishing a public story and
  in the social consent card.
- **Migration safety**: `tests/impact/migration.sh` (new): the `31083fa` code fills a v7 database (accounts,
  answers, public/private stories, reaction, report, account deletion), `tools/impact/sauvegarde.php` backs it up,
  the current code migrates it (v8, `integrity_check`, `foreign_key_check`, every v7 table byte-identical, v7
  sessions still valid, social consent and circle on v7 accounts), the old code still works on the v8 database
  (rollback of code only, account deletion cascades the social data), the restored backup equals the v7 snapshot.
  `tools/impact/verifier-migration.php` (new): the same check on a **copy** of the production database, outside
  `public_html`, before merging. `tools/` is not deployed by the cron.
- Tests: `tests/impact/run.sh` **151/151** (10 new moderation checks; `run.sh` writes a test-only admin session
  file in the fake hosting); `tests/impact/migration.sh` **100/100**; `php -l` clean; admin JS `node --check`;
  admin queue checked in Chromium (list, « Masquer et clore » hides the message).
- Legal note for the owner (not legal advice): Algerian Law 18-07, art. 8, requires the legal representative's
  consent to process a child's data; the age of majority in Algeria is 18. The app accepts 16–17-year-olds. The
  minimum age is one server constant (`SOCIAL_MIN_AGE`), so it can be raised without an app update. Owner's decision.
- **Next step (owner)**: review the four commits; back up the production database (`tools/impact/sauvegarde.php`,
  or the copy shipped in the delivery bundle before the merge); optionally rehearse with
  `tools/impact/verifier-migration.php` on a copy; then push/merge (deploys v8, the legal pages and
  `assetlinks.json` within 5 minutes); check `https://dehini.com/.well-known/assetlinks.json` (200,
  `application/json`); set `IMPACT_NOTIFY_EMAIL` in `impact/config.php` if not set.

### 2026-12-09 — Claude Code — Impact: minimum age 16 from the full date of birth, legal pages
- Owner's decision: **minimum age 16** for Impact Challenge, as declared in Google Play Console, with the **full date
  of birth** (day, month, year) asked in the app and on the web page. Third commit on local branch
  `claude/impact-do-you-know-me` (still **not pushed**, not merged, not deployed; handed over as a git bundle).
- Server (`impact/lib/play.php`): single source of truth `SOCIAL_MIN_AGE = 16` (`SOCIAL_ADULT_AGE = 18`); exact age
  from `birth_date` (`YYYY-MM-DD`, server timezone, access from the 16th birthday); bands `too_young` / `minor` /
  `adult`; `social_user` refuses every social action below 16 (`age`, 403), even if `social_ok` was forced in the
  database; `social_me` returns `min_age` and, to the person only, `birth_date` + `band`; `social_profile` refuses
  consent without a date (`required`), rejects impossible/future/pre-1900 dates (`range`), locks the date once set
  (`locked`), and **keeps a refused date** (consent off) so nobody can retry with another one. Closed a gap: consent
  was possible without any birth data.
- Migration **v8 amended** (`birth_year INTEGER` → `birth_date TEXT`): v8 was never deployed (the branch is not
  merged), so no production database has the old column. If v8 had already reached a server, a v9 would be needed.
- `impact/defi.php`: date field (`<input type="date">`) in the consent step, messages built from `SOCIAL_MIN_AGE`
  (fr/ar/en), a calm refusal note that stays after a reload.
- Legal pages (fr/ar/en, dated 9 December 2026): `conditions.html` new section 5 « Défis et cercles » (16+, date
  once, never shown, what others see, minors never matched with adults, reports and blocks; sections renumbered);
  `confidentialite.html` declares the social data (date of birth and its sole uses, social profile, challenges,
  circles, Impact matching, who sees what, deletion); `suppression-compte.html` lists the social data deleted. These
  three pages now say **« Impact Challenge »** only (the old app name « Défi Impact » / « تحدي الأثر » removed there;
  the website itself is unchanged).
- Decision I4 rewritten; README « Défi Impact » social section.
- Tests: `tests/impact/run.sh` **141/141** (new: day before / on the 16th birthday, 17 → minor, 18th birthday → adult,
  locked date after refusal, forced `social_ok` still refused, `required`, `range` ×4, `min_age`, date never in a
  public card); Playwright on `defi.php` against a throw-away copy: 15-year-old refused (fr, ar), refusal kept after a
  reload, 16th birthday accepted. `php -l` clean.
- **Next step**: unchanged — owner reviews the bundle, pushes the branch and opens a pull request; merging deploys
  migration v8 within 5 minutes. Update the Google Play data safety form (date of birth, see the Android project's
  `docs/store/PLAY_CONSOLE.md`).

### 2026-12-08 — Claude Code — Impact: « Do You Know Me? », circles, social profiles, shared-link page
- Branch `claude/impact-do-you-know-me` (base `main` `31083fa`), two commits: engine + circles + profiles (migration
  **v8**, additive), then `impact/defi.php` (shared links, browser play) with the sign-in return in `index.html`.
  **Not pushed**: this session was refused push access to the repository; the work was handed over as a git bundle.
  Not merged, not deployed.
- For the native Android app **Impact Challenge** (separate Kotlin project, not in this repository), which uses the
  same accounts and `api.php` (header `X-Impact-Token`).
- What exists: live challenges (5 rounds, 6/5/4/3/2 choices, tie-breakers, spectators, chat per phase, host mute /
  hide, reports), personal circles (invite codes, follower tiers, archive/restore, moderation), Impact Circles matched
  with consent within an age band, profiles (consent, birth year fixed once), follows, blocks, `mod_social` queue.
  `defi.php?c=CODE|cercle=CODE`: non-indexed public card (never a question or answer), `intent://` to the app,
  play in the browser with the site account (consent, join, live game, chat, results; circle join).
- Decisions I1–I6 (`docs/DECISIONS.md`); README « Défi Impact › 14 »; ROADMAP « Blocked » entry.
- Tests: `tests/impact/run.sh` **129/129** (engine, circles, profiles, `defi.php`); browser run of `defi.php` with
  Playwright against a throw-away copy (consent → join → lobby chat → 5 rounds → victory; circle invitation; Arabic
  RTL); the Android app's end-to-end test (`LiveGameE2ETest`, 4 phones) against the same local copy: green.
  `php -l` clean on every changed PHP file.
- Owner to decide: the provisional rules (I5); `/.well-known/assetlinks.json` with the Play app-signing SHA-256
  (verified App Links); a voice service (I3, none connected: the UI says « voice soon »).
- **Next step**: owner reviews the bundle, pushes the branch and opens a pull request; merging deploys migration v8
  within 5 minutes.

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

### 2026-12-11 — moved from `HANDOFF.md` « Done » to keep it under ~80 lines

- **Agent tools.** RTK 1.3.0 (OSS edition, Apache-2.0: hooks + filters, no pipeline engine, no proxy,
  telemetry off) and codebase-memory-mcp 0.13.0 (local graph, MCP, UI off), both checksum-verified, installed by
  `tools/dev/agent-tools.sh` and configured for **Claude Code** (`~/.claude.json`, `~/.claude/settings.json`: RTK
  `PreToolUse` Bash hook + graph hooks) and **Codex** (`~/.codex/config.toml`, `hooks.json`, `AGENTS.md`). The same
  script is the **setup script of the cloud environment « Default »** (approved 2026-12-11; runs on each fresh
  container: install, configure, index every checked-out repo). `.cbmignore` excludes secrets, signing keys,
  databases, personal data (`data.json`, uploads), builds, binaries, `graphify-out/`. Verified here: fresh-`$HOME`
  run (11 s, exit 0, idempotent), MCP stdio handshake (17 tools), `search_graph`, RTK hook rewrite, exit codes and
  error text preserved. Graph of this repo: 436 files, 7,688 nodes, 31,573 edges (~6 s).
  Re-verified in a later session (2026-12-11, this merge): re-running `tools/dev/agent-tools.sh` against a
  container that already had both repos cloned is idempotent (exit 0, ~2 s, no re-download — pinned versions
  already installed) and indexed both `dehini-com` and the now-attached `impact-challenge-android`
  (161 files, 2,168 nodes, 11,988 edges) in the same pass. The *Kotlin Android app unreachable* limit noted below
  is resolved: the app's repository (`dehini31/impact-challenge-android`) exists on GitHub and is indexed.
  Remaining limits: in the session that first installed the tools the MCP server was not loaded (graph used
  through `codebase-memory-mcp cli`); Codex cloud (chatgpt.com/codex) still needs `bash tools/dev/agent-tools.sh`
  run in its own environment setup (owner).
- **Impact 2.1.0 live** (PR #99, `0755764`): « Do You Know Me? », circles, social profiles, age 16+,
  moderation, `assetlinks.json`, admin cookie on `/` (D7). Public checks OK after deploy. Server-side checks
  (step 6 of `docs/impact-2.1.0-migration-v8.md`: `user_version = 8`, admin login, `IMPACT_NOTIFY_EMAIL`) and
  whether a backup was taken before the merge: *(unverified)*.
- 2026-12-08 — dehini.com 2027 site merged (PR #98); whether the cron line now runs `deploy.sh`: *(unverified)*.
- 2026-12-03 — ELBAHI FERTI multi-page site merged (PR #97).
- Studioma evolution program (S42): M1 Simple mode, M2 Smart Card, M3/M6 templates, M8 onboarding all merged
  (PR #90–#96, DB v18). `docs/studioma-evolution.md` § 12 and `docs/ROADMAP.md` still described M8 as "done, not
  merged" when it has in fact been live since PR #96 (2026-12-02, `774ac1a`) — corrected in that pass.

## 2026-12-11 — Impact 2.2.0 increments 1-3, moved from HANDOFF.md « Done » to keep it under ~80 lines

- **Increment 2 (« Between Us » duo engine), `claude/compassionate-goldberg-186fhn` `c95972e`, not merged.**
  `migrate_v10` (additive): `users.guest` column + `duo_sessions`/`duo_participants`/ `duo_invites`/
  `duo_questions`/`duo_answers`. New `impact/lib/duo.php` (same rule as `library.php`: never depends on
  `lib/play.php`), `duo_*` routing prefix. Session creation from a pack or explicit template ids; internal
  invites (blocked-user check reuses the existing `blocks` table) and external invites (single-use token,
  7-day expiry, unauthenticated peek exposing only mode/play_mode/lang); browser guest join
  (`duo_guest_join`: pseudonym, age ≥16, terms, `users.guest=1`, immediate cookie/token login, no install).
  Privacy rule enforced structurally, not by bookkeeping: a partner's answer is never returned until both
  roles have a locked row for that rank (`duo_reveal_ready`, recomputed on every read). Mode-specific answer
  `kind` (`how_well_do_you_know_me`: A answers truthfully, B guesses; the other four experiences: both answer
  for themselves). `duo_state` returns each participant's own next unanswered rank plus their revealed
  history — the same rule serves direct and async play (single-phone is a client-only UI difference, no
  server distinction needed).
  - Tested: `tests/impact/duo.php` (new, run by `run.sh` behind `library.php`'s flag-enabled second server):
    invitation edge cases (self-invite, unknown/blocked target, re-invite on a non-draft session, accept by
    the wrong account, revoke, decline), confidentiality before/after reveal for both a direct K-mode session
    and an async guest session, locked-answer rejection (409), double-skip rejection, consumed-token reuse
    rejection, cancel. Full suite: `run.sh` 151+33+39 checks, 0 failed; `migration.sh` 82+11+3, 0 failed
    (`users` row-hash comparison now projects onto its pre-migration column list — `migration/lib.php`'s
    `snapshot()` takes an explicit per-table column list, since an additive column on an existing table
    changes its row hash without changing its data); full repo PHP lint: 0 error.
  - Two real bugs found only by live HTTP smoke-testing (not by lint): `duo_accept` returned `ok()` was
    missing, so a successful accept still fell through to `api.php`'s legacy switch and answered 404; and
    `duo.php` called `play.php`'s `fail_fields()`, which isn't loaded on the `duo_*` route (fixed with a local
    `duo_fail_fields()`, same isolation rule as `library.php`).
- **Increment 2, hardening + Web guest page, `92ef8d6` and `8a11eac`, not merged.** Self-reviewed via
  `advisor()` after the increment-2 commit; 4 real bugs + 1 increment-1 gap found and fixed, each with a new
  `tests/impact/duo.php`/`library.php` case:
  - Async sessions were marked `completed` from the *first* finisher's own progress, locking the slower
    partner out of `duo_answer` (400). Fixed to require both participants' locked counts — and that count
    query must bind its integer placeholders as `PDO::PARAM_INT`: SQLite's type-ordering rules put any
    numeric value before any text value regardless of content, so a default string-bound `>= ?` on an
    integer count is always false.
  - A session stuck at `invited` after its only invite was revoked/declined/expired could never be
    reinvited (`duo_invite_*` requires `status = 'draft'`). Fixed: self-heals to `draft` once no pending
    invite remains.
  - `duo_answer` accepted any `option_key` unvalidated, and wrongly required free text (not a category) for
    `our_impact_on_each_other`. Fixed: validated against the question's pinned `lib_options`; `impact`-type
    now requires the category, text always optional.
  - Increment-1 gap: `impact`-type templates use a shared top-level `impactOptions` catalog, not per-question
    `options` — `impact_seed_library()` only read the latter, so all 19 impact templates got zero options.
    Fixed; `tests/impact/library.php` option count 460→536, new impact-type-specific assertion.
  - `impact/go.php` (new, self-contained PHP+HTML+JS, no build step, no CSP restriction in this project):
    the Web guest page `duo_invite_external`'s link already pointed to — it didn't exist, every external
    invite was a dead link. Peek → join (pseudonym, age ≥16, terms) → play (`duo_state`/`answer`/`skip`) →
    reveal, resuming via `duo_my` on load so a page reload after joining doesn't re-hit the now-consumed
    token. Verified end-to-end with Playwright (fr + ar/RTL, both found and fixed bugs no lint/test caught:
    dead "Send" button on impact-type answers, lost optional text on reveal, reload-after-join showing
    "expired", RTL bidi-reversed progress counter) — no automated browser test added (outside the PHP/cURL
    harness); verified by hand only.
  - Full suite after all fixes: `tests/impact/run.sh` 151+34+53 checks, 0 failed; `migration.sh` 82+11+3,
    0 failed; full repo PHP lint: 0 error.
- **Increment 3 (« Our Impact », permanent private space), `6e3dac8`, not merged.** `migrate_v11` (additive):
  `ourimpact_spaces`/`memories`/`goals`/`messages`/`prompts`/`prompt_answers`. New `impact/lib/ourimpact.php`
  (`ourimpact_*` prefix, same `IMPACT_BETWEEN_US_ENABLED` flag; depends on `duo.php`'s functions — safe since
  `duo.php` is required unconditionally in `api.php`, unlike `play.php`). Space proposed only after a
  completed duo session, created only once the other member explicitly accepts (never automatic); a pair has
  at most one open (`proposed`/`active`) space at a time (partial unique index), a new one can be proposed
  after decline or close. A block between the two members self-heals the space to `closed` (same pattern as
  `duo_release_if_no_pending_invite`). Dashboard (partner, shared duo session history via a read-only join,
  no data copy), memories and goals (each managed by its author; a goal reaches `done` only once both
  members validate their own contribution), text messages (delete reserved to the sender), export (limited to
  what the caller already sees via the list endpoints — no separate filtering needed since both members see
  each other once the space is active). Daily question / weekly challenge: opt-in per member, active only
  once both have opted in; template drawn from the library without repeating within a space; same structural
  reveal rule as `duo_question_for` (never the partner's answer before both have locked theirs for that
  period).
  - Tested: `tests/impact/ourimpact.php` (new, 53 checks): propose/accept/decline/leave lifecycle, pair
    exclusivity (409) and re-proposal after decline, non-member/non-participant rejections (403), auto-close
    on block, memories/goals/messages CRUD with author-only edit/delete, dual goal validation, daily-prompt
    opt-in gating and reveal-gated answers (including invalid `option_key` rejection and re-lock rejection),
    export. Real bug found only by live testing (not by review): the test's own `completedDuoSession()`
    helper didn't trigger the lazy `in_progress` → `completed` status recompute (done inside
    `duo_state_action`, never by `duo_skip`/`duo_answer` themselves) — a final `duo_state` call after the
    second participant's last answer was missing; without it every downstream `ourimpact_propose` call
    legitimately failed its `status === 'completed'` check. Full suite: `run.sh` 151+34+53+53 checks, 0
    failed; `migration.sh` 88+11+3, 0 failed; full repo PHP lint: 0 error.
- **Increment 1 (library), `01dc215`.** Order of execution is the spec's own § 11 (migrations+library first,
  then duo, then Our Impact, then group challenge, then full admin/notifications, then integration) — later
  increments continue on this same branch unless told otherwise.
  - `migrate_v9` (additive, idempotent): `lib_templates`/`lib_versions`/`lib_options`/`lib_packs`/
    `lib_pack_items`. `impact_seed_library()` imports the 150 question templates (20 each for the five
    two-person experiences, 50 for the group challenge) and 460 translated (ar/fr/en) options from
    `impact/lib/data/impact-2.2.0-questions.json` (exact copy of the Android repo's JSON, commit `66722e3`;
    provenance in `impact/lib/data/README.md`). Matching is always by stable option key, never translated
    text. A version whose `origin` is `admin` is never overwritten by a re-import (`mod_lib_reimport`, admin
    action, works regardless of the flag below). Packs of 5/10/20 per two-person experience (sliced by
    stable ID) and ten themed packs of 5 for the group challenge (BANQUE 3/3 ranges) — admin can recompose.
  - `impact/lib/library.php`: `lib_templates`, `lib_template`, `lib_packs`, `lib_pack` (read, gated behind
    `IMPACT_BETWEEN_US_ENABLED`, **off by default** — spec § 11 "flags off until validated"). New `lib_`
    routing prefix added to `api.php`; `lib/play.php` untouched, no regression on existing routes.
  - Tested: `tests/impact/library.php` (150 unique stable IDs; no empty ar/fr/en text or option; no
    duplicate option key per question; K/C = 4 options, G = 6; every pack has exactly its declared size;
    re-import idempotent — zero new rows on a second call; public read refused while the flag is off;
    `mod_lib_reimport` refused without an admin session), run by `tests/impact/run.sh`. Full suite:
    `tests/impact/run.sh` 151+20 checks, 0 failed. `tests/impact/migration.sh` (v7→v8 fixture, assertions
    updated 8→9 since current code now migrates further): 72+11+3 checks, 0 failed, rollback and backup
    restore both OK. Full repo PHP lint: 0 error.

## 2026-12-11 — Impact 2.2.0 increment 4, moved from HANDOFF.md « Done » to keep it under ~80 lines

- **Impact 2.2.0 increment 4 (pack collectif depuis la bibliothèque), `d5f32af` puis `0e3f3e7`, not merged.**
  New `play_draft_from_pack` action (`impact/lib/play.php`, gated by `IMPACT_BETWEEN_US_ENABLED`): fills an
  *existing* "Do You Know Me?" group draft (create it first with `play_draft_save`) from a `lib_packs` row
  (`mode = do_you_know_me_group`). The host supplies their real answer (`option_key`) for the pack's 5
  templates plus 3 dynamically-computed reserve/tie-break templates (`group_pack_reserve()`: next published
  group-mode templates by `stable_id`, cycling past the end of the bank — the 10 seeded packs have no spare
  templates of their own, and this never touches the already-seeded `lib_pack_items` rows). Text and option
  order are frozen at this instant from each template's latest version — the most recently inserted one
  (`lib_latest_version()`, same helper `duo.php`/`ourimpact.php` already use; `lib_versions` has no
  "published" status) — so a later admin re-import/new version never changes an already-built draft or
  published game (preservation of historical versions). Output reuses the exact
  `{prompt, options, correct}` shape `draft_question()` already produces and is written through the same
  `games.draft` JSON as manual drafts: **zero changes** to `draft_clean`, `draft_errors`, `play_publish` or
  the live game engine. Response returns the full rebuilt draft so the host's client can review/continue
  editing it with `play_draft_save`.
  - Tested: `tests/impact/group_pack.php` (new, run behind the flag-enabled second server): disabled by
    default, refused without login, unknown `option_key` refused per field, 5 rounds + 3 reserves with the
    right option counts (6/5/4/3/2 then 4) and the host's real answer as the correct one, non-group/unknown
    pack refused (404), reserve cycling at the end of the bank (G46-G50 pack → reserve picks up at G01), and
    — in this specific context — reading the library with the flag on, re-import after an admin edit, and
    historical-version preservation (a published round keeps its frozen text; a fresh draft from the same
    pack picks up the new version). The three general cases (library read with the flag on, admin re-import,
    historical versions) were already covered in increment 1's `tests/impact/library.php`; this is extra,
    narrower coverage for the pack-draft path itself — including, after a second `advisor()` pass, an
    actual `mod_lib_reimport` call (not just a direct version insert).
  - Design reviewed via `advisor()` before coding: confirmed the flag constant name, reused the existing
    `lib_latest_version()` helper instead of hand-rolling version selection, replaced a string-based reserve
    computation (`'G' . str_pad(...)`, which could pick an unpublished template or break on a non-numeric
    admin-added id) with one that only ever selects from the published-templates list, and made the action
    return the rebuilt draft instead of just `{id, saved_at}`.
  - A second `advisor()` pass (before starting increment 5) caught a real gap in the duo engine, in scope
    as a § 11 recette item ("impossibilité de lire les réponses … après blocage") rather than this
    increment itself: `duo_question_for`/`duo_state`/`duo_answer` never checked `blocks`, so a block made
    mid-session did not stop either side from reading — including answers already revealed before the
    block. Fixed in `impact/lib/duo.php`: new `duo_blocked()`/`duo_release_if_blocked()` (self-heals an
    `invited`/`in_progress` session to `canceled`, same pattern as `duo_release_if_no_pending_invite`),
    called from `duo_state`/`duo_answer`/`duo_skip`; `duo_question_for` now hides partner content whenever
    blocked, even for a rank revealed earlier. Also tightened the `in_progress`-only guard that promotes a
    session to `completed` (was `status !== 'completed'`, which could have re-promoted an explicitly
    canceled session too). New `tests/impact/duo.php` case (53→58 checks): block mid-session auto-cancels,
    already-revealed rank becomes unreadable for both sides, further answer/skip refused (400).
  - Full suite after both passes: `run.sh` 151+34+58+54+36 checks, 0 failed. Note: `tests/impact/
    ourimpact.php`'s own check count has been observed as both 53 and 54 across different runs of this
    suite with zero change to that test file (confirmed via `git diff` showing no diff across the runs
    where it varied) — likely a `check()` call guarded by an `if`/`foreach` or a timing-sensitive window,
    but the exact cause has not been investigated. Treat the count as 53 or 54, not a fixed number, until
    someone finds the conditional check *(unverified cause)*; `migration.sh` 91+11+3+14, 0 failed; full
    repo PHP lint: 0 error.

## 2026-12-11 — Impact 2.2.0 increment 5a (notification core) + self-review, moved from HANDOFF.md « Done » to keep it under ~80 lines

- **2026-12-11 — Impact 2.2.0 increment 5a (notification core), committed `c3036f9`, pushed.** New
  `impact/lib/notify.php` (unconditional `require` in `api.php`, before `duo.php`): `NOTIFY_EVENTS`
  registry of the spec's 24 event names (ar/fr/en templates, rendered fresh at read time — never stored
  pre-translated); `notify()` (dedup via `UNIQUE(uid, dedupe_key)` + `INSERT OR IGNORE`; skips a muted kind;
  skips when an `$actorUid` is given and the two are mutually blocked, in either direction — a blocked
  person never notifies or is notified by the other); `notify_route()` → `notify_list` (paginated, rendered,
  unread count), `notify_mark_read` (one id or `all`), `notify_prefs` (GET/POST quiet hours + per-kind mute
  list). `ref` never carries private content (a message/memory/story text), only ids and an already-visible
  name. New `migrate_v12` (`notifications`, `notify_mute`, `notify_prefs`) — DB **v12**. Real triggers wired
  in `duo.php`/`ourimpact.php` for **14 of the 24 events**: duo `invitation_received/accepted/declined/
  revoked`, `session_started` (both sides), `session_canceled`, `session_completed` (both sides, on the
  existing `in_progress`-only promotion guard); Our Impact `space_proposed/accepted/declined/closed`,
  `memory_proposed`, `goal_updated`, `message_received`. **Explicitly deferred, documented, not faked** (10):
  duo `invitation_expiring/expired`, `session_reminder`, `resume_available` (need a cron scan, none exists
  yet); `partner_answered`, `reveal_ready`, `next_question` (would spam one notification per answer — needs
  an anti-spam/coalescing design, not done); `session_ready` (merged into `session_started`, not separately
  distinguishable at the current state-machine granularity — not counted among the 14 wired); Our Impact
  `daily_question`/`weekly_challenge` (today created lazily on GET, not a push-style trigger — needs a daily
  cron tick). Quiet hours are stored (`notify_prefs`) but **not yet enforced** — `notify()` does not check
  them.
  - Tested: `tests/impact/notify.php` (44 checks at commit time): 401 without login, unknown action 404,
    prefs defaults, list/mark_read (single + `all`, idempotent re-mark), every wired duo/Our Impact trigger
    produces the right event for the right recipient(s) with the actor's name rendered in the text, `ref`
    never contains the memory/message text, dedup (`session_completed` fires exactly once per participant
    even after a second `duo_state` once already `completed`), block suppression (a blocked actor's action
    still succeeds but produces no notification to the blocked party), mute suppression (comparing a
    before/after count, since the muted account had already received the same kind once, unmuted, earlier
    in the test), quiet-hour range validation (400 outside 0-1439). `run.sh` 151+34+58+54+44+36, 0 failed;
    `migration.sh` 91+11+3+14, 0 failed; full repo PHP lint: 0 error.
  - A real bug was found and fixed **in the test itself, not the app**: `ourimpact_propose` deterministically
    failed with an uncaught `PDOException` ("database is locked") at the exact same point on every run, even
    with the second server's `PHP_CLI_SERVER_WORKERS` dropped to 1. Traced (server started with
    `log_errors`/`error_log` to capture the real exception, then reproduced the call in-process) to the
    test's own long-lived `$db` connection: a `PDOStatement` left assigned to a reused variable without
    `closeCursor()` kept an implicit read lock open across the many back-to-back HTTP writes that followed,
    starving the server's connection past its 5s `busy_timeout`. Fixed by calling `closeCursor()` right
    after each such direct query in `tests/impact/notify.php`. Confirmed by first reproducing reliably (3
    full reruns, same failure point each time), then confirming the fix (3 full green reruns).
  - Increment 4 (pack collectif depuis la bibliothèque, `d5f32af`/`0e3f3e7`) and increments 1-3 (library,
    duo engine + Web guest page, Our Impact) and all earlier work: `docs/handoff-archive.md`.

- **2026-12-11 — Impact 2.2.0, increment 5a self-review (advisor).** An `advisor()` review of 5a surfaced 6
  fix items, all applied in `impact/lib/duo.php`/`notify.php`/`impact/go.php` and tested:
  1. `notify_render`'s `{mode}` placeholder rendered the raw internal slug (e.g.
     `how_well_do_you_know_me`) instead of a human label. Fixed: new `DUO_MODE_LABELS` constant in
     `notify.php` (ar/fr/en, reusing `impact/go.php`'s existing mode-label map verbatim, plus a new `mixed`
     label that map was missing — added to both `go.php` and `notify.php`); `notify_render` substitutes
     `{mode}` with the label before the generic `$ref` substitution, so the raw slug never reaches the
     rendered text. `ref` itself still stores the raw slug (deep links unaffected).
  2. `duo_guest_join` (browser no-install join) never fired `invitation_accepted`/`session_started` to the
     host — increment 5a only wired `duo_accept`. Fixed: moved those two `notify()` calls from `duo_accept`
     into `duo_join_session()` (the function both `duo_accept` and `duo_guest_join` call), right after its
     `$pdo->commit()`.
  3. `duo_decline`'s `kind === 'internal'` guard wrongly skipped notifying the host when a *logged-in*
     user declined via an external invite link/token (`require_user()` always gives a real `$uid` at that
     point, so the guard was never actually protecting against an anonymous decliner). Fixed: unconditional
     notify except the theoretically-impossible self-decline (host declining their own session).
  4. `notify_route()` had no `IMPACT_BETWEEN_US_ENABLED` gate, unlike every other 2.2.0 surface
     (`duo_route`/`ourimpact_route`/`lib_route` all 404 when the flag is off) — would have gone live on
     merge before the owner approves Between Us. Fixed: `fail('disabled', 404)` at the top of
     `notify_route()`.
  5. The commit message/HANDOFF/`notify.php` header all said "15 of 24 wired" — corrected to **14** (7 duo
     + 7 Our Impact); `session_ready` was documented as merged into `session_started`, not separately
     triggered, and should not also be counted as wired. "9 deferred" corrected to **10** (24 − 14).
  6. This file said increment 5a was "not yet committed" after it had in fact already been committed
     (`c3036f9`) — corrected above.
  - Tests added to `tests/impact/notify.php` (44 → 53 checks): `notify_list` 404 when the flag is off;
    rendered text contains the mode label, never the raw `DUO_MODES` slug; a full `duo_guest_join` flow
    (external link, no prior account) producing `invitation_accepted`+`session_started` for the host and
    `session_started` for the guest account itself; a logged-in user declining an external-link invite
    (`duo_decline` by `token`, not `invite_id`) now notifies the host. `duo.php`'s own 58 checks unaffected
    (no behaviour change visible to its existing scenarios, only where the `notify()` calls live).
    `run.sh` 151+34+58+54+53+36, 0 failed (full rerun after all fixes); `migration.sh` 91+11+3+14, 0 failed;
    full repo PHP lint: 0 error.
  - **Still open, not part of this fix-up** (advisor's non-blocking notes): `tests/impact/ourimpact.php`'s
    own check count varies 53/54 between runs with no change to that test file — cause not investigated
    *(unverified)*; a prior archive sentence attributing it to "notify() wiring exercising one more branch"
    was speculative and has been corrected in `docs/handoff-archive.md`. `duo_cancel` has no status guard
    and can re-cancel an already-`completed` session (pre-existing, not introduced here) — fix is a one-line
    status check restricting it to `draft`/`invited`/`in_progress`. `notify_prefs` is still missing the
    timezone/channel/frequency fields spec §8 calls for, beyond quiet hours. Before any Web unread badge,
    check what `?action=me`'s existing `"unread":0` field already counts, to avoid two parallel unread
    counters.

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

## 2026-12-11 — Impact 2.2.0 increment 5b (library version status) + self-review, moved from HANDOFF.md « Done » to keep it under ~80 lines

- **2026-12-11 — Impact 2.2.0 increment 5b (statut de version de bibliothèque) + self-review.** New
  `migrate_v13`: `lib_versions` gains `status TEXT NOT NULL DEFAULT 'published'` (additive `ALTER TABLE`,
  existing rows backfilled by the default — matches `lib_templates`/`lib_packs`, spec § 6 "statut
  draft/published/archived"). `lib_latest_version()` (`library.php`) and the two duplicate raw queries that
  pick a template's latest version for a **new** session/prompt (`duo.php`, `ourimpact.php`, kept
  duplicated for the usual file-isolation rule) filter `status = 'published'`. A session/prompt that
  already froze a `version_id` keeps reading it unfiltered by status (historical versions stay readable,
  spec § 6 "versions et snapshots immuables en session").
  - An `advisor()` review of the first pass found 4 real gaps, all fixed and tested:
    1. A published template whose only version gets archived could still be picked (ourimpact's two
       picker queries, `lib_templates`/`lib_template`, a pack item) and insert `version_id = 0` or leak
       an empty-text item. Fixed with `AND EXISTS (SELECT 1 FROM lib_versions v WHERE v.template_id =
       ... AND v.status = 'published')` everywhere a template is selected for new content, plus a
       defense-in-depth `fail('not_found', 404)` at each remaining call site (`ourimpact_pick_template`,
       `lib_templates`/`lib_template` queries, `lib_pack`'s per-item check, `group_pack_questions` in
       `play.php`) instead of silently serving broken content.
    2. `tests/impact/notify.php` ran its second server at `PHP_CLI_SERVER_WORKERS=1` with a comment
       claiming that "fixed" the earlier "database is locked" bug — contradicting the actual diagnosis
       (an un-closed `PDOStatement` cursor in the test itself; `WORKERS=1` changed nothing when tried).
       Reverted to `WORKERS=2` (matching every other test file) and rewrote the comment to name the real
       cause.
    3. The migration test only asserted `user_version = 13`, not the column itself. Added to
       `tests/impact/migration/upgrade.php`: `PRAGMA table_info(lib_versions)` contains `status`, and no
       row has a status other than `published` right after migration (proves the backfill).
    4. `duo_cancel` had no status guard (pre-existing) and could re-cancel an already-`completed` session,
       sending a false "session annulée" notification and blocking a later `ourimpact_propose`. Restricted
       to `draft`/`invited`/`in_progress`.
  - Tested: `tests/impact/library.php` (34 → 41): draft v3 never served, survives `mod_lib_reimport`
    unpublished; a template with zero published versions is absent from the list and 404s by id.
    `tests/impact/duo.php` (58 → 61): archiving an already-served question's version changes nothing for
    that session; `template_ids` pointing at a version-less template 404s cleanly, never 500s.
    `tests/impact/ourimpact.php` (+2): the picker's own `EXISTS` filter directly verified against such a
    template. `tests/impact/notify.php` (+2): canceling an already-completed session is refused (400), zero
    false notification. `run.sh` 151+41+61+56+55+36, 0 failed (×2 reruns); `migration.sh` 91/93+11+3+14
    (v13), 0 failed; full repo PHP lint: 0 error. Committed `ce5b6e7` (feature) + `4129375` (self-review),
    both pushed.

- **2026-12-11 — `docs/impact-2.2.0-api.md` (server API reference for the Android/Web clients).** Documents
  all 45 server actions (14 `duo_*`, 22 `ourimpact_*`, 3 `notify_*`, 5 `lib_*`/`mod_lib_*`,
  `play_draft_from_pack`): method, auth, `IMPACT_BETWEEN_US_ENABLED` gating (`mod_lib_reimport` is the one
  exception, never gated), params, response keys, every `fail()` code. Self-checked against
  `grep -c "case '"` on the four route functions (12+22+3+4, plus the 4 actions handled outside their
  `switch` = 45) — written per `advisor()`'s sequencing note, because 5 server increments had zero
  Android/Web client consuming them. Lists `DUO_MODES` (6, incl. `mixed`) and the 14 events actually
  emitted today vs. the 10 still deferred; flags that `notify_list.text` embeds a user-chosen name and must
  be rendered as text, never HTML.

- **2026-12-11 — Impact 2.2.0 increment 5b (library version status) + self-review**, committed `ce5b6e7` +
  `4129375`, pushed. `migrate_v13`: `lib_versions.status` (additive, `published` default/backfill, spec
  § 6). New-session/prompt pickers filter `status = 'published'`; an already-pinned session/prompt keeps
  reading its version unfiltered (historical preservation). `advisor()` review found 4 gaps, all fixed:
  zero-published-versions blast radius (EXISTS filters + defense-in-depth 404s), a misleading test comment,
  a migration test that didn't check the column, and a pre-existing `duo_cancel` missing-status-guard bug.
  Full detail (incl. test-count deltas): `docs/handoff-archive.md`.

- **2026-12-11 — duo join/cancel and `notify_prefs` fixes (from `advisor()` review of the API doc).**
  `duo_join_session` now requires status `invited` and no block between host and invitee (`blocked`/403);
  `duo_cancel` revokes pending invites (a canceled session could be revived by a still-valid external link,
  with false `session_started` notifications); `duo_guest_join` checks the session before creating the guest
  account (no orphan accounts); a `notify_prefs` POST only changes the fields it sends (sending `mute` alone
  used to reset quiet hours). Tests: `duo.php` 61 → 68, `notify.php` 55 → 60. Test harness: an un-closed
  cursor in `duo.php` (`$origText`) caused « database is locked », and a crashed test left its `php -S` on
  port 8096, which broke the next run (the « stuck » run). All five second-server tests now kill their
  server on shutdown. `run.sh` 151+41+68+56+60+36, 0 failed. API doc updated (CSRF, per-IP `rate()`,
  new error codes, client feature detection).

## HANDOFF snapshot before the 2.2.0 release pass (2026-12-11, Claude)

## Current state — 2026-12-11

- **`main` = production** (cron every 5 min, migrations included): `78a3ff7` (PR #102, agent tools). Studioma
  DB v18, Impact DB **v8 in production**; this branch (not merged) is at Impact DB **v13** (5a: `notifications`/
  `notify_mute`/`notify_prefs`; 5b: `lib_versions.status`; increment 4 added no schema).
- Last agent: Claude Code (cloud session). Working on `claude/compassionate-goldberg-186fhn` (from `main`
  `78a3ff7`), implementing Impact Challenge 2.2.0. Increments 1-4 pushed (`0e3f3e7`); 5a + its self-review
  pushed (`537d8b7`, `ce5b6e7`); 5b (`4129375`); API doc (`b615362`); fixes (`051f9d5`); test lifecycle
  (`bb53a64`); Web Between Us (`72fccbb`, `08ce23f`). All pushed, not merged.
- Agent tools ready (see `docs/handoff-archive.md`): query the code graph before reading files (`AGENTS.md` § 5).
- Impact Challenge Android app has its own GitHub repository, `dehini31/impact-challenge-android`; its own
  `HANDOFF.md`/`docs/HANDOFF.md`. 2.2.0 cahier des charges is in that repo at `docs/IMPACT_2_2_0_SPEC.md`,
  `docs/IMPACT_2_2_0_QUESTIONS.md`, `docs/impact-2.2.0-questions.json` (branch `docs/impact-2.2.0-spec`,
  commit `66722e3`; copy of GitHub issue #2 and its three editorial comments).

### Done (latest first)

- **2026-12-11 — Android client « Between Us »** in `dehini31/impact-challenge-android`, branch
  `claude/impact-2-2-0-between-us` (`c7441b2`, pushed, not merged): entry in « Jouer » (hidden unless `lib_packs`
  answers), hub, session, invitation screens, `go.php?duo=` App Link path. 77 Android tests 0 failed (incl.
  `DuoE2ETest` 2/2 against this branch's server with the flag on), lint clean. Its own `HANDOFF.md` has detail.
- **2026-12-11 — Impact Web client « Between Us » (`impact/go.php`)**: hub for a signed-in account (new game
  from a library pack → external link with copy/WhatsApp/share; received invitations accept/decline; my games;
  notifications with mark-read), invite page (`?duo=`: guest join with pseudonym/birth date/terms, or accept
  when signed in), session page (`?s=`: waiting room with polling, single_choice/impact/open questions, keep
  private, skip, reveals, cancel, end + `ourimpact_propose`). fr/ar/en, RTL, user text via `textContent` only.
  `index.html`: « Between Us » nav link (header + footer), shown only if `lib_packs` answers (hidden on prod /
  flag off). New browser suite `tests/impact/web.{php,js}` (Playwright, own server on `$PORT+15`): host + guest
  play a full game, reveal, private answer hidden, Our Impact proposal, RTL, link hidden when flag off — 19 ok.
  `run.sh`: 151+41+68+56+60+36 + web 19, 0 failed.
- **2026-12-11 — Impact test-server lifecycle, fixed for good.** Each Between Us suite gets its own
  second server (`tests/impact/server2.php`: own port `$PORT+10..+14`, own folder and log, `setsid` process
  group killed by a shutdown function, which also runs on fatal errors and on SIGTERM/SIGINT via pcntl).
  `run.sh`/`migration.sh`: servers in their own process group, `trap` kills the group on any exit, port sweep
  as fallback, `timeout 120` per suite/step. The one PDO cursor leak was `$origText` (fixed). Checked: a
  suite killed by timeout or by a fatal error leaves no server. `run.sh` 17 s, 0 failed; `migration.sh` 0 failed.
- **2026-12-11 — `docs/impact-2.2.0-api.md`** (45 actions, contract for the clients), duo join/cancel and
  `notify_prefs` fixes, increment 5b (library version status): detail in `docs/handoff-archive.md`.
- Increments 1-4, 5a (notification core) and its self-review: `docs/handoff-archive.md`.

### In progress / waiting on the owner

- **Impact Challenge 2.2.0 implementation in progress** (owner's cahier des charges, `claude/
  compassionate-goldberg-186fhn`, not merged): increments 1-4, 5a, 5b done and tested, see Done/archive.
  Owner has authorized full implementation but said explicitly: no server merge into `main` and no Google
  Play publication without separate explicit approval (spec § 0/§ 11) — this branch stays unmerged until asked.
- Impact: provisional game rules (I5), Google Play data-safety form (date of birth), voice service (I3),
  group-challenge Web pack picker, quiet-hours enforcement, the 10 deferred notification events,
  `notify_prefs` timezone/channel/frequency fields, no library-editing admin UI yet (5b only laid the
  schema/filter groundwork for it), 5c; Web + Android: Our Impact space pages and library browsing not built.
- Studioma: next module prompt (recommended M7 Reports); open questions Q1, Q2, Q3, Q5, Q6 (evolution doc § 11).
- PayPal: can an Algerian business account receive subscriptions; delete sandbox app « Studioma US test »;
  trial members do not see their PayPal subscription until the trial ends (fix offered, not done).

### Next step

1. Continue on `claude/compassionate-goldberg-186fhn` (do not restart from `main`); Android on
   `claude/impact-2-2-0-between-us`. Between Us is usable on Web and Android. Next visible features: **Our
   Impact spaces** (`ourimpact_*`: accept proposal, space page) on Web (`go.php`) then Android; library browsing;
   Android system notifications. Contract `docs/impact-2.2.0-api.md`; tests against local fake servers only.
2. Then **5c** (admin/moderation pages reusing `REPORT_KINDS`/`social_reports`; document the
   single-password admin's inability to support the spec's admin/moderator/editor/analyst role split as a
   limitation, don't invent a role system for it), remaining notification work (quiet-hours enforcement,
   the 10 deferred events once their cron/anti-spam designs exist, `notify_prefs` timezone/channel/
   frequency fields), increment 6 (integration/accessibility/perf/builds).
3. Each increment: additive migration (if any), own `lib/*.php` + routing prefix, tests (`tests/impact/
   run.sh`, `tests/impact/migration.sh` for schema changes), commit, push, update this registry — no stubs
   presented as features (spec § 11). Commit/push/test and continue without pausing for interim validation
   (owner's explicit instruction); never merge into `main`, never publish without separate authorization.
4. For Android 2.2.0 work itself, see `dehini31/impact-challenge-android`'s own `HANDOFF.md`.

## 2026-12-12 — HANDOFF.md as it stood before the Impact 2.3.0 checkpoint (moved to keep it short)

### Current state — 2026-12-12

- **In progress: Impact 2.3.0** on `claude/impact-2-3-0` (from `main` `c17aa1f`; pushed; not merged, nothing deployed).
  Android counterpart: `dehini31/impact-challenge-android` branch `claude/impact-2-3-0` (from `e88d6d0`), 2.3.0/8.
  Done: M2 question groups (`impact/lib/data/question-groups.json`, metadata only); M3 simplified Do You Know Me
  (Quick/Live, circle themes, no repeats, `defi.php` Quick); M4 Between Us (random pack, no replay per pair, clear
  invitation errors); migration **v15** additive (`circles.themes`, `games.kind`, `duo_sessions.no_repeat`,
  tables `dykm_used`, `quick_results`). Tests: `run.sh` all suites 0 failed, `migration.sh` OK. Next: M5 intro
  video (admin + Android), M6 builds, `docs/impact-2.3.0-deploiement.md`. **Deploy the server before shipping the
  app**: the 2.2.x app shows generic errors for Quick links and the new duo codes, and « Annulé » for Quick games.

- **`main` = production**: `cf22342` (PR #104, merged by the owner 2026-12-12 00:22 UTC: Our Impact behind its own
  switch, hidden on Web, activation doc). Production checked read-only at 00:25 UTC: `me` ok; `lib_packs`, `duo_my`,
  `ourimpact_my`, `notify_list` → `disabled` (flag off). Deploy of `go.php` **not confirmed from here**: the host's
  « One moment, please... » anti-bot page answers automated clients (curl and headless Chromium) on `go.php` and,
  intermittently, on `api.php`. Production DB v13 + library: *inferred, not verified*.
- Owner authorized (2026-12-12): merges, production activation, signed AAB and closed-test upload. Done by Claude:
  Android merge. Owner-only (no server, key or Play Console access here, `AGENTS.md` § 3): activation,
  versionCode check, signed AAB, upload.
- Android: `dehini31/impact-challenge-android` PR #3 merged by Claude with that authorization (`2b578ff`),
  2.2.0 / versionCode 5; release doc `docs/RELEASE_2.2.0.md` there.
- **In progress, not merged**: `claude/impact-google-native` (from `main` `cf22342`): server side of the Android
  app's native Google sign-in (Android branch `claude/google-sign-in`, `d290687`). Owner reviews and merges.
- Between Us art redesign: **dropped by the owner** (2026-12-12); current design kept, nothing merged.

### Done (latest first)

- **2026-12-12 — Google sign-in, server side** (`1eb3703`): `google` action unchanged for callers; each ID token
  accepted once (`google_once`, table `google_seen`, migration **v14**, additive); no relinking of an address to
  another Google `sub` (`google_link` 409); a never-verified account is linked only if Google is authoritative
  (Gmail / Workspace `hd`), its password and sessions removed. Web `err.google_link`; privacy policy fr/ar/en;
  README Impact § 6; DECISIONS I11. Tests: new `tests/impact/google.php` 31/31; `run.sh` all suites 0 failed;
  `migration.sh` OK (v14). Android E2E against this branch: 3/3; Android 89 tests 0 failed.
- **2026-12-11 — 2.2.0 release pass** (`1543b72` + this checkpoint): `IMPACT_OUR_IMPACT_ENABLED` (default false;
  `ourimpact_*` need both switches → 404 `disabled` while Between Us works); Web end-of-game Our Impact proposal
  hidden (`OUR_IMPACT = false` in `impact/go.php`); tests: Our Impact and notification suites run with the switch on,
  duo suite checks it off, `web.js` checks no proposal. Docs: `docs/impact-2.2.0-activation.md` (backup,
  `config.php` flag, read-only checks, immediate rollback), API doc, README Impact § 15, DECISIONS I10, ROADMAP.
  Tests: `tests/impact/run.sh` 151+41+71+55/56+60+36 + web 19, 0 failed; `migration.sh` OK. Core suite (DYKM,
  circles, profiles) also run with the flag on: 151/151. Fixed `tests/impact/play.php`: it computed « today » in UTC
  while the server uses Africa/Algiers, so between 23:00 and 00:00 UTC 8 age checks failed (test bug, not app).
- **Android 2.2.0**: Our Impact hidden, flag-aware Between Us tests, version 2.2.0/5. Against a local copy of this
  branch's server: flag off 78 tests 0 failed (5 skipped: 4 need the flag, 1 production-live); flag on 78 tests 0
  failed (2 skipped); `lintRelease` 0 warnings; debug APK and **unsigned** release AAB built (no key here).
  Compatibility My Impact / circles / Do You Know Me: covered by both runs (`LiveGameE2ETest`, social screenshots).
- Earlier 2.2.0 work (increments 1-5b, Web and Android Between Us, test-server lifecycle): `docs/handoff-archive.md`.

### Waiting on the owner (authorized 2026-12-12; only the owner can do these)

1. Play Console: confirm **versionCode 5 is unused** (App bundle explorer); else bump to 6 on a new branch.
2. **Activate Between Us** per `docs/impact-2.2.0-activation.md` § 2 (backup, one `config.php` line, `php -l`), at
   least 10 min after the merge, `~/deploy-dehini.log` empty, `go.php` source showing `var OUR_IMPACT = false`.
3. Tell Claude: run § 3 checks (`lib_packs` non-empty `items`; `ourimpact_my` → `disabled`, which also proves PR
   #104 is live; anything else → remove the flag at once).
4. Build the signed AAB with the current upload key (`docs/RELEASE_2.2.0.md` § 4, SHA-1 `AA:8E:41:…:D8:1B`), upload
   to the existing closed test (§ 5–6).
- Still open from before: provisional game rules (I5), voice service (I3), Studioma next module (M7), PayPal
  questions — see `docs/handoff-archive.md`.

### Next step

Owner: review/merge `claude/impact-google-native` (v14 runs on the next request; old code ignores the new table),
then Android `claude/google-sign-in`; create the Android OAuth clients in Google Cloud and test on a real phone
(Android repo `docs/GOOGLE_SIGN_IN.md`). The 2.2.0 steps above stay as they were.

## 2026-12-12 — Impact 2.3.0 sections, moved from HANDOFF.md when 2.4.0 replaced them (2.3.0 merged: PR #108)

### Current state — 2026-12-12 (Claude)

- **`main` = production**: `c17aa1f` (PR #106, Google sign-in server side, merged by the owner; schema v14).
- **Impact Challenge 2.3.0 — code complete, waiting for the owner**: branch `claude/impact-2-3-0` (from `c17aa1f`),
  committed and pushed, **not merged, nothing deployed, nothing published**. Android counterpart:
  `dehini31/impact-challenge-android` branch `claude/impact-2-3-0` (from `e88d6d0`), 2.3.0 / versionCode 8 (subject
  to Play availability); its `docs/RELEASE_2.3.0.md` has the release notes (fr/ar/en) and the test report.
- Deployment: `docs/impact-2.3.0-deploiement.md` (exact server changes, v15, PHP upload limits, checks, rollback).
  **Server before app**: 2.2.x apps show generic errors for Quick links and the new Between Us codes, « Annulé » for
  Quick games; the Web page `/impact/defi.php` plays Quick for everyone.
- Between Us / Our Impact switches unchanged (Our Impact stays off). Between Us art redesign dropped by the owner.

### Done — 2.3.0 (latest first)

- **M6 tests and builds**: `tests/impact/run.sh` all suites 0 failed (play 151, library 41, duo 88, ourimpact 55,
  notify 60, group_pack 36, web.js 19, google 31, v230 68); `migration.sh` OK (v7 to current schema 101/0, old code 11/0,
  restore 3/0); production code `c17aa1f` on a v15 database: `migration.sh <dir> c17aa1f` step 4 11/0 (its other
  steps assume a v7 start and do not apply). Android: 101 unit tests 0 failed against a local server with Between Us
  on (2 skipped by design), E2E with it off 15 tests 0 failed (4 flag-on cases skipped); `lintRelease` 0 errors
  0 warnings; debug APK and **unsigned** release AAB 2.3.0/8 built (bundletool: `com.dehini.defiimpact`, fr/ar/en).
  Found and fixed in M6: a startup race in the app's `QuestionRepository` (M2 code; possible crash at launch).
- **M5 intro video** (`97cb595` server; Android `204555e`, `325057a`): admin tab, storage outside `public_html` by SHA-256,
  `ftyp` + finfo check, size limit, `config.intro` only when active; app downloads in the background, verifies size
  and hash before replacing its cache, plays once per version (VideoView, « Passer » at once). Admin tab checked in
  Chromium with a real MP4.
- **M4 Between Us** (`ce2f039`): random compatible pack, no question replayed by the same pair, precise invitation
  errors (Web + app).
- **M3 Do You Know Me? simplified** (`f780b16`, `cd6e11b`): Quick / Live, circle themes, no repeats, Web Quick.
- **M2 question groups** (`85d9dc7`): `impact/lib/data/question-groups.json`, served by `questions`.
- Migration **v15** (additive): `circles.themes`, `games.kind`, `duo_sessions.no_repeat`, `dykm_used`,
  `quick_results`. DECISIONS I12, README Impact § 16, ROADMAP.

### Not verified

- **No real device or emulator here**: language / RTL switching, native Google sign-in, intro video playback and
  « Passer » on a phone, Quick / Live and Between Us flows on Android are covered only by JVM (Robolectric) tests
  against a local server and by screenshots. Production state after deploy: not checked (nothing deployed).
- Intro video download from dehini.com: the host's anti-bot page could answer instead of the file (the app rejects it
  by size + SHA-256; the video then simply does not appear). The app uses its API client (same User-Agent, cookies).

### Waiting on the owner (only the owner can do these)

1. Review and merge the server PR (when asked, Claude opens it) after a backup
   (`php ~/dehini-com/tools/impact/sauvegarde.php`); check the PHP upload limit shown in the admin tab.
2. Read-only checks of `docs/impact-2.3.0-deploiement.md` § 4 (`config` has `"intro":null`, `play_themes` ok).
3. Then Android: merge `claude/impact-2-3-0`, check versionCode 8 is free, build the signed AAB with the upload
   key (never in the repo), closed test. Test on a real phone (Arabic, Google sign-in, intro video).
- Still open from before: Between Us activation (2.2.0 doc), provisional game rules (I5), voice service (I3),
  Studioma next module (M7), PayPal questions — see `docs/handoff-archive.md`.
