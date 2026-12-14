# Zayan Hardware — Project Plan

> Single source of truth for project status, active work, backlog, bugs, decisions, verification, and next priority. Updated: 2026-11-04.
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
- Private uploads/logs remain outside `public/`; database migrations are not automatically applied by the application.
- Fresh install: `database/fresh_install.sql` only against a newly created empty database. Existing-database adoption requires backup, isolated restore, schema comparison, and explicit reviewed plan.

## 3. Current Project Status

- Working repository `zoba2012ahmed/zayan_hardware` `main` includes the editor toolbar merge commit `ba1ad2e91d929dad049ab0f61f50aab4f312ba6f` (PR #4). PR #3 was superseded and closed without merging. The complete source snapshot, audio/WAV behavior, drafts, and managed migration runner remain in the same repository. No database or local runtime state was changed.
- PR #49 (`chore/repository-db-name-consolidation`) was squash-merged on 2026-11-02. It sets the DB default and sample environment to `zayanhardware_db`, aligns fresh-install and backup/restore examples, corrects the canonical repository reference, and adds this plan.
- Merge is source-control completion only; local `.env`, actual DB existence/connectivity, and local workspace state remain unverified.
- Owner's local checkout and folders under `/opt/lampp/htdocs/` are not accessible through the current GitHub connection. Local workspace inventory, data reconciliation, and archive/removal remain unverified and unperformed.
- No live database was queried or changed. No tests or GitHub Actions were run for this consolidation.

## 4. Active Tasks

### MIG-OPEN-001 — Make managed migrations usable across explicitly selected databases
- **Description:** Implement a CLI-only managed migration workflow that can target any explicitly configured MySQL/MariaDB database, inspect its real schema, and support safe adoption of compatible existing installations without assuming that historical SQL files were applied. The owner's request is to work directly on `main` and not run tests for this task.
- **Priority:** P1
- **State:** IN REVIEW
- **Acceptance Criteria:** The target database identity is printed and must be explicitly confirmed; supported MySQL/MariaDB versions are checked; fresh empty databases use only the consolidated fresh-install path; existing databases are schema-fingerprinted and can be adopted only after exact compatibility and backup/recovery prerequisites are satisfied; migration files are immutable and checksum-verified; execution is serialized, ordered, auditable, and stops on partial failure; historical migrations 000–019 are never blindly replayed; no browser SQL execution or automatic live-database mutation is introduced.
- **Dependencies:** Inspect the complete ledger schema, migration files, supported DB versions, backup/restore procedure, and local target configuration. Owner must identify/confirm the intended database before any actual migration is executed.
- **Affected Files:** `bin/managed-migrate.php`, `database/managed_migrations/README.md`, `docs/MIGRATION_READINESS.md`, `docs/ADMIN_DATABASE_DIAGNOSTICS.md`, `PLAN.md`, `UPDATES.md`, `docs/CURRENT_STATE.md`.
- **Test Results:** Per owner instruction, no tests were run. No PHP lint, integration, database, browser, or runtime result is claimed. Production/database execution remains pending.
- **Commit/PR:** Direct commits to `main`: runner `5a8b92f`; hardening `bc6cfd0`, `08998de`, `b84c189`, `f69cb4c`; docs `9b7a021`, `e081a3f`, `2572cc9`. No PR opened, per owner request.
- **Implementation Notes:** Added CLI-only `status`, `inspect`, `adopt`, and `apply`; explicit database selection; schema fingerprint; operator-confirmed existing-database baseline adoption; per-database advisory lock; JSON migration manifests with prerequisites/pre/postcondition scalar checks and recovery notes; SHA-256 pinning; monotonic sequence enforcement; applying/applied/failed ledger states; persistent operation audit. Historical 000–020 and fresh-install SQL are never replayed by the runner. Adoption records a human-reviewed fingerprint; it does not independently prove historical schema equivalence. Backup flags are operator attestations, not backup-file verification. No database has been created or modified and no migration has been executed.


### AUD-INT-001 — Integrate audio recording, real trimming, and publishing
- **Description:** Bring PR #48's audio recorder, real mono 16 kHz PCM16 WAV trimming, private original/rendered media separation, draft persistence, server validation, and publish rollback into the current main baseline.
- **Priority:** P1
- **State:** IN PROGRESS
- **Acceptance Criteria:** Audio source and schema changes are present on `main`; canonical DB defaults from PR #49 remain intact; duplicate lowercase `plan.md` is excluded; migration 020 follows the documented historical-migration policy; PHP/JS and disposable-DB tests pass on the exact current main SHA; browser/device acceptance is recorded before release.
- **Dependencies:** Browser/device acceptance; restore-tested disposable DB; review of migration policy and Actions budget.
- **Affected Files:** `.github/workflows/database-migrations.yml`, `app/controllers/DraftController.php`, `app/controllers/IssueController.php`, `app/models/PostDraft.php`, `app/services/AudioWavPolicy.php`, `app/services/DraftPublishingService.php`, `app/views/issues/create.php`, `database/fresh_install.sql`, `database/migrations/020_audio_original_and_rendered_files.sql`, `public/css/post-composer.css`, `public/js/audio-recorder.js`, `public/js/post-composer.js`, and focused PHP tests/docs.
- **Test Results (verified 2026-11-03):** Exact current `main` SHA `7baee0a19fc2147d8b7a46bc4b4d7717db776e0e` passed all three GitHub Actions workflows: PHP syntax check (run `41577446468`), Graphify dependency graph (run `41577446626`), and database fresh-install integration (run `41577446614`). All three database matrix jobs passed on MySQL 8.0, MariaDB 10.4.32, and MariaDB 10.11; each ran `draft-audio-publish-integration.php` successfully, including audio publish metadata and rollback. PHP lint, all configured PHP regression steps, JS syntax, Graphify unit/generation/determinism checks also passed. The standalone `tests/php/audio-wav-policy.php` was not included in either workflow; its validation coverage was separately reviewed and exercised in an isolated local harness. Browser/device, real microphone permissions, and live-database behavior remain unverified.
- **Commit/PR:** Integration merge commit `ee66711032ebbf3dbc1d1ee2ecab25268a41f87b`; PR #51 merged into `main` as `7437b190335dc4bffba3d6a542b0372a4e85dbca`; source PR #48 also marked merged.
- **Implementation Notes:** The GitHub merge API rejected PR #48 because of conflicts. A merge commit was assembled on a dedicated branch with current main as first parent and the audio feature head as second parent. Feature code/schema/docs were overlaid while preserving PR #49's canonical DB config and docs; the duplicate lowercase `plan.md` was not carried over. Migration 020 was reviewed against `database/managed_migrations/README.md` and `docs/MIGRATION_READINESS.md`: its current location in `database/migrations/` is correct until the managed CLI runner is ready. It mirrors columns already present in `database/fresh_install.sql` for fresh installs and is intended only for a verified schema-at-019 upgrade. It has not been applied to any owner database.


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

### RESET-ENV-001 — Provision a clean database and isolated media environment
- **Description:** The owner requests a completely clean application starting state, including removal of old account/content/media data. The repository's mandatory preservation policy prohibits physical deletion of published technical knowledge, replies, diagnostics, repair outcomes, attachments, edit history, reputation, audit history, and referenced private media. Deliver the clean start by archiving and verifying the old database/media, provisioning a separate empty schema from `database/fresh_install.sql`, and switching the application to a separately provisioned empty private-storage root. Keep the old state sealed for rollback; no destructive truncation/drop is authorized by the current repository policy.
- **Priority:** P1
- **State:** BLOCKED
- **Acceptance Criteria:** Confirm XAMPP local DB identity and project path; inspect schema, foreign keys, triggers, storage references, and current migrations; establish one authoritative fresh-install SQL/schema source; remove obsolete migration SQL and legacy data structures only after dependency review; create a clean local schema and storage root; bootstrap the first administrator through the guarded CLI; verify registration, login, both post types, image upload, and private-media authorization. Destructive actions must be limited to the confirmed local development database/storage.
- **Dependencies:** Read/write access to the owner's XAMPP filesystem and MySQL; confirmed project path and database identity; source-level schema/storage dependency review.
- **Affected Files:** `docs/DATABASE_CLEAN_START.md`, `docs/DATABASE_BACKUP_RESTORE.md`, `docs/STORAGE_RECOVERY_RUNBOOK.md`, deployment `.env` (DB_NAME and supported storage setting only), and operational backup/media locations.
- **Test Results:** GitHub source/doc review only. No live DB or filesystem access is available here. No backup, restore, DB creation, migration, storage operation, or deployment was performed.
- **Commit/PR:** Branch `feat/simplified-help-composer-20261214`; clean-start runbook commit `ec8ae2517bba8fcf031134e2da4b1fafce910021`; PR #8 remains draft and unmerged.
- **Implementation Notes:** User explicitly approved removing old information. The current repository rules still state never to physically delete published technical posts, replies, diagnostics, repair results, schematics, attachments, edit history, reputation, or audit history. Until those project rules are formally revised through a reviewed policy change, use an empty new environment plus a verified sealed archive rather than DROP/TRUNCATE/rm. A database dump does not include private media; back them up separately.

## 5. Backlog
### GIT-GUARD-001 — Protect main and require the quality-gate workflows
- **Description:** Configure repository rules for `main` so direct pushes/deletions are blocked and reviewed pull requests require PHP syntax, Graphify, and database integration checks.
- **Priority:** P1
- **State:** PENDING
- **Acceptance Criteria:** A repository ruleset or branch protection rule targets `main`; require pull requests and the three named status checks; block force pushes and branch deletion; verify the effective rules after saving.
- **Dependencies:** Owner approval for repository governance settings; confirm exact required-check names and merge policy.
- **Affected Files:** GitHub repository settings/rulesets; no application source files.
- **Test Results:** Read-only GitHub API inspection reports `main.protected=false` and repository rulesets `[]` as of 2026-11-03. No settings were changed.
- **Commit/PR:** None; repository settings task.
- **Implementation Notes:** This is a governance gap, not an application test failure. Keep Actions workflows enabled; do not require a check that cannot run while Actions quota is exhausted without a documented owner-approved fallback.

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
- **State:** IN PROGRESS
- **Acceptance Criteria:** Inventory every SQL file, table, trigger, FK, migration ledger, model query, test fixture, and setup reference; choose one schema source; make fresh install deterministic on supported MySQL/MariaDB; remove only proven-dead SQL and code; update docs/CI; validate on disposable DB engines and XAMPP; no legacy migration execution is needed for the clean local baseline.
- **Dependencies:** Read-only source/schema inventory and full source checkout; local XAMPP access for runtime verification.
- **Affected Files:** `database/**`, `bin/managed-migrate.php`, DB models/services, setup docs, tests, CI workflows, `PLAN.md`, `UPDATES.md`, `docs/CURRENT_STATE.md`.
- **Test Results:** Not run. GitHub-only source review so far.
- **Commit/PR:** Current work remains on `feat/simplified-help-composer-20261214`; no separate DB architecture PR yet.
- **Implementation Notes:** Do not blindly delete all SQL: a fresh-install schema is required to create the database. Retire obsolete upgrade scripts only after the schema is consolidated and all active references are updated.



### COMPOSER-HELP-001 — Rebuild the post creation and publishing architecture
- **Description:** Treat this as a greenfield redesign of the create/publish flow: replace the current multi-stage composer and draft-centric architecture with a direct, single-screen composer. Breaking changes to obsolete create-flow internals are allowed after dependency review; preserve published content and unrelated workflows. A compact post-type selector at the top defaults to `help_request` and also offers `knowledge_share`. The same composer structure is retained for both types; only labels, placeholders, helper copy, and type-specific outcome/reputation behavior change.
- **Priority:** P1
- **State:** IN PROGRESS
- **Acceptance Criteria:**
  - One unified writing surface; no visible title field, wizard stages, or mandatory device/category/steps/media fields. A short problem/explanation alone is sufficient to submit, subject to safe server-side length and abuse validation.
  - Remove draft functionality from the post-creation experience entirely: no draft creation, draft save/load/restore, autosave, synchronization, revision polling, or draft-related UI/state in the new composer. Publishing is direct from the single composer.
  - Audit all draft/synchronization code dependencies before removing shared code. Remove obsolete draft-only routes/services/assets only when confirmed unused by editing, publishing, or other workflows. Do not break existing published-post editing or secure media handling.
  - The owner authorizes a radical create-flow redesign and says current information is not important. Published technical history, replies, repair outcomes, reputation/audit records, and referenced private media remain protected by repository policy. Active draft routes/UI are removed; legacy classes/tables/files are retained until a complete dependency/retention review. No historical rows/files are purged.
  - The type selector is visible at the top, defaults to Help Request, and can switch to Knowledge Sharing without clearing the body, selected device, steps, or images.
  - Device and Steps are toggleable composer sections: first click selects/shows the section; clicking again deselects/hides it. Both are optional and their content remains safe while the user edits the post type or other sections.
  - The image control supports multiple images. Each selected image is previewed in an organized attachment area and can be individually removed or replaced before publishing. No audio recording in this composer.
  - Steps are optional and rendered as an editable ordered list within the same composer, not as a separate wizard page or mandatory field.
  - Placeholder and helper text adapt to Help Request versus Knowledge Sharing without changing the overall layout.
  - Help Request retains the existing correct-solution selection and associated points/reputation behavior. Knowledge Sharing does not expose a correct-solution selector and does not award points for selecting a correct solution.
  - Backend authorization, CSRF, rate limiting, upload MIME/size/path validation, private storage, safe rendering, and existing content-history/data-preservation guarantees remain enforced server-side.
  - Existing posts, replies, attachments, drafts, edit flows, and historical records are not deleted or invalidated. Add a forward-only schema migration for the new `knowledge_share` content type and optional structured steps. Do not execute it against any owner database from this workflow.
- **Dependencies:** Review current routes, IssueController validation, ContentWriteService, DraftPublishingService, upload/edit services, schema constraints, correct-solution/reputation logic, and existing composer assets. Confirm the final type-specific copy and compatibility behavior before implementation.
- **Affected Files:** `PLAN.md`, `UPDATES.md`, `docs/CURRENT_STATE.md`, `docs/post-composer-and-drafts.md`, `app/controllers/IssueController.php`, `app/controllers/FeedController.php`, `app/models/Issue.php`, `app/services/ContentWriteService.php`, `app/views/issues/create.php`, `app/views/issues/show.php`, `app/views/my-posts/index.php`, `public/js/post-composer.js`, `public/css/post-composer.css`, `config/routes.php`, `database/fresh_install.sql`, `database/managed_migrations/021_knowledge_share_content_type.sql`, and its JSON manifest.
- **Test Results:** `node --check` on a local copy of the new composer JS exited 0; `php -l` on a local copy of the new create view exited 0; `php -l` on isolated copies of the new controller methods and Issue::create method exited 0. These are syntax-only checks of copied snippets, not a full checkout lint. No automated tests, disposable DB integration, browser/device acceptance, CI, or migration execution has been performed.
- **Commit/PR:** Branch `feat/simplified-help-composer-20261214`; draft PR #8: https://github.com/zoba2012ahmed/zayan_hardware/pull/8; not merged.
- **Implementation Notes:** Owner explicitly authorizes radical architectural/UI changes within the create/publish feature. Do not preserve obsolete wizard/draft abstractions merely for backward compatibility. Remove or replace old create-flow internals where safe; retain published-post read/edit compatibility and protect historical data. Device and Steps controls use selected/unselected toggle states. Multiple image previews must support per-image removal/replacement. Type switching changes copy and type-specific solution/points behavior, not the composer structure. Do not restore the previous title field, rich-text B/H toolbar, audio recording, mandatory category/device requirements, autosave, or wizard flow unless the owner explicitly revises this specification.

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

- GitHub source changes were committed through the GitHub API on the feature branch.
- No PHP lint, automated tests, database integration tests, local runtime checks, or GitHub Actions were executed for this task.
- Required before merge: inspect complete branch diff; run targeted source checks when available; verify every active DB config reference; owner-local read-only DB identity/schema check.
- CI usage policy: read `docs/github-actions-policy.md` and verify current billing budget before triggering Actions. Do not assume the historical reset or spending budget is current.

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

Next priority: reconcile the owner's existing local checkout with the merged `main` source without overwriting local changes. Do not run tests, backups, migrations, or database operations unless the owner changes that instruction.
