                <?php if (!isset($issueIcon)) : ?>
                <?php $issueIcon = static function (string $name): string {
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
    'chevron-right' => "<path d=\"m9 18 6-6-6-6\"/>"
                    ];
                    return '<svg class="ui-icon" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . ($paths[$name] ?? '') . '</svg>';
                }; ?>
                <?php endif; ?>
                <article id="reply-<?= (int) $reply['id'] ?>" class="card reply-card <?= $resolved && (int) $reply['id'] === (int) ($issue['accepted_reply_id'] ?? 0) ? 'reply-card--accepted' : '' ?>">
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
                        <div class="reply-card__body-wrap" data-inline-edit-wrap>
                            <div class="reply-card__body" data-reply-body dir="auto"><?= \App\Services\ContentEditorService::renderInlineContent((string) $reply['body'], $attachments, $baseUrl) ?></div>
                            <?php if ((int) $currentUser['id'] === (int) $reply['user_id'] && $open) : ?>
                                <form method="post" action="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>/replies/<?= (int) $reply['id'] ?>/edit" class="reply-inline-editor" data-inline-reply-edit hidden enctype="multipart/form-data">
                                    <?= $csrf() ?>
                                    <?php $editorFieldName = 'body'; $editorLabel = 'تعديل التعليق'; $editorPlaceholder = 'اكتب تعليقك...'; $editorValue = (string) $reply['body']; $editorMaxLength = 5000; $editorRows = 3; $editorRequired = true; $editorCompact = true; $editorMaxFiles = 1; require __DIR__ . '/../partials/content-editor.php'; ?>
                                    <div class="reply-inline-editor__actions">
                                        <button class="issue-icon-button issue-icon-button--primary" type="submit" aria-label="حفظ التعديل" title="حفظ التعديل"><?= $issueIcon('check') ?></button>
                                        <button class="issue-icon-button" type="button" data-cancel-inline-edit aria-label="إلغاء التعديل" title="إلغاء التعديل"><?= $issueIcon('x') ?></button>
                                    </div>
                                </form>
                            <?php endif; ?>
                        </div>
                        <?php $outcomeLabels = ['success' => 'نجح', 'failed' => 'لم ينجح', 'irrelevant' => 'خطأ / غير متعلق']; ?>
                        <?php if (!empty($reply['owner_outcome'])) : ?>
                            <span class="reply-outcome reply-outcome--<?= $e((string) $reply['owner_outcome']) ?>"><?= $e($outcomeLabels[$reply['owner_outcome']] ?? '') ?></span>
                        <?php endif; ?>
                        <footer class="reply-card__actions">
                            <?php if ($canManagePin) : ?>
                                <form method="post" action="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>/pin" class="reply-pin-form">
                                    <?= $csrf() ?>
                                    <input type="hidden" name="reply_id" value="<?= (int) $reply['id'] === (int) ($issue['pinned_reply_id'] ?? 0) ? '' : (int) $reply['id'] ?>">
                                    <button type="submit" class="issue-icon-button" aria-label="<?= (int) $reply['id'] === (int) ($issue['pinned_reply_id'] ?? 0) ? 'إلغاء التثبيت' : 'تثبيت التعليق' ?>" title="<?= (int) $reply['id'] === (int) ($issue['pinned_reply_id'] ?? 0) ? 'إلغاء التثبيت' : 'تثبيت التعليق' ?>"><?= $issueIcon('pin') ?></button>
                                </form>
                            <?php endif; ?>
                            <?php if ((int) $currentUser['id'] !== (int) $reply['user_id']) : ?>
                                <form method="post" action="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>/vote" class="reply-like-form" data-reply-like-form>
                                    <?= $csrf() ?><input type="hidden" name="reply_id" value="<?= (int) $reply['id'] ?>">
                                    <button type="submit" class="issue-icon-button reply-like-button <?= !empty($reply['liked_by_viewer']) ? 'is-liked' : '' ?>" aria-label="<?= !empty($reply['liked_by_viewer']) ? 'إلغاء الإعجاب' : 'إعجاب' ?>" title="<?= !empty($reply['liked_by_viewer']) ? 'إلغاء الإعجاب' : 'إعجاب' ?>" aria-pressed="<?= !empty($reply['liked_by_viewer']) ? 'true' : 'false' ?>">
                                        <?= $issueIcon('thumb-up') ?>
                                        <span class="sr-only" data-reply-like-label><?= !empty($reply['liked_by_viewer']) ? 'إلغاء الإعجاب' : 'إعجاب' ?></span>
                                        <span data-reply-like-count><?= (int) ($reply['helpful_count'] ?? 0) ?></span>
                                    </button>
                                </form>
                            <?php else : ?>
                                <span class="reply-like-count" role="group" aria-label="عدد الإعجابات"><?= $issueIcon('thumb-up') ?> <span><?= (int) ($reply['helpful_count'] ?? 0) ?></span></span>
                                <?php $replyLikers = \App\Models\Issue::replyLikers((int) $reply['id'], (int) $currentUser['id']); ?>
                                <?php if ($replyLikers) : ?>
                                    <details class="reply-likers"><summary aria-label="عرض من أعجبهم" title="عرض من أعجبهم"><?= $issueIcon('users') ?></summary>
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
                                    <button type="submit" class="issue-icon-button" aria-label="حفظ التقييم" title="حفظ التقييم"><?= $issueIcon('check') ?></button>
                                </form>
                                <?php $outcomeHistory = \App\Models\Issue::replyOutcomeHistory((int) $issue['id'], (int) $reply['id'], (int) $currentUser['id']); ?>
                                <?php if ($outcomeHistory) : ?>
                                    <details class="reply-outcome-history">
                                        <summary class="issue-icon-button" aria-label="سجل تغييرات التقييم" title="سجل تغييرات التقييم"><?= $issueIcon('history') ?></summary>
                                        <ol>
                                            <?php foreach ($outcomeHistory as $change) : ?>
                                                <?php $previousLabel = $outcomeLabels[$change['previous_outcome'] ?? ''] ?? 'بدون تقييم'; $newLabel = $outcomeLabels[$change['new_outcome'] ?? ''] ?? 'بدون تقييم'; ?>
                                                <li><span><?= $e($previousLabel) ?> ← <?= $e($newLabel) ?></span><small class="muted"><?= $e($change['actor_name']) ?> · <?= $e($change['created_at']) ?></small></li>
                                            <?php endforeach; ?>
                                        </ol>
                                    </details>
                                <?php endif; ?>
                            <?php endif; ?>
                            <?php if ((int) $reply['id'] === (int) ($issue['accepted_reply_id'] ?? 0)) : ?>
                                <span class="accepted-inline" data-accepted-label>✓ <?= $resolved ? 'الحل المعتمد' : 'أفضل إجابة سابقة' ?></span>
                            <?php elseif ($isOwner && $open) : ?>
                                <form method="post" action="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>/accept">
                                    <?= $csrf() ?><input type="hidden" name="reply_id" value="<?= (int) $reply['id'] ?>">
                                    <button class="issue-icon-button issue-icon-button--success" type="submit" aria-label="اعتماد كحل" title="اعتماد كحل"><?= $issueIcon('check-circle') ?></button>
                                </form>
                            <?php endif; ?>
                            <?php if ((int) $currentUser['id'] === (int) $reply['user_id'] && $open) : ?>
                                <button type="button" class="issue-icon-button" data-start-inline-edit aria-label="تعديل التعليق" title="تعديل التعليق"><?= $issueIcon('edit') ?></button>
                                <form method="post" action="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>/replies/<?= (int) $reply['id'] ?>/delete">
                                    <?= $csrf() ?><button class="issue-icon-button issue-icon-button--danger" type="submit" aria-label="حذف تعليقي" title="حذف تعليقي"><?= $issueIcon('trash') ?></button>
                                </form>
                            <?php endif; ?>
                            <?php if (empty($reply['parent_reply_id'])) : ?>
                                <details class="reply-to-comment"><summary class="issue-icon-button" aria-label="الرد على التعليق" title="الرد على التعليق"><?= $issueIcon('reply') ?></summary>
                                    <form method="post" action="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>/reply" class="issue-form" enctype="multipart/form-data">
                                        <?= $csrf() ?><input type="hidden" name="parent_reply_id" value="<?= (int) $reply['id'] ?>">
                                        <?php $editorFieldName = 'body'; $editorLabel = 'الرد'; $editorPlaceholder = 'اكتب ردك أو اذكر فنيًا باستخدام @username...'; $editorValue = ''; $editorMaxLength = 5000; $editorRows = 2; $editorRequired = true; $editorCompact = true; $editorMaxFiles = 1; require __DIR__ . '/../partials/content-editor.php'; ?>
                                        <button class="issue-icon-button issue-icon-button--primary" type="submit" aria-label="نشر الرد" title="نشر الرد"><?= $issueIcon('send') ?></button>
                                    </form>
                                </details>
                            <?php endif; ?>
                        </footer>
                    <?php endif; ?>
                </article>