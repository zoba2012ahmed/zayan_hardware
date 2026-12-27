<?php
declare(strict_types=1);

/**
 * Source-contract regression for safe forward upgrades of older post-details schemas.
 * Run: php tests/php/database-update-forward-schema-policy.php
 */
$root = dirname(__DIR__, 2);
$updater = file_get_contents($root . '/bin/db-update.php');
$migration = file_get_contents($root . '/database/updates/20261227_000000_post_details_engagement_schema.sql');
$fresh = file_get_contents($root . '/database/fresh_install.sql');

foreach (['updater' => $updater, 'migration' => $migration, 'fresh schema' => $fresh] as $label => $source) {
    if (!is_string($source)) {
        fwrite(STDERR, "Unable to read {$label}.\n");
        exit(1);
    }
}

$checks = [
    'older schemas are not rejected by a raw lower table-count comparison' =>
        !str_contains($updater, 'elseif ($tableCount < count($expectedTables))'),
    'existing schema baseline defers canonical inventory until forward updates' =>
        str_contains($updater, 'if ($freshInstallImported) $verifyCanonicalSchema();'),
    'dry-run does not query a schema ledger that does not exist' =>
        (function () use ($updater): bool {
            $baselineGuarded = str_contains($updater, "if (\$hasLedger) {\n        \$baselineCheck = \$pdo->prepare");
            $noLedgerBranch = strpos($updater, 'if (!$hasLedger) { $pending[] = [$id, $file, $checksum]; continue; }');
            $updateQuery = strpos($updater, "\n        \$check = \$pdo->prepare");
            return $baselineGuarded && $noLedgerBranch !== false && $updateQuery !== false && $noLedgerBranch < $updateQuery;
        })(),
    'canonical inventory comparison normalizes database ordering' =>
        str_contains($updater, 'sort($actualTables, SORT_STRING);')
        && str_contains($updater, 'sort($actualTriggers, SORT_STRING);'),
    'preflight detects missing canonical tables' =>
        str_contains($updater, '$missingTables = array_values(array_diff($expectedTables, $actualTables));'),
    'preflight detects missing canonical triggers' =>
        str_contains($updater, '$missingTriggers = array_values(array_diff($expectedTriggers, $actualTriggerNames));'),
    'preflight rejects missing objects not covered by pending SQL' =>
        str_contains($updater, 'Existing schema is incomplete and pending updates do not create:'),
    'preflight rejects unexpected tables and triggers' =>
        str_contains($updater, 'Unexpected database tables detected:') && str_contains($updater, 'Unexpected database triggers detected:'),
    'private backup occurs before forward SQL execution' =>
        (function () use ($updater): bool {
            $backupPosition = strpos($updater, 'echo "[BACKUP]');
            $sqlPosition = strpos($updater, '$runSql($file, $databaseName)');
            return $backupPosition !== false && $sqlPosition !== false && $backupPosition < $sqlPosition;
        })(),
    'forward update checksums are pinned in the schema ledger' =>
        str_contains($updater, "hash_file('sha256', \$file)") && str_contains($updater, 'schema_update_log'),
    'legacy baseline checks only required parent tables, not optional issue_likes' =>
        str_contains($updater, '$canonicalTables = [\'users\', \'issues\', \'issue_replies\'];')
        && str_contains($updater, 'Optional feature tables'),
    'missing issue_likes is recreated by the forward update' =>
        str_contains($migration, 'CREATE TABLE IF NOT EXISTS issue_likes')
        && str_contains($fresh, 'CREATE TABLE IF NOT EXISTS issue_likes'),
    'views_count is guarded and present in canonical schema' =>
        str_contains($migration, "COLUMN_NAME = 'views_count'") && str_contains($fresh, 'views_count INT UNSIGNED NOT NULL DEFAULT 0'),
    'pinned_reply_id is guarded and present in canonical schema' =>
        str_contains($migration, "COLUMN_NAME = 'pinned_reply_id'") && str_contains($fresh, 'pinned_reply_id BIGINT UNSIGNED NULL'),
    'owner_outcome is guarded and present in canonical schema' =>
        str_contains($migration, "COLUMN_NAME = 'owner_outcome'") && str_contains($fresh, "owner_outcome ENUM('success','failed','irrelevant') NULL"),
    'all branch-added tables are created idempotently and exist in canonical schema' =>
        (function () use ($migration, $fresh): bool {
            foreach (['issue_followers', 'issue_bookmarks', 'issue_status_history', 'issue_reply_outcome_history'] as $table) {
                if (!str_contains($migration, 'CREATE TABLE IF NOT EXISTS ' . $table)
                    || !str_contains($fresh, 'CREATE TABLE IF NOT EXISTS ' . $table)) return false;
            }
            return true;
        })(),
    'migration contains no destructive data operations' =>
        preg_match('/\\b(DROP|TRUNCATE|DELETE\\s+FROM)\\b/i', $migration) !== 1,
];

$failures = [];
foreach ($checks as $label => $passed) {
    printf("[%s] %s\n", $passed ? 'PASS' : 'FAIL', $label);
    if (!$passed) $failures[] = $label;
}

if ($failures !== []) {
    fwrite(STDERR, "Forward schema policy failed: " . implode('; ', $failures) . "\n");
    exit(1);
}

printf("Forward schema policy passed: %d checks.\n", count($checks));
