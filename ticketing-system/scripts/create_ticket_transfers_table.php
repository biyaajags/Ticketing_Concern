<?php
/**
 * Create ticket_transfers table for IT to IT ticket transfers
 */
require_once __DIR__ . '/../config/db.php';

$pdo = get_pdo();

// Create table
$sql = "CREATE TABLE IF NOT EXISTS ticket_transfers (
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
)";

try {
    $pdo->exec($sql);
    echo "✓ ticket_transfers table created successfully!\n";
} catch (PDOException $e) {
    if (strpos($e->getMessage(), 'already exists') !== false) {
        echo "✓ ticket_transfers table already exists.\n";
    } else {
        echo "✗ Error: " . $e->getMessage() . "\n";
        exit(1);
    }
}

echo "\n✅ Migration complete!\n";
?>
