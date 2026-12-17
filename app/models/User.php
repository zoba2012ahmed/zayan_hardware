<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class User extends Model
{
    /** True when an account identifier is already registered. */
    public static function exists(string $field, string $value): bool
    {
        if (!in_array($field, ['username', 'email', 'phone'], true)) {
            throw new \InvalidArgumentException('Invalid field.');
        }

        $stmt = self::db()->prepare('SELECT 1 FROM users WHERE ' . $field . ' = ? LIMIT 1');
        $stmt->execute([$value]);

        return $stmt->fetchColumn() !== false;
    }

    /** Returns usernames already taken from one bounded IN query. */
    public static function existingUsernames(array $usernames): array
    {
        $usernames = array_values(array_unique(array_filter($usernames, 'is_string')));
        if (!$usernames) return [];
        $placeholders = implode(',', array_fill(0, count($usernames), '?'));
        $stmt = self::db()->prepare('SELECT username FROM users WHERE username IN (' . $placeholders . ')');
        $stmt->execute($usernames);
        return array_column($stmt->fetchAll(), 'username');
    }

    /** Login lookup in exactly one identifier column, selected by the caller. */
    public static function findForLogin(string $identifier, string $type = 'username'): ?array
    {
        if (!in_array($type, ['username', 'email', 'phone'], true)) {
            throw new \InvalidArgumentException('Invalid login identifier type.');
        }

        $stmt = self::db()->prepare(
            'SELECT id, username, password_hash, account_status, auth_version
             FROM users
             WHERE ' . $type . ' = ?
             LIMIT 1'
        );
        $stmt->execute([$identifier]);
        return $stmt->fetch() ?: null;
    }

    /** Safe columns only: never returns the password hash. */
    public static function findById(int $id): ?array
    {
        $stmt = self::db()->prepare(
            'SELECT id, username, display_name, social_bio, email, role, account_status, created_at,
                   avatar_key, avatar_path, accept_help_requests,
                   community_rank_hidden, show_last_activity, technical_profile_public
             FROM users WHERE id = ? LIMIT 1'
        );
        $stmt->execute([$id]);

        return $stmt->fetch() ?: null;
    }

    /** Save the member's public-profile visibility preferences. */
    public static function saveProfilePrivacy(int $userId, bool $hideRank, bool $showLastActivity, bool $technicalProfilePublic): void
    {
        self::db()->prepare(
            'UPDATE users SET community_rank_hidden = ?, show_last_activity = ?, technical_profile_public = ?, updated_at = UTC_TIMESTAMP() WHERE id = ?'
        )->execute([$hideRank ? 1 : 0, $showLastActivity ? 1 : 0, $technicalProfilePublic ? 1 : 0, $userId]);
    }

    public static function communityPointSummary(int $userId): array
    {
        $stmt = self::db()->prepare(
            'SELECT COALESCE(SUM(CASE WHEN points > 0 THEN points ELSE 0 END), 0) AS gained,
                    COALESCE(SUM(CASE WHEN points < 0 THEN ABS(points) ELSE 0 END), 0) AS lost,
                    COALESCE(SUM(points), 0) AS total
             FROM reputation_events WHERE user_id = ?'
        );
        $stmt->execute([$userId]);
        return $stmt->fetch() ?: ['gained' => 0, 'lost' => 0, 'total' => 0];
    }

    public static function communityPointHistory(int $userId, int $limit = 50): array
    {
        $limit = max(1, min(100, $limit));
        $stmt = self::db()->prepare(
            'SELECT points, reason, created_at FROM reputation_events
             WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT ' . $limit
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    /** Returns the internal authentication version without exposing it to view data. */
    public static function authVersion(int $id): ?int
    {
        $stmt = self::db()->prepare('SELECT auth_version FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $value = $stmt->fetchColumn();
        return $value === false ? null : (int) $value;
    }

    public static function findProfileByUsername(string $username): ?array
    {
        $sql = 'SELECT u.id, u.username, u.display_name, u.social_bio, u.role, u.account_status, u.created_at, u.last_login_at,
                       u.avatar_key, u.avatar_path, u.accept_help_requests,
                       u.community_rank_hidden, u.show_last_activity, u.technical_profile_public,
                       COALESCE((SELECT SUM(re.points) FROM reputation_events re WHERE re.user_id = u.id), 0) AS community_points,
                       LEAST(5.0, GREATEST(0.0, 5.0 + COALESCE((
                           SELECT SUM(ire.score_delta * EXP(-GREATEST(TIMESTAMPDIFF(DAY, ire.created_at, UTC_TIMESTAMP()), 0) / 90.0))
                           FROM interaction_rating_events ire WHERE ire.user_id = u.id
                       ), 0))) AS interaction_rating,
                       p.device_focus,
                       (SELECT GROUP_CONCAT(uds.device_type ORDER BY FIELD(uds.device_type, \'iphone\', \'android\') SEPARATOR \',\')
                        FROM user_device_specializations uds WHERE uds.user_id = u.id) AS device_specializations,
                       p.tech_level, p.board_experience, p.level_verified, p.workshop_name, p.biography AS technical_biography
                FROM users u
                LEFT JOIN technician_profiles p ON p.user_id = u.id
                WHERE u.username = ? LIMIT 1';
        $stmt = self::db()->prepare($sql);
        $stmt->execute([$username]);
        return $stmt->fetch() ?: null;
    }

    public static function skillRatings(int $userId): array
    {
        $stmt = self::db()->prepare(
            'SELECT d.name_ar AS skill_name, r.rating, r.approved_assessments
             FROM user_skill_ratings r
             JOIN skill_domains d ON d.id = r.skill_domain_id
             WHERE r.user_id = ?
             ORDER BY d.sort_order, d.name_ar'
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    /**
     * Save registration-stage profile data using the normalized schema created
     * by the registration and skills migrations. Assessment-backed ratings are
     * historical evidence and are never deleted when self-selected skills change.
     */
    public static function saveRegistrationStage2(int $userId, string $username, string $specialization, ?string $experience, array $devices): void
    {
        $pdo = self::db();
        $pdo->beginTransaction();
        try {
            $pdo->prepare('UPDATE users SET username = ? WHERE id = ?')->execute([$username, $userId]);

            $validDevices = array_values(array_unique(array_filter(
                $devices,
                static fn ($device): bool => is_string($device) && in_array($device, ['iphone', 'android'], true)
            )));
            $deviceFocus = $validDevices[0] ?? null;
            $validExperience = in_array($experience, ['lt1', '1-3', '3-5', '5-10', 'gt10'], true)
                ? $experience : null;

            $pdo->prepare(
                'UPDATE technician_profiles SET device_focus = ?, board_experience = ? WHERE user_id = ?'
            )->execute([$deviceFocus, $validExperience, $userId]);

            $pdo->prepare('DELETE FROM user_device_specializations WHERE user_id = ?')->execute([$userId]);
            $deviceStmt = $pdo->prepare('INSERT INTO user_device_specializations (user_id, device_type) VALUES (?, ?)');
            foreach ($validDevices as $device) {
                $deviceStmt->execute([$userId, $device]);
            }

            $pdo->prepare('DELETE FROM user_skill_domains WHERE user_id = ?')->execute([$userId]);
            $pdo->prepare(
                'INSERT INTO user_skill_domains (user_id, skill_domain_id)
                 SELECT ?, id FROM skill_domains WHERE slug = ? AND is_active = 1'
            )->execute([$userId, $specialization]);
            $pdo->prepare(
                'INSERT IGNORE INTO user_skill_ratings (user_id, skill_domain_id, rating)
                 SELECT ?, id, 0 FROM skill_domains WHERE slug = ? AND is_active = 1'
            )->execute([$userId, $specialization]);

            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }




    /** Verify the current password, update the hash, and revoke every existing session atomically. */
    public static function changePassword(int $userId, string $currentPassword, string $newPasswordHash): bool
    {
        $pdo = self::db();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ? AND account_status = \'active\' FOR UPDATE');
            $stmt->execute([$userId]);
            $hash = $stmt->fetchColumn();
            if (!is_string($hash) || !password_verify($currentPassword, $hash)) {
                $pdo->rollBack();
                return false;
            }
            $pdo->prepare(
                'UPDATE users SET password_hash = ?, auth_version = auth_version + 1, updated_at = UTC_TIMESTAMP() WHERE id = ?'
            )->execute([$newPasswordHash, $userId]);
            $pdo->commit();
            return true;
        } catch (\\Throwable $error) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $error;
        }
    }

    /** Revoke all active browser sessions for this account. */
    public static function revokeAllSessions(int $userId): void
    {
        self::db()->prepare(
            'UPDATE users SET auth_version = auth_version + 1, updated_at = UTC_TIMESTAMP() WHERE id = ? AND account_status = \'active\''
        )->execute([$userId]);
    }

    /** Update social identity separately from the technical profile. */
    public static function saveSocialProfile(int $userId, string $displayName, string $biography): void
    {
        self::db()->prepare(
            'UPDATE users SET display_name = ?, social_bio = ?, updated_at = UTC_TIMESTAMP() WHERE id = ?'
        )->execute([$displayName, $biography !== '' ? $biography : null, $userId]);
    }

    /** Return the editable technical profile and active skill-domain choices. */
    public static function technicalSettings(int $userId): array
    {
        $profile = self::db()->prepare(
            'SELECT tech_level, board_experience, workshop_name, biography
             FROM technician_profiles WHERE user_id = ? LIMIT 1'
        );
        $profile->execute([$userId]);
        $technical = $profile->fetch() ?: [];

        $devices = self::db()->prepare(
            'SELECT device_type FROM user_device_specializations WHERE user_id = ? ORDER BY device_type'
        );
        $devices->execute([$userId]);

        $skills = self::db()->prepare(
            'SELECT sd.slug FROM user_skill_domains usd
             JOIN skill_domains sd ON sd.id = usd.skill_domain_id
             WHERE usd.user_id = ? AND sd.is_active = 1 ORDER BY sd.sort_order, sd.name_ar'
        );
        $skills->execute([$userId]);

        $available = self::db()->query(
            'SELECT slug, name_ar FROM skill_domains WHERE is_active = 1 ORDER BY sort_order, name_ar'
        )->fetchAll();

        return [
            'profile' => $technical,
            'devices' => array_column($devices->fetchAll(), 'device_type'),
            'skills' => array_column($skills->fetchAll(), 'slug'),
            'available_skills' => $available,
        ];
    }

    /** Save editable technical details atomically without touching assessment history. */
    public static function saveTechnicalSettings(int $userId, array $devices, array $skills, ?string $experience, string $workshop, string $biography): void
    {
        $validDevices = array_values(array_unique(array_filter(
            $devices,
            static fn ($device): bool => is_string($device) && in_array($device, ['iphone', 'android'], true)
        )));
        $validExperience = in_array($experience, ['lt1', '1-3', '3-5', '5-10', 'gt10'], true) ? $experience : null;
        $validSkills = array_values(array_unique(array_filter(
            $skills,
            static fn ($skill): bool => is_string($skill) && preg_match('/^[a-z0-9_-]{1,80}$/D', $skill) === 1
        )));

        $pdo = self::db();
        $pdo->beginTransaction();
        try {
            $pdo->prepare(
                'UPDATE technician_profiles SET board_experience = ?, workshop_name = ?, biography = ? WHERE user_id = ?'
            )->execute([
                $validExperience,
                $workshop !== '' ? $workshop : null,
                $biography !== '' ? $biography : null,
                $userId,
            ]);

            $pdo->prepare('DELETE FROM user_device_specializations WHERE user_id = ?')->execute([$userId]);
            $deviceInsert = $pdo->prepare('INSERT INTO user_device_specializations (user_id, device_type) VALUES (?, ?)');
            foreach ($validDevices as $device) $deviceInsert->execute([$userId, $device]);

            $pdo->prepare('DELETE FROM user_skill_domains WHERE user_id = ?')->execute([$userId]);
            $domainInsert = $pdo->prepare(
                'INSERT INTO user_skill_domains (user_id, skill_domain_id)
                 SELECT ?, id FROM skill_domains WHERE slug = ? AND is_active = 1'
            );
            $ratingInsert = $pdo->prepare(
                'INSERT IGNORE INTO user_skill_ratings (user_id, skill_domain_id, rating)
                 SELECT ?, id, 0 FROM skill_domains WHERE slug = ? AND is_active = 1'
            );
            foreach ($validSkills as $skill) {
                $domainInsert->execute([$userId, $skill]);
                $ratingInsert->execute([$userId, $skill]);
            }
            $pdo->commit();
        } catch (\Throwable $error) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $error;
        }
    }

    /** Save the selected built-in avatar or a validated uploaded avatar path. */
    public static function saveAvatar(int $userId, string $avatarKey, ?string $avatarPath = null): void
    {
        $allowed = ['technician-blue', 'technician-cyan', 'technician-violet', 'technician-green', 'technician-orange', 'technician-red'];
        if ($avatarPath === null && !in_array($avatarKey, $allowed, true)) {
            throw new \InvalidArgumentException('Invalid avatar key.');
        }
        self::db()->prepare('UPDATE users SET avatar_key = ?, avatar_path = ? WHERE id = ?')
            ->execute([$avatarKey, $avatarPath, $userId]);
    }

    public static function setHelpRequestsEnabled(int $userId, bool $enabled): void
    {
        self::db()->prepare('UPDATE users SET accept_help_requests = ? WHERE id = ?')
            ->execute([$enabled ? 1 : 0, $userId]);
    }

    /** Save optional profile details. */
    public static function saveOptionalProfile(int $userId, string $workshop, string $biography): void
    {
        self::db()->prepare('UPDATE technician_profiles SET workshop_name = ?, biography = ? WHERE user_id = ?')
            ->execute([$workshop !== '' ? $workshop : null, $biography !== '' ? $biography : null, $userId]);
    }

    /** Replace a user's optional device specializations. */
    public static function saveDeviceSpecializations(int $userId, array $devices): void
    {
        $pdo = self::db();
        $pdo->beginTransaction();
        try {
            $pdo->prepare('DELETE FROM user_device_specializations WHERE user_id = ?')->execute([$userId]);
            $stmt = $pdo->prepare('INSERT INTO user_device_specializations (user_id, device_type) VALUES (?, ?)');
            foreach (array_unique($devices) as $device) {
                if (in_array($device, ['iphone', 'android'], true)) {
                    $stmt->execute([$userId, $device]);
                }
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }

    /** Save optional workshop and technical skill domains. */
    public static function saveOptionalSkills(int $userId, array $skills, string $workshop): void
    {
        $pdo = self::db();
        $pdo->beginTransaction();
        try {
            $pdo->prepare('UPDATE technician_profiles SET workshop_name = ? WHERE user_id = ?')
                ->execute([$workshop !== '' ? $workshop : null, $userId]);
            $pdo->prepare('DELETE FROM user_skill_domains WHERE user_id = ?')->execute([$userId]);
            // Ratings are backed by approved assessments. Editing the self-selected
            // skill list must never erase earned assessment history or reset scores.
            $domainStmt = $pdo->prepare('INSERT INTO user_skill_domains (user_id, skill_domain_id) SELECT ?, id FROM skill_domains WHERE slug = ? AND is_active = 1');
            $ratingStmt = $pdo->prepare('INSERT IGNORE INTO user_skill_ratings (user_id, skill_domain_id, rating) SELECT ?, id, 0 FROM skill_domains WHERE slug = ? AND is_active = 1');
            foreach (array_unique($skills) as $skill) {
                $domainStmt->execute([$userId, $skill]);
                $ratingStmt->execute([$userId, $skill]);
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Mark an account login without allowing a stale in-flight password check
     * to overwrite a password that an administrator has just reset.
     */
    public static function markLoggedIn(
        int $id,
        ?string $newHash = null,
        ?int $expectedAuthVersion = null
    ): bool {
        if ($expectedAuthVersion !== null) {
            if ($newHash !== null) {
                $stmt = self::db()->prepare(
                    "UPDATE users
                     SET last_login_at = UTC_TIMESTAMP(), password_hash = ?
                     WHERE id = ? AND account_status = 'active' AND auth_version = ?"
                );
                $stmt->execute([$newHash, $id, $expectedAuthVersion]);
            } else {
                $stmt = self::db()->prepare(
                    "UPDATE users SET last_login_at = UTC_TIMESTAMP()
                     WHERE id = ? AND account_status = 'active' AND auth_version = ?"
                );
                $stmt->execute([$id, $expectedAuthVersion]);
            }

            // rowCount() can be zero when last_login_at is unchanged within the
            // same SQL second. Read the version separately; no stale hash write
            // can occur because the UPDATE itself includes the version guard.
            return self::authVersion($id) === $expectedAuthVersion
                && self::isActive($id);
        }

        if ($newHash !== null) {
            self::db()->prepare(
                "UPDATE users SET last_login_at = UTC_TIMESTAMP(), password_hash = ?
                 WHERE id = ? AND account_status = 'active'"
            )->execute([$newHash, $id]);
        } else {
            self::db()->prepare(
                "UPDATE users SET last_login_at = UTC_TIMESTAMP()
                 WHERE id = ? AND account_status = 'active'"
            )->execute([$id]);
        }

        return self::isActive($id);
    }

    private static function isActive(int $id): bool
    {
        $stmt = self::db()->prepare(
            "SELECT 1 FROM users WHERE id = ? AND account_status = 'active' LIMIT 1"
        );
        $stmt->execute([$id]);
        return $stmt->fetchColumn() !== false;
    }

    /** Creates the user and technician profile in a single transaction. */
    public static function create(array $account, array $profile): int
    {
        $pdo = self::db();
        $pdo->beginTransaction();
        try {
            $pdo->prepare(
                'INSERT INTO users (username, display_name, email, phone, password_hash, role, account_status)
                 VALUES (?, ?, ?, ?, ?, \'member\', \'active\')'
            )->execute([
                $account['username'],
                $account['display_name'],
                $account['email'] ?? null,
                $account['phone'] ?? null,
                $account['password_hash'],
            ]);
            $id = (int) $pdo->lastInsertId();

            $pdo->prepare(
                'INSERT INTO technician_profiles (user_id, device_focus, tech_level, board_experience, level_verified, biography, workshop_name)
                 VALUES (?, ?, ?, ?, 0, ?, ?)'
            )->execute([
                $id,
                $profile['device_focus'],
                $profile['tech_level'],
                $profile['board_experience'] ?? null,
                $profile['biography'] ?? null,
                $profile['workshop_name'] ?? null,
            ]);
            $deviceStmt = $pdo->prepare('INSERT INTO user_device_specializations (user_id, device_type) VALUES (?, ?)');
            $devices = $profile['device_focuses'] ?? [$profile['device_focus']];
            foreach (array_unique($devices) as $device) {
                if (in_array($device, ['iphone', 'android'], true)) {
                    $deviceStmt->execute([$id, $device]);
                }
            }

            $pdo->prepare(
                'INSERT INTO terms_acceptances (user_id, terms_version, ip_hash) VALUES (?, ?, ?)'
            )->execute([
                $id,
                (string) ($account['terms_version'] ?? ''),
                $account['terms_ip_hash'] ?? null,
            ]);

            $pdo->commit();
            return $id;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }
}
