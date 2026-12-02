# Studioma — security and permission model

How access is decided today (verified in code on 2026-12-01) and the checklist every evolution module follows. Related:
`docs/DECISIONS.md` (S1–S41), `docs/studioma-mcp-tools.md`, `docs/billing.md`, README « Studioma › Confidentialité ».

## 1. Principles in force

- **Every check is on the server** (`lib/access.php`, `lib/share.php`, `lib/billing.php`); the UI only hides what a role
  cannot do. Unknown or inaccessible objects answer **404 « doesn't exist or you don't have access »** (no existence
  leak); a known object without the capability answers **403**.
- One API for everything: the app, guest links and MCP call the same `api_*` functions.
- Prepared statements only (`q/row/rows/val/insert`), user text cleaned (`str_clean`, `rich_clean`, `url_clean`),
  rendered through the escaping `html` template; strict Content-Security-Policy without inline scripts
  (`studioma/.htaccess`, mirrored in `tests/studioma/router.php`).
- Secrets only in `studioma/config.php` on the server (git-ignored, denied by `.htaccess`) or files in
  `~/studioma-data/` outside the web root. **`config.php` must start with `<?php`** (otherwise its text is printed in
  every reply — incident 2026-11-23). Never keep copies of it under `public_html`.

## 2. Roles and capabilities

`ROLES` (`lib/access.php`): viewer 1 < client 2 < collaborator 3 < creator 4 < manager 5 < owner 6.

| Capability | Who |
|---|---|
| `view` | everyone with a role |
| `comment` | client and above |
| `approve` | client, manager, owner (designated approver) |
| `work` | collaborator and above (collaborator: only cards assigned to them or that they created/joined — `cardedit`) |
| `edit` | creator and above |
| `manage` | manager and above (members, levels, columns, sharing) |
| `own` | owner (delete project, ownership) |

Role resolution: **Studio role = max(project role, Studio membership role)**; company admins are at least `manager` on
the company's projects; a member beyond the plan's seats is capped to **viewer** (`seat_cap`). A member of only some
Studios sees the project name and those Studios (`limited`), nothing else.

## 3. Tenant and data isolation

- The **account that owns a project** (`projects.owner_uid`) is the billing account; plan limits and features are
  checked against it for every action inside its projects (`need_*`, `plan_has`).
- Loaders `load_project`, `load_studio`, `load_card` resolve the object **and** the role in one step; endpoints never
  trust ids from the client without them. Listing queries join on membership.
- Private Studio content (cards, comments, files, history) never appears in feeds, search, public pages or admin lists
  (admin sees Studio names and counts — decision S19, not card content or messages).
- Publishing (Share & publish) copies only what the author chose; the card itself is never exposed (S25–S27).

## 4. Guests (share links)

- Share links per Studio or per **card** (`shares.card_id`); kinds `public` (view-only) and `private` (guests added by
  email, verified with a 6-digit code: 15 min, 5 tries).
- Guest roles map to member capabilities: viewer → viewer, commenter → client, editor → creator, **inside the link's
  scope only** (`guest_load_studio`, `guest_load_card`); guests never reach projects, other Studios or other cards.
- Links are revocable and regenerable; guest sessions are separate from accounts; actions are logged (`share_log`).

## 5. Files

- Stored outside the web root; served only by `api.php?action=file&t=<random token>` after `file_readable()`: public
  files, the uploader, Studio members with a role, or a guest within the link's scope; otherwise **404**.
- Upload checks: size (`STM_MAX_UPLOAD_MB` and PHP limits), MIME by content (`finfo`), images re-encoded (GD).

## 6. AI access (MCP / OAuth)

- OAuth 2.1 (dynamic client registration, discovery) or personal AI tokens; tokens stored hashed; one scope
  `studioma` = the user's own rights, never more. Revocable in `#/settings/ai`.
- Tools reuse `api_*` (same permissions, validation, plan limits); 300 calls / 10 min per user.
- Gaps (module M5): no server-side confirmation for public/destructive actions, no read-only scope
  (`docs/studioma-mcp-tools.md` G1, G2).

## 7. Other entry points

| Entry | Protection |
|---|---|
| `api.php` writes | session + `X-CSRF` + `X-Requested-With`, rate limits (`rate()`), terms accepted |
| Admin (`studioma/admin/`, `admin_*`) | the site's `/admin` session and its CSRF token; actions logged in `admin_log` |
| `p.php` public pages | read-only, only content the owner made public (passport on, achievement visibility, open opportunities) |
| `paypal-webhook.php` | signature verified by PayPal (`verify-webhook-signature`), idempotent events |
| `cron.php` | CLI only (404 over HTTP), single-instance lock |
| `unsubscribe.php` | signed one-click link |

## 7 bis. View preferences (module 01, Simple / Advanced Mode)

- `studio_view_save` (any member with `view`, never a guest — not in `GUEST_ROUTES`) writes only the caller's row in
  `studio_views`: no card, Studio setting, event or `rev` changes, nothing visible to other members.
- `studio_simple_save` (`manage`, owner/manager) changes only `cols.stage` of columns **of that Studio** (a foreign
  column id → 409, nothing written) and `studios.view_mode`; enum-validated; logged; cards never move.
- Simple Mode moves cards only through `card_move` / `card_handoff`: same `cardedit` rule for collaborators, same
  handoffs and approval cancellation. Hints (suggested stages) are sent to managers only. Tests: `tests/studioma/modes.js`.

## 7 ter. Smart Card and idea inbox (module 02)

- `card_actions` (lib/cardflow.php) only **advises**: it offers an action only when the server would accept it for this
  person (cardedit rule, designated approver or owner, plan feature `approvals`, eligible approvers), and every action
  runs through the existing endpoints with their checks. It adds no server gate; guests get no actions except deciding
  an approval addressed to them. Computed from preloaded data on the board, never for guests.
- New card fields `script` (rich_clean), `caption`, `direction` (str_clean, length-capped) follow the `cardedit` rule of
  `card_save`; guests see them exactly like `body` (card-link guests: same scope).
- `ideas` is private to its author: every endpoint loads `WHERE id = ? AND uid = ?` (another account → 404); nothing
  from it reaches boards, workspace, My work, admin or MCP. `idea_file` needs `work` on the target Studio and creates the
  card through `api_card_create` (plan limit, permissions); on refusal the idea stays. Rate limit 120 new ideas / hour,
  500 per account. Tests: `tests/studioma/cards.js`.

## 7 quater. Templates (module 03 = program M6)

- **Personal templates** are private to their owner: every endpoint loads `WHERE id = ? AND owner_uid = ? AND scope =
  'personal'` (`own_template`; another account → 404 for read, apply, approve, edit, delete, preview). No listing or
  page exposes another account's templates; `community` is a reserved scope with no endpoint.
- **Apply** (`template_apply`) needs `manage` on the target project (`load_project`) or creates a new project through
  `api_project_save` (plan check); the Studio is created by `studio_create` (Studio slot) and example cards by
  `api_card_create` / `api_card_save` / `api_check_save` (same permissions, monthly card limit) — one transaction, so a
  refusal (402/403) leaves nothing behind. Rate limit 30 creations / hour. `request_id` (8–64 chars, required from MCP)
  is stored per account in `template_runs`: a retry returns the same Studio; another account's id is never matched.
- **Definitions are untrusted input** (user or AI): `template_validate` checks types before cleaning, caps size (64 KB,
  8 levels, 12 columns, 40 example cards, 20 checklist items, 6 params, 366 days), ignores unknown fields (a definition
  cannot select a code path such as `builtin`), and every stored definition is validated again before use. Texts are
  stored as text and escaped on display; briefs become `<p>` of escaped text, then `rich_clean`.
- **Approval gate for AI**: MCP writes are drafts (`save_template_draft`, `save_studio_as_template`); `apply_template`
  accepts only official templates or a personal version approved in the app (`status = ready` and
  `approved_version = version`); any later change creates a new version that must be approved again; an assistant
  never changes an approved template (its version becomes a new draft).
- **Save a Studio as template** needs `manage` on the Studio and copies structure only — never the Studio name or
  description, card texts, scripts, captions, comments, files, links, tags, people, dates, metrics or approvals.
  Example card titles, types and checklists only by the **project owner** (`own`), since they outlive a manager's access.
- Example cards (`cards.sample`) earn no Journey XP until edited; duplicating one keeps the flag. Deleting an account
  deletes its templates and `template_runs`. Tests: `tests/studioma/templates.js`.

## 7 quinquies. Guided onboarding (module 04 = program M8)

- One `onboarding` row per account, read and written only for the signed-in account (`WHERE uid = ?`); no endpoint
  takes another account's id. Guests and share links cannot reach these routes (not in `GUEST_ROUTES`).
- Creation goes through `api_template_apply` → `api_project_save` / `studio_create`: same permission checks (a
  `company_id` needs company admin rights), same plan limits, one transaction (402/403 leave nothing). Rate limit of
  `template_apply` (30 / hour). Only official template refs are accepted; goal and category are enum-checked.
- Idempotency: the onboarding creation id is drawn once when the row is inserted (`INSERT OR IGNORE`, then re-read inside
  the `BEGIN IMMEDIATE` transaction), so parallel or retried requests create one project; the wizard (`#/setup`) needs a
  client id (8–64 chars) per run.
- Writes need the accepted terms of use like every POST (`TERMS_FREE` unchanged); the app sends nothing before.
- First actions are computed server-side and limited to what the server accepts (plan feature `approvals`; an approval
  link only when someone can approve, otherwise Share). `onboarding_finish` refuses any other action key.
- Metrics: only keys (goal, category, template, first action) and timestamps; the typed name (`draft`) exists only until
  the workspace is created; the admin funnel returns counts. No new third-party tracker. Tests:
  `tests/studioma/onboarding.js`.

## 8. Checklist for every new endpoint, tool or page (evolution modules)

1. Load objects through `load_project` / `load_studio` / `load_card` (or a new loader built the same way) with the
   **minimum capability**; test a direct request with another account's id (expect 404/403).
2. Check plan entitlements on the **owner account** (`need_feature`, `need_*_slot`) when the feature is paid.
3. Guests: decide explicitly whether the feature is reachable through a share link; test it.
4. MCP: same function as the app; annotations honest; sensitive actions confirmable (after M5).
5. Validate and clean every input (length, enum, ids, URLs); never echo raw HTML.
6. Public or shared output (reports, templates, profiles): list exactly which fields are exposed; no private comments,
   internal ids of other users, emails or files unless the owner chose them; links revocable.
7. Performance: paginate lists, index new query paths, no per-item requests.
8. Add tests for success, refusal and isolation; update this document if the model changes.
