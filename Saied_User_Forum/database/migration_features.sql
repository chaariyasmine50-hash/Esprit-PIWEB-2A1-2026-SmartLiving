-- Smart Living - resumable/idempotent feature upgrade for smart_living_test_db only.
-- Export a database backup in phpMyAdmin before running this script.
-- New installations: use schema.sql, not this migration.
-- Requires existing users, posts, comments with UNSIGNED INT id keys.
USE smart_living_test_db;
-- Add users.banned_at only if absent.
SET @upgrade_sql = IF(EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'banned_at'
), 'SELECT 1', 'ALTER TABLE `users` ADD COLUMN `banned_at` DATETIME NULL');
PREPARE smartcity_stmt FROM @upgrade_sql;
EXECUTE smartcity_stmt;
DEALLOCATE PREPARE smartcity_stmt;
-- Add users.banned_until only if absent.
SET @upgrade_sql = IF(EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'banned_until'
), 'SELECT 1', 'ALTER TABLE `users` ADD COLUMN `banned_until` DATETIME NULL');
PREPARE smartcity_stmt FROM @upgrade_sql;
EXECUTE smartcity_stmt;
DEALLOCATE PREPARE smartcity_stmt;
-- Add users.ban_reason only if absent.
SET @upgrade_sql = IF(EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'ban_reason'
), 'SELECT 1', 'ALTER TABLE `users` ADD COLUMN `ban_reason` TEXT NULL');
PREPARE smartcity_stmt FROM @upgrade_sql;
EXECUTE smartcity_stmt;
DEALLOCATE PREPARE smartcity_stmt;
-- Add users.banned_by only if absent.
SET @upgrade_sql = IF(EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'banned_by'
), 'SELECT 1', 'ALTER TABLE `users` ADD COLUMN `banned_by` INT UNSIGNED NULL');
PREPARE smartcity_stmt FROM @upgrade_sql;
EXECUTE smartcity_stmt;
DEALLOCATE PREPARE smartcity_stmt;
-- Add users.last_login_at only if absent.
SET @upgrade_sql = IF(EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'last_login_at'
), 'SELECT 1', 'ALTER TABLE `users` ADD COLUMN `last_login_at` DATETIME NULL');
PREPARE smartcity_stmt FROM @upgrade_sql;
EXECUTE smartcity_stmt;
DEALLOCATE PREPARE smartcity_stmt;
-- Add posts.image_path only if absent.
SET @upgrade_sql = IF(EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'posts' AND COLUMN_NAME = 'image_path'
), 'SELECT 1', 'ALTER TABLE `posts` ADD COLUMN `image_path` VARCHAR(255) NULL');
PREPARE smartcity_stmt FROM @upgrade_sql;
EXECUTE smartcity_stmt;
DEALLOCATE PREPARE smartcity_stmt;
-- Add comments.image_path only if absent.
SET @upgrade_sql = IF(EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'comments' AND COLUMN_NAME = 'image_path'
), 'SELECT 1', 'ALTER TABLE `comments` ADD COLUMN `image_path` VARCHAR(255) NULL');
PREPARE smartcity_stmt FROM @upgrade_sql;
EXECUTE smartcity_stmt;
DEALLOCATE PREPARE smartcity_stmt;
-- Preserve emoji content; skip the column change when the target charset is already present.
SET @upgrade_sql = IF(EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'posts' AND COLUMN_NAME = 'content'
      AND CHARACTER_SET_NAME = 'utf8mb4' AND COLLATION_NAME = 'utf8mb4_unicode_ci'
), 'SELECT 1', 'ALTER TABLE `posts` MODIFY `content` TEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL');
PREPARE smartcity_stmt FROM @upgrade_sql;
EXECUTE smartcity_stmt;
DEALLOCATE PREPARE smartcity_stmt;
SET @upgrade_sql = IF(EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'comments' AND COLUMN_NAME = 'content'
      AND CHARACTER_SET_NAME = 'utf8mb4' AND COLLATION_NAME = 'utf8mb4_unicode_ci'
), 'SELECT 1', 'ALTER TABLE `comments` MODIFY `content` TEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL');
PREPARE smartcity_stmt FROM @upgrade_sql;
EXECUTE smartcity_stmt;
DEALLOCATE PREPARE smartcity_stmt;

-- Users can reference the administrator who banned them.
SET @upgrade_sql = IF(EXISTS (
    SELECT 1 FROM information_schema.KEY_COLUMN_USAGE
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users'
      AND COLUMN_NAME = 'banned_by' AND REFERENCED_TABLE_NAME = 'users'
), 'SELECT 1', 'ALTER TABLE users ADD CONSTRAINT fk_users_banned_by FOREIGN KEY (banned_by) REFERENCES users(id) ON DELETE SET NULL');
PREPARE smartcity_stmt FROM @upgrade_sql;
EXECUTE smartcity_stmt;
DEALLOCATE PREPARE smartcity_stmt;

CREATE TABLE IF NOT EXISTS post_reactions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    post_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    reaction ENUM('like','dislike') NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_post_reactions_post FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
    CONSTRAINT fk_post_reactions_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY uq_post_reactions_user (post_id, user_id),
    INDEX idx_post_reactions_value (reaction)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS comment_reactions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    comment_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    reaction ENUM('like','dislike') NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_comment_reactions_comment FOREIGN KEY (comment_id) REFERENCES comments(id) ON DELETE CASCADE,
    CONSTRAINT fk_comment_reactions_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY uq_comment_reactions_user (comment_id, user_id),
    INDEX idx_comment_reactions_value (reaction)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_warnings (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    admin_id INT UNSIGNED NULL,
    reason TEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    read_at DATETIME NULL,
    CONSTRAINT fk_user_warnings_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_user_warnings_admin FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_user_warnings_user_date (user_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

