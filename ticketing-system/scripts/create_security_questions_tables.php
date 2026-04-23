<?php
require_once __DIR__ . '/../config/functions.php';
$pdo = get_pdo();

$queries = [
    "CREATE TABLE IF NOT EXISTS security_questions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        question_text VARCHAR(500) NOT NULL,
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    "CREATE TABLE IF NOT EXISTS user_security_answers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        question_id INT NOT NULL,
        answer_hash VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (question_id) REFERENCES security_questions(id) ON DELETE CASCADE,
        UNIQUE KEY unique_user_question (user_id, question_id)
    )",
    "INSERT IGNORE INTO security_questions (question_text) VALUES
        ('What is the name of your first pet?'),
        ('What is your mother\\'s maiden name?'),
        ('What city were you born in?'),
        ('What was the name of your elementary school?'),
        ('What is the name of your childhood best friend?'),
        ('What was the make and model of your first car?'),
        ('What street did you grow up on?'),
        ('What is your oldest sibling\\'s middle name?')"
];

foreach ($queries as $q) {
    try {
        $pdo->exec($q);
        echo "OK: " . substr($q, 0, 60) . "...<br>";
    } catch (Exception $e) {
        echo "ERROR: " . $e->getMessage() . "<br>";
    }
}
echo "<br><strong>Done!</strong>";
