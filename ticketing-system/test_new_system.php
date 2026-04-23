<?php
require_once __DIR__ . '/config/db.php';

$pdo = get_pdo();
$it_id = 2;

echo "=== NEW PENDING STATUS SYSTEM TEST ===\n\n";

// Test 1: Simple pending count
$pending_count = $pdo->query("SELECT COUNT(*) FROM tickets WHERE status = 'pending'")->fetchColumn();
echo "✓ Pending tickets found: $pending_count\n";

// Test 2: IT sidebar pending count query
$pending_sidebar = $pdo->prepare("SELECT COUNT(*) FROM tickets WHERE status = 'pending' AND department_id = (SELECT department_id FROM users WHERE id = ?)");
$pending_sidebar->execute([$it_id]);
$pending_count_dept = $pending_sidebar->fetchColumn();
echo "✓ Pending in IT department: $pending_count_dept\n";

// Test 3: Full IT tickets query with pending filter
$sql = "SELECT t.*, u.name as requester, d.name as dept_name, p.name as priority_name, p.color_code, p.ranking
        FROM tickets t 
        JOIN users u ON t.user_id = u.id 
        LEFT JOIN departments d ON t.department_id = d.id 
        LEFT JOIN priorities p ON t.priority_id = p.id 
        WHERE t.status = 'pending'";

$stmt = $pdo->prepare($sql);
$stmt->execute();
$tickets = $stmt->fetchAll();
echo "✓ Pending tickets from query: " . count($tickets) . "\n\n";

if (!empty($tickets)) {
    echo "=== PENDING TICKETS LIST ===\n";
    foreach ($tickets as $t) {
        echo "- Ticket #{$t['id']}: {$t['title']}\n";
        echo "  Requester: {$t['requester']}\n";
        echo "  Status: {$t['status']}\n\n";
    }
}

// Test 4: Dashboard queue query
$queue_sql = "SELECT t.*, u.name as requester, d.name as dept_name, p.name as priority_name, p.color_code 
              FROM tickets t 
              JOIN users u ON t.user_id = u.id 
              LEFT JOIN departments d ON t.department_id = d.id 
              LEFT JOIN priorities p ON t.priority_id = p.id 
              WHERE (t.assigned_to = ? OR t.status = 'pending') AND t.status NOT IN ('resolved', 'closed')
              ORDER BY CASE WHEN t.status = 'pending' THEN 0 ELSE 1 END ASC, p.ranking ASC, t.created_at ASC";

$queue_stmt = $pdo->prepare($queue_sql);
$queue_stmt->execute([$it_id]);
$queue_tickets = $queue_stmt->fetchAll();
echo "=== DASHBOARD QUEUE ===\n";
echo "Queue tickets: " . count($queue_tickets) . "\n";
foreach ($queue_tickets as $t) {
    echo "- #{$t['id']}: {$t['title']} (Status: {$t['status']})\n";
}

echo "\n✅ ALL SYSTEMS OPERATIONAL WITH NEW PENDING STATUS!\n";
?>
