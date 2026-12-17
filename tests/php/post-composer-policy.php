<?php
declare(strict_types=1);

/** Focused regression policy for the existing direct-publish composer. */
$root = dirname(__DIR__, 2);
$controller = file_get_contents($root . '/app/controllers/IssueController.php');
$view = file_get_contents($root . '/app/views/issues/create.php');
$service = file_get_contents($root . '/app/services/ContentEditorService.php');
$script = file_get_contents($root . '/public/js/post-composer.js');
$layout = file_get_contents($root . '/app/views/layouts/app.php');
$issueModel = file_get_contents($root . '/app/models/Issue.php');
$issueView = file_get_contents($root . '/app/views/issues/show.php');
$routes = file_get_contents($root . '/config/routes.php');
$editorView = file_get_contents($root . '/app/views/partials/content-editor.php');
$editorScript = file_get_contents($root . '/public/js/content-editor.js');

foreach (['controller' => $controller, 'view' => $view, 'service' => $service, 'script' => $script, 'layout' => $layout, 'issue model' => $issueModel, 'issue view' => $issueView, 'routes' => $routes, 'editor view' => $editorView, 'editor script' => $editorScript] as $name => $source) {
    if (!is_string($source)) {
        fwrite(STDERR, "Unable to read composer source: {$name}.\n");
        exit(1);
    }
}

$checks = [
    'one-time publish token is consumed server-side' =>
        str_contains($controller, 'consumeComposerToken()') && str_contains($controller, "unset(\$_SESSION['post_composer_token'])"),
    'failed composer submissions preserve only approved text fields' =>
        str_contains($controller, "_SESSION['_old_post_composer']") && str_contains($controller, "'description' => mb_substr"),
    'failed CSRF requests do not persist attacker-controlled form input' =>
        str_contains($controller, "return \$this->fail('/issues/create', 'انتهت صلاحية الصفحة. حدّث الصفحة وحاول مرة أخرى.', false)") && str_contains($controller, 'bool $preserveComposerInput = true'),
    'composer restores submitted text and device fields' =>
        str_contains($view, "oldInput['description']") && str_contains($view, "oldInput['device_model']"),
    'step count is rejected instead of silently truncated' =>
        str_contains($controller, 'count($steps) > 30') && !str_contains($controller, 'array_slice($steps, 0, 30)), static fn'),
    'server verifies actual upload size and duplicate content' =>
        str_contains($service, '$actualSize !== $size') && str_contains($service, "hash_file('sha256', \$tmp)") && str_contains($service, "'duplicate_upload'"),
    'client enforces 8 MiB and duplicate checks on add and replace' =>
        str_contains($script, '8*1024*1024') && str_contains($script, 'duplicateFile(replacement,i)') && str_contains($script, 'duplicateFile(file)'),
    'app layout loads the post composer script' =>
        str_contains($layout, '/js/post-composer.js" defer'),
    'restored optional sections synchronize toggle accessibility state' =>
        str_contains($script, 'const active=!!s&&!s.hidden') && str_contains($script, "setAttribute('aria-pressed',String(active))"),
    'edit route reuses the create composer view' =>
        str_contains($routes, "get('/issues/{id}/edit'") && str_contains($controller, 'renderComposer($user, $issue)') && str_contains($view, '$isEditing'),
    'edit preserves existing attachments and enforces combined limit' =>
        str_contains($view, 'data-existing-count') && str_contains($script, 'existingCount+files.length+incoming.length>8') && str_contains($controller, 'count(Issue::attachments($id)) + count($uploads) > 8'),
    'solution acceptance awards one point through the unique existing ledger' =>
        str_contains($issueModel, '\'issue_solution:\' . $issueId . \':accepted\'') && str_contains($issueModel, "VALUES (?, ?, 1, 'Accepted help-request solution')") && str_contains($issueModel, 'solution_reward_already_recorded'),
    'accepted replies are immutable and cannot be re-awarded' =>
        str_contains($issueModel, 'solution_already_accepted') && str_contains($issueModel, 'accepted_reply_immutable'),
    'help and knowledge detail views use distinct layouts' =>
        str_contains($issueView, 'issue-page--knowledge') && str_contains($issueView, 'discussion--knowledge') && str_contains($issueView, 'تعليقات'),
    'live text preview is removed while attachment preview remains' =>
        !str_contains($editorView, 'data-content-live-preview') && !str_contains($editorScript, 'renderLivePreview') && str_contains($editorScript, 'function renderPreviews'),
];
$failed = [];
foreach ($checks as $label => $passed) {
    if (!$passed) $failed[] = $label;
}
if ($failed !== []) {
    fwrite(STDERR, "Post composer policy failed:\n- " . implode("\n- ", $failed) . "\n");
    exit(1);
}
printf("Post composer policy passed: %d focused checks.\n", count($checks));
