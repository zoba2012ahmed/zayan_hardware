# Post details, comments and closure

## Feed post details modal (2026-12-29)

- Clicking the post excerpt or comment count in the community feed opens a native modal dialog. Desktop uses a centered bounded surface; mobile uses a full-screen sheet.
- The modal embeds the existing same-origin /issues/{id} page in an iframe and hides only the outer site header/navigation. This deliberately reuses the complete existing post-details implementation instead of duplicating PHP views, AJAX handlers, CSRF forms, media access, or authorization logic.
- The comment discussion, one-level replies, inline reply editing, fixed emoji/attachment composer, post/reply reactions, owner actions, report flows, sorting/search/pagination, polling, and image viewer continue to execute inside the embedded page. Form redirects remain inside the iframe so the user stays in the popup.
- Close button, Escape and backdrop dismissal close the popup; closing resets the iframe to stop polling/media work. The standalone details route remains available for direct links and non-JavaScript fallback.
- No database/schema or route changes. Browser/runtime acceptance remains pending.


## Comment outcome audit history (2026-12-27)

- `issue_reply_outcome_history` records every actual owner outcome change, including initial assignment and clearing, with issue/reply IDs, owner actor, previous/new enum values and timestamp.
- `Issue::setReplyOutcome()` locks the issue and reply, verifies owner authorization, and commits the history row and current `owner_outcome` update together. A repeated no-op selection does not create an event.
- `Issue::replyOutcomeHistory()` scopes reads to the owning member; the reply card displays the history only in the owner's controls.
- The table is included only in `database/fresh_install.sql`. There is no incremental migration runner; do not execute the complete schema against an existing database.
- Integration assertions cover assignment, change, clear, actor attribution and no-op deduplication. They have not yet been executed.

## Existing schema mapping (discovered from database/fresh_install.sql)

| Concern | Existing table | Existing columns used |
|---|---|---|
| Post body/status | issues | id, user_id, title, content_type, description, measurements, status, accepted_reply_id, steps_json, created_at, updated_at, closed_at, deleted_at |
| Comments/replies | issue_replies | id, issue_id, parent_reply_id, user_id, body, owner_outcome, created_at, updated_at, deleted_at |
| Public status timeline | issue_status_history | issue_id, actor_user_id, old_status, new_status, reason, created_at |
| Post bookmarks | issue_bookmarks | issue_id, user_id, created_at |
| Post followers | issue_followers | issue_id, user_id, created_at |
| Aggregate views | issues.views_count | Integer counter only; no viewer identities stored |
| Post/comment media | issue_attachments | id, issue_id, uploaded_by, file_path, mime_type, file_size, is_inline, created_at (plus existing original/rendered media metadata fields) |
| Accepted solution | issues + issue_replies | issues.accepted_reply_id references issue_replies.id |
| Manual success/failure outcome | issue_results | id, issue_id, submitted_by, was_repaired, final_cause, repair_action, helpful_reply_id, review_status, reviewed_by, reviewed_at, created_at |
| Visitor reports | security_audit_logs | id, actor_user_id, target_user_id, action, details_json, ip_hash, created_at |
| Mention target | users | id, username, display_name |

No dedicated @mentions table exists or is required: plain @username tokens are safely linked to the existing profile route. No report table is required: issue_reported entries are recorded in security_audit_logs.details_json. The full-details extension adds owner_outcome to issue_replies and issue_status_history to the canonical fresh-install schema; no incremental migration runner exists.

## Routes and source files

- Details: GET /issues/{id} → IssueController::show → app/views/issues/show.php.
- Edit: GET /issues/{id}/edit → IssueController::editForm → app/views/issues/edit.php; POST /issues/{id}/edit → IssueController::edit → ContentWriteService::editIssue → Issue::edit.
- Delete: POST /issues/{id}/delete → IssueController::deleteIssue → Issue::deleteIssue (soft delete).
- Accept comment: POST /issues/{id}/accept → IssueController::accept → Issue::accept.
- Manual close: POST /issues/{id}/close → IssueController::close → Issue::closeWithResult.
- Comment create/edit/delete: IssueController::reply/editReply/deleteReply; ContentWriteService::createReply/editReply; Issue::addReply/editReply/deleteReply.
- Media validation/rendering: ContentEditorService, app/views/partials/content-editor.php, public/js/content-editor.js, existing private attachment controller.
- Layout/interactions: public/css/issue-discussion.css and public/js/issue-discussion.js.

## Behavior and security

- Owner-only menu: edit, manual close while open, delete. The model locks the post and validates user_id for every owner mutation.
- Non-owner menu: copy URL and report. Reports require CSRF, rate limiting and a 5–1000 character reason, and are stored as action=issue_reported.
- Accepting a comment sets accepted_reply_id and status=resolved in one transaction. The accepted comment is pinned above the discussion.
- Manual success/failure requires a selected outcome and non-empty outcome_text on client and server. Success stores was_repaired=1 and exact solution text in final_cause, status=resolved. Failure stores was_repaired=0 and exact reason, status=closed_unresolved.
- Issue::addReply locks the issue row and permits comments for any non-deleted status. The comment composer remains visible after resolved/archive.
- A comment or comment edit accepts at most one attachment. The server verifies detected MIME, filename extension, upload error, file size (maximum 8 MiB), and image dimensions using the existing image policy. Files remain in private storage.
- @username text is escaped first, then linked to the matching safe profile URL. All other user text remains HTML-escaped.
- The separate diagnostic update timeline and obsolete add/edit/delete diagnostic endpoints are removed from the post details route/UI. Old diagnostic rows and schema remain untouched for backward compatibility.
- The shared bottom navigation is outside this view and remains unchanged.

## Verification status

- Focused source assertions: 28/28 passed for routes, authorization, closure, comments, attachment limits, MIME/extension/size checks, @mentions, schema reuse and UI removal.
- PHP/JavaScript lint, browser interaction, upload persistence and disposable MySQL/MariaDB integration: not run yet.
- GitHub Actions was not triggered under the repository's documented Actions quota/spending safeguard.
- Branch: feat/post-discussion-closure-20261223; not merged/deployed.


## Full-details extension (2026-12-26)

Branch: feat/post-details-full-experience-20261226, draft stacked PR #34 based on the open post-details PR #33 branch. This is unmerged and not deployed.

### Implemented in this extension
- Desktop details layout now has a main discussion column and contextual sidebar; below 820px the sidebar moves below the main content, and narrow phones use a single sidebar column.
- The post status label uses the agreed Arabic terms: نشط، قيد المتابعة، تم الحل، مغلق.
- Post ID is displayed and can be copied independently of the post URL.
- The owner can set or clear a per-comment outcome badge: success, failed, or irrelevant. Multiple comments may carry success; this does not replace the unique accepted_reply_id best-answer field. The model locks the owning issue and validates ownership at the database write boundary.
- A public status timeline is stored in issue_status_history. Accepting a best answer and manual closure record the previous/new status, actor, timestamp and reason.
- The owner can reopen a resolved post. Reopening sets status to in_progress and retains accepted_reply_id so the previously accepted answer remains part of the historical discussion.
- Top-level comments are numbered independently of replies. Discussion sorting supports newest, oldest, most liked, and best-answer-first; the pinned comment and accepted answer stay above the selected sort. Search filters comment/reply body and member display name/username.
- Comment/reply Like toggles use the existing unique reply_votes relation. Liker names are queried only when the current member is the author of that comment/reply; other members receive counts only.
- One pinned reply is stored on issues.pinned_reply_id. The owner can pin any reply; administrators/moderators can pin an administrative member's reply. Pinning replaces the previous pin.
- Post likes use the existing unique issue_likes relation; bookmarks and followers have their own unique per-member tables. The owner is automatically inserted as a follower. Followers join issue participants for notifications on comments/replies and status changes.
- Post engagement exposes aggregate views, likes, top-level comments and replies, plus the current viewer's like/bookmark/follow state. Views are incremented without storing viewer identities.
- Discussion pages are loaded in bounded batches of 20 via GET /issues/{id}/discussion-page. The first page is server-rendered; later pages use the same reusable reply-card partial and IntersectionObserver with a manual load-more fallback. The client preserves sort/search, offsets and comment numbering, and deduplicates already-rendered IDs.
- A 10-second polling cycle checks for new comments/replies, status changes and aggregate counter changes. Post like/bookmark/follow and comment Like controls use JSON responses to update state without reload, while ordinary form submissions remain available without JavaScript. Reopening changes the accepted answer label to historical while retaining its original reference. It pauses while the tab is hidden. New discussion entries are held behind an indicator and are not inserted or scrolled into view until the member clicks it; no WebSocket infrastructure is present, so this is near-real-time polling rather than push delivery.

### Schema and installation note
The canonical database/fresh_install.sql now includes issue_replies.owner_outcome and issue_status_history. This repository does not have an incremental migration runner. These additions are included only in the fresh-install schema; do not attempt to run the full schema over an existing database. The owner must use the project's separately approved clean local-development install procedure after confirming the exact local database target. No database has been accessed or modified by this branch.

### Still pending
The rest of the agreed full workspace remains in the active task POST-DETAILS-FULL-001: AJAX pagination/search, internal community share delivery, internal community share delivery, mention autocomplete and deduplicated notifications,  full edit/delete/appeal workflows, best-answer history edge cases, mixed media lightbox and primary-image behavior, and full sidebar related-post/profile/statistics content. These must be implemented and verified in focused slices; do not infer them from the current layout work.

### Verification
Focused source-contract checks are planned for owner-only outcomes, status history/reopen, route CSRF, schema declarations and responsive layout. PHP lint, JavaScript syntax, disposable database integration, browser/mobile runtime and local XAMPP acceptance are not yet claimed.


## Icon-first interaction refresh (2026-12-29)

- Compact action controls on post details, engagement, discussion, replies, image viewer and dialogs use consistent inline SVG icons instead of visible action words.
- Each icon-only action retains a localized Arabic accessible name and native title tooltip. Dynamic AJAX state changes update `aria-label` and `title` rather than replacing icon markup.
- Engagement metrics retain visible counts with recognizable icons; descriptive metric names remain available to assistive technology.
- Copy feedback is announced in a polite live region. Infinite-scroll retry and new-discussion indicators retain their icon while updating accessible names.
- CSS adds consistent 40px+ targets, visible keyboard focus, semantic active/disabled states, compact RTL action rows and reduced-motion handling.
- Existing route/form/CSRF/data-hook contracts and server-side authorization are unchanged. No schema changes.
- PHP lint, JavaScript syntax, and local desktop/mobile browser acceptance remain pending.


## Social-feed interaction polish and inline reply editing (2026-12-29)

- Post, engagement and reply cards use a consistent social-feed visual rhythm, subtle card separation, and touch-friendly action rows while preserving the product's technical context and RTL design system.
- Editing an authored comment/reply is performed in place: the rendered body is hidden and the content editor appears at that same location. The check icon submits to the existing edit route; the X icon cancels and restores the rendered body.
- The existing content-editor partial remains in use, including its attachment selection/token behavior. The edit form still posts to `POST /issues/{id}/replies/{replyId}/edit` with the existing CSRF field. Controller/model ownership, status and validation checks are unchanged.
- Delegated click handling means controls also work on cards inserted by the existing discussion pagination and polling flows.
- The main post's structured edit workflow remains separate in this slice because it includes technical fields and media management.
- PHP/JS lint, source regression checks and browser/mobile acceptance are pending.


## Fixed comment/reply composer toolbar (2026-12-29)

- Compact editors used by the post-detail comment composer, reply composer, and inline reply editor use an SVG smile button for emoji selection and an SVG paperclip button for attachments.
- Emoji insertion uses the current caret/selection and the picker closes on outside click or Escape. The toggle exposes its expanded state to assistive technology.
- Compact textareas have a fixed height and `resize:none`; overflow scrolls inside the field rather than expanding it or exposing the browser resize grip.
- The native file field is visually hidden in compact mode and opened from the paperclip button. Existing preview, remove, token, and upload-limit behavior remains in place.
- Runtime lint and desktop/mobile browser acceptance remain pending.
