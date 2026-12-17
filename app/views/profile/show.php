<?php $currentUser = $currentUser ?? null; ?>
<div class="page-head">
    <h2 class="page-head__title">الملف الشخصي</h2>
</div>

<div class="container public-profile">
    <section class="card profile">
        <div class="profile__intro">
        <header class="profile__head">
            <img class="avatar avatar--lg avatar-image" src="<?= $e($baseUrl . $profile['avatar_src']) ?>" alt="الصورة الشخصية لـ <?= $e($profile['display_name']) ?>" width="72" height="72">
            <div class="profile__who">
                <h1 class="profile__name"><?= $e($profile['display_name']) ?></h1>
                <p class="profile__user tech">@<?= $e($profile['username']) ?></p>
            </div>
            <?php if (!$profile['rank_hidden']) : ?><span class="badge"><?= $e($profile['community_rank']) ?></span><?php endif; ?>
        </header>
        <div class="profile-interaction-rating" aria-label="تقييم التفاعل <?= number_format($profile['interaction_rating'], 1) ?> من 5">
            <span class="profile-interaction-rating__stars" aria-hidden="true"><?= str_repeat('★', (int) round($profile['interaction_rating'])) . str_repeat('☆', 5 - (int) round($profile['interaction_rating'])) ?></span>
            <strong><?= number_format($profile['interaction_rating'], 1) ?>/5</strong><span>تقييم التفاعل</span>
        </div>
        <?php if ($profile['last_activity'] !== null) : ?><p class="muted profile-last-activity">آخر نشاط: <?= $e($profile['last_activity']) ?></p><?php endif; ?>

        <?php if ($profile['biography'] !== '') : ?><p class="public-profile__bio"><?= $e($profile['biography']) ?></p><?php endif; ?>
        </div>

        <?php if ($profile['is_owner']) : ?>
            <div class="profile__actions">
            <a class="btn btn--secondary btn--block" href="<?= $e($baseUrl) ?>/settings">إعدادات الحساب والملف الشخصي</a>
            <a class="btn btn--secondary btn--block" href="#workbench">طاولتي · معرض الأعمال</a>
            <a class="btn btn--secondary btn--block" href="<?= $e($baseUrl) ?>/workbench">متابعة طلبات المساعدة</a>
            <a class="btn btn--secondary btn--block" href="<?= $e($baseUrl) ?>/drafts">المسودات المحفوظة</a>
            <a class="btn btn--secondary btn--block" href="<?= $e($baseUrl) ?>/my-posts">إدارة منشوراتي</a>
            <a class="btn btn--secondary btn--block" href="<?= $e($baseUrl) ?>/skills/tests">اختبارات المهارات</a>
        <?php elseif ($currentUser) : ?>
            <?php if ($profile['accept_help_requests']) : ?>
                <details class="profile-help-request">
                    <summary class="btn btn--primary btn--block">طلب مساعدة شخصية</summary>
                    <form class="profile-help-request__form" method="post" action="<?= $e($baseUrl) ?>/help-requests/create" enctype="multipart/form-data">
                        <?= $csrf() ?>
                        <input type="hidden" name="helper_id" value="<?= (int) $profile['id'] ?>">
                        <input type="hidden" name="return_to" value="<?= $e('/profile/' . rawurlencode($profile['username'])) ?>">
                        <label class="field"><span class="field__label">موضوع طلب المساعدة</span><input class="field__input" name="subject" minlength="4" maxlength="180" placeholder="مثال: عطل شحن iPhone 13" required></label>
                        <label class="field"><span class="field__label">اشرح المشكلة</span><textarea class="field__input" name="body" minlength="10" maxlength="5000" rows="5" placeholder="اكتب تفاصيل العطل والقياسات والتجارب التي قمت بها..." required></textarea></label>
                        <label class="field"><span class="field__label">صور أو مخططات (اختياري)</span><input class="field__input" type="file" name="attachments[]" accept="image/jpeg,image/png,image/webp,image/gif,application/pdf" multiple></label>
                        <p class="field__hint">حتى 8 مرفقات، كل ملف حتى 8 ميجابايت. لن يراها إلا طرفا طلب المساعدة.</p>
                        <p class="field__hint">سيصل الطلب إلى العضو، ولن تبدأ المحادثة الخاصة إلا بعد قبوله.</p>
                        <button class="btn btn--primary btn--block" type="submit">إرسال طلب المساعدة</button>
                    </form>
                </details>
            <?php else : ?>
                <p class="profile-help-request__disabled">هذا العضو لا يستقبل طلبات المساعدة الشخصية حاليًا.</p>
            <?php endif; ?>
        <?php elseif (!$currentUser && $profile['accept_help_requests']) : ?>
            <a class="btn btn--primary btn--block" href="<?= $e($baseUrl) ?>/login">سجّل الدخول لطلب مساعدة شخصية</a>
        <?php endif; ?>

        <?php if ($profile['is_owner']) : ?></div><?php endif; ?>
    </section>

    <?php if ($profile['is_owner'] && ($currentUser['role'] ?? '') === 'admin') : ?>
        <section class="card account-admin" aria-labelledby="account-admin-title">
            <div class="account-admin__head">
                <div>
                    <span class="account-admin__eyebrow">مساحة خاصة بالمدير</span>
                    <h2 id="account-admin-title">لوحة الإدارة</h2>
                    <p class="muted">كل أدوات إدارة Zayan Hardware مجمعة هنا في مكان واحد.</p>
                </div>
                <a class="btn btn--primary" href="<?= $e($baseUrl) ?>/admin">فتح لوحة التحكم</a>
            </div>

            <div class="account-admin__group">
                <h3>إدارة المجتمع</h3>
                <div class="account-admin__links">
                    <a class="account-admin__link" href="<?= $e($baseUrl) ?>/admin/users"><strong>إدارة الحسابات</strong><span>مراجعة الأعضاء والصلاحيات وحالة الحسابات</span></a>
                    <a class="account-admin__link" href="<?= $e($baseUrl) ?>/admin/device-model-suggestions"><strong>اقتراحات موديلات الأجهزة</strong><span>مراجعة واعتماد أو رفض الموديلات المقترحة</span></a>
                </div>
            </div>

            <div class="account-admin__group">
                <h3>المحتوى والتقييم</h3>
                <div class="account-admin__links">
                    <a class="account-admin__link" href="<?= $e($baseUrl) ?>/admin"><strong>منشورات الرئيسية</strong><span>اختيار المنشورات الفنية المعروضة في الرئيسية</span></a>
                    <a class="account-admin__link" href="<?= $e($baseUrl) ?>/admin/skill-tests"><strong>اختبارات المهارات</strong><span>إنشاء الاختبارات ومراجعة تفعيلها</span></a>
                </div>
            </div>

            <div class="account-admin__group">
                <h3>النظام</h3>
                <div class="account-admin__links">
                    <a class="account-admin__link" href="<?= $e($baseUrl) ?>/admin/update"><strong>تحديث الموقع</strong><span>تطبيق آخر إصدار من GitHub على النسخة المحلية</span></a>
                    <a class="account-admin__link" href="<?= $e($baseUrl) ?>/admin/terminal"><strong>وحدة التشخيص</strong><span>فحص الملفات والأوامر والسجلات من المتصفح</span></a>
                </div>
            </div>
        </section>
    <?php endif; ?>


    <section class="profile-activity profile-workbench" id="workbench" aria-labelledby="workbench-title">
        <div class="profile-activity__head"><h2 id="workbench-title">طاولتي · معرض الأعمال</h2><span class="badge"><?= count($workbenchItems ?? []) ?></span></div>
        <?php if ($profile['is_owner']) : ?>
            <form class="card workbench-upload" method="post" action="<?= $e($baseUrl) ?>/workbench/items" enctype="multipart/form-data">
                <?= $csrf() ?>
                <label class="field"><span class="field__label">صورة العمل</span><input class="field__input" type="file" name="images[]" accept="image/jpeg,image/png,image/webp,image/gif" required></label>
                <label class="field"><span class="field__label">عنوان اختياري</span><input class="field__input" name="caption" maxlength="180" placeholder="مثال: إصلاح دائرة الشحن"></label>
                <label class="field"><span class="field__label">وصف اختياري</span><textarea class="field__input" name="description" maxlength="2000" rows="2" placeholder="اكتب تفاصيل إضافية إن أردت"></textarea></label>
                <p class="field__hint">تظهر الأعمال للجميع افتراضيًا، ويمكنك إخفاء كل عمل على حدة. الصور حتى 8 ميجابايت.</p>
                <button class="btn btn--primary" type="submit">إضافة إلى طاولتي</button>
            </form>
        <?php endif; ?>
        <?php if (empty($workbenchItems)) : ?>
            <div class="card empty-state"><p class="empty-state__text">لا توجد أعمال في المعرض حتى الآن.</p></div>
        <?php else : ?>
            <div class="workbench-gallery">
            <?php foreach ($workbenchItems as $work) : ?>
                <article class="card workbench-item">
                    <img class="workbench-item__image" src="<?= $e($baseUrl) ?>/workbench/items/<?= (int) $work['id'] ?>/image" alt="<?= $e($work['caption'] ?: 'صورة عمل فني') ?>" loading="lazy">
                    <div class="workbench-item__body">
                        <?php if ($work['caption'] !== null && $work['caption'] !== '') : ?><h3><?= $e($work['caption']) ?></h3><?php endif; ?>
                        <?php if ($work['description'] !== null && $work['description'] !== '') : ?><p><?= nl2br($e($work['description'])) ?></p><?php endif; ?>
                        <div class="workbench-item__meta"><span><?= (int) $work['like_count'] ?> إعجاب</span><span><?= (int) $work['comment_count'] ?> تعليق</span><?php if ($profile['is_owner'] && $work['visibility'] === 'private') : ?><span class="tag">مخفي</span><?php endif; ?></div>
                        <?php if ($currentUser && !$profile['is_owner'] && $work['visibility'] === 'public') : ?>
                            <form method="post" action="<?= $e($baseUrl) ?>/workbench/items/<?= (int) $work['id'] ?>/like"><?= $csrf() ?><button class="btn btn--secondary" type="submit"><?= !empty($work['viewer_liked']) ? 'إلغاء الإعجاب' : 'إعجاب' ?></button></form>
                        <?php endif; ?>
                        <?php if (!empty($workbenchComments[$work['id']])) : ?>
                            <div class="workbench-item__comments">
                                <?php foreach ($workbenchComments[$work['id']] as $comment) : ?>
                                    <div><p><strong><?= $e($comment['display_name']) ?>:</strong> <?= $e($comment['body']) ?></p>
                                    <?php if ($currentUser && ((int) $currentUser['id'] === (int) $comment['user_id'] || (int) $currentUser['id'] === (int) $comment['item_owner_id'])) : ?>
                                        <form method="post" action="<?= $e($baseUrl) ?>/workbench/comments/<?= (int) $comment['id'] ?>/delete"><?= $csrf() ?><button class="text-action" type="submit">حذف التعليق</button></form>
                                    <?php endif; ?></div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        <?php if ($currentUser && $work['visibility'] === 'public') : ?>
                            <form class="workbench-comment-form" method="post" action="<?= $e($baseUrl) ?>/workbench/items/<?= (int) $work['id'] ?>/comments"><?= $csrf() ?><label class="sr-only" for="workbench-comment-<?= (int) $work['id'] ?>">أضف تعليقًا</label><input class="field__input" id="workbench-comment-<?= (int) $work['id'] ?>" name="body" maxlength="2000" placeholder="اكتب تعليقًا..." required><button class="btn btn--secondary" type="submit">إرسال</button></form>
                        <?php endif; ?>
                        <?php if ($profile['is_owner']) : ?>
                            <details class="workbench-item__manage"><summary class="text-action">إدارة العمل</summary>
                                <form method="post" action="<?= $e($baseUrl) ?>/workbench/items/<?= (int) $work['id'] ?>/edit"><?= $csrf() ?><label class="field"><span class="field__label">العنوان</span><input class="field__input" name="caption" maxlength="180" value="<?= $e((string) $work['caption']) ?>"></label><label class="field"><span class="field__label">الوصف</span><textarea class="field__input" name="description" maxlength="2000" rows="2"><?= $e((string) $work['description']) ?></textarea></label><button class="btn btn--secondary" type="submit">حفظ التعديل</button></form>
                                <form method="post" action="<?= $e($baseUrl) ?>/workbench/items/<?= (int) $work['id'] ?>/visibility"><?= $csrf() ?><input type="hidden" name="visibility" value="<?= $work['visibility'] === 'public' ? 'private' : 'public' ?>"><button class="btn btn--secondary" type="submit"><?= $work['visibility'] === 'public' ? 'إخفاء العمل' : 'إظهار العمل' ?></button></form>
                                <form method="post" action="<?= $e($baseUrl) ?>/workbench/items/<?= (int) $work['id'] ?>/delete" onsubmit="return confirm('حذف هذا العمل من المعرض؟')"><?= $csrf() ?><button class="btn btn--danger" type="submit">حذف العمل</button></form>
                            </details>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="profile-activity">
        <div class="profile-activity__head"><h2>مشاركات <?= $e($profile['display_name']) ?></h2><span class="badge"><?= count($profilePosts) ?></span></div>
        <?php if (!$profilePosts) : ?>
            <div class="card empty-state"><p class="empty-state__text">لم ينشر هذا العضو مشاركات بعد.</p></div>
        <?php else : ?>
            <?php foreach ($profilePosts as $post) : ?>
                <article class="card profile-post">
                    <div class="profile-post__meta"><span class="tag"><?= $e(match ($post['content_type']) { 'technical_post' => 'معلومة فنية', 'discussion' => 'نقاش عام', default => 'طلب مساعدة' }) ?></span><span class="muted"><?= $e($post['created_at']) ?></span></div>
                    <h3><a href="<?= $e($baseUrl) ?>/issues/<?= (int) $post['id'] ?>"><?= $e($post['title']) ?></a></h3>
                    <p class="muted"><?= $e((string) ($post['device_model'] ?? '')) ?><?= !empty($post['category']) ? ' · ' . $e($post['category']) : '' ?></p>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>


    <section class="profile-activity profile-contributions" aria-labelledby="profile-contributions-title">
        <div class="profile-activity__head"><h2 id="profile-contributions-title">مساهماتي · الحلول المعتمدة</h2><span class="badge"><?= count($contributions ?? []) ?></span></div>
        <?php if (empty($contributions)) : ?>
            <div class="card empty-state"><p class="empty-state__text">لم تُعتمد حلول لك بعد.</p></div>
        <?php else : ?>
            <?php foreach ($contributions as $contribution) : ?>
                <article class="card profile-post profile-contribution">
                    <div class="profile-post__meta"><span class="tag">حل أكد صاحبه نجاحه</span><span class="muted"><?= $e($contribution['created_at']) ?></span></div>
                    <h3><a href="<?= $e($baseUrl) ?>/issues/<?= (int) $contribution['issue_id'] ?>#reply-<?= (int) $contribution['reply_id'] ?>"><?= $e($contribution['title']) ?></a></h3>
                    <p><?= $e(mb_strimwidth((string) $contribution['body'], 0, 220, '…', 'UTF-8')) ?></p>
                    <span class="muted"><?= (int) $contribution['helpful_votes'] ?> تقييم إفادة</span>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>
    <?php if ($profile['technical_visible']) : ?>
        <section class="profile-activity profile-technical" id="technical-profile" aria-labelledby="technical-profile-title">
            <h2 id="technical-profile-title" class="profile-section-title">الملف الفني</h2>
        <section class="profile-details" aria-labelledby="profile-details-title">
            <h2 id="profile-details-title" class="profile-section-title">المعلومات الفنية</h2>
        <dl class="profile__list">
            <?php if ($profile['device'] !== '') : ?><div><dt>مجال التخصص</dt><dd><?= $e($profile['device']) ?></dd></div><?php endif; ?>
            <?php if ($profile['level'] !== '') : ?>
                <div><dt>المستوى</dt><dd><?= $e($profile['level']) ?><?php if ((int) $profile['level_verified'] === 0) : ?> <span class="profile__unverified">غير مختبر</span><?php endif; ?></dd></div>
            <?php endif; ?>
            <?php if ($profile['experience'] !== '') : ?><div><dt>سنوات الخبرة</dt><dd><?= $e($profile['experience']) ?></dd></div><?php endif; ?>
            <?php if ($profile['workshop'] !== '') : ?><div><dt>الورشة</dt><dd><?= $e($profile['workshop']) ?></dd></div><?php endif; ?>
            <?php if ($profile['technical_biography'] !== '') : ?><div><dt>نبذة فنية</dt><dd><?= nl2br($e($profile['technical_biography'])) ?></dd></div><?php endif; ?>
            <div><dt>تاريخ الانضمام</dt><dd class="tech"><?= $e($profile['joined']) ?></dd></div>
        </dl>
        </section>

        <?php if ($profile['technical_visible'] && $skillRatings) : ?>
            <section class="profile-skills" aria-labelledby="profile-skills-title">
                <h2 id="profile-skills-title" class="profile-section-title">تقييم المهارات</h2>
                <?php foreach ($skillRatings as $skillRating) : ?>
                    <div class="profile-skills__row"><span><?= $e($skillRating['skill_name']) ?></span><strong><?= $e((string) $skillRating['rating']) ?>%</strong><small class="muted"><?= (int) $skillRating['approved_assessments'] ?> تقييمات مجتازة</small></div>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>
        </section>
        </section>
    <?php endif; ?>


    <section class="profile-activity">
        <div class="profile-activity__head"><h2>مساعدات منشورة</h2><a class="text-action text-action--primary" href="<?= $e($baseUrl) ?>/help-library">مكتبة المساعدات</a></div>
        <?php if (!$publicHelpPosts) : ?>
            <div class="card empty-state"><p class="empty-state__text">لا توجد مساعدات منشورة مرتبطة بهذا الملف حتى الآن.</p></div>
        <?php else : ?>
            <?php foreach ($publicHelpPosts as $post) : ?>
                <article class="card profile-post">
                    <h3><a href="<?= $e($baseUrl) ?>/help-library/<?= (int) $post['id'] ?>"><?= $e($post['title']) ?></a></h3>
                    <p class="muted"><?= $e(mb_strimwidth((string) $post['problem_summary'], 0, 180, '…', 'UTF-8')) ?></p>
                    <div class="help-library-card__people"><span class="help-library-person"><?php if (!empty($post['requester_user_id'])) : ?><img class="avatar avatar-image" src="<?= $e($baseUrl . '/avatar/' . (int) $post['requester_user_id']) ?>" alt="" width="32" height="32"><?php endif; ?><?= !empty($post['requester_display_name']) ? $e($post['requester_display_name']) : 'عضو مجهول' ?></span><span class="help-library-person"><?php if (!empty($post['helper_user_id'])) : ?><img class="avatar avatar-image" src="<?= $e($baseUrl . '/avatar/' . (int) $post['helper_user_id']) ?>" alt="" width="32" height="32"><?php endif; ?><?= !empty($post['helper_display_name']) ? $e($post['helper_display_name']) : 'عضو مجهول' ?></span></div>
                    <span class="muted"><?= $e($post['created_at']) ?></span>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>
</div>
