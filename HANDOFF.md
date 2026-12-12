# HANDOFF — read first, update last

Short shared state for Claude Code and Codex (`AGENTS.md` § 6): current state, done, in progress, next. Keep it
under ~80 lines; older detail goes to `docs/handoff-archive.md` (full log until 2026-12-11, incl. increments 1-3
and 5a of Impact 2.2.0). No secrets; mark anything not verified *(unverified)*.

## Current state — 2026-12-12

- **In progress: Impact 2.3.0** on `claude/impact-2-3-0` (from `main` `c17aa1f`; pushed; not merged, nothing deployed).
  Android counterpart: `dehini31/impact-challenge-android` branch `claude/impact-2-3-0` (from `e88d6d0`), 2.3.0/8.
  Done: M2 question groups (`impact/lib/data/question-groups.json`, metadata only); M3 simplified Do You Know Me
  (Quick/Live, circle themes, no repeats, `defi.php` Quick); M4 Between Us (random pack, no replay per pair, clear
  invitation errors); migration **v15** additive (`circles.themes`, `games.kind`, `duo_sessions.no_repeat`,
  tables `dykm_used`, `quick_results`). Tests: `run.sh` all suites 0 failed, `migration.sh` OK. Next: M5 intro
  video (admin + Android), M6 builds, `docs/impact-2.3.0-deploiement.md`. **Deploy the server before shipping the
  app**: the 2.2.x app shows generic errors for Quick links and the new duo codes, and « Annulé » for Quick games.

- **`main` = production**: `cf22342` (PR #104, merged by the owner 2026-12-12 00:22 UTC: Our Impact behind its own
  switch, hidden on Web, activation doc). Production checked read-only at 00:25 UTC: `me` ok; `lib_packs`, `duo_my`,
  `ourimpact_my`, `notify_list` → `disabled` (flag off). Deploy of `go.php` **not confirmed from here**: the host's
  « One moment, please... » anti-bot page answers automated clients (curl and headless Chromium) on `go.php` and,
  intermittently, on `api.php`. Production DB v13 + library: *inferred, not verified*.
- Owner authorized (2026-12-12): merges, production activation, signed AAB and closed-test upload. Done by Claude:
  Android merge. Owner-only (no server, key or Play Console access here, `AGENTS.md` § 3): activation,
  versionCode check, signed AAB, upload.
- Android: `dehini31/impact-challenge-android` PR #3 merged by Claude with that authorization (`2b578ff`),
  2.2.0 / versionCode 5; release doc `docs/RELEASE_2.2.0.md` there.
- **In progress, not merged**: `claude/impact-google-native` (from `main` `cf22342`): server side of the Android
  app's native Google sign-in (Android branch `claude/google-sign-in`, `d290687`). Owner reviews and merges.
- Between Us art redesign: **dropped by the owner** (2026-12-12); current design kept, nothing merged.

## Done (latest first)

- **2026-12-12 — Google sign-in, server side** (`1eb3703`): `google` action unchanged for callers; each ID token
  accepted once (`google_once`, table `google_seen`, migration **v14**, additive); no relinking of an address to
  another Google `sub` (`google_link` 409); a never-verified account is linked only if Google is authoritative
  (Gmail / Workspace `hd`), its password and sessions removed. Web `err.google_link`; privacy policy fr/ar/en;
  README Impact § 6; DECISIONS I11. Tests: new `tests/impact/google.php` 31/31; `run.sh` all suites 0 failed;
  `migration.sh` OK (v14). Android E2E against this branch: 3/3; Android 89 tests 0 failed.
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

## Waiting on the owner (authorized 2026-12-12; only the owner can do these)

1. Play Console: confirm **versionCode 5 is unused** (App bundle explorer); else bump to 6 on a new branch.
2. **Activate Between Us** per `docs/impact-2.2.0-activation.md` § 2 (backup, one `config.php` line, `php -l`), at
   least 10 min after the merge, `~/deploy-dehini.log` empty, `go.php` source showing `var OUR_IMPACT = false`.
3. Tell Claude: run § 3 checks (`lib_packs` non-empty `items`; `ourimpact_my` → `disabled`, which also proves PR
   #104 is live; anything else → remove the flag at once).
4. Build the signed AAB with the current upload key (`docs/RELEASE_2.2.0.md` § 4, SHA-1 `AA:8E:41:…:D8:1B`), upload
   to the existing closed test (§ 5–6).
- Still open from before: provisional game rules (I5), voice service (I3), Studioma next module (M7), PayPal
  questions — see `docs/handoff-archive.md`.

## Next step

Owner: review/merge `claude/impact-google-native` (v14 runs on the next request; old code ignores the new table),
then Android `claude/google-sign-in`; create the Android OAuth clients in Google Cloud and test on a real phone
(Android repo `docs/GOOGLE_SIGN_IN.md`). The 2.2.0 steps above stay as they were.
