<?php
$initialContentType = $initialContentType ?? 'help_request';
$isWorkshopUpload = $initialContentType === 'work_showcase';
?>
<div class="page-head content-create-head">
    <a class="issue-back" href="<?= $e($baseUrl) ?><?= $isWorkshopUpload ? '/profile/' . rawurlencode((string) ($currentUser['username'] ?? '')) : '/feed' ?>">← <?= $isWorkshopUpload ? 'العودة إلى طاولتي' : 'الرجوع للمنشورات' ?></a>
    <div><h1 class="page-head__title"><?= $isWorkshopUpload ? 'إضافة صورة من شغلي' : 'إنشاء منشور' ?></h1><p class="muted"><?= $isWorkshopUpload ? 'أضف صور شغلك إلى طاولتك. لن يظهر هذا المحتوى ضمن المنشورات العادية.' : 'اختر نوع المنشور واكتب التفاصيل الفنية.' ?></p></div>
</div>
<div class="container content-create">
<form method="post" action="<?= $e($baseUrl) ?>/issues/create<?= $isWorkshopUpload ? '?type=work_showcase' : '' ?>" enctype="multipart/form-data" class="card issue-form post-composer" data-post-composer>
<?= $csrf() ?>
<?php if ($isWorkshopUpload) : ?>
<input type="hidden" name="content_type" value="work_showcase">
<?php else : ?>
<fieldset class="post-composer__types" aria-label="نوع المنشور">
<legend class="field__label">هتنشر إيه؟</legend>
<label class="post-composer__type is-selected" data-type-card><input type="radio" name="content_type" value="help_request" checked><span class="post-composer__type-icon">؟</span><span><strong>طلب مساعدة</strong><small>عندي مشكلة وعايز مساعدة الفنيين.</small></span></label>
<label class="post-composer__type" data-type-card><input type="radio" name="content_type" value="knowledge_share"><span class="post-composer__type-icon">✦</span><span><strong>مشاركة معلومة</strong><small>عندي معلومة أو تجربة مفيدة للمجتمع.</small></span></label>
</fieldset>
<?php endif; ?>
<section class="post-composer__writing">
<label class="field" for="composer-description"><span class="field__label"><?= $isWorkshopUpload ? 'وصف الصورة (اختياري)' : 'اكتب هنا' ?></span>
<textarea id="composer-description" class="field__input post-composer__details" name="description" <?= $isWorkshopUpload ? 'maxlength="1000"' : 'minlength="10" maxlength="10000" required' ?> data-composer-description placeholder="<?= $isWorkshopUpload ? 'اكتب وصفًا مختصرًا للعمل إن أحببت...' : 'اشرح المشكلة أو المعلومة بالتفصيل...' ?>"></textarea></label>
<div class="post-composer__writing-footer"><span class="muted" data-description-count>0 / <?= $isWorkshopUpload ? '1000' : '10000' ?></span>
<?php if (!$isWorkshopUpload) : ?><div class="post-composer__tools">
<button type="button" class="post-composer__tool" data-toggle-section="device" aria-pressed="false">▣ الجهاز</button>
<button type="button" class="post-composer__tool" data-toggle-section="steps" aria-pressed="false">☷ الخطوات</button>
<label class="post-composer__tool" for="composer-images">＋ صور</label>
</div><?php endif; ?></div></section>
<?php if (!$isWorkshopUpload) : ?>
<section class="post-composer__optional" data-optional-section="device" hidden>
<label class="field" for="composer-device"><span class="field__label">الجهاز (اختياري)</span><input id="composer-device" class="field__input" type="text" name="device_model" maxlength="120" placeholder="اكتب الشركة والموديل بحرية، مثال: Samsung A52"></label>
</section>
<section class="post-composer__optional" data-optional-section="steps" hidden>
<div class="post-composer__section-heading"><h2>الخطوات والفحوصات</h2><span class="muted">اختياري</span></div>
<div class="post-composer__step-list" data-step-list><div class="post-composer__step-row" data-step-row><span class="post-composer__step-number">1</span><input type="text" name="steps[]" maxlength="2000" placeholder="اكتب أول خطوة أو قياس..."><button type="button" data-remove-step aria-label="حذف الخطوة">×</button></div></div>
<button type="button" class="text-action text-action--primary post-composer__add-step" data-add-step>＋ إضافة خطوة</button>
</section>
<?php endif; ?>
<section class="post-composer__attachments" aria-label="الصور المرفقة">
<input id="composer-images" class="post-composer__file-input" type="file" name="attachments[]" accept="image/jpeg,image/png,image/webp,image/gif" multiple <?= $isWorkshopUpload ? 'required' : '' ?> data-media-input>
<div class="post-composer__media-grid" data-media-list></div><p class="muted"><?= $isWorkshopUpload ? 'أضف صورة واحدة على الأقل (حتى 8 صور، 8 ميجابايت للصورة).' : 'حتى 8 صور، بحد أقصى 8 ميجابايت للصورة.' ?></p>
</section>
<div class="post-composer__submit-row"><span class="muted"><?= $isWorkshopUpload ? 'سيتم حفظ الصور في «طاولتي» فقط.' : 'يمكنك إضافة صور وتفاصيل اختيارية قبل النشر.' ?></span><button type="submit" class="btn btn--primary" data-publish-button><?= $isWorkshopUpload ? 'إضافة إلى طاولتي' : 'نشر المنشور' ?></button></div>
</form></div>
