<?php
$initialContentType = $initialContentType ?? 'help_request';
$isWorkshopUpload = $initialContentType === 'work_showcase';
?>
<div class="page-head content-create-head">
    <div class="content-create-head__copy">
        <h1 class="page-head__title"><?= $isWorkshopUpload ? 'إضافة عمل إلى طاولتي' : 'إنشاء منشور' ?></h1>
        <?php if ($isWorkshopUpload) : ?>
        <p class="muted">ارفع صور العمل، وأضف وصفًا مختصرًا إذا أردت.</p>
        <?php endif; ?>
    </div>
    <a class="issue-back" href="<?= $e($baseUrl) ?><?= $isWorkshopUpload ? '/profile/' . rawurlencode((string) ($currentUser['username'] ?? '')) . '#workshop' : '/feed' ?>" aria-label="<?= $isWorkshopUpload ? 'العودة إلى طاولتي' : 'الرجوع للمنشورات' ?>" title="<?= $isWorkshopUpload ? 'العودة إلى طاولتي' : 'الرجوع للمنشورات' ?>">
        <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14m-7-7 7 7-7 7"/></svg>
    </a>
</div>
<div class="container content-create">
<form method="post" action="<?= $e($baseUrl) ?>/issues/create<?= $isWorkshopUpload ? '?type=work_showcase' : '' ?>" enctype="multipart/form-data" class="card issue-form post-composer" data-post-composer>
<?= $csrf() ?>
<?php if ($isWorkshopUpload) : ?>
<input type="hidden" name="content_type" value="work_showcase">

<?php else : ?>
<section class="post-composer__types-section">
    <div class="post-composer__section-heading"><div><h2>نوع المنشور</h2></div></div>
    <fieldset class="post-composer__types" aria-label="نوع المنشور">
        <legend class="sr-only">اختار نوع المنشور</legend>
        <label class="post-composer__type is-selected" data-type-card>
            <input type="radio" name="content_type" value="help_request" checked>
            <span class="post-composer__type-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M9.1 9a3 3 0 1 1 5.2 2c-1.2 1.1-2.3 1.5-2.3 3.2M12 18h.01"/><circle cx="12" cy="12" r="9"/></svg></span>
            <strong>طلب مساعدة</strong>
        </label>
        <label class="post-composer__type" data-type-card>
            <input type="radio" name="content_type" value="knowledge_share">
            <span class="post-composer__type-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 3v18M3 12h18M5.6 5.6l12.8 12.8M18.4 5.6 5.6 18.4"/></svg></span>
            <strong>مشاركة معلومة</strong>
        </label>
    </fieldset>
</section>
<section class="post-composer__section post-composer__writing post-composer__details-steps post-composer__main-field" id="composer-details-section">
    <div class="post-composer__section-heading post-composer__fault-heading">
        <div><span class="post-composer__step-kicker">02</span><h2>تفاصيل المنشور</h2></div>
    </div>
    <div class="post-composer__fault-editor">
        <label class="field post-composer__device-field" for="composer-device">
            <span class="field__label">الاسم</span>
            <input id="composer-device" class="field__input" type="text" name="device_model" maxlength="120" placeholder="مثال: iPhone 12 أو معالج Qualcomm" autocomplete="off" aria-label="اسم الجهاز أو القطعة">
        </label>
        <div class="post-composer__main-divider" aria-hidden="true"></div>
        <label class="field post-composer__description-field" for="composer-description">
            <span class="field__label">العطل</span>
            <textarea id="composer-description" class="field__input post-composer__details" name="description" minlength="10" maxlength="10000" required data-composer-description rows="2" placeholder="اكتب وصفًا واضحًا يساعد الفنيين على فهم العطل..."></textarea>
        </label>
        <div class="post-composer__steps-list" data-steps-list aria-label="خطوات الإصلاح" aria-live="polite"></div>
        <div class="post-composer__fault-tools">
            <span class="muted post-composer__fault-count" data-description-count>0 / 10000</span>
        </div>
    </div>
    <section class="post-composer__section post-composer__attachments post-composer__embedded-media" id="composer-images-section" aria-label="الصور المرفقة">
        <div class="post-composer__section-heading post-composer__media-heading">
            <div><h3>الصور</h3><span class="muted">حتى 8 صور</span></div>
            <label class="post-composer__gallery-trigger" for="composer-images" aria-label="إضافة صور" title="إضافة صور">
                <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><rect x="3" y="3" width="18" height="18" rx="3"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/></svg>
                <input id="composer-images" class="post-composer__file-input" type="file" name="attachments[]" accept="image/jpeg,image/png,image/webp,image/gif" multiple data-media-input>
            </label>
        </div>
        <p class="field__hint post-composer__media-status" data-media-status role="status" aria-live="polite"></p>
        <div class="post-composer__media-grid" data-media-list aria-live="polite"></div>
    </section>
</section>
<?php endif; ?>
<section class="post-composer__section post-composer__attachments" id="composer-images-section" aria-label="الصور المرفقة">
    <div class="post-composer__section-heading post-composer__media-heading">
        <div><span class="post-composer__step-kicker"><?= $isWorkshopUpload ? '01' : '04' ?></span><h2><?= $isWorkshopUpload ? 'صور العمل' : 'الصور' ?></h2></div>
    </div>
    <?php if ($isWorkshopUpload) : ?>
    <div class="post-composer__media-picker-row">
        <label class="post-composer__upload-zone" for="composer-images" aria-label="إضافة صور">
            <span class="post-composer__upload-icon post-composer__upload-plus" aria-hidden="true">+</span>
            <input id="composer-images" class="post-composer__file-input" type="file" name="attachments[]" accept="image/jpeg,image/png,image/webp,image/gif" multiple required data-media-input>
        </label>
        <span class="muted">حتى 8 صور</span>
    </div>
    <?php endif; ?>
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
<dialog class="post-composer__media-menu" data-media-menu aria-labelledby="composer-media-menu-title">
    <div class="post-composer__media-menu-shell">
        <div class="post-composer__media-menu-head">
            <h2 id="composer-media-menu-title">خيارات الصورة</h2>
            <button type="button" class="post-composer__media-menu-close" data-media-menu-close aria-label="إغلاق">×</button>
        </div>
        <img class="post-composer__media-menu-preview" data-media-menu-preview alt="معاينة الصورة المحددة">
        <div class="post-composer__media-menu-actions">
            <button type="button" data-media-preview>معاينة</button>
            <button type="button" data-media-crop>قص الصورة</button>
            <button type="button" data-media-primary>تعيين كأساسية</button>
            <button type="button" class="is-danger" data-media-delete>حذف الصورة</button>
        </div>
    </div>
</dialog>
<dialog class="post-composer__media-preview" data-media-preview-dialog aria-label="معاينة الصورة">
    <button type="button" class="post-composer__media-preview-close" data-media-preview-close aria-label="إغلاق المعاينة">×</button>
    <img data-media-preview-image alt="معاينة الصورة بالحجم الكامل">
</dialog>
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
    <button type="submit" class="btn btn--primary post-composer__publish-button" data-publish-button>
        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="m22 2-7 20-4-9-9-4 20-7ZM22 2 11 13"/></svg>
        <span data-publish-label><?= $isWorkshopUpload ? 'حفظ في طاولتي' : 'نشر' ?></span>
    </button>
</div>
</form>
</div>
