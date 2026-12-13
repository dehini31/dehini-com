## 2026-12-13 - Current phase 2 checkpoint (supersedes earlier phase 2 pending notes)

Both local worktrees remain on codex/impact-2-5-0-sound. No commits, push, merge, signing, production deployment or Play publication in this pass.

- Profile photo: Android system photo picker, center crop and preview, authenticated upload/removal, built-in avatar fallback, server GD re-encoding to strip metadata, consent and block checks; opaque photo key replaces old photo on update. No arbitrary public URL. New photos require social consent.
- Voice notes: Android-only UI for eligible circles (owner enables voice) and registered Between Us pairs, after reveal or completion. No guest pair, single-phone mode, live voice streaming or web voice interface. Record, preview, cancel, send, play, delete and report. Microphone requested only on explicit action. Max 30 seconds, mono 16 kHz PCM WAV; voice storage quota 10 MiB/user and 100 MiB global. Photos have a separate 100 MiB global limit. List newest 50 notes. Music pauses while recording/playing.
- Server: additive schema v17 (profile_photos and voice_notes), private SQLite storage, permission/phase/block/CSRF checks, quotas, idempotent sends, deletion cascades. Admin review for reported media only. Not end-to-end encrypted. IMPACT_MEDIA_ENABLED defaults to false; GD required for photos. Legacy clients receive built-in avatar identifiers. The deployed server has not been changed.
- Local PHP blocker resolved using official checksum-verified PHP 8.5.12 isolated at C:/Users/HP/AppData/Local/Programs/ImpactChallenge-PHP85-Test (no PATH change). PDO SQLite, GD, mbstring, curl, openssl and fileinfo checked.
- Isolated loopback server tests: tests/impact/media_local.py = 53 checks passed, plus password_change.php = 16 checks passed. Restart test server to verify disabled flag. No real user accounts or production data used.
- Android targeted tests: 17 passed, 0 failures/errors/skips (VoiceWavTest 3, AccountPasswordTest 2, JourneySoundTest 4, LinksAndSoundTest 4, MusicTrackTest 3, MusicQuickButtonTest 1). assembleDebug successful, 34,208,124-byte APK: C:/Users/HP/Downloads/ImpactChallenge-2.4.0-media-preview-debug.apk. SHA256 EB30FDE5FF4A1E42DB3170C8B8E6E3186277B312D924490DE682F89F1C72CFC3. Preview version remains 2.4.0-debug / 9. Not installed during this pass.
- Remaining validation: complete regression suite; on real phones test picker, microphone, preview, sending and receiving between two authorized test accounts, denied permission, interruption, offline/retry, removal and moderation. Admin reported-photo preview and concurrency/load not comprehensively tested. Check hosting PHP/GD and database limits, backup and migration rollback plan. Review privacy/retention, microphone permission, Play Data Safety and release declarations before distribution.
- Next: authorized local/staging device test (or explicitly approved server deployment after release checks), then remaining music catalogue/admin; phase 3 live voice chat is still deferred. Do not enable new media on production without explicit authorization. Do not use actual passwords or send recovery emails without user action.

## Earlier account checkpoint (historical)

# Impact Challenge 2.5.0 — Phase 2, account checkpoint

Android: local branch codex/impact-2-5-0-sound in the existing Downloads worktree.
Server: same branch name in the separate local worktree
C:/Users/HP/dehini-projects/impact-2-5-server, based on origin/main 7946bf1.
No production server changes, no push, no merge.

## Confirmed phase 1 checkpoint
- Build nature-preview succeeded, 12 targeted tests passed, all nine audio files in APK.
- Installed and opened on the real Samsung on 13 December at 00:41:14.
- Local selection, volume, silence, natural recordings and their credits completed in code.
- Actual listening and catalogue/admin upload/update remain unvalidated / unimplemented respectively.

## Phase 2 implemented locally
- Account screen offers direct access to the existing social profile editor (handle, built-in avatar, bio), without altering its permissions or consent.
- Existing account display-name and notification preferences remain available.
- POST password_change with authenticated POST, CSRF, current-password verification, rate limiting, bcrypt-safe 8..72 UTF-8 byte validation, hashed storage, conditional update in transaction, reset-token invalidation and revocation of other sessions.
- The calling session stays signed in. Google-only accounts must use the existing verified-email recovery link. Passwords are held only in transient UI state, never persisted.
- New server capability password_change; older servers fall back to existing email recovery. The direct form will not appear against the old production server until the new server is tested and authorized for deployment.
- Added localized FR/AR/EN password form, DTO/repository, 2 targeted Android unit tests and server loopback fixture suite (16 assertions).
- Build/test of account-preview launched; results not yet confirmed at this checkpoint.
- Blocker: no usable PHP CLI on Windows PATH, WSL only docker-desktop and Docker engine unavailable. Server fixture tests not run. Do not deploy before isolated PHP integration tests (including concurrent reset/change, rate limits and regression tests) pass. Do not test with the owner's real password or send recovery mail without their action.

## Remaining scope
1. Secure phone photo picker, crop/preview, actual server upload and deletion; preserve built-in avatars. Strip EXIF and location metadata, re-encode images, validate true MIME and dimensions, enforce access and consent, prevent arbitrary URLs and file paths, clean up on removal/account deletion, respect moderation.
2. Private voice notes, beginning with explicitly authorized conversation/circle contexts. Use system mic permission on demand only; record, cancel, preview, send, play. Limit duration and size; server validates contents, membership, phase/permissions, block/moderation, expiry and ownership on every download. Store outside public_html. No public audio URLs, no recording in background, no auto-play of personal messages. Duck music on playback; keep independent volume. Test two devices, offline/failure, cancellation, deletion and abuse cases before release.
3. Complete music catalogue/admin, previously deferred. Live voice chat remains phase 3, not part of this checkpoint.

No version increment yet: preview remains 2.4.0-debug / 9. No signing or Play release.
