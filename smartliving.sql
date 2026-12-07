
CREATE DATABASE IF NOT EXISTS smartliving CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE smartliving;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS donation, campaign, response, complaint, reclamation, redemption, reward,
  comment, post, event_participation, green_event, task, incident, incident_category, users, user;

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
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


CREATE TABLE IF NOT EXISTS incident (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(150) NOT NULL,
  description TEXT,
  photo VARCHAR(255),
  latitude FLOAT,
  longitude FLOAT,
  status VARCHAR(30) NOT NULL DEFAULT 'SUBMITTED',
  priority VARCHAR(20),
  createdAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  userId INT NOT NULL,
  FOREIGN KEY (userId) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS task (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(150) NOT NULL,
  description TEXT,
  assignedTeam VARCHAR(100),
  dueDate DATETIME,
  status VARCHAR(30) NOT NULL DEFAULT 'TODO',
  incidentId INT NOT NULL,
  FOREIGN KEY (incidentId) REFERENCES incident(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


CREATE TABLE IF NOT EXISTS green_event (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(150) NOT NULL,
  description TEXT,
  location VARCHAR(150),
  eventDate DATETIME NOT NULL,
  capacity INT NOT NULL DEFAULT 0,
  organizerId INT NOT NULL,
  FOREIGN KEY (organizerId) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS event_participation (
  id INT AUTO_INCREMENT PRIMARY KEY,
  registeredAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  numberOfTickets INT NOT NULL DEFAULT 1,
  ticketCode VARCHAR(50) UNIQUE,
  attended BOOLEAN NOT NULL DEFAULT FALSE,
  userId INT NOT NULL,
  eventId INT NOT NULL,
  FOREIGN KEY (userId) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (eventId) REFERENCES green_event(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


CREATE TABLE IF NOT EXISTS post (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(150) NOT NULL,
  content TEXT NOT NULL,
  image VARCHAR(255),
  createdAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  userId INT NOT NULL,
  FOREIGN KEY (userId) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS comment (
  id INT AUTO_INCREMENT PRIMARY KEY,
  content TEXT NOT NULL,
  createdAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  userId INT NOT NULL,
  postId INT NOT NULL,
  FOREIGN KEY (userId) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (postId) REFERENCES post(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


CREATE TABLE IF NOT EXISTS reward (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  description TEXT,
  pointsCost INT NOT NULL,
  stock INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS redemption (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pointsSpent INT NOT NULL,
  quantity INT NOT NULL DEFAULT 1,
  voucherCode VARCHAR(50) UNIQUE,
  redeemedAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  expiryDate DATETIME,
  status VARCHAR(30) NOT NULL DEFAULT 'PENDING',
  userId INT NOT NULL,
  rewardId INT NOT NULL,
  FOREIGN KEY (userId) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (rewardId) REFERENCES reward(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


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
  complaint_id INT NOT NULL,
  author_id INT NULL,
  FOREIGN KEY (complaint_id) REFERENCES complaint(id) ON DELETE CASCADE,
  FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


CREATE TABLE IF NOT EXISTS campaign (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(150) NOT NULL,
  description TEXT,
  goalAmount FLOAT NOT NULL,
  collectedAmount FLOAT NOT NULL DEFAULT 0,
  endDate DATETIME
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS donation (
  id INT AUTO_INCREMENT PRIMARY KEY,
  amount FLOAT NOT NULL,
  donatedAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  message TEXT,
  userId INT NOT NULL,
  campaignId INT NOT NULL,
  FOREIGN KEY (userId) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (campaignId) REFERENCES campaign(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;



INSERT INTO users (username, first_name, last_name, email, password, role, status, points) VALUES
('admin', 'Salma', 'Admin', 'admin@smartliving.tn', '$2y$10$vCqCJ822hwzEfyrPmVvOVOegP6yagSN1ajeieZpWR7gJ4gCHr5ikm', 'admin', 'active', 0),
('citizen', 'Yasmine', 'Ben Ali', 'user@smartliving.tn', '$2y$10$9PQz91lPYGSQYv7muCTVTenTVRM.s.0YA6p.D4l9EAW5JdiNp0TNC', 'user', 'active', 120);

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

SET FOREIGN_KEY_CHECKS = 1;
