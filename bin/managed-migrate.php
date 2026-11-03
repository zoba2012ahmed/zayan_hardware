<?php
declare(strict_types=1);

/**
 * CLI-only managed forward migration runner.
 *
 * Historical database/migrations/000–020 are intentionally excluded.
 * Each managed migration consists of NNN_name.sql and NNN_name.json.
 */
$root = dirname(__DIR__);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "CLI only.\n");
    exit(2);
}

function usage(): never
{
    echo <<<TXT
Usage:
  php bin/managed-migrate.php status [--database=NAME]
  php bin/managed-migrate.php inspect [--database=NAME]
  php bin/managed-migrate.php adopt --database=NAME --confirm-database=NAME --backup-verified=YES --backup-reference=REF --schema-reviewed=SHA256
  php bin/managed-migrate.php apply --database=NAME --confirm-database=NAME --backup-verified=YES --backup-reference=REF

Target credentials (DB_HOST, DB_PORT, DB_USER, DB_PASS) come from .env.
--database selects the target schema; it is not restricted to the app's default name.
Existing schemas require a reviewed fingerprint and a separately verified backup before adoption.
Only database/managed_migrations/*.sql with matching JSON manifests are eligible.
Historical database/migrations/*.sql are never executed by this runner.

TXT;
}

function fail(string $message, int $code = 2): never
{
    fwrite(STDERR, "ERROR: {$message}\n");
    exit($code);
}

function loadEnvironment(string $file): void
{
    if (!is_file($file)) {
        return;
    }
    foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);
        if ($key === '' || getenv($key) !== false || array_key_exists($key, $_ENV)) {
            continue;
        }
        if (strlen($value) >= 2 && ($value[0] === '"' || $value[0] === "'") && $value[-1] === $value[0]) {
            $value = substr($value, 1, -1);
        }
        $_ENV[$key] = $value;
    }
}

function validDatabaseName(string $name): bool
{
    return $name !== '' && strlen($name) <= 64 && preg_match('/^[A-Za-z0-9_]+$/D', $name) === 1;
}

function schemaFingerprint(PDO $pdo, string $schema): string
{
    $queries = [
        'tables' => "SELECT TABLE_NAME, ENGINE, TABLE_COLLATION FROM information_schema.TABLES WHERE TABLE_SCHEMA=? AND TABLE_TYPE='BASE TABLE' ORDER BY TABLE_NAME",
        'views' => "SELECT TABLE_NAME, VIEW_DEFINITION, CHECK_OPTION, IS_UPDATABLE, SECURITY_TYPE FROM information_schema.VIEWS WHERE TABLE_SCHEMA=? ORDER BY TABLE_NAME",
        'columns' => "SELECT TABLE_NAME,COLUMN_NAME,ORDINAL_POSITION,COLUMN_TYPE,IS_NULLABLE,COLUMN_DEFAULT,EXTRA,CHARACTER_SET_NAME,COLLATION_NAME,GENERATION_EXPRESSION FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=? ORDER BY TABLE_NAME,ORDINAL_POSITION",
        'indexes' => "SELECT TABLE_NAME,INDEX_NAME,NON_UNIQUE,SEQ_IN_INDEX,COLUMN_NAME,SUB_PART,COLLATION,INDEX_TYPE FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=? ORDER BY TABLE_NAME,INDEX_NAME,SEQ_IN_INDEX",
        'foreign_keys' => "SELECT k.TABLE_NAME,k.CONSTRAINT_NAME,k.COLUMN_NAME,k.ORDINAL_POSITION,k.REFERENCED_TABLE_NAME,k.REFERENCED_COLUMN_NAME,r.UPDATE_RULE,r.DELETE_RULE FROM information_schema.KEY_COLUMN_USAGE k LEFT JOIN information_schema.REFERENTIAL_CONSTRAINTS r ON r.CONSTRAINT_SCHEMA=k.CONSTRAINT_SCHEMA AND r.TABLE_NAME=k.TABLE_NAME AND r.CONSTRAINT_NAME=k.CONSTRAINT_NAME WHERE k.CONSTRAINT_SCHEMA=? AND k.REFERENCED_TABLE_NAME IS NOT NULL ORDER BY k.TABLE_NAME,k.CONSTRAINT_NAME,k.ORDINAL_POSITION",
        'triggers' => "SELECT TRIGGER_NAME,EVENT_MANIPULATION,EVENT_OBJECT_TABLE,ACTION_TIMING,ACTION_STATEMENT FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=? ORDER BY TRIGGER_NAME",
        'routines' => "SELECT ROUTINE_NAME,ROUTINE_TYPE,DATA_TYPE,ROUTINE_DEFINITION,SQL_DATA_ACCESS,SECURITY_TYPE FROM information_schema.ROUTINES WHERE ROUTINE_SCHEMA=? ORDER BY ROUTINE_NAME",
        'events' => "SELECT EVENT_NAME,EVENT_DEFINITION,STATUS,EVENT_TYPE,INTERVAL_VALUE,INTERVAL_FIELD FROM information_schema.EVENTS WHERE EVENT_SCHEMA=? ORDER BY EVENT_NAME",
    ];
    $snapshot = [];
    foreach ($queries as $key => $sql) {
        $statement = $pdo->prepare($sql);
        $statement->execute([$schema]);
        $snapshot[$key] = $statement->fetchAll(PDO::FETCH_ASSOC);
    }
    return hash('sha256', json_encode($snapshot, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
}

function ledgerExists(PDO $pdo): bool
{
    $q = $pdo->prepare("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='app_migration_ledger' AND TABLE_TYPE='BASE TABLE'");
    $q->execute();
    return (int) $q->fetchColumn() === 1;
}

function ensureLedger(PDO $pdo): void
{
    $columns = $pdo->query("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='app_migration_ledger'")->fetchAll(PDO::FETCH_COLUMN);
    $required = ['migration_name','checksum','applied_at','execution_status','application_version','execution_duration_ms','failure_details','is_baseline','baseline_marker'];
    $missing = array_values(array_diff($required, $columns));
    if ($missing) {
        fail('Unsupported app_migration_ledger schema; missing columns: ' . implode(', ', $missing));
    }
}

function ensureAuditTable(PDO $pdo): void
{
    $pdo->exec("CREATE TABLE IF NOT EXISTS app_migration_operation_audit (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        operation VARCHAR(32) NOT NULL,
        migration_name VARCHAR(190) NULL,
        backup_reference VARCHAR(255) NOT NULL,
        schema_fingerprint CHAR(64) NOT NULL,
        outcome ENUM('started','succeeded','failed') NOT NULL,
        details VARCHAR(500) NULL,
        created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
        PRIMARY KEY (id),
        KEY idx_migration_audit_created (created_at),
        KEY idx_migration_audit_migration (migration_name)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}

function recordOperation(PDO $pdo, string $operation, ?string $migration, string $backupReference, string $fingerprint, string $outcome, ?string $details = null): void
{
    $insert = $pdo->prepare("INSERT INTO app_migration_operation_audit (operation,migration_name,backup_reference,schema_fingerprint,outcome,details) VALUES (?,?,?,?,?,?)");
    $insert->execute([$operation, $migration, substr($backupReference, 0, 255), $fingerprint, $outcome, $details]);
}

function baselineRows(PDO $pdo): array
{
    return $pdo->query("SELECT migration_name,checksum,execution_status,application_version,is_baseline,baseline_marker,applied_at FROM app_migration_ledger WHERE is_baseline=1")->fetchAll(PDO::FETCH_ASSOC);
}

function validBaseline(array $rows): bool
{
    if (count($rows) !== 1) {
        return false;
    }
    $row = $rows[0];
    if ($row['execution_status'] !== 'applied' || (int) $row['is_baseline'] !== 1 || $row['applied_at'] === null) {
        return false;
    }
    if ($row['migration_name'] === '__baseline_fresh_install_1_0_0__') {
        return hash_equals(hash('sha256', 'zayan-hardware:fresh-install:1.0.0'), (string) $row['checksum'])
            && $row['baseline_marker'] === 'fresh_install:1.0.0'
            && $row['application_version'] === '1.0.0';
    }
    if (preg_match('/^__baseline_adopted_[a-f0-9]{64}__$/D', (string) $row['migration_name'], $m) !== 1) {
        return false;
    }
    $fingerprint = substr((string) $row['migration_name'], strlen('__baseline_adopted_'), 64);
    return hash_equals(hash('sha256', 'zayan-hardware:adopted-baseline:' . $fingerprint), (string) $row['checksum'])
        && $row['baseline_marker'] === 'adopted:' . $fingerprint;
}

function migrationFiles(string $directory): array
{
    $files = glob($directory . '/[0-9][0-9][0-9]_[a-z0-9_]*.sql') ?: [];
    sort($files, SORT_NATURAL);
    $seen = [];
    foreach ($files as $file) {
        $prefix = substr(basename($file), 0, 3);
        if (isset($seen[$prefix])) {
            fail('Duplicate managed migration sequence: ' . $prefix);
        }
        $seen[$prefix] = true;
    }
    return $files;
}

/** Split ordinary SQL statements; compound stored programs/triggers are deliberately unsupported. */
function splitSql(string $sql): array
{
    if (preg_match('/^\s*DELIMITER\s/im', $sql) || preg_match('/\bCREATE\s+(TRIGGER|PROCEDURE|FUNCTION|EVENT)\b/i', $sql)) {
        fail('Managed runner does not accept DELIMITER directives or stored-program/trigger definitions.');
    }
    $statements = [];
    $buffer = '';
    $quote = null;
    $lineComment = false;
    $blockComment = false;
    $length = strlen($sql);
    for ($i = 0; $i < $length; $i++) {
        $ch = $sql[$i];
        $next = $i + 1 < $length ? $sql[$i + 1] : '';
        if ($lineComment) {
            if ($ch === "\n") { $lineComment = false; $buffer .= $ch; }
            continue;
        }
        if ($blockComment) {
            if ($ch === '*' && $next === '/') { $blockComment = false; $i++; }
            continue;
        }
        if ($quote !== null) {
            $buffer .= $ch;
            if ($ch === '\\' && $quote !== '`' && $i + 1 < $length) { $buffer .= $sql[++$i]; continue; }
            if ($ch === $quote) {
                if ($next === $quote) { $buffer .= $sql[++$i]; continue; }
                $quote = null;
            }
            continue;
        }
        if ($ch === '-' && $next === '-' && ($i + 2 >= $length || ctype_space($sql[$i + 2]))) { $lineComment = true; $i++; continue; }
        if ($ch === '#') { $lineComment = true; continue; }
        if ($ch === '/' && $next === '*') { $blockComment = true; $i++; continue; }
        if ($ch === "'" || $ch === '"' || $ch === '`') { $quote = $ch; $buffer .= $ch; continue; }
        if ($ch === ';') {
            if (trim($buffer) !== '') { $statements[] = trim($buffer); }
            $buffer = '';
            continue;
        }
        $buffer .= $ch;
    }
    if ($quote !== null || $blockComment) { fail('Unterminated SQL quote or block comment.'); }
    if (trim($buffer) !== '') { $statements[] = trim($buffer); }
    return $statements;
}

function scalarCheck(PDO $pdo, mixed $sql, mixed $expected, string $label): void
{
    if (!is_string($sql) || !preg_match('/^\s*SELECT\b/i', $sql)) {
        fail("Migration manifest {$label}_sql must be a SELECT statement.");
    }
    $value = $pdo->query($sql)->fetchColumn();
    if ((string) $value !== (string) $expected) {
        fail("Migration {$label} condition failed; no further migration will run.");
    }
}

$arguments = array_slice($argv, 1);
$command = array_shift($arguments) ?? 'help';
if (in_array($command, ['help', '--help', '-h'], true)) { usage(); exit(0); }
if (!in_array($command, ['status','inspect','adopt','apply'], true)) { usage(); fail('Unknown command.'); }

$options = [];
foreach ($arguments as $argument) {
    if (!str_starts_with($argument, '--') || !str_contains($argument, '=')) { fail('Options must use --name=value.'); }
    [$key, $value] = explode('=', substr($argument, 2), 2);
    if ($key === '' || isset($options[$key])) { fail('Duplicate or invalid option.'); }
    $options[$key] = $value;
}
$allowed = ['database','confirm-database','backup-verified','backup-reference','schema-reviewed'];
if (array_diff(array_keys($options), $allowed)) { fail('Unknown option supplied.'); }

loadEnvironment($root . '/.env');
require $root . '/app/core/App.php';
$database = require $root . '/config/database.php';
$target = (string) ($options['database'] ?? $database['name'] ?? '');
if (!validDatabaseName($target)) { fail('Invalid database name. Use letters, digits, and underscores only.'); }
if (in_array($command, ['adopt','apply'], true)) {
    if (($options['confirm-database'] ?? '') !== $target) { fail('Target confirmation mismatch. Pass --confirm-database with the exact database name.'); }
    if (($options['backup-verified'] ?? '') !== 'YES' || trim((string) ($options['backup-reference'] ?? '')) === '') {
        fail('A separately verified backup is required: --backup-verified=YES --backup-reference=REF.');
    }
}

try {
    $dsn = sprintf('mysql:host=%s;port=%d;charset=utf8mb4', (string) $database['host'], (int) $database['port']);
    $pdo = new PDO($dsn, (string) $database['user'], (string) $database['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::MYSQL_ATTR_MULTI_STATEMENTS => false,
    ]);
    $exists = $pdo->prepare('SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME=?');
    $exists->execute([$target]);
    if ((int) $exists->fetchColumn() !== 1) { fail('Target database does not exist. Create it separately; this runner never creates databases.'); }
    $pdo->exec('USE `' . $target . '`');
    $version = (string) $pdo->query('SELECT VERSION()')->fetchColumn();
    $isMaria = stripos($version, 'mariadb') !== false;
    preg_match('/(\d+\.\d+\.\d+)/', $version, $vm);
    $numericVersion = $vm[1] ?? '0.0.0';
    if ($isMaria ? version_compare($numericVersion, '10.4.0', '<') : version_compare($numericVersion, '8.0.0', '<')) {
        fail('Unsupported server version. Requires MySQL 8.0+ or MariaDB 10.4+.');
    }
    $fingerprint = schemaFingerprint($pdo, $target);
    echo "Target database: {$target}\nServer: {$version}\nSchema SHA-256: {$fingerprint}\n";

    if ($command === 'inspect') {
        $count = (int) $pdo->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_TYPE='BASE TABLE'")->fetchColumn();
        echo "Base tables: {$count}\nLedger: " . (ledgerExists($pdo) ? "FOUND\n" : "NOT FOUND\n");
        exit(0);
    }

    if ($command === 'status') {
        if (!ledgerExists($pdo)) {
            echo "Ledger: NOT FOUND\nApplied history: UNKNOWN; use reviewed adoption only after backup and schema review.\n";
            exit(0);
        }
        ensureLedger($pdo);
        $rows = baselineRows($pdo);
        echo validBaseline($rows) ? "Baseline: VERIFIED\n" : "Baseline: BLOCKED (invalid or ambiguous)\n";
        $ledger = $pdo->query("SELECT migration_name,checksum,execution_status,is_baseline FROM app_migration_ledger ORDER BY migration_name")->fetchAll();
        $files = migrationFiles($root . '/database/managed_migrations');
        $known = [];
        foreach ($files as $file) {
            $name = basename($file);
            $known[$name] = true;
            $row = null;
            foreach ($ledger as $entry) if ($entry['migration_name'] === $name) { $row = $entry; break; }
            if (!$row) { echo "[PENDING] {$name}\n"; continue; }
            if (!hash_equals((string) $row['checksum'], hash_file('sha256', $file))) { echo "[CHECKSUM DRIFT] {$name}\n"; continue; }
            echo '[' . strtoupper((string) $row['execution_status']) . "] {$name}\n";
        }
        foreach ($ledger as $entry) {
            if ((int) ($entry['is_baseline'] ?? 0) === 1) continue;
            if (!isset($known[$entry['migration_name']])) echo '[ORPHAN] ' . $entry['migration_name'] . "\n";
        }
        exit(0);
    }

    if ($command === 'adopt') {
        if (ledgerExists($pdo)) { fail('Ledger already exists; adoption is not applicable.'); }
        $tables = (int) $pdo->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_TYPE='BASE TABLE'")->fetchColumn();
        if ($tables === 0) { fail('Empty database: use the documented fresh-install SQL, not existing-database adoption.'); }
        $reviewed = strtolower((string) ($options['schema-reviewed'] ?? ''));
        if (!preg_match('/^[a-f0-9]{64}$/D', $reviewed) || !hash_equals($fingerprint, $reviewed)) {
            fail('Schema review fingerprint must exactly match the current inspect fingerprint.');
        }
        $baselineName = '__baseline_adopted_' . $fingerprint . '__';
        $marker = 'adopted:' . $fingerprint;
        $checksum = hash('sha256', 'zayan-hardware:adopted-baseline:' . $fingerprint);
        $pdo->exec("CREATE TABLE app_migration_ledger (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            migration_name VARCHAR(190) NOT NULL,
            checksum CHAR(64) NOT NULL,
            applied_at DATETIME(6) NULL,
            execution_status ENUM('applying','applied','failed','interrupted') NOT NULL,
            application_version VARCHAR(32) NOT NULL,
            execution_duration_ms BIGINT UNSIGNED NULL,
            failure_details TEXT NULL,
            is_baseline TINYINT(1) NOT NULL DEFAULT 0,
            baseline_marker VARCHAR(100) NULL,
            created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
            updated_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
            PRIMARY KEY (id),
            UNIQUE KEY uq_app_migration_ledger_name (migration_name),
            KEY idx_app_migration_ledger_status (execution_status, applied_at),
            KEY idx_app_migration_ledger_baseline (is_baseline, baseline_marker)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $insert = $pdo->prepare("INSERT INTO app_migration_ledger (migration_name,checksum,applied_at,execution_status,application_version,execution_duration_ms,failure_details,is_baseline,baseline_marker) VALUES (?, ?, UTC_TIMESTAMP(6), 'applied', 'owner-reviewed', 0, NULL, 1, ?)");
        $insert->execute([$baselineName, $checksum, $marker]);
        ensureAuditTable($pdo);
        recordOperation($pdo, 'adopt-baseline', null, (string) $options['backup-reference'], $fingerprint, 'succeeded', 'Owner-confirmed schema review; no application tables or rows changed.');
        echo "Adoption baseline recorded. No application tables or user rows were changed.\n";
        echo "Backup reference recorded by operator: " . preg_replace('/[^A-Za-z0-9_.:\/-]/', '_', (string) $options['backup-reference']) . "\n";
        exit(0);
    }

    ensureLedger($pdo);
    if (!validBaseline(baselineRows($pdo))) { fail('No valid baseline. Existing DB adoption or fresh-install baseline must be reviewed first.'); }
    ensureAuditTable($pdo);
    $lockName = 'zayan_migrate_' . substr(hash('sha256', $target), 0, 40);
    $lock = $pdo->prepare('SELECT GET_LOCK(?, 10)');
    $lock->execute([$lockName]);
    if ((int) $lock->fetchColumn() !== 1) { fail('Could not obtain migration advisory lock.'); }
    try {
        $unresolved = (int) $pdo->query("SELECT COUNT(*) FROM app_migration_ledger WHERE is_baseline=0 AND execution_status <> 'applied'")->fetchColumn();
        if ($unresolved > 0) { fail('Unresolved applying/failed/interrupted ledger rows exist; manual recovery is required.'); }
        $files = migrationFiles($root . '/database/managed_migrations');
        if (!$files) { echo "No managed forward migrations are currently available.\n"; exit(0); }
        $applied = $pdo->query("SELECT migration_name,checksum,execution_status,is_baseline FROM app_migration_ledger WHERE is_baseline=0")->fetchAll();
        $appliedByName = [];
        $highestAppliedSequence = 0;
        foreach ($applied as $row) {
            $appliedByName[$row['migration_name']] = $row;
            if (preg_match('/^(\\d{3})_/', (string) $row['migration_name'], $match)) {
                $highestAppliedSequence = max($highestAppliedSequence, (int) $match[1]);
            }
        }
        foreach ($files as $file) {
            $name = basename($file);
            $checksum = hash_file('sha256', $file);
            if (isset($appliedByName[$name])) {
                if ($appliedByName[$name]['execution_status'] !== 'applied' || !hash_equals((string) $appliedByName[$name]['checksum'], $checksum)) {
                    fail("Recorded migration is not clean or checksum changed: {$name}");
                }
                continue;
            }
            if ((int) substr($name, 0, 3) <= $highestAppliedSequence) {
                fail("Pending migration {$name} is not newer than the highest recorded sequence {$highestAppliedSequence}; no SQL executed.");
            }
            $manifestPath = substr($file, 0, -4) . '.json';
            if (!is_file($manifestPath)) { fail("Missing manifest for {$name}; no SQL executed."); }
            $manifest = json_decode((string) file_get_contents($manifestPath), true);
            if (!is_array($manifest) || ($manifest['migration'] ?? null) !== $name || ($manifest['backup_required'] ?? null) !== true
                || !is_string($manifest['recovery'] ?? null) || trim($manifest['recovery']) === ''
                || !is_string($manifest['precondition_sql'] ?? null) || !array_key_exists('precondition_expected', $manifest)
                || !is_string($manifest['postcondition_sql'] ?? null) || !array_key_exists('postcondition_expected', $manifest)
                || !is_array($manifest['requires'] ?? null)) {
                fail("Invalid migration manifest for {$name}; no SQL executed.");
            }
            foreach ($manifest['requires'] as $requiredMigration) {
                if (!is_string($requiredMigration) || !isset($appliedByName[$requiredMigration]) || $appliedByName[$requiredMigration]['execution_status'] !== 'applied') {
                    fail("Required migration is not recorded as applied for {$name}; no SQL executed.");
                }
            }
            scalarCheck($pdo, $manifest['precondition_sql'], $manifest['precondition_expected'], 'precondition');
            $start = microtime(true);
            recordOperation($pdo, 'apply', $name, (string) $options['backup-reference'], $fingerprint, 'started');
            $insert = $pdo->prepare("INSERT INTO app_migration_ledger (migration_name,checksum,execution_status,application_version,is_baseline,baseline_marker) VALUES (?, ?, 'applying', 'managed-cli-1', 0, NULL)");
            $insert->execute([$name, $checksum]);
            try {
                $sql = (string) file_get_contents($file);
                foreach (splitSql($sql) as $statement) $pdo->exec($statement);
                scalarCheck($pdo, $manifest['postcondition_sql'], $manifest['postcondition_expected'], 'postcondition');
                $duration = (int) round((microtime(true) - $start) * 1000);
                $update = $pdo->prepare("UPDATE app_migration_ledger SET execution_status='applied',applied_at=UTC_TIMESTAMP(6),execution_duration_ms=?,failure_details=NULL WHERE migration_name=?");
                $update->execute([$duration, $name]);
                $appliedByName[$name] = ['execution_status' => 'applied'];
                recordOperation($pdo, 'apply', $name, (string) $options['backup-reference'], $fingerprint, 'succeeded', 'Postcondition verified.');
                echo "[APPLIED] {$name} ({$duration} ms)\n";
            } catch (Throwable $error) {
                $update = $pdo->prepare("UPDATE app_migration_ledger SET execution_status='failed',execution_duration_ms=?,failure_details=? WHERE migration_name=?");
                $update->execute([(int) round((microtime(true) - $start) * 1000), get_class($error) . ' code=' . (string) $error->getCode(), $name]);
                recordOperation($pdo, 'apply', $name, (string) $options['backup-reference'], $fingerprint, 'failed', get_class($error) . ' code=' . (string) $error->getCode());
                fail("Migration {$name} failed and was marked FAILED. DDL may have partially committed. Stop and follow its manifest recovery instructions.", 1);
            }
        }
        echo "Managed migration queue is up to date.\n";
    } finally {
        $release = $pdo->prepare('SELECT RELEASE_LOCK(?)');
        $release->execute([$lockName]);
    }
} catch (PDOException $error) {
    $state = $error->errorInfo[0] ?? 'unknown';
    $driver = $error->errorInfo[1] ?? 'unknown';
    fail("Database operation failed (SQLSTATE {$state}, driver {$driver}). No credentials or raw SQL were printed.", 1);
} catch (Throwable $error) {
    fail($error->getMessage(), 1);
}
