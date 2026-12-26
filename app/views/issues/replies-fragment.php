<div class="discussion-feed-page" data-current-status="<?= $e((string) $issue['status']) ?>"
     data-has-more="<?= !empty($hasMoreReplies) ? '1' : '0' ?>"
     data-next-offset="<?= (int) $nextReplyOffset ?>"
     data-after-id="<?= $replies ? max(array_map(static fn (array $item): int => (int) $item['id'], $replies)) : 0 ?>"
     data-comment-start="<?= (int) $commentStart + count(array_filter($replies, static fn (array $item): bool => empty($item['parent_reply_id']))) ?>">
    <?php $commentNumber = (int) $commentStart; foreach ($replies as $reply) : ?>
        <?php require __DIR__ . '/reply-card.php'; ?>
    <?php endforeach; ?>
</div>
