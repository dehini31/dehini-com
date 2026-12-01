# Roadmap

Status verified on **2026-11-20** from the code, `README.md`, Git history, GitHub (no open pull request) and
read-only checks of the live site. *(unverified)* marks what could not be checked. Update this file when a
status changes; keep the history of finished items short.

## Done (in `main`, therefore deployed by the cron)

- **Personal site**: data-driven page, `/admin` back-office (texts, images, PDFs, links), SEO (robots, sitemap),
  « Projets » showcase of the platforms with live preview (PR #69, 2026-11-20).
- **ELBAHI FERTI**: static showcase page fr/ar.
- **Défi Impact**: 1000 questions (editable), accounts + Google, stories with likes and private conversations,
  moderation, support payments page, reminder emails (Brevo key editable in admin, 2026-11-07).
  **Mobile app** `impact-app/` (Expo, Android + iPhone, PR #89, 2026-12-01): code in `main`, server side live
  (verified: production `api.php` answers the app headers); **not yet built or published to the stores**
  (owner: Expo account, Google Play / Apple accounts). Not in the app yet: Google sign-in, private messages,
  pro space (open the website). **Push notifications** (2026-12-01, branch `claude/funny-fermi-v7vhfr`, not yet
  merged): code and server tests done; need the owner's Firebase project (Android) and Apple key (iOS) before
  they reach phones; not tested on a real phone.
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
  only). Modules M1–M8 **not started**; waiting for the owner's answers to Q1–Q6 and the M1 prompt. Progress table:
  § 12 of that document.
- **Studioma PayPal billing**: in `main` since PR #86 (`ed3341d`) and **live** (verified 2026-11-23); payment open in
  **sandbox** only. A sandbox payment succeeded with a US seller and failed with the Algerian (DZ) seller — see
  « Pending — owner actions » and `HANDOFF.md`.
- Studioma Creator Journey (PR #83), quality pass (PR #84, DB v13) and legal pages (PR #85) are in `main` and were
  deployed with PR #86 (same `cp -rf studioma` copy); the root `robots.txt` copy is *(unverified)*.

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

- [ ] **Deploy the Studioma admin and decide on automatic deployment** (2026-11-20): the server crontab has **no
  deployment job** for `~/dehini-com` (verified from the owner's `crontab -l`), so merges to `main` do not go live
  by themselves. Copy by hand (`HANDOFF.md` › next action 1), or add the deployment cron of README
  « Installation › 4 » so that `main` = production again.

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
- Impact, Stats Meta KPIs, SWANBIDA, Marketing, personal site: no gap list in the README *(open items unknown —
  ask the owner)*.

## Blocked / needs an owner decision

- **Unmerged branches** (commits not in `main`; do not merge or delete without the owner):
  - `claude/funny-fermi-v7vhfr` — its 2026-11-08 Brevo commit and the mobile app were merged (PR #89,
    2026-12-01). Restarted from `main` @ `86930d5` with 1 new commit (Node 22 requirement and troubleshooting in
    `impact-app/README.md`, documentation only); needs a PR when the owner wants it.
  - `claude/youthful-hamilton-s8qrer` — 15 commits (2026-10-28/29): a `Yinvesti/` ASC 2026 site (registration
    deadline 11 November 2026, now past). Not in `main`; probably obsolete *(unverified)*.
  - `claude/elegant-dirac-4x2mlb` (11), `claude/epic-ramanujan-fcn007` (7), `claude/nifty-bohr-lojw3d` (14) —
    October work (admin, PDF viewer, ELBAHI FERTI) that predates the 2026-11-06 history rebuild; their features
    exist in `main`, so they are probably superseded *(unverified)*.
- Studioma guest sharing and Meta events in production: functionally verified only by tests and by the routes
  answering live; no real-user validation recorded yet *(unverified)*.
