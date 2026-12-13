# Impact Challenge — development handover

Short, current reference for whoever continues Impact Challenge (server + web here, Android app in
`dehini31/impact-challenge-android`). Read `AGENTS.md` and `HANDOFF.md` first; this file is the Impact-specific
map. Last update: 2026-12-13 (Claude Code, 2.5.1). Mark anything you have not checked yourself as *(unverified)*.

## 1. Versions and branches

| | Server / web (`dehini-com`) | Android (`impact-challenge-android`) |
|---|---|---|
| Production | `main` `6e33a23` = 2.5.0 (PR #110), schema v17, media flag **off** (verified read-only 2026-12-13) | 2.5.0 / versionCode 10 built and signed by the owner *(unverified here)* |
| In progress | `claude/impact-2-5-1` (from `6e33a23`): soft deletion, schema v18 | 2.5.1 / versionCode 11: **blocked** — 2.5.0 source not on GitHub |
| Last on GitHub | — | `main` `d920235` = 2.4.0 / 9; `a7d3715` = 2.2.2 language fix (older) |

Rollback reference for 2.5.1: code `6e33a23` + the SQLite backup taken before merging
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
   completed, and sending only after the current station is revealed or the journey is over (no hidden answer
   leaks).
4. The Android half of the chain (DTO `voiceNotes`, cached user refresh after login, header, UI conditions) could
   not be checked: the 2.5.0 source is only on the owner's PC.

## 4. Deletion and hiding (2.5.1, server done)

Owner deletes for everyone (`circle_delete`, `play_delete`, `duo_delete`); members leave (`circle_leave`,
`play_leave`, `duo_cancel`) or hide a closed item from their own history (`play_hide_game`, `duo_hide`, `409 active`
otherwise). Soft deletion: `deleted` timestamp on `circles` / `games` / `duo_sessions`, `user_hidden` table;
`circle_row`, `game_row`, `game_by_code`, `duo_find` skip deleted rows, so every path (lists, direct links,
messages, voice notes) answers 404. Cards carry `can_delete` / `can_hide`. Contract table:
`docs/impact-2.5.1-deploiement.md`. Web: buttons in `go.php`. Android: menus still to add (blocked).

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

`run.sh` uses ports 8095 and 8105-8113. The Python tests expect a PHP binary with its extensions in `<php dir>/ext`
(Windows layout); on Linux use a small wrapper that drops `-n` and the `extension=` options (see `HANDOFF.md`).
Results on 2026-12-13: see `HANDOFF.md`.

## 6. Open work, in order (owner's 2.5.1 priorities)

1. **P0 Android** (blocked): push the 2.5.0 source (`git push -u origin codex/impact-2-5-0-sound` from the local
   Android folder), then: delete / leave / hide menus with confirmation (use `can_delete` / `can_hide`), system-bar
   and keyboard insets (edge-to-edge, `imePadding`), RTL, ar/fr/en strings via `tools/i18n`, versionCode 11, debug
   build installed with `adb install -r` (keeps data; never uninstall the production app).
2. **P1 Between Us conversation** (text, image, voice; before, during and after answering; never reveals answers;
   no effect on progression): needs a new additive `duo_msgs` table and actions, plus relaxing the voice gate to
   the conversation channel only. Not started — P0 must be validated first.
3. **P2** presence and notifications reuse `duo_ping` and the notification centre. There is **no native push
   provider**: adding one (e.g. FCM) needs the owner's approval.
