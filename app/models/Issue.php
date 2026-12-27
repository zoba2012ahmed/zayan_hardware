<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Issue extends Model
{
    /** Check the optional likes table without making profile reads depend on it. */
    private static ?bool $issueLikesAvailable = null;
    private static ?bool $reputationScoreAvailable = null;

    private static function reputationScoreColumnExists(): bool
    {
        if (self::$reputationScoreAvailable !== null) return self::$reputationScoreAvailable;
        $stmt = self::db()->query(
            "SELECT COUNT(*) FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'reputation_events' AND COLUMN_NAME = 'score_delta'"
        );
        self::$reputationScoreAvailable = (int) $stmt->fetchColumn() === 1;
        return self::$reputationScoreAvailable;
    }

    private static function issueLikesTableExists(): bool
    {
        if (self::$issueLikesAvailable !== null) return self::$issueLikesAvailable;
        $stmt = self::db()->query(
            "SELECT COUNT(*) FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'issue_likes' AND TABLE_TYPE = 'BASE TABLE'"
        );
        self::$issueLikesAvailable = (int) $stmt->fetchColumn() === 1;
        return self::$issueLikesAvailable;
    }

    public static function find(int $id): ?array
    {
        $stmt = self::db()->prepare(
            'SELECT i.*, u.username, u.display_name AS author_name, u.role AS author_role,
                    u.avatar_key AS author_avatar_key, u.avatar_path AS author_avatar_path,
                    dm.display_name AS manufacturer_name, dm.slug AS manufacturer_slug,
                    dm.logo_path AS manufacturer_logo_path,
                    m.commercial_name AS model_commercial_name, m.model_code AS model_code,
                    (SELECT COUNT(*) FROM issue_replies r WHERE r.issue_id = i.id AND r.deleted_at IS NULL) AS reply_count,
                    (SELECT ir.id FROM issue_results ir WHERE ir.issue_id = i.id ORDER BY ir.created_at DESC, ir.id DESC LIMIT 1) AS latest_result_id,
                    (SELECT ir.review_status FROM issue_results ir WHERE ir.issue_id = i.id ORDER BY ir.created_at DESC, ir.id DESC LIMIT 1) AS latest_result_review,
                    (SELECT ir.was_repaired FROM issue_results ir WHERE ir.issue_id = i.id ORDER BY ir.created_at DESC, ir.id DESC LIMIT 1) AS latest_was_repaired,
                    (SELECT ir.final_cause FROM issue_results ir WHERE ir.issue_id = i.id ORDER BY ir.created_at DESC, ir.id DESC LIMIT 1) AS latest_final_cause,
                    (SELECT ir.repair_action FROM issue_results ir WHERE ir.issue_id = i.id ORDER BY ir.created_at DESC, ir.id DESC LIMIT 1) AS latest_repair_action,
                    (SELECT ir.submitted_by FROM issue_results ir WHERE ir.issue_id = i.id ORDER BY ir.created_at DESC, ir.id DESC LIMIT 1) AS latest_result_submitter
             FROM issues i
             JOIN users u ON u.id = i.user_id
             LEFT JOIN device_manufacturers dm ON dm.id = i.manufacturer_id
             LEFT JOIN device_models m ON m.id = i.device_model_id
             WHERE i.id = ? AND i.deleted_at IS NULL LIMIT 1'
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /** Fetch real help requests for the feed; demo fixtures must not be shown to members. */
    public static function feed(int $limit = 50): array
    {
        $limit = max(1, min(100, $limit));
        $stmt = self::db()->prepare(
            "SELECT i.id, i.user_id, i.title, i.content_type, i.device_model AS device, i.category, i.description,
                    i.details_mode, i.audio_path, i.audio_duration_ms, i.audio_trim_start_ms, i.audio_trim_end_ms,
                    dm.display_name AS manufacturer_name, m.commercial_name AS model_commercial_name, m.model_code AS model_code,
                    i.status, i.created_at, u.display_name AS author, u.username, u.role,
                    u.avatar_key AS author_avatar_key, u.avatar_path AS author_avatar_path,
                    (SELECT COUNT(*) FROM issue_replies r
                     WHERE r.issue_id = i.id AND r.deleted_at IS NULL) AS comments
             FROM issues i
              JOIN users u ON u.id = i.user_id
              LEFT JOIN device_manufacturers dm ON dm.id = i.manufacturer_id
              LEFT JOIN device_models m ON m.id = i.device_model_id
              WHERE i.deleted_at IS NULL AND i.content_type <> 'work_showcase'
              ORDER BY i.created_at DESC, i.id DESC
             LIMIT " . $limit
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** Create one of the supported post types while keeping existing issue IDs and relations intact. */
    public static function create(int $userId, string $type, string $title, ?string $deviceModel, ?string $category, string $description, string $measurements, array $steps = []): int
    {
        if (!in_array($type, ['help_request', 'knowledge_share', 'work_showcase'], true)) {
            throw new \\DomainException('invalid_content_type');
        }

        $stmt = self::db()->prepare(
            "INSERT INTO issues (user_id, content_type, title, device_model, category, description, measurements, steps_json, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'open')"
        );
        $stmt->execute([
            $userId,
            $type,
            $title,
            $deviceModel !== '' ? $deviceModel : null,
            $category !== '' ? $category : null,
            $description,
            $measurements !== '' ? $measurements : null,
            $steps !== [] ? json_encode($steps, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) : null,
        ]);
        $issueId = (int) self::db()->lastInsertId();
        self::db()->prepare('INSERT INTO issue_followers (issue_id, user_id) VALUES (?, ?)')
            ->execute([$issueId, $userId]);
        return $issueId;
    }

    /** Increment the aggregate view counter; no viewer identity is stored. */
    public static function recordView(int $issueId): void
    {
        self::db()->prepare('UPDATE issues SET views_count = views_count + 1 WHERE id = ? AND deleted_at IS NULL')
            ->execute([$issueId]);
    }

    /** Aggregate counts and the current member's private interaction state. */
    public static function ensureOwnerFollow(int $issueId): void
    {
        self::db()->prepare(
            'INSERT IGNORE INTO issue_followers (issue_id, user_id)
             SELECT id, user_id FROM issues WHERE id = ? AND deleted_at IS NULL'
        )->execute([$issueId]);
    }

    public static function postEngagement(int $issueId, int $viewerId): array
    {
        $stmt = self::db()->prepare(
            'SELECT
                i.views_count,
                (SELECT COUNT(*) FROM issue_likes l WHERE l.issue_id = i.id) AS likes_count,
                (SELECT COUNT(*) FROM issue_replies r WHERE r.issue_id = i.id AND r.parent_reply_id IS NULL AND r.deleted_at IS NULL) AS comments_count,
                (SELECT COUNT(*) FROM issue_replies r WHERE r.issue_id = i.id AND r.parent_reply_id IS NOT NULL AND r.deleted_at IS NULL) AS replies_count,
                (SELECT COUNT(*) FROM issue_followers f WHERE f.issue_id = i.id) AS followers_count,
                EXISTS(SELECT 1 FROM issue_likes l WHERE l.issue_id = i.id AND l.user_id = ?) AS liked_by_viewer,
                EXISTS(SELECT 1 FROM issue_bookmarks b WHERE b.issue_id = i.id AND b.user_id = ?) AS bookmarked_by_viewer,
                EXISTS(SELECT 1 FROM issue_followers f WHERE f.issue_id = i.id AND f.user_id = ?) AS followed_by_viewer
             FROM issues i WHERE i.id = ? AND i.deleted_at IS NULL LIMIT 1'
        );
        $stmt->execute([$viewerId, $viewerId, $viewerId, $issueId]);
        $row = $stmt->fetch() ?: [];
        return [
            'views_count' => (int) ($row['views_count'] ?? 0),
            'likes_count' => (int) ($row['likes_count'] ?? 0),
            'comments_count' => (int) ($row['comments_count'] ?? 0),
            'replies_count' => (int) ($row['replies_count'] ?? 0),
            'followers_count' => (int) ($row['followers_count'] ?? 0),
            'liked_by_viewer' => (bool) ($row['liked_by_viewer'] ?? false),
            'bookmarked_by_viewer' => (bool) ($row['bookmarked_by_viewer'] ?? false),
            'followed_by_viewer' => (bool) ($row['followed_by_viewer'] ?? false),
        ];
    }

    public static function followerIds(int $issueId): array
    {
        $stmt = self::db()->prepare('SELECT user_id FROM issue_followers WHERE issue_id = ?');
        $stmt->execute([$issueId]);
        return array_map('intval', $stmt->fetchAll(\PDO::FETCH_COLUMN));
    }

    public static function togglePostLike(int $issueId, int $userId): bool
    {
        $pdo = self::db();
        $pdo->beginTransaction();
        try {
            $issue = $pdo->prepare('SELECT user_id FROM issues WHERE id = ? AND deleted_at IS NULL FOR UPDATE');
            $issue->execute([$issueId]);
            $ownerId = $issue->fetchColumn();
            if ($ownerId === false) throw new \DomainException('issue_not_found');
            if ((int) $ownerId === $userId) throw new \DomainException('cannot_like_own_post');
            $existing = $pdo->prepare('SELECT 1 FROM issue_likes WHERE issue_id = ? AND user_id = ? FOR UPDATE');
            $existing->execute([$issueId, $userId]);
            if ($existing->fetchColumn()) {
                $pdo->prepare('DELETE FROM issue_likes WHERE issue_id = ? AND user_id = ?')->execute([$issueId, $userId]);
                $liked = false;
            } else {
                $pdo->prepare('INSERT INTO issue_likes (issue_id, user_id) VALUES (?, ?)')->execute([$issueId, $userId]);
                $liked = true;
            }
            $pdo->commit();
            return $liked;
        } catch (\Throwable $error) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $error;
        }
    }

    public static function toggleBookmark(int $issueId, int $userId): bool
    {
        $pdo = self::db();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT id FROM issues WHERE id = ? AND deleted_at IS NULL FOR UPDATE');
            $stmt->execute([$issueId]);
            if (!$stmt->fetchColumn()) throw new \DomainException('issue_not_found');
            $stmt = $pdo->prepare('SELECT 1 FROM issue_bookmarks WHERE issue_id = ? AND user_id = ? FOR UPDATE');
            $stmt->execute([$issueId, $userId]);
            if ($stmt->fetchColumn()) {
                $pdo->prepare('DELETE FROM issue_bookmarks WHERE issue_id = ? AND user_id = ?')->execute([$issueId, $userId]);
                $saved = false;
            } else {
                $pdo->prepare('INSERT INTO issue_bookmarks (issue_id, user_id) VALUES (?, ?)')->execute([$issueId, $userId]);
                $saved = true;
            }
            $pdo->commit();
            return $saved;
        } catch (\Throwable $error) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $error;
        }
    }

    public static function toggleFollow(int $issueId, int $userId): bool
    {
        $pdo = self::db();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT user_id FROM issues WHERE id = ? AND deleted_at IS NULL FOR UPDATE');
            $stmt->execute([$issueId]);
            $ownerId = $stmt->fetchColumn();
            if ($ownerId === false) throw new \DomainException('issue_not_found');
            if ((int) $ownerId === $userId) {
                $pdo->prepare('INSERT IGNORE INTO issue_followers (issue_id, user_id) VALUES (?, ?)')->execute([$issueId, $userId]);
                $pdo->commit();
                return true;
            }
            $stmt = $pdo->prepare('SELECT 1 FROM issue_followers WHERE issue_id = ? AND user_id = ? FOR UPDATE');
            $stmt->execute([$issueId, $userId]);
            if ($stmt->fetchColumn()) {
                $pdo->prepare('DELETE FROM issue_followers WHERE issue_id = ? AND user_id = ?')->execute([$issueId, $userId]);
                $following = false;
            } else {
                $pdo->prepare('INSERT INTO issue_followers (issue_id, user_id) VALUES (?, ?)')->execute([$issueId, $userId]);
                $following = true;
            }
            $pdo->commit();
            return $following;
        } catch (\Throwable $error) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $error;
        }
    }

    public static function addAttachment(int $issueId, int $userId, string $filePath, string $mimeType, int $fileSize, bool $isInline = false): int
    {
        $stmt = self::db()->prepare(
            'INSERT INTO issue_attachments (issue_id, uploaded_by, file_path, mime_type, file_size, is_inline)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$issueId, $userId, $filePath, $mimeType, $fileSize, $isInline ? 1 : 0]);
        return (int) self::db()->lastInsertId();
    }

    public static function updateDescriptionContent(int $issueId, int $userId, string $body): void
    {
        self::db()->prepare('UPDATE issues SET description = ?, updated_at = UTC_TIMESTAMP() WHERE id = ? AND user_id = ?')
            ->execute([$body, $issueId, $userId]);
    }

    public static function updateReplyContent(int $replyId, int $userId, string $body): void
    {
        self::db()->prepare('UPDATE issue_replies SET body = ?, updated_at = UTC_TIMESTAMP() WHERE id = ? AND user_id = ? AND deleted_at IS NULL')
            ->execute([$body, $replyId, $userId]);
    }

    public static function updateDiagnosticUpdateContent(int $updateId, int $userId, string $body): void
    {
        self::db()->prepare('UPDATE issue_diagnostic_updates SET body = ?, updated_at = UTC_TIMESTAMP() WHERE id = ? AND user_id = ? AND deleted_at IS NULL')
            ->execute([$body, $updateId, $userId]);
    }

    public static function allInlineContent(int $issueId): array
    {
        $stmt = self::db()->prepare(
            'SELECT description AS body FROM issues WHERE id = ?
             UNION ALL SELECT body FROM issue_replies WHERE issue_id = ? AND deleted_at IS NULL
             UNION ALL SELECT body FROM issue_diagnostic_updates WHERE issue_id = ? AND deleted_at IS NULL'
        );
        $stmt->execute([$issueId, $issueId, $issueId]);
        return array_map(static fn (array $row): string => (string) $row['body'], $stmt->fetchAll());
    }

    public static function inlineAttachments(int $issueId): array
    {
        $stmt = self::db()->prepare('SELECT id, file_path FROM issue_attachments WHERE issue_id = ? AND is_inline = 1');
        $stmt->execute([$issueId]);
        return $stmt->fetchAll();
    }

    public static function profilePosts(int $userId): array
    {
        $stmt = self::db()->prepare(
            "SELECT i.id, i.title, i.content_type, i.device_model, i.category, i.status, i.created_at,
                    (SELECT COUNT(*) FROM issue_replies r WHERE r.issue_id = i.id AND r.deleted_at IS NULL) AS reply_count
             FROM issues i
             WHERE i.user_id = ? AND i.deleted_at IS NULL AND i.content_type <> 'work_showcase'
             ORDER BY i.created_at DESC, i.id DESC LIMIT 50"
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    /** Image-first workshop portfolio entries, separate from the public help/knowledge feed. */
    public static function workshopPosts(int $userId, ?int $viewerId = null): array
    {
        $likesAvailable = self::issueLikesTableExists();
        $likeJoin = $likesAvailable ? 'LEFT JOIN issue_likes l ON l.issue_id = i.id' : '';
        $likeCount = $likesAvailable ? 'COUNT(DISTINCT l.user_id)' : '0';
        $viewerLiked = $likesAvailable ? 'MAX(CASE WHEN l.user_id = ? THEN 1 ELSE 0 END)' : '0';
        $sql = "SELECT i.id, i.title, i.description AS caption, i.created_at,
                       GROUP_CONCAT(DISTINCT a.id ORDER BY a.sort_order, a.id SEPARATOR ',') AS attachment_ids,
                       {$likeCount} AS like_count,
                       COUNT(DISTINCT r.id) AS reply_count,
                       {$viewerLiked} AS viewer_liked
                FROM issues i
                LEFT JOIN issue_attachments a ON a.issue_id = i.id AND a.mime_type LIKE 'image/%'
                {$likeJoin}
                LEFT JOIN issue_replies r ON r.issue_id = i.id AND r.deleted_at IS NULL
                WHERE i.user_id = ? AND i.content_type = 'work_showcase' AND i.deleted_at IS NULL
                GROUP BY i.id
                ORDER BY i.created_at DESC, i.id DESC LIMIT 60";
        $stmt = self::db()->prepare($sql);
        $stmt->execute($likesAvailable ? [$viewerId ?? 0, $userId] : [$userId]);
        return $stmt->fetchAll();
    }

    /** Toggle a like on a workshop entry with row locking and owner protection. */
    public static function toggleWorkshopLike(int $issueId, int $userId): bool
    {
        if (!self::issueLikesTableExists()) {
            throw new \DomainException('workshop_likes_unavailable');
        }
        $pdo = self::db();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                "SELECT user_id FROM issues
                 WHERE id = ? AND content_type = 'work_showcase' AND deleted_at IS NULL
                 FOR UPDATE"
            );
            $stmt->execute([$issueId]);
            $ownerId = $stmt->fetchColumn();
            if ($ownerId === false) throw new \DomainException('workshop_post_not_found');
            if ((int) $ownerId === $userId) throw new \DomainException('cannot_like_own_work');

            $stmt = $pdo->prepare('SELECT 1 FROM issue_likes WHERE issue_id = ? AND user_id = ? FOR UPDATE');
            $stmt->execute([$issueId, $userId]);
            if ($stmt->fetchColumn()) {
                $pdo->prepare('DELETE FROM issue_likes WHERE issue_id = ? AND user_id = ?')->execute([$issueId, $userId]);
                $liked = false;
            } else {
                $pdo->prepare('INSERT INTO issue_likes (issue_id, user_id) VALUES (?, ?)')->execute([$issueId, $userId]);
                $liked = true;
            }
            $pdo->commit();
            return $liked;
        } catch (\Throwable $error) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $error;
        }
    }

    /** Counts received/given workshop likes, accepted solutions and earned points. */
    public static function profileCommunityStats(int $userId): array
    {
        $likesAvailable = self::issueLikesTableExists();
        $reputationAvailable = self::reputationScoreColumnExists();
        $likesReceived = $likesAvailable
            ? "(SELECT COUNT(*) FROM issue_likes l JOIN issues i ON i.id = l.issue_id WHERE i.user_id = ? AND i.deleted_at IS NULL)"
            : '0';
        $likesGiven = $likesAvailable
            ? "(SELECT COUNT(*) FROM issue_likes l JOIN issues i ON i.id = l.issue_id WHERE l.user_id = ? AND i.deleted_at IS NULL)"
            : '0';
        $reputationScore = $reputationAvailable
            ? "(SELECT LEAST(5.00, GREATEST(0.00, COALESCE(SUM(score_delta), 0.00))) FROM reputation_events WHERE user_id = ?)"
            : 'NULL';
        $sql = "SELECT
                    {$likesReceived} AS likes_received,
                    {$likesGiven} AS likes_given,
                    (SELECT COUNT(*) FROM issue_results ir
                     JOIN issue_replies r ON r.id = ir.helpful_reply_id
                     JOIN issues i ON i.id = ir.issue_id
                     WHERE r.user_id = ? AND ir.review_status = 'approved'
                       AND ir.was_repaired = 1 AND i.deleted_at IS NULL) AS approved_solutions,
                    (SELECT COALESCE(SUM(points), 0) FROM reputation_events WHERE user_id = ?) AS points,
                    {$reputationScore} AS reputation_score";
        $stmt = self::db()->prepare($sql);
        $params = [];
        if ($likesAvailable) $params[] = $userId;
        if ($likesAvailable) $params[] = $userId;
        $params[] = $userId;
        $params[] = $userId;
        if ($reputationAvailable) $params[] = $userId;
        $stmt->execute($params);
        $row = $stmt->fetch() ?: [];
        return [
            'likes_received' => (int) ($row['likes_received'] ?? 0),
            'likes_given' => (int) ($row['likes_given'] ?? 0),
            'approved_solutions' => (int) ($row['approved_solutions'] ?? 0),
            'points' => (int) ($row['points'] ?? 0),
            'reputation_score' => $reputationAvailable ? round((float) ($row['reputation_score'] ?? 0), 2) : null,
            'reputation_available' => $reputationAvailable,
            'likes_available' => $likesAvailable,
        ];
    }

    /** Record one moderator/admin-confirmed violation; the unique event key preserves the audit trail. */
    public static function recordConfirmedReputationViolation(int $targetUserId, int $actorUserId, string $reason): void
    {
        if (!self::reputationScoreColumnExists()) {
            throw new \DomainException('reputation_scoring_unavailable');
        }
        $reason = trim($reason);
        if ($targetUserId < 1 || $actorUserId < 1 || $targetUserId === $actorUserId
            || mb_strlen($reason) < 10 || mb_strlen($reason) > 255) {
            throw new \DomainException('invalid_reputation_violation');
        }
        $pdo = self::db();
        $pdo->beginTransaction();
        try {
            $actor = $pdo->prepare("SELECT role, account_status FROM users WHERE id = ? FOR UPDATE");
            $actor->execute([$actorUserId]);
            $actorRow = $actor->fetch();
            if (!$actorRow || $actorRow['account_status'] !== 'active'
                || !in_array($actorRow['role'], ['moderator', 'admin'], true)) {
                throw new \DomainException('reputation_actor_not_authorized');
            }
            $target = $pdo->prepare("SELECT id FROM users WHERE id = ? AND account_status <> 'deleted' FOR UPDATE");
            $target->execute([$targetUserId]);
            if (!$target->fetchColumn()) throw new \DomainException('reputation_target_not_found');

            $eventKey = 'moderation_violation:' . $targetUserId . ':' . hash('sha256', mb_strtolower($reason, 'UTF-8'));
            $duplicate = $pdo->prepare('SELECT id FROM reputation_events WHERE event_key = ? FOR UPDATE');
            $duplicate->execute([$eventKey]);
            if ($duplicate->fetchColumn()) throw new \DomainException('duplicate_reputation_violation');
            $pdo->prepare('INSERT INTO reputation_events (user_id, event_key, points, score_delta, reason) VALUES (?, ?, 0, -0.50, ?)')
                ->execute([$targetUserId, $eventKey, mb_substr($reason, 0, 255)]);
            $pdo->prepare(
                "INSERT INTO security_audit_logs (actor_user_id, target_user_id, action, details_json, ip_hash)
                 VALUES (?, ?, 'reputation.violation_confirmed', ?, ?)"
            )->execute([
                $actorUserId, $targetUserId,
                json_encode(['event_key' => $eventKey, 'score_delta' => -0.50, 'reason' => $reason], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                hash('sha256', (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown')),
            ]);
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }

    public static function workbench(int $userId): array
    {
        $stmt = self::db()->prepare(
            "SELECT i.id, i.title, i.device_model, i.category, i.status, i.created_at, i.updated_at,
                    i.accepted_reply_id,
                    (SELECT COUNT(*) FROM issue_replies r WHERE r.issue_id = i.id AND r.deleted_at IS NULL) AS reply_count,
                    (SELECT COUNT(*) FROM issue_diagnostic_updates d WHERE d.issue_id = i.id AND d.deleted_at IS NULL) AS diagnostic_count,
                    (SELECT ir.review_status FROM issue_results ir WHERE ir.issue_id = i.id ORDER BY ir.created_at DESC, ir.id DESC LIMIT 1) AS latest_result_review
             FROM issues i
             WHERE i.user_id = ? AND i.content_type = 'help_request' AND i.deleted_at IS NULL
             ORDER BY CASE WHEN i.status IN ('open','in_progress','awaiting_confirmation') THEN 0 ELSE 1 END,
                      i.updated_at DESC, i.id DESC
             LIMIT 100"
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public static function myPosts(
        int $userId,
        string $type = '',
        string $status = '',
        string $fromDate = '',
        string $toDate = ''
    ): array {
        $allowedTypes = ['help_request', 'knowledge_share', 'work_showcase'];
        $allowedStatuses = ['open', 'in_progress', 'awaiting_confirmation', 'resolved', 'closed_unresolved'];
        $where = ['i.user_id = ?', 'i.deleted_at IS NULL'];
        $params = [$userId];
        if (in_array($type, $allowedTypes, true)) {
            $where[] = 'i.content_type = ?';
            $params[] = $type;
        }
        if (in_array($status, $allowedStatuses, true)) {
            $where[] = 'i.status = ?';
            $params[] = $status;
        }
        if ($fromDate !== '') {
            $where[] = 'i.created_at >= ?';
            $params[] = $fromDate . ' 00:00:00';
        }
        if ($toDate !== '') {
            $where[] = 'i.created_at < DATE_ADD(?, INTERVAL 1 DAY)';
            $params[] = $toDate . ' 00:00:00';
        }
        $sql = 'SELECT i.id, i.title, i.content_type, i.device_model, i.category, i.status,
                       i.created_at, i.updated_at,
                       (SELECT COUNT(*) FROM issue_replies r WHERE r.issue_id = i.id AND r.deleted_at IS NULL) AS reply_count,
                       (SELECT COUNT(*) FROM issue_diagnostic_updates d WHERE d.issue_id = i.id AND d.deleted_at IS NULL) AS diagnostic_count
                FROM issues i WHERE ' . implode(' AND ', $where) . '
                ORDER BY i.updated_at DESC, i.id DESC LIMIT 100';
        $stmt = self::db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** Record a non-owner report using the existing security audit ledger. */
    public static function report(int $issueId, int $actorId, int $ownerId, string $reason): void
    {
        $details = json_encode(['issue_id' => $issueId, 'reason' => $reason], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $stmt = self::db()->prepare(
            "INSERT INTO security_audit_logs (actor_user_id, target_user_id, action, details_json)
             SELECT ?, user_id, 'issue_reported', ? FROM issues
             WHERE id = ? AND user_id = ? AND deleted_at IS NULL"
        );
        $stmt->execute([$actorId, $details, $issueId, $ownerId]);
        if ($stmt->rowCount() !== 1) throw new \DomainException('issue_not_reportable');
    }

    public static function deleteIssue(int $issueId, int $ownerId): void
    {
        $stmt = self::db()->prepare(
            'UPDATE issues SET deleted_at = UTC_TIMESTAMP(), updated_at = UTC_TIMESTAMP()
             WHERE id = ? AND user_id = ? AND deleted_at IS NULL'
        );
        $stmt->execute([$issueId, $ownerId]);
        if ($stmt->rowCount() !== 1) throw new \DomainException('not_owner_or_already_deleted');
    }

    public static function latestReplyId(int $issueId): int
    {
        $stmt = self::db()->prepare('SELECT COALESCE(MAX(id), 0) FROM issue_replies WHERE issue_id = ?');
        $stmt->execute([$issueId]);
        return (int) $stmt->fetchColumn();
    }

    public static function replies(int $issueId, string $sort, string $search = '', int $viewerId = 0, int $limit = 1000, int $offset = 0, int $afterId = 0): array
    {
        $order = match ($sort) {
            'oldest' => 'r.created_at ASC, r.id ASC',
            'most_liked' => 'helpful_count DESC, r.created_at DESC, r.id DESC',
            'best_answers' => "CASE WHEN r.owner_outcome = 'success' THEN 0 ELSE 1 END, helpful_count DESC, r.created_at DESC, r.id DESC",
            default => 'r.created_at DESC, r.id DESC',
        };
        $search = trim(mb_substr($search, 0, 100));
        $like = '%' . $search . '%';
        $sql = 'SELECT r.id, r.issue_id, r.user_id, r.parent_reply_id, r.body, r.owner_outcome, r.created_at, r.updated_at, r.deleted_at,
                       u.username, u.display_name, u.role,
                       u.avatar_key, u.avatar_path,
                       parent_user.display_name AS parent_author_name, parent.user_id AS parent_author_id,
                       parent.deleted_at AS parent_deleted_at,
                       COALESCE((SELECT SUM(re.points) FROM reputation_events re WHERE re.user_id = u.id), 0) AS reputation_points,
                       (SELECT COUNT(*) FROM reply_votes v WHERE v.reply_id = r.id) AS helpful_count,
                       (SELECT COUNT(*) FROM reply_votes v WHERE v.reply_id = r.id AND v.user_id = ?) AS liked_by_viewer
                FROM issue_replies r
                JOIN users u ON u.id = r.user_id
                LEFT JOIN issue_replies parent ON parent.id = r.parent_reply_id
                LEFT JOIN users parent_user ON parent_user.id = parent.user_id
                WHERE r.issue_id = ?
                  AND (r.deleted_at IS NULL OR EXISTS (
                      SELECT 1 FROM issue_replies child
                      WHERE child.parent_reply_id = r.id AND child.deleted_at IS NULL
                  ))
                  AND (? = \'\' OR r.body LIKE ? OR u.display_name LIKE ? OR u.username LIKE ?)
                  AND (? = 0 OR r.id > ?)
                ORDER BY CASE WHEN r.id = (SELECT pinned_reply_id FROM issues WHERE id = ?) THEN 0 WHEN r.id = (SELECT accepted_reply_id FROM issues WHERE id = ?) THEN 1 ELSE 2 END, ' . $order;
        $limit = max(1, min(50, $limit));
        $offset = max(0, min(100000, $offset));
        $stmt = self::db()->prepare($sql . ' LIMIT ' . $limit . ' OFFSET ' . $offset);
        $stmt->execute([$viewerId, $issueId, $search, $like, $like, $like, $afterId, $afterId, $issueId, $issueId]);
        return $stmt->fetchAll();
    }

    /** Pin one discussion entry; only the post owner or a moderator/admin may do so. */
    public static function setPinnedReply(int $issueId, int $actorId, ?int $replyId): void
    {
        $pdo = self::db();
        $pdo->beginTransaction();
        try {
            $issue = $pdo->prepare('SELECT user_id FROM issues WHERE id = ? AND deleted_at IS NULL FOR UPDATE');
            $issue->execute([$issueId]);
            $ownerId = $issue->fetchColumn();
            if ($ownerId === false) throw new \DomainException('issue_not_found');

            $actor = $pdo->prepare('SELECT role FROM users WHERE id = ?');
            $actor->execute([$actorId]);
            $role = $actor->fetchColumn();
            if ((int) $ownerId !== $actorId && !in_array($role, ['admin', 'moderator'], true)) {
                throw new \DomainException('not_allowed_to_pin');
            }

            if ($replyId !== null) {
                $reply = $pdo->prepare(
                    'SELECT r.id, u.role FROM issue_replies r
                     JOIN users u ON u.id = r.user_id
                     WHERE r.id = ? AND r.issue_id = ? AND r.deleted_at IS NULL
                     FOR UPDATE'
                );
                $reply->execute([$replyId, $issueId]);
                $target = $reply->fetch();
                if (!$target) throw new \DomainException('reply_not_in_issue');
                if ((int) $ownerId !== $actorId && !in_array($target['role'], ['admin', 'moderator'], true)) {
                    throw new \DomainException('admin_pin_requires_admin_comment');
                }
            }
            $pdo->prepare('UPDATE issues SET pinned_reply_id = ?, updated_at = UTC_TIMESTAMP() WHERE id = ?')
                ->execute([$replyId, $issueId]);
            $pdo->commit();
        } catch (\Throwable $error) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $error;
        }
    }

    /** Return liker names only when the viewer owns the comment/reply. */
    public static function replyLikers(int $replyId, int $viewerId): array
    {
        $stmt = self::db()->prepare(
            'SELECT u.display_name, u.username
             FROM issue_replies r
             JOIN reply_votes v ON v.reply_id = r.id
             JOIN users u ON u.id = v.user_id
             WHERE r.id = ? AND r.user_id = ? AND r.deleted_at IS NULL
             ORDER BY v.created_at DESC
             LIMIT 100'
        );
        $stmt->execute([$replyId, $viewerId]);
        return $stmt->fetchAll();
    }

    public static function setReplyOutcome(int $issueId, int $replyId, int $ownerId, ?string $outcome): void
    {
        if ($outcome !== null && !in_array($outcome, ['success', 'failed', 'irrelevant'], true)) {
            throw new \DomainException('invalid_reply_outcome');
        }
        $pdo = self::db();
        $pdo->beginTransaction();
        try {
            $issue = $pdo->prepare('SELECT id FROM issues WHERE id = ? AND user_id = ? AND deleted_at IS NULL FOR UPDATE');
            $issue->execute([$issueId, $ownerId]);
            if (!$issue->fetchColumn()) throw new \DomainException('not_issue_owner');

            $reply = $pdo->prepare('SELECT owner_outcome FROM issue_replies WHERE id = ? AND issue_id = ? AND deleted_at IS NULL FOR UPDATE');
            $reply->execute([$replyId, $issueId]);
            $previousOutcome = $reply->fetchColumn();
            if ($previousOutcome === false) throw new \DomainException('reply_not_in_issue');
            $previousOutcome = $previousOutcome === null ? null : (string) $previousOutcome;

            if ($previousOutcome !== $outcome) {
                $pdo->prepare(
                    'INSERT INTO issue_reply_outcome_history (issue_id, reply_id, actor_user_id, previous_outcome, new_outcome)
                     VALUES (?, ?, ?, ?, ?)'
                )->execute([$issueId, $replyId, $ownerId, $previousOutcome, $outcome]);
                $pdo->prepare('UPDATE issue_replies SET owner_outcome = ? WHERE id = ?')
                    ->execute([$outcome, $replyId]);
            }
            $pdo->commit();
        } catch (\Throwable $error) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $error;
        }
    }

    /** Owner-only audit history for mutable comment outcome labels. */
    public static function replyOutcomeHistory(int $issueId, int $replyId, int $viewerId): array
    {
        $stmt = self::db()->prepare(
            'SELECT h.previous_outcome, h.new_outcome, h.created_at,
                    u.display_name AS actor_name
             FROM issue_reply_outcome_history h
             JOIN issues i ON i.id = h.issue_id
             JOIN users u ON u.id = h.actor_user_id
             WHERE h.issue_id = ? AND h.reply_id = ? AND i.user_id = ?
             ORDER BY h.created_at ASC, h.id ASC'
        );
        $stmt->execute([$issueId, $replyId, $viewerId]);
        return $stmt->fetchAll();
    }

    /** Public, append-only timeline of post status transitions. */
    public static function statusHistory(int $issueId): array
    {
        $stmt = self::db()->prepare(
            'SELECT h.old_status, h.new_status, h.reason, h.created_at,
                    u.display_name AS actor_name, u.username AS actor_username
             FROM issue_status_history h
             JOIN users u ON u.id = h.actor_user_id
             WHERE h.issue_id = ?
             ORDER BY h.created_at ASC, h.id ASC'
        );
        $stmt->execute([$issueId]);
        return $stmt->fetchAll();
    }

    private static function recordStatusChange(\PDO $pdo, int $issueId, int $actorId, string $oldStatus, string $newStatus, ?string $reason): void
    {
        if ($oldStatus === $newStatus) return;
        $stmt = $pdo->prepare(
            'INSERT INTO issue_status_history (issue_id, actor_user_id, old_status, new_status, reason)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$issueId, $actorId, $oldStatus, $newStatus, $reason !== null ? mb_substr(trim($reason), 0, 1000) : null]);
    }

    /** Reopen a solved post without deleting its accepted-answer reference. */
    public static function reopen(int $issueId, int $ownerId, string $reason): void
    {
        $pdo = self::db();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                "SELECT status FROM issues
                 WHERE id = ? AND user_id = ? AND status = 'resolved' AND deleted_at IS NULL
                 FOR UPDATE"
            );
            $stmt->execute([$issueId, $ownerId]);
            $oldStatus = $stmt->fetchColumn();
            if (!is_string($oldStatus)) throw new \DomainException('post_not_reopenable');

            $pdo->prepare(
                "UPDATE issues SET status = 'in_progress', closed_at = NULL, updated_at = UTC_TIMESTAMP()
                 WHERE id = ?"
            )->execute([$issueId]);
            self::recordStatusChange($pdo, $issueId, $ownerId, $oldStatus, 'in_progress', $reason);
            $pdo->commit();
        } catch (\Throwable $error) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $error;
        }
    }

    public static function attachments(int $issueId): array
    {
        $stmt = self::db()->prepare('SELECT id, issue_id, file_path, original_file_path, rendered_file_path, editor_state, sort_order, mime_type, file_size, is_inline FROM issue_attachments WHERE issue_id = ? ORDER BY sort_order, id');
        $stmt->execute([$issueId]);
        return $stmt->fetchAll();
    }

    public static function attachmentById(int $attachmentId): ?array
    {
        $stmt = self::db()->prepare('SELECT a.id, a.file_path, a.original_file_path, a.rendered_file_path, a.editor_state, a.mime_type, a.file_size, a.issue_id, i.content_type FROM issue_attachments a JOIN issues i ON i.id = a.issue_id WHERE a.id = ? AND i.deleted_at IS NULL LIMIT 1');
        $stmt->execute([$attachmentId]);
        return $stmt->fetch() ?: null;
    }

    public static function participantIds(int $issueId): array
    {
        $stmt = self::db()->prepare(
            'SELECT user_id FROM issues WHERE id = ?
             UNION
             SELECT user_id FROM issue_replies WHERE issue_id = ? AND deleted_at IS NULL
             UNION
             SELECT user_id FROM issue_followers WHERE issue_id = ?'
        );
        $stmt->execute([$issueId, $issueId, $issueId]);
        return array_map('intval', $stmt->fetchAll(\PDO::FETCH_COLUMN));
    }

    public static function replyLikeState(int $replyId, int $viewerId): array
    {
        $stmt = self::db()->prepare(
            'SELECT
                (SELECT COUNT(*) FROM reply_votes v WHERE v.reply_id = r.id) AS like_count,
                EXISTS(SELECT 1 FROM reply_votes v WHERE v.reply_id = r.id AND v.user_id = ?) AS liked_by_viewer
             FROM issue_replies r
             WHERE r.id = ? AND r.deleted_at IS NULL'
        );
        $stmt->execute([$viewerId, $replyId]);
        $row = $stmt->fetch();
        if (!$row) throw new \DomainException('reply_not_available');
        return ['count' => (int) $row['like_count'], 'liked' => (bool) $row['liked_by_viewer']];
    }

    public static function replyAuthor(int $replyId): ?int
    {
        $stmt = self::db()->prepare('SELECT r.user_id FROM issue_replies r JOIN issues i ON i.id = r.issue_id WHERE r.id = ? AND r.deleted_at IS NULL AND i.deleted_at IS NULL LIMIT 1');
        $stmt->execute([$replyId]);
        $userId = $stmt->fetchColumn();
        return $userId === false ? null : (int) $userId;
    }

    public static function diagnosticUpdates(int $issueId): array
    {
        $stmt = self::db()->prepare(
            'SELECT d.id, d.body, d.created_at, d.updated_at, u.id AS user_id, u.display_name
             FROM issue_diagnostic_updates d
             JOIN users u ON u.id = d.user_id
             WHERE d.issue_id = ? AND d.deleted_at IS NULL ORDER BY d.created_at ASC, d.id ASC'
        );
        $stmt->execute([$issueId]);
        return $stmt->fetchAll();
    }

    public static function editDiagnosticUpdate(int $issueId, int $updateId, int $userId, string $body): void
    {
        $pdo = self::db();
        $ownsTransaction = !$pdo->inTransaction();
        if ($ownsTransaction) $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                "SELECT d.body FROM issue_diagnostic_updates d
                 JOIN issues i ON i.id = d.issue_id
                 WHERE d.id = ? AND d.issue_id = ? AND d.user_id = ? AND i.user_id = ?
                   AND i.content_type = 'help_request'
                   AND i.status IN ('open','in_progress','awaiting_confirmation')
                   AND i.deleted_at IS NULL AND d.deleted_at IS NULL FOR UPDATE"
            );
            $stmt->execute([$updateId, $issueId, $userId, $userId]);
            $oldBody = $stmt->fetchColumn();
            if (!is_string($oldBody)) throw new \DomainException('diagnostic_update_not_editable');

            $pdo->prepare(
                'INSERT INTO issue_diagnostic_update_edit_history (diagnostic_update_id, editor_id, previous_body) VALUES (?, ?, ?)'
            )->execute([$updateId, $userId, $oldBody]);
            $pdo->prepare('UPDATE issue_diagnostic_updates SET body = ?, updated_at = UTC_TIMESTAMP() WHERE id = ?')
                ->execute([$body, $updateId]);
            if ($ownsTransaction) $pdo->commit();
        } catch (\Throwable $e) {
            if ($ownsTransaction && $pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }

    public static function deleteDiagnosticUpdate(int $issueId, int $updateId, int $userId): void
    {
        $stmt = self::db()->prepare(
            "UPDATE issue_diagnostic_updates d
             JOIN issues i ON i.id = d.issue_id
             SET d.deleted_at = UTC_TIMESTAMP(), d.updated_at = UTC_TIMESTAMP()
             WHERE d.id = ? AND d.issue_id = ? AND d.user_id = ? AND i.user_id = ?
               AND i.status IN ('open','in_progress','awaiting_confirmation')
               AND i.deleted_at IS NULL AND d.deleted_at IS NULL"
        );
        $stmt->execute([$updateId, $issueId, $userId, $userId]);
        if ($stmt->rowCount() !== 1) throw new \DomainException('diagnostic_update_not_deletable');
    }

    public static function addDiagnosticUpdate(int $issueId, int $userId, string $body): int
    {
        $pdo = self::db();
        $ownsTransaction = !$pdo->inTransaction();
        if ($ownsTransaction) $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                "SELECT status, content_type FROM issues WHERE id = ? AND user_id = ?
                 AND status IN ('open','in_progress','awaiting_confirmation') AND deleted_at IS NULL FOR UPDATE"
            );
            $stmt->execute([$issueId, $userId]);
            $issue = $stmt->fetch();
            if (!$issue) throw new \DomainException('not_owner_or_closed');
            if ($issue['content_type'] !== 'help_request') throw new \DomainException('diagnostic_only_for_help_request');

            $pdo->prepare('INSERT INTO issue_diagnostic_updates (issue_id, user_id, body) VALUES (?, ?, ?)')
                ->execute([$issueId, $userId, $body]);
            $updateId = (int) $pdo->lastInsertId();
            if ($issue['status'] === 'open') {
                $pdo->prepare("UPDATE issues SET status = 'in_progress', updated_at = UTC_TIMESTAMP() WHERE id = ?")
                    ->execute([$issueId]);
            } else {
                $pdo->prepare('UPDATE issues SET updated_at = UTC_TIMESTAMP() WHERE id = ?')->execute([$issueId]);
            }
            if ($ownsTransaction) $pdo->commit();
            return $updateId;
        } catch (\Throwable $e) {
            if ($ownsTransaction && $pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }

    public static function history(int $issueId): array
    {
        $stmt = self::db()->prepare(
            'SELECT h.previous_title, h.previous_description, h.previous_measurements, h.created_at,
                    u.display_name AS editor_name
             FROM issue_edit_history h JOIN users u ON u.id = h.editor_id
             WHERE h.issue_id = ? ORDER BY h.created_at DESC LIMIT 20'
        );
        $stmt->execute([$issueId]);
        return $stmt->fetchAll();
    }

    public static function addReply(int $issueId, int $userId, string $body, ?int $parentReplyId = null): int
    {
        $pdo = self::db();
        $ownsTransaction = !$pdo->inTransaction();
        if ($ownsTransaction) $pdo->beginTransaction();

        try {
            // Lock the issue first so reply creation cannot race a concurrent
            // close/resolve/delete transition.
            $issueStmt = $pdo->prepare(
                'SELECT id FROM issues WHERE id = ? AND deleted_at IS NULL FOR UPDATE'
            );
            $issueStmt->execute([$issueId]);
            if (!$issueStmt->fetchColumn()) throw new \DomainException('discussion_closed');

            if ($parentReplyId !== null) {
                $parentStmt = $pdo->prepare(
                    'SELECT id FROM issue_replies
                     WHERE id = ? AND issue_id = ? AND parent_reply_id IS NULL AND deleted_at IS NULL
                     FOR UPDATE'
                );
                $parentStmt->execute([$parentReplyId, $issueId]);
                if (!$parentStmt->fetchColumn()) throw new \DomainException('invalid_parent_reply');
            }

            $stmt = $pdo->prepare(
                'INSERT INTO issue_replies (issue_id, parent_reply_id, user_id, body)
                 VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([$issueId, $parentReplyId, $userId, $body]);
            $replyId = (int) $pdo->lastInsertId();

            if ($ownsTransaction) $pdo->commit();
            return $replyId;
        } catch (\Throwable $error) {
            if ($ownsTransaction && $pdo->inTransaction()) $pdo->rollBack();
            throw $error;
        }
    }

    public static function replyIssueId(int $replyId): ?int
    {
        $stmt = self::db()->prepare('SELECT issue_id FROM issue_replies WHERE id = ? LIMIT 1');
        $stmt->execute([$replyId]);
        $issueId = $stmt->fetchColumn();
        return $issueId === false ? null : (int) $issueId;
    }

    public static function editReply(int $replyId, int $userId, string $body): void
    {
        $pdo = self::db();
        $ownsTransaction = !$pdo->inTransaction();
        if ($ownsTransaction) $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                "SELECT r.body FROM issue_replies r
                 JOIN issues i ON i.id = r.issue_id
                 WHERE r.id = ? AND r.user_id = ? AND r.deleted_at IS NULL
                   AND i.status IN ('open','in_progress') AND i.deleted_at IS NULL FOR UPDATE"
            );
            $stmt->execute([$replyId, $userId]);
            $oldBody = $stmt->fetchColumn();
            if (!is_string($oldBody)) throw new \DomainException('reply_not_editable');

            $pdo->prepare('INSERT INTO issue_reply_edit_history (issue_reply_id, editor_id, previous_body) VALUES (?, ?, ?)')
                ->execute([$replyId, $userId, $oldBody]);
            $pdo->prepare('UPDATE issue_replies SET body = ?, updated_at = UTC_TIMESTAMP() WHERE id = ?')
                ->execute([$body, $replyId]);
            if ($ownsTransaction) $pdo->commit();
        } catch (\Throwable $e) {
            if ($ownsTransaction && $pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }

    public static function deleteReply(int $replyId, int $userId): int
    {
        $pdo = self::db();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                "SELECT r.issue_id, i.accepted_reply_id, i.status FROM issue_replies r
                 JOIN issues i ON i.id = r.issue_id
                 WHERE r.id = ? AND r.user_id = ? AND r.deleted_at IS NULL
                   AND i.status IN ('open','in_progress','awaiting_confirmation') AND i.deleted_at IS NULL FOR UPDATE"
            );
            $stmt->execute([$replyId, $userId]);
            $row = $stmt->fetch();
            if (!$row) throw new \DomainException('reply_not_deletable');

            $issueId = (int) $row['issue_id'];
            // Keep parent_reply_id intact. The reply becomes a tombstone in the
            // discussion tree while its active children remain attached to it.
            $pdo->prepare('UPDATE issue_replies SET deleted_at = UTC_TIMESTAMP(), updated_at = UTC_TIMESTAMP() WHERE id = ?')
                ->execute([$replyId]);
            if ((int) ($row['accepted_reply_id'] ?? 0) === $replyId) {
                $pdo->prepare(
                    "UPDATE issues SET accepted_reply_id = NULL, status = 'in_progress',
                        repair_confirmed_at = NULL, repair_confirmed_by = NULL, closed_at = NULL,
                        updated_at = UTC_TIMESTAMP() WHERE id = ?"
                )->execute([$issueId]);
                self::recordStatusChange($pdo, $issueId, $userId, (string) $row['status'], 'in_progress', 'تم حذف أفضل إجابة مع استئناف المتابعة');
            }
            $pdo->commit();
            return $issueId;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }

    public static function edit(int $issueId, int $userId, string $title, string $description, string $measurements, array $steps = []): void
    {
        $pdo = self::db();
        $ownsTransaction = !$pdo->inTransaction();
        if ($ownsTransaction) $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'SELECT title, description, measurements FROM issues WHERE id = ? AND user_id = ? AND deleted_at IS NULL FOR UPDATE'
            );
            $stmt->execute([$issueId, $userId]);
            $old = $stmt->fetch();
            if (!$old) throw new \DomainException('not_editable');

            $pdo->prepare(
                'INSERT INTO issue_edit_history (issue_id, editor_id, previous_title, previous_description, previous_measurements)
                 VALUES (?, ?, ?, ?, ?)'
            )->execute([$issueId, $userId, $old['title'], $old['description'], $old['measurements']]);
            $pdo->prepare(
                'UPDATE issues SET title = ?, description = ?, measurements = ?, steps_json = ?, updated_at = UTC_TIMESTAMP() WHERE id = ?'
            )->execute([$title, $description, $measurements !== '' ? $measurements : null, json_encode(array_values($steps), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), $issueId]);
            if ($ownsTransaction) $pdo->commit();
        } catch (\Throwable $e) {
            if ($ownsTransaction && $pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }

    public static function vote(int $replyId, int $userId): void
    {
        $pdo = self::db();
        $pdo->beginTransaction();
        try {
            // Serialize toggles for the same reply so two concurrent clicks cannot
            // both observe "not voted" and race into the unique constraint.
            $stmt = $pdo->prepare(
                'SELECT r.user_id FROM issue_replies r
                 INNER JOIN issues i ON i.id = r.issue_id
                 WHERE r.id = ? AND r.deleted_at IS NULL AND i.deleted_at IS NULL
                 FOR UPDATE'
            );
            $stmt->execute([$replyId]);
            $owner = $stmt->fetchColumn();
            if ($owner === false || (int) $owner === $userId) {
                throw new \DomainException('invalid_vote');
            }

            $stmt = $pdo->prepare('SELECT id FROM reply_votes WHERE reply_id = ? AND user_id = ? FOR UPDATE');
            $stmt->execute([$replyId, $userId]);
            if ($stmt->fetchColumn()) {
                $pdo->prepare('DELETE FROM reply_votes WHERE reply_id = ? AND user_id = ?')->execute([$replyId, $userId]);
            } else {
                $pdo->prepare("INSERT INTO reply_votes (reply_id, user_id, vote_type) VALUES (?, ?, 'helpful')")
                    ->execute([$replyId, $userId]);
            }
            $pdo->commit();
        } catch (\Throwable $error) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $error;
        }
    }

    public static function accept(int $issueId, int $replyId, int $ownerId): void
    {
        $pdo = self::db();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT status FROM issues WHERE id = ? AND user_id = ? AND status IN ('open','in_progress','awaiting_confirmation') AND deleted_at IS NULL FOR UPDATE");
            $stmt->execute([$issueId, $ownerId]);
            $oldStatus = $stmt->fetchColumn();
            if (!is_string($oldStatus)) throw new \DomainException('not_owner_or_closed');
            $stmt = $pdo->prepare('SELECT id, user_id FROM issue_replies WHERE id = ? AND issue_id = ? AND deleted_at IS NULL');
            $stmt->execute([$replyId, $issueId]);
            $reply = $stmt->fetch();
            if (!$reply) throw new \DomainException('reply_not_in_issue');
            if ((int) $reply['user_id'] === $ownerId) throw new \DomainException('cannot_accept_own_reply');
            $pdo->prepare("UPDATE issues SET accepted_reply_id = ?, status = 'resolved', closed_at = UTC_TIMESTAMP(), updated_at = UTC_TIMESTAMP() WHERE id = ?")
                ->execute([$replyId, $issueId]);
            self::recordStatusChange($pdo, $issueId, $ownerId, $oldStatus, 'resolved', 'تم اعتماد أفضل إجابة');
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }

    public static function confirmRepair(int $issueId, int $ownerId, string $cause, string $action): void
    {
        $pdo = self::db();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                "SELECT accepted_reply_id FROM issues
                 WHERE id = ? AND user_id = ? AND content_type = 'help_request'
                   AND status = 'awaiting_confirmation' AND deleted_at IS NULL FOR UPDATE"
            );
            $stmt->execute([$issueId, $ownerId]);
            $acceptedReplyId = $stmt->fetchColumn();
            if ($acceptedReplyId === false || $acceptedReplyId === null) {
                throw new \DomainException('accepted_reply_required');
            }
            $stmt = $pdo->prepare('SELECT id FROM issue_replies WHERE id = ? AND issue_id = ? AND deleted_at IS NULL');
            $stmt->execute([(int) $acceptedReplyId, $issueId]);
            if (!$stmt->fetchColumn()) throw new \DomainException('accepted_reply_unavailable');

            $pdo->prepare(
                'INSERT INTO issue_results (issue_id, submitted_by, was_repaired, final_cause, repair_action, helpful_reply_id)
                 VALUES (?, ?, 1, ?, ?, ?)'
            )->execute([$issueId, $ownerId, $cause, $action, (int) $acceptedReplyId]);

            $pdo->prepare(
                "UPDATE issues SET status = 'resolved', repair_confirmed_at = UTC_TIMESTAMP(),
                    repair_confirmed_by = ?, closed_at = UTC_TIMESTAMP(), updated_at = UTC_TIMESTAMP()
                 WHERE id = ?"
            )->execute([$ownerId, $issueId]);
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }

    public static function rejectRepairConfirmation(int $issueId, int $ownerId, string $reason): void
    {
        $pdo = self::db();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                "SELECT id FROM issues WHERE id = ? AND user_id = ? AND content_type = 'help_request'
                 AND status = 'awaiting_confirmation' AND deleted_at IS NULL FOR UPDATE"
            );
            $stmt->execute([$issueId, $ownerId]);
            if (!$stmt->fetchColumn()) throw new \DomainException('not_awaiting_confirmation');

            if ($reason !== '') {
                $pdo->prepare('INSERT INTO issue_diagnostic_updates (issue_id, user_id, body) VALUES (?, ?, ?)')
                    ->execute([$issueId, $ownerId, $reason]);
            }
            $pdo->prepare(
                "UPDATE issues SET status = 'in_progress', accepted_reply_id = NULL,
                    repair_confirmed_at = NULL, repair_confirmed_by = NULL, closed_at = NULL,
                    updated_at = UTC_TIMESTAMP() WHERE id = ?"
            )->execute([$issueId]);
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }

    public static function reviewResult(int $issueId, int $resultId, int $reviewerId, bool $approve): void
    {
        $pdo = self::db();
        $pdo->beginTransaction();
        try {
            $reviewer = $pdo->prepare(
                "SELECT role, account_status FROM users WHERE id = ? LIMIT 1 FOR UPDATE"
            );
            $reviewer->execute([$reviewerId]);
            $reviewerAccount = $reviewer->fetch();
            if (!$reviewerAccount || $reviewerAccount['account_status'] !== 'active'
                || !in_array($reviewerAccount['role'], ['admin', 'moderator'], true)) {
                throw new \DomainException('reviewer_not_authorized');
            }

            $stmt = $pdo->prepare('SELECT id, submitted_by, was_repaired, helpful_reply_id, review_status FROM issue_results WHERE id = ? AND issue_id = ? FOR UPDATE');
            $stmt->execute([$resultId, $issueId]);
            $result = $stmt->fetch();
            if (!$result || $result['review_status'] !== 'pending') {
                throw new \DomainException('result_not_pending');
            }
            $status = $approve ? 'approved' : 'rejected';
            $pdo->prepare('UPDATE issue_results SET review_status = ?, reviewed_by = ?, reviewed_at = UTC_TIMESTAMP() WHERE id = ?')
                ->execute([$status, $reviewerId, $resultId]);

            // Reward the technician whose reply was used for the confirmed repair,
            // not the requester who submitted the result. The unique event key makes
            // this award idempotent if the same review request is retried.
            if ($approve && (int) $result['was_repaired'] === 1 && $result['helpful_reply_id'] !== null) {
                $replyStmt = $pdo->prepare('SELECT user_id FROM issue_replies WHERE id = ?');
                $replyStmt->execute([(int) $result['helpful_reply_id']]);
                $helperId = $replyStmt->fetchColumn();
                if ($helperId !== false) {
                    $pdo->prepare(
                        "INSERT IGNORE INTO reputation_events (user_id, event_key, points, score_delta, reason) VALUES (?, ?, 5, 0.10, 'Approved confirmed repair solution')"
                    )->execute([(int) $helperId, 'issue_result:' . $resultId . ':approved']);
                }
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }

    public static function closeWithResult(int $issueId, int $ownerId, bool $repaired, string $cause, string $action, ?int $helpfulReplyId): void
    {
        $pdo = self::db();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT status FROM issues WHERE id = ? AND user_id = ? AND status IN ('open','in_progress','awaiting_confirmation') AND deleted_at IS NULL FOR UPDATE");
            $stmt->execute([$issueId, $ownerId]);
            $oldStatus = $stmt->fetchColumn();
            if (!is_string($oldStatus)) throw new \DomainException('not_owner_or_closed');
            if ($helpfulReplyId !== null) {
                $stmt = $pdo->prepare('SELECT id FROM issue_replies WHERE id = ? AND issue_id = ? AND deleted_at IS NULL');
                $stmt->execute([$helpfulReplyId, $issueId]);
                if (!$stmt->fetchColumn()) throw new \DomainException('reply_not_in_issue');
            }
            $pdo->prepare(
                'INSERT INTO issue_results (issue_id, submitted_by, was_repaired, final_cause, repair_action, helpful_reply_id)
                 VALUES (?, ?, ?, ?, NULL, ?)'
            )->execute([$issueId, $ownerId, $repaired ? 1 : 0, $cause, $helpfulReplyId]);
            $nextStatus = $repaired ? 'resolved' : 'closed_unresolved';
            $pdo->prepare('UPDATE issues SET accepted_reply_id = NULL, status = ?, closed_at = UTC_TIMESTAMP(), updated_at = UTC_TIMESTAMP() WHERE id = ?')
                ->execute([$nextStatus, $issueId]);
            self::recordStatusChange($pdo, $issueId, $ownerId, $oldStatus, $nextStatus, $cause);
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }
}
