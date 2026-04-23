<?php
require_once __DIR__ . '/../config/functions.php';
$pdo = get_pdo();

// Add is_active column if missing
try {
    $pdo->exec("ALTER TABLE security_questions ADD COLUMN is_active TINYINT(1) DEFAULT 1");
    echo "Added is_active column\n";
} catch(Exception $e) {
    echo "is_active already exists or error: " . $e->getMessage() . "\n";
}

// Check user_security_answers
try {
    $cols = $pdo->query('SHOW COLUMNS FROM user_security_answers')->fetchAll();
    echo "user_security_answers cols: ";
    foreach($cols as $c) echo $c['Field'] . " ";
    echo "\n";
} catch(Exception $e) {
    echo "user_security_answers does not exist, creating...\n";
    $pdo->exec("CREATE TABLE user_security_answers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        question_id INT NOT NULL,
        answer_hash VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (question_id) REFERENCES security_questions(id) ON DELETE CASCADE,
        UNIQUE KEY unique_user_question (user_id, question_id)
    )");
    echo "Created user_security_answers\n";
}
echo "Done\n";
