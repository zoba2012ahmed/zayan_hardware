# Zayan Hardware — Project Plan

> Single source of truth for this repository's product state, active work, backlog, bugs, decisions, verification, and next priority.
> Updated: 2026-12-17.
> Repository: https://github.com/zoba2012ahmed/zayan_hardware
> Working branch: feat/profile-reputation-workbench-20261217, based on the unmerged PR #9 head e9eb486cc75a6bf664cb271b7b73a2c271c716a0.
> Main is unchanged by this work. PR #9 remains open, Draft, and unmerged. Draft PR #10 is open against the PR #9 feature branch; it is intentionally stacked and unmerged.

## 1. Project Overview

- Product: Zayan Hardware — Arabic-first technical community for mobile hardware repair, board-level diagnosis, measurements, repair outcomes, and knowledge sharing.
- Product areas in scope: accounts/profiles, help requests, technical discussion, useful solutions, member reputation, Workbench photo gallery, and private account settings.
- Stack: PHP MVC, PDO, MySQL/MariaDB, vanilla JavaScript/CSS, PWA/Web Push.
- Public document root: public/; private uploads and logs stay outside it.
- Current local target database name: zayanhardware_db.
- Never use real production/customer data in tests. No live database change is authorized by this branch.

## 2. Current Architecture

- Request flow: public/index.php → Core bootstrap/router → Controllers → Services/Models → PDO → Views.
- Routes: config/routes.php.
- Canonical fresh-install schema: database/fresh_install.sql; it is only for a newly created empty database.
- Existing local databases use the explicit CLI-only additive upgrader bin/upgrade-profile-reputation.php; no schema migration runs on HTTP requests.
- Private Workbench images are stored under storage/private/workbench/, not under the public document root.
- Existing /workbench remains the help-request tracking dashboard. The member photo gallery is a separate profile section.
- reputation_events remains the community-points/rank ledger. interaction_rating_events is a separate interaction-star ledger. Technical skill ratings remain independent.

## 3. Current Project Status

- PR #9: https://github.com/zoba2012ahmed/zayan_hardware/pull/9 — Draft/open/unmerged; it contains the post-composer reliability work and remains a prerequisite baseline for this stacked feature branch.
- Current feature branch: feat/profile-reputation-workbench-20261217.
- Latest reviewed branch head at this checkpoint: 66c34c652c5e539ff41f5eae41281f362c10e035.
- No changes were made to main; no PR for this branch has been opened; nothing has been merged.
- Profile/reputation implementation now spans schema/upgrader, profile/settings UI, Workbench gallery, issue likes, rating ledger, private report, reply outcomes, pause/resume, and response-activity tracking.
- Local PHP/MySQL/mobile runtime has not been accessed in this session. CI has not yet run for this branch. All test results remain pending.

## 4. Active Tasks

### PROFILE-REPUTATION-001 — Redesign member profiles, reputation, and Workbench
- Description: Separate social identity, original posts, owner-confirmed solution contributions, Workbench photo gallery, and technical profile. Add public interaction stars and a private explanatory report while preserving the existing points ledger and skill history.
- Priority: P1
- State: IN PROGRESS
- Acceptance Criteria: Social biography is stored on users and never leaks from the technical profile; account name/social biography and technical profile are editable independently. Public 0–5 interaction stars start at 5.0 and are always visible; detailed event history/report is private to the account owner. Automatic community rank is based only on community points, can be hidden, and is not a technical-skill score. Last activity can be disabled; technical profile visibility can be toggled without hiding the social biography. My Posts contains only original authored posts; My Contributions contains only owner-confirmed resolved solutions; My Workbench is a distinct gallery. Workbench items are public by default and individually support hide/show, caption/description edit, soft delete, likes, and comments. Private media is authorized server-side. Existing /workbench request tracking remains unchanged. One account settings destination contains profile privacy controls and a private link to the reputation report.
- Dependencies: PROFILE_REPUTATION_V1 schema and safe existing-database upgrade; PR #9 baseline.
- Affected Files: app/models/User.php, CommunityRank.php, InteractionRating.php, WorkbenchItem.php, ProfileController.php, PageController.php, WorkbenchController.php, profile/settings/report views, routes, CSS, canonical SQL, CLI upgrader, tests, and documentation.
- Test Results: Static regression coverage expanded for separate social/technical editing and schema upgrade; CI passed on `dc7536105733b93a22b0aed41da88af5ea22f8fc`: PHP lint + 19 profile/reputation checks; MySQL 8.0 and MariaDB 10.4.32/10.11 DB integration + backup restore. Browser/mobile E2E remains pending.
- Commit/PR: Branch feat/profile-reputation-workbench-20261217; Draft PR #10: https://github.com/zoba2012ahmed/zayan_hardware/pull/10.
- Implementation Notes: Rank thresholds currently configured at 0/10/30/75/150 points and remain provisional pending product sign-off. Interaction score uses a 90-day exponential decay and bounded event deltas.

### POST-LIFECYCLE-001 — Add reply outcomes, owner controls, and response activity indicators
- Description: Add owner-controlled reply outcome labels, pause/resume, fair response indicators, and rating rewards without bypassing owner confirmation.
- Priority: P1
- State: IN PROGRESS
- Acceptance Criteria: New replies start as «لم تتم التجربة». Only the original post owner can change a reply outcome. «نجح الحل» is available only for the accepted reply. The label alone does not resolve the issue or award a solution rating; the owner must complete the existing repair-confirmation action. Owner menu supports pause/resume; pause blocks new replies, diagnostics, votes, likes, outcome changes, and repair confirmation while retaining history. The response indicator is green with no actionable pending reply or before 1 hour, yellow from 1 hour, and red from 24 hours. Only qualifying top-level replies require an owner response. Paused time is excluded from response timers; resume shifts pending timers by the pause duration. Closed/resolved posts clear pending response flags. Timely reply, owner follow-up, and overdue penalties are idempotent and rate/cap protected.
- Dependencies: Existing issue lifecycle, owner-confirmed repair workflow, PROFILE_REPUTATION_V1 columns and rating ledger.
- Affected Files: app/models/Issue.php, IssueController.php, ContentWriteService.php, issues/show.php, routes, CSS, bin/record-overdue-profile-responses.php, schema/upgrader, tests, docs.
- Test Results: CI passed: 18 post-lifecycle policy checks; three-engine DB matrix and backup restore passed. Browser/mobile E2E remains pending.
- Commit/PR: Same feature branch; Draft PR #10: https://github.com/zoba2012ahmed/zayan_hardware/pull/10.
- Implementation Notes: The scheduled CLI job must run daily on the host to record 24-hour overdue events. No timer/cron has been installed on the user's machine by this branch.

### PROFILE-REPUTATION-MIGRATION-001 — Upgrade existing local schema safely
- Description: Provide an explicit, idempotent, backup-first additive upgrade for the current pre-launch database.
- Priority: P1
- State: IN PROGRESS
- Acceptance Criteria: Exact DB-name confirmation; advisory lock; full private mysqldump before DDL; successful exit, non-trivial size, and SHA-256; idempotent column/table/trigger checks; no destructive statements; DB CI restores the dump in a disposable database.
- Dependencies: Supported local DB engine and mysqldump executable.
- Affected Files: bin/upgrade-profile-reputation.php, database/fresh_install.sql, docs/MIGRATION_READINESS.md, DB workflow, tests.
- Test Results: CI passed on MySQL 8.0, MariaDB 10.4.32, and MariaDB 10.11. Verified 41-table fresh-schema backup restore and legacy-schema upgrade twice; additive restore reported 10 tables / 9 columns. No local backup or migration has been run.
- Commit/PR: Same feature branch; Draft PR #10: https://github.com/zoba2012ahmed/zayan_hardware/pull/10.
- Implementation Notes: Never execute fresh_install.sql against the existing local DB. The user receives one consolidated update command only after verification.

### RELEASE-VERIFY-001 — Verify stacked feature branch
- Description: Run CI on a stacked PR against PR #9's branch, inspect all diffs, then obtain mobile acceptance before providing the single update command.
- Priority: P1
- State: IN PROGRESS
- Acceptance Criteria: PHP lint, 19 profile/reputation checks, 18 lifecycle checks, Graphify, MySQL 8.0 + MariaDB 10.4.32/10.11 matrix, fresh-install backup restore, and legacy additive-upgrade backup restore green on tested SHA dc753610. Manual mobile smoke test remains pending; PR stays draft/unmerged.
- Dependencies: PROFILE-REPUTATION-001, POST-LIFECYCLE-001, PROFILE-REPUTATION-MIGRATION-001.
- Affected Files: CI workflows, tests, all feature files.
- Test Results: PHP lint run 50034440078 success; Graphify run 50034440327 success; DB matrix run 50034440010 success (three engines).
- Commit/PR: Draft PR #10: https://github.com/zoba2012ahmed/zayan_hardware/pull/10.
- Implementation Notes: Do not target main while PR #9 is unmerged, or the PR would include PR #9's commits. Open a stacked PR against fix/post-composer-reliability-20261217.

### POST-DETAILS-001 — Improve post details, final solution rewards, and shared edit flow
- **Description:** Organize help requests and knowledge shares differently, make solution acceptance final and award one point through the existing reputation ledger, and reuse the direct-publish composer for editing.
- **Priority:** P1
- **State:** IN PROGRESS
- **Acceptance Criteria:** Type-specific details/discussions; only the owner can accept a non-owned reply belonging to the same help request; acceptance and one-point ledger insert are atomic/idempotent; accepted reply cannot be changed or cleared; edit GET/POST reuses the create composer; existing attachments remain intact and the combined attachment limit is enforced; live text preview is removed while image previews remain; mobile and desktop flows are verified.
- **Dependencies:** Existing `accepted_reply_id`, `reputation_events`, content writer, composer JavaScript, CSRF, and rate limiting.
- **Affected Files:** `config/routes.php`, `app/controllers/IssueController.php`, `app/models/Issue.php`, `app/services/ContentWriteService.php`, `app/views/issues/create.php`, `app/views/issues/show.php`, `app/views/partials/content-editor.php`, `public/js/post-composer.js`, `public/js/content-editor.js`, `public/css/issue-discussion.css`, `tests/php/post-composer-policy.php`, `UPDATES.md`, `PLAN.md`.
- **Test Results:** Focused policy checks added; CI and runtime verification pending on the latest commit.
- **Commit/PR:** Branch `fix/post-composer-reliability-20261217`; Draft PR #9; unmerged.
- **Implementation Notes:** No parallel points system or schema change. Existing attachments are preserved during editing and new images can be added up to the combined 8-attachment cap. Removing existing published attachments remains out of scope pending a safe filesystem/database deletion workflow.

### COMPOSER-RELIABILITY-001 — Harden direct post publishing
- **Description:** Repair the existing single-screen direct-publish composer without changing its layout or adding drafts, autosave, audio, parallel persistence, or a new schema. Preserve the two post types, one writing area, optional device and steps sections, image preview/replace/remove, and direct publishing.
- **Priority:** P1
- **State:** IN PROGRESS
- **Acceptance Criteria:** Validation failures preserve safe submitted text and optional fields; server rejects more than 30 steps rather than silently truncating; client and server consistently enforce up to 8 images and 8 MB per image, supported image MIME/type, duplicate prevention, and replacement/removal behavior; server prevents duplicate concurrent publishing without relying on disabled UI; publishing remains transactional with media cleanup on failure; existing design and published-post workflows remain unchanged.
- **Dependencies:** Focused inventory of existing tests, routes, CSRF/auth/rate limits, upload policy, transaction/cleanup, and session flash behavior.
- **Affected Files:** `PLAN.md`, `UPDATES.md`, `docs/CURRENT_STATE.md`, `app/controllers/IssueController.php`, `app/services/ContentWriteService.php`, `app/services/ContentEditorService.php`, `app/services/ImageUploadPolicy.php`, `app/views/issues/create.php`, `app/views/layouts/app.php`, `public/js/post-composer.js`, and focused tests.
- **Test Results:** Added `tests/php/post-composer-policy.php` and wired it into `.github/workflows/php-lint.yml`. Existing focused tests cover upload policy, CSRF, authorization, and content transaction/compensation. PHP/JS CI workflow passed on 2026-12-17: PHP syntax, CLI boot, rate-limiter API, public route policy, CSRF coverage, login disclosure, session revocation, admin hardening, schema comparator CLI, logging policies, upload policy, the new 8-check composer policy, and JavaScript syntax all passed (run `49946892573`, conclusion `success`). Database fresh-install integration matrix (`49946892580`) ended cancelled: MariaDB 10.4.32 passed; MariaDB 10.11 and MySQL 8.0 jobs were cancelled. No schema changes were made. A follow-up security review also prevents failed-CSRF form data from being persisted in the session; the optional-section controls now synchronize their initial accessibility/active state after restoring input. A source review found the composer JavaScript was not included by the authenticated app layout; `app/views/layouts/app.php` now loads it with `defer`, and the focused policy test asserts this integration. No local browser/mobile runtime test has been executed.
- **Commit/PR:** Short-lived branch `fix/post-composer-reliability-20261217`; base `main` at `d1707300b60f0668a9ca6ebc0982411a27149c9b`. Draft PR #9 opened after diff review: https://github.com/zoba2012ahmed/zayan_hardware/pull/9 (not merged).
- **Implementation Notes:** No database change is planned. Retain `database/fresh_install.sql` as the sole schema source. No PR merge without owner approval.

### CONS-LOCAL-001 — Reconcile local workspaces into the official checkout
- **Description:** Inventory `zayan_hardware`, zayanv1/zayanv2, backups, temporary workspaces, Git status, local branches, and untracked/modified files; compare unique changes and integrate only reviewed files.
- **Priority:** P1
- **State:** BLOCKED
- **Acceptance Criteria:** Full read-only inventory completed; preserve every owner change and private artifact; produce a path-by-path reconciliation manifest; integrate only reviewed unique work; verify diffs; retain a recoverable archive before any cleanup; official folder remains `/opt/lampp/htdocs/zayan_hardware`.
- **Dependencies:** Read/write access to the owner's local filesystem through an authorized Work/Computer Use session.
- **Affected Files:** Local workspaces and Git metadata; exact paths pending inventory.
- **Test Results:** Not run; local filesystem is not exposed to this session.
- **Commit/PR:** None.
- **Implementation Notes:** No folder has been moved, renamed, archived, or deleted. No `git reset`, `git clean`, force push, or overwrite is permitted.

### CONS-PLAN-001 — Maintain project plan as source of truth
- **Description:** Establish this 12-section plan and keep task lifecycle records current.
- **Priority:** P1
- **State:** IN PROGRESS
- **Acceptance Criteria:** All required sections exist; every active task includes required fields; completed/cancelled history is retained.
- **Dependencies:** None.
- **Affected Files:** `PLAN.md`.
- **Test Results:** Structural source review pending after commit.
- **Commit/PR:** Plan maintenance remains ongoing; PR #49 was merged into `main` as `5d1dcf841db9c1a2fd9af2415bb3d3ea98512f36`. This audit update is isolated on `audit/verify-main-audio-20261103`.
- **Implementation Notes:** This file is the authoritative project task ledger.

### RESET-ENV-001 — Rebuild the local development environment from a clean baseline
- **Description:** Owner confirms the application is pre-launch, contains no real user information, and explicitly authorizes discarding all old local database contents and uploaded files. Rebuild the XAMPP database and private upload storage from a clean baseline. This authorization applies only to the confirmed local development environment, not any future production/customer environment.
- **Priority:** P1
- **State:** BLOCKED
- **Acceptance Criteria:** Confirm XAMPP local DB identity and project path; inspect schema, foreign keys, triggers, storage references, and migrations; establish one authoritative fresh-install schema; retire obsolete migration SQL and legacy structures only after dependency review; reset the confirmed local database and user-upload storage; bootstrap the first administrator through the guarded CLI; verify registration, login, both post types, image upload, and private-media authorization.
- **Dependencies:** Read/write access to the owner's XAMPP filesystem and MySQL; confirmed project path and database identity; source-level schema/storage dependency review.
- **Affected Files:** docs/DATABASE_CLEAN_START.md, database tree, DB models/services, local .env (DB_NAME only; secrets remain private), and local private-upload storage.
- **Test Results:** GitHub source/doc review only. No XAMPP database or filesystem operation has been performed.
- **Commit/PR:** Branch feat/simplified-help-composer-20261214; PR #8 remains open and draft.
- **Implementation Notes:** Old local development data and uploaded files are explicitly disposable. The clean reset must be target-guarded and must not affect source files, application assets, logs, or secrets. Keep one canonical schema source; do not blindly delete all SQL.

### CONS-LOCAL-002 — Verify local DB target and application connectivity
- **Description:** Inspect local environment using redacted output and read-only DB identity/status checks; confirm the configured DB exists and matches the application schema.
- **Priority:** P1
- **State:** BLOCKED
- **Acceptance Criteria:** Confirm host/port/database identity without exposing credentials; verify schema/tables and migration status read-only; no live writes or migration execution.
- **Dependencies:** Local runtime and database access.
- **Affected Files:** Local `.env`, `config/database.php`, database metadata.
- **Test Results:** Not run.
- **Commit/PR:** None.
- **Implementation Notes:** Never rename, create, drop, migrate, or overwrite the live database without a separate reviewed plan and explicit approval.

### CONS-LOCAL-003 — Archive redundant workspaces safely
- **Description:** After reconciliation, archive redundant folders and verify the archive before considering removal.
- **Priority:** P2
- **State:** BLOCKED
- **Acceptance Criteria:** Every candidate folder has a reviewed inventory; archive is readable and checksum-verified; official checkout is complete; no unique changes or private media are lost; owner explicitly approves final deletion.
- **Dependencies:** CONS-LOCAL-001 and verified local archive destination.
- **Affected Files:** Local directories only, exact list pending.
- **Test Results:** Not run.
- **Commit/PR:** None.
- **Implementation Notes:** Do not delete folders during initial inventory or reconciliation.

### DB-RESET-ARCH-001 — Establish a greenfield database and retire legacy SQL paths
- **Description:** Reassess the schema as a pre-launch greenfield product. Keep one canonical fresh-install schema, identify and retire obsolete historical SQL/migration paths, and remove unused draft/audio-era schema only after tracing every runtime/test dependency. The owner authorizes breaking changes and deletion of obsolete local development data; preserve required application tables and security constraints.
- **Priority:** P1
- **State:** IN REVIEW
- **Acceptance Criteria:** Inventory SQL files, tables, triggers, FKs, migration ledger, model queries, test fixtures, and setup references; retain one schema source; make fresh install deterministic on supported MySQL/MariaDB; remove proven-dead draft schema/code and all incremental migration paths; update docs/CI; validate on disposable DB engines. XAMPP runtime acceptance remains a separate blocked operator step.
- **Dependencies:** Read-only source/schema inventory and full source checkout; local XAMPP access for runtime verification.
- **Affected Files:** `database/**`, `bin/managed-migrate.php`, DB models/services, setup docs, tests, CI workflows, `PLAN.md`, `UPDATES.md`, `docs/CURRENT_STATE.md`.
- **Test Results:** Final verified source commit `39325d680bd3de5fdd565940d9f93d3d25b1e04e`: PHP syntax passed (run `49201991954`); Graphify passed (run `49201991857`); fresh-install database integration passed on MySQL 8.0, MariaDB 10.4.32, and MariaDB 10.11 (run `49201991882`, all three matrix jobs successful). Static inventory: 36 SQL tables match 36 CI expected tables; 29 triggers match 29 CI expected triggers; no numbered migration SQL, managed runner, migration ledger, draft schema, or unused audio recorder/WAV policy assets remain. XAMPP runtime/reset remains unverified.
- **Commit/PR:** `feat/simplified-help-composer-20261214`, final verified source commit `39325d680bd3de5fdd565940d9f93d3d25b1e04e`; draft PR #8 remains open and unmerged.
- **Implementation Notes:** Removed `post_drafts` and `post_draft_media` from the canonical fresh-install schema; removed their retention FK and the obsolete draft publish/media recovery integration steps from the CI workflow. Deleted the now-unrouted draft controller/model/publishing service, draft view, draft JS, and draft-specific integration tests. Removed all 22 numbered migration SQL files, managed migration directory, migration runner, migration ledger, migration-file viewer, and stale migration docs. Removed unused audio recorder JS, WAV policy service, and standalone WAV test; legacy published audio playback remains read-only. `database/fresh_install.sql` is the sole canonical schema source.

### COMPOSER-HELP-001 — Rebuild the post creation and publishing architecture
- **Description:** Treat this as a greenfield redesign of the create/publish flow: replace the current multi-stage composer and draft-centric architecture with a direct, single-screen composer. Breaking changes to obsolete create-flow internals are allowed after dependency review; preserve published content and unrelated workflows. A compact post-type selector at the top defaults to `help_request` and also offers `knowledge_share`. The same composer structure is retained for both types; only labels, placeholders, helper copy, and type-specific outcome/reputation behavior change.
- **Priority:** P1
- **State:** IN PROGRESS
- **Acceptance Criteria:**
  - One unified writing surface; no visible title field, wizard stages, or mandatory device/category/steps/media fields. A short problem/explanation alone is sufficient to submit, subject to safe server-side length and abuse validation.
  - Remove draft functionality from the post-creation experience entirely: no draft creation, draft save/load/restore, autosave, synchronization, revision polling, or draft-related UI/state in the new composer. Publishing is direct from the single composer.
  - Audit all draft/synchronization code dependencies before removing shared code. Remove obsolete draft-only routes/services/assets only when confirmed unused by editing, publishing, or other workflows. Do not break existing published-post editing or secure media handling.
  - The owner authorizes a radical create-flow redesign and says current information is not important. Owner explicitly authorizes deleting old local-development content and uploaded media because the project is pre-launch and has no real user information. This authorization applies only to the confirmed XAMPP development target. Draft-only runtime code and schema are being retired from the new baseline; historical incremental SQL is being reviewed separately.
  - The type selector is visible at the top, defaults to Help Request, and can switch to Knowledge Sharing without clearing the body, selected device, steps, or images.
  - Device and Steps are toggleable composer sections: first click selects/shows the section; clicking again deselects/hides it. Both are optional and their content remains safe while the user edits the post type or other sections.
  - The image control supports multiple images. Each selected image is previewed in an organized attachment area and can be individually removed or replaced before publishing. No audio recording in this composer.
  - Steps are optional and rendered as an editable ordered list within the same composer, not as a separate wizard page or mandatory field.
  - Placeholder and helper text adapt to Help Request versus Knowledge Sharing without changing the overall layout.
  - Help Request retains the existing correct-solution selection and associated points/reputation behavior. Knowledge Sharing does not expose a correct-solution selector and does not award points for selecting a correct solution.
  - Backend authorization, CSRF, rate limiting, upload MIME/size/path validation, private storage, safe rendering, and existing content-history/data-preservation guarantees remain enforced server-side.
  - Keep the published-post discussion, edit, attachment, repair, reputation, personal-help, and account/security workflows. Remove obsolete draft persistence from the clean baseline and runtime. The owner authorizes discarding old local XAMPP development data/media only after confirming the exact local target; this does not authorize deleting any future production/customer data. Add `knowledge_share` directly to the canonical fresh-install schema; no incremental migration is needed for the clean baseline.
- **Dependencies:** Review current routes, IssueController validation, ContentWriteService, upload/edit services, schema constraints, correct-solution/reputation logic, and existing composer assets. Confirm draft-only classes, routes, tests, and schema have no active consumers before removal. Confirm the final type-specific copy and compatibility behavior before implementation.
- **Affected Files:** `PLAN.md`, `UPDATES.md`, `docs/CURRENT_STATE.md`, `docs/post-composer-and-drafts.md`, `app/controllers/IssueController.php`, `app/controllers/FeedController.php`, `app/models/Issue.php`, `app/services/ContentWriteService.php`, `app/views/issues/create.php`, `app/views/issues/show.php`, `app/views/my-posts/index.php`, `public/js/post-composer.js`, `public/css/post-composer.css`, `config/routes.php`, `database/fresh_install.sql`, `.github/workflows/database-migrations.yml`, and focused integration tests.
- **Test Results:** `node --check` on a local copy of the new composer JS exited 0; `php -l` on a local copy of the new create view exited 0; `php -l` on isolated copies of the new controller methods and Issue::create method exited 0. These are syntax-only checks of copied snippets, not a full checkout lint. No automated tests, disposable DB integration, browser/device acceptance, CI, or migration execution has been performed.
- **Commit/PR:** Branch `feat/simplified-help-composer-20261214`; draft PR #8: https://github.com/zoba2012ahmed/zayan_hardware/pull/8; not merged.
- **Implementation Notes:** Owner explicitly authorizes radical architectural/UI changes within the create/publish feature and discarding pre-launch local XAMPP data/media. Draft-only controller/model/publishing service, view, JS, tests, and fresh-install tables are removed. Historical incremental SQL remains temporarily as a non-install archive while references are audited. Keep published-post read/edit, replies, repair outcomes, reputation, personal-help, security, and private-media authorization behavior. Device and Steps controls use selected/unselected toggle states. Multiple image previews must support per-image removal/replacement. Type switching changes copy and type-specific solution/points behavior, not the composer structure. Do not restore the previous title field, rich-text B/H toolbar, audio recording, mandatory category/device requirements, autosave, or wizard flow unless the owner explicitly revises this specification.

- Future workspace automation should generate a reconciliation manifest and checksum-verified archive before any cleanup.


## 5. Backlog

### WORKBENCH-IMAGE-REPLACE-001 — Replace a Workbench image during edit
- Description: Allow owner to replace an existing gallery image while preserving safe private storage and rollback behavior.
- Priority: P2
- State: PENDING
- Acceptance Criteria: Validated image replacement, no orphaned DB rows, prior image retained until successful DB update, private file checks.
- Dependencies: Workbench gallery upload path.
- Affected Files: Workbench controller/model/view/service and tests.
- Test Results: Not run.
- Commit/PR: None.
- Implementation Notes: Current edit supports caption/description and visibility; image replacement is not yet included.

### ACCOUNT-SECURITY-SETTINGS-001 — Consolidate session/security/account controls
- Description: Bring password, session revocation, and account actions into the same organized settings center.
- Priority: P2
- State: IN PROGRESS
- Acceptance Criteria: Existing security flows retained, server-side authorization, CSRF, audit logging.
- Dependencies: Existing authentication/session services.
- Affected Files: Settings views, account controllers/services, routes, tests.
- Test Results: PHP lint and profile/reputation policy suite passed in CI; session/password route CSRF policy included. Browser/manual account acceptance remains pending.
- Commit/PR: Draft PR #10: https://github.com/zoba2012ahmed/zayan_hardware/pull/10.
- Implementation Notes: Password changes verify the current hash, enforce a 12-character minimum, and increment auth_version to revoke all sessions; explicit all-session revocation is available. Local/browser acceptance remains pending. Settings now includes current-password verification, 12-character minimum, auth_version session revocation, and an explicit all-session logout action. No per-device session registry exists.

### MOBILE-ACCEPTANCE-001 — Verify all new flows on mobile
- Description: Test gallery upload, visibility changes, comments/likes, profile tabs, rating report, reply outcomes, pause/resume, and response indicators on a real phone.
- Priority: P1
- State: PENDING
- Acceptance Criteria: No console access required; verify through mobile UI and server logs.
- Dependencies: CI green and local update applied.
- Affected Files: None unless defects are found.
- Test Results: Not run.
- Commit/PR: None.
- Implementation Notes: User tests from mobile; do not ask them to open DevTools.

### CI-AUDIO-001 — Add standalone WAV policy test to PHP workflow
- **Description:** Add `tests/php/audio-wav-policy.php` to `.github/workflows/php-lint.yml` so RIFF chunk, padding, format, size, and duration validation remains a first-class CI regression check.
- **Priority:** P2
- **State:** PENDING
- **Acceptance Criteria:** Add one workflow step; preserve all existing jobs, triggers, matrix, and concurrency; verify the test passes on a final PR SHA after Actions budget/reset is confirmed.
- **Dependencies:** Confirm available Actions minutes/reset date or explicit paid-usage authorization.
- **Affected Files:** `.github/workflows/php-lint.yml`, `PLAN.md`.
- **Test Results:** The test passed in an isolated local harness; it is not currently invoked by the PHP workflow. Current main PHP and database workflows passed on SHA `7baee0a19fc2147d8b7a46bc4b4d7717db776e0e`.
- **Commit/PR:** None.
- **Implementation Notes:** Do not trigger new PR workflows until Actions budget status is confirmed. Do not disable or delete any workflow.

### CONS-DB-002 — Audit all tracked database-name references
- **Description:** Search the complete tracked tree for active connection strings, environment defaults, setup scripts, examples, test configuration, and documentation that may still target legacy DB names.
- **Priority:** P1
- **State:** PENDING
- **Acceptance Criteria:** Categorize each match as active configuration, test fixture, historical record, or explanatory text; active config and connection commands use `zayanhardware_db`; historical evidence is not silently rewritten.
- **Dependencies:** Full Git tree/source search and local environment inspection.
- **Affected Files:** All DB/config/env-related tracked files, exact list pending.
- **Test Results:** Not run.
- **Commit/PR:** None.
- **Implementation Notes:** Initial focused updates cover the primary config and setup/backup examples; a complete source-wide audit remains outstanding.


## 6. Bugs & Technical Debt

### RATING-SCHEDULE-001 — Install daily overdue-response scheduler
- Description: Added a root-only systemd service/timer template and installer. Host installation remains pending.
- Priority: P1
- State: IN PROGRESS
- Acceptance Criteria: Daily execution, lock protection, logged exit status, no duplicate overdue events.
- Dependencies: Deployment environment and explicit host scheduling approval.
- Affected Files: deploy/systemd/zayan-overdue-profile-responses.service, deploy/systemd/zayan-overdue-profile-responses.timer, bin/install-overdue-profile-response-timer.sh, and bin/record-overdue-profile-responses.php.
- Test Results: Installer passed `bash -n` in CI; the scheduled CLI has not been run on the local host.
- Commit/PR: None.
- Implementation Notes: Paused and closed posts are excluded.

### PROFILE-RANK-THRESHOLDS-001 — Confirm community rank thresholds
- Description: Confirm the configured 0/10/30/75/150 community-point thresholds.
- Priority: P2
- State: IN REVIEW
- Acceptance Criteria: Product owner approves or changes the five rank thresholds.
- Dependencies: Product sign-off.
- Affected Files: app/models/CommunityRank.php, design docs, tests.
- Test Results: Static threshold logic added; product confirmation pending.
- Commit/PR: Same feature branch.
- Implementation Notes: Rank names are approved; numeric thresholds are provisional.

### VERIFICATION-LOCAL-001 — Run PHP/MySQL and mobile verification
- Description: Execute the new PHP policy tests, supported DB matrix, restore test, and mobile flows.
- Priority: P1
- State: BLOCKED
- Acceptance Criteria: Exact command output and exit codes recorded; DB backup restore verified; no live DB mutation before approval.
- Dependencies: PR CI and user's local environment.
- Affected Files: Tests/workflows/docs only if defects found.
- Test Results: Not run in this session.
- Commit/PR: None.
- Implementation Notes: GitHub source API access is available; no local PHP/MySQL/browser runtime is available in this session.

## 7. New Ideas & Feature Requests

### WORKBENCH-ALBUMS-001 — Organize Workbench items into albums
- Description: Optional albums/tags for larger repair portfolios.
- Priority: P3
- State: IDEA
- Acceptance Criteria: Owner-managed albums with privacy inherited from item visibility.
- Dependencies: Workbench gallery completion.
- Affected Files: Future schema/model/view changes.
- Test Results: Not started.
- Commit/PR: None.
- Implementation Notes: Not part of the current release.

## 8. Completed Tasks

### PROFILE-REPUTATION-DESIGN-001 — Capture approved profile and reputation behavior
- Description: Record the user's decisions on social/technical profile separation, 0–5 public stars, private report, public-by-default Workbench, and automatic rank.
- Priority: P1
- State: COMPLETED
- Acceptance Criteria: Decisions documented in docs/profile-reputation-design.md.
- Dependencies: User decisions captured in project conversation.
- Affected Files: docs/profile-reputation-design.md.
- Test Results: Documentation reviewed against the source audit.
- Commit/PR: Included on feature branch.
- Implementation Notes: Numeric rank thresholds remain provisional and are tracked separately.

### PROFILE-REPUTATION-AUDIT-001 — Audit existing profile and issue architecture
- Description: Confirm existing /workbench is help-request tracking; preserve reputation events and technical skill ratings; identify reply votes separately from likes.
- Priority: P1
- State: COMPLETED
- Acceptance Criteria: Findings recorded in project docs.
- Dependencies: README and source review.
- Affected Files: README.md, docs/CURRENT_STATE.md, docs/profile-reputation-design.md.
- Test Results: GitHub source inspection completed; no runtime tests.
- Commit/PR: Included on feature branch.
- Implementation Notes: No database or local environment was changed during the audit.

### MIG-OPEN-001 — Managed migration runner (retired by greenfield decision)
- **Description:** Historical request for a managed migration runner; superseded by the later greenfield decision to remove incremental migrations entirely.
- **Priority:** P1
- **State:** CANCELLED
- **Acceptance Criteria:** Superseded. The project uses one canonical fresh-install schema; no incremental migration runner or ledger is retained.
- **Dependencies:** None; superseded by the owner's greenfield schema decision.
- **Affected Files:** Historical implementation retained in Git history; active schema lifecycle docs.
- **Test Results:** Retired by source review; no migration runner remains in the active tree.
- **Commit/PR:** Superseded on `feat/simplified-help-composer-20261214`, PR #8.
- **Implementation Notes:** The runner, ledger, manifests, and incremental SQL files were removed from the active branch after confirming fresh installs use only `database/fresh_install.sql`. The old implementation remains recoverable in Git history.

### AUD-INT-001 — Integrate audio recording, real trimming, and publishing
- **Description:** Historical audio-recording composer work, superseded by the approved single-composer design that does not record or upload new audio.
- **Priority:** P1
- **State:** CANCELLED
- **Acceptance Criteria:** No audio recorder, WAV upload policy, or audio recording UI exists in the active composer. Existing published audio playback is retained only for compatibility.
- **Dependencies:** None; the composer requirements explicitly exclude audio recording.
- **Affected Files:** Removed `app/services/AudioWavPolicy.php`, `public/js/audio-recorder.js`, and `tests/php/audio-wav-policy.php`; `app/views/issues/show.php` and legacy issue audio metadata retained for published playback.
- **Test Results (verified 2026-11-03):** Exact current `main` SHA `7baee0a19fc2147d8b7a46bc4b4d7717db776e0e` passed all three GitHub Actions workflows: PHP syntax check (run `41577446468`), Graphify dependency graph (run `41577446626`), and database fresh-install integration (run `41577446614`). All three database matrix jobs passed on MySQL 8.0, MariaDB 10.4.32, and MariaDB 10.11; each ran `draft-audio-publish-integration.php` successfully, including audio publish metadata and rollback. PHP lint, all configured PHP regression steps, JS syntax, Graphify unit/generation/determinism checks also passed. The standalone `tests/php/audio-wav-policy.php` was not included in either workflow; its validation coverage was separately reviewed and exercised in an isolated local harness. Browser/device, real microphone permissions, and live-database behavior remain unverified.
- **Commit/PR:** Integration merge commit `ee66711032ebbf3dbc1d1ee2ecab25268a41f87b`; PR #51 merged into `main` as `7437b190335dc4bffba3d6a542b0372a4e85dbca`; source PR #48 also marked merged.
- **Implementation Notes:** The direct-publish composer does not load audio recording assets. Removed the now-unreferenced WAV validation service, recorder JavaScript, and standalone WAV policy test. Legacy audio playback and metadata remain for already-published content compatibility; no new audio is accepted by the composer.

### CONS-DB-001 — Canonicalize database name in tracked configuration
- **Description:** Use `zayanhardware_db` as the only active default in application DB configuration and the sample environment; align setup/backup documentation.
- **Priority:** P1
- **State:** COMPLETED (source changes merged; runtime unverified)
- **Acceptance Criteria:** `config/database.php` fallback is `zayanhardware_db`; `.env.example` uses the same value; fresh-install and backup/restore examples use the same name; no secret is committed. Local runtime/database confirmation remains separately tracked.
- **Dependencies:** Owner confirmation of canonical repository and DB name (confirmed 2026-11-02).
- **Affected Files:** `config/database.php`, `.env.example`, `database/FRESH_INSTALL.md`, `docs/DATABASE_BACKUP_RESTORE.md`.
- **Test Results:** No PHP lint, automated tests, database integration tests, local runtime checks, or Actions were run. Static review confirmed the updated defaults and setup docs; a disposable CI DB name `zayan_fresh_install_test` remains intentionally separate. Actual local DB existence/configuration is not verified.
- **Commit/PR:** PR #49 merged into `main` as `5d1dcf841db9c1a2fd9af2415bb3d3ea98512f36`: https://github.com/abdelhamidzayansocial-wq/ZayanHardwareWebsite/pull/49.
- **Implementation Notes:** Existing local `.env` is intentionally not modified by a GitHub source change. Do not rename/create/migrate a live DB as part of this task.

### UI-ISSUE-WIZARD-001 — Split issue creation into two server-backed stages

- **Description:** Replace the single long issue composer with two distinct PHP-rendered pages using the registration wizard visual language. Stage 1 contains the title, written/audio details, and image/video attachments. Stage 2 contains post type, device/manufacturer, help category, tested steps, and final publish.
- **Priority:** P1
- **State:** COMPLETED (implementation merged; runtime acceptance pending)
- **Acceptance Criteria:** Implemented distinct authenticated server routes and URLs; Stage 1 validates and synchronizes the revisioned draft and media before continuing; Stage 2 loads only the current user's draft and validates Stage 1 title/details; Previous/continue navigation retains the same draft; existing CSRF, draft ownership, revision checks, upload policy, audio/image editing, and atomic publishing paths are reused; responsive RTL stepper added. Browser/mobile and end-to-end acceptance remain pending owner runtime testing.
- **Dependencies:** Existing revisioned PostDraft system, private draft-media routes, composer JS/editor/audio modules, device catalog, and DraftPublishingService.
- **Affected Files:** `config/routes.php`, `app/controllers/IssueController.php`, `app/views/issues/create.php`, `public/js/post-composer.js`, `public/css/post-composer.css`, `docs/post-composer-and-drafts.md`, `PLAN.md`, `UPDATES.md`, `docs/CURRENT_STATE.md`.
- **Test Results:** Static review of all 9 changed files and PR diff only. No tests, lint, browser checks, backups, database operations, migrations, or Actions were run per owner instruction. Runtime stage transition, media/audio recovery, and publish behavior remain unverified.
- **Commit/PR:** PR #5 squash-merged into `main`: https://github.com/zoba2012ahmed/zayan_hardware/pull/5. Merge commit `f09273c84ca58def4538bde210aef945f7599559`; feature head `2c4ee2c76cbc72fb9d3a32f3a90d7275f2e1c0b2`; corrective view commit `2c4ee2c76cbc72fb9d3a32f3a90d7275f2e1c0b2`.
- **Implementation Notes:** Fixed a source-review finding before merge: the tested-steps section was nested inside the Stage 1 wrapper and therefore hidden in Stage 2; it now sits inside Stage 2. No schema change or migration. Merge is source-control completion only; local runtime/deployment are not implied.

### UI-POST-EDITOR-002 — Restore and harden the post-details Markdown toolbar
- **Description:** Add the RTL CodeMirror formatting toolbar and line-aware editing behavior while preserving audio recording/WAV trimming, drafts, and managed migrations in the same application repository.
- **Priority:** P2
- **State:** COMPLETED
- **Acceptance Criteria:** Toolbar actions cover bold, italic, heading, bullet/numbered lists, quote, inline code, code block, and divider; active states track the cursor line; inline and block formatting and list continuation are implemented; textarea/draft synchronization is retained; generated bundle is committed; documentation is updated; changes are merged into the single `main` branch.
- **Dependencies:** No database work; owner explicitly instructed no tests and no backup.
- **Affected Files:** `app/views/issues/create.php`, `public/css/post-composer.css`, `public/js/post-composer.js`, `public/js/post-details-editor.entry.js`, `public/js/post-details-editor.bundle.js`, `docs/post-composer-and-drafts.md`, `PLAN.md`, `UPDATES.md`, `docs/CURRENT_STATE.md`.
- **Test Results:** No tests, browser checks, or backups were run, per owner instruction. The owner had previously run the bundle build and syntax checks before commit `9f89dc3`; no new verification is claimed. Draft save/reload and desktop/mobile behavior remain unverified.
- **Commit/PR:** PR #4 squash-merged into `main`: https://github.com/zoba2012ahmed/zayan_hardware/pull/4. Merge commit `ba1ad2e91d929dad049ab0f61f50aab4f312ba6f`; feature branch head `303f6986ceef021f70665619ab089ea1b5ff0bef`. PR #3 was closed without merging.
- **Implementation Notes:** One repository and one existing database configuration remain in place. No database was created, modified, or migrated; no backup, tests, deployment, or local filesystem operation was performed. Source-control merge only; local runtime and database state remain unverified.

### SYNC-REPO-001 — Import and validate the complete upstream project snapshot
- **Description:** Synchronize the full PHP MVC application, documentation, database schema/migrations, tests, tooling, and GitHub Actions workflows from the verified upstream main snapshot into this repository while preserving target history and adapting repository identity/handoff documentation.
- **Priority:** P1
- **State:** COMPLETED
- **Acceptance Criteria:** All 231 upstream blobs are represented at matching paths/content in the target snapshot; no target-only tracked files are silently discarded; all three workflow files are present and unchanged from upstream; README/AI_CONTEXT/PLAN/CURRENT_STATE identify this repository as the working target; no secrets, `.env`, runtime uploads, logs, or private user data are introduced; target PR is reviewed and target-main CI is verified before claiming ready.
- **Dependencies:** Target GitHub write access; review of target-main baseline; Actions usage allowance for target CI.
- **Affected Files:** Full tracked source tree; `.github/workflows/*`; `README.md`, `AI_CONTEXT.md`, `PLAN.md`, `UPDATES.md`, `docs/CURRENT_STATE.md`.
- **Test Results:** Upstream exact commit `7baee0a19fc2147d8b7a46bc4b4d7717db776e0e` passed PHP workflow run `41577446468`, Graphify `41577446626`, and DB matrix `41577446614` (MySQL 8.0, MariaDB 10.4.32, 10.11). Target PR #1 checks passed on `a2f134815c297a1354daaa997487f450357c4320`: PHP run `41582709936`, Graphify `41582709881`, DB matrix `41582709948`. After merge, target `main` commit `f187904361df51cd9e9d589b1acd228b81cb63d0` passed PHP run `41582836947`, Graphify `41582836873`, and DB matrix `41582836974`.
- **Commit/PR:** Branch `sync/full-project-from-upstream-20261103`; PR #1 merged: https://github.com/zoba2012ahmed/zayan_hardware/pull/1. Merge commit `f187904361df51cd9e9d589b1acd228b81cb63d0`.
- **Implementation Notes:** Target baseline SHA `7ec6c4844df85be07573e29e10debba557871880`; upstream snapshot SHA above. Preserved target Git history; no force-push or direct-main update. All 231 blobs / 278 tree entries are present on target main. No target-only paths existed before synchronization. All three workflow files match upstream byte-for-byte. Historical PR links in imported docs refer to the upstream repository unless explicitly stated otherwise.

### AUDIT-REPO-DIFF-001 — Compare both connected GitHub repositories and verify current main
- **Description:** Compare the connected primary repository with `zoba2012ahmed/zayan_hardware`, preserve all source, and verify the merged audio feature and CI evidence.
- **Priority:** P1
- **State:** COMPLETED
- **Acceptance Criteria:** Compare complete Git trees and blob SHAs; identify unique files; verify current main Actions; review audio migration policy; record exact test evidence without triggering unnecessary CI.
- **Dependencies:** Read access to both connected GitHub repositories.
- **Affected Files:** Documentation only; no product source or workflow YAML changed.
- **Test Results:** Primary tree 278 entries / 231 blobs; comparison tree 128 entries / 108 blobs. All 108 comparison blobs exist in primary; zero comparison-only files; 123 primary-only blobs; only README.md differs among shared file blobs. Current main SHA `7baee0a19fc2147d8b7a46bc4b4d7717db776e0e` passed PHP, Graphify, and database integration workflows; three DB engines passed, including audio publish/rollback integration. Isolated WAV policy test harness passed; no live DB or browser/device test performed.
- **Commit/PR:** Documentation record on `audit/verify-main-audio-20261103`; no PR opened because Actions billing allowance could not be verified.
- **Implementation Notes:** No files were copied from the comparison repository because it contained no unique blobs. No source branches were deleted, no migrations were applied, and no workflows were modified or manually rerun.


- **CONS-DB-001 (partial source implementation, 2026-11-02):** Updated `config/database.php`, `.env.example`, `database/FRESH_INSTALL.md`, and `docs/DATABASE_BACKUP_RESTORE.md` to use `zayanhardware_db`. Verification remains pending; do not mark runtime connectivity as complete.
- **Repository identity correction (2026-11-02; superseded 2026-11-03):** `AI_CONTEXT.md` was updated to `zayanfordesign/ZayanHardwareWebsite` based on the then-recorded owner confirmation. The connected repository, merged PR history, and current canonical target were re-verified on 2026-11-03 as `abdelhamidzayansocial-wq/ZayanHardwareWebsite`; the earlier identity is historical and superseded.


## 9. Technical Decisions

- Public interaction score is 0–5, starts at 5.0, is clamped, and uses an exponential 90-day decay over an immutable event ledger.
- Rating events: owner-confirmed solution +0.200; timely reply +0.050; owner follow-up +0.050; qualifying comment +0.005 once per member per post; like given +0.005; like received +0.010; overdue actionable response -0.100 after 24 hours.
- Like anti-farming: no self-likes, 7-day reciprocal-pair cooldown, five like-given events/day cap, and compensating events for removed likes only when a bonus was actually issued.
- Community points/rank use reputation_events; interaction stars use interaction_rating_events; technical skill scores use their existing tables. These are separate concepts.
- Rank thresholds: 0 / 10 / 30 / 75 / 150 points (provisional pending owner confirmation).
- Workbench items default public; each item can be hidden, edited, or soft-deleted by its owner. Image files remain private-backed and are streamed only after server-side visibility checks.
- Pause/resume uses issues.paused_at; response timer excludes paused duration through issue_replies.owner_response_started_at.
- A reply's «نجح الحل» label is owner-only and available only after accepting the reply; it does not resolve the issue. Owner repair confirmation is still required.
- Fresh-install schema is for empty DB only. Existing DB upgrade must use the backup-first CLI upgrader.
- No destructive migrations, no production data in tests, no direct commits to main, and no PR merge without explicit user approval.

## 10. Testing & Verification

- Added tests/php/profile-reputation-policy.php for schema/upgrader, private gallery authorization, privacy controls, and rating formula.
- Added tests/php/post-lifecycle-policy.php for reply outcomes, pause/resume, response timers, anti-farming, and private report.
- PHP lint workflow includes both policy tests.
- Database workflow includes new table/column/trigger assertions, issue-like uniqueness, Workbench/rating constraints, and the backup-first upgrader.
- Executed locally: None in this session.
- CI: Tested SHA `dc7536105733b93a22b0aed41da88af5ea22f8fc` is green: PHP lint/policy, Graphify, and three-engine DB integration with backup restore. Draft PR #10 remains open and unmerged.
- Mobile/browser E2E: Not run.
- Database: No local or production database was changed.

## 11. GitHub References

- Repository: https://github.com/zoba2012ahmed/zayan_hardware
- Main: unchanged by this feature branch.
- PR #9: https://github.com/zoba2012ahmed/zayan_hardware/pull/9 — Draft/open/unmerged; base main; head fix/post-composer-reliability-20261217.
- Current feature branch: feat/profile-reputation-workbench-20261217.
- Feature branch base SHA: e9eb486cc75a6bf664cb271b7b73a2c271c716a0.
- Latest checkpoint before this plan rewrite: 66c34c652c5e539ff41f5eae41281f362c10e035.
- Profile feature PR: not opened.
- Merge status: not merged.

## 12. Next Priority

Complete the final source review and correct any static-policy issues, then open one stacked PR against fix/post-composer-reliability-20261217 to run PHP and MySQL/MariaDB CI. Do not provide the user's single local update command until CI and backup-restore verification pass; do not merge without explicit approval.