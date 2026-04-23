<?php
require_once '../config/db.php';
$pdo = get_pdo();

$it_id = 2; // IT user ID from our earlier check

echo "=== TESTING PENDING QUERY ===\n";
echo "IT User ID: $it_id\n";

// Test the exact query from it_tickets.php
$sql = "SELECT t.*, u.name as requester, d.name as dept_name, p.name as priority_name, p.color_code, p.ranking
        FROM tickets t 
        JOIN users u ON t.user_id = u.id 
        LEFT JOIN departments d ON t.department_id = d.id 
        LEFT JOIN priorities p ON t.priority_id = p.id
        WHERE t.status = 'open' AND t.assigned_to IS NULL";

$stmt = $pdo->prepare($sql);
$stmt->execute();
$pending_tickets = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "Pending Tickets Found: " . count($pending_tickets) . "\n";
foreach ($pending_tickets as $t) {
    echo "- #{$t['id']}: {$t['title']} (Status: {$t['status']}, Assigned: {$t['assigned_to']})\n";
}

echo "\n=== TESTING DEFAULTS (no filter) ===\n";
$sql2 = "SELECT t.*, u.name as requester, d.name as dept_name, p.name as priority_name, p.color_code, p.ranking
        FROM tickets t 
        JOIN users u ON t.user_id = u.id 
        LEFT JOIN departments d ON t.department_id = d.id 
        LEFT JOIN priorities p ON t.priority_id = p.id
        WHERE t.department_id = (SELECT department_id FROM users WHERE id = ?)";

$stmt2 = $pdo->prepare($sql2);
$stmt2->execute([$it_id]);
$all_tickets = $stmt2->fetchAll(PDO::FETCH_ASSOC);

echo "All Department Tickets Found: " . count($all_tickets) . "\n";
foreach ($all_tickets as $t) {
    echo "- #{$t['id']}: {$t['title']} (Status: {$t['status']}, Assigned: {$t['assigned_to']})\n";
}
?>
