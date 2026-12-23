<?php
$stepsText = (string) ($stepsText ?? '');
?>
<div class="container issue-edit-page">
    <header class="issue-edit-page__head">
        <a class="issue-back" href="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>">رجوع للمنشور</a>
        <h1>تعديل المنشور</h1>
    </header>
    <form method="post" action="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>/edit" class="card issue-edit-form">
        <?= $csrf() ?>
        <label class="field">
            <span class="field__label">وصف المنشور</span>
            <textarea class="field__input" name="description" rows="7" minlength="2" maxlength="10000" required><?= $e((string) $issue['description']) ?></textarea>
        </label>
        <label class="field">
            <span class="field__label">الفحوصات</span>
            <textarea class="field__input" name="steps_text" rows="6" maxlength="3029" placeholder="اكتب كل فحص في سطر مستقل"><?= $e($stepsText) ?></textarea>
            <small class="muted">كل سطر يتحول إلى فحص مرقّم مستقل. حتى 30 فحصًا، 100 حرف لكل فحص.</small>
        </label>
        <label class="field">
            <span class="field__label">القياسات والملاحظات (اختياري)</span>
            <textarea class="field__input" name="measurements" rows="3" maxlength="5000"><?= $e((string) ($issue['measurements'] ?? '')) ?></textarea>
        </label>
        <div class="issue-edit-form__actions">
            <a class="btn btn--secondary" href="<?= $e($baseUrl) ?>/issues/<?= (int) $issue['id'] ?>">إلغاء</a>
            <button class="btn btn--primary" type="submit">حفظ التعديلات</button>
        </div>
    </form>
</div>
