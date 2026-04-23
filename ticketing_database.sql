USE ticketing;

CREATE TABLE IF NOT EXISTS departments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS priorities (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(50) NOT NULL UNIQUE,
  ranking INT NOT NULL DEFAULT 1,
  color_code VARCHAR(10) DEFAULT '#000000'
);

CREATE TABLE IF NOT EXISTS categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  type ENUM('hardware','software') NOT NULL
);

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('superadmin','admin','it','user') NOT NULL DEFAULT 'user',
  department_id INT NULL,
  is_active TINYINT(1) DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS tickets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(255) NOT NULL,
  description TEXT NOT NULL,
  user_id INT NOT NULL,
  assigned_to INT DEFAULT NULL,
  department_id INT DEFAULT NULL,
  priority_id INT DEFAULT NULL,
  category_id INT DEFAULT NULL,
  status ENUM('open','hold','resolved','closed','in_progress','pending') DEFAULT 'open',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL,
  FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL,
  FOREIGN KEY (priority_id) REFERENCES priorities(id) ON DELETE SET NULL,
  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS ticket_comments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ticket_id INT NOT NULL,
  user_id INT NOT NULL,
  comment TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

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
  FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE
);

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
  FOREIGN KEY (transferred_to) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS security_questions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  question_text VARCHAR(500) NOT NULL,
  is_active TINYINT(1) DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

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

INSERT IGNORE INTO priorities (id, name, ranking, color_code) VALUES 
(1, 'Critical', 1, '#ef4444'),
(2, 'High', 2, '#f97316'),
(3, 'Medium', 3, '#eab308'),
(4, 'Low', 4, '#3b82f6'),
(5, 'Very Low', 5, '#64748b');

INSERT IGNORE INTO security_questions (id, question_text, is_active) VALUES
(1, 'What is the name of your first pet?', 1),
(2, 'What is your mother\'s maiden name?', 1),
(3, 'What city were you born in?', 1),
(4, 'What was the name of your elementary school?', 1),
(5, 'What is the name of your childhood best friend?', 1),
(6, 'What was the make and model of your first car?', 1),
(7, 'What street did you grow up on?', 1),
(8, 'What is your oldest sibling\'s middle name?', 1);

INSERT IGNORE INTO departments (id, name) VALUES
(1, 'IT Support'),
(2, 'Hardware'),
(3, 'Software'),
(4, 'Network'),
(5, 'Database'),
(6, 'General');

INSERT IGNORE INTO categories (id, name, type) VALUES
(1, 'Printer Issues', 'hardware'),
(2, 'Network Issues', 'hardware'),
(3, 'Computer Hardware', 'hardware'),
(4, 'Software Installation', 'software'),
(5, 'Software Issues', 'software'),
(6, 'System Access', 'software');
