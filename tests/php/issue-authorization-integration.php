<?php
declare(strict_types=1);

use App\Core\App;
use App\Models\Database;
use App\Models\Issue;

if (PHP_SAPI !== 'cli' || (string) getenv('DB_NAME') !== 'zayan_fresh_install_test') {
    fwrite(STDERR, "Issue authorization integration is restricted to zayan_fresh_install_test.\n");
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
$adminId = 1;
$ordinaryUserId = 3;

$invalidContentTypeRejected = false;
try {
    Issue::create($adminId, 'technical_post', 'Invalid content type fixture', null, null, 'This must be rejected before SQL execution.', '');
} catch (DomainException $error) {
    $invalidContentTypeRejected = $error->getMessage() === 'invalid_content_type';
}
if (!$invalidContentTypeRejected) {
    fwrite(STDERR, "Unsupported post types must be rejected by the model before database insertion.\\n");
    exit(1);
}

$issueId = Issue::create(
    $adminId,
    'knowledge_share',
    'Issue authorization integration fixture',
    null,
    null,
    'Disposable content for model-level authorization and vote toggle tests.',
    ''
);
$replyId = Issue::addReply($issueId, $adminId, 'Disposable solution reply from the owner');

$unauthorizedReviewRejected = false;
$pdo->prepare(
    "INSERT INTO issue_results
        (issue_id, submitted_by, was_repaired, final_cause, repair_action, helpful_reply_id)
     VALUES (?, ?, 0, ?, NULL, NULL)"
)->execute([$issueId, $adminId, 'Disposable test result']);
$resultId = (int) $pdo->lastInsertId();

try {
    Issue::reviewResult($issueId, $resultId, $ordinaryUserId, true);
} catch (DomainException $error) {
    $unauthorizedReviewRejected = $error->getMessage() === 'reviewer_not_authorized';
}
if (!$unauthorizedReviewRejected) {
    fwrite(STDERR, "A normal active member must not review an issue result through the model.\n");
    exit(1);
}

Issue::reviewResult($issueId, $resultId, $adminId, true);
$reviewStatus = $pdo->prepare('SELECT review_status FROM issue_results WHERE id = ?');
$reviewStatus->execute([$resultId]);
if ($reviewStatus->fetchColumn() !== 'approved') {
    fwrite(STDERR, "An active administrator must be able to approve a pending result.\n");
    exit(1);
}

$ownVoteRejected = false;
try {
    Issue::vote($replyId, $adminId);
} catch (DomainException $error) {
    $ownVoteRejected = $error->getMessage() === 'invalid_vote';
}
if (!$ownVoteRejected) {
    fwrite(STDERR, "A reply author must not be able to vote for their own reply.\n");
    exit(1);
}

Issue::vote($replyId, $ordinaryUserId);
$voteCount = $pdo->prepare('SELECT COUNT(*) FROM reply_votes WHERE reply_id = ? AND user_id = ?');
$voteCount->execute([$replyId, $ordinaryUserId]);
if ((int) $voteCount->fetchColumn() !== 1) {
    fwrite(STDERR, "The first vote toggle must create exactly one vote record.\n");
    exit(1);
}

Issue::vote($replyId, $ordinaryUserId);
$voteCount->execute([$replyId, $ordinaryUserId]);
if ((int) $voteCount->fetchColumn() !== 0) {
    fwrite(STDERR, "The second vote toggle must remove the existing vote record.\n");
    exit(1);
}

$assertRejected = static function (callable $operation, string $expected, string $label): void {
    try {
        $operation();
    } catch (DomainException $error) {
        if ($error->getMessage() === $expected) return;
        throw new RuntimeException($label . ' returned an unexpected rejection: ' . $error->getMessage());
    }
    throw new RuntimeException($label . ' unexpectedly allowed an unauthorized operation.');
};

// Object-level ownership checks must hold at the model boundary, not only in controllers.
$assertRejected(
    static fn () => Issue::edit($issueId, $ordinaryUserId, 'Unauthorized title', 'Unauthorized body', ''),
    'not_editable',
    'Editing another member\'s technical post'
);
$assertRejected(
    static fn () => Issue::deleteIssue($issueId, $ordinaryUserId),
    'not_owner_or_already_deleted',
    'Soft-deleting another member\'s technical post'
);
$assertRejected(
    static fn () => Issue::editReply($replyId, $ordinaryUserId, 'Unauthorized reply edit'),
    'reply_not_editable',
    'Editing another member\'s reply'
);
$assertRejected(
    static fn () => Issue::deleteReply($replyId, $ordinaryUserId),
    'reply_not_deletable',
    'Deleting another member\'s reply'
);

$helpIssueId = Issue::create(
    $adminId,
    'help_request',
    'Issue authorization help fixture',
    null,
    null,
    'Disposable help-request fixture for owner and diagnostic authorization checks.',
    ''
);
if (!in_array($adminId, Issue::followerIds($helpIssueId), true)) {
    fwrite(STDERR, "The post author must automatically follow a newly created post.\\n");
    exit(1);
}
Issue::recordView($helpIssueId);
$initialEngagement = Issue::postEngagement($helpIssueId, $adminId);
if ($initialEngagement['views_count'] !== 1 || !$initialEngagement['followed_by_viewer']) {
    fwrite(STDERR, "Post views must be aggregate-only and the author must remain a follower.\\n");
    exit(1);
}
if (!Issue::togglePostLike($helpIssueId, $ordinaryUserId) || Issue::togglePostLike($helpIssueId, $ordinaryUserId)) {
    fwrite(STDERR, "Post likes must toggle without duplicate records.\\n");
    exit(1);
}
$assertRejected(
    static fn () => Issue::togglePostLike($helpIssueId, $adminId),
    'cannot_like_own_post',
    'Liking own post'
);
if (!Issue::toggleBookmark($helpIssueId, $ordinaryUserId) || Issue::toggleBookmark($helpIssueId, $ordinaryUserId)) {
    fwrite(STDERR, "Post bookmarks must toggle without duplicate records.\\n");
    exit(1);
}
if (!Issue::toggleFollow($helpIssueId, $ordinaryUserId)) {
    fwrite(STDERR, "A member must be able to follow a post independently.\\n");
    exit(1);
}
if (!in_array($ordinaryUserId, Issue::participantIds($helpIssueId), true)) {
    fwrite(STDERR, "Post followers must be included in notification participants.\\n");
    exit(1);
}
if (Issue::toggleFollow($helpIssueId, $ordinaryUserId)) {
    fwrite(STDERR, "A member must be able to unfollow a post.\\n");
    exit(1);
}
$diagnosticId = Issue::addDiagnosticUpdate($helpIssueId, $adminId, 'Owner diagnostic fixture');
$assertRejected(
    static fn () => Issue::addDiagnosticUpdate($helpIssueId, $ordinaryUserId, 'Unauthorized diagnostic'),
    'not_owner_or_closed',
    'Adding a diagnostic update to another member\'s help request'
);
$assertRejected(
    static fn () => Issue::editDiagnosticUpdate($helpIssueId, $diagnosticId, $ordinaryUserId, 'Unauthorized edit'),
    'diagnostic_update_not_editable',
    'Editing another member\'s diagnostic update'
);
$assertRejected(
    static fn () => Issue::deleteDiagnosticUpdate($helpIssueId, $diagnosticId, $ordinaryUserId),
    'diagnostic_update_not_deletable',
    'Deleting another member\'s diagnostic update'
);

$helperReplyId = Issue::addReply($helpIssueId, $ordinaryUserId, 'Helper answer fixture');
$assertRejected(
    static fn () => Issue::accept($helpIssueId, $helperReplyId, $ordinaryUserId),
    'not_owner_or_closed',
    'Accepting an answer on another member\'s help request'
);
Issue::accept($helpIssueId, $helperReplyId, $adminId);
$statusStmt = $pdo->prepare('SELECT status, accepted_reply_id FROM issues WHERE id = ?');
$statusStmt->execute([$helpIssueId]);
$acceptedState = $statusStmt->fetch(PDO::FETCH_ASSOC);
if (($acceptedState['status'] ?? '') !== 'resolved' || (int) ($acceptedState['accepted_reply_id'] ?? 0) !== $helperReplyId) {
    fwrite(STDERR, "Accepting a comment must immediately resolve the post and pin that comment.\\n");
    exit(1);
}
Issue::vote($helperReplyId, $adminId);
$likedRows = Issue::replies($helpIssueId, 'newest', '', $adminId);
$likedRow = array_values(array_filter($likedRows, static fn (array $row): bool => (int) $row['id'] === $helperReplyId))[0] ?? null;
if (!$likedRow || (int) $likedRow['liked_by_viewer'] !== 1 || (int) $likedRow['helpful_count'] !== 1) {
    fwrite(STDERR, "Comment likes must toggle and expose the current viewer state and count.\\n");
    exit(1);
}
$authorLikers = Issue::replyLikers($helperReplyId, $ordinaryUserId);
$nonAuthorLikers = Issue::replyLikers($helperReplyId, $adminId);
if (count($authorLikers) !== 1 || $nonAuthorLikers !== []) {
    fwrite(STDERR, "Only the comment author may retrieve the names of its likers.\\n");
    exit(1);
}
Issue::vote($helperReplyId, $adminId);
$unlikedRows = Issue::replies($helpIssueId, 'newest', '', $adminId);
$unlikedRow = array_values(array_filter($unlikedRows, static fn (array $row): bool => (int) $row['id'] === $helperReplyId))[0] ?? null;
if (!$unlikedRow || (int) $unlikedRow['liked_by_viewer'] !== 0 || (int) $unlikedRow['helpful_count'] !== 0) {
    fwrite(STDERR, "Comment likes must support unlike without duplicate records.\\n");
    exit(1);
}
Issue::setReplyOutcome($helpIssueId, $helperReplyId, $adminId, 'success');
$outcomeStmt = $pdo->prepare('SELECT owner_outcome FROM issue_replies WHERE id = ?');
$outcomeStmt->execute([$helperReplyId]);
if ($outcomeStmt->fetchColumn() !== 'success') {
    fwrite(STDERR, "The post owner must be able to mark a comment successful.\\n");
    exit(1);
}
Issue::setReplyOutcome($helpIssueId, $helperReplyId, $adminId, 'failed');
$outcomeStmt->execute([$helperReplyId]);
if ($outcomeStmt->fetchColumn() !== 'failed') {
    fwrite(STDERR, "The post owner must be able to change a comment outcome.\\n");
    exit(1);
}
$outcomeHistoryStmt = $pdo->prepare(
    'SELECT previous_outcome, new_outcome, actor_user_id
     FROM issue_reply_outcome_history WHERE issue_id = ? AND reply_id = ? ORDER BY id'
);
$outcomeHistoryStmt->execute([$helpIssueId, $helperReplyId]);
$outcomeHistory = $outcomeHistoryStmt->fetchAll(PDO::FETCH_ASSOC);
if (count($outcomeHistory) !== 2
    || $outcomeHistory[0]['previous_outcome'] !== null
    || $outcomeHistory[0]['new_outcome'] !== 'success'
    || $outcomeHistory[1]['previous_outcome'] !== 'success'
    || $outcomeHistory[1]['new_outcome'] !== 'failed'
    || (int) $outcomeHistory[1]['actor_user_id'] !== $adminId) {
    fwrite(STDERR, "Every changed comment outcome must retain its previous/new value and owner actor.\\n");
    exit(1);
}
Issue::setReplyOutcome($helpIssueId, $helperReplyId, $adminId, null);
Issue::setReplyOutcome($helpIssueId, $helperReplyId, $adminId, null);
$outcomeHistoryStmt->execute([$helpIssueId, $helperReplyId]);
if (count($outcomeHistoryStmt->fetchAll(PDO::FETCH_ASSOC)) !== 3) {
    fwrite(STDERR, "Clearing an outcome must be audited once and repeated no-op updates must not duplicate history.\\n");
    exit(1);
}
$assertRejected(
    static fn () => Issue::setReplyOutcome($helpIssueId, $helperReplyId, $ordinaryUserId, 'irrelevant'),
    'not_issue_owner',
    'Changing a comment outcome as a non-owner'
);
$followupAfterAccepted = Issue::addReply($helpIssueId, $adminId, 'Owner follow-up after accepted solution');
if (Issue::replyIssueId($followupAfterAccepted) !== $helpIssueId) {
    fwrite(STDERR, "Comments must remain open after a solution is accepted.\\n");
    exit(1);
}
$searchResults = Issue::replies($helpIssueId, 'newest', 'Helper answer fixture');
if (!in_array($helperReplyId, array_map(static fn (array $reply): int => (int) $reply['id'], $searchResults), true)) {
    fwrite(STDERR, "Discussion search must return matching comments.\\n");
    exit(1);
}
$bestFirst = Issue::replies($helpIssueId, 'best_answers');
if (($bestFirst[0]['id'] ?? 0) !== $helperReplyId) {
    fwrite(STDERR, "The accepted answer must remain pinned first in best-answer sorting.\\n");
    exit(1);
}
$firstDiscussionPage = Issue::replies($helpIssueId, 'oldest', '', $adminId, 1, 0);
$secondDiscussionPage = Issue::replies($helpIssueId, 'oldest', '', $adminId, 1, 1);
if (count($firstDiscussionPage) !== 1 || count($secondDiscussionPage) !== 1 || (int) $firstDiscussionPage[0]['id'] !== $helperReplyId || (int) $secondDiscussionPage[0]['id'] !== $followupAfterAccepted) {
    fwrite(STDERR, "Discussion pagination must return stable, non-overlapping pages.\\n");
    exit(1);
}
$liveCursorRows = Issue::replies($helpIssueId, 'newest', '', $adminId, 20, 0, $helperReplyId);
if (count($liveCursorRows) !== 1 || (int) $liveCursorRows[0]['id'] !== $followupAfterAccepted) {
    fwrite(STDERR, "Live discussion cursor must return only comments newer than the supplied ID.\\n");
    exit(1);
}
Issue::setPinnedReply($helpIssueId, $adminId, $followupAfterAccepted);
$pinnedIssue = Issue::find($helpIssueId);
$pinnedRows = Issue::replies($helpIssueId, 'oldest', '', $adminId);
if ((int) ($pinnedIssue['pinned_reply_id'] ?? 0) !== $followupAfterAccepted || (int) ($pinnedRows[0]['id'] ?? 0) !== $followupAfterAccepted) {
    fwrite(STDERR, "The pinned comment must remain first regardless of discussion sort.\\n");
    exit(1);
}
$assertRejected(
    static fn () => Issue::setPinnedReply($helpIssueId, $ordinaryUserId, $helperReplyId),
    'not_allowed_to_pin',
    'Pinning a comment as a non-owner/non-moderator'
);
Issue::setPinnedReply($helpIssueId, $adminId, null);
if (!empty(Issue::find($helpIssueId)['pinned_reply_id'])) {
    fwrite(STDERR, "The post owner must be able to unpin the current comment.\\n");
    exit(1);
}
Issue::reopen($helpIssueId, $adminId, 'Disposable follow-up test');
$statusStmt->execute([$helpIssueId]);
$reopenedState = $statusStmt->fetch(PDO::FETCH_ASSOC);
if (($reopenedState['status'] ?? '') !== 'in_progress' || (int) ($reopenedState['accepted_reply_id'] ?? 0) !== $helperReplyId) {
    fwrite(STDERR, "Reopening must resume the issue while retaining its accepted-answer history.\\n");
    exit(1);
}
$history = Issue::statusHistory($helpIssueId);
if (count($history) < 2 || ($history[count($history) - 1]['new_status'] ?? '') !== 'in_progress') {
    fwrite(STDERR, "Status transitions must be stored in the member-visible history.\\n");
    exit(1);
}

$successIssueId = Issue::create($adminId, 'help_request', 'Manual success closure fixture', null, null, 'Disposable post for successful manual closure.', '');
Issue::closeWithResult($successIssueId, $adminId, true, 'Disposable verified repair solution.', '', null);
$statusStmt->execute([$successIssueId]);
$successState = $statusStmt->fetch(PDO::FETCH_ASSOC);
if (($successState['status'] ?? '') !== 'resolved') {
    fwrite(STDERR, "Manual success closure must set the post status to resolved.\\n");
    exit(1);
}
$successResult = $pdo->prepare('SELECT was_repaired, final_cause FROM issue_results WHERE issue_id = ? ORDER BY id DESC LIMIT 1');
$successResult->execute([$successIssueId]);
$successRow = $successResult->fetch(PDO::FETCH_ASSOC);
if (!$successRow || (int) $successRow['was_repaired'] !== 1 || $successRow['final_cause'] !== 'Disposable verified repair solution.') {
    fwrite(STDERR, "Manual success closure must persist the exact solution text.\\n");
    exit(1);
}
Issue::addReply($successIssueId, $ordinaryUserId, 'Follow-up after successful closure');

$failureIssueId = Issue::create($adminId, 'help_request', 'Manual failure closure fixture', null, null, 'Disposable post for failed manual closure.', '');
Issue::closeWithResult($failureIssueId, $adminId, false, 'Disposable unresolved repair reason.', '', null);
$statusStmt->execute([$failureIssueId]);
if (($statusStmt->fetch(PDO::FETCH_ASSOC)['status'] ?? '') !== 'closed_unresolved') {
    fwrite(STDERR, "Manual failure closure must archive the post.\\n");
    exit(1);
}
Issue::addReply($failureIssueId, $ordinaryUserId, 'Follow-up after archived closure');

$assertRejected(
    static fn () => Issue::closeWithResult($failureIssueId, $ordinaryUserId, false, 'Unauthorized closure attempt.', '', null),
    'not_owner_or_closed',
    'Closing another member\'s post'
);
Issue::report($failureIssueId, $ordinaryUserId, $adminId, 'Disposable abuse report reason');
$reportStmt = $pdo->prepare("SELECT COUNT(*) FROM security_audit_logs WHERE actor_user_id = ? AND target_user_id = ? AND action = 'issue_reported'");
$reportStmt->execute([$ordinaryUserId, $adminId]);
if ((int) $reportStmt->fetchColumn() < 1) {
    fwrite(STDERR, "A non-owner report must be stored in the existing security audit ledger.\\n");
    exit(1);
}

echo "Issue ownership, immediate solution acceptance, manual closure outcomes, open follow-up comments, reporting, and vote integration passed.\\n";
