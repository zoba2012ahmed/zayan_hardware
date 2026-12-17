# Current Project State — Zayan Hardware

Updated: 2026-12-17

## Repository and branches
- Repository: zoba2012ahmed/zayan_hardware.
- Active feature branch: feat/profile-reputation-workbench-20261217.
- This branch is stacked on PR #9 head e9eb486cc75a6bf664cb271b7b73a2c271c716a0.
- PR #9 remains Draft/open/unmerged. The current profile/reputation branch has no PR yet.
- main has not been modified or merged by this work.

## Implemented source changes (verification pending)
- Added PROFILE_REPUTATION_V1 schema objects and a CLI-only, database-name-confirmed, advisory-lock, backup-first additive upgrader.
- Added Workbench image gallery independent of the existing /workbench help-request tracking dashboard.
- Added per-item public/private visibility, caption/description edit, soft deletion, private image streaming, likes, comments, and owner/comment-author moderation.
- Added separate original-post likes and Workbench likes with reversible, capped interaction-rating events.
- Added 0–5 public interaction stars, automatic community rank, last-activity and technical-profile privacy settings, and a private rating/points report.
- Added owner-only reply outcome changes, accepted-solution confirmation gating, pause/resume, active-time response timers, and 1h/24h response indicators.
- Added daily CLI job for idempotent 24-hour overdue-response events.

## Database
- Canonical schema now includes five new tables: workbench_items, workbench_item_likes, workbench_item_comments, interaction_rating_events, and issue_likes.
- New columns: user privacy flags; issue pause metadata; reply outcome/owner-response flags and pause-adjusted response start time.
- The existing reputation_events, reply_votes, technical skill assessments, posts, replies, and attachments are retained.
- No local database was modified. Never replay database/fresh_install.sql against the existing database; use the CLI upgrader after a restorable backup.

## Verification
- Static PHP policy tests and CI workflow assertions are authored but have not been executed in this session.
- PHP lint, DB integration, backup restore, browser/mobile E2E are pending.
- The local daily scheduler has not been installed.

## Product decisions pending
- Community rank thresholds 0/10/30/75/150 are provisional; rank names are confirmed.
- The Workbench image replacement flow is backlog; current edit supports caption/description/visibility.