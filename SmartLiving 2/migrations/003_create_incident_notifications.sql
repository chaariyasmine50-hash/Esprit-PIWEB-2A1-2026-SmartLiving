-- Additive notification table for Urban Reporting.
-- Review this migration and obtain approval before running it.
-- Select smartliving_urban_dev and verify SELECT DATABASE() before execution.
-- This migration creates no records in or changes to existing tables.

CREATE TABLE IF NOT EXISTS incident_notification (
  id INT AUTO_INCREMENT PRIMARY KEY,
  incident_id INT NOT NULL,
  user_id INT NOT NULL,
  status VARCHAR(30) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  read_at DATETIME NULL,
  UNIQUE KEY uq_incident_notification_status (incident_id, status),
  INDEX idx_incident_notification_user_read_created (user_id, read_at, created_at),
  CONSTRAINT fk_incident_notification_incident
    FOREIGN KEY (incident_id) REFERENCES incident(id)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_incident_notification_user
    FOREIGN KEY (user_id) REFERENCES users(id)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
