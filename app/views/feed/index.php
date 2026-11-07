<section class="zh-feed-hero" aria-labelledby="zh-feed-title">
    <div class="zh-feed-hero__copy">
        <span class="zh-feed-eyebrow">مجتمع ZAYAN للهاردوير</span>
        <h1 id="zh-feed-title">كل مشكلة وراها خبرة،<br><span>وكل خبرة تستحق المشاركة.</span></h1>
        <p>مساحة تجمع فنيي الهاردوير لتبادل المعرفة، وتشخيص الأعطال، وتوثيق التجارب العملية.</p>
        <div class="zh-feed-hero__actions">
            <a class="zh-button zh-button--primary" href="<?= $e($baseUrl) ?>/issues/create">＋ ابدأ مشاركة</a>
            <a class="zh-button zh-button--quiet" href="<?= $e($baseUrl) ?>/search">استكشف المشاركات</a>
        </div>
    </div>
    <div class="zh-feed-hero__mark" aria-hidden="true"><span class="zh-feed-hero__chip">ZH</span><span class="zh-feed-hero__orbit zh-feed-hero__orbit--one"></span><span class="zh-feed-hero__orbit zh-feed-hero__orbit--two"></span><span class="zh-feed-hero__circuit">⌁</span></div>
</section>
<section class="zh-feed-section" aria-labelledby="zh-feed-list-title">
    <div class="zh-feed-section__head"><div><span class="zh-feed-eyebrow">COMMUNITY FEED</span><h2 id="zh-feed-list-title">آخر المشاركات</h2><p>تابع الأسئلة والخبرات الجديدة من مجتمع الهاردوير.</p></div><a class="zh-feed-create-link" href="<?= $e($baseUrl) ?>/issues/create">＋ مشاركة جديدة</a></div>
    <div class="container feed-list zh-feed-list">
        <?php if (!$issues) : ?>
            <div class="empty-state zh-feed-empty"><span class="zh-feed-empty__icon" aria-hidden="true">⌁</span><h2>لسه مفيش مشاركات منشورة</h2><p class="empty-state__text">ابدأ أول نقاش أو شارك معلومة فنية عشان تبني معرفة تفيد المجتمع.</p><a class="zh-button zh-button--primary" href="<?= $e($baseUrl) ?>/issues/create">اكتب أول مشاركة</a></div>
        <?php else : ?>
            <?php foreach ($issues as $issue) : ?><?php require __DIR__ . '/../partials/issue-card.php'; ?><?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>