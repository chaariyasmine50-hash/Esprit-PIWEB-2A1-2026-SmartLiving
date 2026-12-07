-- Smart Living: non-destructive upgrade for the isolated smart_living_test_db only.
-- Back up the test database first. Never point this migration at smartcity_forum_db.
-- Do NOT import the group's smartliving.sql: it drops tables.
-- Keeps users.id, name, password_hash and ALL forum foreign-key relationships intact.
-- May be run again if an interrupted migration needs resuming (MariaDB/MySQL).
USE smart_living_test_db;

-- Add the identity, status and rewards fields from the group's User module.
SET @sql = IF(EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users' AND COLUMN_NAME='username'),
  'SELECT 1', 'ALTER TABLE users ADD COLUMN username VARCHAR(50) NULL AFTER name');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = IF(EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users' AND COLUMN_NAME='first_name'),
  'SELECT 1', 'ALTER TABLE users ADD COLUMN first_name VARCHAR(50) NULL AFTER username');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = IF(EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users' AND COLUMN_NAME='last_name'),
  'SELECT 1', 'ALTER TABLE users ADD COLUMN last_name VARCHAR(50) NULL AFTER first_name');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = IF(EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users' AND COLUMN_NAME='status'),
  'SELECT 1', "ALTER TABLE users ADD COLUMN status ENUM('active','blocked') NOT NULL DEFAULT 'active' AFTER role");
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @sql = IF(EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users' AND COLUMN_NAME='points'),
  'SELECT 1', 'ALTER TABLE users ADD COLUMN points INT NOT NULL DEFAULT 0 AFTER status');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Existing 6+ users: preserve id, email, password, posts, comments, warnings.
-- Generate stable usernames, keep any usernames already set.
UPDATE users SET username = CONCAT('member_', id) WHERE username IS NULL OR username = '';
UPDATE users SET first_name = LEFT(TRIM(SUBSTRING_INDEX(name, ' ', 1)), 50)
  WHERE first_name IS NULL OR first_name = '';
UPDATE users SET last_name = CASE
    WHEN TRIM(SUBSTRING(name, CHAR_LENGTH(SUBSTRING_INDEX(name, ' ', 1)) + 2)) = '' THEN 'Member'
    ELSE LEFT(TRIM(SUBSTRING(name, CHAR_LENGTH(SUBSTRING_INDEX(name, ' ', 1)) + 2)), 50)
  END WHERE last_name IS NULL OR last_name = '';

-- Align old 'citizen' role with the group's 'user' role without changing admin.
ALTER TABLE users MODIFY COLUMN role ENUM('citizen','user','admin') NOT NULL DEFAULT 'user';
UPDATE users SET role = 'user' WHERE role = 'citizen';
ALTER TABLE users MODIFY COLUMN role ENUM('user','admin') NOT NULL DEFAULT 'user';

-- Complete the identity constraints after the backfill.
ALTER TABLE users MODIFY COLUMN username VARCHAR(50) NOT NULL;
ALTER TABLE users MODIFY COLUMN first_name VARCHAR(50) NOT NULL;
ALTER TABLE users MODIFY COLUMN last_name VARCHAR(50) NOT NULL;
SET @sql = IF(EXISTS(SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users' AND INDEX_NAME='uq_smartliving_username'),
  'SELECT 1', 'CREATE UNIQUE INDEX uq_smartliving_username ON users(username)');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Verify after import: SELECT id, username, name, email, role, status, points FROM users;
