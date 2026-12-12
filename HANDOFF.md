# HANDOFF — read first, update last

Short shared state for Claude Code and Codex (`AGENTS.md` § 6): current state, done, in progress, next. Keep it
under ~80 lines; older detail goes to `docs/handoff-archive.md` (full log, incl. this file as it stood before the
2.3.0 checkpoint). No secrets; mark anything not verified *(unverified)*.

## Current state — 2026-12-12 (Claude)

- **`main` = production**: `10c1b1e` — **Impact 2.3.0 server merged by the owner** (PR #108, 2026-12-12 14:31 UTC).
  Read-only checks at 14:44 UTC: `config` ok with `intro` set (video already activated by the owner: 5,224,928 bytes,
  SHA-256 `b6eb8738…`, served `video/mp4` + `nosniff`, same bytes and hash with the app's User-Agent and plain
  OkHttp, no anti-bot page); `play_themes` ok, 10 themes; `me` ok. The video is **HEVC (H.265)** 720×1280, 34.7 s:
  most phones decode it; H.264 is safer (on a decode error the app just continues). Migration v15 inferred, not read.
- Android: PR #5 merged by the owner (`998d7ff`, 2.3.0 / 8, includes Google sign-in). Not published: signed AAB,
  versionCode check and closed test are the owner's.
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
  against a local server and by screenshots.
- Intro video download from dehini.com: OK from this session (14:44 UTC); the host's anti-bot page may still answer
  some networks (the app then rejects the page by size + SHA-256 and the video does not appear).

## Waiting on the owner (only the owner can do these)

1. Done 2026-12-12: server merged and live, read-only checks OK (above); Android PR #5 merged.
2. Optional: re-encode the intro video to H.264 for the widest device support, then « Remplacer » in the admin.
3. Play Console: confirm versionCode 8 is free, build the signed AAB from `main` with the upload key (never in the
   repo), closed test (Android `docs/RELEASE_2.3.0.md` § 4-6). Test on a real phone (Arabic, Google, video, games).
- Still open from before: Between Us activation (2.2.0 doc), provisional game rules (I5), voice service (I3),
  Studioma next module (M7), PayPal questions — see `docs/handoff-archive.md`.

## Next step

Owner: signed AAB and closed test. Agents: no further 2.3.0 work planned; fix only what the owner reports.
