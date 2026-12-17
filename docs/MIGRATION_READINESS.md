# Database schema lifecycle

## Current architecture

Zayan Hardware is treated as a greenfield pre-launch application. The repository has one authoritative schema definition:

- `database/fresh_install.sql` — complete schema for a newly created empty database.

The numbered historical SQL directory, managed-migration directory, migration ledger, CLI migration runner, and browser migration-file viewer have been retired. There is no incremental migration queue and the application never executes schema SQL automatically.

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

The owner explicitly authorizes dropping/replacing the current pre-launch local experimental database and recreating it from the canonical `database/fresh_install.sql`; preserving the old experimental rows is not required. This permission is restricted to the local development database only. Verify the exact local project path, DB host/port, and active `DB_NAME` before executing; never infer disposability from the name alone, and stop on ambiguity. This is not authorization to modify hosted/shared/production databases or future customer data. No production migration or automatic database mutation is part of this project workflow.

## Security and integrity

- Keep database credentials in private environment configuration.
- Keep browser database diagnostics read-only.
- Keep authentication, authorization, CSRF, rate limiting, FK integrity, physical-delete protection, and audit constraints in the canonical schema.
- Keep private uploads and logs outside the public document root.
- Never run the fresh-install SQL against a non-empty schema.
