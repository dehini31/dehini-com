# HANDOFF — read first, update last

Short shared state for Claude Code and Codex (`AGENTS.md` § 6): current state, done, in progress, next. Keep it
under ~80 lines; older detail goes to `docs/handoff-archive.md` (full log until 2026-12-11, incl. increments 1-3
of Impact 2.2.0). No secrets; mark anything not verified *(unverified)*.

## Current state — 2026-12-11

- **`main` = production** (cron every 5 min, migrations included): `78a3ff7` (PR #102, agent tools). Studioma
  DB v18, Impact DB **v8 in production**; this branch (not merged) stays at Impact DB v11 (library + duo + Our
  Impact tables — increment 4 added no schema).
- Last agent: Claude Code (cloud session). Working on `claude/compassionate-goldberg-186fhn` (from `main`
  `78a3ff7`), implementing Impact Challenge 2.2.0. Increments 1-4 done and pushed (`d5f32af`); no uncommitted
  work.
- Agent tools ready (see `docs/handoff-archive.md`): query the code graph before reading files (`AGENTS.md` § 5).
- Impact Challenge Android app has its own GitHub repository, `dehini31/impact-challenge-android`; its own
  `HANDOFF.md`/`docs/HANDOFF.md`. 2.2.0 cahier des charges is in that repo at `docs/IMPACT_2_2_0_SPEC.md`,
  `docs/IMPACT_2_2_0_QUESTIONS.md`, `docs/impact-2.2.0-questions.json` (branch `docs/impact-2.2.0-spec`,
  commit `66722e3`; copy of GitHub issue #2 and its three editorial comments).

## Done (latest first)

- **2026-12-11 — Impact 2.2.0 increment 4 (pack collectif depuis la bibliothèque), `d5f32af`, not merged.**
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
    narrower coverage for the pack-draft path itself — including, after the second `advisor()` pass, an
    actual `mod_lib_reimport` call (not just a direct version insert). Full suite after both passes:
    `run.sh` 151+34+58+54+36 checks, 0 failed; `migration.sh` 88+11+3, 0 failed (no schema change); full
    repo PHP lint: 0 error.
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
  - **Not done yet**: group-challenge Web UI (pack picker — this action is unreachable from the Web without
    one), full admin UI, notifications (no Firebase/FCM — in-app/local design needed), Android.
- Increments 1-3 (library, duo engine + Web guest page, Our Impact) and all earlier work (agent tools, Impact
  2.1.0, dehini.com 2027, ELBAHI FERTI, Studioma M1-M8): `docs/handoff-archive.md`.

## In progress / waiting on the owner

- **Impact Challenge 2.2.0 implementation in progress** (owner's cahier des charges, `claude/
  compassionate-goldberg-186fhn`, not merged): increments 1-4 done and tested, see Done. Owner has authorized
  full implementation but said explicitly: no server merge into `main` and no Google Play publication without
  separate explicit approval (spec § 0/§ 11) — this branch stays unmerged until asked.
- Impact: provisional game rules (I5), Google Play data-safety form (date of birth), voice service (I3),
  group-challenge Web pack picker (see Done).
- Studioma: next module prompt (recommended M7 Reports); open questions Q1, Q2, Q3, Q5, Q6 (evolution doc § 11).
- PayPal: can an Algerian business account receive subscriptions; delete sandbox app « Studioma US test »;
  trial members do not see their PayPal subscription until the trial ends (fix offered, not done).

## Next step

1. Continue on `claude/compassionate-goldberg-186fhn` (do not restart from `main`): increment 5 of the 2.2.0
   spec — full admin UI, moderation, advanced notifications (no Firebase/FCM: an in-app/local-notification
   design is needed, not solved yet). Then increment 6 (integration/accessibility/perf/builds), then the
   Android (`impact-challenge-android`) implementation of increments 1-6. Query the graph first
   (`impact/lib/duo.php`, `ourimpact.php`, `library.php`, `play.php` for the conventions already in place).
2. Each increment: additive migration (if any), own `lib/*.php` + routing prefix, tests (`tests/impact/
   run.sh`, `tests/impact/migration.sh` for schema changes), commit, push, update this registry — no stubs
   presented as features (spec § 11). Commit/push/test and continue without pausing for interim validation
   (owner's explicit instruction); never merge into `main`, never publish without separate authorization.
3. For Android 2.2.0 work itself, see `dehini31/impact-challenge-android`'s own `HANDOFF.md`.
