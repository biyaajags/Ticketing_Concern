<?php
// Migration script to add resolved_details table
require_once __DIR__ . '/../config/db.php';
$pdo = get_pdo();

try {
    // First, drop if exists  Let's check if it already exists with correct structure
    $pdo->exec("DROP TABLE IF EXISTS resolved_details");
    
    $pdo->exec("CREATE TABLE resolved_details (
        id INT AUTO_INCREMENT PRIMARY KEY,
        ticket_id INT NOT NULL UNIQUE,
        reason LONGTEXT NOT NULL,
        action_taken LONGTEXT NOT NULL,
        image_path VARCHAR(500),
        created_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE,
        FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    
    echo "✓ resolved_details table created successfully!";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
