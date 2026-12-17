# Database schema lifecycle

## Current architecture

- `database/fresh_install.sql` remains the canonical complete schema for a newly created empty database.
- The application does not run schema changes automatically at web request time.
- Historical numbered migration directories and the managed migration runner remain retired.

## Safe additive local upgrades

A narrowly scoped, manually invoked CLI upgrade is now permitted for the profile/reputation feature:

- `bin/upgrade-profile-reputation.php` applies only additive columns, new tables, and integrity triggers for schema version PROFILE_REPUTATION_V1.
- It verifies the configured database name against an explicit operator confirmation, verifies required Zayan tables exist, serializes concurrent execution with a database advisory lock, checks each column/table/trigger before creating it, and can be rerun after partial DDL completion.
- The command does not drop, rename, truncate, rewrite, or backfill existing user/content/reputation/skill data. It adds profile visibility columns, paused issue/reply outcome/response-timer columns, Workbench item/like/comment tables, issue likes, and the immutable interaction-rating event ledger.
- Before any DDL, the command creates a full private `mysqldump` backup under `storage/private/backups`, verifies a successful exit and non-trivial output, and prints its SHA-256. It refuses to proceed if the backup cannot be produced. MySQL/MariaDB DDL implicitly commits, so a failed run may leave a partial but rerunnable additive schema.
- Do not run `fresh_install.sql` against an existing database.
- The upgrader is CLI-only; never expose it through an HTTP route or the admin terminal.

## Making future schema changes

1. Update `database/fresh_install.sql`.
2. Add a narrowly scoped idempotent CLI upgrade for existing supported installations when required.
3. Update database integration fixtures/workflows for supported MySQL and MariaDB versions.
4. Test on disposable databases and inspect all columns, indexes, foreign keys, checks, and triggers.
5. Review backup/restore and upgrade behavior before deployment.

## Existing database and production boundary

The local pre-launch XAMPP database is not assumed disposable. Any additive upgrade must be run only after the exact host, port, and database have been checked and a restorable backup exists. This permission does not authorize destructive resets or changes to future production/customer databases.

## Security and integrity

- Keep database credentials in private environment configuration.
- Keep browser database diagnostics read-only.
- Keep authentication, authorization, CSRF, rate limiting, FK integrity, physical-delete protection, and audit constraints in the canonical schema.
- Keep private uploads and logs outside the public document root.

## PROFILE_REPUTATION_V1 inventory
- Canonical schema: 41 tables and 32 triggers after the additive profile/reputation objects.
- New tables: workbench_items, workbench_item_likes, workbench_item_comments, interaction_rating_events, and issue_likes.
- New user columns: community_rank_hidden, show_last_activity, technical_profile_public, social_bio.
- New issue columns: paused_at, paused_by.
- New reply columns: outcome_status, requires_owner_response, owner_response_started_at.
- The upgrader also extends the rating event enum idempotently to include qualifying_comment.

## Existing-schema upgrade integration fixture
The database CI matrix creates a synthetic pre-feature schema using tests/database/pre_profile_reputation_schema.sql, runs the upgrader twice to verify idempotency, asserts all nine new columns and five new tables, then restores the generated backup into a second disposable database. This exercises the actual additive DDL path rather than only running the upgrader against a fresh schema that already contains the new objects.


## Social identity separation
The profile migration adds nullable `users.social_bio VARCHAR(500)`. The public profile reads this field for the social biography; `technician_profiles.biography` remains technical-only and is shown only when technical-profile visibility permits it. Existing records are not copied automatically because the old biography's intended audience is ambiguous; owners can review and enter a social biography separately in settings.
