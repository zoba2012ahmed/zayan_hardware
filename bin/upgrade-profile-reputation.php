<?php
declare(strict_types=1);

use App\Core\App;
use App\Models\Database;

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "This upgrade command is CLI-only.\n");
    exit(2);
}

$options = getopt('', ['confirm-database:', 'apply-profile-reputation-v1']);
$confirmedDatabase = (string) ($options['confirm-database'] ?? '');
if ($confirmedDatabase === '' || !isset($options['apply-profile-reputation-v1'])) {
    fwrite(STDERR, "Usage: php bin/upgrade-profile-reputation.php --confirm-database=DB_NAME --apply-profile-reputation-v1\n");
    exit(2);
}

$root = dirname(__DIR__);
try {
    require $root . '/app/core/App.php';
    $autoload = $root . '/vendor/autoload.php';
if (is_file($autoload)) {
    require $autoload;
} else {
    spl_autoload_register(static function (string $class) use ($root): void {
        $map = [
            'App\\Core\\' => '/app/core/',
            'App\\Controllers\\' => '/app/controllers/',
            'App\\Models\\' => '/app/models/',
            'App\\Services\\' => '/app/services/',
            'App\\Middleware\\' => '/app/middleware/',
        ];
        foreach ($map as $prefix => $directory) {
            if (!str_starts_with($class, $prefix)) continue;
            $file = $root . $directory . str_replace('\\\\', '/', substr($class, strlen($prefix))) . '.php';
            if (is_file($file)) require $file;
            return;
        }
    });
}
    App::boot($root);
    $configuredDatabase = (string) App::config('database.name', '');
    if ($configuredDatabase === '' || !hash_equals($configuredDatabase, $confirmedDatabase)) {
        fwrite(STDERR, "Database confirmation does not match the configured DB_NAME. No changes were made.\n");
        exit(2);
    }
    $databaseConfig = (array) App::config('database', []);
    $pdo = Database::connection();
} catch (\Throwable $error) {
    fwrite(STDERR, "UPGRADE_INITIALIZATION_FAILED " . get_class($error) . ": " . $error->getMessage() . "\n");
    exit(1);
}

$lockName = 'zayan_profile_reputation_upgrade_v1';
$lockAcquired = false;
$exitCode = 0;

try {
    $lockAcquired = (int) $pdo->query("SELECT GET_LOCK('{$lockName}', 10)")->fetchColumn() === 1;
    if (!$lockAcquired) throw new RuntimeException('Could not acquire the schema-upgrade lock.');

    $requiredTables = ['users', 'issues', 'issue_replies', 'technician_profiles', 'reputation_events'];
    $tableCheck = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND TABLE_TYPE = "BASE TABLE"'
    );
    foreach ($requiredTables as $table) {
        $tableCheck->execute([$table]);
        if ((int) $tableCheck->fetchColumn() !== 1) {
            throw new RuntimeException('Unsupported Zayan Hardware schema; missing required table: ' . $table);
        }
    }

    // A restorable private backup is mandatory because MySQL/MariaDB DDL commits implicitly.
    $backupDirectory = $root . '/storage/private/backups';
    if (!is_dir($backupDirectory) && !mkdir($backupDirectory, 0700, true) && !is_dir($backupDirectory)) {
        throw new RuntimeException('Cannot create the private database-backup directory.');
    }
    @chmod($backupDirectory, 0700);
    $dumpBinary = (string) (getenv('MYSQLDUMP_BIN') ?: '');
    if ($dumpBinary === '') {
        $dumpBinary = is_executable('/opt/lampp/bin/mysqldump')
            ? '/opt/lampp/bin/mysqldump'
            : 'mysqldump';
    }
    $backupPath = $backupDirectory . '/pre-profile-reputation-v1-' . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.sql';
    $backupHandle = fopen($backupPath, 'xb');
    if ($backupHandle === false) throw new RuntimeException('Cannot create the private database backup file.');
    @chmod($backupPath, 0600);

    $environment = getenv();
    if (!is_array($environment)) $environment = [];
    $environment['MYSQL_PWD'] = (string) ($databaseConfig['pass'] ?? '');
    $dumpCommand = [
        $dumpBinary,
        '--single-transaction',
        '--routines',
        '--triggers',
        '--hex-blob',
        '--default-character-set=utf8mb4',
        '--host=' . (string) ($databaseConfig['host'] ?? '127.0.0.1'),
        '--port=' . (string) (int) ($databaseConfig['port'] ?? 3306),
        '--user=' . (string) ($databaseConfig['user'] ?? ''),
        $configuredDatabase,
    ];
    $pipes = [];
    $process = proc_open(
        $dumpCommand,
        [0 => ['pipe', 'r'], 1 => $backupHandle, 2 => ['pipe', 'w']],
        $pipes,
        $root,
        $environment
    );
    if (!is_resource($process)) {
        fclose($backupHandle);
        @unlink($backupPath);
        throw new RuntimeException('Could not start mysqldump. Set MYSQLDUMP_BIN to the correct executable.');
    }
    fclose($pipes[0]);
    $dumpError = stream_get_contents($pipes[2]);
    fclose($pipes[2]);
    $dumpExit = proc_close($process);
    fflush($backupHandle);
    fclose($backupHandle);
    clearstatcache(true, $backupPath);
    $backupSize = is_file($backupPath) ? (int) filesize($backupPath) : 0;
    if ($dumpExit !== 0 || $backupSize < 1024) {
        @unlink($backupPath);
        throw new RuntimeException('Database backup failed or was unexpectedly small. ' . trim((string) $dumpError));
    }
    $backupHash = hash_file('sha256', $backupPath);
    if (!is_string($backupHash)) throw new RuntimeException('Could not verify the generated database backup.');
    fwrite(STDOUT, "BACKUP_OK file=storage/private/backups/" . basename($backupPath) . " bytes={$backupSize} sha256={$backupHash}\n");

    $columnExists = static function (string $table, string $column) use ($pdo): bool {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
        );
        $stmt->execute([$table, $column]);
        return (int) $stmt->fetchColumn() === 1;
    };
    $addColumn = static function (string $table, string $column, string $definition) use ($pdo, $columnExists): void {
        if (!$columnExists($table, $column)) {
            $pdo->exec('ALTER TABLE `' . $table . '` ADD COLUMN `' . $column . '` ' . $definition);
            fwrite(STDOUT, "Added {$table}.{$column}\n");
        } else {
            fwrite(STDOUT, "Already present: {$table}.{$column}\n");
        }
    };

    $addColumn('users', 'community_rank_hidden', 'TINYINT(1) NOT NULL DEFAULT 0');
    $addColumn('users', 'show_last_activity', 'TINYINT(1) NOT NULL DEFAULT 1');
    $addColumn('users', 'technical_profile_public', 'TINYINT(1) NOT NULL DEFAULT 1');
    $addColumn('users', 'social_bio', 'VARCHAR(500) NULL');
    $addColumn('issues', 'paused_at', 'DATETIME NULL');
    $addColumn('issues', 'paused_by', 'BIGINT UNSIGNED NULL');
    $addColumn('issue_replies', 'outcome_status', "ENUM('error_found','not_solved','solution_worked','not_tested') NULL");
    $addColumn('issue_replies', 'requires_owner_response', 'TINYINT(1) NOT NULL DEFAULT 0');
    $addColumn('issue_replies', 'owner_response_started_at', 'DATETIME NULL');

    $tableSql = [
        'workbench_items' => "CREATE TABLE workbench_items (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id BIGINT UNSIGNED NOT NULL,
            caption VARCHAR(180) NULL,
            description TEXT NULL,
            image_path VARCHAR(500) NOT NULL,
            mime_type VARCHAR(100) NOT NULL,
            file_size BIGINT UNSIGNED NOT NULL,
            visibility ENUM('public','private') NOT NULL DEFAULT 'public',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            deleted_at DATETIME NULL,
            PRIMARY KEY (id),
            KEY idx_workbench_user_visibility (user_id, visibility, deleted_at, created_at),
            CONSTRAINT fk_workbench_item_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        'workbench_item_likes' => "CREATE TABLE workbench_item_likes (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            item_id BIGINT UNSIGNED NOT NULL,
            user_id BIGINT UNSIGNED NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_workbench_like_item_user (item_id, user_id),
            KEY idx_workbench_likes_user (user_id, created_at),
            CONSTRAINT fk_workbench_like_item FOREIGN KEY (item_id) REFERENCES workbench_items(id) ON DELETE RESTRICT,
            CONSTRAINT fk_workbench_like_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        'workbench_item_comments' => "CREATE TABLE workbench_item_comments (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            item_id BIGINT UNSIGNED NOT NULL,
            user_id BIGINT UNSIGNED NOT NULL,
            body VARCHAR(2000) NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NULL,
            deleted_at DATETIME NULL,
            PRIMARY KEY (id),
            KEY idx_workbench_comments_item (item_id, deleted_at, created_at),
            KEY idx_workbench_comments_user (user_id, created_at),
            CONSTRAINT fk_workbench_comment_item FOREIGN KEY (item_id) REFERENCES workbench_items(id) ON DELETE RESTRICT,
            CONSTRAINT fk_workbench_comment_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        'issue_likes' => "CREATE TABLE issue_likes (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            issue_id BIGINT UNSIGNED NOT NULL,
            user_id BIGINT UNSIGNED NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_issue_like_issue_user (issue_id, user_id),
            KEY idx_issue_likes_user (user_id, created_at),
            CONSTRAINT fk_issue_like_issue FOREIGN KEY (issue_id) REFERENCES issues(id) ON DELETE RESTRICT,
            CONSTRAINT fk_issue_like_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        'interaction_rating_events' => "CREATE TABLE interaction_rating_events (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id BIGINT UNSIGNED NOT NULL,
            source_user_id BIGINT UNSIGNED NULL,
            event_type ENUM('timely_reply','owner_follow_up','accepted_solution','like_given','like_received','qualifying_comment','response_overdue','manual_adjustment') NOT NULL,
            source_type VARCHAR(40) NOT NULL,
            source_id BIGINT UNSIGNED NULL,
            source_event_key VARCHAR(190) NOT NULL,
            score_delta DECIMAL(5,3) NOT NULL,
            reason VARCHAR(255) NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_interaction_rating_source_event (source_event_key),
            KEY idx_interaction_rating_user_created (user_id, created_at),
            KEY idx_interaction_rating_source_user (source_user_id, created_at),
            CONSTRAINT chk_interaction_rating_delta CHECK (score_delta >= -2.000 AND score_delta <= 2.000),
            CONSTRAINT fk_interaction_rating_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
            CONSTRAINT fk_interaction_rating_source_user FOREIGN KEY (source_user_id) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ];
    foreach ($tableSql as $name => $sql) {
        $exists = $pdo->prepare(
            'SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'
        );
        $exists->execute([$name]);
        if ((int) $exists->fetchColumn() === 0) {
            $pdo->exec($sql);
            fwrite(STDOUT, "Created {$name}\n");
        } else {
            fwrite(STDOUT, "Already present: {$name}\n");
        }
    }

    $pdo->exec("ALTER TABLE interaction_rating_events MODIFY COLUMN event_type ENUM('timely_reply','owner_follow_up','accepted_solution','like_given','like_received','qualifying_comment','response_overdue','manual_adjustment') NOT NULL");

    $triggerSql = [
        'trg_workbench_items_no_physical_delete' => "CREATE TRIGGER trg_workbench_items_no_physical_delete
            BEFORE DELETE ON workbench_items FOR EACH ROW
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Workbench items must be soft-deleted'",
        'trg_interaction_rating_events_no_update' => "CREATE TRIGGER trg_interaction_rating_events_no_update
            BEFORE UPDATE ON interaction_rating_events FOR EACH ROW
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Interaction rating events are immutable'",
        'trg_interaction_rating_events_no_delete' => "CREATE TRIGGER trg_interaction_rating_events_no_delete
            BEFORE DELETE ON interaction_rating_events FOR EACH ROW
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Interaction rating events must be retained'",
    ];
    foreach ($triggerSql as $name => $sql) {
        $exists = $pdo->prepare(
            'SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = DATABASE() AND TRIGGER_NAME = ?'
        );
        $exists->execute([$name]);
        if ((int) $exists->fetchColumn() === 0) {
            $pdo->exec($sql);
            fwrite(STDOUT, "Created trigger {$name}\n");
        } else {
            fwrite(STDOUT, "Already present: trigger {$name}\n");
        }
    }

    fwrite(STDOUT, "PROFILE_REPUTATION_SCHEMA_V1_OK database={$configuredDatabase}\n");
} catch (Throwable $error) {
    fwrite(STDERR, "Profile/reputation schema upgrade failed: " . $error->getMessage() . "\n");
    fwrite(STDERR, "No destructive statement is used. If DDL partially applied, rerun after resolving the reported issue.\n");
    $exitCode = 1;
} finally {
    if ($lockAcquired) {
        try { $pdo->query("SELECT RELEASE_LOCK('{$lockName}')"); } catch (Throwable) {}
    }
}

exit($exitCode);
