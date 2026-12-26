-- Green Events module: GreenEvent 1 --- * EventParticipation
-- Run it on the smartliving database (phpMyAdmin > smartliving > SQL).
-- It replaces the old green_event / event_participation tables.

USE smartliving;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS event_participation, green_event;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE IF NOT EXISTS green_event (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(150) NOT NULL,
  description TEXT,
  category ENUM('cleanup', 'tree_planting', 'recycling', 'awareness', 'cycling') NOT NULL DEFAULT 'cleanup',
  location VARCHAR(150) NOT NULL,
  event_date DATETIME NOT NULL,
  capacity INT NOT NULL,
  points INT NOT NULL DEFAULT 0,
  status ENUM('active', 'cancelled') NOT NULL DEFAULT 'active',
  organizer_id INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (organizer_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS event_participation (
  id INT AUTO_INCREMENT PRIMARY KEY,
  number_of_tickets INT NOT NULL DEFAULT 1,
  ticket_code VARCHAR(20) NOT NULL UNIQUE,
  status ENUM('registered', 'attended', 'cancelled') NOT NULL DEFAULT 'registered',
  registered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  event_id INT NOT NULL,
  user_id INT NOT NULL,
  UNIQUE KEY uq_event_user (event_id, user_id),
  FOREIGN KEY (event_id) REFERENCES green_event(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Demo events (organised by the first administrator)
INSERT INTO green_event (title, description, category, location, event_date, capacity, points, organizer_id)
SELECT * FROM (
  SELECT 'Beach clean-up at La Marsa', 'Join us to collect plastic and waste on the beach. Gloves and bags are provided.', 'cleanup', 'La Marsa beach, Tunis', DATE_ADD(NOW(), INTERVAL 7 DAY), 40, 30, (SELECT MIN(id) FROM users WHERE role = 'admin')
  UNION ALL
  SELECT 'Plant 100 trees in Belvedere park', 'Help the municipality plant 100 new trees. Wear comfortable shoes.', 'tree_planting', 'Belvedere park, Tunis', DATE_ADD(NOW(), INTERVAL 14 DAY), 25, 50, (SELECT MIN(id) FROM users WHERE role = 'admin')
  UNION ALL
  SELECT 'Recycling workshop for families', 'Learn how to sort your waste and give a second life to plastic bottles.', 'recycling', 'Municipal cultural centre, Ariana', DATE_ADD(NOW(), INTERVAL 21 DAY), 30, 20, (SELECT MIN(id) FROM users WHERE role = 'admin')
  UNION ALL
  SELECT 'Car-free Sunday bike ride', 'A 12 km ride through the city centre to promote green mobility.', 'cycling', 'Avenue Habib Bourguiba, Tunis', DATE_ADD(NOW(), INTERVAL 30 DAY), 60, 25, (SELECT MIN(id) FROM users WHERE role = 'admin')
  UNION ALL
  SELECT 'Clean streets awareness day', 'A morning with schools to talk about clean streets.', 'awareness', 'Lafayette, Tunis', DATE_SUB(NOW(), INTERVAL 5 DAY), 50, 15, (SELECT MIN(id) FROM users WHERE role = 'admin')
) AS demo;
