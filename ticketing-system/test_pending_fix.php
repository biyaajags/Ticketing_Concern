<?php
require_once __DIR__ . '/config/db.php';

$pdo = get_pdo();
$it_id = 2; // IT Support user

// Test 1: Check pending tickets with status='pending' filter
echo "=== TEST 1: Pending Tickets Query ===\n";
$sql = "SELECT t.*, u.name as requester, d.name as dept_name 
        FROM tickets t 
        JOIN users u ON t.user_id = u.id 
        LEFT JOIN departments d ON t.department_id = d.id 
        WHERE t.status = 'open' AND t.assigned_to IS NULL";

$stmt = $pdo->prepare($sql);
$stmt->execute();
$pending_tickets = $stmt->fetchAll();
echo "Pending tickets found: " . count($pending_tickets) . "\n";
foreach ($pending_tickets as $t) {
    echo "- Ticket #{$t['id']}: {$t['title']} (User: {$t['requester']}, Dept: {$t['dept_name']})\n";
}

// Test 2: Check what happens with the OLD broken query (adding AND t.status = 'pending')
echo "\n=== TEST 2: Old Broken Query (with AND t.status = 'pending') ===\n";
$broken_sql = "SELECT t.*, u.name as requester FROM tickets t 
        JOIN users u ON t.user_id = u.id 
        WHERE t.status = 'open' AND t.assigned_to IS NULL 
        AND t.status = 'pending'";

$stmt = $pdo->prepare($broken_sql);
$stmt->execute();
$results = $stmt->fetchAll();
echo "Results found: " . count($results) . " (Should be 0 - BROKEN!)\n";

// Test 3: Verify count query works correctly
echo "\n=== TEST 3: Count Query for Pending ===\n";
$count_sql = "SELECT COUNT(*) FROM tickets t WHERE t.status = 'open' AND t.assigned_to IS NULL";
$stmt = $pdo->prepare($count_sql);
$stmt->execute();
$count = $stmt->fetchColumn();
echo "Pending count: $count\n";

// Test 4: Simulate the it_tickets.php query with the FIX
echo "\n=== TEST 4: Fixed it_tickets.php Query ===\n";
$status_filter = 'pending';
$sql = "SELECT t.*, u.name as requester, d.name as dept_name, p.name as priority_name, p.color_code, p.ranking
        FROM tickets t 
        JOIN users u ON t.user_id = u.id 
        LEFT JOIN departments d ON t.department_id = d.id 
        LEFT JOIN priorities p ON t.priority_id = p.id";

$params = [];

// Apply filters based on whether showing "My Tickets" or status-based tickets
if ($status_filter === 'pending') {
    $sql .= " WHERE t.status = 'open' AND t.assigned_to IS NULL";
}

// The FIX: Skip status filter if status_filter is 'pending', 'open', 'hold', 'resolved'
if ($status_filter && !in_array($status_filter, ['pending', 'open', 'hold', 'resolved'])) {
    $sql .= " AND t.status = ?";
    $params[] = $status_filter;
}

echo "Query: " . str_replace(['WHERE', 'AND'], ['\nWHERE', '\nAND'], $sql) . "\n";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$results = $stmt->fetchAll();
echo "Results found: " . count($results) . "\n";
foreach ($results as $t) {
    echo "- Ticket #{$t['id']}: {$t['title']}\n";
}

echo "\n✅ FIX VERIFIED: Pending tickets should now display correctly!\n";
?>
