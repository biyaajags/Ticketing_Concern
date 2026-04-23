<?php
require_once __DIR__ . '/config/functions.php';

echo "=== DATABASE VERIFICATION ===\n\n";

$pdo = get_pdo();

// Check if notifications table exists and has correct structure
echo "1. Checking notifications table structure:\n";
try {
    $columns = $pdo->query("DESCRIBE notifications")->fetchAll();
    
    $required_columns = ['id', 'user_id', 'actor_id', 'type', 'message', 'url', 'ticket_id', 'is_read', 'created_at'];
    $found_columns = array_column($columns, 'Field');
    
    foreach ($required_columns as $col) {
        if (in_array($col, $found_columns)) {
            echo "   ✓ $col\n";
        } else {
            echo "   ✗ $col (MISSING!)\n";
        }
    }
    
    echo "\n2. Column details:\n";
    foreach ($columns as $col) {
        echo "   " . str_pad($col['Field'], 15) . " | " . str_pad($col['Type'], 20) . " | " . 
             (($col['Null'] === 'YES') ? "NULL" : "NOT NULL") . "\n";
    }
} catch (Exception $e) {
    echo "   ERROR: " . $e->getMessage() . "\n";
}

echo "\n3. Current data in notifications table:\n";
$total = $pdo->query("SELECT COUNT(*) as cnt FROM notifications")->fetch()['cnt'];
echo "   Total records: " . $total . "\n";

if ($total > 0) {
    $sample = $pdo->query("SELECT * FROM notifications ORDER BY created_at DESC LIMIT 1")->fetch();
    echo "\n   Latest notification:\n";
    foreach ($sample as $key => $value) {
        echo "      " . str_pad($key, 15) . ": " . substr($value ?? '(null)', 0, 60) . "\n";
    }
}

echo "\n4. Users in system:\n";
$users = $pdo->query("SELECT id, name, role FROM users ORDER BY role, name")->fetchAll();
foreach ($users as $u) {
    echo "   " . str_pad("ID:" . $u['id'], 8) . " | " . str_pad($u['name'], 20) . " | " . $u['role'] . "\n";
}

echo "\n5. Tickets in system:\n";
$tickets = $pdo->query("SELECT id, title, user_id, assigned_to, status FROM tickets ORDER BY id DESC LIMIT 10")->fetchAll();
if (empty($tickets)) {
    echo "   No tickets found\n";
} else {
    foreach ($tickets as $t) {
        echo "   ID:" . $t['id'] . " | Status:" . $t['status'] . " | Requester:" . $t['user_id'] . " | Assigned:" . ($t['assigned_to'] ?? 'None') . "\n";
    }
}

echo "\nDone.\n";
?>
