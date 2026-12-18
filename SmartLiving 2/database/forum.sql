-- Module 3 - Forum: Post 1 --- * Comment  (Already included in smartliving.sql.)
USE smartliving;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS comment, post;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE IF NOT EXISTS post (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(150) NOT NULL,
  content TEXT NOT NULL,
  topic ENUM('ideas', 'environment', 'events', 'questions', 'other') NOT NULL DEFAULT 'other',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL,
  user_id INT NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS comment (
  id INT AUTO_INCREMENT PRIMARY KEY,
  content TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  post_id INT NOT NULL,
  user_id INT NOT NULL,
  FOREIGN KEY (post_id) REFERENCES post(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO post (title, content, topic, user_id, created_at)
SELECT * FROM (
  SELECT 'More bike lanes in the city centre?', 'I would love to cycle to work but the traffic is dangerous. What do you think about asking the municipality for protected bike lanes?', 'ideas', (SELECT MIN(id) FROM users WHERE role = 'user'), DATE_SUB(NOW(), INTERVAL 3 DAY)
  UNION ALL
  SELECT 'Where can I recycle old batteries?', 'Does anyone know a collection point for used batteries in Ariana?', 'questions', (SELECT MAX(id) FROM users WHERE role = 'user'), DATE_SUB(NOW(), INTERVAL 1 DAY)
) AS demo;

INSERT INTO comment (content, post_id, user_id, created_at)
SELECT * FROM (
  SELECT 'Great idea! The avenue near the station would be perfect.', (SELECT id FROM post WHERE title LIKE 'More bike lanes%'), (SELECT MAX(id) FROM users WHERE role = 'user'), DATE_SUB(NOW(), INTERVAL 2 DAY)
  UNION ALL
  SELECT 'Most supermarkets have a small box near the entrance.', (SELECT id FROM post WHERE title LIKE 'Where can I recycle%'), (SELECT MIN(id) FROM users WHERE role = 'user'), DATE_SUB(NOW(), INTERVAL 12 HOUR)
) AS demo;
