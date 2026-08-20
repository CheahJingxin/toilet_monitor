-- =====================================================================
-- Toilet Cleanliness Monitoring App - Database Schema
-- Import this file into a MySQL database (e.g. via phpMyAdmin or:
--   mysql -u root -p toilet_monitor < schema.sql
-- Create the database first:
--   CREATE DATABASE toilet_monitor CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------
-- users: both Admin and Student/User accounts
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  full_name VARCHAR(100) NOT NULL,
  role ENUM('admin','student') NOT NULL DEFAULT 'student',
  must_change_password TINYINT(1) NOT NULL DEFAULT 1,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- toilets: master list of toilet names/numbers
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS toilets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(20) NOT NULL UNIQUE,       -- e.g. T01
  name VARCHAR(100) NOT NULL,             -- e.g. Block A Level 2 Male Toilet
  location VARCHAR(150) NULL,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- user_toilets: many-to-many assignment between students and toilets
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS user_toilets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  toilet_id INT NOT NULL,
  assigned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_user_toilet (user_id, toilet_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (toilet_id) REFERENCES toilets(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- toilet_sessions: one row per check-in/check-out visit
-- Once status = 'completed', checkin_* fields must never be edited again;
-- only checkout_* fields are filled in at checkout time. This preserves
-- an immutable, reliable history.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS toilet_sessions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  toilet_id INT NOT NULL,
  user_id INT NOT NULL,
  checkin_time DATETIME NOT NULL,
  checkin_comment TEXT NULL,
  checkout_time DATETIME NULL,
  checkout_comment TEXT NULL,
  status ENUM('active','completed') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (toilet_id) REFERENCES toilets(id),
  FOREIGN KEY (user_id) REFERENCES users(id),
  INDEX idx_user_toilet_status (user_id, toilet_id, status),
  INDEX idx_toilet_checkin (toilet_id, checkin_time)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- session_photos: multiple photos per check-in or check-out
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS session_photos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  session_id INT NOT NULL,
  photo_type ENUM('checkin','checkout') NOT NULL,
  file_path VARCHAR(255) NOT NULL,
  uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (session_id) REFERENCES toilet_sessions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- Seed data: default Admin account
-- Username: admin   Password: admin123
-- IMPORTANT: Log in and change this password immediately after setup.
-- ---------------------------------------------------------------------
INSERT INTO users (username, password_hash, full_name, role, must_change_password, status)
VALUES ('admin', '$2b$10$MzVAO6NsyzVXGcoTgERfA.ByIVNGmnmHdfHLfMsMCr4QX/jPK.u8K', 'System Administrator', 'admin', 0, 'active')
ON DUPLICATE KEY UPDATE username = username;

-- Optional sample data (uncomment to try the app quickly)
-- INSERT INTO toilets (code, name, location) VALUES
--   ('T01', 'Block A Level 1 Male Toilet', 'Block A, Level 1'),
--   ('T02', 'Block A Level 1 Female Toilet', 'Block A, Level 1');
-- INSERT INTO users (username, password_hash, full_name, role, must_change_password, status) VALUES
--   ('ali', '$2b$10$MzVAO6NsyzVXGcoTgERfA.ByIVNGmnmHdfHLfMsMCr4QX/jPK.u8K', 'Ali bin Ahmad', 'student', 1, 'active');
-- INSERT INTO user_toilets (user_id, toilet_id) VALUES (2, 1), (2, 2);
