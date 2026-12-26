<div class="discussion-feed-page" data-current-status="<?= $e((string) $issue['status']) ?>"
     data-views-count="<?= (int) $engagement['views_count'] ?>"
     data-likes-count="<?= (int) $engagement['likes_count'] ?>"
     data-comments-count="<?= (int) $engagement['comments_count'] ?>"
     data-replies-count="<?= (int) $engagement['replies_count'] ?>"
     data-has-more="<?= !empty($hasMoreReplies) ? '1' : '0' ?>"
     data-next-offset="<?= (int) $nextReplyOffset ?>"
     data-after-id="<?= $replies ? max(array_map(static fn (array $item): int => (int) $item['id'], $replies)) : 0 ?>"
     data-comment-start="<?= (int) $commentStart + count(array_filter($replies, static fn (array $item): bool => empty($item['parent_reply_id']))) ?>">
    <?php $commentNumber = (int) $commentStart; foreach ($replies as $reply) : ?>
        <?php require __DIR__ . '/reply-card.php'; ?>
    <?php endforeach; ?>
</div>
