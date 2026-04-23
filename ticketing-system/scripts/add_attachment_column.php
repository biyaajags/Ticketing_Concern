<?php
// Add attachment column to ticket_comments if it doesn't exist
require_once __DIR__ . '/../config/db.php';
$pdo = get_pdo();

try {
    // Check if column exists
    $stmt = $pdo->prepare("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS 
                          WHERE TABLE_NAME='ticket_comments' AND COLUMN_NAME='attachment' AND TABLE_SCHEMA='ticketing'");
    $stmt->execute();
    $exists = $stmt->fetch();
    
    if (!$exists) {
        $pdo->exec("ALTER TABLE ticket_comments ADD COLUMN attachment VARCHAR(500) NULL AFTER comment");
        echo "✓ attachment column added to ticket_comments!";
    } else {
        echo "✓ attachment column already exists!";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
