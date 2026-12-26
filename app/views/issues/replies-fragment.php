<div class="discussion-feed-page"
     data-has-more="<?= !empty($hasMoreReplies) ? '1' : '0' ?>"
     data-next-offset="<?= (int) $nextReplyOffset ?>"
     data-comment-start="<?= (int) $commentStart + count(array_filter($replies, static fn (array $item): bool => empty($item['parent_reply_id']))) ?>">
    <?php $commentNumber = (int) $commentStart; foreach ($replies as $reply) : ?>
        <?php require __DIR__ . '/reply-card.php'; ?>
    <?php endforeach; ?>
</div>
