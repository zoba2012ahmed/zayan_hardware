# Database schema lifecycle

## Current architecture

Zayan Hardware has one authoritative clean-install schema and a controlled local update path:

- `database/fresh_install.sql` — complete canonical schema for a new empty database.
- `database/updates/*.sql` — forward-only, checksum-pinned updates for existing local installations.
- `bin/db-update.php` — CLI-only updater for the single local XAMPP application database, `zayanhardware_db`.

The updater verifies the XAMPP server identity, requires an explicit database confirmation, takes a private `mysqldump` backup before each pending SQL update, and records applied update IDs/checksums in `schema_update_log`. It rejects remote servers, unexpected database names, partial schemas, and modified applied SQL files. It never drops or truncates a database.

## Existing-schema forward-update preflight

An existing installation may have fewer tables than the current canonical schema when pending forward updates add those tables. The updater therefore does not equate a lower table count with an unrecoverable partial schema. Before DDL, it compares actual tables/triggers with the canonical inventory and verifies that every missing canonical table/trigger is explicitly created by a pending SQL update; unexpected objects or uncovered missing objects are rejected. Existing schemas are never replayed from the fresh-install file. A private backup is still required before each update.

## Making a schema change

1. Update `database/fresh_install.sql` so new installations receive the complete current schema.
2. Add a forward-only SQL file under `database/updates/` named `YYYYMMDD_HHMMSS_short_description.sql`.
3. Update disposable database fixtures/inventory and updater regression tests.
4. Test clean installation and upgrade paths on disposable MySQL 8.0 and supported MariaDB versions.
5. Inspect SQL, foreign keys, indexes, triggers, constraints, data effects, and backup/restore behavior.
6. Update setup documentation, `UPDATES.md`, `docs/CURRENT_STATE.md`, and `PLAN.md`.
7. Merge to `main` only after review and passing verification.

Never edit a forward SQL file after it may have been applied. Add a new forward update instead. Normal HTTP requests must never execute schema SQL.

## Local pre-launch reset

The owner explicitly authorizes replacing the current pre-launch local experimental XAMPP database. Before any destructive reset, verify the exact project checkout, the active `DB_NAME`, host/port, and MariaDB's XAMPP basedir/datadir. Only the local `zayanhardware_db` target is in scope. Preserve XAMPP system databases and never apply this permission to hosted/shared/production databases or future customer data.

The updater itself is non-destructive. A reset is a separate, explicit local setup operation; after the empty database is created, the updater imports the canonical fresh-install schema. Do not run `fresh_install.sql` against a non-empty database.

## Security and integrity

- Keep database credentials in private `.env`; never print or commit them.
- Keep browser database diagnostics read-only.
- Preserve authentication, authorization, CSRF, rate limiting, FK integrity, physical-delete protection, and audit constraints.
- Keep private uploads and logs outside the public document root.
- Treat GitHub as source control for schema/SQL files, not as a database host.
