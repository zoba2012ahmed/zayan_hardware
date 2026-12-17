<?php ?>
<div class="page-head content-create-head">
    <a class="issue-back" href="<?= $e($baseUrl) ?>/feed">← الرجوع للمنشورات</a>
    <div><h1 class="page-head__title">إنشاء منشور</h1><p class="muted">اكتب اللي عندك، وأضف تفاصيل اختيارية لو هتساعد في توضيح الحالة.</p></div>
</div>
<div class="container content-create">
<form method="post" action="<?= $e($baseUrl) ?>/issues/create" enctype="multipart/form-data" class="card issue-form post-composer" data-post-composer>
<?= $csrf() ?>
<input type="hidden" name="composer_token" value="<?= $e($composerToken ?? '') ?>">
<fieldset class="post-composer__types" aria-label="نوع المنشور">
<legend class="field__label">هتنشر إيه؟</legend>
<label class="post-composer__type is-selected" data-type-card><input type="radio" name="content_type" value="help_request" <?= ($oldInput['content_type'] ?? 'help_request') === 'help_request' ? 'checked' : '' ?>><span class="post-composer__type-icon">؟</span><span><strong>طلب مساعدة</strong><small>عندي مشكلة وعايز مساعدة الفنيين.</small></span></label>
<label class="post-composer__type" data-type-card><input type="radio" name="content_type" value="knowledge_share" <?= ($oldInput['content_type'] ?? '') === 'knowledge_share' ? 'checked' : '' ?>><span class="post-composer__type-icon">✦</span><span><strong>مشاركة معلومة</strong><small>عندي معلومة أو تجربة مفيدة للمجتمع.</small></span></label>
</fieldset>
<section class="post-composer__writing">
<label class="field" for="composer-description"><span class="field__label">اكتب هنا</span>
<textarea id="composer-description" class="field__input post-composer__details" name="description" minlength="10" maxlength="10000" required data-composer-description placeholder="اشرح المشكلة بالتفصيل، وإيه اللي جربته لحد دلوقتي..."><?= $e((string) ($oldInput['description'] ?? '')) ?></textarea></label>
<div class="post-composer__writing-footer"><span class="muted" data-description-count>0 / 10000</span>
<div class="post-composer__tools">
<button type="button" class="post-composer__tool" data-toggle-section="device" aria-pressed="false">▣ الجهاز</button>
<button type="button" class="post-composer__tool" data-toggle-section="steps" aria-pressed="false">☷ الخطوات</button>
<label class="post-composer__tool" for="composer-images">＋ صور</label>
</div></div></section>
<section class="post-composer__optional" data-optional-section="device" <?= trim((string) ($oldInput['device_model'] ?? '')) === '' ? 'hidden' : '' ?>>
<label class="field" for="composer-device"><span class="field__label">الجهاز (اختياري)</span><input id="composer-device" class="field__input" type="text" name="device_model" maxlength="120" placeholder="اكتب الشركة والموديل بحرية، مثال: Samsung A52" value="<?= $e((string) ($oldInput['device_model'] ?? '')) ?>"></label>
</section>
<section class="post-composer__optional" data-optional-section="steps" <?= empty(array_filter($oldInput['steps'] ?? [], static fn ($step): bool => trim((string) $step) !== '')) ? 'hidden' : '' ?>>
<div class="post-composer__section-heading"><h2>الخطوات والفحوصات</h2><span class="muted">اختياري</span></div>
<div class="post-composer__step-list" data-step-list><?php $composerSteps = array_values(array_filter(is_array($oldInput['steps'] ?? null) ? $oldInput['steps'] : [], static fn ($step): bool => trim((string) $step) !== '')); ?>
<?php if ($composerSteps === []) $composerSteps = ['']; ?>
<?php foreach ($composerSteps as $stepIndex => $stepValue): ?>
<div class="post-composer__step-row" data-step-row><span class="post-composer__step-number"><?= $stepIndex + 1 ?></span><input type="text" name="steps[]" maxlength="2000" placeholder="اكتب خطوة أو قياس..." value="<?= $e((string) $stepValue) ?>"><button type="button" data-remove-step aria-label="حذف الخطوة">×</button></div>
<?php endforeach; ?></div>
<button type="button" class="text-action text-action--primary post-composer__add-step" data-add-step>＋ إضافة خطوة</button>
</section>
<section class="post-composer__attachments" aria-label="الصور المرفقة">
<input id="composer-images" class="post-composer__file-input" type="file" name="attachments[]" accept="image/jpeg,image/png,image/webp,image/gif" multiple data-media-input>
<div class="post-composer__media-grid" data-media-list></div><p class="muted">حتى 8 صور، بحد أقصى 8 ميجابايت للصورة.</p>
</section>
<div class="post-composer__submit-row"><span class="muted">تقدر تنشر الشرح لوحده من غير جهاز أو خطوات أو صور.</span><button type="submit" class="btn btn--primary" data-publish-button>نشر المنشور</button></div>
</form></div>
