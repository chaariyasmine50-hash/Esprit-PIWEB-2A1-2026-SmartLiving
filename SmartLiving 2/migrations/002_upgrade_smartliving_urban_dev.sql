-- Safe, non-destructive Urban Reporting upgrade for an existing development DB.
-- Select smartliving_urban_dev in phpMyAdmin and run this script there.
-- It preserves existing incident, task, and user rows. category_id is nullable
-- so existing incidents remain valid; new incident flows can require a category.
-- Do not run this against the original smartliving database.

CREATE DATABASE IF NOT EXISTS smartliving_urban_dev
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_general_ci;

USE smartliving_urban_dev;

CREATE TABLE IF NOT EXISTS incident_category (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE,
  description TEXT,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO incident_category (name, description) VALUES
  ('Public Lighting', 'Street lights and public lighting issues'),
  ('Road Damage', 'Potholes and other road-surface damage'),
  ('Waste Management', 'Waste accumulation and collection issues'),
  ('Water Leakage', 'Water leaks in public areas'),
  ('Green Spaces', 'Parks, trees, and other public green spaces');

SET @category_active_column_exists = (
  SELECT COUNT(*)
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'incident_category'
    AND COLUMN_NAME = 'is_active'
);
SET @migration_sql = IF(
  @category_active_column_exists = 0,
  'ALTER TABLE incident_category ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER description',
  'SELECT 1'
);
PREPARE migration_statement FROM @migration_sql;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @category_column_exists = (
  SELECT COUNT(*)
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'incident'
    AND COLUMN_NAME = 'category_id'
);
SET @migration_sql = IF(
  @category_column_exists = 0,
  'ALTER TABLE incident ADD COLUMN category_id INT NULL AFTER userId',
  'SELECT 1'
);
PREPARE migration_statement FROM @migration_sql;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @location_column_exists = (
  SELECT COUNT(*)
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'incident'
    AND COLUMN_NAME = 'location'
);
SET @migration_sql = IF(
  @location_column_exists = 0,
  'ALTER TABLE incident ADD COLUMN location VARCHAR(255) NULL AFTER longitude',
  'SELECT 1'
);
PREPARE migration_statement FROM @migration_sql;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @category_index_exists = (
  SELECT COUNT(*)
  FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'incident'
    AND INDEX_NAME = 'idx_incident_category_status'
);
SET @migration_sql = IF(
  @category_index_exists = 0,
  'ALTER TABLE incident ADD INDEX idx_incident_category_status (category_id, status)',
  'SELECT 1'
);
PREPARE migration_statement FROM @migration_sql;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @user_created_index_exists = (
  SELECT COUNT(*)
  FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'incident'
    AND INDEX_NAME = 'idx_incident_user_created'
);
SET @migration_sql = IF(
  @user_created_index_exists = 0,
  'ALTER TABLE incident ADD INDEX idx_incident_user_created (userId, createdAt)',
  'SELECT 1'
);
PREPARE migration_statement FROM @migration_sql;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;

SET @category_foreign_key_exists = (
  SELECT COUNT(*)
  FROM information_schema.KEY_COLUMN_USAGE
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'incident'
    AND COLUMN_NAME = 'category_id'
    AND REFERENCED_TABLE_NAME = 'incident_category'
);
SET @migration_sql = IF(
  @category_foreign_key_exists = 0,
  'ALTER TABLE incident ADD CONSTRAINT fk_incident_category
   FOREIGN KEY (category_id) REFERENCES incident_category(id)
   ON DELETE RESTRICT ON UPDATE CASCADE',
  'SELECT 1'
);
PREPARE migration_statement FROM @migration_sql;
EXECUTE migration_statement;
DEALLOCATE PREPARE migration_statement;
