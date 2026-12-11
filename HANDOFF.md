# HANDOFF — read first, update last

Short shared state for Claude Code and Codex (`AGENTS.md` § 6): current state, done, in progress, next. Keep it
under ~80 lines; older detail goes to `docs/handoff-archive.md` (full log until 2026-12-11). No secrets; mark
anything not verified *(unverified)*.

## Current state — 2026-12-11

- **`main` = production** (cron every 5 min, migrations included): `78a3ff7` (PR #102, agent tools). Studioma
  DB v18, Impact DB **v8 in production**; this branch's commit `01dc215` adds Impact DB v9 (library tables,
  not yet merged — see Done/Next step).
- Last agent: Claude Code (cloud session). Working on `claude/compassionate-goldberg-186fhn` (from `main`
  `78a3ff7`), implementing Impact Challenge 2.2.0 increment 1 (library). Uncommitted work: none, pushed.
- Agent tools ready (see Done): query the code graph before reading files (`AGENTS.md` § 5).
- Impact Challenge Android app has its own GitHub repository, `dehini31/impact-challenge-android`; its own
  `HANDOFF.md`/`docs/HANDOFF.md`. 2.2.0 cahier des charges is in that repo at `docs/IMPACT_2_2_0_SPEC.md`,
  `docs/IMPACT_2_2_0_QUESTIONS.md`, `docs/impact-2.2.0-questions.json` (branch `docs/impact-2.2.0-spec`,
  commit `66722e3`; copy of GitHub issue #2 and its three editorial comments).

## Done (latest first)

- **2026-12-11 — Impact 2.2.0 increment 1 (library), `claude/compassionate-goldberg-186fhn` `01dc215`, not
  merged.** Order of execution is the spec's own § 11 (migrations+library first, then duo, then Our Impact,
  then group challenge, then full admin/notifications, then integration) — later increments continue on this
  same branch unless told otherwise.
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
  - **Not done yet, explicitly out of scope for this increment**: duo invitations/engine, Web guest, Our
    Impact, group-challenge integration with the new library, full admin UI, notifications, Android work.
    No Firebase/FCM (forbidden by the Android `AGENTS.md` and the spec) — notifications will need an
    in-app/local-notification design, flagged as a later constraint, not solved here.
  - **Next step on this same branch**: increment 2 (invitations + duo engine + Web guest + Android),
    `migrate_v10`, new `impact/lib/duo.php`, `duo_*` routing prefix, then Android work in the other repo.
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
  compassionate-goldberg-186fhn`, not merged): increment 1 (library) done and tested, see Done. Owner has
  authorized full implementation but said explicitly: no server merge into `main` and no Google Play
  publication without separate explicit approval (spec § 0/§ 11) — this branch stays unmerged until asked.
- Impact: provisional game rules (I5), Google Play data-safety form (date of birth), voice service (I3).
- Studioma: next module prompt (recommended M7 Reports); open questions Q1, Q2, Q3, Q5, Q6 (evolution doc § 11).
- PayPal: can an Algerian business account receive subscriptions; delete sandbox app « Studioma US test »;
  trial members do not see their PayPal subscription until the trial ends (fix offered, not done).

## Next step

1. Continue on `claude/compassionate-goldberg-186fhn` (do not restart from `main`): increment 2 of the 2.2.0
   spec — invitations (internal/external link+QR), duo engine (direct/async/single-phone), Web guest flow,
   then the matching Android work. Query the graph first (`impact/lib/play.php` for existing session/CSRF/
   rate-limit conventions to reuse, `impact/lib/bootstrap.php` for the migration pattern).
2. Each increment: additive migration, own `lib/*.php` + routing prefix, tests (`tests/impact/run.sh`,
   `tests/impact/migration.sh` for schema changes), commit, push, update this registry — no stubs presented
   as features (spec § 11).
3. For Android 2.2.0 work itself, see `dehini31/impact-challenge-android`'s own `HANDOFF.md`.
