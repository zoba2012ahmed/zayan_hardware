<?php
declare(strict_types=1);

/**
 * Local XAMPP database updater.
 *
 * The updater is restricted to the single canonical local XAMPP application database.
 * Existing non-empty databases are never imported or reset.
 */
if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "CLI only.\n");
    exit(2);
}

$root = dirname(__DIR__);
require_once $root . '/app/core/App.php';
$options = getopt('', ['database:', 'confirm-database:', 'dry-run', 'help']);
if (isset($options['help'])) {
    echo "Usage: php bin/db-update.php --database=zayanhardware_db --confirm-database=zayanhardware_db [--dry-run]\n";
    exit(0);
}

$databaseName = trim((string) ($options['database'] ?? ''));
$confirmation = trim((string) ($options['confirm-database'] ?? ''));
$allowedDatabases = ['zayanhardware_db'];
$protectedDatabases = ['mysql', 'information_schema', 'performance_schema', 'sys'];

if ($databaseName === '' || !hash_equals($databaseName, $confirmation)) {
    fwrite(STDERR, "STOP: pass --database and an identical --confirm-database value.\n");
    exit(2);
}
if (!in_array($databaseName, $allowedDatabases, true) || in_array($databaseName, $protectedDatabases, true)) {
    fwrite(STDERR, "STOP: this updater is allowlisted for zayanhardware_db on the verified local XAMPP instance only.\n");
    exit(2);
}
if (preg_match('/^[A-Za-z0-9_]{1,64}$/D', $databaseName) !== 1) {
    fwrite(STDERR, "STOP: invalid database identifier.\n");
    exit(2);
}

try {
    // Read .env without printing secrets. Explicit process environment wins.
    $envFile = $root . '/.env';
    if (is_file($envFile)) {
        foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) continue;
            [$key, $value] = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);
            if ($key === '' || getenv($key) !== false || array_key_exists($key, $_ENV)) continue;
            if (strlen($value) >= 2 && ($value[0] === '"' || $value[0] === "'") && $value[-1] === $value[0]) {
                $value = substr($value, 1, -1);
            }
            $_ENV[$key] = $value;
        }
    }

    $config = require $root . '/config/database.php';
    $configuredDatabase = (string) ($config['name'] ?? '');
    if (!hash_equals($databaseName, $configuredDatabase)) {
        throw new RuntimeException('The confirmed updater target must match DB_NAME in the private local .env file.');
    }
    $host = (string) ($config['host'] ?? '127.0.0.1');
    $port = (int) ($config['port'] ?? 3306);
    $user = (string) ($config['user'] ?? '');
    $pass = (string) ($config['pass'] ?? '');
    if (!in_array($host, ['127.0.0.1', 'localhost', '::1'], true) || $port !== 3306) {
        throw new RuntimeException('Only the local XAMPP MariaDB endpoint 127.0.0.1:3306 is permitted.');
    }

    $pdo = new PDO(
        sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $host, $port),
        $user,
        $pass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );

    $identity = $pdo->query('SELECT @@basedir AS basedir, @@datadir AS datadir, VERSION() AS version')->fetch();
    if (rtrim((string) $identity['basedir'], '/') !== '/opt/lampp'
        || rtrim((string) $identity['datadir'], '/') !== '/opt/lampp/var/mysql') {
        throw new RuntimeException('Connected server is not the verified local XAMPP MariaDB instance.');
    }

    $lockName = 'zayan_hardware_local_db_update';
    if ((int) $pdo->query("SELECT GET_LOCK(" . $pdo->quote($lockName) . ", 5)")->fetchColumn() !== 1) {
        throw new RuntimeException('Another database update is already running.');
    }

    $optionFile = tempnam(sys_get_temp_dir(), 'zayan-mysql-');
    if ($optionFile === false) throw new RuntimeException('Could not create a private MySQL option file.');
    $escapeOption = static fn(string $value): string => '"' . str_replace(["\\", '"', "\n", "\r"], ["\\\\", '\\"', '\\n', '\\r'], $value) . '"';
    $optionContents = "[client]\nhost=" . $escapeOption($host) . "\nport={$port}\nprotocol=tcp\nuser=" . $escapeOption($user) . "\npassword=" . $escapeOption($pass) . "\n";
    file_put_contents($optionFile, $optionContents, LOCK_EX);
    chmod($optionFile, 0600);

    $mysql = '/opt/lampp/bin/mysql';
    $dump = '/opt/lampp/bin/mysqldump';
    if (!is_executable($mysql)) throw new RuntimeException('XAMPP mysql client was not found.');
    $runSql = static function (string $sqlFile, string $schema) use ($mysql, $optionFile): void {
        $process = proc_open([$mysql, '--defaults-extra-file=' . $optionFile, '--database=' . $schema], [0 => ['file', $sqlFile, 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        if (!is_resource($process)) throw new RuntimeException('Could not start mysql client.');
        $stdout = stream_get_contents($pipes[1]); fclose($pipes[1]);
        $stderr = stream_get_contents($pipes[2]); fclose($pipes[2]);
        $status = proc_close($process);
        if ($status !== 0) throw new RuntimeException("mysql exited {$status}: " . trim((string) $stderr . "\n" . (string) $stdout));
    };

    $exists = $pdo->prepare('SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ?');
    $exists->execute([$databaseName]);
    $databaseExists = (int) $exists->fetchColumn() === 1;
    if (!$databaseExists) {
        if (isset($options['dry-run'])) {
            echo "[DRY RUN] Would create empty database {$databaseName} and import canonical schema.\n";
            @unlink($optionFile);
            $pdo->query("SELECT RELEASE_LOCK(" . $pdo->quote($lockName) . ")");
            exit(0);
        }
        $pdo->exec("CREATE DATABASE `{$databaseName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    }

    $tableQuery = $pdo->prepare("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_TYPE = 'BASE TABLE'");
    $tableQuery->execute([$databaseName]);
    $tableCount = (int) $tableQuery->fetchColumn();
    $schemaFile = $root . '/database/fresh_install.sql';
    if (!is_file($schemaFile) || !is_readable($schemaFile)) throw new RuntimeException('Canonical fresh-install schema is unavailable.');
    $schemaSql = file_get_contents($schemaFile);
    if ($schemaSql === false) throw new RuntimeException('Could not read canonical fresh-install schema.');
    preg_match_all('/^\\s*CREATE\\s+TABLE(?:\\s+IF\\s+NOT\\s+EXISTS)?\\s+`?([A-Za-z0-9_]+)`?/im', $schemaSql, $tableMatches);
    preg_match_all('/^\\s*CREATE\\s+TRIGGER\\s+`?([A-Za-z0-9_]+)`?/im', $schemaSql, $triggerMatches);
    $expectedTables = array_values(array_unique($tableMatches[1] ?? []));
    $expectedTriggers = array_values(array_unique($triggerMatches[1] ?? []));
    if ($expectedTables === []) throw new RuntimeException('Canonical schema contains no detectable CREATE TABLE statements.');

    $verifyCanonicalSchema = static function () use ($pdo, $databaseName, $expectedTables, $expectedTriggers): void {
        $tableQuery = $pdo->prepare("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_TYPE = 'BASE TABLE' AND TABLE_NAME <> 'schema_update_log' ORDER BY TABLE_NAME");
        $tableQuery->execute([$databaseName]);
        $actualTables = array_map('strval', $tableQuery->fetchAll(PDO::FETCH_COLUMN));
        // Match PHP's ordering on both sides; information_schema collation order can differ.
        sort($actualTables, SORT_STRING);
        $expected = $expectedTables;
        sort($expected, SORT_STRING);
        if ($actualTables !== $expected) {
            throw new RuntimeException('Canonical table inventory mismatch. Refusing to mark this database current.');
        }

        $triggerQuery = $pdo->prepare('SELECT TRIGGER_NAME FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = ? ORDER BY TRIGGER_NAME');
        $triggerQuery->execute([$databaseName]);
        $actualTriggers = array_map('strval', $triggerQuery->fetchAll(PDO::FETCH_COLUMN));
        sort($actualTriggers, SORT_STRING);
        $expectedTriggerNames = $expectedTriggers;
        sort($expectedTriggerNames, SORT_STRING);
        if ($actualTriggers !== $expectedTriggerNames) {
            throw new RuntimeException('Canonical trigger inventory mismatch. Refusing to mark this database current.');
        }
    };

    $freshInstallImported = $tableCount === 0;
    if ($freshInstallImported) {
        if (isset($options['dry-run'])) {
            echo "[DRY RUN] Would import database/fresh_install.sql into empty {$databaseName}.\n";
            @unlink($optionFile);
            $pdo->query("SELECT RELEASE_LOCK(" . $pdo->quote($lockName) . ")");
            exit(0);
        }
        $runSql($schemaFile, $databaseName);
        $tableQuery->execute([$databaseName]);
        $tableCount = (int) $tableQuery->fetchColumn();
        if ($tableCount !== count($expectedTables)) throw new RuntimeException("Fresh schema verification failed: {$tableCount} application tables found; expected " . count($expectedTables) . '.');
        echo "[PASS] Fresh schema imported ({$tableCount} tables).\n";
    } else {
        echo "[PASS] Existing schema detected ({$tableCount} tables); fresh-install SQL was not replayed.\n";
    }

    $ledgerExists = $pdo->prepare("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'schema_update_log'");
    $ledgerExists->execute([$databaseName]);
    $hasLedger = (int) $ledgerExists->fetchColumn() === 1;
    if (!$hasLedger && !isset($options['dry-run'])) {
        $pdo->exec("CREATE TABLE `{$databaseName}`.schema_update_log (
        update_id VARCHAR(120) NOT NULL PRIMARY KEY,
        checksum CHAR(64) NOT NULL,
        applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $hasLedger = true;
    }

    $baseline = 'fresh_install_v1';
    $baselineRecorded = false;
    if ($hasLedger) {
        $baselineCheck = $pdo->prepare("SELECT checksum FROM `{$databaseName}`.schema_update_log WHERE update_id = ?");
        $baselineCheck->execute([$baseline]);
        $baselineRecorded = $baselineCheck->fetchColumn() !== false;
    }
    if (!$baselineRecorded) {
        // Validate the parent tables required by the forward update. Optional feature tables
        // such as issue_likes are allowed to be absent here and are restored by a pending update.
        $canonicalTables = ['users', 'issues', 'issue_replies'];
        foreach ($canonicalTables as $table) {
            $check = $pdo->prepare("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?");
            $check->execute([$databaseName, $table]);
            if ((int) $check->fetchColumn() !== 1) throw new RuntimeException("Schema baseline check failed: missing {$table}.");
        }
        // Existing installations may intentionally be behind the canonical schema.
        // Their missing objects are validated against pending forward updates below.
        if ($freshInstallImported) $verifyCanonicalSchema();
        if (!isset($options['dry-run'])) {
            $pdo->prepare("INSERT INTO `{$databaseName}`.schema_update_log (update_id, checksum) VALUES (?, ?)")->execute([$baseline, hash_file('sha256', $schemaFile)]);
        }
        echo "[PASS] Canonical schema baseline " . (isset($options['dry-run']) ? 'would be recorded' : 'recorded') . ".\n";
    }

    $updates = glob($root . '/database/updates/*.sql') ?: [];
    sort($updates, SORT_STRING);
    $pending = [];
    foreach ($updates as $file) {
        $id = basename($file, '.sql');
        if (preg_match('/^\d{8}_\d{6}_[a-z0-9_]+$/D', $id) !== 1) throw new RuntimeException("Invalid update filename: {$id}");
        $checksum = hash_file('sha256', $file);
        if (!$hasLedger) { $pending[] = [$id, $file, $checksum]; continue; }
        $check = $pdo->prepare("SELECT checksum FROM `{$databaseName}`.schema_update_log WHERE update_id = ?");
        $check->execute([$id]);
        $appliedChecksum = $check->fetchColumn();
        if ($appliedChecksum !== false) {
            if (!hash_equals((string) $appliedChecksum, $checksum)) throw new RuntimeException("Applied update {$id} has changed. Restore its original checksum before continuing.");
            continue;
        }
        $pending[] = [$id, $file, $checksum];
    }

    // Preflight schema drift before applying any DDL. Every missing canonical
    // table/trigger must be explicitly created by a pending forward update;
    // unexpected objects are rejected rather than silently adopted.
    $actualTableQuery = $pdo->prepare("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_TYPE = 'BASE TABLE' AND TABLE_NAME <> 'schema_update_log' ORDER BY TABLE_NAME");
    $actualTableQuery->execute([$databaseName]);
    $actualTables = array_map('strval', $actualTableQuery->fetchAll(PDO::FETCH_COLUMN));
    $missingTables = array_values(array_diff($expectedTables, $actualTables));
    $extraTables = array_values(array_diff($actualTables, $expectedTables));
    if ($extraTables !== []) throw new RuntimeException('Unexpected database tables detected: ' . implode(', ', $extraTables) . '. No SQL was applied.');

    $actualTriggerQuery = $pdo->prepare('SELECT TRIGGER_NAME FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = ? ORDER BY TRIGGER_NAME');
    $actualTriggerQuery->execute([$databaseName]);
    $actualTriggerNames = array_map('strval', $actualTriggerQuery->fetchAll(PDO::FETCH_COLUMN));
    $missingTriggers = array_values(array_diff($expectedTriggers, $actualTriggerNames));
    $extraTriggers = array_values(array_diff($actualTriggerNames, $expectedTriggers));
    if ($extraTriggers !== []) throw new RuntimeException('Unexpected database triggers detected: ' . implode(', ', $extraTriggers) . '. No SQL was applied.');

    $pendingCreatesTables = [];
    $pendingCreatesTriggers = [];
    foreach ($pending as [, $pendingFile]) {
        $pendingSql = file_get_contents($pendingFile);
        if ($pendingSql === false) throw new RuntimeException('Could not inspect a pending SQL update.');
        preg_match_all('/^\\s*CREATE\\s+TABLE(?:\\s+IF\\s+NOT\\s+EXISTS)?\\s+`?([A-Za-z0-9_]+)`?/im', $pendingSql, $createdTableMatches);
        preg_match_all('/^\\s*CREATE\\s+TRIGGER\\s+`?([A-Za-z0-9_]+)`?/im', $pendingSql, $createdTriggerMatches);
        $pendingCreatesTables = array_merge($pendingCreatesTables, $createdTableMatches[1] ?? []);
        $pendingCreatesTriggers = array_merge($pendingCreatesTriggers, $createdTriggerMatches[1] ?? []);
    }
    $uncoveredTables = array_values(array_diff($missingTables, $pendingCreatesTables));
    $uncoveredTriggers = array_values(array_diff($missingTriggers, $pendingCreatesTriggers));
    if ($uncoveredTables !== [] || $uncoveredTriggers !== []) {
        $missingObjects = array_merge($uncoveredTables, $uncoveredTriggers);
        throw new RuntimeException('Existing schema is incomplete and pending updates do not create: ' . implode(', ', $missingObjects) . '. No SQL was applied.');
    }

    if ($pending === []) {
        echo "[PASS] No pending database updates.\n";
    } else {
        if (isset($options['dry-run'])) {
            foreach ($pending as [$id]) echo "[DRY RUN] Pending update: {$id}\n";
        } else {
            if (!is_executable($dump)) throw new RuntimeException('XAMPP mysqldump client is required before applying updates.');
            $backupRoot = rtrim((string) (getenv('DB_UPDATE_BACKUP_DIR') ?: (getenv('HOME') ?: sys_get_temp_dir()) . '/.local/share/zayan-hardware/db-backups'), '/');
            if (!is_dir($backupRoot) && !mkdir($backupRoot, 0700, true) && !is_dir($backupRoot)) throw new RuntimeException('Could not create private database backup directory.');
            chmod($backupRoot, 0700);
            foreach ($pending as [$id, $file, $checksum]) {
                $backup = $backupRoot . '/' . $databaseName . '_' . gmdate('Ymd_His') . '_' . $id . '.sql';
                $process = proc_open([$dump, '--defaults-extra-file=' . $optionFile, '--single-transaction', '--routines', '--triggers', '--events', $databaseName], [0 => ['pipe', 'r'], 1 => ['file', $backup, 'w'], 2 => ['pipe', 'w']], $pipes);
                if (!is_resource($process)) throw new RuntimeException('Could not start mysqldump.');
                fclose($pipes[0]); $dumpError = stream_get_contents($pipes[2]); fclose($pipes[2]);
                $dumpStatus = proc_close($process);
                if ($dumpStatus !== 0 || !is_file($backup) || filesize($backup) === 0) throw new RuntimeException("Backup failed before {$id}: " . trim((string) $dumpError));
                chmod($backup, 0600);
                echo "[BACKUP] {$backup}\n";
                $runSql($file, $databaseName);
                $pdo->prepare("INSERT INTO `{$databaseName}`.schema_update_log (update_id, checksum) VALUES (?, ?)")->execute([$id, $checksum]);
                echo "[PASS] Applied {$id}.\n";
            }
        }
    }

    if (!isset($options['dry-run'])) $verifyCanonicalSchema();
    echo "DATABASE UPDATE CHECK PASSED for {$databaseName} on XAMPP " . (string) $identity['version'] . ".\n";
    $pdo->query("SELECT RELEASE_LOCK(" . $pdo->quote($lockName) . ")");
    @unlink($optionFile);
} catch (Throwable $error) {
    if (isset($optionFile) && is_file($optionFile)) @unlink($optionFile);
    fwrite(STDERR, "[STOP] " . $error->getMessage() . "\n");
    exit(1);
}
