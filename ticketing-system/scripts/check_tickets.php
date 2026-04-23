<?php
require_once '../config/db.php';
$pdo = get_pdo();

echo "=== ALL TICKETS ===\n";
$stmt = $pdo->query("SELECT t.id, t.title, t.status, t.assigned_to, u.name as requester, d.name as dept FROM tickets t LEFT JOIN users u ON t.user_id = u.id LEFT JOIN departments d ON t.department_id = d.id");
$tickets = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($tickets as $t) {
    echo "ID: {$t['id']}, Status: {$t['status']}, Assigned: {$t['assigned_to']}, Requester: {$t['requester']}, Dept: {$t['dept']}\n";
}

echo "\n=== IT USERS ===\n";
$stmt = $pdo->query("SELECT id, name, department_id FROM users WHERE role = 'it'");
$it_users = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($it_users as $u) {
    echo "ID: {$u['id']}, Name: {$u['name']}, Dept ID: {$u['department_id']}\n";
}

echo "\n=== PENDING TICKETS (status='open' AND assigned_to IS NULL) ===\n";
$stmt = $pdo->query("SELECT t.id, t.title, t.status, t.assigned_to, d.name as dept FROM tickets t LEFT JOIN departments d ON t.department_id = d.id WHERE t.status = 'open' AND t.assigned_to IS NULL");
$pending = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo "Count: " . count($pending) . "\n";
foreach ($pending as $t) {
    echo "ID: {$t['id']}, Title: {$t['title']}, Status: {$t['status']}, Dept: {$t['dept']}\n";
}
?>
