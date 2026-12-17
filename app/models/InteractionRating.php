<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use PDO;

final class InteractionRating extends Model
{
    private const EVENT_TYPES = [
        'timely_reply', 'owner_follow_up', 'accepted_solution',
        'like_given', 'like_received', 'qualifying_comment', 'response_overdue', 'manual_adjustment',
    ];

    public static function record(
        PDO $pdo,
        int $userId,
        ?int $sourceUserId,
        string $eventType,
        string $sourceType,
        ?int $sourceId,
        string $eventKey,
        float $delta,
        string $reason
    ): bool {
        if ($userId < 1 || !in_array($eventType, self::EVENT_TYPES, true)
            || $sourceType === '' || strlen($sourceType) > 40
            || $eventKey === '' || strlen($eventKey) > 190
            || $delta < -2.0 || $delta > 2.0
            || mb_strlen($reason) > 255) {
            throw new \InvalidArgumentException('Invalid interaction-rating event.');
        }
        $stmt = $pdo->prepare(
            'INSERT IGNORE INTO interaction_rating_events
                (user_id, source_user_id, event_type, source_type, source_id, source_event_key, score_delta, reason)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $userId,
            $sourceUserId,
            $eventType,
            $sourceType,
            $sourceId,
            $eventKey,
            number_format($delta, 3, '.', ''),
            $reason,
        ]);
        return $stmt->rowCount() === 1;
    }

    public static function history(int $userId, int $limit = 50): array
    {
        $limit = max(1, min(100, $limit));
        $stmt = self::db()->prepare(
            'SELECT event_type, source_type, source_id, score_delta, reason, created_at
             FROM interaction_rating_events WHERE user_id = ?
             ORDER BY created_at DESC, id DESC LIMIT ' . $limit
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public static function monthlyTrend(int $userId): array
    {
        $stmt = self::db()->prepare(
            "SELECT DATE_FORMAT(created_at, '%Y-%m') AS month,
                    SUM(score_delta) AS net_change, COUNT(*) AS event_count
             FROM interaction_rating_events
             WHERE user_id = ? AND created_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 12 MONTH)
             GROUP BY DATE_FORMAT(created_at, '%Y-%m')
             ORDER BY month ASC"
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    /** Award both sides of a like once, with pair cooldown and daily anti-farming caps. */
    public static function recordLikePair(
        PDO $pdo,
        int $actorId,
        int $ownerId,
        string $sourceType,
        int $sourceId,
        string $eventKey
    ): bool {
        if ($actorId < 1 || $ownerId < 1 || $actorId === $ownerId) return false;

        $pair = $pdo->prepare(
            "SELECT COUNT(*) FROM interaction_rating_events
             WHERE ((user_id = ? AND source_user_id = ?) OR (user_id = ? AND source_user_id = ?))
               AND event_type IN ('like_given','like_received')
               AND created_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 7 DAY)"
        );
        $pair->execute([$actorId, $ownerId, $ownerId, $actorId]);
        if ((int) $pair->fetchColumn() > 0) return false;

        $daily = $pdo->prepare(
            "SELECT COUNT(*) FROM interaction_rating_events
             WHERE user_id = ? AND event_type = 'like_given'
               AND created_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 DAY)"
        );
        $daily->execute([$actorId]);
        if ((int) $daily->fetchColumn() >= 5) return false;

        $given = self::record($pdo, $actorId, $ownerId, 'like_given', $sourceType, $sourceId, $eventKey . ':given', 0.005, 'إعجاب مفيد تم منحه');
        $received = self::record($pdo, $ownerId, $actorId, 'like_received', $sourceType, $sourceId, $eventKey . ':received', 0.010, 'إعجاب مفيد تم استلامه');
        return $given && $received;
    }

    /** Reverse only a like bonus that was actually recorded for this like row. */
    public static function recordLikeRemovalPair(PDO $pdo, int $actorId, int $ownerId, string $sourceType, int $sourceId, string $eventKey): void
    {
        $check = $pdo->prepare('SELECT COUNT(*) FROM interaction_rating_events WHERE source_event_key IN (?, ?)');
        $check->execute([$eventKey . ':given', $eventKey . ':received']);
        if ((int) $check->fetchColumn() !== 2) return;
        self::record($pdo, $actorId, $ownerId, 'like_given', $sourceType, $sourceId, $eventKey . ':unliked:given', -0.005, 'إلغاء إعجاب تم منحه');
        self::record($pdo, $ownerId, $actorId, 'like_received', $sourceType, $sourceId, $eventKey . ':unliked:received', -0.010, 'إلغاء إعجاب تم استلامه');
    }
}
