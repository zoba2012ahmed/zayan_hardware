<?php
$rating = max(0.0, min(5.0, (float) $rating));
$filledStars = (int) round($rating);
?>
<div class="page-head"><h1 class="page-head__title">تقريري وسمعتي</h1><a class="btn btn--secondary" href="<?= $e($baseUrl) ?>/settings">رجوع للإعدادات</a></div>
<div class="container reputation-report">
    <section class="card reputation-report__hero">
        <div><span class="muted">تقييم التفاعل العام</span><div class="profile-interaction-rating"><span class="profile-interaction-rating__stars"><?= str_repeat('★', $filledStars) . str_repeat('☆', 5 - $filledStars) ?></span><strong><?= number_format($rating, 1) ?>/5</strong></div></div>
        <div><span class="muted">رتبتك الحالية</span><h2><?= $e($rank['label']) ?></h2><?php if ($rank['next_label'] !== null) : ?><p>متبقي <?= (int) $rank['points_to_next'] ?> نقطة للوصول إلى <?= $e($rank['next_label']) ?></p><?php else : ?><p>وصلت إلى أعلى رتبة مجتمعية.</p><?php endif; ?></div>
    </section>
    <section class="reputation-report__stats">
        <article class="card"><span>نقاط مكتسبة</span><strong><?= (int) $points['gained'] ?></strong></article>
        <article class="card"><span>نقاط مخصومة</span><strong><?= (int) $points['lost'] ?></strong></article>
        <article class="card"><span>إجمالي النقاط</span><strong><?= (int) $points['total'] ?></strong></article>
    </section>
    <section class="help-section"><h2 class="help-section__title">ردود تحتاج متابعتك</h2>
        <?php if (!$pendingResponses) : ?><div class="card empty-state"><p>لا توجد ردود تنتظر متابعتك حاليًا.</p></div>
        <?php else : ?><div class="settings-list"><?php foreach ($pendingResponses as $pending) : ?><a class="settings-row" href="<?= $e($baseUrl) ?>/issues/<?= (int) $pending['id'] ?>#discussion"><span class="settings-row__copy"><strong><?= $e($pending['title']) ?></strong><span>أقدم رد منتظر منذ <?= (int) floor((int) $pending['wait_minutes'] / 60) ?> ساعة</span></span><span>فتح المنشور ←</span></a><?php endforeach; ?></div><?php endif; ?>
    </section>
    <section class="help-section"><h2 class="help-section__title">تطور تقييم التفاعل</h2>
        <?php if (!$ratingTrend) : ?><div class="card empty-state"><p>سيظهر تطور التقييم بعد تسجيل أول نشاط مؤثر.</p></div>
        <?php else : ?><div class="card table-wrap"><table class="data-table"><thead><tr><th>الشهر</th><th>صافي التغير</th><th>الأحداث</th></tr></thead><tbody><?php foreach ($ratingTrend as $trend) : ?><tr><td><?= $e($trend['month']) ?></td><td><?= number_format((float) $trend['net_change'], 3) ?></td><td><?= (int) $trend['event_count'] ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
    </section>
    <section class="help-section"><h2 class="help-section__title">سجل تقييم التفاعل</h2>
        <?php if (!$ratingHistory) : ?><div class="card empty-state"><p>لا توجد أحداث تقييم مسجلة بعد.</p></div>
        <?php else : ?><div class="settings-list"><?php foreach ($ratingHistory as $event) : ?><article class="settings-row"><span class="settings-row__copy"><strong><?= $e($event['reason']) ?></strong><span><?= $e($event['created_at']) ?> · <?= $e($event['event_type']) ?></span></span><strong><?= ((float) $event['score_delta'] > 0 ? '+' : '') . number_format((float) $event['score_delta'], 3) ?></strong></article><?php endforeach; ?></div><?php endif; ?>
    </section>
    <section class="help-section"><h2 class="help-section__title">سجل نقاط المجتمع</h2>
        <?php if (!$pointHistory) : ?><div class="card empty-state"><p>لا توجد نقاط مسجلة بعد.</p></div>
        <?php else : ?><div class="settings-list"><?php foreach ($pointHistory as $event) : ?><article class="settings-row"><span class="settings-row__copy"><strong><?= $e($event['reason']) ?></strong><span><?= $e($event['created_at']) ?></span></span><strong><?= ((int) $event['points'] > 0 ? '+' : '') . (int) $event['points'] ?></strong></article><?php endforeach; ?></div><?php endif; ?>
    </section>
    <p class="muted">هذا التقرير خاص بصاحب الحساب. تقييم النجوم العام يعكس التفاعل والالتزام، ولا يمثل تقييم المهارة الفنية.</p>
</div>
