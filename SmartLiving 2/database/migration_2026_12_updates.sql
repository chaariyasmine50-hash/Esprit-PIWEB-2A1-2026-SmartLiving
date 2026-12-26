-- =============================================================
-- Smart Living - non-destructive migration (December 2026)
-- Run it on the EXISTING "smartliving" database (phpMyAdmin > SQL or Import).
-- It only ADDS what is missing: no DROP, no data is deleted. Safe to run twice.
-- =============================================================
USE smartliving;

-- Complaints: the municipality can edit its messages ("edited" label)
ALTER TABLE response ADD COLUMN IF NOT EXISTS updated_at DATETIME NULL AFTER created_at;

-- -------------------------------------------------------------
-- Forum (Saied): images, hide/publish, reactions, warnings, bans
-- -------------------------------------------------------------
ALTER TABLE post ADD COLUMN IF NOT EXISTS image_path VARCHAR(255) NULL AFTER topic;
ALTER TABLE post ADD COLUMN IF NOT EXISTS status ENUM('published', 'hidden') NOT NULL DEFAULT 'published' AFTER image_path;
ALTER TABLE comment ADD COLUMN IF NOT EXISTS image_path VARCHAR(255) NULL AFTER content;
ALTER TABLE comment ADD COLUMN IF NOT EXISTS status ENUM('published', 'hidden') NOT NULL DEFAULT 'published' AFTER image_path;
ALTER TABLE comment ADD COLUMN IF NOT EXISTS updated_at DATETIME NULL AFTER created_at;

-- Forum ban of a citizen (temporary: forum_banned_until set, permanent: NULL)
ALTER TABLE users ADD COLUMN IF NOT EXISTS forum_banned_at DATETIME NULL;
ALTER TABLE users ADD COLUMN IF NOT EXISTS forum_banned_until DATETIME NULL;
ALTER TABLE users ADD COLUMN IF NOT EXISTS forum_ban_reason VARCHAR(1000) NULL;
ALTER TABLE users ADD COLUMN IF NOT EXISTS forum_banned_by INT NULL;

CREATE TABLE IF NOT EXISTS post_reaction (
  id INT AUTO_INCREMENT PRIMARY KEY,
  post_id INT NOT NULL,
  user_id INT NOT NULL,
  reaction ENUM('like', 'dislike') NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_post_reaction (post_id, user_id),
  FOREIGN KEY (post_id) REFERENCES post(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS comment_reaction (
  id INT AUTO_INCREMENT PRIMARY KEY,
  comment_id INT NOT NULL,
  user_id INT NOT NULL,
  reaction ENUM('like', 'dislike') NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_comment_reaction (comment_id, user_id),
  FOREIGN KEY (comment_id) REFERENCES comment(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS forum_warning (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  admin_id INT NULL,
  reason VARCHAR(1000) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  read_at DATETIME NULL,
  INDEX idx_forum_warning_user (user_id, read_at),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
