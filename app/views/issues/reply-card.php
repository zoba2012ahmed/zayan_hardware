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
                                <form method="post" action="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>/vote" class="reply-like-form" data-reply-like-form>
                                    <?= $csrf() ?><input type="hidden" name="reply_id" value="<?= (int) $reply['id'] ?>">
                                    <button type="submit" class="text-action reply-like-button <?= !empty($reply['liked_by_viewer']) ? 'is-liked' : '' ?>" aria-pressed="<?= !empty($reply['liked_by_viewer']) ? 'true' : 'false' ?>">
                                        <span data-reply-like-label><?= !empty($reply['liked_by_viewer']) ? 'إلغاء الإعجاب' : 'إعجاب' ?></span>
                                        <span data-reply-like-count><?= (int) ($reply['helpful_count'] ?? 0) ?></span>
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
                                <?php $outcomeHistory = \App\Models\Issue::replyOutcomeHistory((int) $issue['id'], (int) $reply['id'], (int) $currentUser['id']); ?>
                                <?php if ($outcomeHistory) : ?>
                                    <details class="reply-outcome-history">
                                        <summary class="text-action">سجل تغييرات التقييم</summary>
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