# Post details, comments and closure

## Existing schema mapping (discovered from database/fresh_install.sql)

| Concern | Existing table | Existing columns used |
|---|---|---|
| Post body/status | issues | id, user_id, title, content_type, description, measurements, status, accepted_reply_id, steps_json, created_at, updated_at, closed_at, deleted_at |
| Comments/replies | issue_replies | id, issue_id, parent_reply_id, user_id, body, created_at, updated_at, deleted_at |
| Post/comment media | issue_attachments | id, issue_id, uploaded_by, file_path, mime_type, file_size, is_inline, created_at (plus existing original/rendered media metadata fields) |
| Accepted solution | issues + issue_replies | issues.accepted_reply_id references issue_replies.id |
| Manual success/failure outcome | issue_results | id, issue_id, submitted_by, was_repaired, final_cause, repair_action, helpful_reply_id, review_status, reviewed_by, reviewed_at, created_at |
| Visitor reports | security_audit_logs | id, actor_user_id, target_user_id, action, details_json, ip_hash, created_at |
| Mention target | users | id, username, display_name |

No dedicated @mentions table exists or is required: plain @username tokens are safely linked to the existing profile route. No report table is required: issue_reported entries are recorded in security_audit_logs.details_json. No new column or table is required, so no SQL migration is produced.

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
