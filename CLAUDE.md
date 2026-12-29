# CLAUDE.md

The shared instructions for every agent (Claude Code and OpenAI Codex) are in `AGENTS.md`, imported here so there
is a single source of truth:

@AGENTS.md

## Claude Code specifics

- At session start, a read-only hook (`.claude/hooks/session-start.sh`, registered in `.claude/settings.json`)
  prints the branch, the last commits, any uncommitted files and the top of `HANDOFF.md`. It changes nothing.
  Still read `HANDOFF.md` in full before working (rule 1 of `AGENTS.md`).
- In Claude Code cloud sessions, work on the branch the session assigns (`claude/…`), push only that branch, and
  open a pull request only when the user asks. The owner merges into `main` (= production deploy).
- Before ending a turn after meaningful work, or when usage is running low, update `HANDOFF.md` and commit it on
  your branch so Codex can continue from that checkpoint.
- Long test suites (`tests/studioma/run.sh`, about 5 minutes) need a generous command timeout.
- Graph and RTK: `AGENTS.md` § 5 « Agent tools ». The MCP server loads at session start; if `/mcp` does not list
  `codebase-memory-mcp`, use its CLI.

## Studioma evolution program (owner's instructions, 2026-12-01)

- Scope, audit, order and acceptance criteria: `docs/studioma-evolution.md` (decision S42). Only the eight approved
  modules; anything else needs the owner's explicit request.
- One module per prompt: read the code → list what exists/missing → plan (files, DB, risks) → smallest coherent
  implementation reusing existing APIs/components → additive migration with backup/rollback notes → server-side
  authorization and validation (`docs/studioma-security.md` § 8) → tests → lint and suites → docs (progress table,
  MCP inventory, README, DECISIONS, ROADMAP, HANDOFF) → **stop** and wait for the next module prompt.
- MCP tools call the same `api_*` functions as the app (`docs/studioma-mcp-tools.md`); AI output is untrusted input.
- Do not rebrand (OManagers) or rename identifiers unless asked; keep Studioma usable without AI; new UI RTL-safe.
