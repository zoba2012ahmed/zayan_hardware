# POST Route Security Matrix

This matrix is generated from `config/routes.php` at the Phase 2 security review. Every declared POST route must pass the automated `tests/php/post-route-csrf-policy.php` check.

## Enforcement rules

- Router routes are private by default. Only `postPublic()` is guest-accessible.
- The public POST allow-list is deliberately limited to `/login` and `/register`.
- Every POST handler must call `Csrf::verify()`, or explicitly delegate to a same-controller handler that does.
- Authentication is not a substitute for object authorization. Content, personal-help, admin, and private-media operations must still validate ownership, participant status, state transitions, and model/service invariants at the write boundary. Draft endpoints are no longer registered.
- The static test establishes CSRF coverage and public-route allow-list only. It does not prove all authorization rules; the focused database integration tests and manual review remain necessary.

## Media access policy

- `GET /attachments/{id}` is a public router entry only so workshop portfolio images can load on public profiles. Guests may receive only image attachments whose parent issue has `content_type = 'work_showcase'`; other media requires an authenticated issue participant or moderator/admin. File delivery still validates canonical private-storage containment and detected MIME type.

## Current route inventory

| Method | Route | Handler | Access | CSRF |
|---|---|---|---|---|
| POST | `/settings/help-availability` | `PageController::saveHelpAvailability()` | Authenticated (Router default) | Direct or delegate checked by CI |
| POST | `/issues/create` | `IssueController::create()` | Authenticated (Router default) | CSRF + per-user rate limit + body/type/steps validation + image MIME/size/dimension validation + transactional private storage |
| POST | `/devices/suggestions` | `DeviceCatalogController::suggest()` | Authenticated (Router default) | Direct or delegate checked by CI |
| POST | `/admin/device-model-suggestions/{id}` | `DeviceCatalogController::moderate()` | Authenticated (Router default) | Direct or delegate checked by CI |
| POST | `/issues/{id}/reply` | `IssueController::reply()` | Authenticated; owner and visitors; open/resolved/archived | CSRF + rate limit + one attachment + MIME/extension/size validation |
| POST | `/issues/{id}/replies/{replyId}/edit` | `IssueController::editReply()` | Reply author only | CSRF + one attachment + server validation |
| POST | `/issues/{id}/replies/{replyId}/delete` | `IssueController::deleteReply()` | Authenticated (Router default) | Direct or delegate checked by CI |
| POST | `/issues/{id}/edit` | `IssueController::edit()` | Owner only (model-enforced) | CSRF + body/check validation + rate limit |
| POST | `/issues/{id}/delete` | `IssueController::deleteIssue()` | Post owner only | CSRF + soft-delete owner check |
| POST | `/issues/{id}/vote` | `IssueController::vote()` | Authenticated; cannot vote own reply | CSRF + rate limit + reply ownership validation |
| POST | `/issues/{id}/report` | `IssueController::report()` | Authenticated non-owner | CSRF + rate limit + reason validation; stored in security_audit_logs.details_json |
| GET | `/issues/{id}/discussion-page` | `IssueController::discussionPage()` | Authenticated (Router default) | Per-user rate limit, bounded integer offset/page size, issue visibility check, server-rendered escaped partial |
| POST | `/issues/{id}/like` | `IssueController::togglePostLike()` | Authenticated (Router default) | CSRF + per-user rate limit + post-owner self-like rejection + unique per-user like; preserves workshop behavior |
| POST | `/issues/{id}/accept` | `IssueController::accept()` | Post owner only | CSRF + owner/reply relationship checked in model; sets resolved and accepted_reply_id |
| POST | `/issues/{id}/close` | `IssueController::close()` | Post owner only | CSRF + mandatory outcome/text validation + model ownership/state lock |
| POST | `/issues/{id}/pin` | `IssueController::pinReply()` | Post owner or admin/moderator | CSRF + locked issue ownership/role check; admins/moderators may pin only an administrative reply |
| POST | `/issues/{id}/bookmark` | `IssueController::toggleBookmark()` | Authenticated (Router default) | CSRF + per-user rate limit + locked issue existence + unique per-user bookmark |
| POST | `/issues/{id}/follow` | `IssueController::toggleFollow()` | Authenticated (Router default) | CSRF + per-user rate limit + locked issue existence; owner is automatically retained as follower |
| POST | `/issues/{id}/reopen` | `IssueController::reopen()` | Post owner only | CSRF + owner row lock + resolved-state transition + status history |
| POST | `/issues/{id}/replies/{replyId}/outcome` | `IssueController::setReplyOutcome()` | Post owner only | CSRF + issue-owner lock + reply membership + enum validation |
| POST | `/notifications/read-all` | `NotificationController::readAll()` | Authenticated (Router default) | Direct or delegate checked by CI |
| POST | `/notifications/{id}/open` | `NotificationController::open()` | Authenticated (Router default) | Direct or delegate checked by CI |
| POST | `/push/subscribe` | `PushController::subscribe()` | Authenticated (Router default) | Direct or delegate checked by CI |
| POST | `/push/unsubscribe` | `PushController::unsubscribe()` | Authenticated (Router default) | Direct or delegate checked by CI |
| POST | `/login` | `AuthController::login()` | Guest allow-listed | Direct or delegate checked by CI |
| POST | `/register` | `AuthController::register()` | Guest allow-listed | Direct or delegate checked by CI |
| POST | `/logout` | `AuthController::logout()` | Authenticated (Router default) | Direct or delegate checked by CI |
| POST | `/account/deletion-request` | `AccountController::requestDeletion()` | Authenticated (Router default) | Direct or delegate checked by CI |
| POST | `/admin/skill-tests` | `AdminSkillTestController::create()` | Authenticated (Router default) | Direct or delegate checked by CI |
| POST | `/admin/skill-tests/{id}/status` | `AdminSkillTestController::setStatus()` | Authenticated (Router default) | Direct or delegate checked by CI |
| POST | `/skills/tests/{id}/submit` | `SkillTestController::submit()` | Authenticated (Router default) | Direct or delegate checked by CI |
| POST | `/admin/update` | `AdminUpdateController::run()` | Authenticated (Router default) | Direct or delegate checked by CI |
| POST | `/admin/featured-posts/{id}` | `AdminFeaturedPostsController::update()` | Authenticated (Router default) | Direct or delegate checked by CI |
| POST | `/admin/users/{id}/password-reset` | `AdminUserController::resetPassword()` | Authenticated (Router default) | Direct or delegate checked by CI |
| POST | `/admin/users/{id}/status` | `AdminUserController::setStatus()` | Authenticated (Router default) | Direct or delegate checked by CI |
| POST | `/admin/users/{id}/role` | `AdminUserController::setRole()` | Authenticated (Router default) | Direct or delegate checked by CI |
| POST | `/admin/users/{id}/reputation-violation` | `AdminUserController::confirmReputationViolation()` | Active moderator/admin; self-target prohibited | CSRF + per-user rate limit + 10–255 character reason + transactional role/target recheck + append-only reputation and security audit events |
| POST | `/profile/avatar` | `AvatarController::update()` | Authenticated (Router default) | Direct or delegate checked by CI |
| POST | `/help-requests/create` | `HelpRequestController::create()` | Authenticated (Router default) | Direct or delegate checked by CI |
| POST | `/help-requests/{id}/accept` | `HelpRequestController::accept()` | Authenticated (Router default) | Delegated to CSRF-guarded method |
| POST | `/help-requests/{id}/decline` | `HelpRequestController::decline()` | Authenticated (Router default) | Delegated to CSRF-guarded method |
| POST | `/help-requests/{id}/messages` | `HelpRequestController::send()` | Authenticated (Router default) | Direct or delegate checked by CI |
| POST | `/help-requests/{id}/close` | `HelpRequestController::close()` | Authenticated (Router default) | Direct or delegate checked by CI |
| POST | `/help-requests/{id}/publication` | `HelpRequestController::proposePublication()` | Authenticated (Router default) | Direct or delegate checked by CI |
| POST | `/help-publications/{id}/respond` | `HelpRequestController::respondPublication()` | Authenticated (Router default) | Direct or delegate checked by CI |

## Focused authorization boundaries already covered

| Boundary | Enforcing layer | Regression coverage |
|---|---|---|
| Router private-by-default access | `app/core/Router.php` | `tests/php/router-public-routes.php` |
| Technical content ownership, reply and diagnosis invariants | Controllers plus `Issue` / `ContentWriteService` | `tests/php/issue-authorization-integration.php`, `tests/php/content-write-integration.php`, `tests/php/reply-tombstone-integration.php` |
| Legacy draft source/data (inactive routes) | `DraftController`, `PostDraft`, `DraftPublishingService` | Historical tests retained until retirement review; no active HTTP draft endpoints |
| Personal-help participant and attachment ownership | `HelpRequestController`, `HelpRequest`, `HelpRequestMediaService` | `tests/php/help-request-media-integration.php` |
| Active administrator and last-admin protections | `AdminRosterService` and the relevant models | `tests/php/admin-roster-integration.php`, `tests/php/device-catalog-integration.php` |
| Rate limits for authenticated and public actions | `RateLimiter` | `tests/php/rate-limiter-integration.php` |
| Password reset, account status, role change, deletion request, and identity anonymization revoke older sessions | `users.auth_version`, `AuthService`, `AdminUserController`, `AccountController`, `AccountRetentionService` | `tests/php/auth-session-version-integration.php`, `tests/php/account-session-revocation-policy.php` |

| Login error does not disclose suspended-account status | `AuthController::login()` returns the same public error while keeping internal security events distinct | `tests/php/login-information-disclosure.php` |
| Admin site update execution | Active admin row recheck, CSRF, per-user rate limit, fixed command arguments and audit events | `tests/php/admin-update-hardening.php` |

## Maintenance

The CI policy test parses all `post()` and `postPublic()` declarations from the route table. Additions, renamed handler methods, or delegation changes that omit CSRF verification cause the PHP workflow to fail. Update this document whenever the route inventory or its authorization boundary changes.


GET /issues/{id}/edit is owner-only in IssueController::editForm(). The former diagnostic-update, confirm/reject-repair, review-result and reopen POST routes are no longer registered. The bottom navigation remains part of the shared app layout and is unchanged.
