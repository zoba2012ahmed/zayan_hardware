<?php
$currentUser = $currentUser ?? null;
$workshopPosts = $workshopPosts ?? [];
?>
<div class="page-head profile-page-head"><h2 class="page-head__title">الملف الشخصي</h2>
<?php if ($profile['is_owner']) : ?>
<div class="profile-page-actions">
<details class="profile-menu"><summary aria-label="الإعدادات والمزيد" title="الإعدادات والمزيد">⋮</summary><nav class="profile-menu__items">
<a href="<?= $e($baseUrl) ?>/settings">إعدادات الحساب والملف الشخصي</a>
<a href="<?= $e($baseUrl) ?>/workbench">طاولة العمل</a>
<a href="<?= $e($baseUrl) ?>/my-posts">إدارة منشوراتي</a>
<a href="<?= $e($baseUrl) ?>/skills/tests">اختبارات المهارات</a>
<span class="profile-menu__meta">عضو منذ <?= $e($profile['joined']) ?></span>
<?php if (($currentUser['role'] ?? '') === 'admin') : ?><a href="<?= $e($baseUrl) ?>/admin">لوحة الإدارة</a><?php endif; ?>
</nav></details>
</div>
<?php endif; ?></div>
<div class="container public-profile">
<section class="card profile profile--compact">
<header class="profile__head">
<img class="avatar avatar--lg avatar-image" src="<?= $e($baseUrl . $profile['avatar_src']) ?>" alt="الصورة الشخصية لـ <?= $e($profile['display_name']) ?>" width="72" height="72">
<div class="profile__who"><h1 class="profile__name"><?= $e($profile['display_name']) ?></h1><p class="profile__user tech">@<?= $e($profile['username']) ?></p>
<?php if ($profile['biography'] !== '') : ?><p class="public-profile__bio"><?= $e($profile['biography']) ?></p><?php endif; ?></div>
</header>
        <?php if (!$profile['is_owner'] && $currentUser && $profile['accept_help_requests']) : ?>
<details class="profile-help-request"><summary class="btn btn--primary btn--block">طلب مساعدة شخصية</summary>
<form class="profile-help-request__form" method="post" action="<?= $e($baseUrl) ?>/help-requests/create" enctype="multipart/form-data">
<?= $csrf() ?>
<input type="hidden" name="helper_id" value="<?= (int) $profile['id'] ?>">
<input type="hidden" name="return_to" value="<?= $e('/profile/' . rawurlencode($profile['username'])) ?>">
<label class="field"><span class="field__label">موضوع طلب المساعدة</span><input class="field__input" name="subject" minlength="4" maxlength="180" required></label>
<label class="field"><span class="field__label">اشرح المشكلة</span><textarea class="field__input" name="body" minlength="10" maxlength="5000" rows="5" required></textarea></label>
<label class="field"><span class="field__label">صور أو مخططات (اختياري)</span><input class="field__input" type="file" name="attachments[]" accept="image/jpeg,image/png,image/webp,image/gif,application/pdf" multiple></label>
<button class="btn btn--primary btn--block" type="submit">إرسال طلب المساعدة</button>
</form></details>
<?php elseif (!$profile['is_owner'] && !$currentUser && $profile['accept_help_requests']) : ?>
<a class="btn btn--primary btn--block" href="<?= $e($baseUrl) ?>/login">سجّل الدخول لطلب مساعدة شخصية</a>
<?php endif; ?>
</section>
    <section class="profile-details profile-details--organized" aria-label="التخصص ومعلومات الفني">
<dl class="profile-details__grid">
<?php if (!empty($specializations)) : ?><div><dt>مجالات التخصص</dt><dd><?= $e(implode('، ', $specializations)) ?></dd></div><?php endif; ?>
<?php if (!empty($profile['device_types'])) : ?><div><dt>التخصص</dt><dd class="profile-device-types">
<?php if (in_array('iphone', $profile['device_types'], true)) : ?><span class="profile-device-type"><span aria-hidden="true"></span> iPhone</span><?php endif; ?>
<?php if (in_array('android', $profile['device_types'], true)) : ?><span class="profile-device-type"><span aria-hidden="true">●</span> Android</span><?php endif; ?>
</dd></div><?php endif; ?>
<?php if ($profile['experience'] !== '') : ?><div><dt>سنوات الخبرة</dt><dd><?= $e($profile['experience']) ?></dd></div><?php endif; ?>
<?php if ($profile['workshop'] !== '') : ?><div><dt>الورشة</dt><dd><?= $e($profile['workshop']) ?></dd></div><?php endif; ?>
</dl>
<?php if (!empty($skillRatings)) : ?><div class="profile-details__skills"><h3>المهارات الفنية</h3><div class="profile-details__skill-list">
<?php foreach ($skillRatings as $skillRating) : ?><div class="profile-details__skill"><span><?= $e($skillRating['skill_name']) ?></span><strong><?= $e((string) $skillRating['rating']) ?>%</strong><small><?= (int) $skillRating['approved_assessments'] ?> تقييمات مجتازة</small></div><?php endforeach; ?>
</div></div><?php endif; ?>
    <section class="profile-details profile-details--organized" aria-label="التخصص ومعلومات الفني">
<dl class="profile-details__grid">
<?php if (!empty($specializations)) : ?><div><dt>مجالات التخصص</dt><dd><?= $e(implode('، ', $specializations)) ?></dd></div><?php endif; ?>
<?php if (!empty($profile['device_types'])) : ?><div><dt>التخصص</dt><dd class="profile-device-types">
<?php if (in_array('iphone', $profile['device_types'], true)) : ?><span class="profile-device-type"><span aria-hidden="true"></span> iPhone</span><?php endif; ?>
<?php if (in_array('android', $profile['device_types'], true)) : ?><span class="profile-device-type"><span aria-hidden="true">●</span> Android</span><?php endif; ?>
</dd></div><?php endif; ?>
<?php if ($profile['experience'] !== '') : ?><div><dt>سنوات الخبرة</dt><dd><?= $e($profile['experience']) ?></dd></div><?php endif; ?>
<?php if ($profile['workshop'] !== '') : ?><div><dt>الورشة</dt><dd><?= $e($profile['workshop']) ?></dd></div><?php endif; ?>
</dl>
<?php if (!empty($skillRatings)) : ?><div class="profile-details__skills"><h3>المهارات الفنية</h3><div class="profile-details__skill-list">
<?php foreach ($skillRatings as $skillRating) : ?><div class="profile-details__skill"><span><?= $e($skillRating['skill_name']) ?></span><strong><?= $e((string) $skillRating['rating']) ?>%</strong><small><?= (int) $skillRating['approved_assessments'] ?> تقييمات مجتازة</small></div><?php endforeach; ?>
</div></div><?php endif; ?>
</section>
</section>
    <section class="profile-activity workshop-portfolio" id="workshop">
        <div class="profile-activity__head workshop-portfolio__head">
            <h2>طاولتي</h2>
            <?php if ($profile['is_owner']) : ?><a class="workshop-portfolio__add" href="<?= $e($baseUrl) ?>/issues/create?type=work_showcase" aria-label="إضافة صورة من شغلي" title="إضافة صورة من شغلي">＋</a><?php endif; ?>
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
