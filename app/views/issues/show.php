<?php
$issueIcon = static function (string $name): string {
    $paths = [
    'arrow-right' => "<path d=\"M19 12H5\"/><path d=\"m12 19-7-7 7-7\"/>",
    'ellipsis' => "<circle cx=\"5\" cy=\"12\" r=\"1\"/><circle cx=\"12\" cy=\"12\" r=\"1\"/><circle cx=\"19\" cy=\"12\" r=\"1\"/>",
    'copy' => "<rect x=\"8\" y=\"8\" width=\"13\" height=\"13\" rx=\"2\"/><path d=\"M16 8V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h3\"/>",
    'eye' => "<path d=\"M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z\"/><circle cx=\"12\" cy=\"12\" r=\"3\"/>",
    'heart' => "<path d=\"M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8l1.1 1.1L12 21l7.8-7.5 1.1-1.1a5.5 5.5 0 0 0-.1-7.8Z\"/>",
    'message' => "<path d=\"M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8A8.5 8.5 0 0 1 8.7 3.9a8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8v.5Z\"/>",
    'share' => "<circle cx=\"18\" cy=\"5\" r=\"3\"/><circle cx=\"6\" cy=\"12\" r=\"3\"/><circle cx=\"18\" cy=\"19\" r=\"3\"/><path d=\"m8.7 10.7 6.6-4.4M8.7 13.3l6.6 4.4\"/>",
    'bookmark' => "<path d=\"M6 4.8A1.8 1.8 0 0 1 7.8 3h8.4A1.8 1.8 0 0 1 18 4.8V21l-6-4-6 4V4.8Z\"/>",
    'user-plus' => "<path d=\"M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2\"/><circle cx=\"10\" cy=\"7\" r=\"4\"/><path d=\"M19 8v6M22 11h-6\"/>",
    'users' => "<path d=\"M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2\"/><circle cx=\"10\" cy=\"7\" r=\"4\"/><path d=\"M20 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8\"/>",
    'sort' => "<path d=\"M4 6h16M7 12h10m-7 6h4\"/>",
    'search' => "<circle cx=\"11\" cy=\"11\" r=\"7\"/><path d=\"m20 20-4-4\"/>",
    'x' => "<path d=\"m18 6-12 12M6 6l12 12\"/>",
    'send' => "<path d=\"m22 2-7 20-4-9-9-4Z\"/><path d=\"M22 2 11 13\"/>",
    'chevron-down' => "<path d=\"m6 9 6 6 6-6\"/>",
    'pin' => "<path d=\"m16 3 5 5-4 1-4 4-1 5-2-2-5 5\"/><path d=\"m8 8 8 8\"/>",
    'thumb-up' => "<path d=\"M7 10v12H4a2 2 0 0 1-2-2v-8a2 2 0 0 1 2-2h3Zm0 0 5-8a3 3 0 0 1 2 3l-1 5h6a3 3 0 0 1 3 3l-2 7a3 3 0 0 1-3 2H7\"/>",
    'check' => "<path d=\"m5 12 4 4L19 6\"/>",
    'check-circle' => "<circle cx=\"12\" cy=\"12\" r=\"9\"/><path d=\"m8 12 2.5 2.5L16 9\"/>",
    'history' => "<path d=\"M3 12a9 9 0 1 0 2.6-6.4L3 8\"/><path d=\"M3 3v5h5M12 7v5l3 2\"/>",
    'edit' => "<path d=\"M12 20h9\"/><path d=\"M16.5 3.5a2.1 2.1 0 0 1 3 3L8 18l-4 1 1-4Z\"/>",
    'trash' => "<path d=\"M3 6h18M8 6V4h8v2m3 0-1 14H6L5 6m4 4v6m6-6v6\"/>",
    'reply' => "<path d=\"m9 17-5-5 5-5\"/><path d=\"M4 12h10a6 6 0 0 1 6 6v1\"/>",
    'maximize' => "<path d=\"M8 3H5a2 2 0 0 0-2 2v3m13-5h3a2 2 0 0 1 2 2v3M3 16v3a2 2 0 0 0 2 2h3m13-5v3a2 2 0 0 1-2 2h-3\"/>",
    'zoom-in' => "<circle cx=\"11\" cy=\"11\" r=\"7\"/><path d=\"m20 20-4-4M11 8v6m-3-3h6\"/>",
    'zoom-out' => "<circle cx=\"11\" cy=\"11\" r=\"7\"/><path d=\"m20 20-4-4M8 11h6\"/>",
    'chevron-left' => "<path d=\"m15 18-6-6 6-6\"/>",
    'chevron-right' => "<path d=\"m9 18 6-6-6-6\"/>",
    'flag' => "<path d=\"M4 22V4\"/><path d=\"M4 4c5-4 11 4 16 0v12c-5 4-11-4-16 0\"/>",
    'check-circle' => "<circle cx=\"12\" cy=\"12\" r=\"9\"/><path d=\"m8 12 2.5 2.5L16 9\"/>",
    'file-edit' => "<path d=\"M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z\"/><path d=\"M14 2v6h6M8 15l5-5 3 3-5 5-3 1Z\"/>"
    ];
    return '<svg class="ui-icon" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . ($paths[$name] ?? '') . '</svg>';
};

$contentType = $issue['content_type'] ?? 'help_request';
$typeLabel = match ($contentType) { 'technical_post', 'discussion' => 'معلومة فنية', 'knowledge_share' => 'مشاركة معلومة', 'work_showcase' => 'من طاولتي', default => 'طلب مساعدة' };
$steps = json_decode((string) ($issue['steps_json'] ?? ''), true);
$steps = is_array($steps) ? array_values(array_filter($steps, static fn ($step): bool => is_string($step) && trim($step) !== '')) : [];
$deviceLabel = trim((string) ($issue['manufacturer_name'] ?? '') . ' ' . (string) ($issue['model_code'] ?? $issue['model_commercial_name'] ?? $issue['device_model'] ?? ''));
$resolved = $issue['status'] === 'resolved';
$archived = $issue['status'] === 'closed_unresolved';
$open = !$resolved && !$archived;
$canManagePin = $isOwner || in_array((string) ($currentUser['role'] ?? ''), ['admin', 'moderator'], true);
$statusLabel = $resolved ? 'تم الحل' : ($archived ? 'مغلق' : (($issue['status'] ?? '') === 'in_progress' || ($issue['status'] ?? '') === 'awaiting_confirmation' ? 'قيد المتابعة' : 'نشط'));
$visibleAttachments = array_values(array_filter($attachments, static fn (array $file): bool => (int) ($file['is_inline'] ?? 0) !== 1));
$issueAvatarSrc = !empty($issue['author_avatar_path']) ? '/avatar/' . (int) $issue['user_id'] : '/assets/avatars/' . rawurlencode((string) ($issue['author_avatar_key'] ?? 'technician-blue')) . '.svg';
$acceptedReply = null;
foreach ($replies as $reply) {
    if ((int) $reply['id'] === (int) ($issue['accepted_reply_id'] ?? 0)) { $acceptedReply = $reply; break; }
}
?>
<div class="page-head issue-page-head">
    <a class="issue-icon-button issue-back" href="<?= $e($baseUrl) ?>/feed" aria-label="العودة للمنشورات" title="العودة للمنشورات"><?= $issueIcon('arrow-right') ?></a>
    <span class="issue-state <?= $resolved ? 'issue-state--resolved' : ($archived ? 'issue-state--closed' : '') ?>" data-issue-state><?= $e($statusLabel) ?></span>
</div>

<div class="container issue-layout"><main class="issue-page">
    <section class="card issue-original">
        <div class="issue-original__topline">
            <h1 class="issue-original__title"><?= $e((string) $issue['title']) ?></h1>
            <details class="issue-menu">
                <summary class="issue-icon-button" aria-label="خيارات المنشور" title="خيارات المنشور"><?= $issueIcon('ellipsis') ?></summary>
                <div class="issue-menu__items">
                    <?php if ($isOwner) : ?>
                        <a href="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>/edit"><?= $issueIcon('edit') ?><span>تعديل المنشور</span></a>
                        <?php if ($open) : ?><button type="button" data-open-dialog="close-issue-dialog"><?= $issueIcon('check-circle') ?><span>إنهاء النقاش</span></button><?php elseif ($resolved) : ?><button type="button" data-open-dialog="reopen-issue-dialog"><?= $issueIcon('history') ?><span>إعادة فتح المشكلة</span></button><?php endif; ?>
                        <button type="button" class="is-danger" data-open-dialog="delete-issue-dialog"><?= $issueIcon('trash') ?><span>حذف المنشور</span></button>
                    <?php else : ?>
                        <button type="button" data-copy-issue-link><?= $issueIcon('copy') ?><span>نسخ رابط المنشور</span></button>
                        <button type="button" data-open-dialog="report-issue-dialog"><?= $issueIcon('flag') ?><span>الإبلاغ عن المنشور</span></button>
                    <?php endif; ?>
                </div>
            </details>
        </div>
        <div class="issue-post-id" dir="ltr">
            <span>Post ID #<?= (int) $issue['id'] ?></span>
            <button type="button" class="issue-icon-button" data-copy-post-id="<?= (int) $issue['id'] ?>" aria-label="نسخ رقم المنشور" title="نسخ رقم المنشور"><?= $issueIcon('copy') ?></button>
        </div>
        <div class="issue-original__author">
            <a href="<?= $e($baseUrl) ?>/profile/<?= $e(rawurlencode((string) $issue['username'])) ?>">
                <img class="avatar avatar-image" src="<?= $e($baseUrl . $issueAvatarSrc) ?>" alt="" width="42" height="42">
            </a>
            <div class="issue-original__identity">
                <strong><?= $e($issue['author_name']) ?></strong>
                <span class="muted"><?= $e($typeLabel) ?> · <?= $e($issue['created_at']) ?></span>
            </div>
            <?php if (in_array($issue['author_role'], ['admin', 'moderator'], true)) : ?><span class="badge">إشراف المنصة</span><?php endif; ?>
        </div>
        <div class="issue-tags">
            <span class="tag"><?= $e($typeLabel) ?></span>
            <?php if ($deviceLabel !== '') : ?><span class="tag tech"><?= $e($deviceLabel) ?></span><?php endif; ?>
            <?php if (!empty($issue['category'])) : ?><span class="tag"><?= $e((string) $issue['category']) ?></span><?php endif; ?>
        </div>
        <?php if (($issue['details_mode'] ?? 'text') === 'audio' && !empty($issue['audio_path'])) : ?>
            <div class="issue-audio">
                <audio controls preload="none" src="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>/audio"></audio>
            </div>
        <?php elseif (!empty($issue['description'])) : ?>
            <div class="issue-description" dir="auto"><?= \App\Services\ContentEditorService::renderInlineContent((string) $issue['description'], $attachments, $baseUrl) ?></div>
        <?php endif; ?>
        <?php if ($steps) : ?>
            <section class="issue-tested-steps">
                <h2>الفحوصات</h2>
                <ol><?php foreach ($steps as $step) : ?><li><span><?= $e($step) ?></span></li><?php endforeach; ?></ol>
            </section>
        <?php endif; ?>
        <?php if (!empty($issue['measurements'])) : ?>
            <div class="issue-measurements"><strong>القياسات</strong><p dir="auto"><?= nl2br($e((string) $issue['measurements'])) ?></p></div>
        <?php endif; ?>
        <?php /* Gallery excludes inline body media, which is rendered in place above. */ ?>
        <?php if ($visibleAttachments) : ?>
            <section class="issue-attachments">
                <h2>المرفقات</h2>
                <div class="issue-attachments__grid" data-image-gallery="issue-<?= (int) $issue['id'] ?>">
                    <?php foreach ($visibleAttachments as $file) : $attachmentUrl = $baseUrl . '/attachments/' . (int) $file['id']; $mimeType = (string) $file['mime_type']; ?>
                        <?php if (str_starts_with($mimeType, 'image/')) : ?>
                            <a href="<?= $e($attachmentUrl) ?>" class="attachment-image-link" data-image-viewer data-image-gallery-item data-image-src="<?= $e($attachmentUrl) ?>" aria-label="فتح الصورة"><img src="<?= $e($attachmentUrl) ?>" alt="مرفق فني" loading="lazy"></a>
                        <?php elseif ($mimeType === 'application/pdf') : ?>
                            <a class="issue-attachment-file" href="<?= $e($attachmentUrl) ?>" target="_blank" rel="noopener">عرض ملف PDF</a>
                        <?php else : ?>
                            <a class="issue-attachment-file" href="<?= $e($attachmentUrl) ?>" target="_blank" rel="noopener">فتح المرفق</a>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
    </section>

    <section class="card issue-engagement" aria-label="إحصائيات وتفاعلات المنشور">
        <div class="issue-engagement__stats">
            <div role="group" aria-label="مشاهدة"><span class="issue-stat__icon"><?= $issueIcon('eye') ?></span><strong data-engagement-views><?= (int) $engagement['views_count'] ?></strong><span class="sr-only">مشاهدة</span></div>
            <div role="group" aria-label="إعجاب"><span class="issue-stat__icon"><?= $issueIcon('heart') ?></span><strong data-engagement-likes><?= (int) $engagement['likes_count'] ?></strong><span class="sr-only">إعجاب</span></div>
            <div role="group" aria-label="تعليق"><span class="issue-stat__icon"><?= $issueIcon('message') ?></span><strong data-engagement-comments><?= (int) $engagement['comments_count'] ?></strong><span class="sr-only">تعليق</span></div>
            <div role="group" aria-label="رد"><span class="issue-stat__icon"><?= $issueIcon('reply') ?></span><strong data-engagement-replies><?= (int) $engagement['replies_count'] ?></strong><span class="sr-only">رد</span></div>
        </div>
        <div class="issue-engagement__actions">
            <?php if (!$isOwner) : ?>
                <form method="post" class="issue-engagement__form" data-engagement-action="like" action="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>/like">
                    <?= $csrf() ?>
                    <button type="submit" class="issue-icon-button <?= !empty($engagement['liked_by_viewer']) ? 'is-active' : '' ?>" aria-label="<?= !empty($engagement['liked_by_viewer']) ? 'إلغاء الإعجاب' : 'إعجاب' ?>" title="<?= !empty($engagement['liked_by_viewer']) ? 'إلغاء الإعجاب' : 'إعجاب' ?>" aria-pressed="<?= !empty($engagement['liked_by_viewer']) ? 'true' : 'false' ?>"><?= $issueIcon('heart') ?></button>
                </form>
            <?php endif; ?>
            <a class="issue-icon-button" href="#discussion" aria-label="إضافة تعليق" title="إضافة تعليق"><?= $issueIcon('message') ?></a>
            <button type="button" class="issue-icon-button" data-copy-issue-link aria-label="مشاركة رابط المنشور" title="مشاركة رابط المنشور"><?= $issueIcon('share') ?></button>
            <form method="post" class="issue-engagement__form" data-engagement-action="bookmark" action="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>/bookmark">
                <?= $csrf() ?>
                <button type="submit" class="issue-icon-button <?= !empty($engagement['bookmarked_by_viewer']) ? 'is-active' : '' ?>" aria-label="<?= !empty($engagement['bookmarked_by_viewer']) ? 'إزالة من المحفوظات' : 'حفظ' ?>" title="<?= !empty($engagement['bookmarked_by_viewer']) ? 'إزالة من المحفوظات' : 'حفظ' ?>" aria-pressed="<?= !empty($engagement['bookmarked_by_viewer']) ? 'true' : 'false' ?>"><?= $issueIcon('bookmark') ?></button>
            </form>
            <?php if (!$isOwner) : ?>
                <form method="post" class="issue-engagement__form" data-engagement-action="follow" action="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>/follow">
                    <?= $csrf() ?>
                    <button type="submit" class="issue-icon-button <?= !empty($engagement['followed_by_viewer']) ? 'is-active' : '' ?>" aria-label="<?= !empty($engagement['followed_by_viewer']) ? 'إلغاء المتابعة' : 'متابعة المنشور' ?>" title="<?= !empty($engagement['followed_by_viewer']) ? 'إلغاء المتابعة' : 'متابعة المنشور' ?>" aria-pressed="<?= !empty($engagement['followed_by_viewer']) ? 'true' : 'false' ?>"><?= $issueIcon('user-plus') ?></button>
                </form>
            <?php else : ?>
                <span class="issue-engagement__auto-follow">أنت تتابع منشورك تلقائيًا</span>
            <?php endif; ?>
            <span class="issue-engagement__feedback" data-engagement-feedback role="status" aria-live="polite"></span>
            <span class="issue-action-feedback" data-copy-feedback role="status" aria-live="polite"></span>
        </div>
    </section>

    <?php if ($acceptedReply !== null) : ?>
        <section class="card accepted-solution">
            <div class="accepted-solution__heading"><span class="accepted-check">✓</span><strong data-accepted-summary><?= $resolved ? 'الحل المعتمد' : 'إجابة معتمدة سابقًا' ?></strong></div>
            <div class="accepted-solution__body" dir="auto"><?= \App\Services\ContentEditorService::renderInlineContent((string) $acceptedReply['body'], $attachments, $baseUrl) ?></div>
            <span class="muted"><?= $e($acceptedReply['display_name']) ?> · <?= $e($acceptedReply['created_at']) ?></span>
        </section>
    <?php elseif ((int) ($issue['latest_was_repaired'] ?? 0) === 1 && !empty($issue['latest_final_cause'])) : ?>
        <section class="card accepted-solution">
            <div class="accepted-solution__heading"><span class="accepted-check">✓</span><strong>الحل</strong></div>
            <div class="accepted-solution__body" dir="auto"><?= nl2br($e((string) $issue['latest_final_cause'])) ?></div>
        </section>
    <?php endif; ?>

    <section class="discussion" id="discussion">
        <div class="discussion__head">
            <div><h2>التعليقات</h2><p class="muted"><?= (int) $issue['reply_count'] ?> تعليق</p></div>
            <details class="sort-menu">
                <summary class="issue-icon-button" aria-label="ترتيب التعليقات" title="ترتيب التعليقات"><?= $issueIcon('sort') ?></summary>
                <div class="sort-menu__options">
                    <?php foreach (['newest' => 'الأحدث أولًا', 'oldest' => 'الأقدم أولًا', 'most_liked' => 'الأكثر إعجابًا', 'best_answers' => 'أفضل الإجابات أولًا'] as $key => $label) : ?>
                        <a class="<?= $sort === $key ? 'is-active' : '' ?>" href="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>?sort=<?= $e($key) ?>&q=<?= rawurlencode((string) $search) ?>#discussion"><?= $e($label) ?></a>
                    <?php endforeach; ?>
                </div>
            </details>
        </div>
        <div class="discussion-status-update" data-live-status-update hidden></div>
        <button type="button" class="discussion-new-indicator issue-icon-button" data-new-discussion aria-label="تعليقات جديدة" title="تعليقات جديدة" hidden><?= $issueIcon('message') ?></button>
        <form method="get" action="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>#discussion" class="discussion-search">
            <input type="hidden" name="sort" value="<?= $e($sort) ?>">
            <label class="sr-only" for="discussion-search-input">ابحث في التعليقات والردود</label>
            <input id="discussion-search-input" type="search" name="q" maxlength="100" value="<?= $e((string) $search) ?>" placeholder="ابحث في التعليقات أو باسم العضو...">
            <?php if ($search !== '') : ?><a class="issue-icon-button" href="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>#discussion" aria-label="مسح البحث" title="مسح البحث"><?= $issueIcon('x') ?></a><?php endif; ?>
            <button type="submit" class="issue-icon-button" aria-label="بحث" title="بحث"><?= $issueIcon('search') ?></button>
        </form>

        <div id="discussion-feed" class="discussion-feed"
             data-endpoint="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>/discussion-page"
             data-next-offset="<?= (int) $nextReplyOffset ?>"
             data-has-more="<?= $hasMoreReplies ? '1' : '0' ?>"
             data-sort="<?= $e($sort) ?>"
             data-search="<?= $e((string) $search) ?>"
             data-comment-start="<?= count(array_filter($replies, static fn (array $item): bool => empty($item['parent_reply_id']))) ?>"
             data-after-id="<?= (int) $lastReplyId ?>"
             data-current-status="<?= $e((string) $issue['status']) ?>">
            <?php if (!$replies) : ?>
                <div class="card empty-state" data-discussion-empty><p class="empty-state__text">لسه مفيش تعليقات. ابدأ النقاش.</p></div>
            <?php else : ?>
                <?php $commentNumber = 0; foreach ($replies as $reply) : ?>
                    <?php require __DIR__ . '/reply-card.php'; ?>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <div class="discussion-feed__loading" data-discussion-loading hidden>جارٍ تحميل التعليقات...</div>
        <div class="discussion-feed__sentinel" data-discussion-sentinel aria-hidden="true"></div>
        <button type="button" class="issue-icon-button discussion-feed__load-more" data-load-more aria-label="تحميل المزيد من التعليقات" title="تحميل المزيد من التعليقات" <?= $hasMoreReplies ? '' : 'hidden' ?>><?= $issueIcon('chevron-down') ?></button>

        <form method="post" action="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>/reply" class="card issue-form reply-composer" enctype="multipart/form-data">
            <h3>اكتب تعليقك</h3>
            <?= $csrf() ?>
            <?php $editorFieldName = 'body'; $editorLabel = 'التعليق'; $editorPlaceholder = 'اكتب تعليقك أو اذكر فنيًا باستخدام @username...'; $editorValue = ''; $editorMaxLength = 5000; $editorRows = 2; $editorRequired = true; $editorCompact = true; $editorMaxFiles = 1; require __DIR__ . '/../partials/content-editor.php'; ?>
            <button class="issue-icon-button issue-icon-button--primary" type="submit" aria-label="نشر التعليق" title="نشر التعليق"><?= $issueIcon('send') ?></button>
        </form>
    </section>

    <?php if ($isOwner) : ?>
        <dialog class="issue-action-dialog" id="close-issue-dialog" data-issue-dialog>
            <form method="post" action="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>/close" class="issue-action-dialog__form" data-closure-form>
                <?= $csrf() ?>
                <header><h2>إنهاء النقاش</h2><button type="button" class="issue-icon-button issue-dialog-close" data-close-dialog aria-label="إغلاق" title="إغلاق"><?= $issueIcon('x') ?></button></header>
                <fieldset class="issue-outcome-options">
                    <legend>نتيجة الإصلاح</legend>
                    <label><input type="radio" name="outcome" value="success" required> نجح الإصلاح</label>
                    <label><input type="radio" name="outcome" value="failure" required> فشل الإصلاح</label>
                </fieldset>
                <label class="field">
                    <span class="field__label" data-outcome-label>اكتب الحل أو سبب تعثر الإصلاح</span>
                    <textarea class="field__input" name="outcome_text" rows="4" maxlength="5000" required data-outcome-text></textarea>
                </label>
                <button class="issue-icon-button issue-icon-button--primary" type="submit" aria-label="تأكيد النتيجة" title="تأكيد النتيجة"><?= $issueIcon('check-circle') ?></button>
            </form>
        </dialog>
        <dialog class="issue-action-dialog" id="reopen-issue-dialog" data-issue-dialog>
            <form method="post" action="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>/reopen" class="issue-action-dialog__form">
                <?= $csrf() ?>
                <header><h2>إعادة فتح المشكلة</h2><button type="button" class="issue-icon-button issue-dialog-close" data-close-dialog aria-label="إغلاق" title="إغلاق"><?= $issueIcon('x') ?></button></header>
                <p class="muted">ستعود الحالة إلى «قيد المتابعة»، وسيظل الحل السابق محفوظًا في سجل المنشور.</p>
                <label class="field"><span class="field__label">سبب إعادة الفتح (اختياري)</span><textarea class="field__input" name="reason" rows="3" maxlength="1000"></textarea></label>
                <div class="issue-dialog-actions"><button type="button" class="issue-icon-button" data-close-dialog aria-label="إلغاء" title="إلغاء"><?= $issueIcon('x') ?></button><button type="submit" class="issue-icon-button issue-icon-button--primary" aria-label="إعادة الفتح" title="إعادة الفتح"><?= $issueIcon('history') ?></button></div>
            </form>
        </dialog>
        <dialog class="issue-action-dialog" id="delete-issue-dialog" data-issue-dialog>
            <form method="post" action="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>/delete" class="issue-action-dialog__form">
                <?= $csrf() ?>
                <header><h2>حذف المنشور</h2><button type="button" class="issue-icon-button issue-dialog-close" data-close-dialog aria-label="إغلاق" title="إغلاق"><?= $issueIcon('x') ?></button></header>
                <p>سيتم إخفاء المنشور مع الاحتفاظ بسجل التعليقات والحلول والمرفقات.</p>
                <div class="issue-dialog-actions"><button type="button" class="issue-icon-button" data-close-dialog aria-label="إلغاء" title="إلغاء"><?= $issueIcon('x') ?></button><button type="submit" class="issue-icon-button issue-icon-button--danger" aria-label="تأكيد الحذف" title="تأكيد الحذف"><?= $issueIcon('trash') ?></button></div>
            </form>
        </dialog>
    <?php else : ?>
        <dialog class="issue-action-dialog" id="report-issue-dialog" data-issue-dialog>
            <form method="post" action="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>/report" class="issue-action-dialog__form">
                <?= $csrf() ?>
                <header><h2>الإبلاغ عن المنشور</h2><button type="button" class="issue-icon-button issue-dialog-close" data-close-dialog aria-label="إغلاق" title="إغلاق"><?= $issueIcon('x') ?></button></header>
                <label class="field"><span class="field__label">سبب البلاغ</span><textarea class="field__input" name="reason" rows="4" minlength="5" maxlength="1000" required></textarea></label>
                <button type="submit" class="issue-icon-button issue-icon-button--primary" aria-label="إرسال البلاغ" title="إرسال البلاغ"><?= $issueIcon('send') ?></button>
            </form>
        </dialog>
    <?php endif; ?>

    <dialog class="image-viewer" data-image-viewer-dialog aria-label="عارض الصور">
        <div class="image-viewer__toolbar">
            <span data-image-viewer-counter>1 / 1</span>
            <div>
                <button type="button" class="issue-icon-button" data-image-zoom-out aria-label="تصغير" title="تصغير"><?= $issueIcon('zoom-out') ?></button>
                <button type="button" class="issue-icon-button" data-image-zoom-in aria-label="تكبير" title="تكبير"><?= $issueIcon('zoom-in') ?></button>
                <button type="button" class="issue-icon-button" data-image-fullscreen aria-label="ملء الشاشة" title="ملء الشاشة"><?= $issueIcon('maximize') ?></button>
                <button type="button" class="issue-icon-button" data-image-viewer-close aria-label="إغلاق" title="إغلاق"><?= $issueIcon('x') ?></button>
            </div>
        </div>
        <div class="image-viewer__viewport" data-image-viewer-viewport>
            <button type="button" class="image-viewer__nav image-viewer__nav--prev" data-image-prev aria-label="الصورة السابقة" title="الصورة السابقة"><?= $issueIcon('chevron-left') ?></button>
            <img data-image-viewer-image alt="صورة فنية مكبرة" draggable="false">
            <button type="button" class="image-viewer__nav image-viewer__nav--next" data-image-next aria-label="الصورة التالية" title="الصورة التالية"><?= $issueIcon('chevron-right') ?></button>
        </div>
    </dialog>
    <script src="<?= $e($baseUrl) ?>/js/image-viewer.js" defer></script>
    <script src="<?= $e($baseUrl) ?>/js/issue-discussion.js" defer></script>
    </main>
    <aside class="issue-sidebar" aria-label="معلومات إضافية عن المنشور">
        <section class="card issue-sidebar__card">
            <h2>صاحب المنشور</h2>
            <a class="issue-sidebar__author" href="<?= $e($baseUrl) ?>/profile/<?= $e(rawurlencode((string) $issue['username'])) ?>">
                <img class="avatar avatar-image" src="<?= $e($baseUrl . $issueAvatarSrc) ?>" alt="" width="42" height="42" loading="lazy">
                <span><strong><?= $e($issue['author_name']) ?></strong><small>@<?= $e($issue['username']) ?></small></span>
            </a>
        </section>
        <section class="card issue-sidebar__card">
            <h2>ملخص المنشور</h2>
            <dl class="issue-sidebar__facts">
                <div><dt>الحالة</dt><dd data-issue-status-summary><?= $e($statusLabel) ?></dd></div>
                <div><dt>التعليقات</dt><dd><?= (int) ($issue['reply_count'] ?? 0) ?></dd></div>
                <div><dt>المرفقات</dt><dd><?= count($visibleAttachments) ?></dd></div>
                <?php if ($deviceLabel !== '') : ?><div><dt>الجهاز</dt><dd><?= $e($deviceLabel) ?></dd></div><?php endif; ?>
                <?php if (!empty($issue['operating_system'])) : ?><div><dt>النظام</dt><dd><?= $e((string) $issue['operating_system']) ?></dd></div><?php endif; ?>
                <?php if (!empty($issue['category'])) : ?><div><dt>التصنيف</dt><dd><?= $e((string) $issue['category']) ?></dd></div><?php endif; ?>
            </dl>
        </section>
        <section class="card issue-sidebar__card issue-status-history">
            <h2>سجل حالة المشكلة</h2>
            <?php if (!empty($statusHistory)) : ?>
                <ol>
                    <?php foreach ($statusHistory as $event) : ?>
                        <?php
                        $statusNames = ['open' => 'نشط', 'in_progress' => 'قيد المتابعة', 'awaiting_confirmation' => 'بانتظار التأكيد', 'resolved' => 'تم الحل', 'closed_unresolved' => 'مغلق'];
                        ?>
                        <li>
                            <strong><?= $e($statusNames[$event['new_status']] ?? (string) $event['new_status']) ?></strong>
                            <small><?= $e($event['actor_name']) ?> · <?= $e($event['created_at']) ?></small>
                            <?php if (!empty($event['reason'])) : ?><p><?= $e((string) $event['reason']) ?></p><?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php else : ?>
                <p class="muted">لا توجد تغييرات مسجلة على الحالة حتى الآن.</p>
            <?php endif; ?>
        </section>
        <a class="issue-sidebar__discussion-link issue-icon-button" href="#discussion" aria-label="الانتقال إلى النقاش" title="الانتقال إلى النقاش"><?= $issueIcon('message') ?></a>
    </aside>
</div>
