# Current Project State — Zayan Hardware

Updated: 2026-12-17

## Repository and branches
- Repository: zoba2012ahmed/zayan_hardware.
- Active feature branch: feat/profile-reputation-workbench-20261217.
- This branch is stacked on PR #9 head e9eb486cc75a6bf664cb271b7b73a2c271c716a0.
- PR #9 remains Draft/open/unmerged. PR #10 is Draft/open and stacked on PR #9; neither PR is merged.
- main has not been modified or merged by this work.

## Implemented source changes (verification pending)
- Added PROFILE_REPUTATION_V1 schema objects and a CLI-only, database-name-confirmed, advisory-lock, backup-first additive upgrader.
- Added Workbench image gallery independent of the existing /workbench help-request tracking dashboard.
- Added per-item public/private visibility, caption/description edit, soft deletion, private image streaming, likes, comments, and owner/comment-author moderation.
- Added separate original-post likes and Workbench likes with reversible, capped interaction-rating events.
- Added 0–5 public interaction stars, automatic community rank, last-activity and technical-profile privacy settings, and a private rating/points report.
- Added separate social display-name/biography editing; `users.social_bio` is distinct from the technical biography and is included in the additive upgrade.
- Added owner-only reply outcome changes, accepted-solution confirmation gating, pause/resume, active-time response timers, and 1h/24h response indicators.
- Added daily CLI job for idempotent 24-hour overdue-response events.

## Database
- Canonical schema now includes five new tables: workbench_items, workbench_item_likes, workbench_item_comments, interaction_rating_events, and issue_likes.
- New columns: four user columns (`community_rank_hidden`, `show_last_activity`, `technical_profile_public`, `social_bio`); issue pause metadata; reply outcome/owner-response flags and pause-adjusted response start time.
- The existing reputation_events, reply_votes, technical skill assessments, posts, replies, and attachments are retained.
- No local database was modified. Never replay database/fresh_install.sql against the existing database; use the CLI upgrader after a restorable backup.

## Verification
- GitHub Actions are running through Draft PR #10; previous attempts exposed and corrected PHP syntax/policy assertions. The current head's complete results are pending.
- PHP lint, DB integration, backup restore, browser/mobile E2E must be verified on the latest PR head before release.
- The local daily scheduler has not been installed.

## Product decisions pending
- Community rank thresholds 0/10/30/75/150 are provisional; rank names are confirmed.
- The Workbench image replacement flow is backlog; current edit supports caption/description/visibility.