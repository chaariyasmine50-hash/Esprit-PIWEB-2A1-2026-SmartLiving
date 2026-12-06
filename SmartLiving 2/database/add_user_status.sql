-- =====================================================================
-- Migration: account status (active / suspended) on the users table
-- Smart Living - User management: roles & account status
--
-- Run it ONLY on a database created before this feature.
-- (smartliving.sql already contains the status column: no need to run it after a fresh import.)
-- Safe to run twice: it never deletes data.
-- =====================================================================

USE smartliving;

-- 1. Add the column if it does not exist yet (MariaDB / XAMPP)
ALTER TABLE users
    ADD COLUMN IF NOT EXISTS status ENUM('active', 'suspended') NOT NULL DEFAULT 'active' AFTER role;

-- 2. Old versions used 'blocked': convert them to 'suspended'
ALTER TABLE users
    MODIFY COLUMN status ENUM('active', 'blocked', 'suspended') NOT NULL DEFAULT 'active';
UPDATE users SET status = 'suspended' WHERE status = 'blocked';
ALTER TABLE users
    MODIFY COLUMN status ENUM('active', 'suspended') NOT NULL DEFAULT 'active';
