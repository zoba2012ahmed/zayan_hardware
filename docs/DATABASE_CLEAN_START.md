# Clean-start XAMPP development runbook

## Authorization and boundary

The owner confirms this is a pre-launch local development project with no real user information and authorizes discarding the old local database contents and uploaded user media. This authorization applies only to the exact confirmed XAMPP development environment, never to future production/customer data.

No destructive operation is permitted until the exact project path, database host/port/name, and private upload root are confirmed from the local runtime. A verified backup is still required as an operational safeguard, even though retaining old content is not a product requirement.

## Phase 1 — identify and protect the target

1. Confirm the official project path under the XAMPP htdocs directory.
2. Read the active private `.env` locally without displaying or sharing credentials. Record only `DB_HOST`, `DB_PORT`, and `DB_NAME`.
3. Use read-only MySQL metadata queries to confirm the connected server and exact database name.
4. Confirm the configured private upload root from the source/configuration. It must be outside `public/`.
5. Create and verify a database backup and a separate private-upload backup outside the web root. Never include `.env`, logs, or secrets in a shared artifact.
6. Inventory the upload root and distinguish user uploads from application assets, logs, and unrelated files.

Stop if any path or database identity is ambiguous.

## Phase 2 — create the clean database

The only supported schema source is `database/fresh_install.sql`. Incremental migration files and the managed runner have been retired.

1. Choose a new, unique local database name; do not overwrite the old database in place.
2. Create the new database with `utf8mb4` / `utf8mb4_unicode_ci`.
3. Import `database/fresh_install.sql` into that new empty database only.
4. Verify the expected 36 application tables, 29 delete-protection triggers, foreign keys, and the `help_request` / `knowledge_share` content types.
5. Verify there are no application rows except schema-created metadata (the fresh baseline creates no users).

Example (replace the database name and account with the exact values confirmed locally):

```bash
mysql --host=127.0.0.1 --port=3306 --user=DB_USER --password \
  zayan_hardware_clean < database/fresh_install.sql
```

Do not place passwords in shell history. Never import the schema into a non-empty database.

## Phase 3 — switch XAMPP and provision empty uploads

1. Update only the local `.env` `DB_NAME` value to the new database name.
2. Provision a new empty private-upload root with restrictive permissions and the correct XAMPP/PHP runtime owner.
3. Do not delete the old upload directory until the new root is verified and the application can create/read/delete a disposable test file there.
4. Confirm private files cannot be fetched through a public URL.
5. Keep the old database and upload backup until the clean environment passes acceptance.

## Phase 4 — bootstrap and verify

1. Register the owner account in the new database.
2. Run the guarded first-admin bootstrap with the exact new DB name:

```bash
php bin/bootstrap-first-admin.php --username=OWNER_USERNAME \
  --confirm-database=zayan_hardware_clean --confirm-first-admin
```

3. Verify login, logout, feed, Help Request creation, Knowledge Sharing creation, optional device/steps, multiple image upload, private attachment authorization, replies, and repair/solution restrictions.
4. Record the tested commit, exact local database name, upload root, and results.

## Current execution status

GitHub access cannot read or modify the owner's XAMPP database, local `.env`, or filesystem. No local database was created/dropped, no `.env` was changed, and no upload files were deleted. The reset remains blocked until the owner provides the exact local project path and database name (credentials must remain private).