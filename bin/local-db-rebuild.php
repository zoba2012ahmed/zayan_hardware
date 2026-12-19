<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "CLI only.\n");
    exit(2);
}

$root = dirname(__DIR__);
$sqlFile = $root . '/database/fresh_install.sql';
$marker = $root . '/storage/.local-db-schema.sha256';
$backupDir = $root . '/storage/db-backups';
$mysql = '/opt/lampp/bin/mysql';
$dump = '/opt/lampp/bin/mysqldump';

$fail = static function (string $message, int $code = 1): never {
    fwrite(STDERR, "LOCAL DB REBUILD FAILED: {$message}\n");
    exit($code);
};

if (!is_file($sqlFile) || !is_readable($sqlFile)) {
    $fail('Canonical SQL file is missing or unreadable.');
}
if (!is_executable($mysql) || !is_executable($dump) || realpath('/opt/lampp') !== '/opt/lampp') {
    $fail('Expected XAMPP binaries under /opt/lampp were not found.');
}

$envFile = $root . '/.env';
if (is_file($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);
        if ($key === '' || getenv($key) !== false || isset($_ENV[$key])) {
            continue;
        }
        if (strlen($value) >= 2 && ($value[0] === '"' || $value[0] === "'") && $value[-1] === $value[0]) {
            $value = substr($value, 1, -1);
        }
        $_ENV[$key] = $value;
    }
}

require_once $root . '/app/core/App.php';

$config = require $root . '/config/database.php';
$host = (string) ($config['host'] ?? '');
$port = (int) ($config['port'] ?? 0);
$db = (string) ($config['name'] ?? '');
$user = (string) ($config['user'] ?? '');
$password = (string) ($config['pass'] ?? '');

if ($host !== '127.0.0.1' || $port !== 3306 || $db !== 'zayanhardware_db') {
    $fail('Refusing target. Required DB_HOST=127.0.0.1, DB_PORT=3306, DB_NAME=zayanhardware_db.');
}
if ($user === '') {
    $fail('DB_USER is empty.');
}

$sql = file_get_contents($sqlFile);
if (!is_string($sql) || trim($sql) === '' || preg_match('/^\s*(CREATE\s+DATABASE|USE\s+)/im', $sql) === 1) {
    $fail('Canonical SQL is empty or attempts to select/create another database.');
}
$hash = hash('sha256', $sql);
$oldHash = is_file($marker) ? trim((string) file_get_contents($marker)) : '';
// --verify-only checks the already-imported schema and may write only the
// local hash marker. It must never create a backup, drop a database, or import SQL.
$verifyOnly = ($argv[1] ?? '') === '--verify-only';
if (count($argv) > 1 && !$verifyOnly) {
    $fail('Usage: php bin/local-db-rebuild.php [--verify-only].');
}
if (hash_equals($oldHash, $hash) && !$verifyOnly) {
    echo "LOCAL DB: schema unchanged; no SQL executed.\n";
    exit(0);
}

$readInventory = static function (PDO $pdo, string $database, string $schemaSql): array {
    preg_match_all('/^\\s*CREATE\\s+TABLE\\s+(?:IF\\s+NOT\\s+EXISTS\\s+)?\x60?([A-Za-z0-9_]+)\x60?/im', $schemaSql, $tableMatches);
    preg_match_all('/^\\s*CREATE\\s+TRIGGER\\s+\x60?([A-Za-z0-9_]+)\x60?/im', $schemaSql, $triggerMatches);
    $expectedTables = array_values(array_unique($tableMatches[1] ?? []));
    $expectedTriggers = array_values(array_unique($triggerMatches[1] ?? []));
    sort($expectedTables, SORT_STRING);
    sort($expectedTriggers, SORT_STRING);

    $query = $pdo->prepare("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_TYPE = 'BASE TABLE'");
    $query->execute([$database]);
    $actualTables = array_map('strval', $query->fetchAll(PDO::FETCH_COLUMN));
    $query = $pdo->prepare('SELECT TRIGGER_NAME FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = ?');
    $query->execute([$database]);
    $actualTriggers = array_map('strval', $query->fetchAll(PDO::FETCH_COLUMN));
    sort($actualTables, SORT_STRING);
    sort($actualTriggers, SORT_STRING);

    return [
        'expected_tables' => $expectedTables,
        'expected_triggers' => $expectedTriggers,
        'actual_tables' => $actualTables,
        'actual_triggers' => $actualTriggers,
        'missing_tables' => array_values(array_diff($expectedTables, $actualTables)),
        'extra_tables' => array_values(array_diff($actualTables, $expectedTables)),
        'missing_triggers' => array_values(array_diff($expectedTriggers, $actualTriggers)),
        'extra_triggers' => array_values(array_diff($actualTriggers, $expectedTriggers)),
    ];
};

$formatNames = static function (array $names): string {
    return $names === [] ? '(none)' : implode(', ', $names);
};

try {
    $pdo = new PDO(
        "mysql:host={$host};port={$port};charset=utf8mb4",
        $user,
        $password,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
    $server = $pdo->query('SELECT @@datadir AS data_dir, @@port AS server_port')->fetch();
    if (rtrim((string) ($server['data_dir'] ?? ''), '/') !== '/opt/lampp/var/mysql'
        || (int) ($server['server_port'] ?? 0) !== 3306) {
        $fail('Connected server is not XAMPP at /opt/lampp/var/mysql:3306.');
    }

    if ($verifyOnly) {
        $inventory = $readInventory($pdo, $db, $sql);
        if ($inventory['expected_tables'] === [] || $inventory['expected_triggers'] === []
            || $inventory['actual_tables'] !== $inventory['expected_tables']
            || $inventory['actual_triggers'] !== $inventory['expected_triggers']) {
            $fail(
                'Read-only inventory verification failed. '
                . 'Tables: expected ' . count($inventory['expected_tables']) . ', actual ' . count($inventory['actual_tables'])
                . '; missing [' . $formatNames($inventory['missing_tables']) . ']'
                . '; extra [' . $formatNames($inventory['extra_tables']) . ']. '
                . 'Triggers: expected ' . count($inventory['expected_triggers']) . ', actual ' . count($inventory['actual_triggers'])
                . '; missing [' . $formatNames($inventory['missing_triggers']) . ']'
                . '; extra [' . $formatNames($inventory['extra_triggers']) . ']. Marker not updated.'
            );
        }
        if (!is_dir(dirname($marker)) && !mkdir(dirname($marker), 0770, true) && !is_dir(dirname($marker))) {
            $fail('Cannot create local schema marker directory.');
        }
        if (file_put_contents($marker, $hash . "\\n", LOCK_EX) === false) {
            $fail('Existing schema verified, but marker write failed.');
        }
        chmod($marker, 0600);
        echo "LOCAL DB: read-only verification passed; " . count($inventory['actual_tables'])
            . " tables and " . count($inventory['actual_triggers']) . " triggers match canonical SQL.\\n";
        echo "LOCAL DB: schema SHA-256 {$hash}; marker saved. No SQL executed.\\n";
        exit(0);
    }

    $cnf = tempnam(sys_get_temp_dir(), 'zayan-mysql-');
    if ($cnf === false) {
        $fail('Cannot create temporary MySQL client config.');
    }
    $quote = static fn(string $v): string => '"' . str_replace(["\\", '"', "\r", "\n"], ["\\\\", '\\"', '', ''], $v) . '"';
    $cnfText = "[client]\nhost={$host}\nport={$port}\nuser=" . $quote($user) . "\npassword=" . $quote($password) . "\n";
    if (file_put_contents($cnf, $cnfText, LOCK_EX) === false || !chmod($cnf, 0600)) {
        @unlink($cnf);
        $fail('Cannot secure temporary MySQL client config.');
    }

    try {
        $exists = $pdo->prepare('SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ?');
        $exists->execute([$db]);
        $dbExists = (int) $exists->fetchColumn() === 1;
        $tables = 0;
        if ($dbExists) {
            $count = $pdo->prepare("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = ?");
            $count->execute([$db]);
            $tables = (int) $count->fetchColumn();
        }

        if ($tables > 0) {
            if (!is_dir($backupDir) && !mkdir($backupDir, 0700, true) && !is_dir($backupDir)) {
                $fail('Cannot create local backup directory.');
            }
            @chmod($backupDir, 0700);
            $backup = $backupDir . '/before-schema-rebuild-' . gmdate('Ymd-His') . '.sql';
            $backupHandle = @fopen($backup, 'x');
            if ($backupHandle === false || !@chmod($backup, 0600)) {
                if (is_resource($backupHandle)) fclose($backupHandle);
                @unlink($backup);
                $fail('Could not create a private backup file; database was not dropped.');
            }
            fclose($backupHandle);
            $cmd = [$dump, '--defaults-extra-file=' . $cnf, '--single-transaction', '--routines', '--triggers', '--events', '--hex-blob', '--no-tablespaces', '--databases', $db];
            $pipes = [];
            $proc = proc_open($cmd, [0 => ['pipe', 'r'], 1 => ['file', $backup, 'w'], 2 => ['pipe', 'w']], $pipes, $root);
            if (!is_resource($proc)) {
                $fail('Could not start XAMPP mysqldump.');
            }
            fclose($pipes[0]);
            $dumpError = stream_get_contents($pipes[2]);
            fclose($pipes[2]);
            $dumpStatus = proc_close($proc);
            if ($dumpStatus !== 0 || !is_file($backup) || filesize($backup) < 128) {
                @unlink($backup);
                $fail('Backup failed; database was not dropped. ' . trim((string) $dumpError));
            }
            $checksumFile = $backup . '.sha256';
            if (file_put_contents($checksumFile, hash_file('sha256', $backup) . '  ' . basename($backup) . "\n", LOCK_EX) === false) {
                $fail('Backup was created but its checksum file could not be written; database was not dropped.');
            }
            chmod($backup, 0600);
            chmod($checksumFile, 0600);
            echo "LOCAL DB: backup saved: {$backup}\n";
        }

        $pdo->exec("DROP DATABASE IF EXISTS `{$db}`");
        $pdo->exec("CREATE DATABASE `{$db}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

        $cmd = [$mysql, '--defaults-extra-file=' . $cnf, '--default-character-set=utf8mb4', $db];
        $pipes = [];
        $proc = proc_open($cmd, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $root);
        if (!is_resource($proc)) {
            $fail('Could not start XAMPP mysql import.');
        }
        $input = fopen($sqlFile, 'rb');
        if ($input === false) {
            fclose($pipes[0]);
            $fail('Cannot read canonical SQL for import.');
        }
        $copied = stream_copy_to_stream($input, $pipes[0]);
        fclose($input);
        if ($copied === false || $copied !== filesize($sqlFile)) {
            fclose($pipes[0]);
            $fail('Could not stream the complete canonical SQL file into mysql.');
        }
        fclose($pipes[0]);
        $out = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        $err = stream_get_contents($pipes[2]);
        fclose($pipes[2]);
        $status = proc_close($proc);
        if ($status !== 0) {
            $fail('SQL import failed with mysql exit ' . $status . ': ' . trim((string) $err . ' ' . (string) $out));
        }

        $inventory = $readInventory($pdo, $db, $sql);
        $tableCount = count($inventory['actual_tables']);
        $triggerCount = count($inventory['actual_triggers']);

        if ($inventory['expected_tables'] === [] || $inventory['expected_triggers'] === []
            || $inventory['actual_tables'] !== $inventory['expected_tables']
            || $inventory['actual_triggers'] !== $inventory['expected_triggers']) {
            $fail(
                "Schema inventory mismatch: {$tableCount} tables / {$triggerCount} triggers. "
                . 'Missing tables [' . $formatNames($inventory['missing_tables']) . ']; '
                . 'extra tables [' . $formatNames($inventory['extra_tables']) . ']; '
                . 'missing triggers [' . $formatNames($inventory['missing_triggers']) . ']; '
                . 'extra triggers [' . $formatNames($inventory['extra_triggers']) . ']. Marker not updated.'
            );
        }

        if (!is_dir(dirname($marker)) && !mkdir(dirname($marker), 0770, true) && !is_dir(dirname($marker))) {
            $fail('Cannot create local schema marker directory.');
        }
        if (file_put_contents($marker, $hash . "\n", LOCK_EX) === false) {
            $fail('Schema installed but marker write failed.');
        }
        chmod($marker, 0600);
        echo "LOCAL DB: rebuilt {$db}; {$tableCount} tables and {$triggerCount} triggers verified.\n";
        echo "LOCAL DB: schema SHA-256 {$hash}\n";
    } finally {
        @unlink($cnf);
    }
} catch (Throwable $error) {
    if ($error instanceof PDOException) {
        $fail('Database operation failed (SQLSTATE ' . (string) ($error->errorInfo[0] ?? $error->getCode()) . ').');
    }
    $fail($error->getMessage());
}
