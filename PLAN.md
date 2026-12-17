# Zayan Hardware — Project Plan

> Single source of truth for project status, active work, backlog, bugs, decisions, verification, and next priority. Updated: 2026-12-17.
> Official branch: `main` at `d1707300b60f0668a9ca6ebc0982411a27149c9b`. PR #8 was merged on 2026-12-17; follow-up reliability work is tracked separately on a short-lived feature branch.
> Working repository: `zoba2012ahmed/zayan_hardware`; default branch: `main`. Upstream snapshot: `abdelhamidzaysocial-wq/ZayanHardwareWebsite` at `7baee0a19fc2147d8b7a46bc4b4d7717db776e0e`. Target baseline before sync: `7ec6c4844df85be07573e29e10debba557871880`; synchronized target main: `f187904361df51cd9e9d589b1acd228b81cb63d0` (PR #1); task documentation head: `0ace3e315ad520ea68955f9bce3203a0d9460b5e`.

## 1. Project Overview

- Product: Zayan Hardware — Arabic-first RTL technical community for mobile hardware repair, board-level diagnosis, measurements, schematics, and repair outcomes.
- Stack: PHP 8.2+ MVC, MySQL/MariaDB, vanilla JavaScript/CSS, PWA/Web Push.
- Public document root: `public/`.
- Product boundaries: no CRM/customer management or mobile software-repair scope without explicit owner approval.
- Development-data lifecycle (owner decision, 2026-12-14): the current XAMPP project is pre-launch and contains no real user information; the owner explicitly authorizes discarding the old local database contents and uploaded media. This authorization applies to the local development reset, not to any future production/customer data. Preserve the application schema source and recreate a clean database baseline.

## 2. Current Architecture

- Request flow: `public/index.php` → Core bootstrap/router → Controllers → Services/Models → PDO database → Views.
- Route declarations: `config/routes.php`.
- Runtime configuration: `config/database.php` reads `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, and `DB_PASS` through `App::env()`.
- Canonical intended database name: `zayanhardware_db`.
- Environment template: `.env.example`; real `.env` is local/private and must never be committed or exposed.
- Private uploads/logs remain outside `public/`; the repository has no incremental migration runner or upgrade SQL. The canonical fresh-install schema is imported manually into a new empty database.
- Fresh install: `database/fresh_install.sql` only against a newly created empty database. Existing-database adoption requires backup, isolated restore, schema comparison, and explicit reviewed plan.

## 3. Current Project Status

- `main` is the official branch; PR #8 was merged on 2026-12-17. Follow-up direct-publish reliability work is isolated on `fix/post-composer-reliability-20261217`, based on main SHA `d1707300b60f0668a9ca6ebc0982411a27149c9b`. The existing single-screen direct-publish composer remains the only publishing path.
- PR #49 (`chore/repository-db-name-consolidation`) was squash-merged on 2026-11-02. It sets the DB default and sample environment to `zayanhardware_db`, aligns fresh-install and backup/restore examples, corrects the canonical repository reference, and adds this plan.
- Merge is source-control completion only; local `.env`, actual DB existence/connectivity, and local workspace state remain unverified.
- Owner's local checkout and folders under `/opt/lampp/htdocs/` are not accessible through the current GitHub connection. Local workspace inventory, data reconciliation, and archive/removal remain unverified and unperformed.
- No live XAMPP database was queried or changed. The current feature branch's PHP, Graphify, and fresh-install database CI results are recorded under DB-RESET-ARCH-001; local browser/runtime acceptance remains pending.

## 4. Active Tasks

### PROFILE-REPUTATION-001 — Redesign member profiles, reputation, and Workbench
- **Description:** Reorganize member profiles into a social identity, authored posts, useful contributions, a public-by-default Workbench gallery, and an optional technical profile. Add unified account settings and a transparent interaction rating/reputation model while preserving the existing reputation ledger and technical skill data.
- **Priority:** P1
- **State:** IN PROGRESS
- **Acceptance Criteria:**
  - Profile identity shows avatar, display name, @username, biography, automatically assigned community rank (member may hide it), public interaction rating from 0–5 stars, and last activity that can be disabled in settings.
  - “My Posts” contains only posts authored by the member (help requests and knowledge shares); “My Contributions” contains accepted solutions/useful contributions only, separate from original posts.
  - “My Workbench” is a public-by-default gallery of the member’s actual work images; no description is mandatory. Each work item supports comments and likes, and its owner can edit, hide/show individually, or delete it.
  - Technical profile (specialization/devices and any retained experience/workshop fields) is separate from social identity; member controls its visibility and edits it in unified account settings.
  - One organized account-settings area covers account identity, technical profile, privacy, private rating/points report, Workbench management, security/sessions, and account actions.
  - Interaction rating is always on a 0–5 scale, starts at 5, and is public; detailed rating/points history is private to the account owner. Recent behavior weighs more than old behavior. Positive and negative factors are explainable, meaningful, and resistant to farming; likes given/received have limited differentiated weight; duplicate comments on one post do not multiply credit; confirmed accepted solutions have a distinct reward.
  - Rating measures interaction and follow-through, never technical skill. Use a bounded, auditable event ledger with unique source-event keys and time decay; positive behavior restores lost stars toward 5, while negative behavior lowers the score gradually. Positive events cannot exceed 5 and raw like/comment volume cannot dominate.
  - Count at most one qualifying comment contribution per member per original post, regardless of reply count. Exclude comments that do not require a response from response-delay penalties. Only the post owner confirms a successful repair; only that confirmation can award the accepted-solution outcome.
  - Community points/rank remain based on reputation_events; interaction stars are computed separately from their own auditable events. Both may respond to meaningful activity, but neither is a proxy for technical skill.
  - Community points/rank and interaction stars remain conceptually distinct despite using the same underlying community activity signals. Rank is automatic and based on community points, not technical skill.
  - Preserve the existing reputation_events ledger and historical events; do not create a parallel points system. Do not conflate technical skill ratings with interaction stars.
  - All new/changed data access enforces server-side authentication, authorization, CSRF, validation, safe media handling, and rate limits. Any schema change requires reviewed fresh-install schema updates, safe data-preservation strategy, and tests; no production data or live DB changes.
- **Dependencies:** Complete review of profile/account routes, controllers, models, views, existing reputation_events behavior, reply_votes, technician_profiles, user skill tables, and media storage/security. Define rating formula and event semantics before implementation. Review PR #9 base work and keep it separate.
- **Affected Files:** `PLAN.md`, `UPDATES.md`, `docs/CURRENT_STATE.md`, `docs/profile-reputation-design.md`, `docs/profiles-personal-help.md`, `README.md`; implementation paths include profile/account controllers, models/services/views, routes, public assets, database/fresh_install.sql, safe local upgrade tooling, and focused tests.
- **Test Results:** Added PROFILE_REPUTATION_V1 schema/upgrader, private-backed Workbench gallery endpoints and profile UI, per-item privacy, likes/comments, social profile privacy controls, 0–5 rating display, and owner-confirmed solution contributions. Static regression policies and MySQL/MariaDB fresh-install assertions added for profile, likes, replies, pause/resume, and the backup-first upgrader; execution awaits PR CI. No local mobile E2E yet.
- **Commit/PR:** Branch `feat/profile-reputation-workbench-20261217`, created from PR #9 head `e9eb486cc75a6bf664cb271b7b73a2c271c716a0`; no PR opened.
- **Implementation Notes:** WorkBench visibility decision confirmed: public by default, with per-item hide/show and delete controls. Existing `/workbench` is currently the member's help-request tracking dashboard (`Issue::workbench`), not a gallery; preserve it and add a distinct gallery area. Existing public profile currently mixes technical fields and skill assessment with social identity. Existing `reputation_events` is a points ledger and `reply_votes` are helpful votes, not general post likes; do not repurpose either. The canonical schema is fresh-install-only, with no incremental migration runner, so any required schema change needs an explicit safe local update path before the one-command deployment handoff. Do not modify or merge PR #9 as part of this task. Preserve owner-local changes; no local checkout or database was accessed.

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


### POST-LIFECYCLE-001 — Add reply outcomes, owner controls, and response activity indicators
- **Description:** Complete the requested interaction lifecycle on help posts and knowledge shares without weakening existing owner-confirmed repair acceptance.
- **Priority:** P1
- **State:** PENDING
- **Acceptance Criteria:**
  - Replies support the prepared outcome labels: «يوجد خطأ»، «لم ينجح»، «نجح الحل»، and «لم تتم التجربة»; the post owner alone can confirm repair success, and a reply label alone never marks the issue resolved or awards a solution reward.
  - The post owner's overflow menu supports edit, delete/soft-delete, pause/resume, and allowed status changes. Pausing blocks all new replies, diagnostics, votes, and other interactions while retaining the post and its history; the owner can resume it.
  - A response-activity indicator is based on the oldest reply that genuinely requires an owner response: green when none are pending, yellow from 1 hour, red from 24 hours. Exclude closed/paused posts and comments that do not need a response.
  - Reply-speed rewards are idempotent, fair, and protected against self-replies, duplicate events, and artificial activity.
  - All mutations enforce CSRF, authentication, owner/object authorization, validation, rate limits, and transactional event writes.
- **Dependencies:** Review existing issue/reply lifecycle, current result confirmation, notification behavior, and the rating/points event model. Add schema only through the reviewed canonical fresh-install path plus a safe existing-local-database upgrade plan.
- **Affected Files:** config/routes.php, app/controllers/IssueController.php, app/models/Issue.php, app/views/issues/show.php, relevant issue CSS/JS, database/fresh_install.sql, focused PHP/database tests, PLAN.md, UPDATES.md, and security documentation.
- **Test Results:** Not started; source audit confirms current status lifecycle exists but pause state, reply outcome metadata, and response-activity rules need implementation.
- **Commit/PR:** To be implemented on feat/profile-reputation-workbench-20261217; no PR opened.
- **Implementation Notes:** Preserve the existing one-time accepted-solution reward and owner confirmation flow. Never treat a reply's self-selected status as proof that a repair succeeded.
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

## 6. Bugs & Technical Debt

- **DB-name drift:** Tracked default and sample environment previously used `zayan_hardware`; primary defaults were changed on the current branch, but full-tree/local audit remains pending.
- **Repository metadata drift:** `AI_CONTEXT.md` previously named a different GitHub owner; corrected to the owner-confirmed canonical repository on this branch.
- **Local/GitHub divergence:** Historical handoff says local checkout is on `local/audit-update-20261031` with modified/untracked files. Re-verify before any local Git operation.
- **Backup/media assurance:** Historical backup path/hash is not proof of current existence or successful restore; private-media backup remains unverified.

## 7. New Ideas & Feature Requests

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

## 8. Completed Tasks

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

- Canonical GitHub repository: `abdelhamidzayansocial-wq/ZayanHardwareWebsite` (verified against the connected GitHub account and merged PR history on 2026-11-03). Historical references to `zayanfordesign/ZayanHardwareWebsite` are stale and superseded.
- Official local folder, per owner: `/opt/lampp/htdocs/zayan_hardware`.
- Canonical database name requested by owner: `zayanhardware_db`.
- Default Git workflow is a dedicated feature branch. For MIG-OPEN-001 only, the owner explicitly overrode that rule and requested direct commits to `main`; do not generalize this one-task override to future work.
- Never overwrite owner-local changes or delete workspace folders before inventory, reconciliation, and verified archive.
- Keep secrets in local environment only; commit only safe templates.
- No destructive DB operations, migrations, or production-data writes as part of this consolidation.

## 10. Testing & Verification

- Final verified source commit for the greenfield schema retirement: `39325d680bd3de5fdd565940d9f93d3d25b1e04e`.
- PHP syntax check passed: GitHub Actions run `49201991954`.
- Graphify dependency graph passed: GitHub Actions run `49201991857`.
- Fresh-install database integration passed: run `49201991882`; MySQL 8.0, MariaDB 10.4.32, and MariaDB 10.11 all succeeded.
- Static source inventory confirmed 36 CREATE TABLE statements match the 36 CI expected tables and all 29 expected triggers are present. No incremental migration paths, migration ledger, draft tables, or unused recorder assets remain.
- XAMPP database identity, local `.env`, upload root, browser behavior, and local reset have not been verified or changed.
- CI usage policy: read `docs/github-actions-policy.md`; do not trigger repeated runs solely for documentation changes.

## 11. GitHub References

- Repository: https://github.com/abdelhamidzayansocial-wq/ZayanHardwareWebsite
- Target main before synchronization: `7ec6c4844df85be07573e29e10debba557871880`.
- Target main after synchronization: `f187904361df51cd9e9d589b1acd228b81cb63d0`.
- Working branch: `chore/repository-db-name-consolidation`
- PR #49: https://github.com/abdelhamidzayansocial-wq/ZayanHardwareWebsite/pull/49 — merged as `5d1dcf841db9c1a2fd9af2415bb3d3ea98512f36`.
- PR #51: https://github.com/abdelhamidzayansocial-wq/ZayanHardwareWebsite/pull/51 — audio integration merged as `7437b190335dc4bffba3d6a542b0372a4e85dbca`.
- PR #52: https://github.com/abdelhamidzayansocial-wq/ZayanHardwareWebsite/pull/52 — documentation follow-up merged as `7baee0a19fc2147d8b7a46bc4b4d7717db776e0e`.
- Current verification runs on `7baee0a19fc2147d8b7a46bc4b4d7717db776e0e`: PHP `41577446468`, Graphify `41577446626`, database matrix `41577446614`.
- PR #48 (audio recording/trimming): source was integrated on `integration/audio-feature-merge-20261103` as merge commit `ee66711032ebbf3dbc1d1ee2ecab25268a41f87b`. PR #51 merged the integration branch into `main` as `7437b190335dc4bffba3d6a542b0372a4e85dbca` on 2026-11-03. GitHub also marks source PR #48 merged through the second parent commit `ee66711032ebbf3dbc1d1ee2ecab25268a41f87b`.

## 12. Next Priority

Next priority: finish remaining post lifecycle coverage and review the new private rating report, then open one PR for CI verification. PR #9 remains a separate draft release gate. Keep POST-LIFECYCLE-001 queued for reply outcomes, pause/resume, and response-activity work. PR #9 remains a separate draft release gate.
