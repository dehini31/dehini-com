# HANDOFF — read first, update last

Shared memory between **Claude Code** and **OpenAI Codex** (protocol: `AGENTS.md` § 6). Keep the « Current
state » block short and true; add a log entry at the top of « Log » after every meaningful task. Never write
secrets here. Mark anything you could not verify as *(unverified)*.

## Current state — 2026-12-01

| | |
|---|---|
| Last agent | Claude Code (cloud session) |
| Branch | **`claude/trusting-keller-rynk1j`** (tracks `origin/claude/trusting-keller-rynk1j`); application code identical to `origin/main` `ed3341d` (the owner merged `main` back into the branch with PR #87). No open pull request |
| Base code | `main` @ `ed3341d` = Merge PR #86 (PayPal; DB **v14**). **`main` = production**, copied by hand by the owner. PR #86 **verified live** 2026-11-23 (`paypal-webhook.php` 405, `paddle-webhook.php` 404) |
| Checkpoint | the commit that last changed this file: `git log -1 --format='%H %s' -- HANDOFF.md` |
| Uncommitted work at checkpoint | none |
| In progress | **Studioma evolution program** (owner's master instructions 2026-12-01): **audit done, documentation only**; waiting for the owner's answers (Q1–Q6) and the first module prompt |
| Last task changed application code? | **no** — documentation only |
| Codex access | **not verified** — Codex has not been run on this repository from this session |

**Start here (Codex or Claude)**

1. `git fetch origin`, then `git switch claude/trusting-keller-rynk1j` (or `git switch -c codex/<topic> origin/claude/trusting-keller-rynk1j`).
2. Read **`docs/studioma-evolution.md`** (vision, approved modules M1–M8, audit A–J, sequence, acceptance criteria,
   progress table, open questions), then `docs/studioma-security.md` and `docs/studioma-mcp-tools.md`; decisions S42
   (program), S41 (PayPal), S36–S40.
3. Program protocol (one module per prompt, audit → plan → implement → tests → docs → **stop**): § 14 of
   `docs/studioma-evolution.md` and `CLAUDE.md` « Studioma evolution program ».
4. Checks: `AGENTS.md` § 5 (lint, then `tests/studioma/run.sh`, ~25 min, 16 suites + `billing-config.php`).

**Done this session (documentation only, committed and pushed)**
- `docs/studioma-evolution.md` (new): audit A–J, module mapping, debt/risks, DB/API impact, MCP gaps, sequence
  (M1 → M2 → M6 → M8 → M7 → M4 → M3 → M5), acceptance criteria, owner questions Q1–Q6, progress table, baseline.
- `docs/studioma-mcp-tools.md` (new, generated from `mcp_tools()`: 44 tools, reuse of `api_*`, gaps G1–G12).
- `docs/studioma-security.md` (new: roles/capabilities, isolation, guests, files, MCP, entry points, checklist).
- DECISIONS S42, ROADMAP (program + current statuses), PROJECT_CONTEXT pointers (schema v14 in `main`),
  `CLAUDE.md` short program section, `AGENTS.md` § 7 pointers.

**Owner decisions needed before modules** (details § 11 of the evolution doc): Q1 AI via MCP only or also a built-in
LLM; Q2 Arabic RTL-safe only or full translation; Q3 one opportunity system (`pubs`) with migration of v1 `opps`;
Q4 Simple mode default / scope; Q5 client report sharing and branding; Q6 plan gating of new features.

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
- Incidents 2026-11-23 (`config.php` without `<?php` leaked the sandbox secret; then a syntax error): fixed and
  verified; lesson in `docs/studioma-security.md` § 1.

**Défi Impact mobile app (separate branch, 2026-12-01)** — branch `claude/funny-fermi-v7vhfr` (from `main` @
`86930d5`, **not merged**): push notifications (server DB v8 + app), Arabic RTL fixes, Node ≥ 22.13 docs. The
owner now runs the app with Expo Go on Windows (after cloning; `--tunnel` needs `npx expo login`). Next: owner
merges, sets up Firebase (Android) / Apple key (iOS) for push, builds the APK and tests on a phone; then store
listing (privacy-policy page still missing on the site). Details: Log entries of 2026-12-01 (Impact).

**Next recommended action**

1. **Owner**: answer Q1–Q6 (or accept the recommendations), then send the **M1 Simple/Advanced Mode** prompt.
2. **Agent**: implement only that module following § 14 of `docs/studioma-evolution.md`, then stop.

**Blockers**: none for the program. Live payments: PayPal country question (owner).

**Validation at this checkpoint** (2026-12-01, unmodified code = `main` @ `ed3341d`, each suite on a fresh fake
hosting): **all 16 Studioma suites pass, 0 failures** — api 239, share 144, meta 73, mcp 155, admin 116, billing 141,
promo 76, promo-e2e 44, journey 135, journey-e2e 57, publish 130, publish-e2e 37, quality 53, quality-e2e 36, legal 77,
e2e 202 (1,715 checks) + billing-config 13. `php -l` 121 PHP files, `node --check` 36 JS files: 0 errors.

## Log (newest first)

### 2026-12-01 — Claude Code — Défi Impact: push notifications, emails check, Arabic RTL (`claude/funny-fermi-v7vhfr`)
- Owner asked to confirm notifications, emails and Arabic direction before publishing.
- **Notifications** (decision I3): `impact/lib/push.php` (Expo push API, texts fr/ar/en, throttles, invalid tokens
  deleted), DB v8 (`push_tokens`, `push_seen`, `threads.*_pushed`, `stories.pushed`), API `push_register` /
  `push_unregister`, pushes on new message and like (after the response), cron section 6 (daily question, new
  positive story on a « negative » answer), `cron.php --push=<token>` test, admin count (Emails tab), account
  deletion removes tokens. App: `expo-notifications` (+ `expo-device`, `expo-system-ui`), `src/lib/push.ts`,
  « Notifications » card in Compte, one-time prompt on Home, tap opens the target screen, `app.config.js` adds
  `google-services.json` when present, notification icon.
- **Emails from the app** (signup welcome in the app language, verify link, resend, forgot → site reset link in the
  right language, prefs) verified with a local SMTP sink.
- **Arabic**: all 14 screens captured and audited (no left-aligned Arabic text); fixed switches overflowing in RTL,
  inputs now align by their own text, directional icons flip automatically, percent labels, and the phone's own RTL
  setting is ignored (Expo Go on an Arabic phone).
- Tests (local fake hosting, not in the repo): push + emails 28/28, app token API 17/17, website sessions 9/9, browser
  e2e 20/20 (French) + Arabic sweep 14 screens; `tsc`, `eslint`, `expo-doctor` 20/20, `expo export` android + ios,
  `expo prebuild` (notification icon in the manifest, iOS `aps-environment`). **Not tested on a real phone; push not
  sent through real Expo/Firebase.**
- **Next step**: owner merges; Firebase project + `google-services.json` + FCM V1 key on expo.dev; APK `preview`;
  `cron.php --push=…` test; then store listing (privacy-policy page needed).

### 2026-12-01 — Claude Code — Défi Impact: native mobile app (`impact-app/`)
- Owner asked for « une application avec code source » and chose **Expo / React Native** (decision I1). New project
  `impact-app/`: 5 tabs (Accueil, Défi with swipe card, Résultat, Le mur, Compte) + Question, Récit, Impact mondial
  screens; fr/ar/en with RTL; offline answers synced to `api.php`; secure token sessions (decision I2); icons,
  splash, `eas.json` (APK `preview`, stores `production`); `npm run sync` copies the site texts and questions.
- Server: `impact/api.php` (`X-Impact-App` / `X-Impact-Token`, bot filter bypass for the app, page view `app`),
  `impact/lib/views.php`, `impact/admin.html` (« Application mobile »). Merged by the owner in PR #89.
- Tests (local fake hosting, not in the repo): app token API 17/17, website cookie sessions 9/9, browser e2e of
  the web build 20/20 (answers, likes, signup with device merge, story publish, Arabic RTL, world, logout/login);
  `tsc`, `expo lint`, `expo-doctor` 20/20, `expo export` android + ios OK. **Not tested on a real phone.**
- After merge the owner said « is not working » (no details). Checked: production `api.php` has the app code
  (track with `okhttp` UA → `generic` 400 = new code); Expo Go supports SDK 58 (Android 58.0.6, iOS 58.0.7).
  Found a documentation bug: README said Node 20, Expo SDK 58 needs **Node ≥ 22.13** — fixed (README +
  `package.json` `engines`), with a troubleshooting table. **Next step**: get the exact error / screenshot from the
  owner; offer to build the APK in Expo's cloud if the owner provides an Expo access token (secure form, never chat).

### 2026-12-01 — Claude Code — Studioma evolution program: audit (documentation only)
- Owner's master instructions: evolve Studioma (future brand OManagers, not applied) through eight approved modules
  (Modes, Smart Card, Network, Reputation, AI & Automation via MCP, Templates, Reports, Onboarding); first task =
  audit only, documentation-only changes, then stop.
- Inspected routes (180 actions), schema (69 tables, v14), 21 lib files, 19 UI scripts, MCP (44 tools, generated
  inventory), permissions, guests, files, jobs, i18n (none, no RTL), tests. Found duplicated domains (two opportunity
  systems; three achievement-like concepts), no server-side confirmation for sensitive MCP actions, single MCP scope.
- Baseline run on unmodified code: 16 suites green (see Validation). Wrote the three new docs and updated the shared
  docs. No application code, schema or data changed.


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
