<?php
declare(strict_types=1);

use App\Core\App;
use App\Models\Database;
use App\Models\Issue;
use App\Services\ContentWriteService;

if (PHP_SAPI !== 'cli' || (string) getenv('DB_NAME') !== 'zayan_fresh_install_test') {
    fwrite(STDERR, "Content-write integration is restricted to zayan_fresh_install_test.\n");
    exit(2);
}

$root = dirname(__DIR__, 2);
require $root . '/app/core/App.php';
if (is_file($root . '/vendor/autoload.php')) {
    require $root . '/vendor/autoload.php';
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
            $file = $root . $directory . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
            if (is_file($file)) require $file;
            return;
        }
    });
}

App::boot($root);
$pdo = Database::connection();
$tempRoot = sys_get_temp_dir() . '/zayan-content-write-' . bin2hex(random_bytes(6));
$storageRoot = $tempRoot . '/private';
$sourceRoot = $tempRoot . '/sources';
if (!mkdir($storageRoot, 0700, true) || !mkdir($sourceRoot, 0700, true)) {
    fwrite(STDERR, "Unable to create content-write integration directories.\n");
    exit(1);
}

function expectContentWrite(bool $condition, string $message): void
{
    if (!$condition) throw new RuntimeException($message);
}

function makeUploadFile(string $sourceRoot, string $name): string
{
    $path = $sourceRoot . '/' . $name;
    if (file_put_contents($path, "synthetic technical attachment: {$name}") === false) {
        throw new RuntimeException('Unable to create an upload fixture.');
    }
    return $path;
}

/** Create a real, minimal PNG for image-policy integration coverage. */
function makeUploadImageFile(string $sourceRoot, string $name): string
{
    $path = $sourceRoot . '/' . $name;
    $png = base64_decode(
        'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/p7sAAAAASUVORK5CYII=',
        true
    );
    if (!is_string($png) || file_put_contents($path, $png) === false) {
        throw new RuntimeException('Unable to create a valid PNG upload fixture.');
    }
    return $path;
}

$removeTree = static function (string $path) use (&$removeTree): void {
    if (is_link($path) || is_file($path)) {
        @unlink($path);
        return;
    }
    if (!is_dir($path)) return;
    foreach (scandir($path) ?: [] as $entry) {
        if ($entry === '.' || $entry === '..') continue;
        $removeTree($path . DIRECTORY_SEPARATOR . $entry);
    }
    @rmdir($path);
};

$ownerName = 'cw_owner_' . bin2hex(random_bytes(6));
$pdo->prepare('INSERT INTO users (username, display_name, email, password_hash) VALUES (?, ?, ?, ?)')
    ->execute([$ownerName, 'Content Write Fixture Owner', $ownerName . '@fresh.test', 'synthetic-test-hash']);
$ownerId = (int) $pdo->lastInsertId();
$createdIssueIds = [];
try {
    $source = makeUploadFile($sourceRoot, 'success.pdf');
    $service = new ContentWriteService(
        $pdo,
        static fn (string $from, string $to): bool => rename($from, $to),
        static fn (string $path): bool => !is_file($path) || unlink($path),
        null,
        $storageRoot
    );

    $successTitle = 'Content write success ' . bin2hex(random_bytes(4));
    $issueId = $service->createIssue(
        $ownerId,
        'help_request',
        $successTitle,
        null,
        null,
        'A synthetic technical post with a committed attachment for integration testing.',
        '',
        [['tmp' => $source, 'size' => filesize($source), 'mime' => 'application/pdf', 'ext' => 'pdf', 'token' => 'upload-0']]
    );
    $createdIssueIds[] = $issueId;

    $attachmentQuery = $pdo->prepare('SELECT file_path FROM issue_attachments WHERE issue_id = ?');
    $attachmentQuery->execute([$issueId]);
    $relativePath = $attachmentQuery->fetchColumn();
    expectContentWrite(is_string($relativePath), 'Successful post must commit its attachment row.');
    $storedFile = $storageRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
    expectContentWrite(is_file($storedFile), 'Successful post must keep its attachment file.');
    expectContentWrite(!is_file($source), 'The uploaded temporary file should have moved to private storage.');

    $failingSource = makeUploadFile($sourceRoot, 'fail-after-insert.pdf');
    $failureTitle = 'Content write rollback ' . bin2hex(random_bytes(4));
    $failingService = new ContentWriteService(
        $pdo,
        static fn (string $from, string $to): bool => rename($from, $to),
        static fn (string $path): bool => !is_file($path) || unlink($path),
        static function (): void {
            throw new RuntimeException('synthetic failure after attachment insert');
        },
        $storageRoot
    );

    $insertFailureObserved = false;
    try {
        $failingService->createIssue(
            $ownerId,
            'help_request',
            $failureTitle,
            null,
            null,
            'This issue must roll back when the attachment insert operation fails.',
            '',
            [['tmp' => $failingSource, 'size' => filesize($failingSource), 'mime' => 'application/pdf', 'ext' => 'pdf', 'token' => 'upload-0']]
        );
    } catch (RuntimeException $error) {
        $insertFailureObserved = $error->getMessage() === 'synthetic failure after attachment insert';
    }
    expectContentWrite($insertFailureObserved, 'Injected post-attachment failure must be propagated.');
    $issueCount = $pdo->prepare('SELECT COUNT(*) FROM issues WHERE title = ?');
    $issueCount->execute([$failureTitle]);
    expectContentWrite((int) $issueCount->fetchColumn() === 0, 'Issue row must roll back after attachment insert failure.');
    expectContentWrite(!is_file($failingSource), 'Temporary upload should have moved before the injected failure.');
    $issueRows = $pdo->prepare('SELECT COUNT(*) FROM issue_attachments a JOIN issues i ON i.id = a.issue_id WHERE i.title = ?');
    $issueRows->execute([$failureTitle]);
    expectContentWrite((int) $issueRows->fetchColumn() === 0, 'Attachment DB row must roll back with the issue.');
    $storageFiles = glob($storageRoot . '/issues/*/*') ?: [];
    expectContentWrite(count($storageFiles) === 1, 'Rollback must remove the uploaded file and leave only the successful attachment.');

    // A move adapter may move the file and still report false. The service
    // must notice the destination and compensate it during the DB rollback.
    $movedButReportedFailure = makeUploadFile($sourceRoot, 'move-reported-failure.pdf');
    $moveReportedFailureTitle = 'Content write move reported failure ' . bin2hex(random_bytes(4));
    $moveReportedFailureService = new ContentWriteService(
        $pdo,
        static function (string $from, string $to): bool {
            if (!rename($from, $to)) return false;
            return false;
        },
        static fn (string $path): bool => !is_file($path) || unlink($path),
        null,
        $storageRoot
    );
    $moveReportedFailureObserved = false;
    try {
        $moveReportedFailureService->createIssue(
            $ownerId,
            'help_request',
            $moveReportedFailureTitle,
            null,
            null,
            'A failed move response must not leave a file behind when the destination exists.',
            '',
            [['tmp' => $movedButReportedFailure, 'size' => filesize($movedButReportedFailure), 'mime' => 'application/pdf', 'ext' => 'pdf', 'token' => 'upload-0']]
        );
    } catch (DomainException $error) {
        $moveReportedFailureObserved = $error->getMessage() === 'media_move_failed';
    }
    expectContentWrite($moveReportedFailureObserved, 'A move that reports false after moving must fail the content write.');
    $issueCount->execute([$moveReportedFailureTitle]);
    expectContentWrite((int) $issueCount->fetchColumn() === 0, 'Reported move failure must roll back the issue row.');
    expectContentWrite(!is_file($movedButReportedFailure), 'The source file was moved before the adapter returned false.');
    expectContentWrite(count(glob($storageRoot . '/issues/*/*') ?: []) === 1, 'A partially successful move must be compensated instead of leaving an orphan.');

    // A move adapter can also throw after creating the destination. The
    // service must still track and compensate that file before propagating.
    $movedThenThrew = makeUploadFile($sourceRoot, 'move-threw-after-move.pdf');
    $moveThrewTitle = 'Content write move threw after move ' . bin2hex(random_bytes(4));
    $moveThrewService = new ContentWriteService(
        $pdo,
        static function (string $from, string $to): bool {
            if (!rename($from, $to)) throw new RuntimeException('synthetic move failed before destination');
            throw new RuntimeException('synthetic move failed after destination');
        },
        static fn (string $path): bool => !is_file($path) || unlink($path),
        null,
        $storageRoot
    );
    $moveThrewObserved = false;
    try {
        $moveThrewService->createIssue(
            $ownerId,
            'help_request',
            $moveThrewTitle,
            null,
            null,
            'A move adapter exception after creating the destination must not leave an orphan.',
            '',
            [['tmp' => $movedThenThrew, 'size' => filesize($movedThenThrew), 'mime' => 'application/pdf', 'ext' => 'pdf', 'token' => 'upload-0']]
        );
    } catch (RuntimeException $error) {
        $moveThrewObserved = $error->getMessage() === 'synthetic move failed after destination';
    }
    expectContentWrite($moveThrewObserved, 'A move adapter exception after move must be propagated.');
    $issueCount->execute([$moveThrewTitle]);
    expectContentWrite((int) $issueCount->fetchColumn() === 0, 'Throwing move adapter must roll back the issue row.');
    expectContentWrite(!is_file($movedThenThrew), 'The source was moved before the adapter threw.');
    expectContentWrite(count(glob($storageRoot . '/issues/*/*') ?: []) === 1, 'A destination created before an adapter exception must be compensated.');

    $moveOne = makeUploadFile($sourceRoot, 'move-first.pdf');
    $moveTwo = makeUploadFile($sourceRoot, 'move-second.pdf');
    $moveCalls = 0;
    $moveFailureService = new ContentWriteService(
        $pdo,
        static function (string $from, string $to) use (&$moveCalls): bool {
            $moveCalls++;
            if ($moveCalls === 2) return false;
            return rename($from, $to);
        },
        static fn (string $path): bool => !is_file($path) || unlink($path),
        null,
        $storageRoot
    );
    $moveFailureTitle = 'Content write second move failure ' . bin2hex(random_bytes(4));
    $moveFailureObserved = false;
    try {
        $moveFailureService->createIssue(
            $ownerId,
            'help_request',
            $moveFailureTitle,
            null,
            null,
            'The complete operation must roll back when a later file move fails.',
            '',
            [
                ['tmp' => $moveOne, 'size' => filesize($moveOne), 'mime' => 'application/pdf', 'ext' => 'pdf', 'token' => 'upload-0'],
                ['tmp' => $moveTwo, 'size' => filesize($moveTwo), 'mime' => 'application/pdf', 'ext' => 'pdf', 'token' => 'upload-1'],
            ]
        );
    } catch (DomainException $error) {
        $moveFailureObserved = $error->getMessage() === 'media_move_failed';
    }
    expectContentWrite($moveFailureObserved && $moveCalls === 2, 'Second file move failure must stop publication.');
    $issueCount->execute([$moveFailureTitle]);
    expectContentWrite((int) $issueCount->fetchColumn() === 0, 'Issue row must roll back after a later file move fails.');
    expectContentWrite(!is_file($moveOne), 'The first moved file must be compensated after the second move fails.');
    expectContentWrite(is_file($moveTwo), 'The second source file must remain available when its move fails.');

    $duplicateOne = makeUploadFile($sourceRoot, 'duplicate-first.pdf');
    $duplicateTwo = makeUploadFile($sourceRoot, 'duplicate-second.pdf');
    $duplicateTitle = 'Content write duplicate token ' . bin2hex(random_bytes(4));
    $duplicateObserved = false;
    try {
        $service->createIssue(
            $ownerId,
            'help_request',
            $duplicateTitle,
            null,
            null,
            'Duplicate media tokens must be rejected atomically.',
            '',
            [
                ['tmp' => $duplicateOne, 'size' => filesize($duplicateOne), 'mime' => 'application/pdf', 'ext' => 'pdf', 'token' => 'same-token'],
                ['tmp' => $duplicateTwo, 'size' => filesize($duplicateTwo), 'mime' => 'application/pdf', 'ext' => 'pdf', 'token' => 'same-token'],
            ]
        );
    } catch (DomainException $error) {
        $duplicateObserved = $error->getMessage() === 'upload_metadata_invalid';
    }
    expectContentWrite($duplicateObserved, 'Duplicate upload tokens must be rejected by the write service.');
    $issueCount->execute([$duplicateTitle]);
    expectContentWrite((int) $issueCount->fetchColumn() === 0, 'Duplicate token rejection must roll back the issue.');
    expectContentWrite(is_file($duplicateTwo), 'The second duplicate-token source file must not move.');
    expectContentWrite(count(glob($storageRoot . '/issues/*/*') ?: []) === 1, 'The first duplicate-token file must be compensated.');

    $parentId = Issue::addReply($issueId, $ownerId, 'Atomic reply parent fixture');
    $replySource = makeUploadFile($sourceRoot, 'reply-fail.pdf');
    $replyService = new ContentWriteService(
        $pdo,
        static fn (string $from, string $to): bool => rename($from, $to),
        static fn (string $path): bool => !is_file($path) || unlink($path),
        static function (): void {
            throw new RuntimeException('synthetic reply attachment insert failure');
        },
        $storageRoot
    );
    $replyFailureObserved = false;
    try {
        $replyService->createReply(
            $issueId,
            $ownerId,
            'This reply must roll back when media persistence fails.',
            $parentId,
            [['tmp' => $replySource, 'size' => filesize($replySource), 'mime' => 'application/pdf', 'ext' => 'pdf', 'token' => 'upload-0']]
        );
    } catch (RuntimeException $error) {
        $replyFailureObserved = $error->getMessage() === 'synthetic reply attachment insert failure';
    }
    expectContentWrite($replyFailureObserved, 'Injected reply media failure must be propagated.');
    $replyCount = $pdo->prepare('SELECT COUNT(*) FROM issue_replies WHERE issue_id = ?');
    $replyCount->execute([$issueId]);
    expectContentWrite((int) $replyCount->fetchColumn() === 1, 'Reply row must roll back when media persistence fails.');
    expectContentWrite(!is_file($replySource), 'Reply upload should have moved before the injected failure.');
    expectContentWrite(count(glob($storageRoot . '/issues/*/*') ?: []) === 1, 'Reply rollback must remove its moved media file.');

    $orphanSource = makeUploadFile($sourceRoot, 'recovery-task.pdf');
    $orphanTitle = 'Content write recovery task ' . bin2hex(random_bytes(4));
    $orphanService = new ContentWriteService(
        $pdo,
        static fn (string $from, string $to): bool => rename($from, $to),
        static fn (string $path): bool => false,
        static function (): void {
            throw new RuntimeException('synthetic failure to force recovery task');
        },
        $storageRoot
    );
    $orphanFailureObserved = false;
    try {
        $orphanService->createIssue(
            $ownerId,
            'help_request',
            $orphanTitle,
            null,
            null,
            'The moved file must remain tracked when compensation fails.',
            '',
            [['tmp' => $orphanSource, 'size' => filesize($orphanSource), 'mime' => 'application/pdf', 'ext' => 'pdf', 'token' => 'upload-0']]
        );
    } catch (RuntimeException $error) {
        $orphanFailureObserved = $error->getMessage() === 'synthetic failure to force recovery task';
    }
    expectContentWrite($orphanFailureObserved, 'Compensation failure injection must be observed.');
    $issueCount->execute([$orphanTitle]);
    expectContentWrite((int) $issueCount->fetchColumn() === 0, 'Issue row must roll back before a recovery task is recorded.');

    $recoveryQuery = $pdo->prepare(
        "SELECT id, file_path, status FROM storage_recovery_tasks
         WHERE aggregate_type = 'issue' AND reason_code = 'compensation_failed'
           AND status = 'pending' ORDER BY id DESC LIMIT 1"
    );
    $recoveryQuery->execute();
    $recoveryTask = $recoveryQuery->fetch(PDO::FETCH_ASSOC);
    expectContentWrite(is_array($recoveryTask), 'Failed compensation must create a durable recovery task.');
    $orphanPath = $storageRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $recoveryTask['file_path']);
    expectContentWrite(is_file($orphanPath), 'The file must be preserved while its recovery task is pending.');

    if (!unlink($orphanPath)) {
        throw new RuntimeException('Unable to clean the synthetic orphan file.');
    }
    $pdo->prepare(
        "UPDATE storage_recovery_tasks SET status = 'completed', completed_at = UTC_TIMESTAMP()
         WHERE id = ?"
    )->execute([(int) $recoveryTask['id']]);

    $diagnosticIssueId = (new ContentWriteService(
        $pdo,
        static fn (string $from, string $to): bool => rename($from, $to),
        static fn (string $path): bool => !is_file($path) || unlink($path),
        null,
        $storageRoot
    ))->createIssue(
        $ownerId,
        'help_request',
        'Atomic diagnostic timeline fixture',
        'Fixture Device',
        'power',
        'Synthetic help request for diagnostic update transaction integration.',
        'Power test baseline',
        []
    );
    $diagnosticSource = makeUploadFile($sourceRoot, 'diagnostic-committed.pdf');
    $diagnosticService = new ContentWriteService(
        $pdo,
        static fn (string $from, string $to): bool => rename($from, $to),
        static fn (string $path): bool => !is_file($path) || unlink($path),
        null,
        $storageRoot
    );
    $diagnosticCreated = $diagnosticService->createDiagnosticUpdate(
        $diagnosticIssueId,
        $ownerId,
        'Measured current draw and confirmed the power rail value.',
        [['tmp' => $diagnosticSource, 'size' => filesize($diagnosticSource), 'mime' => 'application/pdf', 'ext' => 'pdf', 'token' => 'upload-0']]
    );
    expectContentWrite($diagnosticCreated['id'] > 0, 'Diagnostic update ID must be returned after commit.');
    expectContentWrite(str_contains($diagnosticCreated['body'], 'Measured current draw'), 'Diagnostic body must be committed.');
    $diagnosticState = $pdo->prepare('SELECT status FROM issues WHERE id = ?');
    $diagnosticState->execute([$diagnosticIssueId]);
    expectContentWrite($diagnosticState->fetchColumn() === 'in_progress', 'First diagnostic update must move an open help request to in_progress.');
    expectContentWrite(!is_file($diagnosticSource), 'Committed diagnostic media must move to private storage.');

    $diagnosticFailSource = makeUploadFile($sourceRoot, 'diagnostic-rollback.pdf');
    $diagnosticFailService = new ContentWriteService(
        $pdo,
        static fn (string $from, string $to): bool => rename($from, $to),
        static fn (string $path): bool => !is_file($path) || unlink($path),
        static function (): void {
            throw new RuntimeException('synthetic diagnostic attachment insert failure');
        },
        $storageRoot
    );
    $diagnosticFailureObserved = false;
    try {
        $diagnosticFailService->createDiagnosticUpdate(
            $diagnosticIssueId,
            $ownerId,
            'This diagnostic update must roll back when attachment persistence fails.',
            [['tmp' => $diagnosticFailSource, 'size' => filesize($diagnosticFailSource), 'mime' => 'application/pdf', 'ext' => 'pdf', 'token' => 'upload-0']]
        );
    } catch (RuntimeException $error) {
        $diagnosticFailureObserved = $error->getMessage() === 'synthetic diagnostic attachment insert failure';
    }
    expectContentWrite($diagnosticFailureObserved, 'Injected diagnostic media failure must be observed.');
    $diagnosticCount = $pdo->prepare('SELECT COUNT(*) FROM issue_diagnostic_updates WHERE issue_id = ?');
    $diagnosticCount->execute([$diagnosticIssueId]);
    expectContentWrite((int) $diagnosticCount->fetchColumn() === 1, 'Diagnostic row must roll back when attachment persistence fails.');
    $diagnosticState->execute([$diagnosticIssueId]);
    expectContentWrite($diagnosticState->fetchColumn() === 'in_progress', 'Failed diagnostic update must not alter the issue status.');
    expectContentWrite(count(glob($storageRoot . '/issues/*/*') ?: []) === 2, 'Diagnostic rollback must remove only its failed media file.');

    $originalIssueTitle = $pdo->prepare('SELECT title FROM issues WHERE id = ?');
    $originalIssueTitle->execute([$issueId]);
    $originalIssueTitleValue = (string) $originalIssueTitle->fetchColumn();
    $issueEditSource = makeUploadFile($sourceRoot, 'issue-edit-rollback.pdf');
    $issueEditFailureService = new ContentWriteService(
        $pdo,
        static fn (string $from, string $to): bool => rename($from, $to),
        static fn (string $path): bool => !is_file($path) || unlink($path),
        static function (): void {
            throw new RuntimeException('synthetic issue edit attachment failure');
        },
        $storageRoot
    );
    $issueEditFailed = false;
    try {
        $issueEditFailureService->editIssue(
            $issueId,
            $ownerId,
            'Updated title that must roll back',
            'Updated description that must roll back because attachment persistence failed.',
            '',
            [['tmp' => $issueEditSource, 'size' => filesize($issueEditSource), 'mime' => 'application/pdf', 'ext' => 'pdf', 'token' => 'upload-0']]
        );
    } catch (RuntimeException $error) {
        $issueEditFailed = $error->getMessage() === 'synthetic issue edit attachment failure';
    }
    expectContentWrite($issueEditFailed, 'Issue edit failure injection must be observed.');
    $originalIssueTitle->execute([$issueId]);
    expectContentWrite($originalIssueTitle->fetchColumn() === $originalIssueTitleValue, 'Issue title must remain unchanged after failed edit.');
    $issueHistoryCount = $pdo->prepare('SELECT COUNT(*) FROM issue_edit_history WHERE issue_id = ?');
    $issueHistoryCount->execute([$issueId]);
    expectContentWrite((int) $issueHistoryCount->fetchColumn() === 0, 'Issue edit history insert must roll back after media failure.');
    expectContentWrite(count(glob($storageRoot . '/issues/*/*') ?: []) === 2, 'Failed issue edit must compensate the moved file.');

    $originalReplyBody = $pdo->prepare('SELECT body FROM issue_replies WHERE id = ?');
    $originalReplyBody->execute([$parentId]);
    $originalReplyBodyValue = (string) $originalReplyBody->fetchColumn();
    $replyEditSource = makeUploadFile($sourceRoot, 'reply-edit-rollback.pdf');
    $replyEditFailureService = new ContentWriteService(
        $pdo,
        static fn (string $from, string $to): bool => rename($from, $to),
        static fn (string $path): bool => !is_file($path) || unlink($path),
        static function (): void {
            throw new RuntimeException('synthetic reply edit attachment failure');
        },
        $storageRoot
    );
    $replyEditFailed = false;
    try {
        $replyEditFailureService->editReply(
            $issueId,
            $parentId,
            $ownerId,
            'Edited reply body that must roll back.',
            [['tmp' => $replyEditSource, 'size' => filesize($replyEditSource), 'mime' => 'application/pdf', 'ext' => 'pdf', 'token' => 'upload-0']]
        );
    } catch (RuntimeException $error) {
        $replyEditFailed = $error->getMessage() === 'synthetic reply edit attachment failure';
    }
    expectContentWrite($replyEditFailed, 'Reply edit failure injection must be observed.');
    $originalReplyBody->execute([$parentId]);
    expectContentWrite($originalReplyBody->fetchColumn() === $originalReplyBodyValue, 'Reply body must remain unchanged after failed edit.');
    $replyHistoryCount = $pdo->prepare('SELECT COUNT(*) FROM issue_reply_edit_history WHERE issue_reply_id = ?');
    $replyHistoryCount->execute([$parentId]);
    expectContentWrite((int) $replyHistoryCount->fetchColumn() === 0, 'Reply edit history insert must roll back after media failure.');
    expectContentWrite(count(glob($storageRoot . '/issues/*/*') ?: []) === 2, 'Failed reply edit must compensate the moved file.');

    $originalDiagnosticBody = $pdo->prepare('SELECT body FROM issue_diagnostic_updates WHERE id = ?');
    $originalDiagnosticBody->execute([$diagnosticCreated['id']]);
    $originalDiagnosticBodyValue = (string) $originalDiagnosticBody->fetchColumn();
    $diagnosticEditSource = makeUploadFile($sourceRoot, 'diagnostic-edit-rollback.pdf');
    $diagnosticEditFailureService = new ContentWriteService(
        $pdo,
        static fn (string $from, string $to): bool => rename($from, $to),
        static fn (string $path): bool => !is_file($path) || unlink($path),
        static function (): void {
            throw new RuntimeException('synthetic diagnostic edit attachment failure');
        },
        $storageRoot
    );
    $diagnosticEditFailed = false;
    try {
        $diagnosticEditFailureService->editDiagnosticUpdate(
            $diagnosticIssueId,
            $diagnosticCreated['id'],
            $ownerId,
            'Edited diagnostic body that must roll back.',
            [['tmp' => $diagnosticEditSource, 'size' => filesize($diagnosticEditSource), 'mime' => 'application/pdf', 'ext' => 'pdf', 'token' => 'upload-0']]
        );
    } catch (RuntimeException $error) {
        $diagnosticEditFailed = $error->getMessage() === 'synthetic diagnostic edit attachment failure';
    }
    expectContentWrite($diagnosticEditFailed, 'Diagnostic edit failure injection must be observed.');
    $originalDiagnosticBody->execute([$diagnosticCreated['id']]);
    expectContentWrite($originalDiagnosticBody->fetchColumn() === $originalDiagnosticBodyValue, 'Diagnostic update body must remain unchanged after failed edit.');
    $diagnosticHistoryCount = $pdo->prepare('SELECT COUNT(*) FROM issue_diagnostic_update_edit_history WHERE diagnostic_update_id = ?');
    $diagnosticHistoryCount->execute([$diagnosticCreated['id']]);
    expectContentWrite((int) $diagnosticHistoryCount->fetchColumn() === 0, 'Diagnostic edit history insert must roll back after media failure.');
    expectContentWrite(count(glob($storageRoot . '/issues/*/*') ?: []) === 2, 'Failed diagnostic edit must compensate the moved file.');

    $knowledgeIssueId = $service->createIssue(
        $ownerId,
        'knowledge_share',
        'Knowledge share diagnostic exclusion ' . bin2hex(random_bytes(4)),
        null,
        null,
        'A knowledge share must not receive help-request diagnostic timeline events.',
        '',
        []
    );
    $createdIssueIds[] = $knowledgeIssueId;

    $wrongTypeRejected = false;
    try {
        $diagnosticService->createDiagnosticUpdate(
            $knowledgeIssueId,
            $ownerId,
            'A knowledge share cannot receive diagnostic timeline events.',
            []
        );
    } catch (DomainException $error) {
        $wrongTypeRejected = $error->getMessage() === 'diagnostic_only_for_help_request';
    }
    expectContentWrite($wrongTypeRejected, 'Diagnostic timeline must only accept help_request posts; knowledge_share must be rejected.');

    // Resolving a post must not close its discussion; members can continue the thread.
    $pdo->prepare("UPDATE issues SET status = 'resolved' WHERE id = ?")->execute([$issueId]);
    $replyCountAfterResolve = $pdo->prepare('SELECT COUNT(*) FROM issue_replies WHERE issue_id = ?');
    $replyCountAfterResolve->execute([$issueId]);
    $resolvedReplyCount = (int) $replyCountAfterResolve->fetchColumn();
    $followupReplyId = $service->createReply(
        $issueId,
        $ownerId,
        'This follow-up must remain available after the issue is resolved.',
        null,
        []
    );
    expectContentWrite($followupReplyId > 0, 'A resolved issue must accept a follow-up reply at the model transaction boundary.');
    $replyCountAfterResolve->execute([$issueId]);
    expectContentWrite((int) $replyCountAfterResolve->fetchColumn() === $resolvedReplyCount + 1, 'A follow-up after resolution must be persisted in the thread.');

    // A failed COMMIT followed by a successful ROLLBACK is a confirmed rollback:
    // remove the moved file and do not create an unnecessary recovery task.
    // Compare against the pre-existing count so earlier recovery records do not
    // make this isolated assertion fail or get mistaken for records from this run.
    $pendingUnknownTasksBeforeRollback = (int) $pdo->query(
        "SELECT COUNT(*) FROM storage_recovery_tasks WHERE reason_code = 'commit_outcome_unknown' AND status = 'pending'"
    )->fetchColumn();
    $commitRollbackSource = makeUploadFile($sourceRoot, 'commit-failure-rollback.pdf');
    $commitRollbackTitle = 'Commit failure rollback ' . bin2hex(random_bytes(4));
    $commitRollbackService = new ContentWriteService(
        $pdo,
        static fn (string $from, string $to): bool => rename($from, $to),
        static fn (string $path): bool => !is_file($path) || unlink($path),
        null,
        $storageRoot,
        static function (\PDO $connection): void {
            throw new RuntimeException('synthetic commit failure before commit');
        }
    );
    $commitRollbackObserved = false;
    try {
        $commitRollbackService->createIssue(
            $ownerId,
            'help_request',
            $commitRollbackTitle,
            null,
            null,
            'The moved file must be compensated after a confirmed rollback.',
            '',
            [['tmp' => $commitRollbackSource, 'size' => filesize($commitRollbackSource), 'mime' => 'application/pdf', 'ext' => 'pdf', 'token' => 'upload-0']]
        );
    } catch (RuntimeException $error) {
        $commitRollbackObserved = $error->getMessage() === 'synthetic commit failure before commit';
    }
    expectContentWrite($commitRollbackObserved, 'Injected pre-commit failure must be propagated.');
    $issueCount->execute([$commitRollbackTitle]);
    expectContentWrite((int) $issueCount->fetchColumn() === 0, 'Confirmed commit rollback must leave no issue row.');
    expectContentWrite(count(glob($storageRoot . '/issues/*/*') ?: []) === 2, 'Confirmed commit rollback must remove its moved file.');
    $pendingUnknownTasksAfterRollback = (int) $pdo->query(
        "SELECT COUNT(*) FROM storage_recovery_tasks WHERE reason_code = 'commit_outcome_unknown' AND status = 'pending'"
    )->fetchColumn();
    expectContentWrite(
        $pendingUnknownTasksAfterRollback === $pendingUnknownTasksBeforeRollback,
        'A confirmed rollback must not add an ambiguous-commit recovery task.'
    );

    // Simulate a COMMIT accepted by MySQL while its acknowledgement is lost.
    // The service must preserve the committed file and record a reconciliation task.
    $ambiguousCommitSource = makeUploadFile($sourceRoot, 'ambiguous-commit.pdf');
    $ambiguousCommitTitle = 'Ambiguous commit outcome ' . bin2hex(random_bytes(4));
    $ambiguousCommitService = new ContentWriteService(
        $pdo,
        static fn (string $from, string $to): bool => rename($from, $to),
        static fn (string $path): bool => !is_file($path) || unlink($path),
        null,
        $storageRoot,
        static function (\PDO $connection): void {
            $connection->commit();
            throw new RuntimeException('synthetic lost commit acknowledgement');
        }
    );
    $ambiguousCommitObserved = false;
    try {
        $ambiguousCommitService->createIssue(
            $ownerId,
            'help_request',
            $ambiguousCommitTitle,
            null,
            null,
            'A committed attachment must survive an ambiguous commit response.',
            '',
            [['tmp' => $ambiguousCommitSource, 'size' => filesize($ambiguousCommitSource), 'mime' => 'application/pdf', 'ext' => 'pdf', 'token' => 'upload-0']]
        );
    } catch (RuntimeException $error) {
        $ambiguousCommitObserved = $error->getMessage() === 'synthetic lost commit acknowledgement';
    }
    expectContentWrite($ambiguousCommitObserved, 'Lost commit acknowledgement injection must be observed.');
    $issueCount->execute([$ambiguousCommitTitle]);
    expectContentWrite((int) $issueCount->fetchColumn() === 1, 'The ambiguous commit fixture must demonstrate a committed issue.');
    $ambiguousAttachment = $pdo->prepare(
        "SELECT i.id, a.file_path FROM issues i
         JOIN issue_attachments a ON a.issue_id = i.id
         WHERE i.title = ? LIMIT 1"
    );
    $ambiguousAttachment->execute([$ambiguousCommitTitle]);
    $ambiguousRow = $ambiguousAttachment->fetch(\PDO::FETCH_ASSOC);
    expectContentWrite(is_array($ambiguousRow), 'The committed attachment row must remain present after an ambiguous result.');
    $ambiguousStoredFile = $storageRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $ambiguousRow['file_path']);
    expectContentWrite(is_file($ambiguousStoredFile), 'The file referenced by a committed row must not be removed.');
    $ambiguousTask = $pdo->prepare(
        "SELECT id, status FROM storage_recovery_tasks
         WHERE aggregate_type = 'issue' AND aggregate_id = ?
           AND reason_code = 'commit_outcome_unknown' ORDER BY id DESC LIMIT 1"
    );
    $ambiguousTask->execute([(int) $ambiguousRow['id']]);
    $ambiguousTaskRow = $ambiguousTask->fetch(\PDO::FETCH_ASSOC);
    expectContentWrite(is_array($ambiguousTaskRow) && $ambiguousTaskRow['status'] === 'pending', 'Ambiguous commit must create a pending reconciliation task.');

    // Image-first workshop portfolio entries use the same atomic private-media pipeline.
    $portfolioSource = makeUploadImageFile($sourceRoot, 'portfolio-showcase.png');
    $portfolioTitle = 'عرض عمل';
    $portfolioId = $service->createIssue(
        $ownerId,
        'work_showcase',
        $portfolioTitle,
        null,
        null,
        '',
        '',
        [['tmp' => $portfolioSource, 'size' => filesize($portfolioSource), 'mime' => 'image/png', 'ext' => 'png', 'token' => 'portfolio-0']]
    );
    $createdIssueIds[] = $portfolioId;
    $portfolioType = $pdo->prepare('SELECT content_type, description FROM issues WHERE id = ?');
    $portfolioType->execute([$portfolioId]);
    $portfolioRow = $portfolioType->fetch(\PDO::FETCH_ASSOC);
    expectContentWrite($portfolioRow['content_type'] === 'work_showcase' && $portfolioRow['description'] === '', 'A workshop entry must allow an image with no explanatory text.');

    $raterName = 'pv_' . bin2hex(random_bytes(4));
    $pdo->prepare('INSERT INTO users (username, display_name, email, password_hash) VALUES (?, ?, ?, ?)')
        ->execute([$raterName, 'Portfolio Viewer', $raterName . '@fresh.test', 'synthetic-test-hash']);
    $viewerId = (int) $pdo->lastInsertId();

    $liked = Issue::toggleWorkshopLike($portfolioId, $viewerId);
    expectContentWrite($liked === true, 'A different member must be able to like a workshop entry.');
    $portfolioPosts = Issue::workshopPosts($ownerId, $viewerId);
    $portfolioEntry = array_values(array_filter($portfolioPosts, static fn (array $row): bool => (int) $row['id'] === $portfolioId))[0] ?? null;
    expectContentWrite(is_array($portfolioEntry) && (int) $portfolioEntry['like_count'] === 1
        && (int) $portfolioEntry['viewer_liked'] === 1, 'Portfolio listing must expose image IDs, like count and viewer like state.');
    $stats = Issue::profileCommunityStats($ownerId);
    expectContentWrite($stats['likes_received'] >= 1 && $stats['likes_given'] === 0, 'Profile stats must count received and given likes separately.');

    expectContentWrite($stats['reputation_score'] === 0.0, 'A member must start with zero reputation stars.');
    $moderatorName = 'mod_' . bin2hex(random_bytes(4));
    $pdo->prepare("INSERT INTO users (username, display_name, email, password_hash, role) VALUES (?, ?, ?, ?, 'moderator')")
        ->execute([$moderatorName, 'Fixture Moderator', $moderatorName . '@fresh.test', 'synthetic-test-hash']);
    $moderatorId = (int) $pdo->lastInsertId();
    $pdo->prepare('INSERT INTO issue_replies (issue_id, user_id, body) VALUES (?, ?, ?)')
        ->execute([$issueId, $viewerId, 'Synthetic approved repair solution for reputation integration.']);
    $approvedReplyId = (int) $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO issue_results (issue_id, submitted_by, was_repaired, final_cause, helpful_reply_id, review_status) VALUES (?, ?, 1, 'Synthetic confirmed cause', ?, 'pending')")
        ->execute([$issueId, $ownerId, $approvedReplyId]);
    $approvedResultId = (int) $pdo->lastInsertId();
    Issue::reviewResult($issueId, $approvedResultId, $moderatorId, true);
    $approvedEvent = $pdo->prepare("SELECT score_delta FROM reputation_events WHERE event_key = ?");
    $approvedEvent->execute(['issue_result:' . $approvedResultId . ':approved']);
    expectContentWrite(abs((float) $approvedEvent->fetchColumn() - 0.10) < 0.001, 'Approving a confirmed repair solution must award +0.1 stars to its helper.');
    $afterApprovedSolution = Issue::profileCommunityStats($viewerId);
    expectContentWrite(abs($afterApprovedSolution['reputation_score'] - 0.10) < 0.001, 'An approved repair helper must gain 0.1 reputation stars.');
    Issue::recordConfirmedReputationViolation($ownerId, $moderatorId, 'Confirmed abusive conduct in the test fixture.');
    $afterViolation = Issue::profileCommunityStats($ownerId);
    expectContentWrite($afterViolation['reputation_score'] === 0.0, 'A negative event must not reduce the score below zero.');
    $violationAudit = $pdo->prepare("SELECT COUNT(*) FROM security_audit_logs WHERE actor_user_id = ? AND target_user_id = ? AND action = 'reputation.violation_confirmed'");
    $violationAudit->execute([$moderatorId, $ownerId]);
    expectContentWrite((int) $violationAudit->fetchColumn() === 1, 'A confirmed violation must create an audit-log record.');
    $duplicateViolationRejected = false;
    try {
        Issue::recordConfirmedReputationViolation($ownerId, $moderatorId, 'Confirmed abusive conduct in the test fixture.');
    } catch (DomainException $error) {
        $duplicateViolationRejected = $error->getMessage() === 'duplicate_reputation_violation';
    }
    expectContentWrite($duplicateViolationRejected, 'Submitting the same confirmed violation twice must not deduct twice.');
    $selfViolationRejected = false;
    try {
        Issue::recordConfirmedReputationViolation($moderatorId, $moderatorId, 'A moderator cannot penalize their own account.');
    } catch (DomainException $error) {
        $selfViolationRejected = $error->getMessage() === 'invalid_reputation_violation';
    }
    expectContentWrite($selfViolationRejected, 'A moderator must not be able to record a violation against their own account.');
    $memberViolationRejected = false;
    try {
        Issue::recordConfirmedReputationViolation($ownerId, $viewerId, 'A regular member cannot penalize another account.');
    } catch (DomainException $error) {
        $memberViolationRejected = $error->getMessage() === 'reputation_actor_not_authorized';
    }
    expectContentWrite($memberViolationRejected, 'A regular member must not be able to record a reputation violation.');
    $positiveEvents = $pdo->prepare("INSERT INTO reputation_events (user_id, event_key, points, score_delta, reason) VALUES (?, ?, 0, 0.10, 'Approved solution score fixture')");
    for ($scoreEvent = 0; $scoreEvent < 12; $scoreEvent++) {
        $positiveEvents->execute([$ownerId, 'test-approved-solution:' . $portfolioId . ':' . $scoreEvent]);
    }
    $afterPositive = Issue::profileCommunityStats($ownerId);
    expectContentWrite(abs($afterPositive['reputation_score'] - 0.70) < 0.001, 'Approved-solution score increments must recover reputation by 0.1 each.');
    for ($scoreEvent = 12; $scoreEvent < 70; $scoreEvent++) {
        $positiveEvents->execute([$ownerId, 'test-approved-solution:' . $portfolioId . ':' . $scoreEvent]);
    }
    $afterCap = Issue::profileCommunityStats($ownerId);
    expectContentWrite($afterCap['reputation_score'] === 5.0, 'The public reputation score must never exceed five stars.');
    $viewerStats = Issue::profileCommunityStats($viewerId);
    expectContentWrite($viewerStats['likes_given'] === 1 && $viewerStats['likes_received'] === 0, 'A viewer profile must count the likes they have given.');

    $unliked = Issue::toggleWorkshopLike($portfolioId, $viewerId);
    expectContentWrite($unliked === false, 'A second like action must toggle the existing like off without duplicating it.');
    $selfLikeRejected = false;
    try {
        Issue::toggleWorkshopLike($portfolioId, $ownerId);
    } catch (DomainException $error) {
        $selfLikeRejected = $error->getMessage() === 'cannot_like_own_work';
    }
    expectContentWrite($selfLikeRejected, 'The workshop owner must not be able to like their own entry.');

    $feedRows = Issue::feed(100);
    expectContentWrite(!in_array($portfolioId, array_map(static fn (array $row): int => (int) $row['id'], $feedRows), true),
        'Workshop entries must remain separate from the general feed.');

    echo "Content-write integration passed: atomic writes, private media recovery, workshop publishing and likes.\n";
} catch (Throwable $error) {
    fwrite(STDERR, "Content-write integration failed: " . $error::class . ' ' . $error->getMessage() . PHP_EOL);
    exit(1);
} finally {
    $removeTree($tempRoot);
}
