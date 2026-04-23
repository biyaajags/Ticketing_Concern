<?php
// Database setup for ticketing_system

$pdo1 = new PDO('mysql:host=127.0.0.1;charset=utf8mb4', 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);

// Drop and recreate database
$pdo1->exec("DROP DATABASE IF EXISTS ticketing_system");
$pdo1->exec("CREATE DATABASE ticketing_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
echo "✓ Database 'ticketing_system' created\n";

unset($pdo1);
sleep(1);

// Connect to ticketing_system database
$pdo = new PDO('mysql:host=127.0.0.1;dbname=ticketing_system;charset=utf8mb4', 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);

// Create all tables
$tables = [
    "CREATE TABLE departments (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL UNIQUE, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)",
    "CREATE TABLE priorities (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(50) NOT NULL UNIQUE, ranking INT DEFAULT 1, color_code VARCHAR(10) DEFAULT '#000000', is_archived TINYINT(1) DEFAULT 0, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)",
    "CREATE TABLE categories (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL, type ENUM('hardware','software'), default_priority_id INT DEFAULT NULL, is_archived TINYINT(1) DEFAULT 0, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY (default_priority_id) REFERENCES priorities(id) ON DELETE SET NULL)",
    "CREATE TABLE users (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL, email VARCHAR(150) NOT NULL UNIQUE, password VARCHAR(255) NOT NULL, role ENUM('superadmin','admin','it','user') DEFAULT 'user', department_id INT NULL, is_active TINYINT(1) DEFAULT 1, is_archived TINYINT(1) DEFAULT 0, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL, INDEX idx_role (role))",
    "CREATE TABLE tickets (id INT AUTO_INCREMENT PRIMARY KEY, title VARCHAR(255) NOT NULL, description TEXT NOT NULL, user_id INT NOT NULL, assigned_to INT NULL, department_id INT NULL, priority_id INT NULL, priority_escalated TINYINT(1) DEFAULT 0, is_archived TINYINT(1) DEFAULT 0, category_id INT NULL, status ENUM('open','hold','resolved','closed','in_progress','pending') DEFAULT 'pending', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP NULL ON UPDATE CURRENT_TIMESTAMP, FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE, FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL, FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL, FOREIGN KEY (priority_id) REFERENCES priorities(id) ON DELETE SET NULL, FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL, INDEX idx_status (status), INDEX idx_user_id (user_id))",
    "CREATE TABLE ticket_comments (id INT AUTO_INCREMENT PRIMARY KEY, ticket_id INT NOT NULL, user_id INT NOT NULL, comment TEXT NOT NULL, attachment VARCHAR(255) DEFAULT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE, FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE, INDEX idx_ticket_id (ticket_id))",
    "CREATE TABLE notifications (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, actor_id INT NULL, type VARCHAR(50) NOT NULL, message TEXT, url VARCHAR(255), ticket_id INT NULL, is_read TINYINT(1) DEFAULT 0, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE, FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE SET NULL, FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE, INDEX idx_user_id (user_id), INDEX idx_is_read (is_read))",
    "CREATE TABLE ticket_transfers (id INT AUTO_INCREMENT PRIMARY KEY, ticket_id INT NOT NULL, transferred_by INT NOT NULL, transferred_to INT NOT NULL, status ENUM('pending','accepted','rejected') DEFAULT 'pending', rejection_reason TEXT, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP NULL ON UPDATE CURRENT_TIMESTAMP, FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE, FOREIGN KEY (transferred_by) REFERENCES users(id) ON DELETE CASCADE, FOREIGN KEY (transferred_to) REFERENCES users(id) ON DELETE CASCADE, INDEX idx_status (status))",
    "CREATE TABLE security_questions (id INT AUTO_INCREMENT PRIMARY KEY, question_text VARCHAR(500) NOT NULL, is_active TINYINT(1) DEFAULT 1, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)",
    "CREATE TABLE user_security_answers (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, question_id INT NOT NULL, answer_hash VARCHAR(255) NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE, FOREIGN KEY (question_id) REFERENCES security_questions(id) ON DELETE CASCADE, UNIQUE KEY unique_user_question (user_id, question_id))",
    "CREATE TABLE hardware_types (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL UNIQUE, description TEXT, is_active TINYINT(1) DEFAULT 1, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)",
    "CREATE TABLE software_types (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL UNIQUE, description TEXT, is_active TINYINT(1) DEFAULT 1, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)",
];

$created = 0;
foreach ($tables as $sql) {
    try {
        $pdo->exec($sql);
        $created++;
        echo "✓ Table created\n";
    } catch (Exception $e) {
        echo "✗ Error: " . $e->getMessage() . "\n";
    }
}

echo "\n--- Inserting Seed Data ---\n";

// Seed data
$seed_data = [
    "INSERT INTO priorities VALUES (1,'Critical',1,'#ef4444',NOW()),(2,'High',2,'#f97316',NOW()),(3,'Medium',3,'#eab308',NOW()),(4,'Low',4,'#3b82f6',NOW()),(5,'Very Low',5,'#64748b',NOW())",
    "INSERT INTO departments VALUES (1,'IT Support',NOW()),(2,'Hardware',NOW()),(3,'Software',NOW()),(4,'Network',NOW()),(5,'Database',NOW()),(6,'General',NOW())",
    "INSERT INTO categories VALUES (1,'Printer Issues','hardware',NOW()),(2,'Network Issues','hardware',NOW()),(3,'Computer Hardware','hardware',NOW()),(4,'Software Installation','software',NOW()),(5,'Software Issues','software',NOW()),(6,'System Access','software',NOW())",
    "INSERT INTO security_questions VALUES (1,'What is the name of your first pet?',1,NOW()),(2,'What is your mother\\'s maiden name?',1,NOW()),(3,'What city were you born in?',1,NOW()),(4,'What was the name of your elementary school?',1,NOW()),(5,'What is the name of your childhood best friend?',1,NOW()),(6,'What was the make and model of your first car?',1,NOW()),(7,'What street did you grow up on?',1,NOW()),(8,'What is your oldest sibling\\'s middle name?',1,NOW())",
    "INSERT INTO hardware_types VALUES (1,'Printer','Print devices',1,NOW()),(2,'Scanner','Scanning devices',1,NOW()),(3,'Monitor','Display devices',1,NOW()),(4,'Keyboard','Input devices',1,NOW()),(5,'Mouse','Input devices',1,NOW()),(6,'Network Equipment','Networking devices',1,NOW())",
    "INSERT INTO software_types VALUES (1,'Office','Productivity applications',1,NOW()),(2,'Development','Development tools and IDEs',1,NOW()),(3,'Antivirus','Security software',1,NOW()),(4,'Database','Database management systems',1,NOW()),(5,'Utilities','System utilities',1,NOW()),(6,'Browser','Web browsers',1,NOW())"
];

foreach ($seed_data as $sql) {
    try {
        $pdo->exec($sql);
        echo "✓ Data inserted\n";
    } catch (Exception $e) {
        echo "✗ Seed error: " . $e->getMessage() . "\n";
    }
}

// Verify
echo "\n--- Verification ---\n";
$stmt = $pdo->query("SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA='ticketing_system' ORDER BY TABLE_NAME");
$tables_list = $stmt->fetchAll(PDO::FETCH_COLUMN);

echo "✅ Setup Complete!\n\n";
echo "Database: ticketing_system\n";
echo "Tables Created: " . count($tables_list) . "\n\n";
foreach ($tables_list as $table) {
    echo "  ✓ $table\n";
}

// Show record counts
echo "\n--- Record Counts ---\n";
$tables_to_count = ['priorities', 'departments', 'categories', 'security_questions', 'hardware_types', 'software_types'];
foreach ($tables_to_count as $table) {
    $count = $pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn();
    echo "  $table: $count records\n";
}

echo "\n✅ Database is ready to use!\n";
?>
