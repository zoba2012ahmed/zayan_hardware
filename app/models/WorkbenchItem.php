<?php
declare(strict_types=1);
namespace App\Models;
use App\Core\Model;
final class WorkbenchItem extends Model
{
    public static function forProfile(int $profileUserId, ?int $viewerId): array
    {
        $stmt = self::db()->prepare(
            "SELECT wi.id, wi.user_id, wi.caption, wi.description, wi.image_path, wi.mime_type,
                    wi.file_size, wi.visibility, wi.created_at, wi.updated_at,
                    u.username, u.display_name,
                    (SELECT COUNT(*) FROM workbench_item_likes l WHERE l.item_id = wi.id) AS like_count,
                    (SELECT COUNT(*) FROM workbench_item_comments c WHERE c.item_id = wi.id AND c.deleted_at IS NULL) AS comment_count,
                    EXISTS(SELECT 1 FROM workbench_item_likes mine WHERE mine.item_id = wi.id AND mine.user_id = ?) AS viewer_liked
             FROM workbench_items wi JOIN users u ON u.id = wi.user_id
             WHERE wi.user_id = ? AND wi.deleted_at IS NULL
               AND (wi.visibility = 'public' OR wi.user_id = ?)
             ORDER BY wi.created_at DESC, wi.id DESC LIMIT 30"
        );
        $stmt->execute([$viewerId ?? 0, $profileUserId, $viewerId ?? 0]);
        return $stmt->fetchAll();
    }

    public static function commentsForItems(array $itemIds): array
    {
        $itemIds = array_values(array_unique(array_filter($itemIds, static fn ($id): bool => is_int($id) && $id > 0)));
        if (!$itemIds) return [];
        $placeholders = implode(',', array_fill(0, count($itemIds), '?'));
        $stmt = self::db()->prepare(
            "SELECT c.id, c.item_id, c.user_id, c.body, c.created_at, u.username, u.display_name, wi.user_id AS item_owner_id
             FROM workbench_item_comments c JOIN users u ON u.id = c.user_id JOIN workbench_items wi ON wi.id = c.item_id
             WHERE c.item_id IN ({$placeholders}) AND c.deleted_at IS NULL
             ORDER BY c.created_at ASC, c.id ASC"
        );
        $stmt->execute($itemIds);
        $grouped = [];
        foreach ($stmt->fetchAll() as $comment) $grouped[(int) $comment['item_id']][] = $comment;
        return $grouped;
    }

    public static function create(int $userId, string $path, string $mime, int $size, string $caption, string $description): int
    {
        $stmt = self::db()->prepare(
            "INSERT INTO workbench_items (user_id, caption, description, image_path, mime_type, file_size, visibility)
             VALUES (?, ?, ?, ?, ?, ?, 'public')"
        );
        $stmt->execute([$userId, $caption !== '' ? $caption : null, $description !== '' ? $description : null, $path, $mime, $size]);
        return (int) self::db()->lastInsertId();
    }

    public static function itemForOwner(int $itemId, int $userId): ?array
    {
        $stmt = self::db()->prepare(
            'SELECT id, user_id, image_path, mime_type, file_size, visibility
             FROM workbench_items WHERE id = ? AND user_id = ? AND deleted_at IS NULL LIMIT 1'
        );
        $stmt->execute([$itemId, $userId]);
        return $stmt->fetch() ?: null;
    }

    public static function imageForViewer(int $itemId, ?int $viewerId): ?array
    {
        $stmt = self::db()->prepare(
            "SELECT id, user_id, image_path, mime_type, visibility FROM workbench_items
             WHERE id = ? AND deleted_at IS NULL AND (visibility = 'public' OR user_id = ?) LIMIT 1"
        );
        $stmt->execute([$itemId, $viewerId ?? 0]);
        return $stmt->fetch() ?: null;
    }

    public static function updateDetails(int $itemId, int $userId, string $caption, string $description): void
    {
        $stmt = self::db()->prepare(
            'UPDATE workbench_items SET caption = ?, description = ?, updated_at = UTC_TIMESTAMP()
             WHERE id = ? AND user_id = ? AND deleted_at IS NULL'
        );
        $stmt->execute([$caption !== '' ? $caption : null, $description !== '' ? $description : null, $itemId, $userId]);
        if ($stmt->rowCount() < 1 && self::itemForOwner($itemId, $userId) === null) throw new \DomainException('workbench_item_not_owned');
    }

    public static function setVisibility(int $itemId, int $userId, string $visibility): void
    {
        if (!in_array($visibility, ['public', 'private'], true)) throw new \DomainException('invalid_visibility');
        $stmt = self::db()->prepare(
            'UPDATE workbench_items SET visibility = ?, updated_at = UTC_TIMESTAMP()
             WHERE id = ? AND user_id = ? AND deleted_at IS NULL'
        );
        $stmt->execute([$visibility, $itemId, $userId]);
        if ($stmt->rowCount() < 1 && self::itemForOwner($itemId, $userId) === null) throw new \DomainException('workbench_item_not_owned');
    }

    public static function softDelete(int $itemId, int $userId): string
    {
        $item = self::itemForOwner($itemId, $userId);
        if ($item === null) throw new \DomainException('workbench_item_not_owned');
        self::db()->prepare(
            'UPDATE workbench_items SET deleted_at = UTC_TIMESTAMP(), updated_at = UTC_TIMESTAMP()
             WHERE id = ? AND user_id = ? AND deleted_at IS NULL'
        )->execute([$itemId, $userId]);
        return (string) $item['image_path'];
    }

    public static function toggleLike(int $itemId, int $userId): bool
    {
        $pdo = self::db();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT user_id, visibility FROM workbench_items WHERE id = ? AND deleted_at IS NULL FOR UPDATE");
            $stmt->execute([$itemId]);
            $item = $stmt->fetch();
            if (!$item || $item['visibility'] !== 'public' || (int) $item['user_id'] === $userId) throw new \DomainException('workbench_like_not_allowed');
            $stmt = $pdo->prepare('SELECT id FROM workbench_item_likes WHERE item_id = ? AND user_id = ? FOR UPDATE');
            $stmt->execute([$itemId, $userId]);
            $existingLikeId = $stmt->fetchColumn();
            if ($existingLikeId) {
                InteractionRating::recordLikeRemovalPair($pdo, $userId, (int) $item['user_id'], 'workbench_item', $itemId, 'workbench-like:' . (int) $existingLikeId);
                $pdo->prepare('DELETE FROM workbench_item_likes WHERE id = ?')->execute([(int) $existingLikeId]);
                $liked = false;
            } else {
                $pdo->prepare('INSERT INTO workbench_item_likes (item_id, user_id) VALUES (?, ?)')->execute([$itemId, $userId]);
                $likeId = (int) $pdo->lastInsertId();
                InteractionRating::recordLikePair($pdo, $userId, (int) $item['user_id'], 'workbench_item', $itemId, 'workbench-like:' . $likeId);
                $liked = true;
            }
            $pdo->commit();
            return $liked;
        } catch (\Throwable $error) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $error;
        }
    }

    public static function addComment(int $itemId, int $userId, string $body): int
    {
        $pdo = self::db();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT user_id FROM workbench_items WHERE id = ? AND visibility = 'public' AND deleted_at IS NULL FOR UPDATE");
            $stmt->execute([$itemId]);
            $ownerId = $stmt->fetchColumn();
            if ($ownerId === false) throw new \DomainException('workbench_item_unavailable');
            $insert = $pdo->prepare('INSERT INTO workbench_item_comments (item_id, user_id, body) VALUES (?, ?, ?)');
            $insert->execute([$itemId, $userId, $body]);
            $commentId = (int) $pdo->lastInsertId();
            if ((int) $ownerId !== $userId) {
                InteractionRating::record(
                    $pdo, $userId, (int) $ownerId, 'qualifying_comment', 'workbench_item', $itemId,
                    'workbench-item:' . $itemId . ':qualifying-comment:user:' . $userId, 0.005,
                    'مساهمة نقاشية واحدة على العمل'
                );
            }
            $pdo->commit();
            return $commentId;
        } catch (\Throwable $error) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $error;
        }
    }

    public static function deleteComment(int $commentId, int $actorId): void
    {
        $stmt = self::db()->prepare(
            "UPDATE workbench_item_comments c JOIN workbench_items wi ON wi.id = c.item_id
             SET c.deleted_at = UTC_TIMESTAMP(), c.updated_at = UTC_TIMESTAMP()
             WHERE c.id = ? AND c.deleted_at IS NULL AND (c.user_id = ? OR wi.user_id = ?)"
        );
        $stmt->execute([$commentId, $actorId, $actorId]);
        if ($stmt->rowCount() !== 1) throw new \DomainException('workbench_comment_not_deletable');
    }

    public static function commentOwnerUsername(int $commentId): ?string
    {
        $stmt = self::db()->prepare('SELECT owner.username FROM workbench_item_comments c JOIN workbench_items wi ON wi.id = c.item_id JOIN users owner ON owner.id = wi.user_id WHERE c.id = ? LIMIT 1');
        $stmt->execute([$commentId]);
        $value = $stmt->fetchColumn();
        return $value === false ? null : (string) $value;
    }

    public static function ownerUsername(int $itemId): ?string
    {
        $stmt = self::db()->prepare('SELECT u.username FROM workbench_items wi JOIN users u ON u.id = wi.user_id WHERE wi.id = ? LIMIT 1');
        $stmt->execute([$itemId]);
        $value = $stmt->fetchColumn();
        return $value === false ? null : (string) $value;
    }
}
