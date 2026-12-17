# Database schema lifecycle

## Current architecture

- `database/fresh_install.sql` remains the canonical complete schema for a newly created empty database.
- The application does not run schema changes automatically at web request time.
- Historical numbered migration directories and the managed migration runner remain retired.

## Safe additive local upgrades

A narrowly scoped, manually invoked CLI upgrade is now permitted for the profile/reputation feature:

- `bin/upgrade-profile-reputation.php` applies only additive columns, new tables, and integrity triggers for schema version PROFILE_REPUTATION_V1.
- It verifies the configured database name against an explicit operator confirmation, verifies required Zayan tables exist, serializes concurrent execution with a database advisory lock, checks each column/table/trigger before creating it, and can be rerun after partial DDL completion.
- The command does not drop, rename, truncate, rewrite, or backfill existing user/content/reputation/skill data.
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
