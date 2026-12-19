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

## Local XAMPP development refresh

For the owner's local XAMPP development checkout, run `bash bin/update-local.sh` after starting XAMPP MySQL. The updater fast-forwards the configured Git branch and compares the canonical SQL hash. If the SQL changed, it backs up and rebuilds only `zayanhardware_db` on the verified local XAMPP instance. This intentionally discards local database rows; the SQL dump is retained under `storage/db-backups/`. See [Local Database Update](../docs/LOCAL_DATABASE_UPDATE.md).

Do not use this convenience updater against hosted or production databases.

## Schema lifecycle

- `database/fresh_install.sql` is the only canonical schema source.
- Numbered incremental migration files, managed migration manifests, and the migration runner are retired.
- Schema changes are made directly to the canonical fresh-install SQL and verified against disposable MySQL/MariaDB databases before merging.
- To adopt a schema change locally, create a separate empty database and import the updated complete schema. Never run the file against an existing non-empty database.
- No application code automatically executes SQL or alters the connected database.

## Safety

The owner authorized discarding old pre-launch local XAMPP database contents and uploaded user media after verifying the exact local target. That authorization is limited to the local development environment and never applies to future production/customer data. Do not run destructive commands against an unidentified database or storage path.

Private uploads and logs stay outside `public/`. Do not delete application assets, logs, source files, or secrets as part of an upload reset.
