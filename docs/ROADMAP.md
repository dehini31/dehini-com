# Roadmap

Status verified on **2026-11-20** from the code, `README.md`, Git history, GitHub (no open pull request) and
read-only checks of the live site. *(unverified)* marks what could not be checked. Update this file when a
status changes; keep the history of finished items short.

## Done (in `main`, therefore deployed by the cron)

- **Personal site**: data-driven page, `/admin` back-office (texts, images, PDFs, links), SEO (robots, sitemap),
  « Projets » showcase of the platforms with live preview (PR #69, 2026-11-20).
- **ELBAHI FERTI**: static showcase page fr/ar (superseded by the multi-page site below once merged and uploaded).
- **Défi Impact**: 1000 questions (editable), accounts + Google, stories with likes and private conversations,
  moderation, support payments page, reminder emails (Brevo key editable in admin, 2026-11-07).
- **Stats Meta KPIs**: site, accounts, Chrome extension 2.1.0 (KPI colours, Excel export, « Que faire ? »).
- **SWANBIDA**: catalogue, cash-on-delivery orders, admin, stock, delivery, statistics, Meta Pixel + CAPI, SEO;
  e2e tests.
- **Marketing Dashboard**: manual tracking, automatic daily/weekly/monthly reports, Meta permissions, verified
  webhooks, token health checks, tooling for the migration to the new Meta app (2026-11-15).
- **Maillage**: landing, map of points of sale, brands and catalogue, availability, orders/reservations, company
  space, analytics, in-browser photo search, automatic Algeria database import (2026-11-14); e2e tests.
- **Studioma** (live checks on 2026-11-20): accounts (email + Google), workspace (projects, Studios, levels,
  columns, cards, handoffs, calendar, My work, insights), invitations and roles, network (profiles, feed,
  portfolio, recommendations), companies, opportunities, talent directory, messages; MCP server with 44 tools
  (PR #68); **guest sharing without account** and **secure https share links** (PR #71); **Meta Pixel +
  Conversions API** (PR #72). Test suites: API, sharing, Meta, MCP/OAuth, browser e2e.

## In progress

- **Studioma evolution program** (2026-12-01, decision S42): audit done (`docs/studioma-evolution.md`, documentation
  only). **M1 Simple Mode / Advanced Mode done and merged in `main`** (PR #90, `69e2f4b`, 2026-12-02, DB v15,
  decision S43); **live** since 2026-12-02 (server DB v15, `simple.js` served). **M2 Smart Card done and merged in
  `main`** (PR #93, `907f91b`, DB v16, decision S44; deployed by the cron, live state *(unverified)*). **M6 Templates
  (owner's « Module 03 ») done and merged** (PR #95, `4aba1c1`, DB v17, decision S45; live state *(unverified)*). **M8
  Onboarding (owner's « Module 04 ») done and merged in `main`** (PR #96, `774ac1a`, 2026-12-02, DB v18, decision
  S46; live); next module prompt on the owner's request (recommended order: M7 Reports). Q4 answered by the M1
  prompt; Q1–Q3, Q5, Q6 still open. Progress table: § 12 of that document.
- **Studioma PayPal billing**: in `main` since PR #86 (`ed3341d`) and **live** (verified 2026-11-23); payment open in
  **sandbox** only. A sandbox payment succeeded with a US seller and failed with the Algerian (DZ) seller — see
  « Pending — owner actions » and `HANDOFF.md`.
- Studioma Creator Journey (PR #83), quality pass (PR #84, DB v13) and legal pages (PR #85) are in `main` and were
  deployed with PR #86 (same `cp -rf studioma` copy); the root `robots.txt` copy is *(unverified)*.

- **dehini.com 2027 redesign** (2026-12-08, decisions D1–D6): server-rendered consulting site (home, approach, 4
  expertises, 4 sectors, 10 case studies, about, Insights, digital-maturity diagnostic, contact), leads / diagnostics /
  articles / settings in the admin, consent-gated GA4 / GTM / Pixel + CAPI without PII, `deploy.sh`. `tests/site/run.sh`
  green (54 unit + 96 e2e), Lighthouse 99–100 locally. **Merged (PR #98, `06668a4`) and live** since 2026-12-12 (owner
  ran `deploy.sh`). Follow-up on `claude/confident-hamilton-t99rbn`, **not merged**: admin cookie `path=/` + `Lax`, and
  stale duplicate `dehini_admin` cookies ignored then erased (cause of « Impossible de charger le contenu » in the
  owner's usual browser); 54 unit + 98 e2e. Layout redesign (D8) and discovery journey (D9) merged with PR #117 and
  live since 2026-12-18.
- **dehini.com — owner's 6-page mock (D10, 2026-12-21)**, on `claude/confident-hamilton-t99rbn`, **pushed, not
  merged**: new header, home, « Mes projets » with filters, Approche demo, Solutions, Contact, `/prochaine-etape`,
  public email contact@dehini.com; fr / en / ar; `tests/site/run.sh` green (58 unit + 122 e2e). Owner: create the
  contact@dehini.com mailbox or forwarder in cPanel and change the mailto in Admin → Contact → Liens de contact.

- **ELBAHI FERTI multi-page site** (2026-12-03, decisions E1–E6): pages, appointments by form or WhatsApp, doctors /
  clinics space, admin, blog; `tests/elbahiferti/run.sh` green. Merged into `main` (PR #97, `740cb15`, seen 2026-12-08);
  el-bahi.com upload by the owner (ZIP, README « Mettre en ligne ou mettre à jour el-bahi.com »).

- **Impact Challenge 2.2.0 « Between Us »** (2026-12-11, decision I10): server code live since PR #103 with the flag
  off (verified read-only). Release branch `claude/impact-2-2-0-release-*`: « Our Impact » postponed behind its own
  switch, hidden on Web; Android 2.2.0 (versionCode 5) on `claude/impact-2-2-0-between-us` in the app repository.
  Owner: merge, then activate per `docs/impact-2.2.0-activation.md`, then Google Play closed test.

- **Impact Challenge 2.3.0** (2026-12-12, decision I12): branch `claude/impact-2-3-0` here and in the app repository
  (2.3.0 / versionCode 8, subject to Play availability): My Impact by themes, simplified Do You Know Me? (Quick /
  Live), Between Us without repeats, admin-managed intro video. Server merged into `main` (PR #108, `10c1b1e`, seen
  in `git log` on 2026-12-12), so deployed by the cron *(live state unverified)*; app merged into its `main`
  (`998d7ff`). Play publication of versionCode 8: *(unverified)*.

- **Impact Challenge 2.4.0 « Social Experiences & Shared Journey »** (2026-12-12, decision I13): branch
  `claude/impact-2-4-0-journey` here (from `main` `1137484`) and in the app repository (2.4.0 / versionCode 9,
  subject to Play availability): Between Us synchronised station by station (presence, typing, reactions, history),
  Do You Know Me? separated from Between Us with a one-question-at-a-time flow, intro video kept in proportion.
  Tests green (see `HANDOFF.md`); not merged, not deployed, nothing signed or published. Owner: deploy the server
  first per `docs/impact-2.4.0-deploiement.md`, then the signed AAB.

- **Impact Challenge 2.5.1** (2026-12-13, decisions I14, I15): server branch `claude/impact-2-5-1` from `main`
  `6e33a23` (draft PR #111): soft deletion / hiding of circles, games and Between Us journeys, Between Us
  conversation separate from the reveal (schema v18), web buttons and conversation in `go.php`, tests green; not
  merged, not deployed. Android branch `claude/impact-2-5-1` from `d852ef5` (2.5.0): delete / hide menus, system-bar
  fix, conversation card, 2.5.1 / versionCode 11, debug APK built; not signed, not published. Voice: production
  media flag off (owner action). Not done: images in the conversation, native push (no provider). Handover:
  `docs/DEVELOPMENT_HANDOVER.md`.

## Pending — owner actions (outside the code)

- [ ] **Studioma billing (PayPal, replaces Paddle — decision S41, 2026-11-23)** — code on branch
  `claude/trusting-keller-rynk1j`, payments closed until set up (`docs/billing.md` § 5): confirm the live PayPal
  account can **receive** payments (Algeria: *unverified*); ~~replace the secrets pasted in a chat~~ done
  2026-11-23 (owner); ~~webhooks~~ created 2026-11-23 (sandbox `7D705505XL3910920`, live `74L10208VA199193E`, 11
  events); after merge + deploy: sandbox app Client ID / new Secret / webhook ID in `studioma/config.php`;
  « Create the PayPal plans » in admin › Billing;
  `STM_BILLING_ENABLED`; sandbox test (§ 8.1); then live (§ 8.2). Owner's choices made: no tax added, upgrade right
  away. Tax obligations as seller (e.g. EU VAT): owner, with an accountant. Paddle: nothing to do (never went live).
- [ ] **Before deploying the billing code**: choose which existing accounts get a complimentary Solo/Team plan (admin ›
  Accounts › Plan), or set `STM_PLANS_ENFORCED` false until payments open (`docs/billing.md` § 6).

- [x] **Automatic deployment** (done 2026-12-02): the README « Installation › 4 » cron runs every 5 minutes (errors
  logged to `~/deploy-dehini.log`, verified created and empty after its first run), plus a nightly SQLite backup of
  Studioma (`~/backups/`). Merges to `main` go live by themselves again.

- [ ] **Put the server clone back on `main`**: on 2026-11-20 `~/dehini-com` on the server was switched to
  `claude/trusting-keller-rynk1j` to try Codex there. Run `cd ~/dehini-com && git checkout main` and check that
  `git status --short --branch` shows `## main...origin/main` *(unverified whether done)*. Nothing changed live:
  that branch had the same code as `main`.

- [ ] **Studioma Meta token on the server**: put the Conversions API token in `~/studioma-data/meta-token.txt`
  (`chmod 600`) — *(unverified whether done; without it only the browser pixel sends events)*.
- [ ] **Regenerate that token** (Events Manager › Settings › Conversions API): it was pasted in a chat on
  2026-11-20. Then rewrite the file.
- [ ] **cPanel › Domains › Force HTTPS Redirect** for dehini.com (the site still answers on plain http) — and redirect
  `www.dehini.com` to `dehini.com` (both answered 200 on 2026-11-22; canonical tags limit the duplicate-content effect).
- [ ] **Google Search Console** (owner): verify the `dehini.com` domain property (DNS record at the registrar), then
  submit `https://dehini.com/studioma/sitemap.xml` once the quality branch is live. Not done by an agent.
- [ ] When deploying the quality branch, also copy the root `robots.txt` (it declares the Studioma sitemap): the usual
  command copies only the `studioma/` folder.
- [ ] **dehini.com 2027** (after validation): merge, replace the cron line with
  `cd ~/dehini-com && bash deploy.sh 2>> ~/deploy-dehini.log`, check the pages and platforms, set GA4 / GTM / Pixel /
  Search Console / alert email in admin › Réglages du site, optional CAPI token in `~/dehini-data/meta-token.txt`,
  add `~/dehini-data/site.sqlite` to the nightly backup, publish or delete the two draft articles, PageSpeed Insights
  on production (open points: `docs/refonte-2027/RAPPORT.md` § 11).
- [ ] **Cookie consent** for Meta tracking if EU visitors are targeted (Studioma and SWANBIDA have no banner).
- [ ] **Marketing Dashboard**: switch to the new Meta app « chatgptapp » following
  `docs/meta-real-test-checklist.md` — *(status unverified)*.
- [ ] Terms of use: Maillage shows a starting text to review and adapt. Studioma has full Terms / Privacy / Refund
  pages (2026-11-23, decisions S40, S41): have them reviewed by a lawyer if possible; check that the legal name matches
  the PayPal account; consider telling existing members about them (admin › Emails campaign).
- [ ] After the Studioma admin is merged: add the cron job `/usr/local/bin/php ~/public_html/studioma/cron.php
  >/dev/null 2>&1` every 5 minutes (cPanel › Cron Jobs; PHP path *(unverified)*), check the hourly email limit of
  the host and set `STM_MAIL_PER_HOUR` in `studioma/config.php` if it is below 200, then send a test email from
  *Emails › Sending settings*.

## Pending — product gaps documented in the README (« Ce qui n'est pas fait »)

- **Studioma**: no connection to social networks (manual publication dates, links and metrics); no built-in AI
  (only external assistants through MCP); MCP has no server-sent events and no read-only token; guests cannot
  upload files, see the calendar or dashboards, or request approvals; sync by polling every 4 s (last write
  wins); email not verified at sign-up; no moderation / central admin / blocking (admin on branch, see « In
  progress »); English only; public pages
  not server-rendered for SEO (only the landing is). Since the admin (branch, not merged): no member reporting or
  blocking, no email open/click statistics, a single admin session (no separate admin accounts).
- **Maillage**: no online payment or delivery fees; one product per order (no cart); one account per company
  (no multi-user team yet); radar matches stores by commune then wilaya (no road distance).
- **Personal site 2027**: French only (ar / en ready, not translated); leads deleted by hand (no automatic purge);
  no booking tool (link setting only). See `docs/refonte-2027/RAPPORT.md` § 11.
- Impact, Stats Meta KPIs, SWANBIDA, Marketing: no gap list in the README *(open items unknown — ask the owner)*.

## Blocked / needs an owner decision

- **Impact « Do You Know Me? », circles, social profiles, shared-link page** (2026-12-08, decisions I1–I6), with the
  **minimum age 16 from the full date of birth** and the updated legal pages (2026-12-09, I4) on local
  branch `claude/impact-do-you-know-me`: **not pushed** (the session had no push permission on this repository), not
  merged; plus the 2.1.0 finalisation (2026-12-09, I7–I9): `assetlinks.json` with the two Google Play SHA-256,
  moderation queue in the admin, terms (moderation, protection of minors), migration test and backup tools; main
  (2027 redesign, PR #98) merged into the branch, and the `/admin` cookie path fixed (D7: since PR #98 the
  platforms' admins answered 401 after login). The
  native Android app Impact Challenge (separate project, not in this repository) depends on these actions; until they
  are live it shows « unavailable » for them. Owner: back up the database (`tools/impact/sauvegarde.php`), review,
  push/merge (deploys migration v8, the legal pages and `assetlinks.json` within 5 minutes), confirm the provisional
  rules (I5), decide on the minimum age under Algerian law 18-07 art. 8 (see HANDOFF 2026-12-09), and decide on a
  voice service (I3).

- **Unmerged branches** (commits not in `main`; do not merge or delete without the owner):
  - `claude/funny-fermi-v7vhfr` — 1 commit (2026-11-08): clearer Impact error when Brevo blocks the server IP
    (`impact/api.php`, `impact/lib/mailer.php`). **Confirmed not in `main`.** Small; needs review and a PR.
  - `claude/youthful-hamilton-s8qrer` — 15 commits (2026-10-28/29): a `Yinvesti/` ASC 2026 site (registration
    deadline 11 November 2026, now past). Not in `main`; probably obsolete *(unverified)*.
  - `claude/elegant-dirac-4x2mlb` (11), `claude/epic-ramanujan-fcn007` (7), `claude/nifty-bohr-lojw3d` (14) —
    October work (admin, PDF viewer, ELBAHI FERTI) that predates the 2026-11-06 history rebuild; their features
    exist in `main`, so they are probably superseded *(unverified)*.
- Studioma guest sharing and Meta events in production: functionally verified only by tests and by the routes
  answering live; no real-user validation recorded yet *(unverified)*.
