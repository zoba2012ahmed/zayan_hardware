# Architecture and dependency map

## Runtime architecture

Zayan Hardware is an Arabic-first RTL PHP MVC application. The public document root is `public/`; the request path is `public/index.php` → Core bootstrap/router → route table → controller → service/model → PDO database → PHP view/JSON response.

- Routes: `config/routes.php`.
- Core infrastructure: `app/core/` (bootstrap, routing, request/response, CSRF, sessions, logging).
- Controllers: `app/controllers/`.
- Domain services: `app/services/`.
- Persistence: `app/models/` and MySQL/MariaDB.
- Views: `app/views/`; frontend assets: `public/js/` and `public/css/`.
- Private uploads and logs are outside `public/`.

## Post composer

The create flow is a single direct-publish composer:

1. `app/views/issues/create.php` renders the RTL composer: type, device, an auto-growing fault editor with integrated automatically visible first numbered step with a plus action on the last row, and image picker. The regular create heading is brand green and omits eyebrow/subtitle copy.
2. `public/js/post-composer.js` manages type selection, dynamic numbered step inputs, multiple image previews and actions, and the focused crop/back/save-crop dialog.
3. `POST /issues/create` is handled by `IssueController` with authentication, CSRF, rate limiting, server-side validation, and the existing private-media pipeline. Each non-empty line from `steps_text` is converted into one ordered step.
4. `ContentWriteService` coordinates transactional issue creation and attachment persistence.
5. `Issue` persists the post and related discussion/repair lifecycle.

Help Request is the default type and Knowledge Sharing is the second type; Work Showcase is reached separately from the profile “طاولتي” upload action. Help/knowledge posts require one details body; there is no user-facing title field. The legacy title column stores a neutral type label only, and the body is rendered once. Device and ordered steps are optional and visible on entry; images are optional for help/knowledge posts. Work Showcase requires at least one image and allows an optional caption. Workshop entries are excluded from the general feed and appear in the profile “طاولتي” gallery with likes and existing discussion comments. The composer does not save drafts, synchronize state, or record audio. Published-post audio playback remains a compatibility-only read path.

## Database lifecycle

`database/fresh_install.sql` is the only canonical schema source. The numbered incremental SQL directory, managed migration runner/ledger, and browser migration-file viewer are removed. A schema change updates the canonical SQL and disposable-database CI tests; import it only into a newly created empty database.

The CI workflow `.github/workflows/database-migrations.yml` retains its historical filename but tests the canonical fresh-install schema on disposable MySQL/MariaDB services. It does not replay incremental migrations.

## Security boundaries

- Mutations require authentication, CSRF, server-side validation, and rate limiting where appropriate.
- Object ownership and administrator status are checked server-side at the model/service boundary.
- Private media is served only after authorization, canonical path containment, MIME checks, and safe streaming headers.
- Database diagnostics in the admin terminal are read-only (`db status`, `db tables`, `db preflight`). No SQL or migration execution is exposed through HTTP.
- Technical posts, replies, diagnostics, repair outcomes, attachments, edit history, reputation, and audit history retain their physical-delete protections.

## Verification boundaries

Static source maps and GitHub CI do not prove the owner's XAMPP database, local `.env`, filesystem, browser behavior, or deployment. Record those states separately.
## Post details and discussion lifecycle

- GET /issues/{id} → IssueController::show() renders app/views/issues/show.php with Issue::find(), Issue::replies() and Issue::attachments(). The compact view contains the post card, ordered issues.steps_json checks, pinned accepted/manual solution and always-open discussion.
- GET /issues/{id}/edit → IssueController::editForm() → app/views/issues/edit.php. POST /issues/{id}/edit validates owner, CSRF, body and numbered checks, then ContentWriteService::editIssue() and Issue::edit() update the existing body and steps_json field.
- POST /issues/{id}/accept calls Issue::accept() to set accepted_reply_id and status=resolved. POST /issues/{id}/close calls Issue::closeWithResult() to save the exact manual outcome in issue_results and set resolved or closed_unresolved.
- Comment writes use IssueController::reply() → ContentWriteService::createReply() → Issue::addReply(). The issue row is locked and must not be soft-deleted; status no longer blocks follow-up comments after closure. Comment editing/deletion remains author-bound.
- ContentEditorService validates MIME, filename extension and size, stores private attachments through the existing issue attachment pipeline, and renders safe @username profile links from users.username. Comment forms cap selection at one attachment.
- Non-owner reports use Issue::report() and existing security_audit_logs(actor_user_id,target_user_id,action,details_json) records. No mention/report/closure schema addition is needed.
- Frontend behavior: public/js/issue-discussion.js controls owner closure/delete dialogs, visitor copy/report dialogs and required outcome text; public/css/issue-discussion.css provides the compact RTL layout. The shared bottom navigation remains in the application layout and is not modified.


## Comment outcome audit history (2026-12-27)

- The owner-only `POST /issues/{id}/replies/{replyId}/outcome` mutation locks the issue and reply, verifies ownership and stores the old/new outcome in `issue_reply_outcome_history` in the same transaction as the current badge update.
- The history read is constrained by issue owner and is rendered only inside the owner's reply controls. Other members continue to see only the current public outcome badge.
- This is a fresh-install schema addition only; never replay the full schema against an existing database.

## Post details full-workspace extension (2026-12-26)

- The details view now wraps the main issue/discussion in a responsive workspace with a contextual sidebar; below 820px the sidebar moves beneath the main column.
- Post ID copy is client-side convenience only; it does not grant access to the post or attachments.
- Comment outcome writes use `POST /issues/{id}/replies/{replyId}/outcome`. The controller verifies CSRF and the model locks the issue row, confirms the current actor is the issue owner, validates that the reply belongs to that issue, and accepts only success/failed/irrelevant or null.
- `issue_replies.owner_outcome` stores the owner's mutable badge separately from `issues.accepted_reply_id`, so multiple comments can be marked successful while one accepted answer remains unique.
- `issue_status_history` is an append-only member-visible timeline. The model records transitions in the same transaction as accepted-answer resolution/manual closure. Reopening a resolved post sets in_progress but intentionally preserves accepted_reply_id.
- These schema changes are part of `database/fresh_install.sql` only. No incremental migration runner exists; never replay the complete schema against an existing database.


## Post details engagement and live discussion (2026-12-26)

- `issues.views_count` is incremented when the authenticated details page is opened. No per-view identity table exists; the UI exposes only the aggregate.
- `issue_likes` is shared with the existing work-showcase like flow. The post details controller routes regular posts to `Issue::togglePostLike` and preserves the existing work-showcase method for showcase entries.
- `issue_bookmarks` and `issue_followers` use a composite (issue_id, user_id) primary key. New posts insert their owner as a follower; legacy posts are backfilled for the owner on first details view. Followers are unioned into `Issue::participantIds`, so existing notification fan-out includes them for top-level comments and status changes; nested replies explicitly notify followers with a per-reply/per-recipient event identity.
- Discussion pages use bounded LIMIT/OFFSET queries and the reusable `app/views/issues/reply-card.php` partial. `GET /issues/{id}/discussion-page` is authenticated, per-user rate limited, and supports both offsets and an after-ID cursor.
- The browser loads additional pages through IntersectionObserver with a manual fallback. A 10-second polling loop checks for new comments/replies, current status and aggregate engagement counters, pauses while the tab is hidden, and holds new entries behind a click-to-view indicator.
- The app has no general conversation/group messaging routes. The current Share action copies the canonical post URL; internal member/group/conversation delivery remains an explicit follow-up rather than a fabricated messaging implementation.
