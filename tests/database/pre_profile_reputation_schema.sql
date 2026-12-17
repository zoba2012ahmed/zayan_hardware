-- Disposable synthetic pre-PROFILE_REPUTATION_V1 schema for upgrade integration tests only.
CREATE TABLE users (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    username VARCHAR(80) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_fixture_users_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE issues (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    title VARCHAR(180) NOT NULL,
    status ENUM('open','in_progress','awaiting_confirmation','resolved','closed_unresolved') NOT NULL DEFAULT 'open',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL,
    deleted_at DATETIME NULL,
    PRIMARY KEY (id),
    KEY idx_fixture_issues_user (user_id),
    CONSTRAINT fk_fixture_issue_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE issue_replies (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    issue_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    body TEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL,
    deleted_at DATETIME NULL,
    PRIMARY KEY (id),
    KEY idx_fixture_replies_issue (issue_id),
    CONSTRAINT fk_fixture_reply_issue FOREIGN KEY (issue_id) REFERENCES issues(id) ON DELETE RESTRICT,
    CONSTRAINT fk_fixture_reply_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE technician_profiles (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    specialization VARCHAR(80) NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_fixture_technician_user (user_id),
    CONSTRAINT fk_fixture_technician_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE reputation_events (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    event_key VARCHAR(190) NOT NULL,
    points INT NOT NULL,
    reason VARCHAR(255) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_fixture_reputation_event (event_key),
    CONSTRAINT fk_fixture_reputation_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO users (username) VALUES ('upgrade-fixture-owner'), ('upgrade-fixture-helper');
INSERT INTO issues (user_id, title) VALUES (1, 'Synthetic upgrade fixture issue');
INSERT INTO issue_replies (issue_id, user_id, body) VALUES (1, 2, 'Synthetic upgrade fixture reply');
INSERT INTO technician_profiles (user_id, specialization) VALUES (1, 'mobile');
INSERT INTO reputation_events (user_id, event_key, points, reason) VALUES (1, 'fixture:pre-upgrade', 3, 'Synthetic pre-upgrade points');
