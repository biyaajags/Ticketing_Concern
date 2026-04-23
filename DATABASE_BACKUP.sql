-- ============================================================================
-- IT Ticketing System - Complete Database Backup
-- Hospital: Qualimed Hospital Santa Rosa - Healthway
-- Database: ticketing
-- ============================================================================
-- Instructions: 
-- 1. Open phpMyAdmin in XAMPP (http://localhost/phpmyadmin)
-- 2. Click "Import" tab
-- 3. Select this file and click "Go/Import"
-- 4. Database will be created automatically
-- ============================================================================

-- Drop existing database if you want a fresh start (OPTIONAL - comment out if you want to keep existing data)
-- DROP DATABASE IF EXISTS ticketing;

-- Create database with UTF8MB4 support
CREATE DATABASE IF NOT EXISTS ticketing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ticketing;

-- ============================================================================
-- TABLE: departments
-- ============================================================================
CREATE TABLE IF NOT EXISTS departments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================================
-- TABLE: priorities
-- ============================================================================
CREATE TABLE IF NOT EXISTS priorities (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(50) NOT NULL UNIQUE,
  ranking INT NOT NULL DEFAULT 1,
  color_code VARCHAR(10) DEFAULT '#000000',
  is_archived TINYINT(1) DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================================
-- TABLE: categories
-- ============================================================================
CREATE TABLE IF NOT EXISTS categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  type ENUM('hardware','software') NOT NULL,
  default_priority_id INT DEFAULT NULL,
  is_archived TINYINT(1) DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (default_priority_id) REFERENCES priorities(id) ON DELETE SET NULL
);

-- ============================================================================
-- TABLE: users
-- ============================================================================
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('superadmin','admin','it','user') NOT NULL DEFAULT 'user',
  department_id INT NULL,
  is_active TINYINT(1) DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL,
  INDEX idx_role (role),
  INDEX idx_department_id (department_id)
);

-- ============================================================================
-- TABLE: tickets
-- ============================================================================
CREATE TABLE IF NOT EXISTS tickets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(255) NOT NULL,
  description TEXT NOT NULL,
  user_id INT NOT NULL,
  assigned_to INT DEFAULT NULL,
  department_id INT DEFAULT NULL,
  priority_id INT DEFAULT NULL,
  priority_escalated TINYINT(1) DEFAULT 0,
  is_archived TINYINT(1) DEFAULT 0,
  category_id INT DEFAULT NULL,
  status ENUM('open','hold','resolved','closed','in_progress','pending') DEFAULT 'open',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL,
  FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL,
  FOREIGN KEY (priority_id) REFERENCES priorities(id) ON DELETE SET NULL,
  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
  INDEX idx_status (status),
  INDEX idx_user_id (user_id),
  INDEX idx_assigned_to (assigned_to),
  INDEX idx_created_at (created_at)
);

-- ============================================================================
-- TABLE: ticket_comments
-- ============================================================================
CREATE TABLE IF NOT EXISTS ticket_comments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ticket_id INT NOT NULL,
  user_id INT NOT NULL,
  comment TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_ticket_id (ticket_id)
);

-- ============================================================================
-- TABLE: notifications
-- ============================================================================
CREATE TABLE IF NOT EXISTS notifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  actor_id INT DEFAULT NULL,
  type VARCHAR(50) NOT NULL,
  message TEXT,
  url VARCHAR(255) DEFAULT NULL,
  ticket_id INT DEFAULT NULL,
  is_read TINYINT(1) DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE SET NULL,
  FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE,
  INDEX idx_user_id (user_id),
  INDEX idx_is_read (is_read),
  INDEX idx_created_at (created_at)
);

-- ============================================================================
-- TABLE: ticket_transfers
-- ============================================================================
CREATE TABLE IF NOT EXISTS ticket_transfers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ticket_id INT NOT NULL,
  transferred_by INT NOT NULL,
  transferred_to INT NOT NULL,
  status ENUM('pending', 'accepted', 'rejected') DEFAULT 'pending',
  rejection_reason TEXT DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE,
  FOREIGN KEY (transferred_by) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (transferred_to) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_status (status),
  INDEX idx_transferred_to (transferred_to),
  INDEX idx_ticket_id (ticket_id)
);

-- ============================================================================
-- TABLE: security_questions
-- ============================================================================
CREATE TABLE IF NOT EXISTS security_questions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  question_text VARCHAR(500) NOT NULL,
  is_active TINYINT(1) DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================================
-- TABLE: user_security_answers
-- ============================================================================
CREATE TABLE IF NOT EXISTS user_security_answers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  question_id INT NOT NULL,
  answer_hash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (question_id) REFERENCES security_questions(id) ON DELETE CASCADE,
  UNIQUE KEY unique_user_question (user_id, question_id)
);

-- ============================================================================
-- TABLE: hardware_types
-- ============================================================================
CREATE TABLE IF NOT EXISTS hardware_types (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE,
  description TEXT,
  is_active TINYINT(1) DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================================
-- TABLE: software_types
-- ============================================================================
CREATE TABLE IF NOT EXISTS software_types (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE,
  description TEXT,
  is_active TINYINT(1) DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================================
-- SEED DATA: Default Priorities
-- ============================================================================
INSERT IGNORE INTO priorities (id, name, ranking, color_code) VALUES 
(1, 'Critical', 1, '#ef4444'),
(2, 'High', 2, '#f97316'),
(3, 'Medium', 3, '#eab308'),
(4, 'Low', 4, '#3b82f6'),
(5, 'Very Low', 5, '#64748b');

-- ============================================================================
-- SEED DATA: Default Security Questions
-- ============================================================================
INSERT IGNORE INTO security_questions (id, question_text, is_active) VALUES
(1, 'What is the name of your first pet?', 1),
(2, 'What is your mother\'s maiden name?', 1),
(3, 'What city were you born in?', 1),
(4, 'What was the name of your elementary school?', 1),
(5, 'What is the name of your childhood best friend?', 1),
(6, 'What was the make and model of your first car?', 1),
(7, 'What street did you grow up on?', 1),
(8, 'What is your oldest sibling\'s middle name?', 1);

-- ============================================================================
-- SEED DATA: Default Departments
-- ============================================================================
INSERT IGNORE INTO departments (id, name) VALUES
(1, 'IT Support'),
(2, 'Hardware'),
(3, 'Software'),
(4, 'Network'),
(5, 'Database'),
(6, 'General');

-- ============================================================================
-- SEED DATA: Default Categories
-- ============================================================================
INSERT IGNORE INTO categories (id, name, type) VALUES
(1, 'Printer Issues', 'hardware'),
(2, 'Network Issues', 'hardware'),
(3, 'Computer Hardware', 'hardware'),
(4, 'Software Installation', 'software'),
(5, 'Software Issues', 'software'),
(6, 'System Access', 'software');

-- ============================================================================
-- SEED DATA: Default Hardware Types
-- ============================================================================
INSERT IGNORE INTO hardware_types (id, name, description, is_active) VALUES
(1, 'Printer', 'Print devices', 1),
(2, 'Scanner', 'Scanning devices', 1),
(3, 'Monitor', 'Display devices', 1),
(4, 'Keyboard', 'Input devices', 1),
(5, 'Mouse', 'Input devices', 1),
(6, 'Network Equipment', 'Networking devices', 1);

-- ============================================================================
-- SEED DATA: Default Software Types
-- ============================================================================
INSERT IGNORE INTO software_types (id, name, description, is_active) VALUES
(1, 'Office', 'Productivity applications', 1),
(2, 'Development', 'Development tools and IDEs', 1),
(3, 'Antivirus', 'Security software', 1),
(4, 'Database', 'Database management systems', 1),
(5, 'Utilities', 'System utilities', 1),
(6, 'Browser', 'Web browsers', 1);

-- ============================================================================
-- NOTES:
-- ============================================================================
-- 1. Default MySQL credentials (XAMPP):
--    - Username: root
--    - Password: (empty/blank)
--    - Host: localhost (127.0.0.1)
--
-- 2. Database Configuration File:
--    - Location: ticketing-system/config/db.php
--    - Uses .env file for credentials
--
-- 3. Default .env Settings:
--    - DB_HOST=127.0.0.1
--    - DB_NAME=ticketing
--    - DB_USER=root
--    - DB_PASSWORD=
--
-- 4. To create admin/superadmin users:
--    - Register via web interface OR
--    - Use the scripts/create_superadmin.php script
--    - Or manually INSERT with PHP password_hash()
--
-- 5. Tables Included:
--    ✓ users (with role-based access control)
--    ✓ departments
--    ✓ priorities
--    ✓ categories
--    ✓ tickets
--    ✓ ticket_comments
--    ✓ notifications
--    ✓ ticket_transfers (IT to IT ticket transfers)
--    ✓ security_questions
--    ✓ user_security_answers
--    ✓ hardware_types
--    ✓ software_types
--
-- 6. All tables have proper:
--    - Foreign key constraints
--    - Indexes for performance
--    - Auto timestamps
--    - Character encoding (UTF8MB4)
--
-- ============================================================================
-- SETUP COMPLETE!
-- ============================================================================
