<?php
$isEditing = (bool) ($isEditing ?? false);
$issue = $issue ?? null;
$oldInput = is_array($oldInput ?? null) ? $oldInput : [];
$contentType = (string) ($oldInput['content_type'] ?? $issue['content_type'] ?? 'help_request');
$description = (string) ($oldInput['description'] ?? $issue['description'] ?? '');
$deviceModel = (string) ($oldInput['device_model'] ?? $issue['device_model'] ?? '');
$steps = $oldInput['steps'] ?? json_decode((string) ($issue['steps_json'] ?? '[]'), true);
$steps = is_array($steps) ? array_values(array_filter($steps, static fn ($step): bool => is_string($step) && trim($step) !== '')) : [];
$attachments = is_array($attachments ?? null) ? $attachments : [];
$existingAttachments = $isEditing ? $attachments : [];
$formAction = $isEditing ? $baseUrl . '/issues/' . (int) $issue['id'] . '/edit' : $baseUrl . '/issues/create';
?>
<div class="page-head content-create-head">
    <a class="issue-back" href="<?= $e($baseUrl) ?>/<?= $isEditing ? 'issues/' . (int) $issue['id'] : 'feed' ?>">← <?= $isEditing ? 'الرجوع للمنشور' : 'الرجوع للمنشورات' ?></a>
    <div><h1 class="page-head__title"><?= $isEditing ? 'تعديل المنشور' : 'إنشاء منشور' ?></h1><p class="muted"><?= $isEditing ? 'عدّل المنشور من نفس محرر النشر. المرفقات الحالية محفوظة ويمكنك إضافة صور جديدة.' : 'اكتب اللي عندك، وأضف تفاصيل اختيارية لو هتساعد في توضيح الحالة.' ?></p></div>
</div>
<div class="container content-create">
<form method="post" action="<?= $e($formAction) ?>" enctype="multipart/form-data" class="card issue-form post-composer" data-post-composer data-existing-count="<?= count($existingAttachments) ?>">
<?= $csrf() ?>
<?php if (!$isEditing) : ?><input type="hidden" name="composer_token" value="<?= $e($composerToken ?? '') ?>"><?php endif; ?>
<fieldset class="post-composer__types" aria-label="نوع المنشور">
<legend class="field__label">هتنشر إيه؟</legend>
<label class="post-composer__type <?= $contentType === 'help_request' ? 'is-selected' : '' ?>" data-type-card><input type="radio" name="content_type" value="help_request" <?= $contentType === 'help_request' ? 'checked' : '' ?>><span class="post-composer__type-icon">؟</span><span><strong>طلب مساعدة</strong><small>عندي مشكلة وعايز مساعدة الفنيين.</small></span></label>
<label class="post-composer__type <?= $contentType === 'knowledge_share' ? 'is-selected' : '' ?>" data-type-card><input type="radio" name="content_type" value="knowledge_share" <?= $contentType === 'knowledge_share' ? 'checked' : '' ?>><span class="post-composer__type-icon">✦</span><span><strong>مشاركة معلومة</strong><small>عندي معلومة أو تجربة مفيدة للمجتمع.</small></span></label>
</fieldset>
<section class="post-composer__writing">
<label class="field" for="composer-description"><span class="field__label"><?= $contentType === 'knowledge_share' ? 'اكتب المعلومة' : 'اشرح المشكلة' ?></span>
<textarea id="composer-description" class="field__input post-composer__details" name="description" minlength="10" maxlength="10000" required data-composer-description placeholder="<?= $contentType === 'knowledge_share' ? 'شارك المعلومة أو التجربة الفنية، وإيه النتيجة اللي وصلت لها...' : 'اشرح المشكلة بالتفصيل، وإيه اللي جربته لحد دلوقتي...' ?>"><?= $e($description) ?></textarea></label>
<div class="post-composer__writing-footer"><span class="muted" data-description-count>0 / 10000</span>
<div class="post-composer__tools">
<button type="button" class="post-composer__tool" data-toggle-section="device" aria-pressed="<?= $deviceModel !== '' ? 'true' : 'false' ?>">▣ الجهاز</button>
<button type="button" class="post-composer__tool" data-toggle-section="steps" aria-pressed="<?= $steps !== [] ? 'true' : 'false' ?>">☷ الخطوات</button>
<label class="post-composer__tool" for="composer-images">＋ صور</label>
</div></div></section>
<section class="post-composer__optional" data-optional-section="device" <?= $deviceModel === '' ? 'hidden' : '' ?>>
<label class="field" for="composer-device"><span class="field__label">الجهاز (اختياري)</span><input id="composer-device" class="field__input" type="text" name="device_model" maxlength="120" placeholder="اكتب الشركة والموديل بحرية، مثال: Samsung A52" value="<?= $e($deviceModel) ?>"></label>
</section>
<section class="post-composer__optional" data-optional-section="steps" <?= $steps === [] ? 'hidden' : '' ?>>
<div class="post-composer__section-heading"><h2>الخطوات والفحوصات</h2><span class="muted">اختياري</span></div>
<div class="post-composer__step-list" data-step-list><?php $composerSteps = $steps !== [] ? $steps : ['']; ?>
<?php foreach ($composerSteps as $stepIndex => $stepValue): ?>
<div class="post-composer__step-row" data-step-row><span class="post-composer__step-number"><?= $stepIndex + 1 ?></span><input type="text" name="steps[]" maxlength="2000" placeholder="اكتب خطوة أو قياس..." value="<?= $e((string) $stepValue) ?>"><button type="button" data-remove-step aria-label="حذف الخطوة">×</button></div>
<?php endforeach; ?></div>
<button type="button" class="text-action text-action--primary post-composer__add-step" data-add-step>＋ إضافة خطوة</button>
</section>
<section class="post-composer__attachments" aria-label="الصور المرفقة">
<?php if ($existingAttachments !== []) : ?>
<div class="post-composer__existing-media"><strong>المرفقات الحالية (ستظل محفوظة)</strong><div class="post-composer__media-grid">
<?php foreach ($existingAttachments as $attachment) : ?>
<?php $mime = (string) ($attachment['mime_type'] ?? ''); $url = $baseUrl . '/attachments/' . (int) $attachment['id']; ?>
<div class="post-composer__media-item">
<?php if (str_starts_with($mime, 'image/')) : ?><img src="<?= $e($url) ?>" alt="مرفق حالي" loading="lazy"><?php else : ?><span class="post-composer__existing-file">PDF</span><?php endif; ?>
<span><?= $mime === 'application/pdf' ? 'ملف PDF محفوظ' : 'صورة محفوظة' ?></span>
<a href="<?= $e($url) ?>" target="_blank" rel="noopener">عرض المرفق</a>
</div>
<?php endforeach; ?>
</div></div>
<?php endif; ?>
<input id="composer-images" class="post-composer__file-input" type="file" name="attachments[]" accept="image/jpeg,image/png,image/webp,image/gif" multiple data-media-input>
<div class="post-composer__media-grid" data-media-list></div><p class="muted">حتى 8 مرفقات إجمالًا، بحد أقصى 8 ميجابايت للصورة. المرفقات الحالية محفوظة.</p>
</section>
<div class="post-composer__submit-row"><span class="muted"><?= $isEditing ? 'سيتم حفظ التعديل مع الاحتفاظ بسجل النسخة السابقة.' : 'تقدر تنشر الشرح لوحده من غير جهاز أو خطوات أو صور.' ?></span><button type="submit" class="btn btn--primary" data-publish-button><?= $isEditing ? 'حفظ التعديل' : 'نشر المنشور' ?></button></div>
</form></div>
