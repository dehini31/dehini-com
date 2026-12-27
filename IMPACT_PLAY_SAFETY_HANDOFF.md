# Impact Challenge - technical and safety handoff (2026-12-27)

Branch: codex/impact-play-compliance-20261227, based on b73b41d. No production deployment, merge or Play submission.

## Changes
- Schema v21: atomic migration of legacy per-thread blocks to account-wide blocks; hashed device-scoped guest blocks; guest reports use the existing moderation queue with a nullable reporter. Existing messages, stories and reports are preserved.
- Global block applied to feed, picks, question stories, reactions, direct messages and Between Us; guests' blocks follow them when signing in. Unblock ownership is enforced on existing DM actions.
- story_block and story_report_author resolve the account from a published story. Block acknowledgement includes no sibling story IDs or account ID. story_visibility validates at most 250 caller-supplied cached IDs, reporting only unavailable IDs (blocked, unpublished or nonexistent are indistinguishable). story_safety capability accompanies feed/picks/stories for current Android device-header requests.
- duo_partner_block/report resolve the session's other account on the server, check participation/protocol/CSRF, limit abuse and use the existing moderation queue. duo_msgs advertises partner_safety. A simultaneous block is checked atomically when inserting messages. Voice access continues to use existing block/consent/age safeguards.
- No new games, navigation design, new media permissions or production config changes.

## Actual local verification (throw-away loopback databases, synthetic accounts)
- Final story/block/cache/privacy regression: 37/37.
- Media + duo text/voice/report/block regression: 100/100, password/session checks: 17/17 (before the final story-only privacy adjustment).
- Populated schema v20 -> v21 migration: 9/9, including preservation of messages, stories, reports and foreign keys; guest block cleanup tested.
- Previous report / account deletion / delete-chat suites: 7/7, 7/7, 76/76.
- PHP syntax and git diff --check passed.
- Android candidate build and targeted E2E are separate; do not infer those results from backend tests. No real production accounts used, no production load test in this change.

## Deployment gate
Back up the actual production DB and verify restore rights and compatibility before an approved staging/production upgrade. Deploy backend and Android in coordinated order; Android checks capabilities before exposing new actions. Verify moderator handling and end-to-end two-device flow on staging. Do not merge to main (auto deploy) or submit Google Play without explicit approval.
