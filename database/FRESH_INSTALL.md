# Architecture and dependency map

This document is a source-derived map of the current PHP application. It records the concrete route, controller, service, model, database, and view relationships used in this repository. It is intended to make later reviews traceable; update it whenever a route or major service dependency changes.

> Review method: static source inspection of `public/index.php`, `config/routes.php`, and the referenced PHP classes. This is not a runtime trace, generated Graphify database, or proof that every branch has been exercised.

## Application request path

```mermaid
flowchart TD
    Browser[Browser / PWA] --> Front[public/index.php]
    Front --> Boot[App::boot]
    Boot --> Request[Request::capture]
    Front --> Router[Router::dispatch]
    Router --> Routes[config/routes.php]
    Routes --> Controllers[Controllers]
    Controllers --> Services[Application services]
    Controllers --> Models[Models]
    Services --> Models
    Models --> DB[Database::connection / PDO]
    Controllers --> Views[View::render]
    Views --> Browser
```

- `public/index.php` loads Composer autoloading (or its PSR-4 fallback), boots the application, registers `config/routes.php`, captures the request, and dispatches it.
- `App::boot()` loads environment/configuration, installs error and shutdown logging, prunes expired application log files, and starts a browser session only for non-CLI requests.
- `Router` applies the guest-route policy declared with each public route before invoking controllers, resolves route parameters, and returns a `Response`.
- `getPublic()` and `postPublic()` must be used only for intentionally public endpoints. The current public surface includes home, login, registration, help/policies, member profiles, public avatars, and consent-approved help-library entries. Personal inboxes, issue discussions, attachments, account actions, and administration remain authenticated. Legacy draft storage is not exposed by active routes.
- `Controller` is the shared base for rendering views, internal redirects, 404 responses, and flash messages.
- `Model` delegates database access to `Database::connection()`; models use PDO prepared statements and transactions where a multi-step write must be atomic.

## Generated Graphify graph

The repeatable source scanner is maintained in `tools/graphify/graphify.py`. It generates the full machine-readable dependency graph at `.graphify/graph.json` and a focused Mermaid view at `.graphify/architecture.mmd`. See [Graphify usage and accuracy boundaries](graphify.md). The JSON graph is the detailed output; this hand-written architecture map remains a navigational summary.

## Route-to-controller map

| Route family | Entry controller | Main downstream dependencies |
|---|---|---|
| Home, feed, workbench, my posts | `HomeController`, `FeedController`, `WorkbenchController`, `MyPostsController` | `Issue`, `User`, view templates |
| Technical issue lifecycle and direct composer | `IssueController` | `Issue`, `ContentEditorService`, `ContentWriteService`, `RateLimiter`, `NotificationService` |
| Legacy draft storage (retired from active routes) | No active route | Historical `PostDraft`/`DraftController` source and tables retained pending retirement review |
| Device catalog and suggestions | `DeviceCatalogController` | `DeviceCatalog`, `RateLimiter`, admin authorization |
| Login, registration, logout | `AuthController` | `AuthService`, `User`, `PhoneNumber` |
| Profile and avatar | `ProfileController`, `AvatarController` | `User`, `AvatarService`, private file storage |
| Personal help and public help library | `HelpRequestController` | `HelpRequest`, `HelpRequestMediaService`, `NotificationService`, `RateLimiter` |
| Notifications and Web Push | `NotificationController`, `PushController` | `Notification`, `PushSubscription`, `NotificationService`, `WebPushService` |
| Skill assessments | `SkillTestController`, `AdminSkillTestController` | `SkillTestService`, `User` |
| Administration | `AdminUserController`, `AdminFeaturedPostsController`, `AdminUpdateController`, `AdminTerminalController` | user, featured-content, update, and bounded diagnostic-command handling; see [Admin terminal and SSH operations](ADMIN_TERMINAL_AND_SSH.md) |
| Static help, policies, settings | `PageController` | `User`, views |

The authoritative route declarations and guest exposure are both in `config/routes.php`: public routes use `getPublic()` or `postPublic()`; every route registered with `get()` or `post()` is private to authenticated members. This keeps the guest allowlist synchronized with the route table.

The browser-to-route dependency map is maintained in [JavaScript API route map](javascript-api-route-map.md). The current composer submits directly to POST /issues/create; no draft IDs, media sync URLs, or revision polling are used.

## Core feature dependency flows

### Technical post and discussion lifecycle

```mermaid
flowchart TD
    Route[POST /issues/*] --> IC[IssueController]
    IC --> Limit[RateLimiter]
    IC --> Editor[ContentEditorService]
    IC --> Issue[Issue model]
    IC --> Notify[NotificationService]
    Issue --> DB[(PDO / database)]
    Editor --> Private[storage/private/issues]
    Editor --> Issue
```

- New posts and discussion actions enter through `IssueController`.
- `ContentWriteService` owns a single PDO transaction for issue, reply and diagnostic create/edit operations. It stages private media moves, inserts attachment rows, resolves inline tokens, then commits once. Before a confirmed commit, any failure rolls back DB writes and compensates moved files.
- If filesystem compensation fails, or the database commit outcome is ambiguous, the service preserves the moved file and records a `pending` row in `storage_recovery_tasks` (migration 018). This is audit/reconciliation metadata only; no automatic cleanup worker is started.
- Attachments are validated and stored by `ContentEditorService`; inline tokens are resolved to persisted attachment IDs before rendering.
- `Issue` owns issue, reply, diagnostic update, repair-result, vote, and edit-history persistence.
- Notifications are emitted through `NotificationService` after successful domain actions.
- Issue attachments are served through bounded-memory streaming in `Response::streamFile()`, after path-containment and MIME validation.

### Unified direct-publish composer

```mermaid
flowchart TD
    Form[issues/create.php] --> Route[POST /issues/create]
    Route --> Controller[IssueController]
    Controller --> Auth[Auth + CSRF + rate limit]
    Controller --> Validate[ContentEditorService]
    Controller --> Write[ContentWriteService]
    Write --> Issue[Issue model / issues]
    Write --> Media[Private issue media]
```

- The browser submits the body, selected post type, optional free-form device, optional ordered steps, and multiple image files in one request.
- The server derives the internal title from the first sentence, validates the content and image files, then uses the existing transactional media pipeline.
- Device and steps are optional; steps are stored in issues.steps_json.
- Help Request solution acceptance and reputation remain restricted to help_request in the Issue model. Knowledge Sharing cannot enter that lifecycle.
- Draft save/load/sync and wizard routes are removed from the active route table. Legacy draft classes, tables and files are retained pending a separate dependency/retention review; this feature does not purge historical draft data.

### Registration and authentication

```mermaid
flowchart TD
    Form[register.js + register.php] --> AuthController
    AuthController --> AuthService
    AuthService --> User[User model]
    User --> DB[(PDO transaction)]
    User --> Terms[terms_acceptances]
    Login[Login request] --> AuthService
    AuthService --> Status[account_status check]
```

- `AuthService::register()` validates contact, credentials, specialization, and explicit terms acceptance.
- `User::create()` creates the user, technician profile, device specializations, and accepted-terms record in one transaction.
- `AuthService::user()` reloads the account from the database and rejects every non-active status; credential login also rejects non-active accounts.

### Rate limiting and streamed files

- `RateLimiter::allowForUser()` is called by selected write/upload controller actions. It atomically locks account and hashed-IP buckets in `rate_limit_buckets`, created by migration 014.
- The bucket cleanup deletes only expired rate-limit metadata; it does not touch posts, user content, or uploads.
- `Response::streamFile()` handles bounded-memory file output. Controllers must perform authorization, real-path containment, and MIME checks before creating a stream response.

### Account deletion request and 30-day anonymization

```mermaid
flowchart TD
    Request[POST /account/deletion-request] --> AccountController
    AccountController --> DB[(account_deletion_requests + users + audit)]
    AccountController --> Auth[AuthService::logout]
    CLI[bin/anonymize-deleted-accounts.php] --> AppBoot[App::boot in CLI mode]
    AppBoot --> Retention[AccountRetentionService]
    Retention --> Lock[MySQL advisory lock]
    Retention --> DB
    Retention --> AvatarFiles[Private custom avatar files only]
    Avatar[AvatarController] --> User[User model]
    User --> DB
```

- The request controller sets `account_status=deletion_pending`, records a 30-day scheduled date and logs the user out.
- The CLI worker runs in dry-run mode unless `--execute` is explicit. It re-checks due requests under row locks and anonymizes the existing `users` row in place.
- The same numeric `users.id` is retained. Login is disabled, the public author name becomes `عضو محذوف`, and a generic avatar is served.
- The worker does not delete database rows and does not traverse technical content directories. It only removes generated private custom-avatar image files. Public help-library author snapshots are anonymized while their technical article fields remain unchanged.
- Migration `016_protect_technical_history.sql` changes 43 dependent-content and attribution foreign keys to `RESTRICT`. Migration `017_block_physical_content_delete.sql` adds `BEFORE DELETE` guards for standalone technical and audit rows too. These database rules backstop the existing soft-delete/anonymization services; they do not replace those workflows. Transient notifications and push subscriptions retain their separate cleanup lifecycle.
- No cancellation endpoint is currently exposed for pending deletion requests. Do not promise self-service cancellation until that workflow is implemented and tested.

### Technical content retention and reply tombstones

- `Issue::deleteIssue()`, `Issue::deleteReply()`, and diagnostic deletion paths update soft-delete metadata; they do not physically remove published knowledge.
- A reply whose parent is soft-deleted remains in the database with its original `parent_reply_id`. `Issue::replies()` returns a tombstone when that parent still has an active child; the view hides the deleted text while retaining its place in the discussion tree.
- Migrations 016 and 017 enforce the rule below the model layer. A direct `DELETE` against a protected technical/audit table raises a database error, including standalone posts/replies with no child rows. Migration 017 also protects skill ratings/assessment definitions, skill domains, and device manufacturer/model catalog rows. Draft deletion, vote toggles, and transient push/notification cleanup remain separate intentional lifecycles.
- `AdminRosterService` centralizes active-administrator checks; `AdminUserController` uses it under the shared administrator-roster advisory lock and target/actor row locks before role or status changes.
- CI verifies the new-install chain and delete guards with synthetic fixtures on MySQL 8.0, MariaDB 10.4.32 and MariaDB 10.11. This does not authorize applying these migrations to an already-running installation without schema comparison and backup.

## Data and storage ownership

| Concern | Code owner | Persistent location |
|---|---|---|
| Users, profiles, skills, registration consent | `User`, `AuthService`, `SkillTestService` | `users`, `technician_profiles`, related skill tables, `terms_acceptances` |
| Technical posts, replies, diagnosis, repair results, history | `Issue`, `IssueController` | `issues` and related issue tables |
| Legacy draft data (inactive) | Retired from active routes; source pending deletion review | `post_drafts`, `post_draft_media`, `storage/private/drafts` (retained) |
| Permanent media and schematics | `ContentWriteService`, `ContentEditorService` | `issue_attachments`, legacy issue audio fields, `storage/private/issues`, `storage_recovery_tasks` |
| Personal help and publication | `HelpRequest`, `HelpRequestMediaService` | help-request/publication tables, `storage/private/help-requests` |
| Notifications and push | `Notification`, `PushSubscription`, `WebPushService` | `notifications`, `push_subscriptions` |
| Runtime and security logs | `App` | `storage/logs/{app,access,security,audit}-YYYY-MM-DD.log` |
| Filesystem compensation recovery | `ContentWriteService` | `storage_recovery_tasks` (manual/controlled reconciliation; no worker) |
| Rate limits | `RateLimiter` | `rate_limit_buckets` |

## Review and test boundaries

- `php-lint.yml` verifies PHP syntax and JavaScript syntax.
- `database-migrations.yml` replays the explicit fresh-install chain on disposable MySQL 8.0, MariaDB 10.4.32 and MariaDB 10.11 databases; it verifies baseline/profile schema, representative content writes, first-admin guards, retention constraints/triggers, reply tombstones, issue review/vote authorization, and administrator-roster invariants.
- These workflows do not currently simulate browser sessions, parallel uploads from multiple devices, actual Web Push delivery, UI behavior on mobile Safari, or the 30-day retention worker against a representative anonymization fixture. Five dynamically assembled JavaScript API expressions remain unresolved by Graphify's static matcher; their call sites are manually mapped in `docs/javascript-api-route-map.md`.
- A clean migration CI run is not authorization to run migrations on a live installation. Confirm the target schema history and take a backup first.
- Treat this document as a maintained static dependency map, not as generated Graphify output or a replacement for runtime/integration tests.
