# Automatic local XAMPP database refresh

This is a development-only convenience for the owner's Kali/XAMPP checkout. The only schema source is `database/fresh_install.sql`; there is no migration queue, migration ledger, bridge, or application-side automatic SQL execution.

## One command

From the repository root, run:

```bash
bash bin/update-local.sh
```

The script requires a clean Git working tree, fast-forwards the configured upstream branch, then checks the SHA-256 of `database/fresh_install.sql`. If the SQL hash is unchanged, MySQL is untouched. If it changed (or no local marker exists), `bin/local-db-rebuild.php` verifies XAMPP at `127.0.0.1:3306`, data directory `/opt/lampp/var/mysql`, and exact database `zayanhardware_db`; backs up the current DB to `storage/db-backups/`; rebuilds that database from the canonical SQL; and verifies 36 tables and 29 triggers before saving the local hash marker.

## Behavior and limits

- A schema change intentionally resets all rows in the local development database. The local backup is a recovery convenience.
- The script refuses remote hosts, non-3306 ports, other database names, and non-XAMPP data directories.
- It does not delete uploads, logs, application files, or any other database.
- Credentials are read locally from `.env`; they are never printed or committed. A temporary MySQL client config is mode 0600 and removed after use.
- A failed dump stops before dropping the database. A failed import leaves the hash marker unchanged so a later run retries.
- Git pull is fast-forward-only and refuses a dirty checkout.
- GitHub stores SQL; only the local XAMPP command executes it.

## First run

The first run has no schema marker, so after target verification and backup it rebuilds the local development database once. Start XAMPP MySQL first.

Manual schema-only command: `php bin/local-db-rebuild.php`.

## Verify an already-imported schema without rebuilding

If an earlier rebuild completed the SQL import but failed its final inventory check, do **not** run the default rebuild command again. First update the checkout to the intended feature-branch commit, then run:

```bash
php bin/local-db-rebuild.php --verify-only
```

This mode verifies the same guarded local XAMPP target, compares the exact base-table and trigger name sets with `database/fresh_install.sql`, and writes the local schema hash marker only when both sets match. It does not create a backup, drop or create a database, or execute SQL. If verification fails, it prints the missing and extra names and leaves the marker unchanged.
