<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

final class InteractionRating
{
    private const EVENT_TYPES = [
        'timely_reply', 'owner_follow_up', 'accepted_solution',
        'like_given', 'like_received', 'response_overdue', 'manual_adjustment',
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
        )->execute([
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

    /** Award both sides of a like once, with pair cooldown and daily anti-farming caps. */
    public static function recordLikePair(
        PDO $pdo,
        int $actorId,
        int $ownerId,
        string $sourceType,
        int $sourceId,
        string $eventKey
    ): void {
        if ($actorId < 1 || $ownerId < 1 || $actorId === $ownerId) return;

        $pair = $pdo->prepare(
            "SELECT COUNT(*) FROM interaction_rating_events
             WHERE ((user_id = ? AND source_user_id = ?) OR (user_id = ? AND source_user_id = ?))
               AND event_type IN ('like_given','like_received')
               AND created_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 7 DAY)"
        );
        $pair->execute([$actorId, $ownerId, $ownerId, $actorId]);
        if ((int) $pair->fetchColumn() > 0) return;

        $daily = $pdo->prepare(
            "SELECT COUNT(*) FROM interaction_rating_events
             WHERE user_id = ? AND event_type = 'like_given'
               AND created_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 DAY)"
        );
        $daily->execute([$actorId]);
        if ((int) $daily->fetchColumn() >= 5) return;

        self::record($pdo, $actorId, $ownerId, 'like_given', $sourceType, $sourceId, $eventKey . ':given', 0.005, 'إعجاب مفيد تم منحه');
        self::record($pdo, $ownerId, $actorId, 'like_received', $sourceType, $sourceId, $eventKey . ':received', 0.010, 'إعجاب مفيد تم استلامه');
    }
}
