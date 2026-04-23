<?php
require_once __DIR__ . '/../config/functions.php';
require_login();

$query = $_GET['q'] ?? '';
$results = [];

if (strlen($query) >= 2) {
    $pdo = get_pdo();
    $user = current_user();
    
    // Search tickets
    $ticket_sql = "SELECT t.id, t.title AS subject, t.status, t.created_at, u.name as requester 
                   FROM tickets t 
                   JOIN users u ON t.user_id = u.id 
                   WHERE (t.id LIKE ? OR t.title LIKE ? OR t.description LIKE ?)";
    
    // If user is not admin or it, only search their own tickets
    if ($user['role'] === 'user') {
        $ticket_sql .= " AND t.user_id = " . $user['id'];
    }
    
    $ticket_sql .= " LIMIT 5";
    $stmt = $pdo->prepare($ticket_sql);
    $q = "%$query%";
    $stmt->execute([$q, $q, $q]);
    $tickets = $stmt->fetchAll();
    
    foreach ($tickets as $t) {
        $results[] = [
            'type' => 'Ticket',
            'title' => '#' . $t['id'] . ': ' . $t['subject'],
            'meta' => 'Status: ' . strtoupper($t['status']) . ' | By: ' . $t['requester'],
            'url' => 'index.php?page=view_ticket&id=' . $t['id']
        ];
    }
    
    // Search users/accounts (Admin only)
    if ($user['role'] === 'admin') {
        $user_stmt = $pdo->prepare("SELECT id, name, email, role FROM users WHERE name LIKE ? OR email LIKE ? LIMIT 5");
        $user_stmt->execute([$q, $q]);
        $users = $user_stmt->fetchAll();
        
        foreach ($users as $u) {
            $results[] = [
                'type' => 'User',
                'title' => $u['name'],
                'meta' => 'Email: ' . $u['email'] . ' | Role: ' . strtoupper($u['role']),
                'url' => 'admin_accounts.php'
            ];
        }
    }
}

header('Content-Type: application/json');
echo json_encode($results);
