
CREATE DATABASE IF NOT EXISTS smartliving CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE smartliving;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS donation, campaign, response, reclamation, redemption, reward,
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


CREATE TABLE IF NOT EXISTS reclamation (
  id INT AUTO_INCREMENT PRIMARY KEY,
  subject VARCHAR(150) NOT NULL,
  description TEXT,
  status VARCHAR(30) NOT NULL DEFAULT 'OPEN',
  createdAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  userId INT NOT NULL,
  FOREIGN KEY (userId) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS response (
  id INT AUTO_INCREMENT PRIMARY KEY,
  content TEXT NOT NULL,
  attachment VARCHAR(255),
  isFinal BOOLEAN NOT NULL DEFAULT FALSE,
  satisfactionRating INT,
  createdAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  reclamationId INT NOT NULL,
  FOREIGN KEY (reclamationId) REFERENCES reclamation(id) ON DELETE CASCADE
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

SET FOREIGN_KEY_CHECKS = 1;
