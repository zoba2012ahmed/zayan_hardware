# Forward database updates

This directory contains forward-only SQL updates for the local XAMPP application database `zayanhardware_db`.

- Keep `database/fresh_install.sql` as the only canonical clean-install schema.
- Name each update `YYYYMMDD_HHMMSS_short_description.sql`.
- Each update must move an already-installed supported schema toward the current canonical schema.
- Never modify an update after it may have been applied. The updater pins SHA-256 checksums in `schema_update_log`.
- The local updater backs up the target with XAMPP `mysqldump` before each pending SQL file.
- Test changes against disposable MySQL/MariaDB databases and verify the resulting table/trigger inventory before merging to `main`.
- Never put credentials, dumps, real user data, or local logs in this directory or GitHub.

The live database remains local to XAMPP. See [Local XAMPP database updates](../../docs/LOCAL_DATABASE_UPDATE.md).
