# Clean-start environment runbook

## Decision and safety boundary

The owner confirms this is a pre-launch local development project with no real user information and explicitly authorizes deleting all old local database contents and uploaded files. The previous archive-only recommendation is superseded. The approved target is a clean XAMPP schema and empty private-upload storage.

This authorization is limited to the confirmed local development environment. Before any destructive command, verify the actual XAMPP project path, active DB host/port/name, and private-storage root from the running application. Never infer the target from a default name. Do not apply this procedure to a future production/customer environment.

Keep one authoritative fresh-install schema capable of creating the complete application database. Historical incremental SQL and obsolete schema paths may be retired only after source/dependency review; do not delete the only schema definition needed for a clean install.

## Required inputs

- Confirmed current database name, host, port, and account (never print or commit the password).
- A new database name that does not already exist and is different from the current database.
- A protected backup directory outside the web root and outside the live private-storage tree.
- Exact private-storage root confirmed from the active storage implementation and deployment configuration.
- A separate empty private-storage directory for the new environment, with owner/group and restrictive permissions matching the application runtime.

## Phase A — inspect the local target before reset

1. Read `README.md`, `AGENTS.md`, `PLAN.md`, and the database/storage architecture docs.
2. Verify the XAMPP DB identity using read-only metadata queries. Do not infer it from the repository default.
3. Record the exact local DB name, schema object inventory, and private-storage root. The owner has waived preservation of this pre-launch data; an optional backup may still be kept for convenience, but it is not a product retention requirement.
4. Inventory the private-media tree and identify which paths belong to uploaded user media versus application assets/logs.
5. Review all SQL files, migrations, foreign keys, triggers, ledger dependencies, model queries, and tests before retiring legacy SQL paths.
6. Prepare the clean schema and storage reset as an explicit, target-guarded local operation.
7. If the target identity is ambiguous or the storage root includes application assets/logs, STOP and resolve the scope before deletion.

## Phase B — provision the canonical empty database

Choose a clean local schema name and verify it is the intended XAMPP development target. The owner authorizes removal/recreation of the old local development schema only after this confirmation.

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

## Phase C — reset private upload storage

- Determine the exact configured private-storage root from the active source and deployment configuration; do not guess it.
- Remove only inventoried user-uploaded media from the confirmed local private-storage root; do not delete application assets, logs, source files, or secrets.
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

## Recovery

Because the owner has authorized discarding pre-launch local data, recovery of old content is not a requirement. If a convenience backup was created, restore it only into a separately named disposable schema/storage location; never overwrite the new clean target without explicit review.

## Current execution status

- The GitHub connector cannot access the owner's XAMPP database or local filesystem.
- No database, migration, private-media directory, or local configuration has been changed from this workflow.
- The reset is approved in principle but must wait for exact local target verification and source/dependency review.
