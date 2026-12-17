# Zayan Hardware — Project Plan

> Single source of truth for this repository's product state, active work, backlog, bugs, decisions, verification, and next priority.
> Updated: 2026-12-17.
> Repository: https://github.com/zoba2012ahmed/zayan_hardware
> Working branch: feat/profile-reputation-workbench-20261217, based on the unmerged PR #9 head e9eb486cc75a6bf664cb271b7b73a2c271c716a0.
> Main is unchanged by this work. PR #9 remains open, Draft, and unmerged. No profile/reputation PR has been opened yet.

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
- Test Results: Static regression coverage expanded for separate social/technical editing and schema upgrade; PHP lint, DB integration, browser, and mobile tests not yet run.
- Commit/PR: Branch feat/profile-reputation-workbench-20261217; PR not opened.
- Implementation Notes: Rank thresholds currently configured at 0/10/30/75/150 points and remain provisional pending product sign-off. Interaction score uses a 90-day exponential decay and bounded event deltas.

### POST-LIFECYCLE-001 — Add reply outcomes, owner controls, and response activity indicators
- Description: Add owner-controlled reply outcome labels, pause/resume, fair response indicators, and rating rewards without bypassing owner confirmation.
- Priority: P1
- State: IN PROGRESS
- Acceptance Criteria: New replies start as «لم تتم التجربة». Only the original post owner can change a reply outcome. «نجح الحل» is available only for the accepted reply. The label alone does not resolve the issue or award a solution rating; the owner must complete the existing repair-confirmation action. Owner menu supports pause/resume; pause blocks new replies, diagnostics, votes, likes, outcome changes, and repair confirmation while retaining history. The response indicator is green with no actionable pending reply or before 1 hour, yellow from 1 hour, and red from 24 hours. Only qualifying top-level replies require an owner response. Paused time is excluded from response timers; resume shifts pending timers by the pause duration. Closed/resolved posts clear pending response flags. Timely reply, owner follow-up, and overdue penalties are idempotent and rate/cap protected.
- Dependencies: Existing issue lifecycle, owner-confirmed repair workflow, PROFILE_REPUTATION_V1 columns and rating ledger.
- Affected Files: app/models/Issue.php, IssueController.php, ContentWriteService.php, issues/show.php, routes, CSS, bin/record-overdue-profile-responses.php, schema/upgrader, tests, docs.
- Test Results: Static lifecycle policy test added; PHP/DB/browser/mobile tests pending.
- Commit/PR: Same feature branch; PR not opened.
- Implementation Notes: The scheduled CLI job must run daily on the host to record 24-hour overdue events. No timer/cron has been installed on the user's machine by this branch.

### PROFILE-REPUTATION-MIGRATION-001 — Upgrade existing local schema safely
- Description: Provide an explicit, idempotent, backup-first additive upgrade for the current pre-launch database.
- Priority: P1
- State: IN PROGRESS
- Acceptance Criteria: Exact DB-name confirmation; advisory lock; full private mysqldump before DDL; successful exit, non-trivial size, and SHA-256; idempotent column/table/trigger checks; no destructive statements; DB CI restores the dump in a disposable database.
- Dependencies: Supported local DB engine and mysqldump executable.
- Affected Files: bin/upgrade-profile-reputation.php, database/fresh_install.sql, docs/MIGRATION_READINESS.md, DB workflow, tests.
- Test Results: Static policy added. CI restore verification pending. No local backup or migration has been run.
- Commit/PR: Same feature branch; PR not opened.
- Implementation Notes: Never execute fresh_install.sql against the existing local DB. The user receives one consolidated update command only after verification.

### RELEASE-VERIFY-001 — Verify stacked feature branch
- Description: Run CI on a stacked PR against PR #9's branch, inspect all diffs, then obtain mobile acceptance before providing the single update command.
- Priority: P1
- State: PENDING
- Acceptance Criteria: PHP lint and policy tests green; MySQL/MariaDB matrix green; backup restore green; manual mobile smoke test completed; no unrelated diff; PR remains unmerged until explicit approval.
- Dependencies: PROFILE-REPUTATION-001, POST-LIFECYCLE-001, PROFILE-REPUTATION-MIGRATION-001.
- Affected Files: CI workflows, tests, all feature files.
- Test Results: Not run.
- Commit/PR: PR not opened.
- Implementation Notes: Do not target main while PR #9 is unmerged, or the PR would include PR #9's commits. Open a stacked PR against fix/post-composer-reliability-20261217.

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
- State: PENDING
- Acceptance Criteria: Existing security flows retained, server-side authorization, CSRF, audit logging.
- Dependencies: Existing authentication/session services.
- Affected Files: Settings views, account controllers/services, routes, tests.
- Test Results: Not run.
- Commit/PR: None.
- Implementation Notes: Current change adds privacy controls and the private reputation report link only.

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

## 6. Bugs & Technical Debt

### RATING-SCHEDULE-001 — Install daily overdue-response scheduler
- Description: The CLI job exists, but no cron/systemd timer is installed on the host.
- Priority: P1
- State: PENDING
- Acceptance Criteria: Daily execution, lock protection, logged exit status, no duplicate overdue events.
- Dependencies: Deployment environment and explicit host scheduling approval.
- Affected Files: Host scheduler configuration and bin/record-overdue-profile-responses.php.
- Test Results: CLI job not executed.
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
- CI: Not run; PR not opened.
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