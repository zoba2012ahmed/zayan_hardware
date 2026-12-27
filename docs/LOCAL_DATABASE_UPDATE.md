# Local XAMPP database updates

GitHub is the source of truth for application code, the canonical schema, and reviewed forward SQL files. MariaDB remains local to the developer's XAMPP installation; GitHub does not host or store the live database.

## One local application database

- Canonical local database: `zayanhardware_db`.
- Supported server: the local XAMPP MariaDB instance at `127.0.0.1:3306`, with XAMPP paths `/opt/lampp` and `/opt/lampp/var/mysql`.
- The updater accepts only `zayanhardware_db`; it rejects other database names and non-XAMPP servers.
- The updater never drops, truncates, or recreates a database.
- A missing or empty target is initialized from the sole canonical schema, `database/fresh_install.sql`.
- A non-empty target is never overwritten. Before adopting it, the updater checks the canonical table/trigger inventory and records a schema baseline. A partial or mismatched schema is rejected.
- Before each forward SQL update, the updater creates a private `mysqldump` backup outside the repository. Applied update filenames and SHA-256 checksums are recorded in `schema_update_log`; changing an applied SQL file is rejected.
- The final table and trigger inventories are checked against the canonical schema after updates.

## First clean setup

The owner has authorized replacing the pre-launch local experimental database only. Before a reset, verify locally that the project path is the intended checkout, `.env` selects `zayanhardware_db`, and MariaDB reports the XAMPP basedir/datadir above. Never use this reset procedure on a hosted, shared, or production database.

1. Review the current database name without printing credentials.
2. Drop/recreate only the verified local `zayanhardware_db` database, or leave it absent.
3. Set the private `.env` to `DB_NAME=zayanhardware_db`.
4. Run the updater below. It creates the database if absent and imports the canonical schema into an empty database.
5. Register the owner and run `bin/bootstrap-first-admin.php` using the documented explicit confirmation.

The updater itself is intentionally non-destructive; it is not the database reset command.

## Daily local update

From the project root, after pulling the reviewed `main` branch:

```bash
bash bin/update-local.sh
```

The script requires the checkout to be on a clean `main` branch, fast-forward pulls from `origin/main`, displays the database dry-run, and then applies pending SQL. It requires XAMPP PHP at `/opt/lampp/bin/php` with PDO MySQL enabled, Git, and XAMPP's `mysql` and `mysqldump` clients. If the working tree is not clean or the branch is not `main`, it stops without updating.

## Updating the active post-details feature branch

The post-details feature branch includes a forward update for older local schemas. Because `bin/update-local.sh` is intentionally restricted to a clean `main` checkout, do not use that wrapper while testing the stacked feature branch. After pulling the feature branch, first run the updater dry-run from the repository root:

```bash
/opt/lampp/bin/php bin/db-update.php --database=zayanhardware_db --confirm-database=zayanhardware_db --dry-run
```

Review the pending update and verify that the private `.env` still targets the local XAMPP database `zayanhardware_db`. Then apply it through the same updater (which takes a private `mysqldump` backup before each SQL file):

```bash
/opt/lampp/bin/php bin/db-update.php --database=zayanhardware_db --confirm-database=zayanhardware_db
```

The updater must finish with `DATABASE UPDATE CHECK PASSED`. If it stops, do not run the SQL manually or replay `fresh_install.sql`; retain the error and backup for review.

## Adding a schema change

1. Update `database/fresh_install.sql` so clean installations receive the latest schema.
2. Add a new forward-only file under `database/updates/` named `YYYYMMDD_HHMMSS_short_description.sql`.
3. Include only the SQL needed to move an already-installed supported schema to the new schema.
4. Review data effects, constraints, indexes, triggers, MySQL/MariaDB compatibility, and rollback/backup implications.
5. Never edit an update file after it may have been applied; add a new forward update instead.
6. Test on disposable MySQL/MariaDB databases and verify backup/restore before merging the change to `main`.

## Verification status

The updater is a review candidate. Its exact canonical table/trigger inventory checks have been added, but PHP lint, automated updater tests, disposable MySQL/MariaDB integration, local XAMPP execution, and backup/restore verification have not yet been run on this branch. Do not use it on the local application database until those release gates pass.
