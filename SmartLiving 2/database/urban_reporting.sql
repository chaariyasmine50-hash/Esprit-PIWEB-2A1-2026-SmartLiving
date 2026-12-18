-- Urban Reporting module (Ahmed Rtemi) - already included in smartliving.sql
USE smartliving;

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

