<?php
require_once __DIR__ . '/config/db.php';

$pdo = get_pdo();

echo "=== UPDATING EXISTING TICKETS TO NEW STATUS SYSTEM ===\n\n";

// Update existing 'open' tickets with assigned_to=NULL to 'pending'
$update_stmt = $pdo->prepare("UPDATE tickets SET status = 'pending' WHERE status = 'open' AND assigned_to IS NULL");
$update_stmt->execute();
$updated_count = $update_stmt->rowCount();
echo "✓ Updated $updated_count tickets to 'pending' status\n\n";

// Verify the change
echo "=== VERIFICATION ===\n";
$verify = $pdo->query("SELECT id, title, status, assigned_to FROM tickets ORDER BY id");
foreach ($verify->fetchAll() as $ticket) {
    $status_label = $ticket['status'];
    $assigned = $ticket['assigned_to'] ?: 'Not assigned';
    echo "Ticket #{$ticket['id']}: {$status_label} (Assigned: $assigned)\n";
}

echo "\n=== QUERIES TEST ===\n";

// Test pending count query
$pending_count = $pdo->query("SELECT COUNT(*) FROM tickets WHERE status = 'pending'")->fetchColumn();
echo "Pending tickets: $pending_count\n";

// Test assigned count
$assigned_count = $pdo->query("SELECT COUNT(*) FROM tickets WHERE assigned_to IS NOT NULL")->fetchColumn();
echo "Assigned tickets: $assigned_count\n";

// Test 'open' count
$open_count = $pdo->query("SELECT COUNT(*) FROM tickets WHERE status = 'open'")->fetchColumn();
echo "Open tickets: $open_count\n";

echo "\n✅ Migration complete! Tickets now use 'pending' as actual status.\n";
?>
