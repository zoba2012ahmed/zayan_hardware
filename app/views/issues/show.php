<?php
$contentType = $issue['content_type'] ?? 'help_request';
$isHelpRequest = $contentType === 'help_request';
$typeLabel = match ($contentType) { 'technical_post', 'discussion' => 'معلومة فنية', 'knowledge_share' => 'مشاركة معلومة', default => 'طلب مساعدة' };
$steps = json_decode((string) ($issue['steps_json'] ?? ''), true);
$steps = is_array($steps) ? array_values(array_filter($steps, static fn ($step): bool => is_string($step) && trim($step) !== '')) : [];
$deviceLabel = trim((string) ($issue['manufacturer_name'] ?? '') . ' ' . (string) ($issue['model_code'] ?? $issue['model_commercial_name'] ?? $issue['device_model'] ?? ''));
$resolved = $issue['status'] === 'resolved';
$awaitingConfirmation = $issue['status'] === 'awaiting_confirmation';
$closed = in_array($issue['status'], ['resolved', 'closed_unresolved'], true);
$paused = !empty($issue['paused_at']);
$responseWait = $issue['owner_response_wait_minutes'] === null ? null : (int) $issue['owner_response_wait_minutes'];
$responseIndicator = (!$paused && !$closed && in_array($issue['status'], ['open', 'in_progress'], true))
    ? (($responseWait === null || $responseWait < 60) ? 'green' : ($responseWait >= 1440 ? 'red' : 'yellow'))
    : null;
$issueAvatarSrc = !empty($issue['author_avatar_path']) ? '/avatar/' . (int) $issue['user_id'] : '/assets/avatars/' . rawurlencode((string) ($issue['author_avatar_key'] ?? 'technician-blue')) . '.svg';
$canReply = $currentUser !== null && !$paused && in_array($issue['status'], ['open', 'in_progress'], true);
$canAcceptSolution = $isHelpRequest && $isOwner && !$paused && empty($issue['accepted_reply_id']) && in_array($issue['status'], ['open', 'in_progress'], true);
$acceptedReplyOutcome = null;
foreach ($replies as $candidateReply) if ((int) $candidateReply['id'] === (int) ($issue['accepted_reply_id'] ?? 0)) $acceptedReplyOutcome = $candidateReply['outcome_status'] ?? 'not_tested';
$specializations = [
    'power' => 'Power', 'charging' => 'Charging', 'network' => 'Network',
    'display' => 'Display', 'schematics' => 'Schematics', 'audio' => 'Audio',
    'camera' => 'Camera', 'short_circuit' => 'Short Circuit',
];
$topLevelReplies = [];
$childrenByParent = [];
foreach ($replies as $reply) {
    if (empty($reply['parent_reply_id'])) {
        $topLevelReplies[] = $reply;
    } else {
        $childrenByParent[(int) $reply['parent_reply_id']][] = $reply;
    }
}
?>
<div class="page-head issue-page-head">
    <a class="issue-back" href="<?= $e($baseUrl) ?>/feed">← الرجوع للمنشورات</a>
    <span class="issue-state <?= $isHelpRequest && $resolved ? 'issue-state--resolved' : ($isHelpRequest && $closed ? 'issue-state--closed' : '') ?>">
        <?= $paused ? 'متوقف مؤقتًا' : ($isHelpRequest ? ($resolved ? 'تم الحل' : ($closed ? 'أُغلق دون حل' : ($awaitingConfirmation ? 'بانتظار تأكيد الإصلاح' : ($issue['status'] === 'in_progress' ? 'قيد التشخيص' : 'نقاش مفتوح')))) : $e($typeLabel)) ?>
    </span>
</div>
<?php if ($responseIndicator !== null) : ?>
    <div class="response-activity response-activity--<?= $e($responseIndicator) ?>" role="status">
        <span class="response-activity__dot" aria-hidden="true"></span>
        <?= $responseIndicator === 'red' ? 'صاحب المنشور لم يتابع الردود منذ 24 ساعة' : ($responseIndicator === 'yellow' ? 'يوجد رد ينتظر متابعة صاحب المنشور منذ ساعة' : 'متابعة صاحب المنشور جيدة') ?>
    </div>
<?php elseif ($paused) : ?>
    <div class="response-activity response-activity--paused" role="status">المنشور متوقف مؤقتًا؛ التفاعلات الجديدة معطلة.</div>
<?php endif; ?>

<div class="container issue-page <?= $isHelpRequest ? 'issue-page--help' : 'issue-page--knowledge' ?>">
    <section class="card issue-original <?= $isHelpRequest ? 'issue-original--help' : 'issue-original--knowledge' ?>">
        <?php if ($isOwner && !$closed) : ?>
            <details class="issue-owner-menu"><summary aria-label="إجراءات المنشور">⋮</summary>
                <?php if (!$paused && in_array($issue['status'], ['open', 'in_progress'], true)) : ?><a class="text-action" href="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>/edit">تعديل المنشور</a><?php endif; ?>
                <a class="text-action" href="#delete-post">حذف المنشور</a>
                <?php if (!$paused && $isHelpRequest && in_array($issue['status'], ['open', 'in_progress'], true)) : ?><a class="text-action" href="#close-issue">تغيير الحالة</a><?php endif; ?>
                <?php if ($paused) : ?>
                    <form method="post" action="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>/resume"><?= $csrf() ?><button class="text-action" type="submit">إعادة تنشيط المنشور</button></form>
                <?php else : ?>
                    <form method="post" action="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>/pause"><?= $csrf() ?><button class="text-action" type="submit">إيقاف المنشور مؤقتًا</button></form>
                <?php endif; ?>
            </details>
        <?php endif; ?>
        <div class="issue-original__author">
            <a href="<?= $e($baseUrl) ?>/profile/<?= $e(rawurlencode((string) $issue['username'])) ?>"><img class="avatar avatar-image" src="<?= $e($baseUrl . $issueAvatarSrc) ?>" alt="" width="48" height="48"></a>
            <div class="issue-original__identity">
                <strong><?= $e($issue['author_name']) ?></strong>
                <span class="muted"><?= $e($specializations[$issue['specialization'] ?? ''] ?? 'فني هاردوير') ?> · <?= $e($issue['created_at']) ?></span>
            </div>
            <?php if (in_array($issue['author_role'], ['admin', 'moderator'], true)) : ?><span class="badge">إشراف المنصة</span><?php endif; ?>
        </div>
        <div class="issue-tags">
            <span class="tag"><?= $e($typeLabel) ?></span>
            <?php if ($deviceLabel !== '') : ?><span class="tag tech"><?= $e($deviceLabel) ?></span><?php endif; ?>
            <?php if ($isHelpRequest && !empty($issue['category'])) : ?><span class="tag"><?= $e($specializations[$issue['category']] ?? $issue['category']) ?></span><?php endif; ?>
        </div>
        <h1 class="issue-title" dir="auto"><?= $e($issue['title']) ?></h1>
        <?php if (($issue['details_mode'] ?? 'text') === 'audio' && !empty($issue['audio_path'])) : ?>
            <div class="issue-audio">
                <audio controls preload="none" src="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>/audio"
                    data-audio-trim data-trim-start="<?= (int) ($issue['audio_trim_start_ms'] ?? 0) ?>"
                    data-trim-end="<?= (int) ($issue['audio_trim_end_ms'] ?? $issue['audio_duration_ms'] ?? 0) ?>">
                    المتصفح لا يدعم تشغيل الصوت.
                </audio>
                <span class="muted">تسجيل صوتي · <?= $e(gmdate('i:s', (int) round(max(0, (int) ($issue['audio_duration_ms'] ?? 0)) / 1000))) ?></span>
            </div>
        <?php elseif (!empty($issue['description'])) : ?>
            <div class="issue-description" dir="auto"><?= \App\Services\ContentEditorService::renderInlineContent((string) $issue['description'], $attachments, $baseUrl) ?></div>
        <?php endif; ?>

        <div class="issue-original__social">
            <?php if ($currentUser && !$isOwner && !$paused && in_array($issue['status'], ['open', 'in_progress'], true)) : ?>
                <form method="post" action="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>/like"><?= $csrf() ?><button class="btn btn--secondary" type="submit"><?= !empty($likeState['viewer_liked']) ? 'إلغاء الإعجاب' : 'إعجاب' ?> (<?= (int) $likeState['like_count'] ?>)</button></form>
            <?php else : ?><span class="muted">♥ <?= (int) ($likeState['like_count'] ?? 0) ?> إعجاب</span><?php endif; ?>
        </div>
        <?php if ($isHelpRequest && $steps) : ?>
            <section class="issue-tested-steps">
                <h2>الخطوات والفحوصات المجربة</h2>
                <ol>
                    <?php foreach ($steps as $step) : ?>
                        <li><span><?= $e($step) ?></span></li>
                    <?php endforeach; ?>
                </ol>
            </section>
        <?php endif; ?>
        <?php if ($isHelpRequest && !empty($issue['measurements'])) : ?>
            <div class="issue-measurements"><strong>القياسات والملاحظات</strong><p dir="auto"><?= nl2br($e($issue['measurements'])) ?></p></div>
        <?php endif; ?>
        <?php if ($attachments) : ?>
            <section class="issue-attachments">
                <h2>المرفقات</h2>
                <div class="issue-attachments__grid" data-image-gallery="issue-<?= (int) $issue['id'] ?>">
                    <?php foreach ($attachments as $file) : ?>
                        <?php if ((int) ($file['is_inline'] ?? 0) === 1) continue; ?>
                        <?php
                        $attachmentUrl = $baseUrl . '/attachments/' . (int) $file['id'];
                        $mimeType = (string) $file['mime_type'];
                        ?>
                        <?php if (str_starts_with($mimeType, 'image/')) : ?>
                            <a href="<?= $e($attachmentUrl) ?>" class="attachment-image-link" data-image-viewer data-image-gallery-item data-image-src="<?= $e($attachmentUrl) ?>" aria-label="فتح الصورة">
                                <img src="<?= $e($attachmentUrl) ?>" alt="مرفق فني" loading="lazy">
                            </a>
                        <?php elseif (str_starts_with($mimeType, 'video/')) : ?>
                            <video class="issue-attachment-video" controls preload="metadata" playsinline src="<?= $e($attachmentUrl) ?>">المتصفح لا يدعم تشغيل الفيديو.</video>
                        <?php elseif (str_starts_with($mimeType, 'audio/')) : ?>
                            <audio controls preload="none" src="<?= $e($attachmentUrl) ?>"></audio>
                        <?php elseif ($mimeType === 'application/pdf') : ?>
                            <a class="issue-attachment-file" href="<?= $e($attachmentUrl) ?>" target="_blank" rel="noopener">عرض ملف PDF</a>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
        <?php if ($issue['updated_at'] !== $issue['created_at']) : ?>
            <div class="issue-latest-update">
                <span class="issue-latest-update__label">آخر تحديث <span class="badge">معدّل</span></span>
                <span class="muted"><?= $e($issue['updated_at']) ?></span>
                <p>تم تحديث بيانات التشخيص. راجع الوصف والقياسات أعلاه للاطلاع على آخر ما تم تجربته.</p>
            </div>
        <?php endif; ?>

        <?php if ($isOwner && !$paused && in_array($issue['status'], ['open', 'in_progress'], true)) : ?>
            <a class="btn btn--secondary issue-edit-link" href="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>/edit">تعديل المنشور</a>
            <?php if ($history) : ?>
                <details class="issue-history"><summary>سجل التعديلات (<?= count($history) ?>)</summary>
                    <?php foreach ($history as $version) : ?>
                        <article class="issue-history__item"><strong><?= $e($version['previous_title']) ?></strong><span class="muted"><?= $e($version['created_at']) ?> · <?= $e($version['editor_name']) ?></span><p><?= nl2br($e($version['previous_description'])) ?></p><?php if ($version['previous_measurements']) : ?><p class="muted"><?= nl2br($e($version['previous_measurements'])) ?></p><?php endif; ?></article>
                    <?php endforeach; ?>
                </details>
            <?php endif; ?>
        <?php endif; ?>
    </section>

    <?php if ($isHelpRequest) : ?>
        <section class="card diagnostic-updates" id="diagnostic-updates">
            <div class="discussion__head">
                <div><h2>تحديثات التشخيص</h2><p class="muted">سجل زمني منفصل للتجارب والقياسات الجديدة</p></div>
            </div>
            <?php if (empty($diagnosticUpdates)) : ?>
                <p class="muted">لسه مفيش تحديثات تشخيص منفصلة.</p>
            <?php else : ?>
                <ol class="diagnostic-updates__list">
                    <?php foreach ($diagnosticUpdates as $update) : ?>
                        <li class="diagnostic-updates__item">
                            <div><strong><?= $e($update['display_name']) ?></strong><span class="muted"><?= $e($update['created_at']) ?><?= !empty($update['updated_at']) ? ' · تم التعديل' : '' ?></span></div>
                            <div class="diagnostic-updates__body" dir="auto"><?= \App\Services\ContentEditorService::renderInlineContent((string) $update['body'], $attachments, $baseUrl) ?></div>
                            <?php if ($isOwner && !$paused && in_array($issue['status'], ['open', 'in_progress', 'awaiting_confirmation'], true)) : ?>
                                <div class="diagnostic-updates__actions">
                                    <details><summary class="text-action">تعديل التحديث</summary>
                                        <form method="post" action="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>/diagnostic-updates/<?= (int) $update['id'] ?>/edit" class="issue-form" enctype="multipart/form-data">
                                            <?= $csrf() ?><?php
                                            $editorFieldName = 'body'; $editorLabel = 'تعديل تحديث التشخيص'; $editorPlaceholder = 'حدّث القياسات أو نتيجة التجربة...';
                                            $editorValue = (string) $update['body']; $editorMaxLength = 5000; $editorRows = 3; $editorRequired = true;
                                            require __DIR__ . '/../partials/content-editor.php';
                                            ?>
                                            <button class="btn btn--secondary" type="submit">حفظ التحديث</button>
                                        </form>
                                    </details>
                                    <details><summary class="text-action">حذف التحديث</summary>
                                        <form method="post" action="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>/diagnostic-updates/<?= (int) $update['id'] ?>/delete">
                                            <?= $csrf() ?><button class="text-action text-action--danger" type="submit">تأكيد الحذف</button>
                                        </form>
                                    </details>
                                </div>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>
            <?php if ($isOwner && in_array($issue['status'], ['open', 'in_progress', 'awaiting_confirmation'], true)) : ?>
                <form method="post" action="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>/diagnostic-updates" class="issue-form" enctype="multipart/form-data">
                    <?= $csrf() ?>
                    <?php
                    $editorFieldName = 'body';
                    $editorLabel = 'إضافة تجربة أو قياس جديد';
                    $editorPlaceholder = 'اكتب القياس الجديد أو التغيير الذي ظهر بعد آخر تجربة...';
                    $editorValue = '';
                    $editorMaxLength = 5000;
                    $editorRows = 3;
                    $editorRequired = true;
                    require __DIR__ . '/../partials/content-editor.php';
                    ?>
                    <button class="btn btn--secondary" type="submit">إضافة تحديث التشخيص</button>
                </form>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <?php if ($isHelpRequest && $issue['latest_result_id'] !== null) : ?>
        <section class="card issue-result">
            <h2>النتيجة النهائية</h2>
            <span class="issue-result__status"><?= $e(match ($issue['latest_result_review']) { 'pending' => 'بانتظار مراجعة الإدارة', 'approved' => 'تم اعتماد النتيجة', 'rejected' => 'لم يتم اعتماد النتيجة', default => 'نتيجة مسجلة' }) ?></span>
            <p><strong>تم الإصلاح؟</strong> <?= (int) $issue['latest_was_repaired'] === 1 ? 'نعم' : 'لا' ?></p>
            <p><strong>السبب النهائي:</strong><br><?= nl2br($e((string) $issue['latest_final_cause'])) ?></p>
            <?php if ($issue['latest_repair_action']) : ?><p><strong>إجراء الإصلاح:</strong><br><?= nl2br($e((string) $issue['latest_repair_action'])) ?></p><?php endif; ?>
            <?php if ($currentUser && in_array($currentUser['role'] ?? '', ['admin', 'moderator'], true) && $issue['latest_result_review'] === 'pending') : ?>
                <form method="post" action="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>/review-result" class="issue-form">
                    <?= $csrf() ?><input type="hidden" name="result_id" value="<?= (int) $issue['latest_result_id'] ?>">
                    <div class="issue-result__actions">
                        <button class="btn btn--primary" name="decision" value="approve" type="submit"><?= (int) $issue['latest_was_repaired'] === 1 ? 'اعتماد النتيجة (+5 سمعة)' : 'اعتماد النتيجة' ?></button>
                        <button class="btn btn--secondary" name="decision" value="reject" type="submit">رفض النتيجة</button>
                    </div>
                </form>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <?php if ($isHelpRequest && $issue['accepted_reply_id']) : ?>
        <?php foreach ($replies as $reply) : if ((int) $reply['id'] !== (int) $issue['accepted_reply_id']) continue; ?>
            <section class="card accepted-solution">
                <div class="accepted-solution__heading"><span class="accepted-check">✓</span><strong>الحل المعتمد</strong></div>
                    <?php if ($isHelpRequest && !empty($reply['outcome_status'])) : ?>
                        <span class="reply-outcome reply-outcome--<?= $e($reply['outcome_status']) ?>"><?= ['error_found' => 'يوجد خطأ', 'not_solved' => 'لم ينجح', 'solution_worked' => 'نجح الحل', 'not_tested' => 'لم تتم التجربة'][$reply['outcome_status']] ?? 'لم تتم التجربة' ?></span>
                    <?php endif; ?>
                <div class="accepted-solution__body"><?= \App\Services\ContentEditorService::renderInlineContent((string) $reply['body'], $attachments, $baseUrl) ?></div>
                <span class="muted"><?= $e($reply['display_name']) ?> · <?= $e($reply['created_at']) ?></span><?php if ((int) ($issue['accepted_reply_user_id'] ?? 0) === (int) ($currentUser['id'] ?? 0) && (int) ($issue['accepted_solution_points'] ?? 0) === 1) : ?><strong class="accepted-solution__reward">حصلت على نقطة واحدة لاعتماد إجابتك</strong><?php endif; ?>
            </section>
        <?php endforeach; ?>
    <?php endif; ?>

    <?php if ($isHelpRequest && $isOwner && !$paused && !empty($issue['accepted_reply_id']) && !in_array($issue['status'], ['resolved', 'closed_unresolved'], true)) : ?>
        <section class="card repair-confirmation">
            <h2>هل الإصلاح نجح فعلًا؟</h2>
            <p class="muted">لن يظهر الطلب كـ «تم الحل» ولن تُحتسب مكافأة نجاح الحل إلا بعد تسجيل «نجح الحل» على الرد المعتمد ثم تأكيدك النهائي.</p>
            <?php if ($acceptedReplyOutcome === 'solution_worked') : ?>
            <form method="post" action="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>/confirm-repair" class="issue-form">
                <?= $csrf() ?>
                <label class="field"><span class="field__label">السبب النهائي للعطل</span><textarea class="field__input" name="final_cause" minlength="10" maxlength="5000" rows="3" required></textarea></label>
                <label class="field"><span class="field__label">إجراء الإصلاح الذي نجح</span><textarea class="field__input" name="repair_action" minlength="5" maxlength="5000" rows="3" required></textarea></label>
                <button class="btn btn--primary" type="submit">تأكيد نجاح الإصلاح</button>
            </form>
            <?php else : ?><p class="muted">سجّل نتيجة التجربة على الرد المعتمد أولًا. خيار «نجح الحل» متاح لصاحب المنشور فقط.</p><?php endif; ?>
            <details class="repair-confirmation__reject">
                <summary>الإصلاح لم ينجح</summary>
                <form method="post" action="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>/reject-repair" class="issue-form">
                    <?= $csrf() ?>
                    <label class="field"><span class="field__label">إيه اللي لسه حاصل؟ (اختياري)</span><textarea class="field__input" name="reason" maxlength="2000" rows="2"></textarea></label>
                    <button class="btn btn--secondary" type="submit">الرجوع للتشخيص</button>
                </form>
            </details>
        </section>
    <?php endif; ?>

    <section class="discussion <?= $isHelpRequest ? 'discussion--help' : 'discussion--knowledge' ?>" id="discussion">
        <div class="discussion__head">
            <div><h2><?= $isHelpRequest ? 'النقاش الفني والحلول' : 'التعليقات' ?></h2><p class="muted"><?= (int) $issue['reply_count'] ?> <?= $isHelpRequest ? 'مشاركة فنية' : 'تعليقًا' ?></p></div>
            <?php if ($isHelpRequest) : ?><details class="sort-menu">
                <summary aria-label="ترتيب المشاركات" title="ترتيب المشاركات">☷ <span>ترتيب</span></summary>
                <div class="sort-menu__options">
                    <?php foreach (['relevant' => 'الأكثر صلة', 'experts' => 'الخبراء أولًا', 'reputation' => 'أعلى سمعة', 'helpful' => 'الأكثر إفادة', 'newest' => 'الأحدث أولًا'] as $key => $label) : ?>
                        <a class="<?= $sort === $key ? 'is-active' : '' ?>" href="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>?sort=<?= $e($key) ?>#discussion"><?= $e($label) ?></a>
                    <?php endforeach; ?>
                </div>
            </details><?php endif; ?>
        </div>

        <?php if (!$replies) : ?>
            <div class="card empty-state"><h3><?= $isHelpRequest ? 'لسه مفيش ردود فنية' : 'لسه مفيش تعليقات' ?></h3><p class="empty-state__text"><?= $isHelpRequest ? 'كن أول من يشارك بقياس أو اختبار يساعد في التشخيص.' : 'ابدأ نقاشًا مفيدًا حول المعلومة المنشورة.' ?></p></div>
        <?php else : ?>
            <?php foreach ($topLevelReplies as $reply) : ?>
                <article id="reply-<?= (int) $reply['id'] ?>" class="card reply-card <?= $isHelpRequest ? 'reply-card--help' : 'reply-card--knowledge' ?> <?= (int) $reply['id'] === (int) $issue['accepted_reply_id'] ? 'reply-card--accepted' : '' ?>">
                    <?php if (!empty($reply['deleted_at'])) : ?>
                        <header class="reply-card__head">
                            <div class="reply-card__identity">
                                <strong>تعليق محذوف</strong>
                                <span class="muted">تم الاحتفاظ بالردود المرتبطة به للحفاظ على سياق النقاش.</span>
                            </div>
                        </header>
    <?php if ($isHelpRequest && $isOwner && !$paused && in_array($issue['status'], ['open', 'in_progress', 'awaiting_confirmation'], true)) : ?>
                        <form class="reply-outcome-form" method="post" action="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>/replies/<?= (int) $reply['id'] ?>/outcome">
                            <?= $csrf() ?>
                            <label class="sr-only" for="reply-outcome-<?= (int) $reply['id'] ?>">نتيجة تجربة الرد</label>
                            <select id="reply-outcome-<?= (int) $reply['id'] ?>" name="outcome_status">
                                <option value="not_tested" <?= ($reply['outcome_status'] ?? 'not_tested') === 'not_tested' ? 'selected' : '' ?>>لم تتم التجربة</option>
                                <option value="error_found" <?= ($reply['outcome_status'] ?? '') === 'error_found' ? 'selected' : '' ?>>يوجد خطأ</option>
                                <option value="not_solved" <?= ($reply['outcome_status'] ?? '') === 'not_solved' ? 'selected' : '' ?>>لم ينجح</option>
                                <option value="solution_worked" <?= ($reply['outcome_status'] ?? '') === 'solution_worked' ? 'selected' : '' ?> <?= (int) ($issue['accepted_reply_id'] ?? 0) === (int) $reply['id'] ? '' : 'disabled' ?>>نجح الحل</option>
                            </select>
                            <button class="btn btn--secondary" type="submit">حفظ نتيجة التجربة</button>
                        </form>
                    <?php endif; ?>
                    <div class="reply-card__body"><p class="muted">نص التعليق الأصلي لم يعد معروضًا.</p></div>
                    <?php else : ?>
                    <header class="reply-card__head">
                        <a href="<?= $e($baseUrl) ?>/profile/<?= $e(rawurlencode((string) $reply['username'])) ?>"><img class="avatar avatar-image" src="<?= $e($baseUrl . (!empty($reply['avatar_path']) ? '/avatar/' . (int) $reply['user_id'] : '/assets/avatars/' . rawurlencode((string) ($reply['avatar_key'] ?? 'technician-blue')) . '.svg')) ?>" alt="" width="40" height="40" loading="lazy"></a>
                        <div class="reply-card__identity"><strong><a href="<?= $e($baseUrl) ?>/profile/<?= $e(rawurlencode((string) $reply['username'])) ?>"><?= $e($reply['display_name']) ?></a></strong><span class="muted"><?= $isHelpRequest ? $e($specializations[$reply['specialization'] ?? ''] ?? 'فني هاردوير') . ' · السمعة ' . (int) $reply['reputation_points'] . ' نقطة · ' : '' ?><?= $e($reply['created_at']) ?></span></div>
                        <?php if (in_array($reply['role'], ['admin', 'moderator'], true)) : ?><span class="badge">خبير معتمد</span><?php endif; ?>
                    </header>
                    <div class="reply-card__body" dir="auto"><?= \App\Services\ContentEditorService::renderInlineContent((string) $reply['body'], $attachments, $baseUrl) ?></div>
                    <footer class="reply-card__actions">
                        <?php if ($isHelpRequest && !$paused) : ?><form method="post" action="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>/vote">
                            <?= $csrf() ?><input type="hidden" name="reply_id" value="<?= (int) $reply['id'] ?>">
                            <?php if ($isHelpRequest) : ?><button class="text-action" type="submit" <?= !$currentUser || (int) $currentUser['id'] === (int) $reply['user_id'] ? 'disabled title="سجّل الدخول لتقييم رد فني آخر"' : '' ?>>♡ مفيد (<?= (int) $reply['helpful_count'] ?>)</button><?php endif; ?>
                        </form>
<?php endif; ?>                        <?php if ($canAcceptSolution && (int) $reply['id'] !== (int) $issue['accepted_reply_id']) : ?>
                            <form method="post" action="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>/accept">
                                <?= $csrf() ?><input type="hidden" name="reply_id" value="<?= (int) $reply['id'] ?>">
                                <button class="text-action text-action--primary" type="submit">اعتماد الحل</button>
                            </form>
                        <?php elseif ((int) $reply['id'] === (int) $issue['accepted_reply_id']) : ?><span class="accepted-inline">✓ الحل المعتمد</span><?php endif; ?>
                        <?php if (!$paused && in_array($issue['status'], ['open', 'in_progress'], true) && (int) $currentUser['id'] === (int) $reply['user_id'] && (int) $reply['id'] !== (int) $issue['accepted_reply_id']) : ?>
                            <details class="reply-edit"><summary class="text-action">تعديل</summary>
                                <form method="post" action="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>/replies/<?= (int) $reply['id'] ?>/edit" class="issue-form" enctype="multipart/form-data">
                                    <?= $csrf() ?><?php
                                    $editorFieldName = 'body'; $editorLabel = 'تعديل التعليق'; $editorPlaceholder = 'اكتب تعليقك...';
                                    $editorValue = (string) $reply['body']; $editorMaxLength = 5000; $editorRows = 3; $editorRequired = true;
                                    require __DIR__ . '/../partials/content-editor.php';
                                    ?>
                                    <button class="btn btn--secondary" type="submit">حفظ التعديل</button>
                                </form>
                            </details>
                            <details class="reply-delete"><summary class="text-action">حذف</summary>
                                <form method="post" action="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>/replies/<?= (int) $reply['id'] ?>/delete">
                                    <?= $csrf() ?><button class="text-action text-action--danger" type="submit">تأكيد حذف التعليق</button>
                                </form>
                            </details>
                        <?php endif; ?>
                        <?php if ($canReply) : ?>
                            <details class="reply-to-comment"><summary class="text-action">رد على التعليق</summary>
                                <form method="post" action="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>/reply" class="issue-form" enctype="multipart/form-data">
                                    <?= $csrf() ?><input type="hidden" name="parent_reply_id" value="<?= (int) $reply['id'] ?>">
                                    <?php
                                    $editorFieldName = 'body'; $editorLabel = 'رد على التعليق'; $editorPlaceholder = 'اكتب ردك على تعليق الفني...';
                                    $editorValue = ''; $editorMaxLength = 5000; $editorRows = 2; $editorRequired = true; $editorCompact = true;
                                    require __DIR__ . '/../partials/content-editor.php';
                                    ?>
                                    <button class="btn btn--secondary" type="submit">نشر الرد</button>
                                </form>
                            </details>
                        <?php endif; ?>
                    </footer>

                    <?php endif; ?>
                    <?php if (!empty($childrenByParent[(int) $reply['id']])) : ?>
                        <div class="reply-card__children" aria-label="الردود على التعليق">
                            <?php foreach ($childrenByParent[(int) $reply['id']] as $child) : ?>
                                <article id="reply-<?= (int) $child['id'] ?>" class="reply-card reply-card--nested <?= !$isHelpRequest ? 'reply-card--knowledge' : 'reply-card--help' ?> <?= (int) $child['id'] === (int) $issue['accepted_reply_id'] ? 'reply-card--accepted' : '' ?>">
                                    <header class="reply-card__head">
                                        <a href="<?= $e($baseUrl) ?>/profile/<?= $e(rawurlencode((string) $child['username'])) ?>"><img class="avatar avatar-image" src="<?= $e($baseUrl . (!empty($child['avatar_path']) ? '/avatar/' . (int) $child['user_id'] : '/assets/avatars/' . rawurlencode((string) ($child['avatar_key'] ?? 'technician-blue')) . '.svg')) ?>" alt="" width="36" height="36" loading="lazy"></a>
                                        <div class="reply-card__identity"><strong><a href="<?= $e($baseUrl) ?>/profile/<?= $e(rawurlencode((string) $child['username'])) ?>"><?= $e($child['display_name']) ?></a></strong><span class="muted"><?= $e($child['created_at']) ?><?php if (!empty($child['parent_deleted_at'])) : ?> · رد على تعليق محذوف<?php elseif (!empty($child['parent_author_name'])) : ?> · رد على <?= $e($child['parent_author_name']) ?><?php endif; ?></span></div>
                                    </header>
                                    <?php if ($isHelpRequest && !empty($child['outcome_status'])) : ?>
                                        <span class="reply-outcome reply-outcome--<?= $e($child['outcome_status']) ?>"><?= ['error_found' => 'يوجد خطأ', 'not_solved' => 'لم ينجح', 'solution_worked' => 'نجح الحل', 'not_tested' => 'لم تتم التجربة'][$child['outcome_status']] ?? 'لم تتم التجربة' ?></span>
                                    <?php endif; ?>
                                    <div class="reply-card__body" dir="auto"><?= \App\Services\ContentEditorService::renderInlineContent((string) $child['body'], $attachments, $baseUrl) ?></div>
                                    <footer class="reply-card__actions">
                                        <?php if ($canAcceptSolution && (int) $child['id'] !== (int) $issue['accepted_reply_id']) : ?>
                                            <form method="post" action="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>/accept">
                                                <?= $csrf() ?><input type="hidden" name="reply_id" value="<?= (int) $child['id'] ?>">
                                                <button class="text-action text-action--primary" type="submit">اعتماد الحل</button>
                                            </form>
                                        <?php elseif ((int) $child['id'] === (int) $issue['accepted_reply_id']) : ?><span class="accepted-inline">✓ الحل المعتمد</span><?php endif; ?>
                                        <?php if (!$paused && in_array($issue['status'], ['open', 'in_progress'], true) && (int) $currentUser['id'] === (int) $child['user_id'] && (int) $child['id'] !== (int) $issue['accepted_reply_id']) : ?>
                                            <details class="reply-edit"><summary class="text-action">تعديل</summary>
                                                <form method="post" action="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>/replies/<?= (int) $child['id'] ?>/edit" class="issue-form" enctype="multipart/form-data">
                                                    <?= $csrf() ?><?php
                                                    $editorFieldName = 'body'; $editorLabel = 'تعديل التعليق'; $editorPlaceholder = 'اكتب تعليقك...';
                                                    $editorValue = (string) $child['body']; $editorMaxLength = 5000; $editorRows = 3; $editorRequired = true;
                                                    require __DIR__ . '/../partials/content-editor.php';
                                                    ?>
                                                    <button class="btn btn--secondary" type="submit">حفظ التعديل</button>
                                                </form>
                                            </details>
                                            <details class="reply-delete"><summary class="text-action">حذف</summary>
                                                <form method="post" action="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>/replies/<?= (int) $child['id'] ?>/delete">
                                                    <?= $csrf() ?><button class="text-action text-action--danger" type="submit">تأكيد حذف التعليق</button>
                                                </form>
                                            </details>
                                        <?php endif; ?>
                                    </footer>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>

        <?php if ($canReply) : ?>
            <form method="post" action="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>/reply" class="card issue-form reply-composer" enctype="multipart/form-data">
                <h3><?= $isHelpRequest ? 'شارك بمساعدة فنية' : 'أضف تعليقًا' ?></h3>
                <?= $csrf() ?>
                <?php
                $editorFieldName = 'body'; $editorLabel = $isHelpRequest ? 'الحل أو خطوات التشخيص' : 'تعليقك على المعلومة'; $editorPlaceholder = $isHelpRequest ? 'اكتب القياس، الاختبار، أو سبب العطل المحتمل...' : 'اكتب تعليقًا أو إضافة مفيدة حول المعلومة...';
                $editorValue = ''; $editorMaxLength = 5000; $editorRows = 2; $editorRequired = true; $editorCompact = true;
                require __DIR__ . '/../partials/content-editor.php';
                ?>

                <?php if ($isHelpRequest) : ?>
                    <label class="reply-needs-response"><input type="checkbox" name="requires_owner_response" value="1" checked><span><strong>يحتاج رد صاحب المنشور</strong><small>أزل العلامة إذا كانت مشاركتك معلومة لا تحتاج متابعة أو ردًا.</small></span></label>
                <?php endif; ?>
                <button class="btn btn--primary" type="submit">نشر الرد</button>
            </form>
        <?php elseif (!$currentUser && !$closed) : ?>
            <div class="card login-prompt"><p>سجّل الدخول للمشاركة في حل العطل.</p><a class="btn btn--primary" href="<?= $e($baseUrl) ?>/login">تسجيل الدخول</a></div>
        <?php elseif ($paused) : ?>
            <div class="card closed-note">المنشور متوقف مؤقتًا. أعد تنشيطه من قائمة الإجراءات لاستقبال ردود وتشخيصات جديدة.</div>
        <?php elseif ($awaitingConfirmation) : ?>
            <div class="card closed-note">الطلب بانتظار تأكيد صاحب الطلب لنجاح الإصلاح.</div>
        <?php else : ?>
            <div class="card closed-note"><?= $resolved ? 'تم إغلاق النقاش بعد تأكيد الإصلاح.' : 'تم إغلاق النقاش دون حل نهائي.' ?></div>
        <?php endif; ?>
    </section>


    <?php if ($isOwner) : ?>
        <details class="card content-delete" id="delete-post">
            <summary>حذف المنشور</summary>
            <p class="muted">سيختفي المنشور من الـ Feed ومن أرشيفك، لكن لن يتم حذف سجل الردود والنتائج نهائيًا حتى لا تتكسر المراجعات الفنية.</p>
            <form method="post" action="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>/delete">
                <?= $csrf() ?>
                <button class="btn btn--danger" type="submit">تأكيد إخفاء المنشور</button>
            </form>
        </details>
    <?php endif; ?>

    <?php if ($isHelpRequest && $isOwner && $closed && $issue['latest_result_review'] !== null && $issue['latest_result_review'] !== 'pending') : ?>
        <form method="post" action="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>/reopen" class="card reopen-issue">
            <?= $csrf() ?>
            <p class="muted">تمت مراجعة النتيجة السابقة. يمكنك فتح النقاش مجددًا لإضافة معلومات تشخيص جديدة.</p>
            <button class="btn btn--secondary" type="submit">إعادة فتح النقاش</button>
        </form>
    <?php endif; ?>

    <?php if ($isHelpRequest && $isOwner && !$paused && in_array($issue['status'], ['open', 'in_progress'], true)) : ?>
        <details class="card close-issue" id="close-issue">
            <summary>إنهاء النقاش وتقديم النتيجة</summary>
            <p class="muted">لو لم يتم إصلاح العطل، وثّق سبب التعثر ليستفيد الفنيون الآخرون. تأكيد نجاح الإصلاح متاح بعد اعتماد رد فني.</p>
            <form method="post" action="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>/close" class="issue-form">
                <?= $csrf() ?>
                <input type="hidden" name="was_repaired" value="0">
                <label class="field"><span class="field__label">سبب عدم الوصول للإصلاح</span><textarea class="field__input" name="final_cause" minlength="10" maxlength="5000" rows="3" required></textarea></label>
                <label class="field"><span class="field__label">أي رد ساعدك؟ (اختياري)</span><select class="field__input" name="helpful_reply_id"><option value="">لم يتم اختيار رد</option><?php foreach ($replies as $reply) : ?><option value="<?= (int) $reply['id'] ?>"><?= $e(mb_substr($reply['display_name'] . ': ' . $reply['body'], 0, 90)) ?></option><?php endforeach; ?></select></label>
                <button class="btn btn--primary" type="submit">تسجيل أن العطل لم يُحل</button>
            </form>
        </details>
    <?php endif; ?>
    <dialog class="image-viewer" data-image-viewer-dialog aria-label="عارض الصور">
        <div class="image-viewer__toolbar">
            <span data-image-viewer-counter>1 / 1</span>
            <div>
                <button type="button" class="btn btn--secondary" data-image-zoom-out aria-label="تصغير">−</button>
                <button type="button" class="btn btn--secondary" data-image-zoom-in aria-label="تكبير">+</button>
                <button type="button" class="btn btn--secondary" data-image-fullscreen>ملء الشاشة</button>
                <button type="button" class="btn btn--primary" data-image-viewer-close>إغلاق</button>
            </div>
        </div>
        <div class="image-viewer__viewport" data-image-viewer-viewport>
            <button type="button" class="image-viewer__nav image-viewer__nav--prev" data-image-prev aria-label="الصورة السابقة">‹</button>
            <img data-image-viewer-image alt="صورة فنية مكبرة" draggable="false">
            <button type="button" class="image-viewer__nav image-viewer__nav--next" data-image-next aria-label="الصورة التالية">›</button>
        </div>
    </dialog>
    <script src="<?= $e($baseUrl) ?>/js/image-viewer.js" defer></script>
</div>
