-- Forward-only, data-preserving upgrade for the post-details engagement workspace.
-- Idempotent object guards support both older installations and fresh installs
-- whose canonical schema already contains these objects.
-- The local updater takes a private mysqldump backup before applying this file.

SET @has_views_count = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'issues' AND COLUMN_NAME = 'views_count'
);
SET @ddl = IF(@has_views_count = 0,
    'ALTER TABLE issues ADD COLUMN views_count INT UNSIGNED NOT NULL DEFAULT 0 AFTER status',
    'SELECT 1'
);
PREPARE zayan_stmt FROM @ddl;
EXECUTE zayan_stmt;
DEALLOCATE PREPARE zayan_stmt;

SET @has_pinned_reply_id = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'issues' AND COLUMN_NAME = 'pinned_reply_id'
);
SET @ddl = IF(@has_pinned_reply_id = 0,
    'ALTER TABLE issues ADD COLUMN pinned_reply_id BIGINT UNSIGNED NULL AFTER accepted_reply_id',
    'SELECT 1'
);
PREPARE zayan_stmt FROM @ddl;
EXECUTE zayan_stmt;
DEALLOCATE PREPARE zayan_stmt;

SET @has_owner_outcome = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'issue_replies' AND COLUMN_NAME = 'owner_outcome'
);
SET @ddl = IF(@has_owner_outcome = 0,
    'ALTER TABLE issue_replies ADD COLUMN owner_outcome ENUM(''success'',''failed'',''irrelevant'') NULL AFTER body',
    'SELECT 1'
);
PREPARE zayan_stmt FROM @ddl;
EXECUTE zayan_stmt;
DEALLOCATE PREPARE zayan_stmt;

CREATE TABLE IF NOT EXISTS issue_likes (
    issue_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (issue_id, user_id),
    KEY idx_issue_likes_user_created (user_id, created_at),
    CONSTRAINT fk_issue_likes_issue FOREIGN KEY (issue_id) REFERENCES issues(id) ON DELETE RESTRICT,
    CONSTRAINT fk_issue_likes_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS issue_followers (
    issue_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (issue_id, user_id),
    KEY idx_issue_followers_user_created (user_id, created_at),
    CONSTRAINT fk_issue_followers_issue FOREIGN KEY (issue_id) REFERENCES issues(id) ON DELETE RESTRICT,
    CONSTRAINT fk_issue_followers_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS issue_bookmarks (
    issue_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (issue_id, user_id),
    KEY idx_issue_bookmarks_user_created (user_id, created_at),
    CONSTRAINT fk_issue_bookmarks_issue FOREIGN KEY (issue_id) REFERENCES issues(id) ON DELETE RESTRICT,
    CONSTRAINT fk_issue_bookmarks_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS issue_status_history (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    issue_id BIGINT UNSIGNED NOT NULL,
    actor_user_id BIGINT UNSIGNED NOT NULL,
    old_status VARCHAR(32) NOT NULL,
    new_status VARCHAR(32) NOT NULL,
    reason VARCHAR(1000) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_issue_status_history_issue_created (issue_id, created_at, id),
    KEY idx_issue_status_history_actor (actor_user_id),
    CONSTRAINT fk_issue_status_history_issue FOREIGN KEY (issue_id) REFERENCES issues(id) ON DELETE RESTRICT,
    CONSTRAINT fk_issue_status_history_actor FOREIGN KEY (actor_user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS issue_reply_outcome_history (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    issue_id BIGINT UNSIGNED NOT NULL,
    reply_id BIGINT UNSIGNED NOT NULL,
    actor_user_id BIGINT UNSIGNED NOT NULL,
    previous_outcome ENUM('success','failed','irrelevant') NULL,
    new_outcome ENUM('success','failed','irrelevant') NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_reply_outcome_history_issue_created (issue_id, created_at, id),
    KEY idx_reply_outcome_history_reply_created (reply_id, created_at, id),
    CONSTRAINT fk_reply_outcome_history_issue FOREIGN KEY (issue_id) REFERENCES issues(id) ON DELETE RESTRICT,
    CONSTRAINT fk_reply_outcome_history_reply FOREIGN KEY (reply_id) REFERENCES issue_replies(id) ON DELETE RESTRICT,
    CONSTRAINT fk_reply_outcome_history_actor FOREIGN KEY (actor_user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
