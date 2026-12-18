# Fresh database installation

Zayan Hardware is maintained as a greenfield pre-launch application. There is exactly one supported database creation path: the complete canonical schema in [`fresh_install.sql`](fresh_install.sql).

## Requirements

- PHP 8.2+ and MySQL 8.0+ or MariaDB 10.4+.
- An empty database created explicitly by the operator with `utf8mb4` / `utf8mb4_unicode_ci`.
- A private `.env` configured with the exact local database host, port, name, and credentials.
- The application document root points to `public/`.

## Install

1. Create a new, uniquely named empty development database. Do not reuse a non-empty database.
2. Confirm its exact name and server in the local database client.
3. Import the canonical schema from the repository root:

```bash
mysql --host=127.0.0.1 --port=3306 --user=DB_USER --password \
  zayan_hardware_dev < database/fresh_install.sql
```

4. Set `DB_NAME=zayan_hardware_dev` in the private local `.env` file. Never commit `.env` or put passwords in shell history.
5. Verify the connected database name and expected schema tables using the admin read-only diagnostics.
6. Register the owner account, then bootstrap the first administrator through the guarded CLI:

```bash
php bin/bootstrap-first-admin.php --username=OWNER_USERNAME \
  --confirm-database=zayan_hardware_dev --confirm-first-admin
```

Use the exact database name selected in step 1. The CLI independently verifies the target and first-admin preconditions.

## Schema lifecycle

- `database/fresh_install.sql` is the only canonical clean-install schema.
- Forward-only, checksum-pinned SQL updates live in `database/updates/` and are applied locally by the CLI-only `bin/db-update.php` updater after a verified backup.
- Every schema change updates the canonical fresh-install SQL and includes a forward SQL update for already-installed local databases.
- Test schema changes against disposable MySQL/MariaDB databases before merging to `main`.
- The updater only targets the verified local XAMPP database `zayanhardware_db`; it refuses other database names and remote/non-XAMPP servers.
- The updater never drops, truncates, or recreates a non-empty database. A missing/empty target may be initialized from the canonical schema. A mismatched non-empty schema is rejected.
- Normal web requests never execute schema SQL; database changes require the explicit local CLI command documented in `docs/LOCAL_DATABASE_UPDATE.md`.

## Safety

The owner explicitly authorizes replacing the current pre-launch local experimental database, including dropping its existing contents and creating a fresh database from `fresh_install.sql`. A backup of the old experimental rows is not required by this owner decision. This is limited to the local development environment; it does not authorize changes to hosted/shared/production databases or any future customer data. Before executing, inspect the active local `.env` without printing secrets and verify the exact project path, DB host, port, and `DB_NAME`; confirm that the target is the intended experimental database. If any value is ambiguous or points outside the local development server, stop. Never run `fresh_install.sql` against a non-empty database; drop/recreate only the verified local target, then import the canonical schema and update/verify the local connection.

Private uploads and logs stay outside `public/`. Do not delete application assets, logs, source files, or secrets as part of an upload reset.
