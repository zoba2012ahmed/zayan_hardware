
### Publish CTA and input focus treatment (2026-12-21)
- The submit row contains the publish/save button only; no helper sentence is shown beside it.
- The publish icon is sized independently from the label and enlarged for mobile, with a comfortable button height.
- The orange CTA uses the existing soft orange surface and accessible darker orange text tokens.
- Text inputs and textareas use the warm cream `--color-bg` surface (not white). Focus is shown with a quiet green border and soft green ring using semantic tokens.

### Multi-image selection and primary image (2026-12-21)
- Clicking the media heading («الصور» in the regular composer or «صور العمل» in the workshop flow) and the gallery icon both open the same `multiple` file picker.
- The first selected image is the default primary image and is visibly marked «أساسية». Every image thumbnail opens the per-image action dialog: preview, crop, delete, or set as primary.
- Setting a new primary image moves it to index 0 in the upload FileList. Deleting index 0 naturally promotes the next selected image. Existing maximum of eight images and MIME/size/server validation remain unchanged.
- The browser picker may allow selecting several images in one operation; adding more later appends them while retaining the current primary unless the user explicitly changes it.

### Unified main field and concise text limits (2026-12-21)
- The regular composer uses one main field wrapper for the device name, fault description, ordered steps and embedded photo/gallery area. These are visually separated subfields with a shared alignment, consistent width and responsive spacing.
- Device name: maximum 100 characters. Fault description: 10–100 characters. Each optional repair step: maximum 100 characters (up to 30 steps). No character counters are displayed.
- Client input limits are mirrored by server-side validation in `IssueController`; do not rely on browser maxlength alone.
- The separate work_showcase caption remains optional and retains its 1000-character limit.

## 2026-12-19 reputation schema-drift compatibility handoff
- Branch: `fix/profile-reputation-schema-drift-20261219`, based on the profile compatibility branch.
- `Issue::profileCommunityStats()` checks the selected database for `reputation_events.score_delta` before querying it. If absent, reputation is returned as unavailable (not a fabricated zero); moderator violation writes reject with a controlled domain error.
- This is a runtime compatibility guard only. It does not add the missing column or restore reputation scoring. Canonical schema remains `database/fresh_install.sql`.
- No local database was accessed or modified. PHP lint, disposable DB regression, CI and local browser runtime are pending.

## 2026-12-19 profile schema-drift compatibility handoff
- Branch: `fix/profile-missing-issue-likes-20261219`, based on `feat/local-database-update-20261218`; draft PR #17 is open (latest commit `b352b96f62a4fe3694d4639c1709a42be83321d7`).
- `Issue::workshopPosts()` and `Issue::profileCommunityStats()` check for `issue_likes` in the currently selected database before issuing like-related SQL. If absent, profile/gallery reads remain available and like controls are explicitly marked unavailable; like writes reject with a controlled domain error.
- This is a runtime compatibility guard only. It does not create the missing table or restore like functionality. The canonical table definition remains in `database/fresh_install.sql`.
- PHP lint, database integration, browser runtime and CI are pending. No local database was accessed or changed.

## 2026-12-18 active profile/workshop feature handoff

- Current working branch: `feat/member-workshop-profiles-20261218`, based on `main` at merged PR #8 commit `d1707300b60f0668a9ca6ebc0982411a27149c9b`.
- The first implementation slice adds the image-first `work_showcase` type, a separate profile “طاولتي” gallery, likes, existing issue-discussion comments, public technical specializations, and contribution/points/like statistics. `issue_likes` is included in the canonical fresh-install schema and CI inventory.
- Regression cases were added to `tests/php/content-write-integration.php` but have not been run. No CI was triggered because current GitHub Actions usage and spending-budget status were not available to verify. Local XAMPP/browser/mobile behavior is unverified.
- Owner confirmed the public 0–5 reputation formula: start at 0, +0.1 per approved confirmed repair solution, −0.5 per moderator/admin-confirmed violation, clamp to 0–5; unconfirmed reports have no effect. Implemented via `reputation_events.score_delta`, public five-star display, and a CSRF/rate-limited moderator/admin violation action with audit logging. Do not add peer-submitted reviews; preserve skill assessment scores as a separate 0–100 metric. Focused tests were added but not run.
- Read `PLAN.md`, `docs/CURRENT_STATE.md`, and `UPDATES.md` for the current task ledger and exact status.

## 2026-12-14 final verification handoff

- Active branch: `feat/simplified-help-composer-20261214`; PR #8 open/draft/unmerged.
- Verified source commit: `39325d680bd3de5fdd565940d9f93d3d25b1e04e`.
- PHP syntax passed (run `49201991954`); Graphify passed (run `49201991857`); fresh-install DB integration passed on MySQL 8.0, MariaDB 10.4.32, MariaDB 10.11 (run `49201991882`).
- Canonical SQL contains 36 tables and 29 triggers; CI inventories match. All incremental SQL and managed migration infrastructure were removed. The only schema source is `database/fresh_install.sql`.
- Draft-only runtime/schema and unused audio recorder/WAV validation code were removed. Published audio playback metadata remains for compatibility.
- Owner authorizes discarding old local XAMPP DB contents and uploaded user media only after exact local target verification and a verified backup. No local DB, `.env`, filesystem, or media was accessed or changed through GitHub.

## 2026-12-14 greenfield migration retirement update

- Active branch `feat/simplified-help-composer-20261214`, PR #8 open/draft/unmerged.
- The owner approved a local-only greenfield reset because the project is pre-launch and contains no real user data. Confirm exact XAMPP DB/path/storage before any destructive local operation.
- The active schema lifecycle has one source: `database/fresh_install.sql`. All numbered incremental SQL files, the managed runner/ledger, and migration-file viewer have been removed from the branch.
- CI previously passed the fresh-install matrix on MySQL 8.0, MariaDB 10.4.32, and MariaDB 10.11 at commit `65b0c6b7c2ae384629509ba98ea5bd864044dd56`; those results do not verify the new migration-retirement changes.
- No XAMPP database/filesystem was accessed and no local data/media was deleted.

## 2026-12-14 greenfield schema handoff

- Active implementation branch: `feat/simplified-help-composer-20261214`; draft PR #8 is open and unmerged.
- Owner confirms the app is pre-launch with no real user information and authorizes discarding the old local XAMPP database contents and uploaded user media after exact target verification. This is local-development-only authorization; never infer it applies to a future production/customer database.
- The canonical `database/fresh_install.sql` now has 37 application tables, no `post_drafts` or `post_draft_media`, and an `issues.content_type` enum limited to `help_request` and `knowledge_share`.
- Draft-only controller/model/publishing service, draft view/JS, and draft-specific tests were removed. Draft routes had already been removed from `config/routes.php`.
- The temporary managed migration 021 for knowledge_share was removed; clean installs receive the current schema directly from `fresh_install.sql`. Historical numbered migrations remain temporarily as audit artifacts and are not a clean-install sequence.
- CI workflow was adjusted to test the canonical fresh schema, assert draft tables are absent, and remove obsolete draft-publish and incremental-upgrade integration steps. Remaining PHP/JS and DB workflow results are not verified on the new branch head.
- No local XAMPP filesystem/database access is available through GitHub. No SQL was executed, no DB reset or media deletion occurred, and no full lint/CI/browser/runtime result is claimed.

# Zayan Hardware — AI Context and Handoff

> **Start here in every new AI conversation.** Read [Contributor Rules](AGENTS.md), [Current Project State](docs/CURRENT_STATE.md), and [Update Log](UPDATES.md) first. This file is the durable project handoff. For the actual source architecture, open [Architecture and dependency map](docs/architecture-code-map.md). For the automated source graph, read [Graphify](docs/graphify.md). The short reusable prompt is [here](docs/AI_START_PROMPT.md).

## 1. Project identity and scope

- Product: **Zayan Hardware — عصارة الورش**.
- Working repository: `zoba2012ahmed/zayan_hardware` (target for local development and future feature branches).
- Upstream source snapshot: `abdelhamidzayansocial-wq/ZayanHardwareWebsite` at `7baee0a19fc2147d8b7a46bc4b4d7717db776e0e` (2026-11-03). Historical PR/action links below refer to upstream unless their URL explicitly names the target repository.
- Target `main` baseline before synchronization: `7ec6c4844df85be07573e29e10debba557871880`. PR #1 merged the complete snapshot into target `main` as `f187904361df51cd9e9d589b1acd228b81cb63d0`. Exact-main checks passed: PHP `41582836947`, Graphify `41582836873`, database `41582836974` (MySQL 8.0, MariaDB 10.4.32, MariaDB 10.11).
- Purpose: an Arabic-first, RTL technical community and knowledge system for mobile-phone hardware repair, board-level diagnosis, measurements, schematics, and repair outcomes.
- Stack: custom PHP 8.2+ MVC, MySQL/MariaDB, vanilla JavaScript/CSS, responsive web UI, PWA and Web Push.
- Required architecture: Core → Controllers → Services / Models → Views; route definitions in `config/routes.php`; public document root is `public/`.
- Explicitly out of scope: CRM/customer management and mobile software-repair features, unless the owner explicitly changes the scope.

## Brand identity

- Canonical visual guide: [docs/BRAND_IDENTITY.md](docs/BRAND_IDENTITY.md).
- Primary palette: workshop green `#105023` with cream `#FFFCF3` and ivory `#F8F3E0`; orange `#D75421` is reserved for the strongest CTA.
- CSS source of truth: `public/css/tokens.css`. Preserve the Arabic-first RTL layout and existing responsive/accessibility behavior when extending the UI.

## 2. Mandatory reading order

1. [Contributor rules](AGENTS.md) — non-negotiable safety, architecture, documentation, and Git rules.
2. [Current project state](docs/CURRENT_STATE.md) — current direction and known verification caveats.
3. [Update log](UPDATES.md) — chronological feature/change history and exact verification claims.
4. [Architecture and dependency map](docs/architecture-code-map.md) — request lifecycle, route/controller/service/model/view relationships.
5. [Graphify guide](docs/graphify.md) — use when architectural dependencies are relevant or a Graphify review is requested.
6. [Security hardening](docs/security-hardening.md) — rate limits, private media, account retention.
7. [POST route security matrix](docs/SECURITY_POST_ROUTE_MATRIX.md) — current POST endpoint CSRF and authorization map.
7. [Post composer and drafts](docs/post-composer-and-drafts.md) and [profiles/personal help](docs/profiles-personal-help.md) when working on those features.
8. [Account retention policy](docs/account-retention.md) and [content-system migrations](docs/content-system-migrations.md) before touching account lifecycle or schema.
9. Read the actual source at the active branch before changing anything. Documentation is a map, not a substitute for source inspection.

## 3. Source-of-truth boundaries

For current work, GitHub repository `zoba2012ahmed/zayan_hardware` is the working target. The upstream repository is provenance/history only; do not accidentally push new feature work there. Target and upstream commit hashes are distinct, even when file blobs match.


Never conflate these states:
- GitHub default branch;
- an open pull-request branch;
- the owner's local Kali checkout;
- the running local XAMPP site;
- any hosted/production deployment;
- the live database and its applied migration history.

Always report the exact branch and commit being discussed. A passing CI job does not prove local browser/PWA behavior or production deployment. A migration file existing in Git does not prove it ran on a database.

## 3A. Latest verified GitHub state — 2026-11-03

- Canonical repository: `abdelhamidzayansocial-wq/ZayanHardwareWebsite`; default branch: `main`.
- Current `main` head verified: `7baee0a19fc2147d8b7a46bc4b4d7717db776e0e` (PR #52).
- Exact-head GitHub Actions all passed: PHP syntax run [41577446468](https://github.com/abdelhamidzayansocial-wq/ZayanHardwareWebsite/actions/runs/41577446468), Graphify run [41577446626](https://github.com/abdelhamidzayansocial-wq/ZayanHardwareWebsite/actions/runs/41577446626), and database integration run [41577446614](https://github.com/abdelhamidzayansocial-wq/ZayanHardwareWebsite/actions/runs/41577446614).
- The database workflow passed on MySQL 8.0, MariaDB 10.4.32, and MariaDB 10.11. All three ran the audio publish/metadata/rollback integration test successfully.
- Audio migration 020 remains correctly in `database/migrations/` until the managed CLI runner is ready, per `database/managed_migrations/README.md`; it has not been applied to an owner database.
- No Actions reruns or dispatches were initiated during this verification. Browser/device acceptance and local/live DB state remain unverified.

## 4. GitHub branch and CI snapshot — 2026-10-31

- PR [#17](https://github.com/abdelhamidzayan/ZayanHardwareWebsite/pull/17) merged into `main` as `94ad4e077de6d0698ca1f2dad138a9fa9ada62cf`. It integrated the accumulated product feature stack and Phase 1 reliability work.
- PR [#18](https://github.com/abdelhamidzayan/ZayanHardwareWebsite/pull/18) merged into `main` as `dadddde53f394a0fe353b575ec13dbeb85749f6e`. It integrated the Phase 2 session invalidation, POST CSRF policy, focused object-level authorization tests, admin updater hardening, and Graphify/security documentation.
- `main` is now the single authoritative development branch. Start new feature work from the current `main`; do not continue development from the historical Phase 1/Phase 2 branches.
- Phase 1 exact-head workflows passed on `4bf013f81fc71bc32f8b221fefc1c778d00419d8`: PHP [41238247509](https://github.com/abdelhamidzayan/ZayanHardwareWebsite/actions/runs/41238247509), Graphify [41238247478](https://github.com/abdelhamidzayan/ZayanHardwareWebsite/actions/runs/41238247478), database matrix [41238247686](https://github.com/abdelhamidzayan/ZayanHardwareWebsite/actions/runs/41238247686).
- Phase 2 exact tested workflows passed on `c23dde25f2bee53068c85e775ca56fa93f52e0a9`: PHP [41238382181](https://github.com/abdelhamidzayan/ZayanHardwareWebsite/actions/runs/41238382181), Graphify [41238382162](https://github.com/abdelhamidzayan/ZayanHardwareWebsite/actions/runs/41238382162), database matrix [41238382193](https://github.com/abdelhamidzayan/ZayanHardwareWebsite/actions/runs/41238382193).
- Skill-test input/answer exposure follow-up PR #19 is also merged as `bf871bba8de078588a0d17778ed4520199188f96`; exact head `d58282608187d5cbd5af59c66c332b2a7394b20e` passed database [41239306049](https://github.com/abdelhamidzayan/ZayanHardwareWebsite/actions/runs/41239306049), PHP [41239306080](https://github.com/abdelhamidzayan/ZayanHardwareWebsite/actions/runs/41239306080), and Graphify [41239306068](https://github.com/abdelhamidzayan/ZayanHardwareWebsite/actions/runs/41239306068).
- CI used disposable databases/storage. No owner database migration, real private-media restore, or hosted deployment is claimed.
- Historical audit/feature branches are retained temporarily for traceability. Delete them only after verifying their tips are already contained in `main`; never delete a branch with unique commits.

## 5. Owner's local environment — latest reported state

- Local project: `/opt/lampp/htdocs/zayan_hardware`.
- Local branch: `local/audit-update-20261031`, HEAD `46960cf9efb33b2b0affa503d5e832725bdba4b4`. This checkout is not synchronized with the merged GitHub `main`.
- Preserve all local changes and untracked files:
  - modified `.htaccess`;
  - `.htaccess.before-rewrite-fix`;
  - `composer.lock`;
  - `tests/python/__pycache__/` and `tools/graphify/__pycache__/`;
  - `update.sh`;
  - `zayan_hardware_audit.sql`.
- Do not run the host updater, pull, reset, clean, switch branches, or overwrite any of these files until a separate safe reconciliation plan is prepared.
- A previous handoff recorded a candidate database backup at `/home/a/backups/zayan-hardware/zayan_hardware_full_verified_20261031_023151.sql.gz` with SHA-256 `ec270536ba8bc1c6c30e777734988186a6ed98e134eac04b107ca0680154e276`. This is historical evidence only: its current existence/hash and successful restore have not been rechecked in this session. Never restore it over the source database.
- The project-directory inventory found no database backup or private-media archive; external backup locations were not inspected. A separate private-media backup remains unverified.
- Apache runs as `daemon`. The `storage/logs` access/default ACL was tightened to remove `other` access while retaining daemon write access. Two real create-file tests as `daemon` succeeded and new files inherited `other::---`.
- The external updater script is mode `0700`, owned by `a:a`; sudoers permits only that fixed script as user `a`. It was not run.
- Local database and media restore tests have not been performed. No live DB, media tree, or deployment was modified.

## 6. Technical-content preservation and current write path

- `Issue::deleteIssue()`, `Issue::deleteReply()`, and `Issue::deleteDiagnosticUpdate()` use soft deletion. Physical deletion of protected technical rows is additionally blocked by migrations 016/017 and their foreign-key/trigger guards.
- `Issue::deleteReply()` preserves each child's `parent_reply_id`; a deleted parent is rendered as a text-free tombstone when it still has active children. Do not detach child replies from their original thread.
- `ContentEditorService::pruneUnusedInlineMedia()` is intentionally a no-op. Existing attachments may still be referenced by prior edit-history versions, so removing an inline token from the latest body is not permission to delete the attachment or its file.
- `ContentWriteService` now coordinates issue creation/editing, reply creation/editing, and diagnostic-update creation/editing through a single DB transaction plus staged private-file moves. Notifications occur after the content transaction commits.
- Sensitive administrative writes reviewed later in the audit now revalidate the active admin at the model/service boundary under a row lock and write state changes with security-audit events in one transaction: skill-test creation/status, device-model moderation, and featured-home-post selection. Device-model search is authenticated, rate-limited, limited to 80 query characters, and only searches active models under active manufacturers. The device-catalog integration test and corresponding database CI step passed in the Phase 1 database matrix on all three supported engines.
- When auditing POST routes, follow delegated helpers (for example HelpRequestController::accept()/decline() → respond()) before concluding CSRF/auth/object ownership is missing. Method-local token searches alone can produce false positives.
- Models used by the write service are transaction-aware, so they do not commit/rollback a transaction owned by `ContentWriteService`.
- File compensation is reverse-ordered. A confirmed DB rollback permits removal of newly moved files; a failed cleanup is recorded in `storage_recovery_tasks` (migration 018). An ambiguous commit outcome preserves files and records a pending reconciliation task rather than risking deletion of a file a committed row may reference. There is no automatic recovery worker; pending tasks require an explicit, reviewed reconciliation process.
- `tests/php/content-write-integration.php` covers successful writes, DB rollback, move adapters that return false or throw after creating the destination, later-file-move failure, reply and diagnostic attachment failures, edit-history rollback, failed filesystem compensation, and ambiguous commit handling. The three-engine fresh-install matrix also runs `tests/php/draft-media-recovery-integration.php`, which checks durable recovery tasks for unavailable roots/directories and cross-draft UUID-symlink containment. These integration tests passed on MySQL 8.0, MariaDB 10.4.32, and MariaDB 10.11 in run `41219585295`.
- Shared image dimension/pixel checks are implemented in `ImageUploadPolicy` and are used by reviewed issue, draft, avatar and personal-help upload paths. This does not replace MIME validation or byte-size limits.
- Draft publishing already has rollback restoration and ambiguous-commit recovery. Draft media upload/rendered replacement/deletion uses revision checks and reference-aware cleanup; storage-root or UUID-directory unavailability now creates durable pending recovery tasks, cross-draft UUID symlinks are rejected, and dot-only filenames are refused. `tests/php/draft-media-recovery-integration.php` covers the key filesystem boundaries; broader end-to-end CRUD verification remains. Personal-help messages and attachments intentionally use separate commits: each attachment has its own transaction, compensation, and recovery journal, while the UI explicitly reports partial attachment failure. This is not an all-or-nothing message-plus-all-media transaction. `NotificationService` isolates notification/Push failures as best-effort side effects and logs them; there is no durable outbox/retry guarantee. Other review areas remain the full POST authorization matrix, dynamic JS API references, browser/mobile Safari/PWA journeys, and the owner's local backup restore/schema comparison. No real database, private media tree, or owner backup may be modified during these reviews without explicit approval and a verified rollback plan.

## 7. Non-negotiable content preservation

The owner's highest-priority requirement is that technical knowledge must not be lost.

- Never physically delete technical posts, replies, diagnostic updates, repair results, schematics, attachments, edit history, reputation, or help-library content.
- Do not run account-retention/anonymization workers against real data. Dry-run and disposable-database integration tests only unless the owner explicitly approves otherwise.
- Account lifecycle must preserve stable user IDs and technical attribution; never replace anonymization with physical user deletion.
- Do not prune, bulk-delete, or migrate media without a verified inventory, backup, explicit retention policy, and rollback plan.
- Graphify is source-only and must not read or mutate member uploads, logs, backups, or database contents.

## 8. Engineering workflow and current owner priority

The owner has consolidated the accumulated feature work and automated Phase 1/2 baselines into `main` and wants to resume feature development. **Create all new feature branches from the latest `main`** and keep changes focused.

For each feature, trace the relevant path:

`HTTP method + route → route parameters → controller → authorization/CSRF/rate limit → service → model/SQL → migration/table/FK → view/layout → JS/CSS/API → storage/logging/notifications → tests`.

Then:
1. inspect the current `main` head and local working tree;
2. reproduce or prove the defect before editing;
3. make the smallest coherent change; avoid unrelated refactoring;
4. add focused regression tests, including failure/rollback cases where relevant;
5. run PHP/JS lint and focused tests. Run broader database/security checks when the change affects those boundaries. Use Graphify when architecture changes or the owner requests it;
6. review the complete diff and data-preservation impact;
7. update `UPDATES.md`, `docs/CURRENT_STATE.md` when the overall status changes, and relevant feature/architecture/migration docs.

Never claim completion merely because code was added or CI passed. Separate **implemented**, **tested**, **runtime-verified**, and **deployed** status. The main consolidation is not deployment approval; before production rollout, complete the remaining security, backup/media, and browser/PWA acceptance gates.

## 9. Phase 1 execution handoff — 2026-10-31 (historical, merged)

Phase 1's automated reliability baseline is merged into `main` through PR #17. The latest Phase 1 release-candidate workflows passed on `4bf013f81fc71bc32f8b221fefc1c778d00419d8`:
- PHP run 41238247509.
- Graphify run 41238247478.
- Database matrix run 41238247686, covering MySQL 8.0, MariaDB 10.4.32, and MariaDB 10.11.

Coverage includes clean migrations 000–018, schema comparator, disposable backup/restore/schema/row-count checks, content and media recovery integration, logging/redaction, upload policy, public routes, and Graphify. The Apache `daemon` log ACL was separately verified locally.

Still pending: locate and verify the owner's full database backup, restore it only to a new isolated database, and separately locate/sample-restore private media. These are not proven by CI. See [current state](docs/CURRENT_STATE.md), [backup/restore runbook](docs/DATABASE_BACKUP_RESTORE.md), and [completion plan](docs/COMPLETION_PLAN.md).

## 10. Phase 2 execution handoff — 2026-10-31 (historical, merged)

Phase 2's automated security baseline is merged into `main` through PR #18. Exact tested head `c23dde25f2bee53068c85e775ca56fa93f52e0a9` passed:
- PHP syntax/security run 41238382181.
- Graphify run 41238382162.
- Database integration run 41238382193, including migration 019 on MySQL 8.0, MariaDB 10.4.32, and MariaDB 10.11.

Included changes: generic login errors, account `auth_version` session invalidation, password-reset/login race protection, CSRF policy for all 49 POST routes, public POST allow-list, admin updater route hardening, focused object-level issue/reply/diagnostic ownership tests, private-help participant/attachment tests, and Graphify/API route documentation.

Remaining manual review before production:
- exhaustive object-level authorization and state-transition review across all POST routes;
- broader SQL/input-validation and output-encoding review;
- remaining upload/private-file path and symlink edge cases;
- storage-recovery reconciliation and notification retry behavior;
- host updater/sudoers review (do not run the updater on the dirty local checkout).

Account anonymization has no approved CLI entry point or cron worker. The 30-day deadline does not mean automatic completion; the removed CLI must not be reintroduced or scheduled without separate review and explicit owner approval.

Phase 3 remains unstarted: complete browser/mobile/PWA acceptance, cross-device journeys, and final readiness report before claiming production readiness.


## 2026-11-01 — Administrator terminal boundary

- Branch `feat/admin-terminal-batch-safe` adds bounded multi-line diagnostics to the browser console: at most 8 allowlisted commands, 300 characters per command, 1,800 characters per batch, and 10 batches/minute. Each command is dispatched internally without a shell interpreter.
- Browser terminal does not provide arbitrary command execution, file mutation, package installation, `sudo`, or `su`. Never send a sudo password or SSH credential through the website.
- Use direct SSH from a trusted Tailscale-connected client for privileged host operations; sudo prompts remain inside the SSH TTY. No host SSH/Tailscale/sudoers settings were changed by the repository work.
- Focused policy test added at `tests/php/admin-terminal-policy.php`. Exact implementation commit `bf6950a395adc33849f5cff2237050e7246d9bcf` passed PHP syntax/policy tests, Graphify, and the MySQL 8.0, MariaDB 10.4.32, and MariaDB 10.11 disposable integration matrix. Browser/mobile runtime and host SSH/Tailscale configuration remain unverified.
