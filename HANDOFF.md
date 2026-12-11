# HANDOFF — read first, update last

Short shared state for Claude Code and Codex (`AGENTS.md` § 6): current state, done, in progress, next. Keep it
under ~80 lines; older detail goes to `docs/handoff-archive.md` (full log until 2026-12-11, incl. increments 1-3
of Impact 2.2.0). No secrets; mark anything not verified *(unverified)*.

## Current state — 2026-12-11

- **`main` = production** (cron every 5 min, migrations included): `78a3ff7` (PR #102, agent tools). Studioma
  DB v18, Impact DB **v8 in production**; this branch (not merged) is at Impact DB **v12** (increment 5a adds
  `notifications`/`notify_mute`/`notify_prefs`; increment 4 added no schema).
- Last agent: Claude Code (cloud session). Working on `claude/compassionate-goldberg-186fhn` (from `main`
  `78a3ff7`), implementing Impact Challenge 2.2.0. Increments 1-4 pushed (`0e3f3e7`); increment 5a
  (notification core) committed and pushed (`c3036f9`); a self-review follow-up (advisor-driven fixes) is
  done, tested, not yet committed as of writing this line — commit immediately after.
- Agent tools ready (see `docs/handoff-archive.md`): query the code graph before reading files (`AGENTS.md` § 5).
- Impact Challenge Android app has its own GitHub repository, `dehini31/impact-challenge-android`; its own
  `HANDOFF.md`/`docs/HANDOFF.md`. 2.2.0 cahier des charges is in that repo at `docs/IMPACT_2_2_0_SPEC.md`,
  `docs/IMPACT_2_2_0_QUESTIONS.md`, `docs/impact-2.2.0-questions.json` (branch `docs/impact-2.2.0-spec`,
  commit `66722e3`; copy of GitHub issue #2 and its three editorial comments).

## Done (latest first)

- **2026-12-11 — Impact 2.2.0 increment 5a (notification core), committed `c3036f9`, pushed.** New
  `impact/lib/notify.php` (unconditional `require` in `api.php`, before `duo.php`): `NOTIFY_EVENTS`
  registry of the spec's 24 event names (ar/fr/en templates, rendered fresh at read time — never stored
  pre-translated); `notify()` (dedup via `UNIQUE(uid, dedupe_key)` + `INSERT OR IGNORE`; skips a muted kind;
  skips when an `$actorUid` is given and the two are mutually blocked, in either direction — a blocked
  person never notifies or is notified by the other); `notify_route()` → `notify_list` (paginated, rendered,
  unread count), `notify_mark_read` (one id or `all`), `notify_prefs` (GET/POST quiet hours + per-kind mute
  list). `ref` never carries private content (a message/memory/story text), only ids and an already-visible
  name. New `migrate_v12` (`notifications`, `notify_mute`, `notify_prefs`) — DB **v12**. Real triggers wired
  in `duo.php`/`ourimpact.php` for **14 of the 24 events**: duo `invitation_received/accepted/declined/
  revoked`, `session_started` (both sides), `session_canceled`, `session_completed` (both sides, on the
  existing `in_progress`-only promotion guard); Our Impact `space_proposed/accepted/declined/closed`,
  `memory_proposed`, `goal_updated`, `message_received`. **Explicitly deferred, documented, not faked** (10):
  duo `invitation_expiring/expired`, `session_reminder`, `resume_available` (need a cron scan, none exists
  yet); `partner_answered`, `reveal_ready`, `next_question` (would spam one notification per answer — needs
  an anti-spam/coalescing design, not done); `session_ready` (merged into `session_started`, not separately
  distinguishable at the current state-machine granularity — not counted among the 14 wired); Our Impact
  `daily_question`/`weekly_challenge` (today created lazily on GET, not a push-style trigger — needs a daily
  cron tick). Quiet hours are stored (`notify_prefs`) but **not yet enforced** — `notify()` does not check
  them.
  - Tested: `tests/impact/notify.php` (44 checks at commit time): 401 without login, unknown action 404,
    prefs defaults, list/mark_read (single + `all`, idempotent re-mark), every wired duo/Our Impact trigger
    produces the right event for the right recipient(s) with the actor's name rendered in the text, `ref`
    never contains the memory/message text, dedup (`session_completed` fires exactly once per participant
    even after a second `duo_state` once already `completed`), block suppression (a blocked actor's action
    still succeeds but produces no notification to the blocked party), mute suppression (comparing a
    before/after count, since the muted account had already received the same kind once, unmuted, earlier
    in the test), quiet-hour range validation (400 outside 0-1439). `run.sh` 151+34+58+54+44+36, 0 failed;
    `migration.sh` 91+11+3+14, 0 failed; full repo PHP lint: 0 error.
  - A real bug was found and fixed **in the test itself, not the app**: `ourimpact_propose` deterministically
    failed with an uncaught `PDOException` ("database is locked") at the exact same point on every run, even
    with the second server's `PHP_CLI_SERVER_WORKERS` dropped to 1. Traced (server started with
    `log_errors`/`error_log` to capture the real exception, then reproduced the call in-process) to the
    test's own long-lived `$db` connection: a `PDOStatement` left assigned to a reused variable without
    `closeCursor()` kept an implicit read lock open across the many back-to-back HTTP writes that followed,
    starving the server's connection past its 5s `busy_timeout`. Fixed by calling `closeCursor()` right
    after each such direct query in `tests/impact/notify.php`. Confirmed by first reproducing reliably (3
    full reruns, same failure point each time), then confirming the fix (3 full green reruns).
  - Increment 4 (pack collectif depuis la bibliothèque, `d5f32af`/`0e3f3e7`) and increments 1-3 (library,
    duo engine + Web guest page, Our Impact) and all earlier work: `docs/handoff-archive.md`.

- **2026-12-11 — Impact 2.2.0, increment 5a self-review (advisor).** An `advisor()` review of 5a surfaced 6
  fix items, all applied in `impact/lib/duo.php`/`notify.php`/`impact/go.php` and tested:
  1. `notify_render`'s `{mode}` placeholder rendered the raw internal slug (e.g.
     `how_well_do_you_know_me`) instead of a human label. Fixed: new `DUO_MODE_LABELS` constant in
     `notify.php` (ar/fr/en, reusing `impact/go.php`'s existing mode-label map verbatim, plus a new `mixed`
     label that map was missing — added to both `go.php` and `notify.php`); `notify_render` substitutes
     `{mode}` with the label before the generic `$ref` substitution, so the raw slug never reaches the
     rendered text. `ref` itself still stores the raw slug (deep links unaffected).
  2. `duo_guest_join` (browser no-install join) never fired `invitation_accepted`/`session_started` to the
     host — increment 5a only wired `duo_accept`. Fixed: moved those two `notify()` calls from `duo_accept`
     into `duo_join_session()` (the function both `duo_accept` and `duo_guest_join` call), right after its
     `$pdo->commit()`.
  3. `duo_decline`'s `kind === 'internal'` guard wrongly skipped notifying the host when a *logged-in*
     user declined via an external invite link/token (`require_user()` always gives a real `$uid` at that
     point, so the guard was never actually protecting against an anonymous decliner). Fixed: unconditional
     notify except the theoretically-impossible self-decline (host declining their own session).
  4. `notify_route()` had no `IMPACT_BETWEEN_US_ENABLED` gate, unlike every other 2.2.0 surface
     (`duo_route`/`ourimpact_route`/`lib_route` all 404 when the flag is off) — would have gone live on
     merge before the owner approves Between Us. Fixed: `fail('disabled', 404)` at the top of
     `notify_route()`.
  5. The commit message/HANDOFF/`notify.php` header all said "15 of 24 wired" — corrected to **14** (7 duo
     + 7 Our Impact); `session_ready` was documented as merged into `session_started`, not separately
     triggered, and should not also be counted as wired. "9 deferred" corrected to **10** (24 − 14).
  6. This file said increment 5a was "not yet committed" after it had in fact already been committed
     (`c3036f9`) — corrected above.
  - Tests added to `tests/impact/notify.php` (44 → 53 checks): `notify_list` 404 when the flag is off;
    rendered text contains the mode label, never the raw `DUO_MODES` slug; a full `duo_guest_join` flow
    (external link, no prior account) producing `invitation_accepted`+`session_started` for the host and
    `session_started` for the guest account itself; a logged-in user declining an external-link invite
    (`duo_decline` by `token`, not `invite_id`) now notifies the host. `duo.php`'s own 58 checks unaffected
    (no behaviour change visible to its existing scenarios, only where the `notify()` calls live).
    `run.sh` 151+34+58+54+53+36, 0 failed (full rerun after all fixes); `migration.sh` 91+11+3+14, 0 failed;
    full repo PHP lint: 0 error.
  - **Still open, not part of this fix-up** (advisor's non-blocking notes): `tests/impact/ourimpact.php`'s
    own check count varies 53/54 between runs with no change to that test file — cause not investigated
    *(unverified)*; a prior archive sentence attributing it to "notify() wiring exercising one more branch"
    was speculative and has been corrected in `docs/handoff-archive.md`. `duo_cancel` has no status guard
    and can re-cancel an already-`completed` session (pre-existing, not introduced here) — fix is a one-line
    status check restricting it to `draft`/`invited`/`in_progress`. `notify_prefs` is still missing the
    timezone/channel/frequency fields spec §8 calls for, beyond quiet hours. Before any Web unread badge,
    check what `?action=me`'s existing `"unread":0` field already counts, to avoid two parallel unread
    counters.

## In progress / waiting on the owner

- **Impact Challenge 2.2.0 implementation in progress** (owner's cahier des charges, `claude/
  compassionate-goldberg-186fhn`, not merged): increments 1-4 and 5a done and tested, see Done. Owner has
  authorized full implementation but said explicitly: no server merge into `main` and no Google Play
  publication without separate explicit approval (spec § 0/§ 11) — this branch stays unmerged until asked.
- Impact: provisional game rules (I5), Google Play data-safety form (date of birth), voice service (I3),
  group-challenge Web pack picker, quiet-hours enforcement, the 10 deferred notification events, 5b/5c
  (see Next step).
- Studioma: next module prompt (recommended M7 Reports); open questions Q1, Q2, Q3, Q5, Q6 (evolution doc § 11).
- PayPal: can an Algerian business account receive subscriptions; delete sandbox app « Studioma US test »;
  trial members do not see their PayPal subscription until the trial ends (fix offered, not done).

## Next step

1. Continue on `claude/compassionate-goldberg-186fhn` (do not restart from `main`): commit the increment 5a
   self-review fix-up (notify.php mode labels + flag gate, duo.php guest-join/decline wiring, tests, all
   tested, not yet committed as of writing this), then write `docs/impact-2.2.0-api.md` (duo_*/ourimpact_*/
   notify_*/lib_*/play_draft_from_pack: params, response shape, error codes, feature flag per action — no
   Android/Web client exists yet for 5 server increments; advisor flagged this as overdue), then continue
   increment 5: **5b** (add a `status` column to `lib_versions`, filter `lib_latest_version()` on it — ships
   before any library-editing admin UI, so a draft/unpublished admin edit never leaks into a
   duo/ourimpact/pack-draft question), **5c** (admin/moderation pages reusing `REPORT_KINDS`/
   `social_reports`; document the single-password admin's inability to support the spec's
   admin/moderator/editor/analyst role split as a limitation, don't invent a role system for it), remaining
   notification work (quiet-hours enforcement, the 10 deferred events once their cron/anti-spam designs
   exist, `notify_prefs` timezone/channel/frequency fields). Then increment 6
   (integration/accessibility/perf/builds), then the Android (`impact-challenge-android`) implementation of
   increments 1-6. Query the graph first (`impact/lib/duo.php`, `ourimpact.php`, `library.php`, `notify.php`
   for the conventions already in place).
2. Each increment: additive migration (if any), own `lib/*.php` + routing prefix, tests (`tests/impact/
   run.sh`, `tests/impact/migration.sh` for schema changes), commit, push, update this registry — no stubs
   presented as features (spec § 11). Commit/push/test and continue without pausing for interim validation
   (owner's explicit instruction); never merge into `main`, never publish without separate authorization.
3. For Android 2.2.0 work itself, see `dehini31/impact-challenge-android`'s own `HANDOFF.md`.
