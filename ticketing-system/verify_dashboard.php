<?php
require_once __DIR__ . '/config/db.php';

try {
    $pdo = get_pdo();
    
    echo "=== DASHBOARD VERIFICATION ===\n\n";
    
    // Check pending tickets
    $pending = $pdo->query("SELECT COUNT(*) as count FROM tickets WHERE status='open' AND assigned_to IS NULL");
    $pending_count = $pending->fetch()['count'];
    echo "Pending (Unassigned) Tickets: $pending_count\n";
    
    // Check IT user
    $it_user = $pdo->query("SELECT id, name, department_id FROM users WHERE role='it' LIMIT 1");
    $user = $it_user->fetch();
    echo "IT User: {$user['name']} (ID: {$user['id']}, Dept: {$user['department_id']})\n\n";
    
    // Check queue
    $queue = $pdo->query("SELECT COUNT(*) as count FROM tickets WHERE (assigned_to = {$user['id']} OR assigned_to IS NULL) AND status NOT IN ('resolved', 'closed')");
    $queue_count = $queue->fetch()['count'];
    echo "Dashboard Queue Count: $queue_count\n";
    
    // List pending tickets
    echo "\n=== PENDING TICKETS ===\n";
    $pending_list = $pdo->query("SELECT id, title, status, assigned_to FROM tickets WHERE status='open' AND assigned_to IS NULL LIMIT 5");
    foreach ($pending_list->fetchAll() as $ticket) {
        echo "Ticket #{$ticket['id']}: {$ticket['title']} (Status: {$ticket['status']}, Assigned: {$ticket['assigned_to']})\n";
    }
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage();
}
?>
