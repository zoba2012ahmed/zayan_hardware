<?php
$currentUser = $currentUser ?? null;
$workshopPosts = $workshopPosts ?? [];
?>
<div class="page-head"><h2 class="page-head__title">الملف الشخصي</h2></div>
<div class="container public-profile">
<section class="card profile profile--compact">
<header class="profile__head">
<img class="avatar avatar--lg avatar-image" src="<?= $e($baseUrl . $profile['avatar_src']) ?>" alt="الصورة الشخصية لـ <?= $e($profile['display_name']) ?>" width="72" height="72">
<div class="profile__who"><h1 class="profile__name"><?= $e($profile['display_name']) ?></h1><p class="profile__user tech">@<?= $e($profile['username']) ?></p>
<?php if ($profile['biography'] !== '') : ?><p class="public-profile__bio"><?= $e($profile['biography']) ?></p><?php endif; ?></div>
<span class="badge"><?= $e($profile['role_label']) ?></span>
<?php if ($profile['is_owner']) : ?>
<a class="profile__edit" href="<?= $e($baseUrl) ?>/settings" aria-label="تعديل الملف الشخصي" title="تعديل الملف الشخصي">✎</a>
<details class="profile-menu"><summary aria-label="المزيد من الإعدادات">⋮</summary><nav class="profile-menu__items">
<a href="<?= $e($baseUrl) ?>/settings">إعدادات الحساب والملف الشخصي</a>
<a href="<?= $e($baseUrl) ?>/workbench">طاولة العمل</a>
<a href="<?= $e($baseUrl) ?>/my-posts">إدارة منشوراتي</a>
<a href="<?= $e($baseUrl) ?>/skills/tests">اختبارات المهارات</a>
<?php if (($currentUser['role'] ?? '') === 'admin') : ?><a href="<?= $e($baseUrl) ?>/admin">لوحة الإدارة</a><?php endif; ?>
</nav></details>
<?php endif; ?>
</header>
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


</section>
    <section class="profile-activity workshop-portfolio" id="workshop">
        <div class="profile-activity__head">
            <div><h2>طاولتي</h2><p class="muted">صور من شغل <?= $e($profile['display_name']) ?> في الورشة.</p></div>
            <?php if ($profile['is_owner']) : ?><a class="btn btn--primary" href="<?= $e($baseUrl) ?>/issues/create?type=work_showcase">＋ أضف شغل</a><?php endif; ?>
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


</div>
