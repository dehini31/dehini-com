# Studioma — MCP tools inventory

The MCP server lets a user's own AI assistant (Claude, ChatGPT, others) work in Studioma on the user's behalf. Code:
`studioma/mcp.php` (HTTP entry, JSON-RPC), `studioma/lib/mcp.php` (tools), `studioma/lib/oauth.php` (OAuth 2.1 with
dynamic client registration, discovery under `/.well-known/`), personal AI tokens and grants (`ai_tokens`,
`ai_grants`), user page `#/settings/ai` (`assets/ai.js`). README « Studioma › 4 ».

Inventory generated from the code on 2026-12-02 (`mcp_tools()`, 51 tools, of which 7 for templates). « Kind » comes from the tool annotations:
*read* (readOnlyHint), *write*, *destructive* (destructiveHint), *external/public* (openWorldHint: visible to other
people or sends something). « Reuses » lists the application API functions the tool calls — the same permission checks,
validation and plan limits as the app (principle: no separate business logic for AI).

| Tool | Title | Kind | Reuses |
|---|---|---|---|
| `search` | Search Studioma | read | — |
| `fetch` | Fetch an item | read | `api_project_get` |
| `list_projects` | List projects and Studios | read | — |
| `get_studio` | Open a Studio | read | — |
| `get_card` | Read a card | read | `api_card_get` |
| `my_work` | My work | read | `api_mywork` |
| `studio_activity` | Studio activity | read | `api_studio_activity` |
| `studio_insights` | Studio insights | read | `api_studio_stats` |
| `create_project` | Create a project | write | `api_project_save` |
| `create_studio` | Create a Studio | write | `api_studio_create` |
| `create_card` | Create a card | write | `api_card_create`, `api_card_save` |
| `update_card` | Update a card | write | `api_card_save` |
| `move_card` | Move a card | write | `api_card_move` |
| `add_comment` | Comment on a card | write | `api_comment_add` |
| `add_checklist_items` | Add checklist items | write | `api_check_save` |
| `check_item` | Tick a checklist item | write | `api_check_save` |
| `request_approval` | Request approval | write | `api_approval_request` |
| `archive_card` | Archive a card | destructive | `api_card_archive` |
| `create_level` | Add a level | write | `api_level_save` |
| `create_column` | Add a column | write | `api_column_save` |
| `set_handoff` | Configure a handoff | write | `api_level_save` |
| `invite_member` | Invite someone | external/public | `api_invite_create` |
| `get_project` | Open a project | read | `api_project_get` |
| `update_project` | Edit a project | write | `api_project_save` |
| `archive_project` | Archive a project | destructive | `api_project_archive` |
| `update_studio` | Edit a Studio | write | `api_studio_save` |
| `archive_studio` | Archive a Studio | destructive | `api_studio_archive` |
| `list_templates` | List templates | read | `api_templates` |
| `get_template` | Read a template | read | `api_template_get` |
| `validate_template` | Check a template definition | read | `api_template_validate` |
| `preview_template` | Preview a template | read | `api_template_preview` |
| `save_template_draft` | Save a template draft | write | `api_template_save` |
| `apply_template` | Create a Studio from a template | write | `api_template_apply` |
| `save_studio_as_template` | Save a Studio as a template | write | `api_studio_template_save` |
| `list_case_studies` | My case studies | read | — |
| `save_case_study` | Write a case study | external/public | `api_portfolio_save` |
| `case_study_from_studio` | Case study from published cards | write | `api_portfolio_from_studio` |
| `request_results_confirmation` | Ask a client to confirm results | external/public | `api_portfolio_confirm_ask` |
| `list_posts` | Read posts | read | `api_feed` |
| `create_post` | Publish a post | external/public | `api_post_create` |
| `comment_on_post` | Comment on a post | external/public | `api_post_comment` |
| `search_people` | Find people and companies | read | `api_search` |
| `list_conversations` | My conversations | read | `api_threads` |
| `read_conversation` | Read a conversation | write | `api_thread` |
| `send_message` | Send a private message | external/public | `api_message_send` |
| `get_company` | Company page | read | `api_company_get` |
| `save_company` | Create or edit a company page | external/public | `api_company_save` |
| `manage_company_team` | Manage a company team | write | `api_company_member` |
| `save_opportunity` | Publish or edit an opportunity | external/public | `api_opp_save` |
| `get_opportunity` | Read an opportunity | read | `api_opp_get` |
| `update_application` | Answer an application | external/public | `api_opp_application` |

Tools without a listed `api_*` function (`search`, `list_projects`, `get_studio`, `list_case_studies`) read through
the same access helpers (`lib/access.php`: project and Studio role of the user) rather than an endpoint; module M5 must
re-verify them against direct-ID access.

## Current rules and limits

- Authentication: OAuth access token or personal AI token; **one scope** (`studioma`) = everything the user can do in
  the app. Revocable per assistant in `#/settings/ai`.
- Rate limit: 300 tool calls per 10 minutes per user (`rate('mcp_call', …)`).
- Plan limits and roles apply exactly as in the app (tests: `tests/studioma/mcp.js`, 155 checks; `billing.js` checks
  a plan limit through MCP).
- Text written by an assistant is untrusted input: Markdown is converted by `md_to_html()` and cleaned by
  `rich_clean()` like any user input.
- Sensitive actions (public posts, messages, company pages, applications, invitations, archiving) are marked in the
  annotations and their descriptions ask the assistant to confirm with the person first — **this is not enforced by
  the server** (gap G1).
- No MCP `prompts`; `resources/list` is empty.

## Gaps (to fill inside the module that owns the domain)

| # | Gap | Owner module |
|---|---|---|
| G1 | Server-side confirmation for public, destructive and permission-changing actions (pending action the user approves in Studioma) | M5 |
| G2 | Read-only scope (an assistant that can read but not change anything) | M5 |
| G3 | Automation rules (create, list, pause, run log) | M5 |
| G4 | Share & publish: publish a card as achievement/opportunity, proposals (today `save_opportunity` writes the **old** `opps` system, while Home and public pages use `pubs`) | M3 (consolidation), M4 |
| G5 | Creator Journey / reputation: read achievements, evidence, next steps | M4 |
| G6 | ~~Templates: list, preview, propose (AI-generated, user confirms), apply~~ — **done** in Module 03 (2026-12-02), see below | M6 |
| G7 | Reports: `get_report` (structured data for an AI-written summary) | M7 |
| G8 | Approvals: **decide** (only `request_approval` exists), list pending approvals | M2 |
| G9 | Calendar queries (by publication or due date), notifications list | M2 / M5 |
| G10 | Attachments: add a file by URL (size/MIME checks of `lib/files.php`) | M2 |
| G11 | Guest/share links: list, create, revoke (sensitive: exposes work outside the team) | M5 (with G1) |
| G12 | MCP `prompts` for ready-made workflows (weekly report, plan a month of content, prepare a client approval round) | M5, M7 |

Module 01 (Simple / Advanced Mode, 2026-12-02) adds **no MCP tool**: the mode is a personal presentation choice of
the app, `get_board` output is unchanged (`mcp_board` maps fields explicitly), and assistants keep moving cards with
`move_card` (same `card_move`). Setting a Studio's simple stages from an assistant is not exposed (configuration;
candidate for M5 with confirmation G1).

Module 02 (Smart Card, 2026-12-02) adds **no MCP tool** either: `create_card` and `update_card` accept `script`
(Markdown), `caption`, `creative_direction` and the content types `post` and `task`; `get_card` returns them plus
`next_actions` (the same advisory rule as the app, `lib/cardflow.php`); `create_card` without a column lands where new
ideas land (`studio_idea_col`; unchanged for unmapped Studios and the templates). The private idea inbox is not exposed.

Module 03 (Smart Template System, program M6, 2026-12-02) adds **seven tools**, all calling the app's functions in
`lib/templates.php` (same validation, permissions and plan limits):

| Tool | Kind | Reuses | Rule |
|---|---|---|---|
| `list_templates` | read | `api_templates` | official templates + the person's own, with status (draft / ready); never another account's |
| `get_template` | read | `api_template_get` | full definition (schema 1) — a starting point for a new definition |
| `validate_template` | read | `api_template_validate` | checks a definition written by the assistant: errors with paths, warnings, normalized definition; never an error of the server |
| `preview_template` | read | `api_template_preview` | the Studio a template or definition would create (levels, columns, handoffs, example cards with dates) and plan warnings; writes nothing |
| `save_template_draft` | write | `api_template_save` | always a **draft** (source `ai`); updates a draft in place; an **approved template is never changed** — the assistant's version becomes a new draft |
| `apply_template` | write | `api_template_apply` | official templates or versions **approved in the app** only; `request_id` **required** (a retry returns the Studio already created); project managers only; plan limits as in the app |
| `save_studio_as_template` | write | `api_studio_template_save` | structure only, as a draft to approve; `include_examples` (card titles, types, checklists) for project owners only; never texts, comments, files, people, dates or approvals |

Flow: the assistant writes a definition → `validate_template` / `preview_template` → `save_template_draft` → the person
reviews and approves it in `#/templates` (link `review_url`) → `apply_template`. Studioma has no built-in LLM.
Tests: `tests/studioma/templates.js` § 12.

Module 04 (guided onboarding, program M8, 2026-12-02) adds **no MCP tool**: onboarding is a first-run screen of the
app; assistants already create projects and Studios with `create_project` / `apply_template`. Studioma stays fully usable
without connecting any assistant (the AI tip is optional and shown only after first real work).

## Rules for new tools

1. Call the existing `api_*` function (or the shared service it uses); never duplicate business logic in `lib/mcp.php`.
2. Annotate honestly (read / write / destructive / openWorld) and describe when to ask the person first.
3. Return compact, stable JSON (ids, names, states); never secrets, tokens or other people's private data.
4. Add the tool to `tests/studioma/mcp.js` (success, permission refusal, plan limit where relevant) and regenerate
   the table above.
