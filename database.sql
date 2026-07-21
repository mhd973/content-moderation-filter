-- Safe local schema for the Content Moderation Filter prototype.
-- Select or create the database outside this file, then import this schema.

CREATE TABLE IF NOT EXISTS moderation_rules (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    phrase VARCHAR(255) NOT NULL UNIQUE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS posts (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX posts_created_at_index (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- These rules are deliberately synthetic and exist only to demonstrate setup.
INSERT IGNORE INTO moderation_rules (phrase) VALUES
    ('synthetic blocked phrase'),
    ('عبارة تجريبية محظورة');
