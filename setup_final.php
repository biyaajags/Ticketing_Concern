<?php
// Connect to MySQL server (no database)
$pdo1 = new PDO('mysql:host=127.0.0.1;charset=utf8mb4', 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);

// Drop and recreate database
$pdo1->exec("DROP DATABASE IF EXISTS ticketing");
$pdo1->exec("CREATE DATABASE ticketing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
echo "✓ Database reset\n";

// IMPORTANT: Close first connection and create a new one
unset($pdo1);
sleep(1); // Wait for MySQL sync

// Connect to ticketing database with fresh connection
$pdo = new PDO('mysql:host=127.0.0.1;dbname=ticketing;charset=utf8mb4', 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);

// Create all tables
$tables = [
    "CREATE TABLE departments (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL UNIQUE)",
    "CREATE TABLE priorities (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(50) NOT NULL UNIQUE, ranking INT DEFAULT 1, color_code VARCHAR(10) DEFAULT '#000000')",
    "CREATE TABLE categories (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL, type ENUM('hardware','software'))",
    "CREATE TABLE users (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL, email VARCHAR(150) NOT NULL UNIQUE, password VARCHAR(255) NOT NULL, role ENUM('superadmin','admin','it','user') DEFAULT 'user', department_id INT NULL, is_active TINYINT(1) DEFAULT 1, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL)",
    "CREATE TABLE tickets (id INT AUTO_INCREMENT PRIMARY KEY, title VARCHAR(255) NOT NULL, description TEXT NOT NULL, user_id INT NOT NULL, assigned_to INT NULL, department_id INT NULL, priority_id INT NULL, category_id INT NULL, status ENUM('open','hold','resolved','closed','in_progress','pending') DEFAULT 'open', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP NULL ON UPDATE CURRENT_TIMESTAMP, FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE, FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL, FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL, FOREIGN KEY (priority_id) REFERENCES priorities(id) ON DELETE SET NULL, FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL)",
    "CREATE TABLE ticket_comments (id INT AUTO_INCREMENT PRIMARY KEY, ticket_id INT NOT NULL, user_id INT NOT NULL, comment TEXT NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE, FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE)",
    "CREATE TABLE notifications (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, actor_id INT NULL, type VARCHAR(50) NOT NULL, message TEXT, url VARCHAR(255), ticket_id INT NULL, is_read TINYINT(1) DEFAULT 0, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE, FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE SET NULL, FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE)",
    "CREATE TABLE ticket_transfers (id INT AUTO_INCREMENT PRIMARY KEY, ticket_id INT NOT NULL, transferred_by INT NOT NULL, transferred_to INT NOT NULL, status ENUM('pending','accepted','rejected') DEFAULT 'pending', rejection_reason TEXT, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP NULL ON UPDATE CURRENT_TIMESTAMP, FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE, FOREIGN KEY (transferred_by) REFERENCES users(id) ON DELETE CASCADE, FOREIGN KEY (transferred_to) REFERENCES users(id) ON DELETE CASCADE)",
    "CREATE TABLE security_questions (id INT AUTO_INCREMENT PRIMARY KEY, question_text VARCHAR(500) NOT NULL, is_active TINYINT(1) DEFAULT 1, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)",
    "CREATE TABLE user_security_answers (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, question_id INT NOT NULL, answer_hash VARCHAR(255) NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE, FOREIGN KEY (question_id) REFERENCES security_questions(id) ON DELETE CASCADE, UNIQUE KEY unique_user_question (user_id, question_id))",
];

$created = 0;
foreach ($tables as $sql) {
    try {
        $pdo->exec($sql);
        $created++;
    } catch (PDOException $e) {
        echo "ERROR: " . $e->getMessage() . "\n";
    }
}

// Seed data
$seed_data = [
    "INSERT INTO priorities VALUES (1,'Critical',1,'#ef4444'),(2,'High',2,'#f97316'),(3,'Medium',3,'#eab308'),(4,'Low',4,'#3b82f6'),(5,'Very Low',5,'#64748b')",
    "INSERT INTO departments VALUES (1,'IT Support'),(2,'Hardware'),(3,'Software'),(4,'Network'),(5,'Database'),(6,'General')",
    "INSERT INTO categories VALUES (1,'Printer Issues','hardware'),(2,'Network Issues','hardware'),(3,'Computer Hardware','hardware'),(4,'Software Installation','software'),(5,'Software Issues','software'),(6,'System Access','software')",
    "INSERT INTO security_questions VALUES (1,'What is the name of your first pet?',1,NOW()),(2,'What is your mother\\'s maiden name?',1,NOW()),(3,'What city were you born in?',1,NOW()),(4,'What was the name of your elementary school?',1,NOW()),(5,'What is the name of your childhood best friend?',1,NOW()),(6,'What was the make and model of your first car?',1,NOW()),(7,'What street did you grow up on?',1,NOW()),(8,'What is your oldest sibling\\'s middle name?',1,NOW())"
];

foreach ($seed_data as $sql) {
    try {
        $pdo->exec($sql);
    } catch (PDOException $e) {
        echo "SEED ERROR: " . $e->getMessage() . "\n";
    }
}

// Verify
$stmt = $pdo->query("SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA='ticketing' ORDER BY TABLE_NAME");
$tables = $stmt->fetchAll(PDO::FETCH_COLUMN);

echo "\n✅ Database Setup Complete!\n\n";
echo "Tables Created (" . count($tables) . "):\n";
foreach ($tables as $table) {
    echo "  ✓ $table\n";
}
?>
