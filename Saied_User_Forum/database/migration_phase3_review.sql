-- SMART LIVING - Phase 3 review migration
-- Target: smart_living_test_db only
-- STATUS: REVIEW ONLY - DO NOT EXECUTE
--
-- Compatibility:
-- - Verified against MariaDB 10.4.32
-- - Verified against existing UNSIGNED INT primary and foreign keys
-- - Preserves existing users, posts, comments and reactions
-- - All new relationships use existing id types
-- - New columns are nullable or have defaults
-- - Reports must target exactly one post or comment
-- - Existing user_warnings remains the canonical source for warning notices;
--   warning rows are not duplicated in notifications
--
-- Backup and restore are required before approval and execution.
USE `smart_living_test_db`;

-- -------------------------------------------------------------------------
-- Profile and preference fields
-- -------------------------------------------------------------------------
SET @sql = IF(EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'profile_image_path'
), 'SELECT 1', 'ALTER TABLE users ADD COLUMN profile_image_path VARCHAR(255) NULL');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF(EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'cover_image_path'
), 'SELECT 1', 'ALTER TABLE users ADD COLUMN cover_image_path VARCHAR(255) NULL');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF(EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'biography'
), 'SELECT 1', 'ALTER TABLE users ADD COLUMN biography TEXT NULL');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF(EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'preferred_language'
), 'SELECT 1', "ALTER TABLE users ADD COLUMN preferred_language ENUM('en','fr','ar') NOT NULL DEFAULT 'en'");
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF(EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'theme_preference'
), 'SELECT 1', "ALTER TABLE users ADD COLUMN theme_preference ENUM('light','dark','system') NOT NULL DEFAULT 'system'");
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Support date-range registration and active-user analytics.
SET @sql = IF(EXISTS (
    SELECT 1 FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND INDEX_NAME = 'idx_users_created_at'
), 'SELECT 1', 'ALTER TABLE users ADD INDEX idx_users_created_at (created_at)');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF(EXISTS (
    SELECT 1 FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND INDEX_NAME = 'idx_users_last_login_at'
), 'SELECT 1', 'ALTER TABLE users ADD INDEX idx_users_last_login_at (last_login_at)');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- -------------------------------------------------------------------------
-- Forum categories and translations
-- -------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS forum_categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(50) NOT NULL UNIQUE,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS forum_category_translations (
    category_id INT UNSIGNED NOT NULL,
    locale ENUM('en','fr','ar') NOT NULL,
    name VARCHAR(100) NOT NULL,
    PRIMARY KEY (category_id, locale),
    CONSTRAINT fk_category_translation_category
        FOREIGN KEY (category_id) REFERENCES forum_categories(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO forum_categories (slug, is_active) VALUES
    ('city-development', 1),
    ('environment', 1),
    ('transportation', 1),
    ('technology', 1),
    ('education', 1),
    ('healthcare', 1);

INSERT IGNORE INTO forum_category_translations (category_id, locale, name)
SELECT id, 'en',
       CASE slug
           WHEN 'city-development' THEN 'City Development'
           WHEN 'environment' THEN 'Environment'
           WHEN 'transportation' THEN 'Transportation'
           WHEN 'technology' THEN 'Technology'
           WHEN 'education' THEN 'Education'
           WHEN 'healthcare' THEN 'Healthcare'
       END
FROM forum_categories
WHERE slug IN ('city-development','environment','transportation','technology','education','healthcare');

INSERT IGNORE INTO forum_category_translations (category_id, locale, name)
SELECT id, 'fr',
       CASE slug
           WHEN 'city-development' THEN 'Développement urbain'
           WHEN 'environment' THEN 'Environnement'
           WHEN 'transportation' THEN 'Transports'
           WHEN 'technology' THEN 'Technologie'
           WHEN 'education' THEN 'Éducation'
           WHEN 'healthcare' THEN 'Santé'
       END
FROM forum_categories
WHERE slug IN ('city-development','environment','transportation','technology','education','healthcare');

INSERT IGNORE INTO forum_category_translations (category_id, locale, name)
SELECT id, 'ar',
       CASE slug
           WHEN 'city-development' THEN 'التنمية الحضرية'
           WHEN 'environment' THEN 'البيئة'
           WHEN 'transportation' THEN 'النقل'
           WHEN 'technology' THEN 'التكنولوجيا'
           WHEN 'education' THEN 'التعليم'
           WHEN 'healthcare' THEN 'الرعاية الصحية'
       END
FROM forum_categories
WHERE slug IN ('city-development','environment','transportation','technology','education','healthcare');

-- -------------------------------------------------------------------------
-- Post category
-- -------------------------------------------------------------------------
SET @sql = IF(EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'posts' AND COLUMN_NAME = 'category_id'
), 'SELECT 1', 'ALTER TABLE posts ADD COLUMN category_id INT UNSIGNED NULL');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF(EXISTS (
    SELECT 1 FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'posts' AND INDEX_NAME = 'idx_posts_category'
), 'SELECT 1', 'ALTER TABLE posts ADD INDEX idx_posts_category (category_id)');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF(EXISTS (
    SELECT 1 FROM information_schema.KEY_COLUMN_USAGE
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'posts'
      AND CONSTRAINT_NAME = 'fk_posts_category'
), 'SELECT 1', 'ALTER TABLE posts ADD CONSTRAINT fk_posts_category FOREIGN KEY (category_id) REFERENCES forum_categories(id) ON DELETE SET NULL');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- -------------------------------------------------------------------------
-- Nested comments
-- -------------------------------------------------------------------------
SET @sql = IF(EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'comments' AND COLUMN_NAME = 'parent_id'
), 'SELECT 1', 'ALTER TABLE comments ADD COLUMN parent_id INT UNSIGNED NULL');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF(EXISTS (
    SELECT 1 FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'comments' AND INDEX_NAME = 'idx_comments_parent'
), 'SELECT 1', 'ALTER TABLE comments ADD INDEX idx_comments_parent (parent_id)');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF(EXISTS (
    SELECT 1 FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'comments' AND INDEX_NAME = 'idx_comments_created_at'
), 'SELECT 1', 'ALTER TABLE comments ADD INDEX idx_comments_created_at (created_at)');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF(EXISTS (
    SELECT 1 FROM information_schema.KEY_COLUMN_USAGE
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'comments'
      AND CONSTRAINT_NAME = 'fk_comments_parent'
), 'SELECT 1', 'ALTER TABLE comments ADD CONSTRAINT fk_comments_parent FOREIGN KEY (parent_id) REFERENCES comments(id) ON DELETE CASCADE');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- -------------------------------------------------------------------------
-- Hashtags, bookmarks, notifications and reports
-- -------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS forum_tags (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    name_normalized VARCHAR(100) NOT NULL UNIQUE,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS forum_post_tags (
    post_id INT UNSIGNED NOT NULL,
    tag_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (post_id, tag_id),
    CONSTRAINT fk_post_tags_post FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
    CONSTRAINT fk_post_tags_tag FOREIGN KEY (tag_id) REFERENCES forum_tags(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS forum_bookmarks (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    post_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_forum_bookmark_user_post (post_id, user_id),
    CONSTRAINT fk_forum_bookmarks_post FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
    CONSTRAINT fk_forum_bookmarks_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Warning notices remain in user_warnings; this table stores other forum events.
CREATE TABLE IF NOT EXISTS notifications (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    actor_id INT UNSIGNED NULL,
    type VARCHAR(50) NOT NULL,
    event_key VARCHAR(191) NULL,
    post_id INT UNSIGNED NULL,
    comment_id INT UNSIGNED NULL,
    message VARCHAR(255) NOT NULL,
    read_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_notifications_event_key (event_key),
    INDEX idx_notifications_user_read (user_id, read_at, created_at),
    CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_notifications_actor FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_notifications_post FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
    CONSTRAINT fk_notifications_comment FOREIGN KEY (comment_id) REFERENCES comments(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS forum_reports (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reporter_id INT UNSIGNED NOT NULL,
    post_id INT UNSIGNED NULL,
    comment_id INT UNSIGNED NULL,
    reason VARCHAR(100) NOT NULL,
    details TEXT NULL,
    status ENUM('open','reviewed','resolved','dismissed') NOT NULL DEFAULT 'open',
    reviewed_by INT UNSIGNED NULL,
    reviewed_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_forum_reports_status (status, created_at),
    CONSTRAINT fk_forum_reports_reporter FOREIGN KEY (reporter_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_forum_reports_post FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
    CONSTRAINT fk_forum_reports_comment FOREIGN KEY (comment_id) REFERENCES comments(id) ON DELETE CASCADE,
    CONSTRAINT fk_forum_reports_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @sql = IF(EXISTS (
    SELECT 1 FROM information_schema.TABLE_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'forum_reports'
      AND CONSTRAINT_NAME = 'chk_forum_reports_single_target'
), 'SELECT 1', 'ALTER TABLE forum_reports ADD CONSTRAINT chk_forum_reports_single_target CHECK ((post_id IS NOT NULL AND comment_id IS NULL) OR (post_id IS NULL AND comment_id IS NOT NULL))');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- -------------------------------------------------------------------------
-- Measurable achievements
-- -------------------------------------------------------------------------
-- For activity achievements, match_mode='any' awards when any non-zero
-- threshold is met; 'all' requires every non-zero threshold to be met.
-- Registration achievements are awarded at account creation.
CREATE TABLE IF NOT EXISTS achievements (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(50) NOT NULL UNIQUE,
    title VARCHAR(100) NOT NULL,
    description VARCHAR(255) NOT NULL,
    award_trigger ENUM('registration','activity') NOT NULL DEFAULT 'activity',
    match_mode ENUM('all','any') NOT NULL DEFAULT 'any',
    required_posts INT UNSIGNED NOT NULL DEFAULT 0,
    required_comments INT UNSIGNED NOT NULL DEFAULT 0,
    required_reactions INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_achievements (
    user_id INT UNSIGNED NOT NULL,
    achievement_id INT UNSIGNED NOT NULL,
    earned_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, achievement_id),
    CONSTRAINT fk_user_achievements_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_user_achievements_achievement
        FOREIGN KEY (achievement_id) REFERENCES achievements(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO achievements
    (slug, title, description, award_trigger, match_mode, required_posts, required_comments, required_reactions)
VALUES
    ('new-member', 'New Member', 'Registered a Smart Living account', 'registration', 'any', 0, 0, 0),
    ('active-citizen', 'Active Citizen', 'Published at least 5 posts OR 5 comments', 'activity', 'any', 5, 5, 0),
    ('community-leader', 'Community Leader', 'Published at least 25 posts OR 25 comments', 'activity', 'any', 25, 25, 0),
    ('top-contributor', 'Top Contributor', 'Published at least 100 posts OR 100 comments OR received 100 reactions', 'activity', 'any', 100, 100, 100);

