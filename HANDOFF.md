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
  pushed (`537d8b7`, `ce5b6e7`); 5b + its own self-review are done and tested, not yet committed as of
  writing this line — commit immediately after.
- Agent tools ready (see `docs/handoff-archive.md`): query the code graph before reading files (`AGENTS.md` § 5).
- Impact Challenge Android app has its own GitHub repository, `dehini31/impact-challenge-android`; its own
  `HANDOFF.md`/`docs/HANDOFF.md`. 2.2.0 cahier des charges is in that repo at `docs/IMPACT_2_2_0_SPEC.md`,
  `docs/IMPACT_2_2_0_QUESTIONS.md`, `docs/impact-2.2.0-questions.json` (branch `docs/impact-2.2.0-spec`,
  commit `66722e3`; copy of GitHub issue #2 and its three editorial comments).

## Done (latest first)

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
    (v13), 0 failed; full repo PHP lint: 0 error.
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

1. Continue on `claude/compassionate-goldberg-186fhn` (do not restart from `main`): commit increment 5b +
   self-review (not yet committed as of writing this), then write `docs/impact-2.2.0-api.md` — every
   `case '...'` of `duo_route`/`ourimpact_route`/`notify_route`/`lib_route` plus `play_draft_from_pack`:
   method, auth (`require_user`/`require_admin`/pre-auth like `duo_guest_join`), flag gating (note
   `mod_lib_reimport` is NOT gated), params, response keys, every `fail()` code each action can emit;
   self-check the action count against `grep -c "case '"` on those routes; list `DUO_MODES` (six, incl.
   `mixed`) and the 14 emitted events. Owner's instruction is server + Web + Android **together**, and
   there are 5 server increments with no client consuming any of it yet — per `advisor()`'s explicit
   sequencing note, start the Android client and Web UI for library/duo/notifications **before** 5c's admin
   pages, not after. Query the graph first (`impact/lib/duo.php`, `ourimpact.php`, `library.php`,
   `notify.php` for the conventions already in place).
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
