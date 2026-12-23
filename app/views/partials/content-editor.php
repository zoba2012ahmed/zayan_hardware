<?php
$editorFieldName = $editorFieldName ?? 'body';
$editorLabel = $editorLabel ?? 'التفاصيل';
$editorPlaceholder = $editorPlaceholder ?? 'اكتب التفاصيل بوضوح...';
$editorValue = (string) ($editorValue ?? '');
$editorMaxLength = (int) ($editorMaxLength ?? 10000);
$editorRows = (int) ($editorRows ?? 5);
$editorRequired = (bool) ($editorRequired ?? true);
$editorCompact = (bool) ($editorCompact ?? false);
$editorMaxFiles = max(1, min(8, (int) ($editorMaxFiles ?? 8)));
$editorExistingMedia = [];
foreach (($attachments ?? []) as $attachment) {
    $mediaId = (int) ($attachment['id'] ?? 0);
    $mediaType = (string) ($attachment['mime_type'] ?? '');
    if ($mediaId > 0 && (str_starts_with($mediaType, 'image/') || $mediaType === 'application/pdf')) {
        $editorExistingMedia[(string) $mediaId] = [
            'url' => $baseUrl . '/attachments/' . $mediaId,
            'type' => $mediaType === 'application/pdf' ? 'pdf' : 'image',
        ];
    }
}
$editorExistingMediaJson = json_encode(
    $editorExistingMedia,
    JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
) ?: '{}';
?>
<div class="content-editor<?= $editorCompact ? ' content-editor--compact' : '' ?>" data-content-editor data-existing-media="<?= $e($editorExistingMediaJson) ?>">
    <label class="field">
        <span class="field__label"><?= $e($editorLabel) ?></span>
        <textarea class="field__input" name="<?= $e($editorFieldName) ?>" data-content-textarea minlength="2" maxlength="<?= $editorMaxLength ?>" rows="<?= $editorRows ?>" placeholder="<?= $e($editorPlaceholder) ?>" <?= $editorRequired ? 'required' : '' ?>><?= $e($editorValue) ?></textarea>
        <?php if (!$editorCompact) : ?><small class="muted">لإدراج صورة داخل النص: اختارها، ثم اضغط «إدراج عند المؤشر». موضع العلامة داخل النص هو موضع الصورة عند العرض.</small><?php endif; ?>
    </label>
    <div class="content-editor__compact-tools">
        <button type="button" class="content-editor__tool" data-emoji-toggle aria-label="إضافة إيموجي">😀</button>
        <button type="button" class="content-editor__tool" data-open-files aria-label="إرفاق صورة أو مخطط">📎</button>
        <div class="content-editor__emoji-picker" data-emoji-picker hidden>
            <?php foreach (['😀', '👍', '❤️', '🙏', '😂', '🔥', '🔧', '📱', '⚡', '💡', '✅', '👀'] as $emoji) : ?>
                <button type="button" data-insert-emoji="<?= $e($emoji) ?>" aria-label="إضافة <?= $e($emoji) ?>"><?= $e($emoji) ?></button>
            <?php endforeach; ?>
        </div>
    </div>
    <label class="field content-editor__file-field">
        <span class="field__label">إضافة صور أو مخططات</span>
        <input class="field__input" type="file" data-content-files data-max-files="<?= $editorMaxFiles ?>" name="attachments[]" accept="image/jpeg,.jpg,.jpeg,.png,.webp,.gif,application/pdf,.pdf" <?= $editorMaxFiles > 1 ? "multiple" : "" ?>>
        <small class="muted">حتى <?= $editorMaxFiles ?> ملف، بحد أقصى 8 ميجابايت لكل ملف. الصور وPDF فقط.</small>
    </label>
    <div class="content-editor__previews" data-content-previews></div>
    <div data-content-token-inputs></div>
</div>
