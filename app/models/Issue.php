<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Issue extends Model
{
    public static function find(int $id): ?array
    {
        $stmt = self::db()->prepare(
            'SELECT i.*, u.username, u.display_name AS author_name, u.role AS author_role,
                    u.avatar_key AS author_avatar_key, u.avatar_path AS author_avatar_path,
                    (SELECT accepted.user_id FROM issue_replies accepted WHERE accepted.id = i.accepted_reply_id LIMIT 1) AS accepted_reply_user_id,
                    (SELECT reward.points FROM reputation_events reward WHERE reward.event_key = CONCAT(\'issue_solution:\', i.id, \':accepted\') LIMIT 1) AS accepted_solution_points,
                    dm.display_name AS manufacturer_name, dm.slug AS manufacturer_slug,
                    dm.logo_path AS manufacturer_logo_path,
                    m.commercial_name AS model_commercial_name, m.model_code AS model_code,
                    (SELECT COUNT(*) FROM issue_replies r WHERE r.issue_id = i.id AND r.deleted_at IS NULL) AS reply_count,
                    (SELECT COUNT(*) FROM issue_likes il WHERE il.issue_id = i.id) AS like_count,
                    (SELECT TIMESTAMPDIFF(MINUTE, MIN(COALESCE(waiting.owner_response_started_at, waiting.created_at)), UTC_TIMESTAMP()) FROM issue_replies waiting WHERE waiting.issue_id = i.id AND waiting.requires_owner_response = 1 AND waiting.deleted_at IS NULL) AS owner_response_wait_minutes,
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
            'SELECT i.id, i.user_id, i.title, i.content_type, i.device_model AS device, i.category, i.description,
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
              WHERE i.deleted_at IS NULL
              ORDER BY i.created_at DESC, i.id DESC
             LIMIT ' . $limit
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** Create one of the supported post types while keeping existing issue IDs and relations intact. */
    public static function create(int $userId, string $type, string $title, ?string $deviceModel, ?string $category, string $description, string $measurements, array $steps = []): int
    {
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
        return (int) self::db()->lastInsertId();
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
             WHERE i.user_id = ? AND i.deleted_at IS NULL
             ORDER BY i.created_at DESC, i.id DESC LIMIT 50"
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    /** Only owner-confirmed repair solutions appear as member contributions. */
    public static function acceptedSolutionsByUser(int $userId): array
    {
        $stmt = self::db()->prepare(
            "SELECT i.id AS issue_id, i.title, i.content_type, i.device_model,
                    r.id AS reply_id, r.body, r.created_at,
                    (SELECT COUNT(*) FROM reply_votes v WHERE v.reply_id = r.id) AS helpful_votes
             FROM issue_replies r
             JOIN issues i ON i.accepted_reply_id = r.id
             WHERE r.user_id = ? AND r.deleted_at IS NULL
               AND i.content_type = 'help_request' AND i.status = 'resolved'
               AND i.deleted_at IS NULL
             ORDER BY r.created_at DESC, r.id DESC
             LIMIT 50"
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public static function pendingOwnerResponsesForUser(int $userId): array
    {
        $stmt = self::db()->prepare(
            "SELECT i.id, i.title, MIN(COALESCE(r.owner_response_started_at, r.created_at)) AS oldest_waiting_at,
                    TIMESTAMPDIFF(MINUTE, MIN(COALESCE(r.owner_response_started_at, r.created_at)), UTC_TIMESTAMP()) AS wait_minutes
             FROM issues i JOIN issue_replies r ON r.issue_id = i.id
             WHERE i.user_id = ? AND i.status IN ('open','in_progress')
               AND i.paused_at IS NULL AND i.deleted_at IS NULL
               AND r.requires_owner_response = 1 AND r.deleted_at IS NULL
             GROUP BY i.id, i.title
             ORDER BY oldest_waiting_at ASC"
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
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
        $allowedTypes = ['help_request', 'knowledge_share'];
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

    public static function pause(int $issueId, int $ownerId): void
    {
        $stmt = self::db()->prepare(
            "UPDATE issues SET paused_at = UTC_TIMESTAMP(), paused_by = ?, updated_at = UTC_TIMESTAMP()
             WHERE id = ? AND user_id = ? AND status IN ('open','in_progress','awaiting_confirmation')
               AND paused_at IS NULL AND deleted_at IS NULL"
        );
        $stmt->execute([$ownerId, $issueId, $ownerId]);
        if ($stmt->rowCount() !== 1) throw new \DomainException('issue_not_pausable');
    }

    public static function resume(int $issueId, int $ownerId): void
    {
        $pdo = self::db();
        $pdo->beginTransaction();
        try {
            $lock = $pdo->prepare(
                "SELECT paused_at FROM issues WHERE id = ? AND user_id = ? AND paused_at IS NOT NULL
                 AND status IN ('open','in_progress','awaiting_confirmation') AND deleted_at IS NULL FOR UPDATE"
            );
            $lock->execute([$issueId, $ownerId]);
            if (!$lock->fetchColumn()) throw new \DomainException('issue_not_resumable');

            $pdo->prepare(
                "UPDATE issue_replies r JOIN issues i ON i.id = r.issue_id
                 SET r.owner_response_started_at = DATE_ADD(
                     COALESCE(r.owner_response_started_at, r.created_at),
                     INTERVAL TIMESTAMPDIFF(SECOND, i.paused_at, UTC_TIMESTAMP()) SECOND
                 )
                 WHERE i.id = ? AND r.requires_owner_response = 1 AND r.deleted_at IS NULL"
            )->execute([$issueId]);

            $pdo->prepare(
                "UPDATE issues SET paused_at = NULL, paused_by = NULL, updated_at = UTC_TIMESTAMP()
                 WHERE id = ? AND user_id = ? AND paused_at IS NOT NULL"
            )->execute([$issueId, $ownerId]);
            $pdo->commit();
        } catch (\Throwable $error) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $error;
        }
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

    public static function likeState(int $issueId, ?int $viewerId): array
    {
        $stmt = self::db()->prepare(
            'SELECT COUNT(*) AS like_count,
                    EXISTS(SELECT 1 FROM issue_likes mine WHERE mine.issue_id = ? AND mine.user_id = ?) AS viewer_liked
             FROM issue_likes WHERE issue_id = ?'
        );
        $stmt->execute([$issueId, $viewerId ?? 0, $issueId]);
        return $stmt->fetch() ?: ['like_count' => 0, 'viewer_liked' => 0];
    }

    public static function toggleLike(int $issueId, int $userId): bool
    {
        $pdo = self::db();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                "SELECT user_id FROM issues WHERE id = ? AND status IN ('open','in_progress')
                 AND paused_at IS NULL AND deleted_at IS NULL FOR UPDATE"
            );
            $stmt->execute([$issueId]);
            $ownerId = $stmt->fetchColumn();
            if ($ownerId === false || (int) $ownerId === $userId) throw new \DomainException('issue_like_not_allowed');

            $stmt = $pdo->prepare('SELECT id FROM issue_likes WHERE issue_id = ? AND user_id = ? FOR UPDATE');
            $stmt->execute([$issueId, $userId]);
            $likeId = $stmt->fetchColumn();
            if ($likeId) {
                InteractionRating::recordLikeRemovalPair($pdo, $userId, (int) $ownerId, 'issue', $issueId, 'issue-like:' . (int) $likeId);
                $pdo->prepare('DELETE FROM issue_likes WHERE id = ?')->execute([(int) $likeId]);
                $liked = false;
            } else {
                $pdo->prepare('INSERT INTO issue_likes (issue_id, user_id) VALUES (?, ?)')->execute([$issueId, $userId]);
                $newLikeId = (int) $pdo->lastInsertId();
                InteractionRating::recordLikePair($pdo, $userId, (int) $ownerId, 'issue', $issueId, 'issue-like:' . $newLikeId);
                $liked = true;
            }
            $pdo->commit();
            return $liked;
        } catch (\Throwable $error) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $error;
        }
    }

    public static function setReplyOutcome(int $issueId, int $replyId, int $ownerId, string $outcomeStatus): void
    {
        $allowed = ['error_found', 'not_solved', 'solution_worked', 'not_tested'];
        if (!in_array($outcomeStatus, $allowed, true)) throw new \DomainException('invalid_reply_outcome');
        $pdo = self::db();
        $pdo->beginTransaction();
        try {
            $lock = $pdo->prepare(
                "SELECT accepted_reply_id FROM issues WHERE id = ? AND user_id = ?
                 AND status IN ('open','in_progress','awaiting_confirmation') AND paused_at IS NULL
                 AND deleted_at IS NULL FOR UPDATE"
            );
            $lock->execute([$issueId, $ownerId]);
            $acceptedReplyId = $lock->fetchColumn();
            if ($acceptedReplyId === false) throw new \DomainException('not_owner_or_closed');
            if ($outcomeStatus === 'solution_worked' && (int) $acceptedReplyId !== $replyId) {
                throw new \DomainException('solution_must_be_accepted_first');
            }
            $update = $pdo->prepare(
                'UPDATE issue_replies SET outcome_status = ?, updated_at = UTC_TIMESTAMP()
                 WHERE id = ? AND issue_id = ? AND deleted_at IS NULL'
            );
            $update->execute([$outcomeStatus, $replyId, $issueId]);
            if ($update->rowCount() < 1) {
                $exists = $pdo->prepare('SELECT id FROM issue_replies WHERE id = ? AND issue_id = ? AND deleted_at IS NULL');
                $exists->execute([$replyId, $issueId]);
                if (!$exists->fetchColumn()) throw new \DomainException('reply_not_in_issue');
            }
            $pdo->commit();
        } catch (\Throwable $error) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $error;
        }
    }

    public static function replies(int $issueId, string $sort): array
    {
        $order = match ($sort) {
            'experts' => 'CASE WHEN u.role IN ("moderator", "admin") THEN 0 ELSE 1 END, helpful_count DESC, r.created_at DESC',
            'reputation' => 'reputation_points DESC, helpful_count DESC, r.created_at DESC',
            'helpful' => 'helpful_count DESC, r.created_at DESC',
            'newest' => 'r.created_at DESC',
            default => 'CASE WHEN r.id = (SELECT accepted_reply_id FROM issues WHERE id = ?) THEN 0 ELSE 1 END, helpful_count DESC, r.created_at DESC',
        };
        $sql = 'SELECT r.id, r.issue_id, r.user_id, r.parent_reply_id, r.body, r.outcome_status, r.requires_owner_response, r.created_at, r.updated_at, r.deleted_at,
                       u.username, u.display_name, u.role,
                       u.avatar_key, u.avatar_path,
                       parent_user.display_name AS parent_author_name, parent.user_id AS parent_author_id,
                       parent.deleted_at AS parent_deleted_at,
                       COALESCE((SELECT SUM(re.points) FROM reputation_events re WHERE re.user_id = u.id), 0) AS reputation_points,
                       (SELECT COUNT(*) FROM reply_votes v WHERE v.reply_id = r.id) AS helpful_count
                FROM issue_replies r
                JOIN users u ON u.id = r.user_id
                LEFT JOIN issue_replies parent ON parent.id = r.parent_reply_id
                LEFT JOIN users parent_user ON parent_user.id = parent.user_id
                WHERE r.issue_id = ?
                  AND (r.deleted_at IS NULL OR EXISTS (
                      SELECT 1 FROM issue_replies child
                      WHERE child.parent_reply_id = r.id AND child.deleted_at IS NULL
                  ))
                ORDER BY ' . $order . ' ';
        $stmt = self::db()->prepare($sql);
        if ($sort === 'relevant') {
            $stmt->execute([$issueId, $issueId]);
        } else {
            $stmt->execute([$issueId]);
        }
        $rows = $stmt->fetchAll();
        return $rows;
    }

    public static function attachments(int $issueId): array
    {
        $stmt = self::db()->prepare('SELECT id, issue_id, file_path, original_file_path, rendered_file_path, editor_state, sort_order, mime_type, file_size, is_inline FROM issue_attachments WHERE issue_id = ? ORDER BY sort_order, id');
        $stmt->execute([$issueId]);
        return $stmt->fetchAll();
    }

    public static function attachmentById(int $attachmentId): ?array
    {
        $stmt = self::db()->prepare('SELECT a.id, a.file_path, a.original_file_path, a.rendered_file_path, a.editor_state, a.mime_type, a.file_size, a.issue_id FROM issue_attachments a JOIN issues i ON i.id = a.issue_id WHERE a.id = ? AND i.deleted_at IS NULL LIMIT 1');
        $stmt->execute([$attachmentId]);
        return $stmt->fetch() ?: null;
    }

    public static function participantIds(int $issueId): array
    {
        $stmt = self::db()->prepare(
            'SELECT user_id FROM issues WHERE id = ?
             UNION
             SELECT user_id FROM issue_replies WHERE issue_id = ? AND deleted_at IS NULL'
        );
        $stmt->execute([$issueId, $issueId]);
        return array_map('intval', $stmt->fetchAll(\PDO::FETCH_COLUMN));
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
                   AND i.paused_at IS NULL AND i.deleted_at IS NULL AND d.deleted_at IS NULL FOR UPDATE"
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
               AND i.paused_at IS NULL AND i.deleted_at IS NULL AND d.deleted_at IS NULL"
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
                 AND status IN ('open','in_progress','awaiting_confirmation') AND paused_at IS NULL AND deleted_at IS NULL FOR UPDATE"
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

    public static function addReply(
        int $issueId,
        int $userId,
        string $body,
        ?int $parentReplyId = null,
        string $outcomeStatus = 'not_tested',
        bool $requiresOwnerResponseRequested = true
    ): int {
        $allowedOutcomes = ['error_found', 'not_solved', 'solution_worked', 'not_tested'];
        if (!in_array($outcomeStatus, $allowedOutcomes, true)) throw new \DomainException('invalid_reply_outcome');
        // New replies always start as untested. Only the issue owner may later set a result.
        $outcomeStatus = 'not_tested';
        $pdo = self::db();
        $ownsTransaction = !$pdo->inTransaction();
        if ($ownsTransaction) $pdo->beginTransaction();

        try {
            $issueStmt = $pdo->prepare(
                "SELECT id, user_id, created_at FROM issues
                 WHERE id = ? AND status IN ('open','in_progress') AND paused_at IS NULL AND deleted_at IS NULL
                 FOR UPDATE"
            );
            $issueStmt->execute([$issueId]);
            $issue = $issueStmt->fetch(\PDO::FETCH_ASSOC);
            if (!$issue) throw new \DomainException('discussion_closed');
            $ownerId = (int) $issue['user_id'];
            $isOwnerReply = $ownerId === $userId;

            if ($parentReplyId !== null) {
                $parentStmt = $pdo->prepare(
                    'SELECT id FROM issue_replies
                     WHERE id = ? AND issue_id = ? AND parent_reply_id IS NULL AND deleted_at IS NULL
                     FOR UPDATE'
                );
                $parentStmt->execute([$parentReplyId, $issueId]);
                if (!$parentStmt->fetchColumn()) throw new \DomainException('invalid_parent_reply');
            }

            $requiresOwnerResponse = (!$isOwnerReply && $parentReplyId === null && $requiresOwnerResponseRequested) ? 1 : 0;
            $stmt = $pdo->prepare(
                'INSERT INTO issue_replies (issue_id, parent_reply_id, user_id, body, outcome_status, requires_owner_response, owner_response_started_at)
                 VALUES (?, ?, ?, ?, ?, ?, IF(?, UTC_TIMESTAMP(), NULL))'
            );
            $stmt->execute([$issueId, $parentReplyId, $userId, $body, $outcomeStatus, $requiresOwnerResponse, $requiresOwnerResponse]);
            $replyId = (int) $pdo->lastInsertId();

            if (!$isOwnerReply) {
                InteractionRating::record(
                    $pdo, $userId, $ownerId, 'qualifying_comment', 'issue', $issueId,
                    'issue:' . $issueId . ':qualifying-comment:user:' . $userId, 0.005,
                    'مساهمة نقاشية واحدة محتسبة على المنشور'
                );
            }

            if ($isOwnerReply) {
                $pending = $pdo->prepare(
                    'SELECT user_id FROM issue_replies
                     WHERE issue_id = ? AND requires_owner_response = 1 AND deleted_at IS NULL
                     ORDER BY created_at ASC, id ASC LIMIT 1 FOR UPDATE'
                );
                $pending->execute([$issueId]);
                $waitingUserId = $pending->fetchColumn();
                if ($waitingUserId !== false) {
                    $followUpCap = $pdo->prepare("SELECT COUNT(*) FROM interaction_rating_events WHERE user_id = ? AND event_type = 'owner_follow_up' AND source_type = 'issue' AND source_id = ? AND created_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 DAY)");
                    $followUpCap->execute([$userId, $issueId]);
                    $pdo->prepare(
                        'UPDATE issue_replies SET requires_owner_response = 0, owner_response_started_at = NULL
                         WHERE issue_id = ? AND requires_owner_response = 1 AND deleted_at IS NULL'
                    )->execute([$issueId]);
                    if ((int) $followUpCap->fetchColumn() === 0) InteractionRating::record(
                        $pdo, $userId, (int) $waitingUserId, 'owner_follow_up', 'issue', $issueId,
                        'issue-reply:' . $replyId . ':owner-follow-up', 0.050,
                        'متابعة صاحب المنشور للردود المنتظرة'
                    );
                }
            } elseif ($parentReplyId === null) {
                $lastOwnerReply = $pdo->prepare(
                    'SELECT MAX(created_at) FROM issue_replies WHERE issue_id = ? AND user_id = ? AND deleted_at IS NULL'
                );
                $lastOwnerReply->execute([$issueId, $ownerId]);
                $lastOwnerAt = $lastOwnerReply->fetchColumn() ?: $issue['created_at'];
                $elapsed = $pdo->prepare('SELECT TIMESTAMPDIFF(MINUTE, ?, UTC_TIMESTAMP())');
                $elapsed->execute([$lastOwnerAt]);
                $timelyCap = $pdo->prepare("SELECT COUNT(*) FROM interaction_rating_events WHERE user_id = ? AND event_type = 'timely_reply' AND source_type = 'issue' AND source_id = ? AND created_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 DAY)");
                $timelyCap->execute([$userId, $issueId]);
                if ((int) $elapsed->fetchColumn() <= 60 && (int) $timelyCap->fetchColumn() === 0) {
                    InteractionRating::record(
                        $pdo, $userId, $ownerId, 'timely_reply', 'issue', $issueId,
                        'issue-reply:' . $replyId . ':timely', 0.050,
                        'رد فني سريع على طلب المساعدة'
                    );
                }
            }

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
                "SELECT r.body, i.accepted_reply_id FROM issue_replies r
                 JOIN issues i ON i.id = r.issue_id
                 WHERE r.id = ? AND r.user_id = ? AND r.deleted_at IS NULL
                   AND i.status IN ('open','in_progress') AND i.paused_at IS NULL AND i.deleted_at IS NULL FOR UPDATE"
            );
            $stmt->execute([$replyId, $userId]);
            $row = $stmt->fetch(\PDO::FETCH_ASSOC);
            if (!$row || (int) ($row['accepted_reply_id'] ?? 0) === $replyId) throw new \DomainException('reply_not_editable');
            $oldBody = (string) $row['body'];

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
                "SELECT r.issue_id, i.accepted_reply_id FROM issue_replies r
                 JOIN issues i ON i.id = r.issue_id
                 WHERE r.id = ? AND r.user_id = ? AND r.deleted_at IS NULL
                   AND i.status IN ('open','in_progress','awaiting_confirmation') AND i.paused_at IS NULL AND i.deleted_at IS NULL FOR UPDATE"
            );
            $stmt->execute([$replyId, $userId]);
            $row = $stmt->fetch();
            if (!$row) throw new \DomainException('reply_not_deletable');

            $issueId = (int) $row['issue_id'];
            if ((int) ($row['accepted_reply_id'] ?? 0) === $replyId) throw new \DomainException('accepted_reply_immutable');
            // Keep parent_reply_id intact. The reply becomes a tombstone in the
            // discussion tree while its active children remain attached to it.
            $pdo->prepare('UPDATE issue_replies SET deleted_at = UTC_TIMESTAMP(), updated_at = UTC_TIMESTAMP() WHERE id = ?')
                ->execute([$replyId]);
            if ((int) ($row['accepted_reply_id'] ?? 0) === $replyId) {
                $pdo->prepare(
                    "UPDATE issues SET status = 'in_progress',
                        repair_confirmed_at = NULL, repair_confirmed_by = NULL, closed_at = NULL,
                        updated_at = UTC_TIMESTAMP() WHERE id = ?"
                )->execute([$issueId]);
            }
            $pdo->commit();
            return $issueId;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }

    public static function edit(
        int $issueId, int $userId, string $type, string $title,
        string $description, string $deviceModel, array $steps
    ): void {
        if (!in_array($type, ['help_request', 'knowledge_share'], true) || count($steps) > 30) {
            throw new \DomainException('invalid_post_content');
        }
        $pdo = self::db();
        $ownsTransaction = !$pdo->inTransaction();
        if ($ownsTransaction) $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                "SELECT title, description, measurements FROM issues
                 WHERE id = ? AND user_id = ? AND status IN ('open','in_progress')
                   AND paused_at IS NULL AND deleted_at IS NULL FOR UPDATE"
            );
            $stmt->execute([$issueId, $userId]);
            $old = $stmt->fetch();
            if (!$old) throw new \DomainException('not_editable');
            $pdo->prepare(
                'INSERT INTO issue_edit_history (issue_id, editor_id, previous_title, previous_description, previous_measurements)
                 VALUES (?, ?, ?, ?, ?)'
            )->execute([$issueId, $userId, $old['title'], $old['description'], $old['measurements']]);
            $pdo->prepare(
                "UPDATE issues SET content_type = ?, title = ?, description = ?, device_model = ?,
                    category = CASE WHEN ? = 'knowledge_share' THEN NULL ELSE category END,
                    steps_json = ?, updated_at = UTC_TIMESTAMP() WHERE id = ?"
            )->execute([
                $type, $title, $description, $deviceModel !== '' ? $deviceModel : null, $type,
                $steps !== [] ? json_encode($steps, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) : null, $issueId,
            ]);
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
                "SELECT r.user_id FROM issue_replies r
                 INNER JOIN issues i ON i.id = r.issue_id
                 WHERE r.id = ? AND r.deleted_at IS NULL AND i.paused_at IS NULL
                   AND i.status IN ('open','in_progress') AND i.deleted_at IS NULL
                 FOR UPDATE"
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
            $stmt = $pdo->prepare(
                "SELECT id, accepted_reply_id FROM issues
                 WHERE id = ? AND user_id = ? AND content_type = 'help_request'
                   AND status IN ('open','in_progress') AND paused_at IS NULL AND deleted_at IS NULL FOR UPDATE"
            );
            $stmt->execute([$issueId, $ownerId]);
            $issue = $stmt->fetch(\PDO::FETCH_ASSOC);
            if (!$issue) throw new \DomainException('not_owner_or_closed');
            if ($issue['accepted_reply_id'] !== null) throw new \DomainException('solution_already_accepted');
            $stmt = $pdo->prepare(
                'SELECT id, user_id, outcome_status FROM issue_replies WHERE id = ? AND issue_id = ? AND deleted_at IS NULL FOR UPDATE'
            );
            $stmt->execute([$replyId, $issueId]);
            $reply = $stmt->fetch(\PDO::FETCH_ASSOC);
            if (!$reply) throw new \DomainException('reply_not_in_issue');
            if ((int) $reply['user_id'] === $ownerId) throw new \DomainException('cannot_accept_own_reply');
            $reward = $pdo->prepare(
                "INSERT IGNORE INTO reputation_events (user_id, event_key, points, reason)
                 VALUES (?, ?, 1, 'Accepted help-request solution')"
            );
            $reward->execute([(int) $reply['user_id'], 'issue_solution:' . $issueId . ':accepted']);
            if ($reward->rowCount() !== 1) throw new \DomainException('solution_reward_already_recorded');
            $update = $pdo->prepare(
                "UPDATE issues SET accepted_reply_id = ?, status = 'awaiting_confirmation',
                    updated_at = UTC_TIMESTAMP() WHERE id = ? AND accepted_reply_id IS NULL"
            );
            $update->execute([$replyId, $issueId]);
            if ($update->rowCount() !== 1) throw new \DomainException('solution_already_accepted');
            $pending = $pdo->prepare('SELECT user_id FROM issue_replies WHERE issue_id = ? AND requires_owner_response = 1 AND deleted_at IS NULL ORDER BY created_at ASC LIMIT 1 FOR UPDATE');
            $pending->execute([$issueId]);
            $waitingUserId = $pending->fetchColumn();
            if ($waitingUserId !== false) {
                $pdo->prepare('UPDATE issue_replies SET requires_owner_response = 0, owner_response_started_at = NULL WHERE issue_id = ? AND requires_owner_response = 1 AND deleted_at IS NULL')->execute([$issueId]);
                $followUpCap = $pdo->prepare("SELECT COUNT(*) FROM interaction_rating_events WHERE user_id = ? AND event_type = 'owner_follow_up' AND source_type = 'issue' AND source_id = ? AND created_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 DAY)");
                $followUpCap->execute([$ownerId, $issueId]);
                if ((int) $followUpCap->fetchColumn() === 0) InteractionRating::record(
                    $pdo, $ownerId, (int) $waitingUserId, 'owner_follow_up', 'issue', $issueId,
                    'issue:' . $issueId . ':owner-follow-up:accept', 0.050,
                    'تابع صاحب الطلب الرد بتأكيد الحل المقترح'
                );
            }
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
                   AND status IN ('awaiting_confirmation','open','in_progress') AND paused_at IS NULL AND deleted_at IS NULL FOR UPDATE"
            );
            $stmt->execute([$issueId, $ownerId]);
            $acceptedReplyId = $stmt->fetchColumn();
            if ($acceptedReplyId === false || $acceptedReplyId === null) {
                throw new \DomainException('accepted_reply_required');
            }
            $stmt = $pdo->prepare('SELECT id, user_id, outcome_status FROM issue_replies WHERE id = ? AND issue_id = ? AND deleted_at IS NULL');
            $stmt->execute([(int) $acceptedReplyId, $issueId]);
            $acceptedReply = $stmt->fetch(\PDO::FETCH_ASSOC);
            if (!$acceptedReply) throw new \DomainException('accepted_reply_unavailable');
            if ($acceptedReply['outcome_status'] !== 'solution_worked') throw new \DomainException('solution_outcome_not_confirmed');

            $pdo->prepare(
                'INSERT INTO issue_results (issue_id, submitted_by, was_repaired, final_cause, repair_action, helpful_reply_id)
                 VALUES (?, ?, 1, ?, ?, ?)'
            )->execute([$issueId, $ownerId, $cause, $action, (int) $acceptedReplyId]);

            $pdo->prepare(
                "UPDATE issues SET status = 'resolved', repair_confirmed_at = UTC_TIMESTAMP(),
                    repair_confirmed_by = ?, closed_at = UTC_TIMESTAMP(), updated_at = UTC_TIMESTAMP()
                 WHERE id = ?"
            )->execute([$ownerId, $issueId]);
            $pdo->prepare('UPDATE issue_replies SET requires_owner_response = 0, owner_response_started_at = NULL WHERE issue_id = ?')->execute([$issueId]);
            InteractionRating::record(
                $pdo, (int) $acceptedReply['user_id'], $ownerId, 'accepted_solution', 'issue', $issueId,
                'issue:' . $issueId . ':owner-confirmed-solution', 0.200,
                'أكد صاحب الطلب نجاح الحل'
            );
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
                 AND status IN ('awaiting_confirmation','open','in_progress') AND paused_at IS NULL AND accepted_reply_id IS NOT NULL AND deleted_at IS NULL FOR UPDATE"
            );
            $stmt->execute([$issueId, $ownerId]);
            if (!$stmt->fetchColumn()) throw new \DomainException('not_awaiting_confirmation');

            if ($reason !== '') {
                $pdo->prepare('INSERT INTO issue_diagnostic_updates (issue_id, user_id, body) VALUES (?, ?, ?)')
                    ->execute([$issueId, $ownerId, $reason]);
            }
            $pdo->prepare(
                "UPDATE issues SET status = 'in_progress',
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
                        "INSERT IGNORE INTO reputation_events (user_id, event_key, points, reason) VALUES (?, ?, 5, 'Approved confirmed repair solution')"
                    )->execute([(int) $helperId, 'issue_result:' . $resultId . ':approved']);
                }
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }

    public static function reopen(int $issueId, int $ownerId): void
    {
        $pdo = self::db();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT status FROM issues WHERE id = ? AND user_id = ? AND content_type = 'help_request' AND status IN ('resolved','closed_unresolved') AND deleted_at IS NULL FOR UPDATE");
            $stmt->execute([$issueId, $ownerId]);
            $status = $stmt->fetchColumn();
            if ($status === false) {
                throw new \DomainException('not_reopenable');
            }
            $stmt = $pdo->prepare("SELECT review_status FROM issue_results WHERE issue_id = ? ORDER BY created_at DESC LIMIT 1");
            $stmt->execute([$issueId]);
            $review = $stmt->fetchColumn();
            if ($review === false || $review === 'pending') {
                throw new \DomainException('result_pending_review');
            }
            $pdo->prepare("UPDATE issues SET status = 'open',
                repair_confirmed_at = NULL, repair_confirmed_by = NULL, closed_at = NULL,
                updated_at = UTC_TIMESTAMP() WHERE id = ?")->execute([$issueId]);
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }

    public static function closeWithResult(int $issueId, int $ownerId, bool $repaired, string $cause, string $action, ?int $helpfulReplyId): void
    {
        if ($repaired) {
            throw new \DomainException('repair_requires_accepted_reply_and_confirmation');
        }
        $pdo = self::db();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT id FROM issues WHERE id = ? AND user_id = ? AND content_type = 'help_request' AND status IN ('open','in_progress') AND paused_at IS NULL AND deleted_at IS NULL FOR UPDATE");
            $stmt->execute([$issueId, $ownerId]);
            if (!$stmt->fetchColumn()) throw new \DomainException('not_owner_or_closed');
            if ($helpfulReplyId !== null) {
                $stmt = $pdo->prepare('SELECT id FROM issue_replies WHERE id = ? AND issue_id = ? AND deleted_at IS NULL');
                $stmt->execute([$helpfulReplyId, $issueId]);
                if (!$stmt->fetchColumn()) throw new \DomainException('reply_not_in_issue');
            }
            $pdo->prepare(
                'INSERT INTO issue_results (issue_id, submitted_by, was_repaired, final_cause, repair_action, helpful_reply_id)
                 VALUES (?, ?, 0, ?, NULL, ?)'
            )->execute([$issueId, $ownerId, $cause, $helpfulReplyId]);
            $pdo->prepare("UPDATE issues SET status = 'closed_unresolved', closed_at = UTC_TIMESTAMP(), updated_at = UTC_TIMESTAMP() WHERE id = ?")
                ->execute([$issueId]);
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }
}
