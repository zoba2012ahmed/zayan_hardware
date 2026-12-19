<?php
$currentUser = $currentUser ?? null;
$workshopPosts = $workshopPosts ?? [];
?>
<div class="page-head profile-page-head"><h2 class="page-head__title">الملف الشخصي</h2>
<?php if ($profile['is_owner']) : ?>
<div class="profile-page-actions">
<details class="profile-menu"><summary aria-label="الإعدادات والمزيد" title="الإعدادات والمزيد"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="5" r="1.5"></circle><circle cx="12" cy="12" r="1.5"></circle><circle cx="12" cy="19" r="1.5"></circle></svg></summary><nav class="profile-menu__items">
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
<section class="profile-details profile-details--organized" aria-labelledby="profile-details-title">
<h2 class="profile-details__heading" id="profile-details-title">معلومات وتخصصات الفني</h2>
<dl class="profile-details__grid">
<?php if (!empty($specializations)) : ?><div><dt>مجالات التخصص</dt><dd><?= $e(implode('، ', $specializations)) ?></dd></div><?php endif; ?>
<?php if (!empty($profile['device_types'])) : ?><div><dt>التخصص</dt><dd class="profile-device-types">
<?php if (in_array('iphone', $profile['device_types'], true)) : ?><span class="profile-device-type"><span class="profile-device-icon profile-device-icon--apple" aria-hidden="true"><svg viewBox="0 0 24 24" focusable="false"><path d="M16.7 12.8c0-2.1 1.7-3.1 1.8-3.2-1-1.5-2.6-1.7-3.2-1.7-1.4-.1-2.7.8-3.4.8-.7 0-1.8-.8-3-.8-1.5 0-2.9.9-3.7 2.2-1.6 2.8-.4 6.9 1.1 9.1.7 1.1 1.5 2.3 2.6 2.2 1-.1 1.4-.7 2.7-.7s1.7.7 2.8.7c1.2 0 1.9-1.1 2.6-2.2.8-1.2 1.1-2.4 1.1-2.5-.1 0-2.4-.9-2.4-3.9ZM14.5 6.4c.6-.7 1-1.7.9-2.7-.9 0-2 .6-2.7 1.3-.6.6-1.1 1.6-1 2.6 1 .1 2.1-.5 2.8-1.2Z"/></svg></span> iPhone</span><?php endif; ?>
<?php if (in_array('android', $profile['device_types'], true)) : ?><span class="profile-device-type"><span class="profile-device-icon profile-device-icon--android" aria-hidden="true"><svg viewBox="0 0 24 24" focusable="false"><path d="M6.2 8.1 4.7 5.5a.7.7 0 0 1 1.2-.7l1.6 2.7a9 9 0 0 1 9 0l1.6-2.7a.7.7 0 1 1 1.2.7l-1.5 2.6a7.4 7.4 0 0 1 2.7 5.7v.7H3.5v-.7a7.4 7.4 0 0 1 2.7-5.7ZM3.5 15.8h17v2.1a2 2 0 0 1-2 2h-1v1.3a1 1 0 0 1-2 0v-1.3h-7v1.3a1 1 0 0 1-2 0v-1.3h-1a2 2 0 0 1-2-2v-2.1ZM1.5 12.8a1.5 1.5 0 0 1 3 0v3h-3v-3Zm18 0a1.5 1.5 0 0 1 3 0v3h-3v-3ZM9 10.5a.8.8 0 1 0 0 1.6.8.8 0 0 0 0-1.6Zm6 0a.8.8 0 1 0 0 1.6.8.8 0 0 0 0-1.6Z"/></svg></span> Android</span><?php endif; ?>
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
            <?php if ($profile['is_owner'] && $currentUser) : ?>
                <a class="workshop-portfolio__add" href="<?= $e($baseUrl) ?>/issues/create?type=work_showcase" aria-label="إضافة صورة من شغلي" title="إضافة صورة من شغلي">
                    <svg class="workshop-portfolio__add-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M4 7.5A2.5 2.5 0 0 1 6.5 5h2l1.3-1.5h4.4L15.5 5h2A2.5 2.5 0 0 1 20 7.5v10a2.5 2.5 0 0 1-2.5 2.5h-11A2.5 2.5 0 0 1 4 17.5z"></path><circle cx="12" cy="12.5" r="3.5"></circle><path d="M18 8h.01M12 10.5v4M10 12.5h4"></path></svg>
                    <span>إضافة صور العمل</span>
                </a>
            <?php endif; ?>
        </div>
        <?php if (!$workshopPosts) : ?>
            <div class="card workshop-empty">
                <span class="workshop-empty__icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 7.5A2.5 2.5 0 0 1 6.5 5h2l1.3-1.5h4.4L15.5 5h2A2.5 2.5 0 0 1 20 7.5v10a2.5 2.5 0 0 1-2.5 2.5h-11A2.5 2.5 0 0 1 4 17.5z"></path><circle cx="12" cy="12.5" r="3.5"></circle><path d="M18 8h.01M12 10.5v4M10 12.5h4"></path></svg></span>
                <div class="workshop-empty__copy"><h3>ابدأ معرض أعمالك</h3><p>ارفع صور الإصلاحات والنتائج التي نفذتها لتظهر في طاولتك.</p></div>
                <?php if ($profile['is_owner'] && $currentUser) : ?><a class="btn btn--primary workshop-empty__action" href="<?= $e($baseUrl) ?>/issues/create?type=work_showcase">إضافة أول صورة</a><?php endif; ?>
            </div>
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
