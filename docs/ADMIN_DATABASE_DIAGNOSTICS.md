# Admin database diagnostics

The administrator diagnostic console is read-only and exposes only bounded metadata checks:

- `db status`: connected database name, server version, and base-table count.
- `db tables`: table and view names from the currently connected database.
- `db preflight`: checks whether the connected database is empty and reminds the operator that the fresh-install schema must never be imported into a non-empty database.

The console does not accept SQL, run shell commands, inspect environment secrets, apply schema changes, create/drop databases, or execute migration files.

## Canonical schema

The only supported schema source is `database/fresh_install.sql`, intended for a newly created empty database. Incremental migration files and their browser viewer have been retired. For a schema change, create a separate empty database and import the complete canonical schema; do not replay historical SQL.

## Security boundary

All diagnostic actions require the existing administrator authorization, fresh active-admin validation, CSRF protection, and rate limiting. Database metadata is read through `information_schema`; credentials remain private. Keep this surface read-only.
