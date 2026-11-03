# Managed forward migrations

This directory is reserved for migrations that will eventually be executed and verified by the managed CLI runner.

Until that runner is ready, owner-approved feature migrations are added to the existing numbered sequence in database/migrations/ and mirrored in database/fresh_install.sql. These manual migrations must be applied through a trusted local SQL client or CLI only after verifying the exact predecessor schema.

- Keep old migration files immutable; never rewrite or renumber them.
- Do not assume a migration ran because its file exists.
- Never apply database/fresh_install.sql over an existing database.
- Unknown or drifted database states must be inspected before applying an incremental migration.
- Keep the web admin diagnostic console read-only.
- When the managed runner is available, new forward migrations can move to this directory under manifest, checksum, backup and recovery rules.

## Managed CLI runner

The CLI runner is `bin/managed-migrate.php`. It accepts any existing database name on the configured MySQL/MariaDB server; the application default `zayanhardware_db` is not hard-coded as the migration target. Credentials still come from the private `.env` file (`DB_HOST`, `DB_PORT`, `DB_USER`, `DB_PASS`). It never creates or drops a database and is not callable from HTTP.

Read-only inspection:

```bash
php bin/managed-migrate.php inspect --database=TARGET_DB
php bin/managed-migrate.php status --database=TARGET_DB
```

For an existing non-empty database with no ledger, the operator must first take and independently verify a full database backup plus private-media backup, restore it to a separate database, and complete the documented schema/data comparison. Then review the exact fingerprint from `inspect` and explicitly attest that review:

```bash
php bin/managed-migrate.php adopt --database=TARGET_DB --confirm-database=TARGET_DB --backup-verified=YES --backup-reference=BACKUP_ID --schema-reviewed=FINGERPRINT_FROM_INSPECT
```

Adoption creates only the managed ledger and operation-audit tables plus one explicit baseline marker. It does not infer or backfill historical migration filenames and does not alter application tables or user rows. The fingerprint attestation is an operator review gate, not an automatic proof that the schema matches every release. Do not use it until the restored-schema comparison and historical ambiguity review are complete.

To apply forward migrations after a valid fresh-install or reviewed-adoption baseline:

```bash
php bin/managed-migrate.php apply --database=TARGET_DB --confirm-database=TARGET_DB --backup-verified=YES --backup-reference=BACKUP_ID
```

Each managed migration requires both `NNN_name.sql` and `NNN_name.json`. The JSON manifest must declare the matching filename, `backup_required: true`, `requires` (an array of already-applied migration filenames), read-only scalar `precondition_sql` / `precondition_expected`, read-only scalar `postcondition_sql` / `postcondition_expected`, and a non-empty `recovery` procedure. SQL is checksum-pinned in the ledger. The runner uses a per-database advisory lock, enforces increasing sequence numbers, records applying/applied/failed states and a separate operation audit, stops on the first error, and never retries failed/interrupted DDL automatically.

The runner supports ordinary SQL statements only; `DELIMITER` directives and trigger/procedure/function/event definitions are rejected. Keep compound stored-program changes in a separately reviewed deployment procedure until explicit support is added. MySQL DDL can implicitly commit, so a failed migration may have partially changed the schema: follow its recovery manifest and inspect the database before any retry.

`--backup-verified=YES` is an explicit operator attestation. The runner does not inspect backup files, verify checksums, or restore backups. The `backup-reference` is retained in `app_migration_operation_audit`; supply a non-secret backup ID, not credentials or a sensitive filesystem path.
