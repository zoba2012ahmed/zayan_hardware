<?php
declare(strict_types=1);

/** Static regression policy for the additive profile/reputation and Workbench foundation. */
$root = dirname(__DIR__, 2);
$files = [
    'schema' => $root . '/database/fresh_install.sql',
    'upgrade' => $root . '/bin/upgrade-profile-reputation.php',
    'model' => $root . '/app/models/WorkbenchItem.php',
    'controller' => $root . '/app/controllers/WorkbenchController.php',
    'page_controller' => $root . '/app/controllers/PageController.php',
    'scheduler_service' => $root . '/deploy/systemd/zayan-overdue-profile-responses.service',
    'scheduler_timer' => $root . '/deploy/systemd/zayan-overdue-profile-responses.timer',
    'scheduler_installer' => $root . '/bin/install-overdue-profile-response-timer.sh',
    'account_controller' => $root . '/app/controllers/AccountController.php',
    'profile' => $root . '/app/controllers/ProfileController.php',
    'user' => $root . '/app/models/User.php',
    'profile_view' => $root . '/app/views/profile/show.php',
    'settings' => $root . '/app/views/pages/settings.php',
    'routes' => $root . '/config/routes.php',
];
$source = [];
foreach ($files as $name => $path) {
    $content = file_get_contents($path);
    if (!is_string($content)) {
        fwrite(STDERR, "Unable to read {$name} source.
");
        exit(1);
    }
    $source[$name] = $content;
}
$checks = [
    'canonical schema has Workbench and rating event tables' =>
        str_contains($source['schema'], 'CREATE TABLE workbench_items')
        && str_contains($source['schema'], 'CREATE TABLE workbench_item_likes')
        && str_contains($source['schema'], 'CREATE TABLE workbench_item_comments')
        && str_contains($source['schema'], 'CREATE TABLE interaction_rating_events')
        && str_contains($source['schema'], 'CREATE TABLE issue_likes')
        && str_contains($source['schema'], 'qualifying_comment'),
    'schema separates privacy and reply lifecycle fields' =>
        str_contains($source['schema'], 'community_rank_hidden')
        && str_contains($source['schema'], 'show_last_activity')
        && str_contains($source['schema'], 'technical_profile_public')
        && str_contains($source['schema'], 'social_bio')
        && str_contains($source['schema'], 'outcome_status')
        && str_contains($source['schema'], 'requires_owner_response')
        && str_contains($source['schema'], 'owner_response_started_at')
        && str_contains($source['schema'], 'paused_at'),
    'rating events are unique and immutable' =>
        str_contains($source['schema'], 'uq_interaction_rating_source_event')
        && str_contains($source['schema'], 'trg_interaction_rating_events_no_update')
        && str_contains($source['schema'], 'trg_interaction_rating_events_no_delete'),
    'upgrade requires explicit database confirmation and CLI' =>
        str_contains($source['upgrade'], "PHP_SAPI !== 'cli'")
        && str_contains($source['upgrade'], 'confirm-database:')
        && str_contains($source['upgrade'], 'hash_equals($configuredDatabase, $confirmedDatabase)'),
    'upgrade creates and verifies private backup before DDL' =>
        str_contains($source['upgrade'], 'storage/private/backups')
        && str_contains($source['upgrade'], 'proc_open(')
        && str_contains($source['upgrade'], 'BACKUP_OK')
        && strpos($source['upgrade'], 'BACKUP_OK') < strpos($source['upgrade'], '$addColumn('),
    'upgrade is additive and serialized' =>
        str_contains($source['upgrade'], 'GET_LOCK')
        && str_contains($source['upgrade'], 'CREATE TABLE workbench_items')
        && str_contains($source['upgrade'], "'issue_likes' =>")
        && !str_contains($source['upgrade'], 'DROP TABLE')
        && !str_contains($source['upgrade'], 'TRUNCATE TABLE')
        && !str_contains($source['upgrade'], 'DELETE FROM'),
    'private gallery items are visible only to their owner' =>
        str_contains($source['model'], "wi.visibility = 'public' OR wi.user_id = ?")
        && str_contains($source['model'], "visibility = 'public' OR user_id = ?"),
    'gallery writes enforce CSRF, rate limits, and upload validation' =>
        str_contains($source['controller'], 'Csrf::verify')
        && str_contains($source['page_controller'], 'RateLimiter::allowForUser')
        && str_contains($source['controller'], 'ContentEditorService::validateUploads')
        && str_contains($source['controller'], 'move_uploaded_file'),
    'gallery uses private storage and soft deletion' =>
        str_contains($source['controller'], 'storage/private/workbench')
        && str_contains($source['model'], 'SET deleted_at = UTC_TIMESTAMP()')
        && str_contains($source['model'], 'visibility = ?'),
    'rating model uses the shared database connection for private history' =>
        str_contains($source['user'], 'interaction_rating')
        && str_contains(file_get_contents($root . '/app/models/InteractionRating.php'), 'extends Model'),
    'interaction rating is bounded to five and time-decayed' =>
        str_contains($source['user'], 'LEAST(5.0, GREATEST(0.0, 5.0')
        && str_contains($source['user'], 'EXP(-GREATEST(TIMESTAMPDIFF(DAY'),
    'technical ratings are separated from interaction stars' =>
        str_contains($source['profile_view'], 'technical_visible')
        && str_contains($source['profile_view'], 'profile-interaction-rating'),
    'social identity biography is stored separately from technical biography' =>
        str_contains($source['user'], 'social_bio')
        && str_contains($source['user'], 'AS technical_biography')
        && str_contains($source['profile_view'], 'technical_biography')
        && str_contains($source['settings'], 'settings/social-profile'),
    'social identity settings use an authenticated rate-limited POST' =>
        str_contains($source['page_controller'], 'public function saveSocialProfile')
        && str_contains($source['page_controller'], 'RateLimiter::allowForUser')
        && str_contains($source['routes'], 'saveSocialProfile'),
    'technical profile settings are editable through a CSRF-protected rate-limited owner POST' =>
        str_contains($source['settings'], 'settings/technical-profile')
        && str_contains($source['settings'], 'name="devices[]"')
        && str_contains($source['page_controller'], 'public function saveTechnicalProfile')
        && str_contains($source['page_controller'], 'RateLimiter::allowForUser')
        && str_contains($source['user'], 'public static function saveTechnicalSettings')
        && str_contains($source['user'], 'INSERT IGNORE INTO user_skill_ratings'),
    'account password change verifies the current password and revokes all sessions' =>
        str_contains($source['account_controller'], 'public function changePassword')
        && str_contains($source['account_controller'], 'RateLimiter::allowForUser')
        && str_contains($source['user'], 'password_verify($currentPassword, $hash)')
        && str_contains($source['user'], 'auth_version = auth_version + 1')
        && str_contains($source['settings'], 'account/password-change'),
    'overdue response penalties have a systemd timer installer' =>
        str_contains($source['scheduler_service'], 'record-overdue-profile-responses.php')
        && str_contains($source['scheduler_timer'], 'OnCalendar=daily')
        && str_contains($source['scheduler_installer'], 'systemctl enable --now zayan-overdue-profile-responses.timer'),
    'privacy settings are owner-controlled POST actions' =>
        str_contains($source['settings'], 'settings-privacy-form')
        && str_contains($source['routes'], '/settings/profile-privacy')
        && str_contains($source['routes'], 'saveProfilePrivacy'),
    'gallery actions have explicit routes' =>
        str_contains($source['routes'], "WorkbenchController::class, 'createItem'")
        && str_contains($source['routes'], "WorkbenchController::class, 'setVisibility'")
        && str_contains($source['routes'], "WorkbenchController::class, 'deleteItem'")
        && str_contains($source['routes'], "WorkbenchController::class, 'addComment'"),
];
$failed = [];
foreach ($checks as $label => $passed) if (!$passed) $failed[] = $label;
if ($failed !== []) {
    fwrite(STDERR, "Profile/reputation policy failed:
- " . implode("
- ", $failed) . "
");
    exit(1);
}
printf("Profile/reputation policy passed: %d focused checks.
", count($checks));
