<?php
require_once __DIR__ . '/config/db.php';

$pdo = get_pdo();

echo "=== ALTERING DATABASE SCHEMA ===\n";

// Add 'pending' to the status ENUM
try {
    $alter_sql = "ALTER TABLE tickets MODIFY status ENUM('pending', 'open','hold','resolved','closed','in_progress') DEFAULT 'pending'";
    $pdo->exec($alter_sql);
    echo "✓ Updated status column ENUM to include 'pending'\n";
} catch (Exception $e) {
    echo "✗ Error altering schema: " . $e->getMessage() . "\n";
    exit;
}

// Now update the tickets
echo "\n=== UPDATING TICKETS ===\n";
$update_stmt = $pdo->prepare("UPDATE tickets SET status = 'pending' WHERE status = '' OR status IS NULL");
$update_stmt->execute();
$count = $update_stmt->rowCount();
echo "✓ Updated $count tickets to 'pending' status\n";

// Verify
echo "\n=== VERIFICATION ===\n";
$verify = $pdo->query("SELECT id, title, status FROM tickets");
foreach ($verify->fetchAll() as $t) {
    echo "Ticket #{$t['id']}: status='{$t['status']}'\n";
}

echo "\n✅ Schema migration complete!\n";
?>
