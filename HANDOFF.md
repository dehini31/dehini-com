# HANDOFF — read first, update last

Short shared state for Claude Code and Codex (`AGENTS.md` § 6): current state, done, in progress, next. Keep it
under ~80 lines; older detail goes to `docs/handoff-archive.md` (full log until 2026-12-11, incl. increments 1-3
and 5a of Impact 2.2.0). No secrets; mark anything not verified *(unverified)*.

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

## Done (latest first)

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

## In progress / waiting on the owner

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

## Next step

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
