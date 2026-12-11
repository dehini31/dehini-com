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
  pushed (`537d8b7`); 5b done and tested, not yet committed as of writing this line — commit immediately after.
- Agent tools ready (see `docs/handoff-archive.md`): query the code graph before reading files (`AGENTS.md` § 5).
- Impact Challenge Android app has its own GitHub repository, `dehini31/impact-challenge-android`; its own
  `HANDOFF.md`/`docs/HANDOFF.md`. 2.2.0 cahier des charges is in that repo at `docs/IMPACT_2_2_0_SPEC.md`,
  `docs/IMPACT_2_2_0_QUESTIONS.md`, `docs/impact-2.2.0-questions.json` (branch `docs/impact-2.2.0-spec`,
  commit `66722e3`; copy of GitHub issue #2 and its three editorial comments).

## Done (latest first)

- **2026-12-11 — Impact 2.2.0 increment 5b (statut de version de bibliothèque).** New `migrate_v13`:
  `lib_versions` gains `status TEXT NOT NULL DEFAULT 'published'` (additive `ALTER TABLE`, existing rows
  backfilled by the default — matches `lib_templates`/`lib_packs`' existing status column, per spec § 6
  "statut draft/published/archived"). `lib_latest_version()` (`library.php`) and the two duplicate raw
  queries that pick a template's latest version for a **new** session/prompt (`duo.php`, `ourimpact.php`,
  kept duplicated for the usual file-isolation rule) now filter `status = 'published'`: a draft or archived
  version is never served to a new reader. A session/prompt that already froze a `version_id` keeps reading
  it unfiltered by status (`duo_question_for`, `ourimpact_prompt_view`) — historical versions stay readable
  regardless of their current status, per spec § 6 "versions et snapshots immuables en session".
  - Tested: `tests/impact/library.php` (34 → 38 checks): a draft v3 (higher version number than the
    published v2) never appears in `lib_template`/`lib_templates`, and survives `mod_lib_reimport`
    untouched, unpublished. `tests/impact/duo.php` (58 → 59 checks): archiving a session's already-served
    question's version after the fact changes nothing in what that session continues to read. `run.sh`
    151+38+59+54+53+36, 0 failed (×2 reruns); `migration.sh` 91+11+3+14 (v13), 0 failed; full repo PHP
    lint: 0 error.
- Increments 1-4, 5a (notification core) and its self-review (advisor-driven fixes): `docs/handoff-archive.md`.

## In progress / waiting on the owner

- **Impact Challenge 2.2.0 implementation in progress** (owner's cahier des charges, `claude/
  compassionate-goldberg-186fhn`, not merged): increments 1-4, 5a, 5b done and tested, see Done/archive.
  Owner has authorized full implementation but said explicitly: no server merge into `main` and no Google
  Play publication without separate explicit approval (spec § 0/§ 11) — this branch stays unmerged until asked.
- Impact: provisional game rules (I5), Google Play data-safety form (date of birth), voice service (I3),
  group-challenge Web pack picker, quiet-hours enforcement, the 10 deferred notification events,
  `notify_prefs` timezone/channel/frequency fields, 5c, no library-editing admin UI yet (5b only laid the
  schema/filter groundwork for it) (see Next step).
- Studioma: next module prompt (recommended M7 Reports); open questions Q1, Q2, Q3, Q5, Q6 (evolution doc § 11).
- PayPal: can an Algerian business account receive subscriptions; delete sandbox app « Studioma US test »;
  trial members do not see their PayPal subscription until the trial ends (fix offered, not done).

## Next step

1. Continue on `claude/compassionate-goldberg-186fhn` (do not restart from `main`): commit increment 5b
   (`migrate_v13`/`library.php`/`duo.php`/`ourimpact.php`/`play.php` comment/tests, all tested, not yet
   committed as of writing this), then write `docs/impact-2.2.0-api.md` (duo_*/ourimpact_*/notify_*/lib_*/
   play_draft_from_pack: params, response shape, error codes, feature flag per action — no Android/Web
   client exists yet for 5 server increments; advisor flagged this as overdue), then **5c** (admin/
   moderation pages reusing `REPORT_KINDS`/`social_reports`; document the single-password admin's inability
   to support the spec's admin/moderator/editor/analyst role split as a limitation, don't invent a role
   system for it), remaining notification work (quiet-hours enforcement, the 10 deferred events once their
   cron/anti-spam designs exist, `notify_prefs` timezone/channel/frequency fields). Then increment 6
   (integration/accessibility/perf/builds), then the Android (`impact-challenge-android`) implementation of
   increments 1-6. Query the graph first (`impact/lib/duo.php`, `ourimpact.php`, `library.php`, `notify.php`
   for the conventions already in place).
2. Each increment: additive migration (if any), own `lib/*.php` + routing prefix, tests (`tests/impact/
   run.sh`, `tests/impact/migration.sh` for schema changes), commit, push, update this registry — no stubs
   presented as features (spec § 11). Commit/push/test and continue without pausing for interim validation
   (owner's explicit instruction); never merge into `main`, never publish without separate authorization.
3. For Android 2.2.0 work itself, see `dehini31/impact-challenge-android`'s own `HANDOFF.md`.
