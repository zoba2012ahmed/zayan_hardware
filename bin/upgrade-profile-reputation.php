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
require $root . '/app/core/App.php';
App::boot($root);
$configuredDatabase = (string) App::config('database.name', '');
if ($configuredDatabase === '' || !hash_equals($configuredDatabase, $confirmedDatabase)) {
    fwrite(STDERR, "Database confirmation does not match the configured DB_NAME. No changes were made.\n");
    exit(2);
}

$pdo = Database::connection();
$lockName = 'zayan_profile_reputation_upgrade_v1';
$lockAcquired = false;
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
            throw new RuntimeException('The configured database is not a supported Zayan Hardware schema; missing required table: ' . $table);
        }
    }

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
    $addColumn('issues', 'paused_at', 'DATETIME NULL');
    $addColumn('issues', 'paused_by', 'BIGINT UNSIGNED NULL');
    $addColumn('issue_replies', 'outcome_status', "ENUM('error_found','not_solved','solution_worked','not_tested') NULL");
    $addColumn('issue_replies', 'requires_owner_response', 'TINYINT(1) NOT NULL DEFAULT 0');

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
        'interaction_rating_events' => "CREATE TABLE interaction_rating_events (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id BIGINT UNSIGNED NOT NULL,
            source_user_id BIGINT UNSIGNED NULL,
            event_type ENUM('timely_reply','owner_follow_up','accepted_solution','like_given','like_received','response_overdue','manual_adjustment') NOT NULL,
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
    fwrite(STDERR, "DDL may have partially applied; rerun is safe because each column, table, and trigger is checked before creation.\n");
    exitCode(1);
} finally {
    if ($lockAcquired) {
        try { $pdo->query("SELECT RELEASE_LOCK('{$lockName}')"); } catch (Throwable) {}
    }
}

function exitCode(int $code): never
{
    exit($code);
}
