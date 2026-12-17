<?php
declare(strict_types=1);

use App\Core\App;
use App\Models\Database;
use App\Models\InteractionRating;

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "This scheduled task is CLI-only.\n");
    exit(2);
}

$root = dirname(__DIR__);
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
$pdo = Database::connection();
$lockName = 'zayan_overdue_profile_responses_v1';
$lock = (int) $pdo->query("SELECT GET_LOCK('{$lockName}', 2)")->fetchColumn();
if ($lock !== 1) {
    fwrite(STDOUT, "OVERDUE_RATING_JOB_SKIPPED lock_busy\n");
    exit(0);
}

$recorded = 0;
$exitCode = 0;
try {
    $stmt = $pdo->query(
        "SELECT i.id AS issue_id, i.user_id AS owner_id,
                (SELECT r.id FROM issue_replies r
                 WHERE r.issue_id = i.id AND r.requires_owner_response = 1 AND r.deleted_at IS NULL
                 ORDER BY r.created_at ASC, r.id ASC LIMIT 1) AS oldest_reply_id,
                (SELECT r.user_id FROM issue_replies r
                 WHERE r.issue_id = i.id AND r.requires_owner_response = 1 AND r.deleted_at IS NULL
                 ORDER BY r.created_at ASC, r.id ASC LIMIT 1) AS waiting_user_id
         FROM issues i
         WHERE i.deleted_at IS NULL AND i.paused_at IS NULL
           AND i.status IN ('open','in_progress')
           AND EXISTS (
               SELECT 1 FROM issue_replies pending
               WHERE pending.issue_id = i.id AND pending.requires_owner_response = 1
                 AND pending.deleted_at IS NULL
                 AND COALESCE(pending.owner_response_started_at, pending.created_at) <= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 24 HOUR)
           )"
    );
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        if (empty($row['oldest_reply_id']) || empty($row['waiting_user_id'])) continue;
        $inserted = InteractionRating::record(
            $pdo,
            (int) $row['owner_id'],
            (int) $row['waiting_user_id'],
            'response_overdue',
            'issue',
            (int) $row['issue_id'],
            'issue:' . (int) $row['issue_id'] . ':reply:' . (int) $row['oldest_reply_id'] . ':overdue',
            -0.100,
            'لم يتابع صاحب المنشور الرد المنتظر خلال 24 ساعة'
        );
        if ($inserted) $recorded++;
    }
    fwrite(STDOUT, "OVERDUE_RATING_EVENTS_RECORDED count={$recorded}\n");
} catch (Throwable $error) {
    fwrite(STDERR, "OVERDUE_RATING_JOB_FAILED " . $error->getMessage() . "\n");
    $exitCode = 1;
} finally {
    try { $pdo->query("SELECT RELEASE_LOCK('{$lockName}')"); } catch (Throwable) {}
}

exit($exitCode);
