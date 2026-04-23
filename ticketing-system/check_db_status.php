<?php
require_once __DIR__ . '/config/db.php';

$pdo = get_pdo();

echo "=== CHECKING CURRENT STATE ===\n";

// Check all tickets
$result = $pdo->query("SELECT id, title, status, assigned_to FROM tickets");
$tickets = $result->fetchAll();

echo "Total tickets: " . count($tickets) . "\n";
foreach ($tickets as $t) {
    $status = $t['status'] ?: '(empty)';
    $assigned = $t['assigned_to'] ?: 'NULL';
    echo "Ticket #{$t['id']}: status='$status', assigned_to=$assigned\n";
}

echo "\n=== DATABASE SCHEMA ===\n";
$columns = $pdo->query("DESCRIBE tickets")->fetchAll();
foreach ($columns as $col) {
    echo "{$col['Field']}: {$col['Type']} - Default: {$col['Default']}\n";
}
?>
