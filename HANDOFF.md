# HANDOFF — read first, update last

Short shared state for Claude Code and Codex (`AGENTS.md` § 6): current state, done, in progress, next. Keep it
under ~80 lines; older detail goes to `docs/handoff-archive.md` (full log until 2026-12-11). No secrets; mark
anything not verified *(unverified)*.

## Current state — 2026-12-11

- **`main` = production** (cron every 5 min, migrations included): `cc7479f` (PR #100), then a HANDOFF-only fix
  (PR #101, `0e74132`). Studioma DB v18, Impact DB v8.
- Last agent: Claude Code (cloud session). This file was shortened and the agent tools installed on
  `claude/zealous-knuth-inw1pg` (from `main` `cc7479f`); merged with `main` `0e74132` and opened as a pull
  request after a second session attached the Android repository and found the two branches needed syncing.
  Uncommitted work: none.
- Agent tools ready (see Done): query the code graph before reading files (`AGENTS.md` § 5).
- **Impact Challenge Android app now has its own GitHub repository**, `dehini31/impact-challenge-android`
  (transferred by the owner on 2026-12-11; previously a local, remote-less checkout handed over as a git bundle).
  It has its own `HANDOFF.md`/`docs/HANDOFF.md`; this repo's docs that referenced the app as unreachable are
  now out of date on that one point (see Done).

## Done (latest first)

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

- **Next prompt (owner): Impact « Between Us », ready-made question library, administration improvements,
  notifications** — targeting Android release **2.2.0**. Work starts on `dehini31/impact-challenge-android`
  (native Kotlin/Compose app) and, where the server is involved, on this repo's `impact/`.
- Impact: provisional game rules (I5), Google Play data-safety form (date of birth), voice service (I3).
- Studioma: next module prompt (recommended M7 Reports); open questions Q1, Q2, Q3, Q5, Q6 (evolution doc § 11).
- PayPal: can an Algerian business account receive subscriptions; delete sandbox app « Studioma US test »;
  trial members do not see their PayPal subscription until the trial ends (fix offered, not done).

## Next step

1. Start from `origin/main`; read `AGENTS.md`, then query the graph (`search_graph`, `trace_path`) for the Impact
   code involved before opening files (`impact/lib/play.php`, `impact/api.php`, `impact/admin.html`,
   `impact/lib/bootstrap.php` migrations).
2. Implement the owner's next prompt on a `claude/…` branch; tests: `tests/impact/run.sh`, `tests/impact/migration.sh`
   for any schema change (backup procedure: `docs/impact-2.1.0-migration-v8.md`).
3. For Android 2.2.0 work itself, see `dehini31/impact-challenge-android`'s own `HANDOFF.md` — that is a separate
   repository and is not duplicated here.
