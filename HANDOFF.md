# HANDOFF — read first, update last

Short shared state for Claude Code and Codex (`AGENTS.md` § 6): current state, done, in progress, next. Keep it
under ~80 lines; older detail goes to `docs/handoff-archive.md` (full log until 2026-12-11). No secrets; mark
anything not verified *(unverified)*.

## Current state — 2026-12-11

- **`main` = production** (cron every 5 min, migrations included): `78a3ff7` (PR #102, agent tools). Studioma
  DB v18, Impact DB **v8 in production**; this branch (not merged) is now at Impact DB v11 (library + duo +
  Our Impact tables — see Done).
- Last agent: Claude Code (cloud session). Working on `claude/compassionate-goldberg-186fhn` (from `main`
  `78a3ff7`), implementing Impact Challenge 2.2.0. Increments 1 (library), 2 (duo engine + Web guest page) and
  3 (Our Impact) done and pushed (`6e3dac8`); no uncommitted work.
- Agent tools ready (see Done): query the code graph before reading files (`AGENTS.md` § 5).
- Impact Challenge Android app has its own GitHub repository, `dehini31/impact-challenge-android`; its own
  `HANDOFF.md`/`docs/HANDOFF.md`. 2.2.0 cahier des charges is in that repo at `docs/IMPACT_2_2_0_SPEC.md`,
  `docs/IMPACT_2_2_0_QUESTIONS.md`, `docs/impact-2.2.0-questions.json` (branch `docs/impact-2.2.0-spec`,
  commit `66722e3`; copy of GitHub issue #2 and its three editorial comments).

## Done (latest first)

- **2026-12-11 — Impact 2.2.0 increment 2 (« Between Us » duo engine), `claude/compassionate-goldberg-186fhn`
  `c95972e`, not merged.** `migrate_v10` (additive): `users.guest` column + `duo_sessions`/`duo_participants`/
  `duo_invites`/`duo_questions`/`duo_answers`. New `impact/lib/duo.php` (same rule as `library.php`: never
  depends on `lib/play.php`), `duo_*` routing prefix. Session creation from a pack or explicit template ids;
  internal invites (blocked-user check reuses the existing `blocks` table) and external invites (single-use
  token, 7-day expiry, unauthenticated peek exposing only mode/play_mode/lang); browser guest join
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
- **2026-12-11 — Impact 2.2.0 increment 2, hardening + Web guest page, `92ef8d6` and `8a11eac`, not merged.**
  Self-reviewed via `advisor()` after the increment-2 commit; 4 real bugs + 1 increment-1 gap found and fixed,
  each with a new `tests/impact/duo.php`/`library.php` case:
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
  - **Not done yet**: Our Impact (now done in increment 3, see above), group-challenge/library integration,
    full admin UI, notifications (no Firebase/FCM — in-app/local design needed), Android.
- **2026-12-11 — Impact 2.2.0 increment 3 (« Our Impact », permanent private space), `6e3dac8`, not merged.**
  `migrate_v11` (additive): `ourimpact_spaces`/`memories`/`goals`/`messages`/`prompts`/`prompt_answers`. New
  `impact/lib/ourimpact.php` (`ourimpact_*` prefix, same `IMPACT_BETWEEN_US_ENABLED` flag; depends on
  `duo.php`'s functions — safe since `duo.php` is required unconditionally in `api.php`, unlike `play.php`).
  Space proposed only after a completed duo session, created only once the other member explicitly accepts
  (never automatic); a pair has at most one open (`proposed`/`active`) space at a time (partial unique
  index), a new one can be proposed after decline or close. A block between the two members self-heals the
  space to `closed` (same pattern as `duo_release_if_no_pending_invite`). Dashboard (partner, shared duo
  session history via a read-only join, no data copy), memories and goals (each managed by its author; a
  goal reaches `done` only once both members validate their own contribution), text messages (delete
  reserved to the sender), export (limited to what the caller already sees via the list endpoints — no
  separate filtering needed since both members see each other once the space is active). Daily
  question / weekly challenge: opt-in per member, active only once both have opted in; template drawn from
  the library without repeating within a space; same structural reveal rule as `duo_question_for` (never the
  partner's answer before both have locked theirs for that period).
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
  - **Not done yet**: Web/Android UI for Our Impact, voice messages (storage/consent/MIME infra, bundled
    with the rest of spec § 9's voice work), group-challenge/library integration, full admin UI,
    notifications (no Firebase/FCM), Android.
- **2026-12-11 — Impact 2.2.0 increment 1 (library), `01dc215`.** Order of execution is the spec's own § 11
  (migrations+library first, then duo, then Our Impact, then group challenge, then full admin/notifications,
  then integration) — later increments continue on this same branch unless told otherwise.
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
  - **Not done yet**: duo invitations/engine (now done in increment 2, see above), Web guest, Our Impact,
    group-challenge integration with the new library, full admin UI, notifications, Android work. No
    Firebase/FCM (forbidden by the Android `AGENTS.md` and the spec) — notifications will need an in-app/
    local-notification design, flagged as a later constraint, not solved here.
- Agent tools (RTK + codebase-memory-mcp), Impact 2.1.0 live, dehini.com 2027 site, ELBAHI FERTI, Studioma
  evolution M1/M2/M3/M6/M8 — all done earlier; detail moved to `docs/handoff-archive.md`.

## In progress / waiting on the owner

- **Impact Challenge 2.2.0 implementation in progress** (owner's cahier des charges, `claude/
  compassionate-goldberg-186fhn`, not merged): increments 1 (library) and 2 (duo engine) done and tested,
  see Done. Owner has authorized full implementation but said explicitly: no server merge into `main` and
  no Google Play publication without separate explicit approval (spec § 0/§ 11) — this branch stays
  unmerged until asked.
- Impact: provisional game rules (I5), Google Play data-safety form (date of birth), voice service (I3).
- Studioma: next module prompt (recommended M7 Reports); open questions Q1, Q2, Q3, Q5, Q6 (evolution doc § 11).
- PayPal: can an Algerian business account receive subscriptions; delete sandbox app « Studioma US test »;
  trial members do not see their PayPal subscription until the trial ends (fix offered, not done).

## Next step

1. Continue on `claude/compassionate-goldberg-186fhn` (do not restart from `main`): increment 4 of the 2.2.0
   spec — group-challenge integration with the new library (BANQUE 3/3 packs, `lib_templates`/`lib_packs`
   already seeded in increment 1; `play.php`'s existing group-challenge engine needs to read from them
   without regressing the current one-phone/circle flow). Then increment 5 (full admin/moderation/
   notifications — no Firebase/FCM), increment 6 (integration/accessibility/perf). Query the graph first
   (`impact/lib/duo.php`, `ourimpact.php` and `library.php` for the conventions to reuse).
2. Each increment: additive migration, own `lib/*.php` + routing prefix, tests (`tests/impact/run.sh`,
   `tests/impact/migration.sh` for schema changes), commit, push, update this registry — no stubs presented
   as features (spec § 11).
3. For Android 2.2.0 work itself, see `dehini31/impact-challenge-android`'s own `HANDOFF.md`.
