# Impact Challenge — development handover

Short, current reference for whoever continues Impact Challenge (server + web here, Android app in
`dehini31/impact-challenge-android`). Read `AGENTS.md` and `HANDOFF.md` first; this file is the Impact-specific
map. Last update: 2026-12-13 (Claude Code, 2.5.1 server + Android). Mark anything you have not checked yourself as *(unverified)*.

## 1. Versions and branches

| | Server / web (`dehini-com`) | Android (`impact-challenge-android`) |
|---|---|---|
| Production | `main` `033ce21` = 2.5.1 (PR #111 merged by the owner 2026-12-13), schema v18; media flag **on** (enabled by the owner, reported 2026-12-13) | 2.5.0 / versionCode 10 built and signed by the owner *(unverified here)* |
| In progress | — (no server change pending) | `claude/impact-2-5-1` (from `d852ef5`) `a91b830`: 2.5.1 / versionCode 11 with the unified conversation, debug APK built; not signed, not published |
| Base on GitHub | — | `codex/impact-2-5-0-sound` `d852ef5` = 2.5.0 / 10 (music, sounds, media); `main` `d920235` = 2.4.0 / 9 |
| Owner's PC | — | `codex/impact-2-6-0-experience` with **uncommitted** music-catalogue / UX work: never overwrite it; 2.5.1 is a separate branch |

Rollback reference for the 2.5.1 server: code `6e33a23` + the SQLite backup taken before merging
(`docs/impact-2.5.1-deploiement.md`).

## 2. Architecture (unchanged; do not replace)

- PHP 8 + SQLite, no build. `impact/api.php` routes by prefix: `play_|circle_|social_` → `lib/play.php`,
  `duo_` → `lib/duo.php` (Between Us), `media_` → `lib/media.php`, `notify_` → `lib/notify.php`, `lib_` →
  `lib/library.php`. Schema in `lib/bootstrap.php`, additive `migrate_vN` guarded by `PRAGMA user_version`.
- Web: `impact/index.html` (questions, stories), `impact/go.php` (Between Us hub and journey, ar/fr/en, RTL),
  `impact/defi.php` (public invitation page for a game or circle).
- Android talks to the same API with `X-Impact-App: 1`; Between Us 2.4.0+ sends `X-Impact-Duo: 2`; media 2.5.0+
  sends `X-Impact-Media: 1`. JSON clients use `ignoreUnknownKeys = true` (checked in 2.4.0), so new response
  fields are safe; new **required** request fields are not.
- Private config: `~/public_html/impact/config.php` on the server (never in Git; agents never edit it). Flags:
  `IMPACT_BETWEEN_US_ENABLED`, `IMPACT_DUO_SYNC_ENABLED`, `IMPACT_OUR_IMPACT_ENABLED` (postponed),
  `IMPACT_MEDIA_ENABLED` (photos + voice notes, default false).

## 3. Voice messages: capability chain (root cause of « no microphone » in 2.5.0)

1. Server: `public_user()` (`impact/api.php`) returns `voice_notes = !guest && media_enabled()`;
   `media_enabled()` is true only when `IMPACT_MEDIA_ENABLED === true` in the private config.
2. Production probe (2026-12-13, read-only, no account): `media_voice_list` with `X-Impact-Media: 1` →
   `404 not_found`. An enabled server answers `401 auth`. So the flag is off: `me` gives `voice_notes: false`, and
   the app's `VoiceNotesButton` hides itself **as designed**. Fix = owner enables the flag
   (`docs/impact-2.5.1-deploiement.md`); never hardcode the capability.
3. Once on, further gates (server-enforced, `media_voice_scope`): circle voice is off by default and the circle
   owner enables it; Between Us needs two registered accounts, not `single_phone`, status in progress or
   completed. Since 2.5.1 (decision I15) sending no longer waits for the reveal: a voice note is a conversation
   message, never an answer.
4. Android (checked in `d852ef5`): `HeadersInterceptor` sends `X-Impact-Media: 1`; the user DTO reads
   `voice_notes`; `VoiceNotesButton` renders only when `voiceNotes == true`. 2.5.1 shows it inside the Between Us
   « Conversation » card when the server says `voice` (media on and two registered accounts).

## 4. Deletion and hiding (2.5.1, server done)

Owner deletes for everyone (`circle_delete`, `play_delete`, `duo_delete`); members leave (`circle_leave`,
`play_leave`, `duo_cancel`) or hide a closed item from their own history (`play_hide_game`, `duo_hide`, `409 active`
otherwise). Soft deletion: `deleted` timestamp on `circles` / `games` / `duo_sessions`, `user_hidden` table;
`circle_row`, `game_row`, `game_by_code`, `duo_find` skip deleted rows, so every path (lists, direct links,
messages, voice notes) answers 404. Cards carry `can_delete` / `can_hide`. Contract table:
`docs/impact-2.5.1-deploiement.md`. Web: buttons in `go.php`. Android 2.5.1: « Delete for everyone » (owner /
host) or « Remove from my history » (closed) with a confirmation, in the circle, challenge (live and quick) and
journey screens; back to the list on success (lists refresh on resume).

## 4b. Between Us conversation (2.5.1, decision I15)

Text (`duo_msgs`, `duo_msg_send` with a 32-hex `nonce`, `duo_msg_delete`) plus the existing voice notes, open while
the journey is `in_progress` or `completed` with two people, no block, not `single_phone` (`duo_chat_access`).
Separate from the reveal: never reads or sends answers, no effect on progression or score. Read state:
`duo_participants.chat_seen` (`read=1`), `unread` in the journey card, `partner_seen` for « Seen ». In-app
notification `duo.message_received` at most once an hour per journey; no native push. Web: card in `go.php`
(polls every 5 s). Android: `ui/screens/duo/DuoChat.kt` (polls every 5 s while visible; sending / not sent, tap to
retry; RTL bubbles). Images in the conversation are **not** done.

**Unified timeline (Android `a91b830`, client only, no API or schema change)**: the owner's phone test showed voice
notes in a separate dialog. Now text and voice notes are one list sorted by server time (`at` is milliseconds on both
sides: `duo_ms()`, `now_ms()`, circle messages `now_ms()`), deduplicated by id (`ui/components/ChatTimeline.kt`), in
Between Us (`DuoChat.kt`) and circles (`CircleScreen.kt`). Voice bubbles inline (play / pause, progress, waveform);
mic beside the text field (record ≤ 30 s, preview, re-record, cancel, send, then immediate reload); the old
`VoiceNotesDialog` is gone, its logic lives in `VoiceChat` (`ui/components/VoiceNotes.kt`) and still calls the same
`media_voice_*` endpoints with the same permissions (`can_send`, `can_delete`, report). Names that are e-mail
addresses are shown as `@handle` or « Member » (`safeName`). A header button jumps to the conversation during
answering and waiting.

## 4c. Android 2.5.1 (branch `claude/impact-2-5-1` of `impact-challenge-android`)

- System bars: the Between Us hub and journey `LazyColumn`s used `imePadding()` only, so their last items sat under
  the navigation bar (edge-to-edge). They now use `windowInsetsPadding(navigationBars ∪ ime)`. Other full-screen
  routes already pad for the navigation bar; tab screens get `barPadding` from `ImpactRoot`.
- Strings: `tools/i18n/strings_251.py` (ar/fr/en), generated with `python3 tools/i18n/strings.py`.
- Untouched: music catalogue, sound effects, media (photos, voice), DYKM, live and quick challenges.
- Install for testing (the debug build is `com.dehini.defiimpact.debug`, installed next to the store app):
  `adb install -r app-debug.apk`. Never `adb uninstall` the production app. The normal debug APK talks to
  dehini.com, where the 2.5.0 server hides the new menus and the conversation; to try them before deploying, build
  with `-PimpactLocalApi=http://127.0.0.1:8131/impact/` (debug only, loopback only) and run a throw-away local server
  with `adb reverse tcp:8131 tcp:8131` (Android `docs/RELEASE_2.5.1.md` § 5b).
- Status bar: a protection of the real `WindowInsets.statusBars` height (`ImpactRoot`) sits above screens whose
  forest header scrolls away, so cream content no longer slides under the light status-bar icons.
- Tests 2026-12-13: first `f9b74bb` (131 tests); unified conversation `a91b830`: **138** unit / E2E / screenshot
  tests, 0 failures (2 skipped by design), against a local server with `IMPACT_BETWEEN_US=1 IMPACT_MEDIA=1`
  (`tools/e2e/impact-server.sh` gained the `IMPACT_MEDIA` option); `lintRelease` 0 errors, no new warning. Debug
  APK `ImpactChallenge-2.5.1-debug-conversation.apk` (SHA-256 in the Android `docs/RELEASE_2.5.1.md` § 4). Real
  sound and the real status-bar height still need the phone.

## 5. Tests (fake hosting only; never production)

```bash
tests/impact/run.sh /tmp/imp-test
```

```bash
tests/impact/migration.sh /tmp/imp-mig
```

```bash
tests/impact/migration_v16.sh /tmp/imp-m16
```

```bash
python3 tests/impact/migration_v18.py /path/to/php
```

Android, against a throw-away copy of this server (never production):
`IMPACT_BETWEEN_US=1 tools/e2e/impact-server.sh <dehini-com checkout> <work dir> 8131`, then
`IMPACT_E2E_API=http://127.0.0.1:8131/impact/ IMPACT_E2E_DB=<work dir>/impact-data/impact.sqlite ./gradlew
:app:testDebugUnitTest --tests '*E2E*'` (needs `php` on the PATH).

`run.sh` uses ports 8095 and 8105-8113. The Python tests expect a PHP binary with its extensions in `<php dir>/ext`
(Windows layout); on Linux use a small wrapper that drops `-n` and the `extension=` options (see `HANDOFF.md`).
Results on 2026-12-13: see `HANDOFF.md`.

## 6. Open work, in order

1. **Owner validation**: install `ImpactChallenge-2.5.1-debug-conversation.apk` (`adb install -r`) and run the
   checklist of the Android `docs/RELEASE_2.5.1.md` § 5 (text + voice order, mic, pause, delete / report rights,
   header shortcut, status bar, no e-mail, ar/fr/en). Server 2.5.1 is already deployed and media is on.
2. ~~Server deployment~~ done by the owner (PR #111, `033ce21`); nothing new to deploy for the unified conversation.
3. **Release** (owner only): sign 2.5.1 / 11 with the original upload key and publish; merge the Android branch.
   The 2.6.0 work on the PC (`codex/impact-2-6-0-experience`) must be rebased or merged on top by its author.
4. Later: images in the conversation; native push (no provider exists, needs the owner's approval).
