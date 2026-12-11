# HANDOFF — read first, update last

Short shared state for Claude Code and Codex (`AGENTS.md` § 6): current state, done, in progress, next. Keep it
under ~80 lines; older detail goes to `docs/handoff-archive.md` (full log until 2026-12-11). No secrets; mark
anything not verified *(unverified)*.

## Current state — 2026-12-11

- **`main` = production** (cron every 5 min, migrations included): `cc7479f` (PR #100). Studioma DB v18, Impact DB v8.
- Last agent: Claude Code (cloud), branch `claude/zealous-knuth-inw1pg` (from `main` `cc7479f`), pushed, no pull
  request. Uncommitted work: none.
- Agent tools ready (see Done): query the code graph before reading files (`AGENTS.md` § 5).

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
  Limits: in the session that installed them the MCP server is not loaded (graph used through
  `codebase-memory-mcp cli`); a fresh session using the setup script is *(unverified)* until one starts; Codex
  cloud (chatgpt.com/codex) needs `bash tools/dev/agent-tools.sh` in its own environment setup (owner);
  the **Kotlin Android app Impact Challenge is not in any repository this session can reach** (`impact-app/` here is
  the older Expo app, indexed) — attach its repository to index it.
- **2026-12-11 — Impact 2.1.0 live** (PR #99, `0755764`): « Do You Know Me? », circles, social profiles, age 16+,
  moderation, `assetlinks.json`, admin cookie on `/` (D7). Public checks OK after deploy. Server-side checks
  (step 6 of `docs/impact-2.1.0-migration-v8.md`: `user_version = 8`, admin login, `IMPACT_NOTIFY_EMAIL`) and
  whether a backup was taken before the merge: *(unverified)*.
- 2026-12-08 — dehini.com 2027 site merged (PR #98); whether the cron line now runs `deploy.sh`: *(unverified)*.
- 2026-12-03 — ELBAHI FERTI multi-page site merged (PR #97).
- Studioma evolution program (S42): M1 Simple mode, M2 Smart Card, M3/M6 templates, M8 onboarding all merged
  (PR #90–#96, DB v18).

## In progress / waiting on the owner

- **Next prompt (owner): Impact « Between Us », ready-made question library, administration improvements.**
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
