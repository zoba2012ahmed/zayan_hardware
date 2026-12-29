<div class="page-head">
    <h2 class="page-head__title">آخر المنشورات</h2>
</div>

<dialog class="post-detail-modal" id="post-detail-modal" aria-label="تفاصيل المنشور">
    <div class="post-detail-modal__bar">
        <strong>تفاصيل المنشور</strong>
        <button type="button" class="post-detail-modal__close" data-close-post-modal aria-label="إغلاق التفاصيل" title="إغلاق">×</button>
    </div>
    <iframe class="post-detail-modal__frame" id="post-detail-modal-frame" title="تفاصيل المنشور والتعليقات" loading="eager"></iframe>
</dialog>
<script src="<?= $e($baseUrl) ?>/js/post-modal.js" defer></script>

<div class="container feed-list">
    <?php if (!$issues) : ?>
        <div class="empty-state">
            <h2>لسه مفيش منشورات منشورة</h2>
            <p class="empty-state__text">لما الفنيين ينشروا طلبات مساعدة أو معلومات فنية أو نقاشات، هتظهر هنا.</p>
        </div>
    <?php else : ?>
        <?php foreach ($issues as $issue) : ?>
            <?php require __DIR__ . '/../partials/issue-card.php'; ?>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
