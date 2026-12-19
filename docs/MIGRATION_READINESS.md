# Database schema lifecycle

## Current architecture

Zayan Hardware is treated as a greenfield pre-launch application. The repository has one authoritative schema definition:

- `database/fresh_install.sql` — complete schema for a newly created empty database.

The numbered historical SQL directory, managed-migration directory, migration ledger, CLI migration runner, and browser migration-file viewer have been retired. There is no incremental migration queue and the application never executes schema SQL automatically.

## Local XAMPP development behavior

The owner-local updater compares the SHA-256 of `database/fresh_install.sql` after a fast-forward Git pull. When the file changes, it backs up and recreates only the guarded local XAMPP database `zayanhardware_db`, imports the complete schema, and verifies the expected 36 tables and 29 triggers. It does not run incremental migrations. See [LOCAL_DATABASE_UPDATE.md](LOCAL_DATABASE_UPDATE.md).

## Making a schema change

1. Update the canonical `database/fresh_install.sql` directly.
2. Update the database integration workflow and fixtures when schema expectations change.
3. Test the full schema on disposable MySQL 8.0 and supported MariaDB versions.
4. Inspect the changed SQL, foreign keys, indexes, triggers, and constraints.
5. Update the setup and architecture documentation.
6. Merge only after review and passing CI.

For an existing local database, do not attempt to upgrade it by replaying old SQL. Create a separate empty database, import the current complete schema, update the local `.env` to that exact database, and verify the application. The owner has authorized a clean reset of the pre-launch local XAMPP data after exact target verification.

## Existing database and production boundary

A non-empty database is not a valid target for `fresh_install.sql`. Do not infer that it is disposable from its name, contents, or environment variables. Confirm the exact host, port, database name, and local project path before any destructive local reset.

The owner's current authorization is restricted to the confirmed local XAMPP development environment. It is not authorization to delete future production/customer data. No production migration or automatic database mutation is part of this project workflow.

## Security and integrity

- Keep database credentials in private environment configuration.
- Keep browser database diagnostics read-only.
- Keep authentication, authorization, CSRF, rate limiting, FK integrity, physical-delete protection, and audit constraints in the canonical schema.
- Keep private uploads and logs outside the public document root.
- Never run the fresh-install SQL against a non-empty schema.
