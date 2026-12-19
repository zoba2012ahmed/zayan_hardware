<?php
$initialContentType = $initialContentType ?? 'help_request';
$isWorkshopUpload = $initialContentType === 'work_showcase';
?>
<div class="page-head content-create-head">
    <a class="issue-back" href="<?= $e($baseUrl) ?><?= $isWorkshopUpload ? '/profile/' . rawurlencode((string) ($currentUser['username'] ?? '')) . '#workshop' : '/feed' ?>">← <?= $isWorkshopUpload ? 'العودة إلى طاولتي' : 'الرجوع للمنشورات' ?></a>
    <div><h1 class="page-head__title"><?= $isWorkshopUpload ? 'إضافة عمل إلى طاولتي' : 'إنشاء منشور' ?></h1><p class="muted"><?= $isWorkshopUpload ? 'أضف صور العمل ووصفًا اختياريًا.' : 'اكتب تفاصيل فنية واضحة تساعد المجتمع على فهم الحالة.' ?></p></div>
</div>
<div class="container content-create">
<form method="post" action="<?= $e($baseUrl) ?>/issues/create<?= $isWorkshopUpload ? '?type=work_showcase' : '' ?>" enctype="multipart/form-data" class="card issue-form post-composer" data-post-composer>
<?= $csrf() ?>
<?php if ($isWorkshopUpload) : ?>
<input type="hidden" name="content_type" value="work_showcase">
<section class="post-composer__writing">
<label class="field" for="composer-description"><span class="field__label">وصف العمل (اختياري)</span>
<textarea id="composer-description" class="field__input post-composer__details" name="description" maxlength="1000" data-composer-description placeholder="اكتب نوع الإصلاح أو العطل والنتيجة التي وصلت لها (اختياري)..."></textarea></label>
<div class="post-composer__writing-footer"><span class="muted" data-description-count>0 / 1000</span></div>
</section>
<?php else : ?>
<fieldset class="post-composer__types" aria-label="نوع المنشور">
<legend class="field__label">نوع المنشور</legend>
<label class="post-composer__type is-selected" data-type-card><input type="radio" name="content_type" value="help_request" checked><span class="post-composer__type-icon" aria-hidden="true">؟</span><span><strong>طلب مساعدة</strong><small>اعرض المشكلة واطلب مساعدة الفنيين.</small></span></label>
<label class="post-composer__type" data-type-card><input type="radio" name="content_type" value="knowledge_share"><span class="post-composer__type-icon" aria-hidden="true">✦</span><span><strong>مشاركة معلومة</strong><small>شارك تجربة أو معلومة فنية مفيدة.</small></span></label>
</fieldset>
<section class="post-composer__device" data-optional-section="device">
<div class="post-composer__section-heading"><h2>الجهاز</h2><span class="muted">اكتب الاسم والموديل</span></div>
<label class="field" for="composer-device"><span class="field__label">اسم الجهاز</span><input id="composer-device" class="field__input" type="text" name="device_model" maxlength="120" placeholder="مثال: iPhone 11 أو Samsung A52"></label>
</section>
<section class="post-composer__writing">
<label class="field" for="composer-description"><span class="field__label"><?= $isWorkshopUpload ? 'وصف العمل (اختياري)' : 'التفاصيل والخطوات التي جرّبتها' ?></span>
<textarea id="composer-description" class="field__input post-composer__details" name="description" <?= $isWorkshopUpload ? 'maxlength="1000"' : 'minlength="10" maxlength="10000" required' ?> data-composer-description placeholder="<?= $isWorkshopUpload ? 'اكتب وصفًا مختصرًا للعمل إن أحببت...' : 'اكتب العَرَض، الفحوصات والقياسات، والخطوات التي نفذتها والنتيجة بعد كل خطوة...' ?>"></textarea></label>
<div class="post-composer__writing-footer"><span class="muted" data-description-count>0 / <?= $isWorkshopUpload ? '1000' : '10000' ?></span></div>
</section>
<?php endif; ?>
<section class="post-composer__attachments" aria-label="الصور المرفقة">
<div class="post-composer__section-heading"><h2><?= $isWorkshopUpload ? 'صور العمل' : 'الصور والمخططات' ?></h2><span class="muted">حتى 8 صور</span></div>
<label class="post-composer__upload-zone" for="composer-images"><span class="post-composer__upload-icon" aria-hidden="true">＋</span><strong>إضافة صور</strong><small>JPG أو PNG أو WEBP أو GIF — حتى 8 ميجابايت للصورة</small></label>
<input id="composer-images" class="post-composer__file-input" type="file" name="attachments[]" accept="image/jpeg,image/png,image/webp,image/gif" multiple <?= $isWorkshopUpload ? 'required' : '' ?> data-media-input>
<div class="post-composer__media-grid" data-media-list></div>
</section>
<div class="post-composer__submit-row"><span class="muted"><?= $isWorkshopUpload ? 'ستظهر الصور في طاولتك فقط.' : 'راجع التفاصيل والصور قبل النشر.' ?></span><button type="submit" class="btn btn--primary" data-publish-button><?= $isWorkshopUpload ? 'حفظ في طاولتي' : 'نشر المنشور' ?></button></div>
</form></div>
