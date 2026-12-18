-- Urban Reporting development database - fresh setup only.
-- Run in phpMyAdmin when creating a NEW, empty development database.
-- Never run smartliving.sql for this purpose: it contains DROP TABLE statements.
-- This script only targets smartliving_urban_dev and never changes smartliving.
-- Existing project data is not copied. The users table is included so the
-- existing authentication and incident/user relationship can be developed here.

CREATE DATABASE IF NOT EXISTS smartliving_urban_dev
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_general_ci;

USE smartliving_urban_dev;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  first_name VARCHAR(50) NOT NULL,
  last_name VARCHAR(50) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('user', 'admin') NOT NULL DEFAULT 'user',
  status ENUM('active', 'blocked') NOT NULL DEFAULT 'active',
  points INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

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
  CONSTRAINT fk_incident_user
    FOREIGN KEY (userId) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_incident_category
    FOREIGN KEY (category_id) REFERENCES incident_category(id)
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
  CONSTRAINT fk_task_incident
    FOREIGN KEY (incidentId) REFERENCES incident(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO incident_category (name, description) VALUES
  ('Public Lighting', 'Street lights and public lighting issues'),
  ('Road Damage', 'Potholes and other road-surface damage'),
  ('Waste Management', 'Waste accumulation and collection issues'),
  ('Water Leakage', 'Water leaks in public areas'),
  ('Green Spaces', 'Parks, trees, and other public green spaces');
