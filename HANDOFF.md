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
  pushed (`537d8b7`, `ce5b6e7`); 5b + self-review pushed (`ce5b6e7`, `4129375`); API doc pushed
  (`b615362`); duo join/cancel + `notify_prefs` fixes committed and pushed (see Done).
- Agent tools ready (see `docs/handoff-archive.md`): query the code graph before reading files (`AGENTS.md` § 5).
- Impact Challenge Android app has its own GitHub repository, `dehini31/impact-challenge-android`; its own
  `HANDOFF.md`/`docs/HANDOFF.md`. 2.2.0 cahier des charges is in that repo at `docs/IMPACT_2_2_0_SPEC.md`,
  `docs/IMPACT_2_2_0_QUESTIONS.md`, `docs/impact-2.2.0-questions.json` (branch `docs/impact-2.2.0-spec`,
  commit `66722e3`; copy of GitHub issue #2 and its three editorial comments).

## Done (latest first)

- **2026-12-11 — Impact 2.2.0 increment 5b (library version status) + self-review**, committed `ce5b6e7` +
  `4129375`, pushed. `migrate_v13`: `lib_versions.status` (additive, `published` default/backfill, spec
  § 6). New-session/prompt pickers filter `status = 'published'`; an already-pinned session/prompt keeps
  reading its version unfiltered (historical preservation). `advisor()` review found 4 gaps, all fixed:
  zero-published-versions blast radius (EXISTS filters + defense-in-depth 404s), a misleading test comment,
  a migration test that didn't check the column, and a pre-existing `duo_cancel` missing-status-guard bug.
  Full detail (incl. test-count deltas): `docs/handoff-archive.md`.
- **2026-12-11 — Impact test-server lifecycle, fixed for good.** Each Between Us suite gets its own
  second server (`tests/impact/server2.php`: own port `$PORT+10..+14`, own folder and log, `setsid` process
  group killed by a shutdown function, which also runs on fatal errors and on SIGTERM/SIGINT via pcntl).
  `run.sh`/`migration.sh`: servers in their own process group, `trap` kills the group on any exit, port sweep
  as fallback, `timeout 120` per suite/step. The one PDO cursor leak was `$origText` (fixed). Checked: a
  suite killed by timeout or by a fatal error leaves no server. `run.sh` 17 s, 0 failed; `migration.sh` 0 failed.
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
- **2026-12-11 — `docs/impact-2.2.0-api.md` (server API reference for the Android/Web clients).** Documents
  all 45 server actions (14 `duo_*`, 22 `ourimpact_*`, 3 `notify_*`, 5 `lib_*`/`mod_lib_*`,
  `play_draft_from_pack`): method, auth, `IMPACT_BETWEEN_US_ENABLED` gating (`mod_lib_reimport` is the one
  exception, never gated), params, response keys, every `fail()` code. Self-checked against
  `grep -c "case '"` on the four route functions (12+22+3+4, plus the 4 actions handled outside their
  `switch` = 45) — written per `advisor()`'s sequencing note, because 5 server increments had zero
  Android/Web client consuming them. Lists `DUO_MODES` (6, incl. `mixed`) and the 14 events actually
  emitted today vs. the 10 still deferred; flags that `notify_list.text` embeds a user-chosen name and must
  be rendered as text, never HTML.
- Increments 1-4, 5a (notification core) and its self-review: `docs/handoff-archive.md`.

## In progress / waiting on the owner

- **Impact Challenge 2.2.0 implementation in progress** (owner's cahier des charges, `claude/
  compassionate-goldberg-186fhn`, not merged): increments 1-4, 5a, 5b done and tested, see Done/archive.
  Owner has authorized full implementation but said explicitly: no server merge into `main` and no Google
  Play publication without separate explicit approval (spec § 0/§ 11) — this branch stays unmerged until asked.
- Impact: provisional game rules (I5), Google Play data-safety form (date of birth), voice service (I3),
  group-challenge Web pack picker, quiet-hours enforcement, the 10 deferred notification events,
  `notify_prefs` timezone/channel/frequency fields, no library-editing admin UI yet (5b only laid the
  schema/filter groundwork for it), 5c, zero Android/Web client for 5 server increments (see Next step).
- Studioma: next module prompt (recommended M7 Reports); open questions Q1, Q2, Q3, Q5, Q6 (evolution doc § 11).
- PayPal: can an Algerian business account receive subscriptions; delete sandbox app « Studioma US test »;
  trial members do not see their PayPal subscription until the trial ends (fix offered, not done).

## Next step

1. Continue on `claude/compassionate-goldberg-186fhn` (do not restart from `main`): commit + push
   `docs/impact-2.2.0-api.md` (done, see Done), then **start the client side** — per `advisor()`'s explicit
   sequencing note, owner's instruction is server + Web + Android **together**, and there are now 5 server
   increments with zero Android/Web client consuming any of it. Build the Web UI first for library browsing
   (`lib_templates`/`lib_template`/`lib_packs`/`lib_pack`), duo session flow (`duo_create` → invite → `duo_state`
   polling → `duo_answer`/`duo_skip` → reveal), and the notification bell (`notify_list`/`notify_mark_read`),
   using `docs/impact-2.2.0-api.md` as the contract — before **5c**'s admin pages. Then mirror the same flows
   in the Android app (`dehini31/impact-challenge-android`, own `HANDOFF.md`).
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
