-- Smart Living - full database (all modules)
-- phpMyAdmin > SQL > paste this file > Go  (or Import). It recreates the database `smartliving`.
-- Demo accounts:  admin@smartliving.tn / Admin@1234   ·   user@smartliving.tn / User@1234

CREATE DATABASE IF NOT EXISTS smartliving CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE smartliving;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS donation, campaign, response, complaint, reclamation, redemption, reward, pack,
  forum_warning, comment_reaction, post_reaction, comment, post, event_participation, green_event, incident_notification, task, incident, incident_category, users, user;
SET FOREIGN_KEY_CHECKS = 1;

-- ===== Shared: users =====
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  first_name VARCHAR(50) NOT NULL,
  last_name VARCHAR(50) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('user', 'admin') NOT NULL DEFAULT 'user',
  status ENUM('active', 'suspended') NOT NULL DEFAULT 'active',
  points INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  forum_banned_at DATETIME NULL,
  forum_banned_until DATETIME NULL,
  forum_ban_reason VARCHAR(1000) NULL,
  forum_banned_by INT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO users (username, first_name, last_name, email, password, role, status, points) VALUES
('admin', 'Salma', 'Admin', 'admin@smartliving.tn', '$2y$10$vCqCJ822hwzEfyrPmVvOVOegP6yagSN1ajeieZpWR7gJ4gCHr5ikm', 'admin', 'active', 0),
('citizen', 'Yasmine', 'Ben Ali', 'user@smartliving.tn', '$2y$10$9PQz91lPYGSQYv7muCTVTenTVRM.s.0YA6p.D4l9EAW5JdiNp0TNC', 'user', 'active', 120);

INSERT INTO users (username, first_name, last_name, email, password, role, status, points) VALUES
('sami_b', 'Sami', 'Belhaj', 'sami@smartliving.tn', '$2y$10$XFB4hpKKzq3jtJ0YiwJg/u2WITuXUIZn0VWY4/rlpSHAeC2z/GuAm', 'user', 'active', 340),
('nour_k', 'Nour', 'Karoui', 'nour@smartliving.tn', '$2y$10$XFB4hpKKzq3jtJ0YiwJg/u2WITuXUIZn0VWY4/rlpSHAeC2z/GuAm', 'user', 'active', 75);

-- ===== Module 1: Urban reporting - Ahmed Rtemi (IncidentCategory 1-* Incident 1-* Task + notifications) =====
CREATE TABLE IF NOT EXISTS incident_category (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE,
  description TEXT,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS incident (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(150) NOT NULL,
  description TEXT,
  photo VARCHAR(255),
  latitude FLOAT,
  longitude FLOAT,
  location VARCHAR(255) NULL,
  status VARCHAR(30) NOT NULL DEFAULT 'SUBMITTED',
  priority VARCHAR(20),
  createdAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  userId INT NOT NULL,
  category_id INT NULL,
  INDEX idx_incident_user_created (userId, createdAt),
  INDEX idx_incident_category_status (category_id, status),
  CONSTRAINT fk_incident_user FOREIGN KEY (userId) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_incident_category FOREIGN KEY (category_id) REFERENCES incident_category(id)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS task (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(150) NOT NULL,
  description TEXT,
  assignedTeam VARCHAR(100),
  dueDate DATETIME,
  status VARCHAR(30) NOT NULL DEFAULT 'TODO',
  incidentId INT NOT NULL,
  INDEX idx_task_incident (incidentId),
  CONSTRAINT fk_task_incident FOREIGN KEY (incidentId) REFERENCES incident(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS incident_notification (
  id INT AUTO_INCREMENT PRIMARY KEY,
  incident_id INT NOT NULL,
  user_id INT NOT NULL,
  status VARCHAR(30) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  read_at DATETIME NULL,
  UNIQUE KEY uq_incident_notification_status (incident_id, status),
  INDEX idx_incident_notification_user_read_created (user_id, read_at, created_at),
  CONSTRAINT fk_incident_notification_incident FOREIGN KEY (incident_id) REFERENCES incident(id)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_incident_notification_user FOREIGN KEY (user_id) REFERENCES users(id)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO incident_category (name, description) VALUES
  ('Public Lighting', 'Street lights and public lighting issues'),
  ('Road Damage', 'Potholes and other road-surface damage'),
  ('Waste Management', 'Waste accumulation and collection issues'),
  ('Water Leakage', 'Water leaks in public areas'),
  ('Green Spaces', 'Parks, trees, and other public green spaces');

INSERT INTO incident (title, description, latitude, longitude, location, status, priority, createdAt, userId, category_id)
SELECT * FROM (
  SELECT 'Large pothole on the main avenue', 'A deep pothole in the right lane. Several cars already damaged their tyres.', 36.7998, 10.1801, 'Avenue Habib Bourguiba, Tunis', 'IN_PROGRESS', 'HIGH', DATE_SUB(NOW(), INTERVAL 4 DAY), (SELECT MIN(id) FROM users WHERE role = 'user'), (SELECT id FROM incident_category WHERE name = 'Road Damage')
  UNION ALL
  SELECT 'Illegal dumping near the park', 'Construction waste was dumped next to the entrance of the park.', 36.8209, 10.1752, 'Parc du Belvedere, Tunis', 'SUBMITTED', 'MEDIUM', DATE_SUB(NOW(), INTERVAL 1 DAY), (SELECT MIN(id) FROM users WHERE role = 'user'), (SELECT id FROM incident_category WHERE name = 'Waste Management')
) AS demo;

INSERT INTO task (title, description, assignedTeam, dueDate, status, incidentId)
SELECT * FROM (
  SELECT 'Inspect the pothole', 'Measure the size and secure the area with cones.', 'Roads team', DATE_ADD(NOW(), INTERVAL 1 DAY), 'DONE', (SELECT id FROM incident WHERE title LIKE 'Large pothole%')
  UNION ALL
  SELECT 'Fill the pothole with asphalt', NULL, 'Roads team', DATE_ADD(NOW(), INTERVAL 5 DAY), 'IN_PROGRESS', (SELECT id FROM incident WHERE title LIKE 'Large pothole%')
) AS demo;

INSERT INTO incident_notification (incident_id, user_id, status)
SELECT id, userId, 'IN_PROGRESS' FROM incident WHERE title LIKE 'Large pothole%';

-- ===== Module 2: Green events (GreenEvent 1-* EventParticipation) =====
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

-- ===== Module 3: Forum (Post 1-* Comment) =====
CREATE TABLE IF NOT EXISTS post (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(150) NOT NULL,
  content TEXT NOT NULL,
  topic ENUM('ideas', 'environment', 'events', 'questions', 'other') NOT NULL DEFAULT 'other',
  image_path VARCHAR(255) NULL,
  status ENUM('published', 'hidden') NOT NULL DEFAULT 'published',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL,
  user_id INT NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS comment (
  id INT AUTO_INCREMENT PRIMARY KEY,
  content TEXT NOT NULL,
  image_path VARCHAR(255) NULL,
  status ENUM('published', 'hidden') NOT NULL DEFAULT 'published',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL,
  post_id INT NOT NULL,
  user_id INT NOT NULL,
  FOREIGN KEY (post_id) REFERENCES post(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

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

-- ===== Module 4: Green rewards (Pack 1-* Reward) =====
CREATE TABLE IF NOT EXISTS pack (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE,
  description TEXT,
  level INT NOT NULL UNIQUE,
  color VARCHAR(7) NOT NULL DEFAULT '#16A34A',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS reward (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  description TEXT,
  required_points INT NOT NULL,
  icon VARCHAR(30) NOT NULL DEFAULT 'gift',
  pack_id INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_pack_points (pack_id, required_points),
  FOREIGN KEY (pack_id) REFERENCES pack(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO pack (name, description, level, color) VALUES
('Green Starter', 'Your first steps as a green citizen. Report problems and join events to unlock these rewards.', 1, '#16A34A'),
('Eco Citizen', 'You are now an active member of the community. Bigger rewards are waiting for you.', 2, '#0F766E'),
('City Champion', 'Only the most committed citizens reach this pack. Make your city proud!', 3, '#B45309');

INSERT INTO reward (name, description, required_points, icon, pack_id) VALUES
('Green badge on your profile', 'A green badge shows everyone that you care about your city.', 20, 'star', 1),
('Free coffee at a partner cafe', 'One free coffee in a partner cafe of the municipality.', 50, 'gift', 1),
('Reusable water bottle', 'A Smart Living water bottle to say goodbye to plastic.', 100, 'leaf', 1),
('One-day public transport pass', 'Travel for free on buses and the metro for one day.', 150, 'tag', 2),
('10 DT voucher at a local organic shop', 'Spend it on local and organic products.', 200, 'gift', 2),
('A tree planted in your name', 'The municipality plants a tree in a city park with your name on it.', 250, 'leaf', 2),
('Free entry to the city museum', 'One free visit for you and a friend.', 350, 'star', 3),
('Weekend bike rental', 'Discover the city by bike for a whole weekend.', 450, 'tag', 3),
('Champion certificate from the mayor', 'An official certificate and a meeting with the municipal council.', 600, 'heart', 3);

-- ===== Module 5: Complaints (Complaint 1-1..* Response) =====
CREATE TABLE IF NOT EXISTS complaint (
  id INT AUTO_INCREMENT PRIMARY KEY,
  reference VARCHAR(20) NOT NULL UNIQUE,
  subject VARCHAR(150) NOT NULL,
  description TEXT NOT NULL,
  category ENUM('roads', 'lighting', 'waste', 'water', 'noise', 'green_spaces', 'transport', 'other') NOT NULL DEFAULT 'other',
  location VARCHAR(150) NULL,
  priority ENUM('low', 'medium', 'high') NOT NULL DEFAULT 'medium',
  status ENUM('open', 'in_progress', 'resolved', 'closed') NOT NULL DEFAULT 'open',
  satisfaction_rating TINYINT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  user_id INT NOT NULL,
  CONSTRAINT chk_rating CHECK (satisfaction_rating IS NULL OR satisfaction_rating BETWEEN 1 AND 5),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS response (
  id INT AUTO_INCREMENT PRIMARY KEY,
  content TEXT NOT NULL,
  author_type ENUM('system', 'admin', 'citizen') NOT NULL,
  is_final TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL,
  complaint_id INT NOT NULL,
  author_id INT NULL,
  FOREIGN KEY (complaint_id) REFERENCES complaint(id) ON DELETE CASCADE,
  FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Demo complaints of the demo citizen, answered by the first administrator
INSERT INTO complaint (reference, subject, description, category, location, priority, status, satisfaction_rating, user_id, created_at)
SELECT * FROM (
  SELECT 'CP-1A2B3C4D', 'Street light broken for two weeks', 'The street light in front of number 12 does not work anymore. The street is completely dark at night and it is dangerous for pedestrians.', 'lighting', 'Rue de Marseille, Tunis', 'high', 'in_progress', NULL, (SELECT MIN(id) FROM users WHERE role = 'user'), DATE_SUB(NOW(), INTERVAL 6 DAY)
  UNION ALL
  SELECT 'CP-5E6F7A8B', 'Garbage not collected on Monday', 'The garbage truck did not come on Monday in our neighbourhood. The bins are full and it starts to smell.', 'waste', 'Cite El Khadra, Tunis', 'medium', 'closed', 4, (SELECT MIN(id) FROM users WHERE role = 'user'), DATE_SUB(NOW(), INTERVAL 15 DAY)
  UNION ALL
  SELECT 'CP-9C0D1E2F', 'Deep pothole near the school', 'There is a deep pothole at the entrance of the primary school. Cars swerve to avoid it and children cross there every morning.', 'roads', 'Avenue de la Liberte, Ariana', 'medium', 'open', NULL, (SELECT MIN(id) FROM users WHERE role = 'user'), DATE_SUB(NOW(), INTERVAL 1 DAY)
) AS demo;

INSERT INTO response (content, author_type, is_final, complaint_id, author_id, created_at)
SELECT * FROM (
  SELECT 'We have received your complaint CP-1A2B3C4D. Our team will review it within 48 hours.', 'system', 0, (SELECT id FROM complaint WHERE reference = 'CP-1A2B3C4D'), NULL, DATE_SUB(NOW(), INTERVAL 6 DAY)
  UNION ALL
  SELECT 'Thank you. A technician from the lighting department will check the street light this week.', 'admin', 0, (SELECT id FROM complaint WHERE reference = 'CP-1A2B3C4D'), (SELECT MIN(id) FROM users WHERE role = 'admin'), DATE_SUB(NOW(), INTERVAL 5 DAY)
  UNION ALL
  SELECT 'We have received your complaint CP-5E6F7A8B. Our team will review it within 48 hours.', 'system', 0, (SELECT id FROM complaint WHERE reference = 'CP-5E6F7A8B'), NULL, DATE_SUB(NOW(), INTERVAL 15 DAY)
  UNION ALL
  SELECT 'The collection was delayed because of a truck breakdown. Your street was collected this morning and the schedule is back to normal.', 'admin', 1, (SELECT id FROM complaint WHERE reference = 'CP-5E6F7A8B'), (SELECT MIN(id) FROM users WHERE role = 'admin'), DATE_SUB(NOW(), INTERVAL 14 DAY)
  UNION ALL
  SELECT 'We have received your complaint CP-9C0D1E2F. Our team will review it within 48 hours.', 'system', 0, (SELECT id FROM complaint WHERE reference = 'CP-9C0D1E2F'), NULL, DATE_SUB(NOW(), INTERVAL 1 DAY)
) AS demo;

-- ===== Module 6: Donations (Campaign 1-* Donation) =====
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
