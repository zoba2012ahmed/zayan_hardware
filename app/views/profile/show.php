<?php
$currentUser = $currentUser ?? null;
$specializations = $specializations ?? [];
$communityStats = $communityStats ?? ['likes_received' => 0, 'likes_given' => 0, 'approved_solutions' => 0, 'points' => 0, 'reputation_score' => null, 'reputation_available' => false];
$reputationAvailable = !empty($communityStats['reputation_available']);
$reputationScore = $reputationAvailable ? min(5, max(0, (float) $communityStats['reputation_score'])) : null;
$reputationFill = $reputationAvailable ? number_format(($reputationScore / 5) * 100, 2, '.', '') : '0';
$workshopPosts = $workshopPosts ?? [];
?>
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
            <span class="badge"><?= $e($profile['role_label']) ?></span>
        </header>

        <?php if ($profile['biography'] !== '') : ?><p class="public-profile__bio"><?= $e($profile['biography']) ?></p><?php endif; ?>
        </div>

        <section class="profile-details" aria-labelledby="profile-details-title">
            <h2 id="profile-details-title" class="profile-section-title">المعلومات الفنية</h2>
        <dl class="profile__list">
            <?php if ($specializations) : ?><div><dt>التخصص الفني</dt><dd><?= $e(implode('، ', $specializations)) ?></dd></div><?php endif; ?>
            <?php if ($profile['device'] !== '') : ?><div><dt>الأجهزة</dt><dd><?= $e($profile['device']) ?></dd></div><?php endif; ?>
            <?php if ($profile['level'] !== '') : ?>
                <div><dt>المستوى</dt><dd><?= $e($profile['level']) ?><?php if ((int) $profile['level_verified'] === 0) : ?> <span class="profile__unverified">غير مختبر</span><?php endif; ?></dd></div>
            <?php endif; ?>
            <?php if ($profile['experience'] !== '') : ?><div><dt>سنوات الخبرة</dt><dd><?= $e($profile['experience']) ?></dd></div><?php endif; ?>
            <?php if ($profile['workshop'] !== '') : ?><div><dt>الورشة</dt><dd><?= $e($profile['workshop']) ?></dd></div><?php endif; ?>
            <div><dt>تاريخ الانضمام</dt><dd class="tech"><?= $e($profile['joined']) ?></dd></div>
        </dl>
        </section>

        <?php if ($skillRatings) : ?>
            <section class="profile-skills" aria-labelledby="profile-skills-title">
                <h2 id="profile-skills-title" class="profile-section-title">نتائج اختبارات المهارات</h2>
                <?php foreach ($skillRatings as $skillRating) : ?>
                    <div class="profile-skills__row"><span><?= $e($skillRating['skill_name']) ?></span><strong><?= $e((string) $skillRating['rating']) ?>%</strong><small class="muted"><?= (int) $skillRating['approved_assessments'] ?> تقييمات مجتازة</small></div>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>

        <?php if ($profile['is_owner']) : ?>
            <div class="profile__actions">
            <a class="btn btn--secondary btn--block" href="<?= $e($baseUrl) ?>/settings">إعدادات الحساب والملف الشخصي</a>
            <a class="btn btn--secondary btn--block" href="<?= $e($baseUrl) ?>/workbench">طاولة العمل</a>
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

        <section class="profile-reputation" aria-label="تقييم السمعة">
            <?php if ($reputationAvailable) : ?>
                <div class="profile-reputation__score">
                    <div class="profile-reputation__stars" role="img" aria-label="<?= $e(number_format($reputationScore, 1)) ?> من 5 نجوم">
                        <span class="profile-reputation__stars-empty">★★★★★</span>
                        <span class="profile-reputation__stars-fill" style="width: <?= $reputationFill ?>%">★★★★★</span>
                    </div>
                    <strong class="tech"><?= $e(number_format($reputationScore, 1)) ?> / 5</strong>
                </div>
            <?php else : ?>
                <strong class="tech">غير متاح مؤقتًا</strong>
            <?php endif; ?>
            <div><h2>سمعة المجتمع</h2><p class="muted">تبدأ من صفر، وتزيد بالحلول المعتمدة وتُخصم بالمخالفات المثبتة.</p></div>
        </section>

        <section class="profile-community-stats" aria-label="إحصائيات المجتمع">
            <article class="profile-community-stats__item"><strong><?= (int) $communityStats['approved_solutions'] ?></strong><span>حلول معتمدة</span></article>
            <article class="profile-community-stats__item"><strong><?= (int) $communityStats['points'] ?></strong><span>نقاط المساهمة</span></article>
            <article class="profile-community-stats__item"><strong><?= !empty($communityStats['likes_available']) ? (int) $communityStats['likes_received'] : '—' ?></strong><span>إعجابات أعمالي</span></article>
            <article class="profile-community-stats__item"><strong><?= !empty($communityStats['likes_available']) ? (int) $communityStats['likes_given'] : '—' ?></strong><span>إعجابات قدمتها</span></article>
        </section>

    <?php if (empty($communityStats['likes_available']) || !$reputationAvailable) : ?>
        <p class="field__hint" role="status">بعض إحصائيات المجتمع غير متاحة مؤقتًا بسبب اختلاف مخطط قاعدة البيانات؛ باقي بيانات الملف والأعمال ما زالت ظاهرة.</p>
    <?php endif; ?>

    <?php if ($reputationAvailable && $currentUser && in_array($currentUser['role'] ?? '', ['moderator', 'admin'], true) && !$profile['is_owner']) : ?>
        <details class="card profile-reputation__moderation">
            <summary class="text-action">تسجيل مخالفة مثبتة لهذا العضو</summary>
            <form method="post" action="<?= $e($baseUrl) ?>/admin/users/<?= (int) $profile['id'] ?>/reputation-violation">
                <?= $csrf() ?>
                <label class="field"><span class="field__label">سبب القرار وأدلته (10–255 حرفًا)</span><textarea class="field__input" name="reason" minlength="10" maxlength="255" rows="3" required></textarea></label>
                <p class="field__hint">سيتم خصم نصف نجمة وتسجيل القرار في سجل الإدارة. لا تستخدم هذا الإجراء للبلاغات غير المؤكدة.</p>
                <button class="btn btn--secondary" type="submit">تأكيد المخالفة وخصم 0.5</button>
            </form>
        </details>
    <?php endif; ?>

    <section class="profile-activity workshop-portfolio" id="workshop">
        <div class="profile-activity__head">
            <div><h2>طاولتي</h2><p class="muted">صور من شغل <?= $e($profile['display_name']) ?> في الورشة.</p></div>
            <?php if ($profile['is_owner']) : ?><a class="btn btn--primary" href="<?= $e($baseUrl) ?>/issues/create">＋ أضف شغل</a><?php endif; ?>
        </div>
        <?php if (!$workshopPosts) : ?>
            <div class="card empty-state"><p class="empty-state__text">لسه مفيش صور أعمال مضافة للطاولة.</p></div>
        <?php else : ?>
            <div class="workshop-grid">
                <?php foreach ($workshopPosts as $work) : ?>
                    <article class="card workshop-card">
                        <a class="workshop-card__images" href="<?= $e($baseUrl) ?>/issues/<?= (int) $work['id'] ?>" aria-label="عرض تفاصيل العمل والتعليقات">
                            <?php foreach (array_slice(array_filter(explode(',', (string) ($work['attachment_ids'] ?? ''))), 0, 4) as $attachmentId) : ?>
                                <img src="<?= $e($baseUrl) ?>/attachments/<?= (int) $attachmentId ?>" alt="صورة عمل فني" loading="lazy">
                            <?php endforeach; ?>
                        </a>
                        <?php if (trim((string) $work['caption']) !== '') : ?><p class="workshop-card__caption"><?= nl2br($e((string) $work['caption'])) ?></p><?php endif; ?>
                        <div class="workshop-card__footer">
                            <span class="muted"><?= !empty($communityStats['likes_available']) ? '♥ ' . (int) $work['like_count'] : 'الإعجابات غير متاحة' ?> · تعليقات <?= (int) $work['reply_count'] ?></span>
                            <div class="workshop-card__actions">
                                <?php if (empty($communityStats['likes_available'])) : ?>
                                    <span class="muted">الإعجاب غير متاح مؤقتًا</span>
                                <?php elseif ($currentUser && !$profile['is_owner']) : ?>
                                    <form method="post" action="<?= $e($baseUrl) ?>/issues/<?= (int) $work['id'] ?>/like">
                                        <?= $csrf() ?>
                                        <button class="text-action<?= (int) $work['viewer_liked'] === 1 ? ' is-active' : '' ?>" type="submit" aria-pressed="<?= (int) $work['viewer_liked'] === 1 ? 'true' : 'false' ?>"><?= (int) $work['viewer_liked'] === 1 ? 'أعجبني' : 'إعجاب' ?></button>
                                    </form>
                                <?php elseif (!$currentUser) : ?><a class="text-action" href="<?= $e($baseUrl) ?>/login">سجّل الدخول للإعجاب</a><?php endif; ?>
                                <a class="text-action text-action--primary" href="<?= $e($baseUrl) ?>/issues/<?= (int) $work['id'] ?>#discussion">تعليق</a>
                            </div>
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
                    <div class="profile-post__meta"><span class="tag"><?= $e(match ($post['content_type']) { 'knowledge_share' => 'مشاركة معلومة', 'technical_post' => 'معلومة فنية', 'discussion' => 'نقاش عام', default => 'طلب مساعدة' }) ?></span><span class="muted"><?= $e($post['created_at']) ?></span></div>
                    <h3><a href="<?= $e($baseUrl) ?>/issues/<?= (int) $post['id'] ?>"><?= $e($post['title']) ?></a></h3>
                    <p class="muted"><?= $e((string) ($post['device_model'] ?? '')) ?><?= !empty($post['category']) ? ' · ' . $e($post['category']) : '' ?></p>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>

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
