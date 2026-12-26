-- Module 6 - Donations: Campaign 1 --- * Donation  (Already included in smartliving.sql.)
-- The campaign type says what is collected: money (in DT) or items (food, clothes, books...).
USE smartliving;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS donation, campaign;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE IF NOT EXISTS campaign (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(150) NOT NULL,
  description TEXT NOT NULL,
  type ENUM('money', 'food', 'clothes', 'books', 'other') NOT NULL DEFAULT 'money',
  goal_amount DECIMAL(10,2) NOT NULL,
  end_date DATE NOT NULL,
  status ENUM('active', 'closed') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS donation (
  id INT AUTO_INCREMENT PRIMARY KEY,
  amount DECIMAL(10,2) NOT NULL,
  message VARCHAR(255) NULL,
  is_anonymous TINYINT(1) NOT NULL DEFAULT 0,
  donated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  campaign_id INT NOT NULL,
  user_id INT NOT NULL,
  FOREIGN KEY (campaign_id) REFERENCES campaign(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO campaign (title, description, type, goal_amount, end_date) VALUES
('Plant 500 trees in Tunis', 'Help the municipality buy young trees for the parks and the main avenues.', 'money', 5000, DATE_ADD(CURDATE(), INTERVAL 30 DAY)),
('Winter clothes for families', 'Bring warm clothes (coats, pullovers, blankets) for the families in need.', 'clothes', 300, DATE_ADD(CURDATE(), INTERVAL 20 DAY)),
('Books for the public library', 'Give children books to the new library of the neighbourhood.', 'books', 200, DATE_ADD(CURDATE(), INTERVAL 45 DAY));

INSERT INTO donation (amount, message, is_anonymous, campaign_id, user_id)
SELECT * FROM (
  SELECT 50.00, 'For a greener city!', 0, (SELECT id FROM campaign WHERE type = 'money' LIMIT 1), (SELECT MIN(id) FROM users WHERE role = 'user')
  UNION ALL
  SELECT 6, NULL, 1, (SELECT id FROM campaign WHERE type = 'clothes' LIMIT 1), (SELECT MAX(id) FROM users WHERE role = 'user')
) AS demo;
