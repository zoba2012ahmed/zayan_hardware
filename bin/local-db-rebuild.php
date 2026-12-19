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
if (hash_equals($oldHash, $hash)) {
    echo "LOCAL DB: schema unchanged; no SQL executed.\n";
    exit(0);
}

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
            $count = $pdo->prepare("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_TYPE = 'BASE TABLE'");
            $count->execute([$db]);
            $tables = (int) $count->fetchColumn();
        }

        if ($tables > 0) {
            if (!is_dir($backupDir) && !mkdir($backupDir, 0700, true) && !is_dir($backupDir)) {
                $fail('Cannot create local backup directory.');
            }
            $backup = $backupDir . '/before-schema-rebuild-' . gmdate('Ymd-His') . '.sql';
            $cmd = [$dump, '--defaults-extra-file=' . $cnf, '--single-transaction', '--routines', '--triggers', '--events', '--hex-blob', '--databases', $db];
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
            file_put_contents($backup . '.sha256', hash_file('sha256', $backup) . '  ' . basename($backup) . "\n", LOCK_EX);
            chmod($backup, 0600);
            chmod($backup . '.sha256', 0600);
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
        stream_copy_to_stream($input, $pipes[0]);
        fclose($input);
        fclose($pipes[0]);
        $out = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        $err = stream_get_contents($pipes[2]);
        fclose($pipes[2]);
        $status = proc_close($proc);
        if ($status !== 0) {
            $fail('SQL import failed with mysql exit ' . $status . ': ' . trim((string) $err . ' ' . (string) $out));
        }

        $check = $pdo->prepare("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_TYPE = 'BASE TABLE'");
        $check->execute([$db]);
        $tableCount = (int) $check->fetchColumn();
        $check = $pdo->prepare('SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = ?');
        $check->execute([$db]);
        $triggerCount = (int) $check->fetchColumn();
        if ($tableCount !== 36 || $triggerCount !== 29) {
            $fail("Schema inventory mismatch: {$tableCount} tables / {$triggerCount} triggers; expected 36 / 29. Marker not updated.");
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
