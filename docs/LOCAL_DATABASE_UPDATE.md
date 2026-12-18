# Local XAMPP database update

The repository now carries the canonical schema and reviewed sequential update files. The local XAMPP MariaDB instance remains the execution engine; GitHub stores only schema source and SQL update files, not a running database server or database contents.

## Current safety boundary

- CLI only; the updater verifies MariaDB reports `@@basedir=/opt/lampp` and `@@datadir=/opt/lampp/var/mysql`.
- The only currently allowlisted target is `zayan_retention_test_20261218_a`.
- `zayanhardware_db` and `zayan_fresh_install_test_20261218` are explicitly protected.
- No remote database host is accepted. No database is exposed to the network.
- The updater never drops, truncates, or recreates a database.
- The canonical fresh-install SQL is imported only when the allowlisted target is absent or has zero base tables. A partial/non-empty schema with fewer than 37 tables is rejected.
- Existing schemas are not re-imported. The updater records a baseline after checking required canonical tables.
- Pending update files are backed up with XAMPP `mysqldump` before execution. Backups are stored outside the repository under `~/.local/share/zayan-hardware/db-backups` with private directory/file permissions.
- Applied SQL files are checksum-pinned in `schema_update_log`; changing an applied file stops the updater.

## Run

From the project root:

```bash
php bin/db-update.php --database=zayan_retention_test_20261218_a --confirm-database=zayan_retention_test_20261218_a --dry-run
php bin/db-update.php --database=zayan_retention_test_20261218_a --confirm-database=zayan_retention_test_20261218_a
```

The first command is intended to show the plan without applying schema SQL. The second command performs the approved local test-database bootstrap/update. Review the target name before running it. Do not change the allowlist or use this updater against `zayanhardware_db` until that database is separately authorized for this mechanism.

## Add a schema update

1. Edit the canonical `database/fresh_install.sql` so new installations receive the current schema.
2. Add a new file under `database/updates/` using `YYYYMMDD_HHMMSS_short_description.sql`.
3. Include only the incremental SQL needed by databases already initialized from the prior baseline.
4. Review data effects, foreign keys, indexes, constraints, and compatibility with both supported MySQL and MariaDB versions.
5. Never modify a file already applied to a database; create a new forward update.
6. Run the updater in dry-run mode, then on the isolated allowlisted test database. Inspect the backup and resulting schema before considering the update verified.

## Important limitations

This is an initial local-only implementation. It has not yet been run against the owner's XAMPP instance, and no local database has been changed by the GitHub work. The updater is intentionally restricted to the isolated test database; connecting the main local application database is a separate approval and verification step. It does not provide a cloud-hosted MySQL instance or make a GitHub repository itself a database server.
