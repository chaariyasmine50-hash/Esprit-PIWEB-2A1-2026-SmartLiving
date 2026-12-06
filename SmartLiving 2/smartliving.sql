
CREATE DATABASE IF NOT EXISTS smartliving CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE smartliving;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS donation, campaign, response, reclamation, redemption, reward, pack,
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

INSERT INTO users (username, first_name, last_name, email, password, role, status, points) VALUES
('sami_b', 'Sami', 'Belhaj', 'sami@smartliving.tn', '$2y$10$XFB4hpKKzq3jtJ0YiwJg/u2WITuXUIZn0VWY4/rlpSHAeC2z/GuAm', 'user', 'active', 340),
('nour_k', 'Nour', 'Karoui', 'nour@smartliving.tn', '$2y$10$XFB4hpKKzq3jtJ0YiwJg/u2WITuXUIZn0VWY4/rlpSHAeC2z/GuAm', 'user', 'active', 75);

SET FOREIGN_KEY_CHECKS = 1;
