<?php
$initialContentType = $initialContentType ?? 'help_request';
$isWorkshopUpload = $initialContentType === 'work_showcase';
?>
<div class="page-head content-create-head">
    <a class="issue-back" href="<?= $e($baseUrl) ?><?= $isWorkshopUpload ? '/profile/' . rawurlencode((string) ($currentUser['username'] ?? '')) . '#workshop' : '/feed' ?>">
        <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6M9 12h12"/></svg>
        <?= $isWorkshopUpload ? 'العودة إلى طاولتي' : 'الرجوع للمنشورات' ?>
    </a>
    <div class="content-create-head__copy">
        <span class="content-create-head__eyebrow"><?= $isWorkshopUpload ? 'معرض أعمالك' : 'مشاركة فنية' ?></span>
        <h1 class="page-head__title"><?= $isWorkshopUpload ? 'إضافة عمل إلى طاولتي' : 'إنشاء منشور' ?></h1>
        <p class="muted"><?= $isWorkshopUpload ? 'ارفع صور العمل، وأضف وصفًا مختصرًا إذا أردت.' : 'اكتب تفاصيل الحالة مرة واحدة، وأضف الجهاز والخطوات والصور عند الحاجة.' ?></p>
    </div>
</div>
<div class="container content-create">
<form method="post" action="<?= $e($baseUrl) ?>/issues/create<?= $isWorkshopUpload ? '?type=work_showcase' : '' ?>" enctype="multipart/form-data" class="card issue-form post-composer" data-post-composer>
<?= $csrf() ?>
<?php if ($isWorkshopUpload) : ?>
<input type="hidden" name="content_type" value="work_showcase">

<?php else : ?>
<section class="post-composer__types-section">
    <div class="post-composer__section-heading"><div><span class="post-composer__step-kicker">01</span><h2>نوع المنشور</h2></div></div>
    <fieldset class="post-composer__types" aria-label="نوع المنشور">
        <legend class="sr-only">اختار نوع المنشور</legend>
        <label class="post-composer__type is-selected" data-type-card>
            <input type="radio" name="content_type" value="help_request" checked>
            <span class="post-composer__type-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M9.1 9a3 3 0 1 1 5.2 2c-1.2 1.1-2.3 1.5-2.3 3.2M12 18h.01"/><circle cx="12" cy="12" r="9"/></svg></span>
            <span><strong>طلب مساعدة</strong><small>عطل أو مشكلة تحتاج رأي الفنيين.</small></span>
        </label>
        <label class="post-composer__type" data-type-card>
            <input type="radio" name="content_type" value="knowledge_share">
            <span class="post-composer__type-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 3v18M3 12h18M5.6 5.6l12.8 12.8M18.4 5.6 5.6 18.4"/></svg></span>
            <span><strong>مشاركة معلومة</strong><small>تجربة أو معلومة فنية تفيد المجتمع.</small></span>
        </label>
    </fieldset>
</section>
<nav class="post-composer__quick-nav" aria-label="انتقال سريع لأقسام المنشور">
    <a href="#composer-device-section">الجهاز</a>
    <a href="#composer-details-section">التفاصيل</a>
    <a href="#composer-steps-section">الخطوات</a>
    <a href="#composer-images-section">الصور</a>
</nav>
<section class="post-composer__section post-composer__device" id="composer-device-section">
    <div class="post-composer__section-heading"><div><span class="post-composer__step-kicker">02</span><h2>الجهاز</h2></div><span class="muted">اختياري</span></div>
    <label class="field" for="composer-device"><span class="field__label">اسم الجهاز والموديل</span>
        <input id="composer-device" class="field__input" type="text" name="device_model" maxlength="120" placeholder="مثال: iPhone 11 أو Samsung A52" autocomplete="off">
    </label>
</section>
<section class="post-composer__section post-composer__writing" id="composer-details-section">
    <div class="post-composer__section-heading"><div><span class="post-composer__step-kicker">03</span><h2>التفاصيل</h2></div><span class="muted">اكتب كل شيء في حقل واحد</span></div>
    <label class="field" for="composer-description"><span class="field__label">شرح الحالة أو المعلومة</span>
        <textarea id="composer-description" class="field__input post-composer__details" name="description" minlength="10" maxlength="10000" required data-composer-description placeholder="اشرح العَرَض أو الفكرة، وما الذي لاحظته، والنتيجة التي وصلت إليها..."></textarea>
    </label>
    <div class="post-composer__writing-footer"><span class="muted">لن نطلب منك عنوانًا منفصلًا ولن نكرر كلامك في المنشور.</span><span class="muted" data-description-count>0 / 10000</span></div>
</section>
<section class="post-composer__section post-composer__steps" id="composer-steps-section">
    <div class="post-composer__section-heading"><div><span class="post-composer__step-kicker">04</span><h2>الخطوات والفحوصات</h2></div><span class="muted">اختياري · مفتوح تلقائيًا</span></div>
    <label class="field" for="composer-steps"><span class="field__label">اكتب كل خطوة في سطر مستقل</span>
        <textarea id="composer-steps" class="field__input post-composer__steps-input" name="steps_text" maxlength="60000" placeholder="فحصت الجهاز ومصدر التغذية...
قست الجهد على مدخل الشحن...
جرّبت تغيير القطعة وكانت النتيجة..."></textarea>
    </label>
    <p class="field__hint">هنعرض الخطوات في المنشور بشكل مرتب ومرقّم، من غير ما نكررها داخل التفاصيل.</p>
</section>
<?php endif; ?>
<section class="post-composer__section post-composer__attachments" id="composer-images-section" aria-label="الصور المرفقة">
    <div class="post-composer__section-heading"><div><span class="post-composer__step-kicker"><?= $isWorkshopUpload ? '01' : '05' ?></span><h2><?= $isWorkshopUpload ? 'صور العمل' : 'الصور والمخططات' ?></h2></div><span class="muted">حتى 8 صور</span></div>
    <label class="post-composer__upload-zone" for="composer-images">
        <span class="post-composer__upload-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 7.5A2.5 2.5 0 0 1 6.5 5h2l1.3-1.5h4.4L15.5 5h2A2.5 2.5 0 0 1 20 7.5v10a2.5 2.5 0 0 1-2.5 2.5h-11A2.5 2.5 0 0 1 4 17.5z"/><circle cx="12" cy="12.5" r="3.5"/><path d="M18 8h.01"/></svg></span>
        <strong><?= $isWorkshopUpload ? 'اختار صور شغلك' : 'اضغط هنا لاختيار الصور' ?></strong>
        <small><?= $isWorkshopUpload ? 'تقدر تختار أكتر من صورة وتراجعها قبل الحفظ.' : 'JPG أو PNG أو WEBP أو GIF — حتى 8 ميجابايت للصورة' ?></small>
        <input id="composer-images" class="post-composer__file-input" type="file" name="attachments[]" accept="image/jpeg,image/png,image/webp,image/gif" multiple <?= $isWorkshopUpload ? 'required' : '' ?> data-media-input>
    </label>
    <p class="field__hint post-composer__media-status" data-media-status role="status" aria-live="polite"></p>
    <div class="post-composer__media-grid" data-media-list aria-live="polite"></div>
</section>
<?php if ($isWorkshopUpload) : ?>
<section class="post-composer__section post-composer__writing post-composer__workshop-caption" id="workshop-caption-section">
    <div class="post-composer__section-heading"><div><span class="post-composer__step-kicker">02</span><h2>وصف العمل</h2></div><span class="muted">اختياري</span></div>
    <label class="field" for="composer-description"><span class="field__label">تفاصيل مختصرة عن الصور</span>
        <textarea id="composer-description" class="field__input post-composer__details post-composer__details--caption" name="description" maxlength="1000" data-composer-description placeholder="اكتب نوع الإصلاح أو العطل والنتيجة التي وصلت إليها..."></textarea>
    </label>
    <div class="post-composer__writing-footer"><span class="muted">الوصف اختياري؛ الصور هي الأساس في معرض أعمالك.</span><span class="muted" data-description-count>0 / 1000</span></div>
</section>
<?php endif; ?>
<dialog class="post-composer__crop-dialog" data-crop-dialog aria-labelledby="composer-crop-title">
    <div class="post-composer__crop-shell">
        <div class="post-composer__crop-head"><div><span class="post-composer__crop-kicker">تحرير الصورة</span><h2 id="composer-crop-title">قص الصورة</h2></div></div>
        <div class="post-composer__crop-viewport" data-crop-viewport><img alt="معاينة الصورة قبل القص" data-crop-image draggable="false"></div>
        <label class="post-composer__crop-zoom"><span>حجم الصورة</span><input type="range" min="1" max="3" step="0.01" value="1" data-crop-zoom></label>
        <p class="field__hint" data-crop-status>اسحب الصورة داخل الإطار، ثم احفظ القص.</p>
        <div class="post-composer__crop-actions">
            <button type="button" class="btn btn--secondary" data-crop-back>رجوع</button>
            <button type="button" class="btn btn--primary" data-crop-save>حفظ القص</button>
        </div>
    </div>
</dialog>
<div class="post-composer__submit-row">
    <span class="muted"><?= $isWorkshopUpload ? 'ستظهر الصور في طاولتك على ملفك الشخصي.' : 'راجع المحتوى والمرفقات قبل النشر.' ?></span>
    <button type="submit" class="btn btn--primary" data-publish-button><?= $isWorkshopUpload ? 'حفظ في طاولتي' : 'نشر المنشور' ?></button>
</div>
</form>
</div>
