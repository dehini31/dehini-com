# HANDOFF — read first, update last

Short shared state for Claude Code and Codex (`AGENTS.md` § 6): current state, done, in progress, next. Keep it
under ~80 lines; older detail goes to `docs/handoff-archive.md` (full log until 2026-12-11). No secrets; mark
anything not verified *(unverified)*.

## Current state — 2026-12-11

- **`main` = production** (cron every 5 min, migrations included): `78a3ff7` (PR #102, agent tools). Studioma
  DB v18, Impact DB **v8 in production**; this branch (not merged) is now at Impact DB v10 (library + duo
  tables — see Done).
- Last agent: Claude Code (cloud session). Working on `claude/compassionate-goldberg-186fhn` (from `main`
  `78a3ff7`), implementing Impact Challenge 2.2.0. Increments 1 (library) and 2 (duo engine) done and
  pushed (`c95972e`); no uncommitted work.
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
  - **Not done yet**: Web guest pages (HTML/JS), Our Impact, group-challenge/library integration, full admin
    UI, notifications (no Firebase/FCM — in-app/local design needed), Android.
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
- **2026-12-11 — agent tools.** RTK 1.3.0 (OSS edition, Apache-2.0: hooks + filters, no pipeline engine, no proxy,
  telemetry off) and codebase-memory-mcp 0.13.0 (local graph, MCP, UI off), both checksum-verified, installed by
  `tools/dev/agent-tools.sh` and configured for **Claude Code** (`~/.claude.json`, `~/.claude/settings.json`: RTK
  `PreToolUse` Bash hook + graph hooks) and **Codex** (`~/.codex/config.toml`, `hooks.json`, `AGENTS.md`). The same
  script is the **setup script of the cloud environment « Default »** (approved 2026-12-11; runs on each fresh
  container: install, configure, index every checked-out repo). `.cbmignore` excludes secrets, signing keys,
  databases, personal data (`data.json`, uploads), builds, binaries, `graphify-out/`. Verified here: fresh-`$HOME`
  run (11 s, exit 0, idempotent), MCP stdio handshake (17 tools), `search_graph`, RTK hook rewrite, exit codes and
  error text preserved. Graph of this repo: 436 files, 7,688 nodes, 31,573 edges (~6 s).
  **Re-verified in a later session (2026-12-11, this merge)**: re-running `tools/dev/agent-tools.sh` against a
  container that already had both repos cloned is idempotent (exit 0, ~2 s, no re-download — pinned versions
  already installed) and indexed **both** `dehini-com` and the now-attached `impact-challenge-android`
  (161 files, 2,168 nodes, 11,988 edges) in the same pass. The *Kotlin Android app unreachable* limit noted below
  is **resolved**: the app's repository (`dehini31/impact-challenge-android`) exists on GitHub and is indexed.
  Remaining limits: in the session that first installed the tools the MCP server was not loaded (graph used
  through `codebase-memory-mcp cli`); Codex cloud (chatgpt.com/codex) still needs `bash tools/dev/agent-tools.sh`
  run in its own environment setup (owner).
- **2026-12-11 — Impact 2.1.0 live** (PR #99, `0755764`): « Do You Know Me? », circles, social profiles, age 16+,
  moderation, `assetlinks.json`, admin cookie on `/` (D7). Public checks OK after deploy. Server-side checks
  (step 6 of `docs/impact-2.1.0-migration-v8.md`: `user_version = 8`, admin login, `IMPACT_NOTIFY_EMAIL`) and
  whether a backup was taken before the merge: *(unverified)*.
- 2026-12-08 — dehini.com 2027 site merged (PR #98); whether the cron line now runs `deploy.sh`: *(unverified)*.
- 2026-12-03 — ELBAHI FERTI multi-page site merged (PR #97).
- Studioma evolution program (S42): M1 Simple mode, M2 Smart Card, M3/M6 templates, M8 onboarding all merged
  (PR #90–#96, DB v18). `docs/studioma-evolution.md` § 12 and `docs/ROADMAP.md` still described M8 as "done, not
  merged" when it has in fact been live since PR #96 (2026-12-02, `774ac1a`) — **corrected in this pass**.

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

1. Continue on `claude/compassionate-goldberg-186fhn` (do not restart from `main`): increment 3 of the 2.2.0
   spec — Our Impact (permanent private shared spaces, created only after both sides explicitly agree, never
   automatic). Then increment 4 (group-challenge integration with the new library), increment 5 (full
   admin/moderation/notifications — no Firebase/FCM), increment 6 (integration/accessibility/perf), and the
   Web guest pages (HTML/JS, browser participation without install — `impact/lib/duo.php`'s API already
   supports it). Query the graph first (`impact/lib/duo.php` and `library.php` for the conventions to reuse).
2. Each increment: additive migration, own `lib/*.php` + routing prefix, tests (`tests/impact/run.sh`,
   `tests/impact/migration.sh` for schema changes), commit, push, update this registry — no stubs presented
   as features (spec § 11).
3. For Android 2.2.0 work itself, see `dehini31/impact-challenge-android`'s own `HANDOFF.md`.
