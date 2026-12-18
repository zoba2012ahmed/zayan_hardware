# Versioned database updates

The canonical baseline remains `database/fresh_install.sql`. New schema changes may be delivered as reviewed, sequential SQL update files in this directory.

## Naming and execution

- Name each file `YYYYMMDD_HHMMSS_short_description.sql`.
- Files are applied in lexical order by `php bin/db-update.php`.
- The updater records each filename and SHA-256 checksum in `schema_update_log`.
- Never edit a file after it has been applied. Add a new update file instead.
- Keep each update focused and compatible with MySQL 8.0+ and MariaDB 10.4+.
- Avoid destructive table/database operations. Any operation that can remove or rewrite user data requires a separately reviewed recovery plan and explicit owner approval.
- SQL is executed by the local MySQL client so supported client directives and multi-statement files are handled consistently.

## Baseline

A new empty, allowlisted local test database is initialized from `../fresh_install.sql`. A pre-existing non-empty database is never re-imported. The updater verifies key canonical tables before recording the baseline.

## Safety

The current updater allowlist contains only `zayan_retention_test_20261218_a`. It explicitly refuses `zayanhardware_db` and the accumulated legacy test database. Expand the allowlist only after reviewing the exact local target and updating the tests/documentation. Do not put credentials or private data in this directory.
