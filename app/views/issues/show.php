<?php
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
    <a class="issue-back" href="<?= $e($baseUrl) ?>/feed">← المنشورات</a>
    <span class="issue-state <?= $resolved ? 'issue-state--resolved' : ($archived ? 'issue-state--closed' : '') ?>"><?= $e($statusLabel) ?></span>
</div>

<div class="container issue-layout"><main class="issue-page">
    <section class="card issue-original">
        <div class="issue-original__topline">
            <h1 class="issue-original__title"><?= $e((string) $issue['title']) ?></h1>
            <details class="issue-menu">
                <summary aria-label="خيارات المنشور" title="خيارات المنشور">⋮</summary>
                <div class="issue-menu__items">
                    <?php if ($isOwner) : ?>
                        <a href="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>/edit">تعديل المنشور</a>
                        <?php if ($open) : ?><button type="button" data-open-dialog="close-issue-dialog">إنهاء النقاش</button><?php elseif ($resolved) : ?><button type="button" data-open-dialog="reopen-issue-dialog">إعادة فتح المشكلة</button><?php endif; ?>
                        <button type="button" class="is-danger" data-open-dialog="delete-issue-dialog">حذف المنشور</button>
                    <?php else : ?>
                        <button type="button" data-copy-issue-link>نسخ رابط المنشور</button>
                        <button type="button" data-open-dialog="report-issue-dialog">الإبلاغ عن المنشور</button>
                    <?php endif; ?>
                </div>
            </details>
        </div>
        <div class="issue-post-id" dir="ltr">
            <span>Post ID #<?= (int) $issue['id'] ?></span>
            <button type="button" class="text-action" data-copy-post-id="<?= (int) $issue['id'] ?>">نسخ الرقم</button>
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
            <div><strong><?= (int) $engagement['views_count'] ?></strong><span>مشاهدة</span></div>
            <div><strong><?= (int) $engagement['likes_count'] ?></strong><span>إعجاب</span></div>
            <div><strong><?= (int) $engagement['comments_count'] ?></strong><span>تعليق</span></div>
            <div><strong><?= (int) $engagement['replies_count'] ?></strong><span>رد</span></div>
        </div>
        <div class="issue-engagement__actions">
            <?php if (!$isOwner) : ?>
                <form method="post" action="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>/like">
                    <?= $csrf() ?>
                    <button type="submit" class="text-action <?= !empty($engagement['liked_by_viewer']) ? 'is-active' : '' ?>" aria-pressed="<?= !empty($engagement['liked_by_viewer']) ? 'true' : 'false' ?>">
                        <?= !empty($engagement['liked_by_viewer']) ? 'إلغاء الإعجاب' : 'إعجاب' ?>
                    </button>
                </form>
            <?php endif; ?>
            <a class="text-action" href="#discussion">تعليق</a>
            <button type="button" class="text-action" data-copy-issue-link>مشاركة الرابط</button>
            <form method="post" action="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>/bookmark">
                <?= $csrf() ?>
                <button type="submit" class="text-action <?= !empty($engagement['bookmarked_by_viewer']) ? 'is-active' : '' ?>" aria-pressed="<?= !empty($engagement['bookmarked_by_viewer']) ? 'true' : 'false' ?>">
                    <?= !empty($engagement['bookmarked_by_viewer']) ? 'إزالة من المحفوظات' : 'حفظ' ?>
                </button>
            </form>
            <?php if (!$isOwner) : ?>
                <form method="post" action="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>/follow">
                    <?= $csrf() ?>
                    <button type="submit" class="text-action <?= !empty($engagement['followed_by_viewer']) ? 'is-active' : '' ?>" aria-pressed="<?= !empty($engagement['followed_by_viewer']) ? 'true' : 'false' ?>">
                        <?= !empty($engagement['followed_by_viewer']) ? 'إلغاء المتابعة' : 'متابعة المنشور' ?>
                    </button>
                </form>
            <?php else : ?>
                <span class="issue-engagement__auto-follow">أنت تتابع منشورك تلقائيًا</span>
            <?php endif; ?>
        </div>
    </section>

    <?php if ($acceptedReply !== null) : ?>
        <section class="card accepted-solution">
            <div class="accepted-solution__heading"><span class="accepted-check">✓</span><strong><?= $resolved ? 'الحل المعتمد' : 'إجابة معتمدة سابقًا' ?></strong></div>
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
                <summary aria-label="ترتيب التعليقات">☷ <span>ترتيب</span></summary>
                <div class="sort-menu__options">
                    <?php foreach (['newest' => 'الأحدث أولًا', 'oldest' => 'الأقدم أولًا', 'most_liked' => 'الأكثر إعجابًا', 'best_answers' => 'أفضل الإجابات أولًا'] as $key => $label) : ?>
                        <a class="<?= $sort === $key ? 'is-active' : '' ?>" href="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>?sort=<?= $e($key) ?>&q=<?= rawurlencode((string) $search) ?>#discussion"><?= $e($label) ?></a>
                    <?php endforeach; ?>
                </div>
            </details>
        </div>
        <form method="get" action="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>#discussion" class="discussion-search">
            <input type="hidden" name="sort" value="<?= $e($sort) ?>">
            <label class="sr-only" for="discussion-search-input">ابحث في التعليقات والردود</label>
            <input id="discussion-search-input" type="search" name="q" maxlength="100" value="<?= $e((string) $search) ?>" placeholder="ابحث في التعليقات أو باسم العضو...">
            <?php if ($search !== '') : ?><a class="text-action" href="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>#discussion">مسح البحث</a><?php endif; ?>
            <button type="submit" class="btn btn--secondary">بحث</button>
        </form>

        <?php if (!$replies) : ?>
            <div class="card empty-state"><p class="empty-state__text">لسه مفيش تعليقات. ابدأ النقاش.</p></div>
        <?php else : ?>
            <?php $commentNumber = 0; foreach ($replies as $reply) : ?>
                <article id="reply-<?= (int) $reply['id'] ?>" class="card reply-card <?= (int) $reply['id'] === (int) ($issue['accepted_reply_id'] ?? 0) ? 'reply-card--accepted' : '' ?>">
                    <?php if (!empty($reply['deleted_at'])) : ?>
                        <strong>تعليق محذوف</strong>
                        <p class="muted">تم الاحتفاظ بالردود المرتبطة به.</p>
                    <?php else : ?>
                        <?php if (empty($reply['parent_reply_id'])) : $commentNumber++; ?><span class="reply-number" aria-label="رقم التعليق">#<?= $commentNumber ?></span><?php endif; ?>
                        <header class="reply-card__head">
                            <a href="<?= $e($baseUrl) ?>/profile/<?= $e(rawurlencode((string) $reply['username'])) ?>">
                                <img class="avatar avatar-image" src="<?= $e($baseUrl . (!empty($reply['avatar_path']) ? '/avatar/' . (int) $reply['user_id'] : '/assets/avatars/' . rawurlencode((string) ($reply['avatar_key'] ?? 'technician-blue')) . '.svg')) ?>" alt="" width="38" height="38" loading="lazy">
                            </a>
                            <div class="reply-card__identity">
                                <strong><a href="<?= $e($baseUrl) ?>/profile/<?= $e(rawurlencode((string) $reply['username'])) ?>"><?= $e($reply['display_name']) ?></a></strong>
                                <span class="muted"><?= $e($reply['created_at']) ?></span>
                            </div>
                            <?php if (in_array($reply['role'], ['admin', 'moderator'], true)) : ?><span class="badge">خبير معتمد</span><?php endif; ?>
                        </header>
                        <?php if ((int) $reply['id'] === (int) ($issue['pinned_reply_id'] ?? 0)) : ?><span class="reply-pinned-badge">تعليق مثبت</span><?php endif; ?>
                        <div class="reply-card__body" dir="auto"><?= \App\Services\ContentEditorService::renderInlineContent((string) $reply['body'], $attachments, $baseUrl) ?></div>
                        <?php if (!empty($reply['owner_outcome'])) : ?>
                            <?php $outcomeLabels = ['success' => 'نجح', 'failed' => 'لم ينجح', 'irrelevant' => 'خطأ / غير متعلق']; ?>
                            <span class="reply-outcome reply-outcome--<?= $e((string) $reply['owner_outcome']) ?>"><?= $e($outcomeLabels[$reply['owner_outcome']] ?? '') ?></span>
                        <?php endif; ?>
                        <footer class="reply-card__actions">
                            <?php if ($canManagePin) : ?>
                                <form method="post" action="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>/pin" class="reply-pin-form">
                                    <?= $csrf() ?>
                                    <input type="hidden" name="reply_id" value="<?= (int) $reply['id'] === (int) ($issue['pinned_reply_id'] ?? 0) ? '' : (int) $reply['id'] ?>">
                                    <button type="submit" class="text-action"><?= (int) $reply['id'] === (int) ($issue['pinned_reply_id'] ?? 0) ? 'إلغاء التثبيت' : 'تثبيت التعليق' ?></button>
                                </form>
                            <?php endif; ?>
                            <?php if ((int) $currentUser['id'] !== (int) $reply['user_id']) : ?>
                                <form method="post" action="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>/vote" class="reply-like-form">
                                    <?= $csrf() ?><input type="hidden" name="reply_id" value="<?= (int) $reply['id'] ?>">
                                    <button type="submit" class="text-action reply-like-button <?= !empty($reply['liked_by_viewer']) ? 'is-liked' : '' ?>" aria-pressed="<?= !empty($reply['liked_by_viewer']) ? 'true' : 'false' ?>">
                                        <?= !empty($reply['liked_by_viewer']) ? 'إلغاء الإعجاب' : 'إعجاب' ?>
                                        <span><?= (int) ($reply['helpful_count'] ?? 0) ?></span>
                                    </button>
                                </form>
                            <?php else : ?>
                                <span class="reply-like-count">الإعجابات <?= (int) ($reply['helpful_count'] ?? 0) ?></span>
                                <?php $replyLikers = \App\Models\Issue::replyLikers((int) $reply['id'], (int) $currentUser['id']); ?>
                                <?php if ($replyLikers) : ?>
                                    <details class="reply-likers"><summary>من أعجبهم</summary>
                                        <ul><?php foreach ($replyLikers as $liker) : ?><li><a href="<?= $e($baseUrl) ?>/profile/<?= $e(rawurlencode((string) $liker['username'])) ?>"><?= $e($liker['display_name']) ?></a></li><?php endforeach; ?></ul>
                                    </details>
                                <?php endif; ?>
                            <?php endif; ?>
                            <?php if ($isOwner) : ?>
                                <form method="post" action="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>/replies/<?= (int) $reply['id'] ?>/outcome" class="reply-outcome-form">
                                    <?= $csrf() ?>
                                    <label class="sr-only" for="reply-outcome-<?= (int) $reply['id'] ?>">تقييم التعليق</label>
                                    <select id="reply-outcome-<?= (int) $reply['id'] ?>" name="outcome">
                                        <option value="" <?= empty($reply['owner_outcome']) ? 'selected' : '' ?>>بدون تقييم</option>
                                        <option value="success" <?= ($reply['owner_outcome'] ?? '') === 'success' ? 'selected' : '' ?>>نجح</option>
                                        <option value="failed" <?= ($reply['owner_outcome'] ?? '') === 'failed' ? 'selected' : '' ?>>لم ينجح</option>
                                        <option value="irrelevant" <?= ($reply['owner_outcome'] ?? '') === 'irrelevant' ? 'selected' : '' ?>>خطأ / غير متعلق</option>
                                    </select>
                                    <button type="submit" class="text-action">حفظ التقييم</button>
                                </form>
                            <?php endif; ?>
                            <?php if ((int) $reply['id'] === (int) ($issue['accepted_reply_id'] ?? 0)) : ?>
                                <span class="accepted-inline">✓ <?= $resolved ? 'الحل المعتمد' : 'أفضل إجابة سابقة' ?></span>
                            <?php elseif ($isOwner && $open) : ?>
                                <form method="post" action="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>/accept">
                                    <?= $csrf() ?><input type="hidden" name="reply_id" value="<?= (int) $reply['id'] ?>">
                                    <button class="text-action text-action--primary" type="submit">اعتماد كحل</button>
                                </form>
                            <?php endif; ?>
                            <?php if ((int) $currentUser['id'] === (int) $reply['user_id'] && $open) : ?>
                                <details class="reply-edit"><summary class="text-action">تعديل</summary>
                                    <form method="post" action="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>/replies/<?= (int) $reply['id'] ?>/edit" class="issue-form" enctype="multipart/form-data">
                                        <?= $csrf() ?>
                                        <?php $editorFieldName = 'body'; $editorLabel = 'تعديل التعليق'; $editorPlaceholder = 'اكتب تعليقك...'; $editorValue = (string) $reply['body']; $editorMaxLength = 5000; $editorRows = 3; $editorRequired = true; $editorMaxFiles = 1; require __DIR__ . '/../partials/content-editor.php'; ?>
                                        <button class="btn btn--secondary" type="submit">حفظ التعديل</button>
                                    </form>
                                </details>
                                <form method="post" action="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>/replies/<?= (int) $reply['id'] ?>/delete">
                                    <?= $csrf() ?><button class="text-action text-action--danger" type="submit">حذف تعليقي</button>
                                </form>
                            <?php endif; ?>
                            <?php if (empty($reply['parent_reply_id'])) : ?>
                                <details class="reply-to-comment"><summary class="text-action">رد</summary>
                                    <form method="post" action="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>/reply" class="issue-form" enctype="multipart/form-data">
                                        <?= $csrf() ?><input type="hidden" name="parent_reply_id" value="<?= (int) $reply['id'] ?>">
                                        <?php $editorFieldName = 'body'; $editorLabel = 'الرد'; $editorPlaceholder = 'اكتب ردك أو اذكر فنيًا باستخدام @username...'; $editorValue = ''; $editorMaxLength = 5000; $editorRows = 2; $editorRequired = true; $editorCompact = true; $editorMaxFiles = 1; require __DIR__ . '/../partials/content-editor.php'; ?>
                                        <button class="btn btn--secondary" type="submit">نشر الرد</button>
                                    </form>
                                </details>
                            <?php endif; ?>
                        </footer>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>

        <form method="post" action="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>/reply" class="card issue-form reply-composer" enctype="multipart/form-data">
            <h3>اكتب تعليقك</h3>
            <?= $csrf() ?>
            <?php $editorFieldName = 'body'; $editorLabel = 'التعليق'; $editorPlaceholder = 'اكتب تعليقك أو اذكر فنيًا باستخدام @username...'; $editorValue = ''; $editorMaxLength = 5000; $editorRows = 2; $editorRequired = true; $editorCompact = true; $editorMaxFiles = 1; require __DIR__ . '/../partials/content-editor.php'; ?>
            <button class="btn btn--primary" type="submit">نشر التعليق</button>
        </form>
    </section>

    <?php if ($isOwner) : ?>
        <dialog class="issue-action-dialog" id="close-issue-dialog" data-issue-dialog>
            <form method="post" action="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>/close" class="issue-action-dialog__form" data-closure-form>
                <?= $csrf() ?>
                <header><h2>إنهاء النقاش</h2><button type="button" class="issue-dialog-close" data-close-dialog aria-label="إغلاق">×</button></header>
                <fieldset class="issue-outcome-options">
                    <legend>نتيجة الإصلاح</legend>
                    <label><input type="radio" name="outcome" value="success" required> نجح الإصلاح</label>
                    <label><input type="radio" name="outcome" value="failure" required> فشل الإصلاح</label>
                </fieldset>
                <label class="field">
                    <span class="field__label" data-outcome-label>اكتب الحل أو سبب تعثر الإصلاح</span>
                    <textarea class="field__input" name="outcome_text" rows="4" maxlength="5000" required data-outcome-text></textarea>
                </label>
                <button class="btn btn--primary" type="submit">تأكيد النتيجة</button>
            </form>
        </dialog>
        <dialog class="issue-action-dialog" id="reopen-issue-dialog" data-issue-dialog>
            <form method="post" action="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>/reopen" class="issue-action-dialog__form">
                <?= $csrf() ?>
                <header><h2>إعادة فتح المشكلة</h2><button type="button" class="issue-dialog-close" data-close-dialog aria-label="إغلاق">×</button></header>
                <p class="muted">ستعود الحالة إلى «قيد المتابعة»، وسيظل الحل السابق محفوظًا في سجل المنشور.</p>
                <label class="field"><span class="field__label">سبب إعادة الفتح (اختياري)</span><textarea class="field__input" name="reason" rows="3" maxlength="1000"></textarea></label>
                <div class="issue-dialog-actions"><button type="button" class="btn btn--secondary" data-close-dialog>إلغاء</button><button type="submit" class="btn btn--primary">إعادة الفتح</button></div>
            </form>
        </dialog>
        <dialog class="issue-action-dialog" id="delete-issue-dialog" data-issue-dialog>
            <form method="post" action="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>/delete" class="issue-action-dialog__form">
                <?= $csrf() ?>
                <header><h2>حذف المنشور</h2><button type="button" class="issue-dialog-close" data-close-dialog aria-label="إغلاق">×</button></header>
                <p>سيتم إخفاء المنشور مع الاحتفاظ بسجل التعليقات والحلول والمرفقات.</p>
                <div class="issue-dialog-actions"><button type="button" class="btn btn--secondary" data-close-dialog>إلغاء</button><button type="submit" class="btn btn--danger">تأكيد الحذف</button></div>
            </form>
        </dialog>
    <?php else : ?>
        <dialog class="issue-action-dialog" id="report-issue-dialog" data-issue-dialog>
            <form method="post" action="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>/report" class="issue-action-dialog__form">
                <?= $csrf() ?>
                <header><h2>الإبلاغ عن المنشور</h2><button type="button" class="issue-dialog-close" data-close-dialog aria-label="إغلاق">×</button></header>
                <label class="field"><span class="field__label">سبب البلاغ</span><textarea class="field__input" name="reason" rows="4" minlength="5" maxlength="1000" required></textarea></label>
                <button type="submit" class="btn btn--primary">إرسال البلاغ</button>
            </form>
        </dialog>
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
                <div><dt>الحالة</dt><dd><?= $e($statusLabel) ?></dd></div>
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
        <a class="issue-sidebar__discussion-link" href="#discussion">الانتقال إلى النقاش ↓</a>
    </aside>
</div>
