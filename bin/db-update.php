<?php
declare(strict_types=1);

/**
 * Local XAMPP database updater.
 *
 * First bootstrap is restricted to the explicitly approved disposable test DB.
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
    echo "Usage: php bin/db-update.php --database=TEST_DB --confirm-database=TEST_DB [--dry-run]\n";
    exit(0);
}

$databaseName = trim((string) ($options['database'] ?? ''));
$confirmation = trim((string) ($options['confirm-database'] ?? ''));
$allowedDatabases = ['zayan_retention_test_20261218_a'];
$protectedDatabases = ['zayanhardware_db', 'zayan_fresh_install_test_20261218'];

if ($databaseName === '' || !hash_equals($databaseName, $confirmation)) {
    fwrite(STDERR, "STOP: pass --database and an identical --confirm-database value.\n");
    exit(2);
}
if (!in_array($databaseName, $allowedDatabases, true) || in_array($databaseName, $protectedDatabases, true)) {
    fwrite(STDERR, "STOP: this updater is currently allowlisted for the isolated retention test database only.\n");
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

    if ($tableCount === 0) {
        if (isset($options['dry-run'])) {
            echo "[DRY RUN] Would import database/fresh_install.sql into empty {$databaseName}.\n";
            @unlink($optionFile);
            $pdo->query("SELECT RELEASE_LOCK(" . $pdo->quote($lockName) . ")");
            exit(0);
        }
        $runSql($schemaFile, $databaseName);
        $tableQuery->execute([$databaseName]);
        $tableCount = (int) $tableQuery->fetchColumn();
        if ($tableCount < 37) throw new RuntimeException("Fresh schema verification failed: {$tableCount} tables found; expected at least 37.");
        echo "[PASS] Fresh schema imported ({$tableCount} tables).\n";
    } elseif ($tableCount < 37) {
        throw new RuntimeException("Refusing to update a partial/non-empty schema ({$tableCount} tables). No SQL was applied.");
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
    $baselineCheck = $pdo->prepare("SELECT checksum FROM `{$databaseName}`.schema_update_log WHERE update_id = ?");
    if ($hasLedger) $baselineCheck->execute([$baseline]);
    if (!$hasLedger || $baselineCheck->fetchColumn() === false) {
        $canonicalTables = ['users', 'issues', 'issue_likes', 'reputation_events', 'account_deletion_requests', 'security_audit_logs'];
        foreach ($canonicalTables as $table) {
            $check = $pdo->prepare("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?");
            $check->execute([$databaseName, $table]);
            if ((int) $check->fetchColumn() !== 1) throw new RuntimeException("Schema baseline check failed: missing {$table}.");
        }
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
        $check = $pdo->prepare("SELECT checksum FROM `{$databaseName}`.schema_update_log WHERE update_id = ?");
        if (!$hasLedger) { $pending[] = [$id, $file, $checksum]; continue; }
        $check->execute([$id]);
        $appliedChecksum = $check->fetchColumn();
        if ($appliedChecksum !== false) {
            if (!hash_equals((string) $appliedChecksum, $checksum)) throw new RuntimeException("Applied update {$id} has changed. Restore its original checksum before continuing.");
            continue;
        }
        $pending[] = [$id, $file, $checksum];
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

    echo "DATABASE UPDATE CHECK PASSED for {$databaseName} on XAMPP " . (string) $identity['version'] . ".\n";
    $pdo->query("SELECT RELEASE_LOCK(" . $pdo->quote($lockName) . ")");
    @unlink($optionFile);
} catch (Throwable $error) {
    if (isset($optionFile) && is_file($optionFile)) @unlink($optionFile);
    fwrite(STDERR, "[STOP] " . $error->getMessage() . "\n");
    exit(1);
}
