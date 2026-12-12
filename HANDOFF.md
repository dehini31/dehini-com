# HANDOFF — read first, update last

Short shared state for Claude Code and Codex (`AGENTS.md` § 6): current state, done, in progress, next. Keep it
under ~80 lines; older detail goes to `docs/handoff-archive.md` (full log, incl. this file as it stood before the
2.3.0 checkpoint). No secrets; mark anything not verified *(unverified)*.

## Current state — 2026-12-12 (Claude)

- **`main` = production**: `c17aa1f` (PR #106, Google sign-in server side, merged by the owner; schema v14).
- **Impact Challenge 2.3.0 — code complete, waiting for the owner**: branch `claude/impact-2-3-0` (from `c17aa1f`),
  committed and pushed, **not merged, nothing deployed, nothing published**. Android counterpart:
  `dehini31/impact-challenge-android` branch `claude/impact-2-3-0` (from `e88d6d0`), 2.3.0 / versionCode 8 (subject
  to Play availability); its `docs/RELEASE_2.3.0.md` has the release notes (fr/ar/en) and the test report.
- Deployment: `docs/impact-2.3.0-deploiement.md` (exact server changes, v15, PHP upload limits, checks, rollback).
  **Server before app**: 2.2.x apps show generic errors for Quick links and the new Between Us codes, « Annulé » for
  Quick games; the Web page `/impact/defi.php` plays Quick for everyone.
- Between Us / Our Impact switches unchanged (Our Impact stays off). Between Us art redesign dropped by the owner.

## Done — 2.3.0 (latest first)

- **M6 tests and builds**: `tests/impact/run.sh` all suites 0 failed (play 151, library 41, duo 88, ourimpact 55,
  notify 60, group_pack 36, web.js 19, google 31, v230 68); `migration.sh` OK (v7 to current schema 101/0, old code 11/0,
  restore 3/0); production code `c17aa1f` on a v15 database: `migration.sh <dir> c17aa1f` step 4 11/0 (its other
  steps assume a v7 start and do not apply). Android: 101 unit tests 0 failed against a local server with Between Us
  on (2 skipped by design), E2E with it off 15 tests 0 failed (4 flag-on cases skipped); `lintRelease` 0 errors
  0 warnings; debug APK and **unsigned** release AAB 2.3.0/8 built (bundletool: `com.dehini.defiimpact`, fr/ar/en).
  Found and fixed in M6: a startup race in the app's `QuestionRepository` (M2 code; possible crash at launch).
- **M5 intro video** (`97cb595` server; Android `204555e`, `325057a`): admin tab, storage outside `public_html` by SHA-256,
  `ftyp` + finfo check, size limit, `config.intro` only when active; app downloads in the background, verifies size
  and hash before replacing its cache, plays once per version (VideoView, « Passer » at once). Admin tab checked in
  Chromium with a real MP4.
- **M4 Between Us** (`ce2f039`): random compatible pack, no question replayed by the same pair, precise invitation
  errors (Web + app).
- **M3 Do You Know Me? simplified** (`f780b16`, `cd6e11b`): Quick / Live, circle themes, no repeats, Web Quick.
- **M2 question groups** (`85d9dc7`): `impact/lib/data/question-groups.json`, served by `questions`.
- Migration **v15** (additive): `circles.themes`, `games.kind`, `duo_sessions.no_repeat`, `dykm_used`,
  `quick_results`. DECISIONS I12, README Impact § 16, ROADMAP.

## Not verified

- **No real device or emulator here**: language / RTL switching, native Google sign-in, intro video playback and
  « Passer » on a phone, Quick / Live and Between Us flows on Android are covered only by JVM (Robolectric) tests
  against a local server and by screenshots. Production state after deploy: not checked (nothing deployed).
- Intro video download from dehini.com: the host's anti-bot page could answer instead of the file (the app rejects it
  by size + SHA-256; the video then simply does not appear). The app uses its API client (same User-Agent, cookies).

## Waiting on the owner (only the owner can do these)

1. Review and merge the server PR (when asked, Claude opens it) after a backup
   (`php ~/dehini-com/tools/impact/sauvegarde.php`); check the PHP upload limit shown in the admin tab.
2. Read-only checks of `docs/impact-2.3.0-deploiement.md` § 4 (`config` has `"intro":null`, `play_themes` ok).
3. Then Android: merge `claude/impact-2-3-0`, check versionCode 8 is free, build the signed AAB with the upload
   key (never in the repo), closed test. Test on a real phone (Arabic, Google sign-in, intro video).
- Still open from before: Between Us activation (2.2.0 doc), provisional game rules (I5), voice service (I3),
  Studioma next module (M7), PayPal questions — see `docs/handoff-archive.md`.

## Next step

Owner decides on deployment. Agents: no further 2.3.0 work planned; fix only what the owner reports.
