# Studioma — product evolution program (audit, scope, roadmap)

Single source of truth for the **Studioma evolution program** (owner's master instructions, 2026-12-01). Every
module prompt starts here and ends by updating § 12 « Progress ». Companion documents: MCP tools
`docs/studioma-mcp-tools.md`, security and permissions `docs/studioma-security.md`, architecture and data
`docs/PROJECT_CONTEXT.md`, decisions `docs/DECISIONS.md` (S42), status `docs/ROADMAP.md`, latest state `HANDOFF.md`.

Audit of `main` @ `ed3341d` (= branch `claude/trusting-keller-rynk1j`, identical application code), DB schema **v14**.
Audit only: no application behaviour, schema or data was changed.

## 1. Vision and approved scope

**Studioma** (future brand identity **OManagers — One Platform for Every Manager**; *not applied*: no rebranding, no
domain change, no renaming of identifiers such as `studioma/`, `STM_*`, `SM.*`, `stm_*` cookies until the owner asks)
becomes an **AI-ready professional workspace** for community managers, freelancers, creators, agencies and businesses:
organize work, manage projects and content, collaborate with teams and clients, connect external AI assistants through
**MCP**, automate repetitive management work, produce reports, build a reputation and portfolio, discover opportunities.

Philosophy: **simple for beginners, powerful for professionals, accessible to AI.** The product stays fully usable
without AI; AI enhances it and is never a required dependency.

Approved modules (progressive, one per prompt, in the order of § 8 unless the owner decides otherwise):

| # | Module | Short name |
|---|---|---|
| M1 | Simple Mode and Advanced Mode | Modes |
| M2 | Smart Card redesign | Smart Card |
| M3 | Professional Social Network redesign | Network |
| M4 | Professional Achievements and Reputation | Reputation |
| M5 | MCP-powered AI Assistant and Automation Center | AI & Automation |
| M6 | Ready-to-use Templates and AI-generated Templates | Templates |
| M7 | One-click Reports and AI-assisted reporting | Reports |
| M8 | Improved User Onboarding | Onboarding |

Anything else is out of scope unless the owner asks or it is a documented technical dependency of a module.

**Principles** (owner's list, binding): human-first, progressive disclosure, minimum friction, one source of truth,
backward compatibility, privacy and security by design, mobile-friendly, modular, MCP interoperability, reuse before
replacement, no duplicated features or data. Engineering rules: `AGENTS.md` (repository) + § 14 below (program).

## 2. (A) Current architecture overview

| Layer | What it is (verified in code) |
|---|---|
| Hosting | One cPanel account (Apache + PHP 8, `.htaccess` rewrites/headers), no build step, no package manager. `main` = production, copied **by hand** by the owner (`cd ~/dehini-com && git pull -q && cp -rf studioma ~/public_html/`); no deployment cron (verified 2026-11-20) |
| Backend | Plain PHP 8 (`declare(strict_types=1)`), one JSON entry point `studioma/api.php` with a **routing table** `ROUTES` (180 actions: `GET`/`POST`, `public`/`user`/`admin`), business logic in `studioma/lib/*.php` (21 files, ~11,900 lines). Other entry points: `p.php` (server-rendered public pages), `s.php` (share links), `mcp.php` (MCP server), `oauth.php` (OAuth 2.1 for MCP), `paypal-webhook.php`, `cron.php`, `unsubscribe.php` |
| Database | **SQLite** via PDO, file `~/studioma-data/studioma.sqlite` outside `public_html`, WAL mode, `busy_timeout` 8 s. Schema created and migrated by `migrate()` in `lib/core.php`, **additive migrations guarded by `PRAGMA user_version`** (v1 → v14, one transaction, early return when current). 69 tables. Helpers `db q row rows val insert tx` |
| Frontend | Vanilla JS **single-page app** (`studioma/app/`, hash router `SM.route`, ~19 scripts, ~7,100 lines, all `defer`), `html` tagged template with escaping (`assets/core.js`), modals with focus trap, design tokens in `assets/app.css` (light/dark), self-hosted font. Landing `studioma/index.html`, admin SPA `studioma/admin/` |
| Auth | Email + password (sessions table, `stm_sid` cookie 30 days, CSRF token per session sent as `X-CSRF` + `X-Requested-With`), Google sign-in, email confirmation, password reset; terms acceptance gate. Admin = the site's `/admin` session |
| Permissions | Server-side roles `viewer < client < collaborator < creator < manager < owner` with capabilities `view/comment/approve/work/edit/manage/own` (`lib/access.php`), project and Studio membership, guest roles for share links, plan entitlements (`lib/billing.php`). See `docs/studioma-security.md` |
| Plans & billing | Free / Solo / Team (`lib/plans.php`), enforced server-side; PayPal subscriptions (`lib/paypal.php`, `docs/billing.md`); launch promotion (30-day trial, referral year) `lib/promo.php` |
| AI | MCP server (`studioma/mcp`, JSON-RPC over HTTP) with OAuth 2.1 (dynamic client registration) and personal AI tokens, **44 tools** reusing the same `api_*` functions (`lib/mcp.php`). **No built-in LLM call** anywhere: AI = external assistants the user connects |
| Jobs | `cron.php` (every 5 min when configured on the server — *unverified* that the cPanel cron exists): email campaigns pump, guest change digests, session/rate cleanup. No other background jobs or queue |
| Email | SMTP or `mail()`, `mail_log` (180 days), campaigns + one-click unsubscribe, notification emails per user setting |
| Files | Uploads in `~/studioma-data/files/`, image resize/thumbnails (GD), MIME check (`finfo`), served by `api.php?action=file&t=<token>` only after an access check (`file_readable`), size limit from `STM_MAX_UPLOAD_MB` and PHP limits |
| Tracking | Meta Pixel + Conversions API (`lib/meta.php`), server-decided events, hashed identifiers |
| Public web | `p.php`: Creator Passport, achievement verification, opportunities, pricing, Terms/Privacy/Refunds, sitemap; Open Graph, JSON-LD |
| Localization | **English only** (`<html lang="en">`), strings hard-coded in JS and PHP, **no i18n layer, no RTL** (`app.css`: 53 physical left/right properties, 0 logical properties). Maillage has an `rtl.css` + `lang-boot.js` pattern that could be reused |
| Tests | Fake cPanel hosting (`tests/studioma/setup.sh`, PHP built-in server + `router.php` mirroring `.htaccess`), 16 Node suites incl. Playwright/Chromium e2e, fake PayPal; no CI |

## 3. (B) Existing functionality inventory

| Domain | What exists | Main files | Tables |
|---|---|---|---|
| Accounts & profile | sign-up/in, Google, email confirm, reset, terms gate, profile (title, bio, skills, platforms, industries, languages, availability, avatar/cover), settings JSON (`theme`, `email_notifs`, `email_news`, `show_activity`), delete account | `lib/auth.php`, `assets/app.js` | `users`, `sessions` |
| Workspace | Projects (owner account pays), Studios, **Levels** (stages with automatic **handoff** to next level/column), **Columns** (principal/final/done kinds), archive/duplicate, Studio activity log, archived items | `lib/studio.php`, `assets/studio.js`, `assets/board.js` | `projects`, `project_members`, `studios`, `studio_members`, `levels`, `cols`, `events` |
| Cards | title, rich description/script, assignee + members, due date, priority, tags, platforms, content type, publication date + link, performance metrics (self-reported), checklist, attachments, comments with @mentions, approval, duplicate, bulk actions, move/handoff, history; autosave per field | `lib/cards.php`, `assets/card.js`, `assets/board.js` | `cards`, `card_members`, `card_checks`, `card_comments`, `card_files`, `card_approvals`, `files` |
| Views | Board (drag & drop, multi-select, filters), **Calendar**, **My work**, **Insights** (Team plan), polling sync every 4 s on Studio `rev` | `assets/board.js` | — |
| Collaboration | Roles, invitations (email or link), member roles, seat caps per plan, notifications (in-app + email) | `lib/collab.php`, `lib/access.php` | `invites`, `notifications` |
| Approvals & guests | Client approvals (members or verified guests), share links public/private for a Studio or **one card**, guest OTP by email, guest roles viewer/commenter/editor, edit requests, guest-change digests | `lib/share.php`, `assets/guest.js`, `s.php` | `shares`, `share_guests`, `share_codes`, `guest_sessions`, `share_log` |
| Social | Feed (home/discover/company/user/saved, paginated), posts with media, likes, comments, saves, shares, follow/connect, network, search, public profiles `/u/<handle>`, recommendations, messages | `lib/social.php`, `assets/social.js` | `posts`, `post_*`, `follows`, `connections`, `recommendations`, `threads`, `msgs` |
| Companies & talent | Company pages and teams, **opportunities v1** (`opps`) with applications, talent directory, saved pros | `lib/talent.php`, `assets/talent.js` | `companies`, `company_members`, `opps`, `opp_apps`, `saved_pros` |
| Community (Share & publish) | Publish a card as **achievement** (done) or **opportunity** (in progress), proposals, feed posts per publication, public opportunity pages | `lib/pubs.php`, `assets/publish.js` | `pubs`, `proposals` |
| Portfolio | **Case studies** with self-reported metrics, client confirmation of results, case study from a Studio | `lib/social.php` / `lib/talent.php` | `portfolio` |
| Creator Journey | XP ledger, verified achievements (client-verified, evidence), levels, milestones, celebrations, Creator Passport, public verification pages, PNG/QR sharing, admin rules/revocation | `lib/journey.php`, `assets/journey.js`, `p.php` | `xp_transactions`, `user_achievements`, `achievement_evidence`, `journey_progress`, `journey_log`, `level_passes`, `passport_settings` |
| Templates | 3 built-in Studio templates in code (`STUDIO_TEMPLATES`: content workflow, simple board, blank); duplicate level/column/card | `lib/studio.php` | — |
| Reports | Studio Insights (open/done/cancelled/overdue/on-time/late/pending approvals/weekly), card performance metrics, admin dashboards, admin CSV export of users | `lib/studio.php`, `lib/admin.php` | — |
| Onboarding | `#/welcome` 2 steps (profile or company, then first Studio from a template), Creator Journey « next steps », launch-offer banners, empty states | `assets/app.js`, `assets/journey.js` | — |
| AI | MCP + OAuth, AI access page `#/settings/ai` (connect, personal tokens, revoke) | `lib/mcp.php`, `lib/oauth.php`, `assets/ai.js` | `oauth_clients`, `oauth_requests`, `ai_grants`, `ai_tokens` |
| Billing | plans, entitlements, PayPal, admin metrics, complimentary plans | `lib/billing.php`, `lib/paypal.php` | `subscriptions`, `billing_*`, `usage_counters` |
| Admin | live overview, accounts, Studios, moderation, emails & campaigns, billing, launch promotion, journey, system | `lib/admin.php`, `assets/admin.js` | `admin_log`, `mail_log`, `campaigns`, `mail_queue`, `activity_days`, `visitors`, `visit_days` |

## 4. (C) Mapping: existing functionality → the eight modules

| Module | Already exists (reuse) | Missing |
|---|---|---|
| **M1 Modes** | `users.settings` JSON (per-user preferences, no migration needed), plan gates, role-based hiding | Any notion of Simple/Advanced; a catalogue of which UI parts are « advanced »; mode switch in settings and onboarding; MCP awareness (tools are mode-independent) |
| **M2 Smart Card** | Rich card model (see § 3), autosave, approvals, attachments, comments, metrics, Share & publish, card-scoped guest links | Redesigned layout with progressive sections, quick actions, content-type aware fields (reusing `ctype`, `platforms`, `publish_at`, `metrics`), clearer status/approval/handoff state, mobile ergonomics |
| **M3 Network** | Feed, posts, profiles, companies, connections, messages, talent directory, community (pubs), opportunities v1 **and** v2 | One coherent information architecture; **consolidation of the two opportunity systems** (`opps` v1 vs `pubs` opportunity v10 — MCP `save_opportunity` still writes v1 while Home feed and public SEO pages use v2); professional profile layout combining portfolio, achievements, reputation |
| **M4 Reputation** | Creator Journey (XP, verified achievements, levels, passport, verification pages), pubs achievements, case studies with client confirmation, recommendations | A single reputation view and score definition that **derives** from these sources (no new parallel achievement store), clear evidence levels (self-reported / client-confirmed / Studio-verified) across all three |
| **M5 AI & Automation** | MCP server, OAuth, 44 tools, per-user rate limit, AI access page, automatic level handoffs, cron | Automation Center (rules: trigger → condition → action, run log, pause), MCP tools for missing domains (§ 7), server-side **confirmation flow** for sensitive AI actions, finer scopes (read-only vs write), AI activity log visible to the user |
| **M6 Templates** | `STUDIO_TEMPLATES` (3 built-ins, in code), `template` enum in MCP `create_project`/`create_studio`, duplicate level/column/card | Template library (built-in + user/company templates saved from a Studio, with example cards and checklists), template preview, apply to new Studio, **AI-generated templates through MCP** (assistant proposes structure, user confirms) |
| **M7 Reports** | Insights data, card metrics, approvals, publish dates, activity log, server-rendered page infrastructure (`p.php`) | One-click client/period report (printable page, shareable private link, PDF through the browser's print), report MCP tool returning structured data for AI summaries, scheduled email of a report (later) |
| **M8 Onboarding** | `#/welcome` (2 steps), templates, journey next steps, empty states, launch offer | Role/goal-based paths (CM, freelancer, creator, agency, business), mode choice (M1), first-value checklist, contextual tips, connect-an-AI step (optional), measurable completion |

## 5. (D) Technical debt and regression risks

| # | Item | Risk | Mitigation in the program |
|---|---|---|---|
| D1 | Large files: `core.php` 1,653, `studio.php` 1,163, `journey.php` 1,148, `mcp.php` 1,085, `admin.php` 1,069 lines, `admin.js` 1,040 | Merge conflicts, accidental regressions | Add new code in new `lib/<module>.php` / `assets/<module>.js` files; no reformatting of working code |
| D2 | **Duplicated domains**: opportunities v1 (`opps`) and v2 (`pubs`); three achievement-like concepts (case studies, pubs achievements, journey achievements) | Users confused, AI writes to the old system, data split | M3/M4 decide one canonical model; migrate by **additive mapping** (no data deletion), keep old routes readable |
| D3 | No i18n / RTL in Studioma | Arabic users cannot use RTL; retrofitting later touches every screen | New UI uses CSS logical properties and centralised strings; full Arabic translation = separate owner decision (§ 11 Q2) |
| D4 | SQLite on shared hosting | Write contention under load (automation, reports), single-file backups | Short transactions, indexes on new queries, pagination, cron-batched work, backup before each migration (README « Sauvegarde ») |
| D5 | Board polling every 4 s per open Studio | Server load grows with users | Keep `rev` check cheap; M2 must not add per-card polling |
| D6 | No build step: 19 scripts, JS-rendered app shell (LCP) | Performance regressions as modules add JS | Lazy routes per module, `defer`, measure with the quality audit tooling |
| D7 | Manual deployment, `cp` never deletes, `config.php` edited by hand (two incidents on 2026-11-23: missing `<?php` leaked settings, then a syntax error) | Outages, leaked settings | Each module lists deploy steps and removed files; never require new manual config for core features |
| D8 | Migrations: additive only, **no down-migrations** | A faulty migration cannot be reversed automatically | Each module: migration idempotent + guarded, DB backup command in its notes, rollback = restore backup + previous code |
| D9 | MCP: single all-or-nothing scope; confirmations only in tool descriptions (`openWorldHint`) | An assistant can publish, message or archive without a server-side confirmation | M5: server-side pending-action confirmation for public/destructive/permission actions |
| D10 | Tests: ~25 min, no CI, Chromium only | Slow feedback, Safari/Firefox untested | Run affected suites per module + full run before PR; new suites per module |
| D11 | Known product bug: a member who **pays during the 30-day trial** does not see the PayPal subscription (or Cancel) in « Plan & billing » until the trial ends | Support issues | Small fix pending owner's go (HANDOFF); outside the 8 modules |
| D12 | PayPal: Algerian seller account likely cannot receive subscription payments (sandbox evidence 2026-11-26) | Paid plans cannot go live | Owner to confirm with PayPal (`docs/billing.md`); outside the 8 modules |

## 6. (E) Database and API impact assessment

All changes are additive migrations (`if ($v < N)`, `PRAGMA user_version` 15+), idempotent, data-preserving; rollback =
restore the pre-deployment backup + previous code (no destructive down-migration). New endpoints go into `ROUTES` with
the same `public/user/admin` guard and reuse `lib/access.php` checks.

| Module | Likely DB change | API change | Risk |
|---|---|---|---|
| M1 | None: `ui_mode` inside `users.settings` JSON (optional project default later) | `account_save` accepts `ui_mode`; `me` returns it | Low |
| M2 | Prefer none (reuse `ctype`, `platforms`, `publish_at`, `metrics`, `approval`); only if needed: index or small table (e.g. card links) | `card_get` payload grouped by section; no field renames | Medium (most-used screen) |
| M3 | Mapping table or columns to link `opps` → `pubs`; indexes for feed/profile queries | Feed/profile endpoints extended; v1 opportunity write paths redirected to v2 after migration | Medium–High (data unification) |
| M4 | Possibly a cached reputation summary per user (derived, rebuildable) | `profile_get`/passport extended; reputation endpoint | Medium (trust & privacy) |
| M5 | `automations`, `automation_runs`, `ai_pending_actions` (confirmation queue), scope column on `ai_grants`/`ai_tokens` | New automation endpoints, MCP tools, confirmation endpoints; cron runs automations | High (security, load) |
| M6 | `templates` (owner account or company, JSON structure: levels, columns, sample cards, checklists; visibility) | Template list/save/apply/delete; MCP `create_template` (proposal) / `apply_template` | Medium |
| M7 | Optional `reports` (saved/shared report with token, period, filters) | Report data endpoint, printable `p.php` route, MCP `get_report` | Medium (data exposure through shared links) |
| M8 | None or onboarding state in `users.settings` | `account_save`; reuse journey next-steps | Low |

## 7. (F) MCP capabilities and missing tools

Existing: **44 tools** (22 workspace + 22 professional) reusing the app's `api_*` functions and permission checks; one
OAuth scope; per-user limit 300 calls / 10 min; no MCP prompts; tool annotations mark read / write / destructive /
external. Full inventory and gaps: `docs/studioma-mcp-tools.md`.

Main gaps (to add inside the module that owns the domain): Share & publish (`pubs`, proposals); guest/share links;
Creator Journey and reputation; templates; reports; notifications; approvals **decide**; attachments (upload by URL);
calendar queries; automation rules; server-side confirmation of sensitive actions; read-only scope; MCP `prompts`
(ready-made workflows such as « weekly client report »).

## 8. (G) Recommended implementation sequence and dependencies

1. **M1 Modes** — foundation for progressive disclosure used by every later screen. Low risk.
2. **M2 Smart Card** — the core daily object; templates, reports and AI rely on its field structure.
3. **M6 Templates** — needs M2's card structure (sample cards); feeds onboarding.
4. **M8 Onboarding** — uses M1 (mode choice) and M6 (template choice).
5. **M7 Reports** — uses M2 data; independent of the social side; high value for CMs and agencies.
6. **M4 Reputation** — consolidates journey + pubs + case studies; can use report evidence (M7).
7. **M3 Network** — redesign on top of M4 (profiles) and the opportunity consolidation.
8. **M5 AI & Automation Center** — last as a centre, but **each module adds its own MCP tools** as it ships, so AI
   access grows continuously; M5 adds automations, confirmations and scopes on stable services.

Cross-cutting prerequisite decided per module: new UI must be RTL-safe (logical CSS properties, no string
concatenation of sentences) even before translation exists.

## 9. (H) Tests, verification commands and baseline

Commands (`AGENTS.md` § 5):

```bash
find . -name '*.php' -not -path './.git/*' -print0 | xargs -0 -n1 php -l | grep -v '^No syntax errors'
for f in studioma/assets/*.js; do node --check "$f"; done
php tests/studioma/billing-config.php
tests/studioma/run.sh /tmp/stm-test
```

Baseline on 2026-12-01 (unmodified code, each suite on a fresh fake hosting): **all 16 suites pass, 1,715 checks, 0
failures** (details in § 12 « Baseline »). Not covered: Safari/WebKit, Firefox, real PayPal live, real SMTP, the
server's cron. SWANBIDA and Maillage suites are outside this program (Maillage has one known failure, « stock
enregistré », also on unmodified `main`).

Every module must: add or extend a suite in `tests/studioma/` (API + browser where UI changes), run the affected suites
and the full run before asking for a PR, and report counts honestly.

## 10. (I) Recommended documentation structure

Keep one home per topic (no duplicates); every module updates the files it touches.

| File | Holds | Updated by |
|---|---|---|
| `docs/studioma-evolution.md` (this) | vision, scope, audit, sequence, acceptance criteria, **progress** | every module (§ 12) |
| `docs/studioma-mcp-tools.md` | MCP tools inventory (generated from code), gaps, rules for new tools | modules that add or change MCP tools |
| `docs/studioma-security.md` | roles, capabilities, isolation, guests, files, MCP/OAuth, admin, checklist for new endpoints | modules that touch permissions or exposure |
| `docs/PROJECT_CONTEXT.md` | architecture, stack, integrations, **schema version and tables** | modules with migrations |
| `docs/DECISIONS.md` | durable decisions with reasons (S-numbers) | when a module decides something lasting |
| `docs/ROADMAP.md` | verified done / pending / blocked (owner actions) | every module |
| `HANDOFF.md` | current state, exact next step, validation counts | every session |
| `README.md` « Studioma » (French) | user/owner-facing behaviour, setup, deployment, tests | modules that change behaviour or setup |
| `docs/billing.md`, `docs/studioma-quality-audit.md` | domain guides already in place | when their domain changes |
| `CLAUDE.md` / `AGENTS.md` | agent rules; a short pointer to this program, no duplicated content | only if the rules change |

## 11. Open questions for the owner (needed before the related module)

| # | Question | Needed for |
|---|---|---|
| Q1 | AI: keep « AI = external assistants via MCP » (no API keys, no AI cost, recommended) or also call an LLM from Studioma (API key, cost per use, data sent to a provider)? | M5, M6 « AI-generated », M7 « AI-assisted » |
| Q2 | Arabic: RTL-safe layout only for now, or a full Arabic (and French?) translation project? | All UI modules |
| Q3 | Opportunities: make the Community opportunities (`pubs`) the single system and migrate v1 `opps` into it? | M3 |
| Q4 | ~~Simple Mode default for new accounts, and is the mode per user or also per project?~~ **Answered by the M1 prompt (2026-12-02)**: Simple by default for new users and new standard Studios, existing users keep their experience until they choose, preference per user and per Studio — implemented as decision S43 | M1, M8 |
| Q5 | Reports shared with clients: private link with expiry, or only download/print? Branding (agency logo)? | M7 |
| Q6 | Plan gating of new features (which modules are Free vs Solo vs Team)? | All |

## 12. Progress (update after every module)

| Module | Status | Date | Notes |
|---|---|---|---|
| Audit (this document) | done | 2026-12-01 | Documentation only |
| M1 Modes | **done**, merged in `main` (PR #90, `69e2f4b`), **live** 2026-12-02 (server DB v15) | 2026-12-02 | DB v15 (`cols.stage`, `studios.view_mode`, `studio_views`, `meta.views_since`); `lib/views.php`, `assets/simple.js`; routes `studio_view_save`, `studio_simple_save`, `account_save` `settings.ui_mode`; Settings › Studio view; Simple hides levels/handoff/column configuration, drag and drop and bulk actions but keeps the card panel, calendar, My work, Insights and filters; no new MCP tool (board output unchanged); `tests/studioma/modes.js`; decision S43 |
| M2 Smart Card | **done**, merged in `main` (PR #93, `907f91b`) — deployed by the cron within 5 minutes *(live state unverified from this session)* | 2026-12-02 | DB v16 (`cards.script`, `caption`, `direction`; private `ideas` inbox); `lib/cardflow.php` (one advisory next-action resolver for panel, Simple board and MCP; `studio_idea_col`); card panel in six sections with save state / retry / flush; Post and Task types; quick capture (Create › Idea, My work inbox); MCP fields `script`, `caption`, `creative_direction`, `next_actions` (no new tool); `tests/studioma/cards.js`; decision S44 |
| M6 Templates (owner's « Module 03 ») | **done**, merged in `main` (PR #95, `4aba1c1`) — deployed by the cron *(live state unverified from this session)* | 2026-12-02 | DB v17 (`cards.sample`, `templates`, `template_runs`); `lib/templates.php` (definition schema 1, validator, preview, builder over the unchanged `studio_create`, `request_id` idempotency, personal templates with approved versions, Studio → template without private content); 3 historical + 8 official templates (final column = approved gate); `assets/templates.js` (`#/templates` library, preview, Use dialog, draft review/approval, « Save as template… »); 7 MCP tools (drafts only, apply needs an approved version and a `request_id`); example cards earn no XP until edited; `tests/studioma/templates.js` (179 checks; full run 2,084 checks, 0 failures); PR #95; decision S45. Company-scoped and community templates are **not** implemented (scope reserved) |
| M8 Onboarding (owner's « Module 04 ») | **done**, merged in `main` (PR #96, `774ac1a`) — deployed by the cron *(live state unverified from this session)* | 2026-12-02 | DB v18 (`onboarding`, `meta.onboarding_since`); `lib/onboarding.php` (goals → recommended templates from the shared library, progress / resume / skip, idempotent creation through `api_template_apply`, Simple Mode as the person's Studio choice, first actions only when the server accepts them, auto-completion on first real work, one contextual tip at a time, activation timestamps + admin funnel); `assets/onboarding.js` (`#/welcome` 3 steps, `#/setup` wizard for any new project, Home resume banner, tips on Home and the onboarding Studio); old two-step welcome replaced; no new MCP tool; `tests/studioma/onboarding.js` (107 checks; full run 2,193 checks, 0 failures); decision S46 |
| M7 Reports | not started | | |
| M4 Reputation | not started | | |
| M3 Network | not started | | |
| M5 AI & Automation | not started | | |

**Baseline** (2026-12-01, `main` @ `ed3341d`, unmodified code, each suite on a fresh fake hosting): **0 failures** —
api 239, share 144, meta 73, mcp 155, admin 116, billing 141, promo 76, promo-e2e 44, journey 135, journey-e2e 57,
publish 130, publish-e2e 37, quality 53, quality-e2e 36, legal 77, e2e 202 (**1,715 checks**) + billing-config 13.
`php -l` 121 PHP files and `node --check` 36 JS files: 0 errors. Chromium only.

## 13. (J) Roadmap with acceptance criteria

Common acceptance for every module: no regression (full Studioma run green), additive migration with backup and
rollback notes, server-side permissions tested (including direct-ID and MCP access), mobile 320–390 px without
horizontal scroll, no new axe-core violation on touched screens, RTL-safe CSS on new UI, docs updated (this file § 12,
`docs/studioma-mcp-tools.md` if MCP changes, README « Studioma », DECISIONS, ROADMAP, HANDOFF), no deployment by the agent.

| Module | Acceptance criteria |
|---|---|
| **M1 Modes** | A user can switch Simple ↔ Advanced in settings (and later onboarding); the choice persists (server) and applies on every device; Simple hides advanced controls (e.g. levels/handoff config, bulk actions, insights, metrics, guest roles details) without removing access to data or breaking links; Advanced = today's UI; permissions unchanged; MCP unaffected; tests cover both modes |
| **M2 Smart Card** | Card panel redesigned around clear sections (essentials first, details on demand) reusing existing fields; every existing field still editable and saved; approvals, attachments, comments, history, Share & publish unchanged in behaviour; works for guests with their role limits; keyboard and screen-reader usable; no extra polling; e2e tests for create → edit → approve → publish |
| **M6 Templates** | Built-in templates browsable with preview; save a Studio as a template (structure + optional sample cards, never private content unless chosen); apply to a new Studio; templates scoped to owner/company with permissions; MCP tools let an assistant propose a template that the user confirms before it is saved; plan limits respected |
| **M8 Onboarding** | New user chooses goal/role and mode, gets a first Studio from a relevant template, sees a short first-value checklist; skippable at every step; existing users unaffected; completion measurable (admin); mobile-first |
| **M7 Reports** | One click produces a client/period report from real data (published content, approvals, on-time rate, self-reported metrics clearly labelled); printable page; optional private share link (revocable, no private comments or internal data); MCP `get_report` returns structured data so an assistant can write a summary; permissions: only members with access to the Studio(s) |
| **M4 Reputation** | One reputation view per profile combining journey achievements, published achievements and case studies with explicit evidence levels; derived from existing data (no duplicate store); privacy controls respected (passport off = private); no invented or unverifiable numbers; public pages keep SEO and verification links working |
| **M3 Network** | Coherent navigation for feed, people, companies, opportunities and community; one opportunity system after an additive migration (v1 data preserved and visible); feed and profiles paginated and fast; moderation and privacy unchanged; MCP tools point to the canonical system |
| **M5 AI & Automation** | Automation Center: user-defined rules (trigger → condition → action) limited to safe actions, run log, pause/delete; executed by cron with limits; MCP: missing tools added, read-only scope option, server-side confirmation for public/destructive/permission actions, AI activity visible to the user; all actions go through the same `api_*` services and permission checks |

## 14. Program rules for future sessions (summary)

Per module: read the code → list what exists/missing → plan (files, DB, risks) → smallest coherent implementation →
reuse APIs/components → migrations + authorization + validation → tests → lint and runs → verify → update docs → **stop**.
Ask the owner before any destructive change, architectural conflict or production risk. Never deploy. Never overwrite
others' uncommitted work.
