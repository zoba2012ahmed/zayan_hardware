## 2026-12-27 — Account-retention integration safety remediation

- Branch: `fix/account-retention-test-safety-20261227`; draft PR #36 is stacked on PR #35 and is not merged.
- `tests/php/account-retention-integration.php` now requires CLI + explicit `DB_NAME=zayan_fresh_install_test`, then verifies configured DB name, loopback host, port 3306, and `SELECT DATABASE()`.
- Removed test fallback ALTER/CREATE TABLE/CHECK DDL; schema preflight is read-only. A uniquely named temporary trigger is retained for the injected rollback scenario and dropped in `finally`.
- `AccountRetentionService::run()` accepts an optional positive-integer request-ID allow-list. Default null behavior remains the normal all-due worker behavior; test calls all pass explicit fixture IDs and verify an unrelated due request remains pending.
- Fixture usernames/emails/phones and draft/media UUIDs are unique; admin roles are restored and rollback sentinel requests are cancelled. Synthetic fixture rows persist in the disposable test DB.
- Static source-contract review passed. PHP lint and owner-side integration runtime are pending; the test has not been executed.
- Do not run against `zayanhardware_db` or shared/production data. No CLI worker or cron is approved.
