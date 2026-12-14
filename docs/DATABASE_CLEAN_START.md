# Clean-start environment runbook

## Decision and safety boundary

The owner requested a completely clean application starting state and authorized removing old information. The repository's mandatory data-preservation policy still prohibits physically deleting published technical posts, replies, diagnostic updates, repair outcomes, schematics, attachments, edit history, reputation, audit history, and referenced private media. Therefore, the supported clean-start method is to provision a **new empty database and isolated empty active-media directory**, while retaining the old database/media as a sealed, checksum-verified archive. This gives the new application an empty starting state without irreversibly destroying protected technical history.

Do not run this procedure against a database until the actual target has been identified and the backup/restore gates below have passed. This document is an operator runbook, not authorization to target an unknown or production database.

## Required inputs

- Confirmed current database name, host, port, and account (never print or commit the password).
- A new database name that does not already exist and is different from the current database.
- A protected backup directory outside the web root and outside the live private-storage tree.
- Exact private-storage root confirmed from the active storage implementation and deployment configuration.
- A separate empty private-storage directory for the new environment, with owner/group and restrictive permissions matching the application runtime.

## Phase A — archive and verify old state

1. Read `docs/DATABASE_BACKUP_RESTORE.md` and `docs/STORAGE_RECOVERY_RUNBOOK.md`.
2. Verify the source DB identity using read-only metadata queries. Do not infer it from the repository default.
3. Create a consistent full database dump including routines, triggers, and events. Compress it, calculate SHA-256, and verify gzip integrity.
4. Archive the complete private-media tree separately, preserving permissions and timestamps. Calculate SHA-256 and verify the archive can be listed and a sample can be extracted into a new isolated directory.
5. Restore the DB archive into a separately named disposable schema and compare schema objects and row counts. Restore sample media into a separate isolated directory and verify checksums.
6. Record archive paths, checksums, timestamps, source database identity, and operator identity in a protected operational record. Do not store credentials in the record.
7. If any backup or restore check fails, STOP. Do not switch the application and do not delete, truncate, rename, or overwrite source data.

## Phase B — provision an empty database

Choose a new, unique schema name. Never drop or reuse the old schema.

```sql
CREATE DATABASE zayan_hardware_clean_20261214
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
```

Then, using the trusted local CLI and the explicitly selected new schema:

```bash
mysql --host=127.0.0.1 --port=3306 --user=DB_USER --password \
  zayan_hardware_clean_20261214 < database/fresh_install.sql
```

Use the actual confirmed host, port, account, and chosen schema name. Never put a password directly in shell history. Never run `fresh_install.sql` against a non-empty schema.

Verify the new schema read-only before switching the application:

- The fresh-install baseline exists in `app_migration_ledger`.
- All expected tables, constraints, indexes, triggers, and routines exist.
- `issues.content_type` includes `knowledge_share`.
- `issues.steps_json` exists.
- No application rows exist except intentional schema/bootstrap metadata.
- The schema name returned by the active connection is exactly the new target.

The managed migration 021 is a forward migration for existing installations. On a fresh install, verify whether the consolidated schema already contains its postcondition before attempting to apply it; never blindly replay it or bypass the managed ledger.

## Phase C — isolate active private storage

- Determine the exact configured private-storage root from the active source and deployment configuration; do not guess it.
- Keep the archived old media outside the active storage root and outside the public document root.
- Provision a new empty private-storage root with restrictive permissions and the expected runtime owner/group.
- Verify that the application can create and remove a disposable test file inside the new root, and cannot expose it through a public URL.
- Do not run bulk deletion against the old root. It remains the recovery archive.

## Phase D — switch and verify

1. Change only the deployment's `DB_NAME` to the new schema after Phases A–C pass.
2. Configure the verified new empty private-storage root using the application's supported configuration mechanism.
3. Run read-only database identity/status checks and a fresh-install smoke test.
4. Bootstrap the first administrator only through `bin/bootstrap-first-admin.php` and its exact documented confirmations. Do not grant admin by direct SQL.
5. Verify registration/login, post creation for both types, optional device/steps, image upload, and private-media authorization.
6. Record the deployed commit, schema name, migration ledger state, storage root, test results, and rollback reference.
7. Keep the old database and media archive sealed until a separate retention decision explicitly changes the repository's technical-history preservation policy.

## Rollback

If the new environment fails, point the application back to the previous DB/storage configuration only after confirming both archived artifacts and the previous environment are intact. Do not merge old and new rows or restore over the new schema. Never drop either schema as part of rollback.

## Current execution status

- No database connection or local deployment filesystem is available in this GitHub-only workflow.
- No database, migration, private-media directory, or deployment configuration has been changed.
- No backup has been created or verified here.
- This runbook must be executed by an operator with access to the actual host after the target identity is confirmed.
