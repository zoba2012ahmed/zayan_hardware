<?php
declare(strict_types=1);

/** Static regression policy for issue pause, reply outcomes, and interaction rating. */
$root = dirname(__DIR__, 2);
$files = [
    'schema' => $root . '/database/fresh_install.sql',
    'issue' => $root . '/app/models/Issue.php',
    'controller' => $root . '/app/controllers/IssueController.php',
    'service' => $root . '/app/services/ContentWriteService.php',
    'view' => $root . '/app/views/issues/show.php',
    'rating' => $root . '/app/models/InteractionRating.php',
    'user' => $root . '/app/models/User.php',
    'overdue_job' => $root . '/bin/record-overdue-profile-responses.php',
    'routes' => $root . '/config/routes.php',
    'report_controller' => $root . '/app/controllers/PageController.php',
];
$s = [];
foreach ($files as $key => $path) {
    $value = file_get_contents($path);
    if (!is_string($value)) {
        fwrite(STDERR, "Unable to read {$key} source.\n");
        exit(1);
    }
    $s[$key] = $value;
}
$checks = [
    'reply outcome enum includes the four requested states' =>
        str_contains($s['schema'], "'error_found','not_solved','solution_worked','not_tested'"),
    'reply creation stores the outcome and explicit owner-response requirement' =>
        str_contains($s['issue'], 'outcome_status, requires_owner_response')
        && str_contains($s['issue'], 'string $outcomeStatus ='),
    'only top-level non-owner replies require owner follow-up' =>
        str_contains($s['issue'], '$requiresOwnerResponse = (!$isOwnerReply && $parentReplyId === null && $requiresOwnerResponseRequested) ? 1 : 0')
        && str_contains($s['issue'], 'owner_response_started_at'),
    'only explicitly response-required top-level replies start an owner timer' =>
        str_contains($s['issue'], '$parentReplyId === null && $requiresOwnerResponseRequested')
        && str_contains($s['controller'], '$this->request->input(\'requires_owner_response\') === \'1\'')
        && str_contains($s['view'], 'يحتاج رد صاحب المنشور'),
    'one qualifying comment event is recorded per user per issue' =>
        str_contains($s['issue'], 'qualifying-comment:user:'),
    'owner follow-up clears pending responses and has a daily cap' =>
        str_contains($s['issue'], 'SET requires_owner_response = 0')
        && str_contains($s['issue'], '$followUpCap'),
    'timely reply reward is capped per issue per day' =>
        str_contains($s['issue'], '$timelyCap') && str_contains($s['issue'], 'timely_reply'),
    'only the post owner can set a reply outcome and success requires an accepted reply' =>
        str_contains($s['issue'], 'public static function setReplyOutcome')
        && str_contains($s['issue'], 'solution_must_be_accepted_first')
        && str_contains($s['issue'], 'solution_outcome_not_confirmed')
        && str_contains($s['controller'], 'Issue::setReplyOutcome'),
    'new replies always start untested and cannot self-mark as successful' =>
        str_contains($s['issue'], '$outcomeStatus = \'not_tested\';')
        && str_contains($s['controller'], '$outcomeStatus = \'not_tested\';'),
    'successful solution rating is recorded only after owner confirmation' =>
        str_contains($s['issue'], 'owner-confirmed-solution')
        && str_contains($s['issue'], 'public static function confirmRepair'),
    'pause and resume are owner-scoped model operations' =>
        str_contains($s['issue'], 'public static function pause(int $issueId, int $ownerId)')
        && str_contains($s['issue'], 'public static function resume(int $issueId, int $ownerId)'),
    'reply, diagnostic, edit, vote, and accept operations reject paused issues' =>
        substr_count($s['issue'], 'paused_at IS NULL') >= 8
        && str_contains($s['service'], 'paused_at IS NULL'),
    'response indicator has 1-hour and 24-hour thresholds' =>
        str_contains($s['view'], '$responseWait < 60')
        && str_contains($s['view'], '$responseWait >= 1440'),
    'owner pause/resume controls are CSRF protected and routed' =>
        str_contains($s['controller'], 'public function pause(int $id)')
        && str_contains($s['controller'], 'public function resume(int $id)')
        && str_contains($s['routes'], '/issues/{id}/pause')
        && str_contains($s['routes'], '/issues/{id}/resume'),
    'the overdue job skips paused/closed posts and uses idempotent event keys' =>
        str_contains($s['overdue_job'], 'i.paused_at IS NULL')
        && str_contains($s['overdue_job'], "i.status IN ('open','in_progress')")
        && str_contains($s['overdue_job'], ':overdue'),
    'rating event ledger is bounded, decayed, and anti-farming protected' =>
        str_contains($s['schema'], 'score_delta >= -2.000 AND score_delta <= 2.000')
        && str_contains($s['rating'], 'INTERVAL 7 DAY')
        && str_contains($s['rating'], '>= 5')
        && str_contains($s['user'], 'EXP(-GREATEST(TIMESTAMPDIFF(DAY'),
    'like rewards reverse only when a previous like bonus was issued' =>
        str_contains($s['rating'], 'recordLikeRemovalPair')
        && str_contains($s['issue'], 'issue-like:')
        && str_contains($s['issue'], 'issue_likes'),
    'private report is authenticated and does not accept a user id from the URL' =>
        str_contains($s['report_controller'], 'public function reputationReport()')
        && str_contains($s['report_controller'], 'if (!$user) return $this->redirect')
        && str_contains($s['routes'], "'/settings/reputation'"),
];
$failed = [];
foreach ($checks as $label => $passed) if (!$passed) $failed[] = $label;
if ($failed !== []) {
    fwrite(STDERR, "Post lifecycle policy failed:\n- " . implode("\n- ", $failed) . "\n");
    exit(1);
}
printf("Post lifecycle policy passed: %d focused checks.\n", count($checks));
