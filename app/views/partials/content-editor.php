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
<?php
$editorIcon = static function (string $name): string {
    $paths = [
        'smile' => '<circle cx="12" cy="12" r="10"/><path d="M8 14s1.5 2 4 2 4-2 4-2"/><path d="M9 9h.01M15 9h.01"/>',
        'paperclip' => '<path d="m21.44 11.05-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.82-2.83l8.49-8.48"/>',
    ];
    return '<svg class="ui-icon" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . ($paths[$name] ?? '') . '</svg>';
};
?>
<div class="content-editor<?= $editorCompact ? ' content-editor--compact' : '' ?>" data-content-editor data-existing-media="<?= $e($editorExistingMediaJson) ?>">
    <label class="field">
        <span class="field__label"><?= $e($editorLabel) ?></span>
        <textarea class="field__input" name="<?= $e($editorFieldName) ?>" data-content-textarea minlength="2" maxlength="<?= $editorMaxLength ?>" rows="<?= $editorRows ?>" placeholder="<?= $e($editorPlaceholder) ?>" <?= $editorRequired ? 'required' : '' ?>><?= $e($editorValue) ?></textarea>
        <?php if (!$editorCompact) : ?><small class="muted">لإدراج صورة داخل النص: اختارها، ثم اضغط «إدراج عند المؤشر». موضع العلامة داخل النص هو موضع الصورة عند العرض.</small><?php endif; ?>
    </label>
    <div class="content-editor__compact-tools">
        <button type="button" class="content-editor__tool" data-emoji-toggle aria-label="اختيار إيموجي" title="اختيار إيموجي" aria-expanded="false"><?= $editorIcon('smile') ?></button>
        <button type="button" class="content-editor__tool" data-open-files aria-label="إرفاق صورة أو مخطط" title="إرفاق صورة أو مخطط"><?= $editorIcon('paperclip') ?></button>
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
