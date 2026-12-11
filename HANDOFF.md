# HANDOFF — read first, update last

Short shared state for Claude Code and Codex (`AGENTS.md` § 6): current state, done, in progress, next. Keep it
under ~80 lines; older detail goes to `docs/handoff-archive.md` (full log until 2026-12-11, incl. increments 1-3
and 5a of Impact 2.2.0). No secrets; mark anything not verified *(unverified)*.

## Current state — 2026-12-11 (release pass)

- **`main` = production**: `b85be0d` (PR #103 merged 2026-12-11 20:24 UTC: Impact 2.2.0 server code). Production
  Impact DB should be at **v13** with the library seeded (*inferred from the code, not verified*). Verified read-only: `me` ok; `lib_packs`, `duo_my`,
  `ourimpact_list`, `notify_list` → `{"error":"disabled"}` (flag off).
- **Owner's priority (2026-12-11)**: ship Impact Challenge 2.2.0 now, Between Us only; **Our Impact postponed**
  (code kept, hidden, actions off independently); no new feature; no merge, activation or publication without
  explicit approval.
- Working branch: **`claude/impact-2-2-0-release-17970212895897`** (from `origin/main` `b85be0d`; the two handoff
  commits of the old branch cherry-picked). The old branch `claude/compassionate-goldberg-186fhn` is fully merged
  except handoff commits; do not reuse it.
- Android: `dehini31/impact-challenge-android`, branch `claude/impact-2-2-0-between-us` (`0df1ac1`, pushed, not
  merged), version **2.2.0 / versionCode 5**; release doc `docs/RELEASE_2.2.0.md` in that repo.

## Done (latest first)

- **2026-12-11 — 2.2.0 release pass** (`1543b72` + this checkpoint): `IMPACT_OUR_IMPACT_ENABLED` (default false;
  `ourimpact_*` need both switches → 404 `disabled` while Between Us works); Web end-of-game Our Impact proposal
  hidden (`OUR_IMPACT = false` in `impact/go.php`); tests: Our Impact and notification suites run with the switch on,
  duo suite checks it off, `web.js` checks no proposal. Docs: `docs/impact-2.2.0-activation.md` (backup,
  `config.php` flag, read-only checks, immediate rollback), API doc, README Impact § 15, DECISIONS I10, ROADMAP.
  Tests: `tests/impact/run.sh` 151+41+71+55/56+60+36 + web 19, 0 failed; `migration.sh` OK. Core suite (DYKM,
  circles, profiles) also run with the flag on: 151/151. Fixed `tests/impact/play.php`: it computed « today » in UTC
  while the server uses Africa/Algiers, so between 23:00 and 00:00 UTC 8 age checks failed (test bug, not app).
- **Android 2.2.0**: Our Impact hidden, flag-aware Between Us tests, version 2.2.0/5. Against a local copy of this
  branch's server: flag off 78 tests 0 failed (5 skipped: 4 need the flag, 1 production-live); flag on 78 tests 0
  failed (2 skipped); `lintRelease` 0 warnings; debug APK and **unsigned** release AAB built (no key here).
  Compatibility My Impact / circles / Do You Know Me: covered by both runs (`LiveGameE2ETest`, social screenshots).
- Earlier 2.2.0 work (increments 1-5b, Web and Android Between Us, test-server lifecycle): `docs/handoff-archive.md`.

## Waiting on the owner (nothing done without explicit approval)

1. Confirm in the Play Console that **versionCode 5 is unused** (App bundle explorer); else use 6.
2. Review, push a PR if wanted, and **merge `claude/impact-2-2-0-release-17970212895897`** (no schema change; Our
   Impact switch + Web hiding). Must be merged **before** activating Between Us, otherwise Our Impact turns on too.
3. **Activate Between Us in production** per `docs/impact-2.2.0-activation.md` (makes the Web link public at once).
4. Merge the Android branch; build the signed AAB with the current upload key (`docs/RELEASE_2.2.0.md` § 4, SHA-1
   check); upload to the existing closed test with the release notes (§ 5–6).
- Still open from before: provisional game rules (I5), voice service (I3), Studioma next module (M7), PayPal
  questions — see `docs/handoff-archive.md`.

## Next step

Nothing to build for 2.2.0. After the owner's go: help with merge checks, run the activation read-only curls
(`docs/impact-2.2.0-activation.md` § 3), then Play upload support. Our Impact, library browsing, system
notifications and 5c are for a later version (spec kept in the archive).
