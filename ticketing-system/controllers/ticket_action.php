<?php
require_once __DIR__ . '/../config/functions.php';
require_login();
$user = current_user();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') exit('Invalid');
$action = $_POST['action'] ?? '';
$pdo = get_pdo();
if ($action === 'assign'){
    $ticket_id = intval($_POST['ticket_id']);
    $assignee = empty($_POST['assignee_id']) ? null : intval($_POST['assignee_id']);
    $is_ajax = !empty($_POST['ajax']);
    
    // If IT user and assignee is empty, assume self-assignment
    if ($user['role'] === 'it' && $assignee === null) {
        $assignee = $user['id'];
    }

    // Check permissions: admin can assign to anyone, IT can only assign to themselves
    if ($user['role'] === 'admin') {
        // Admin can assign to anyone
    } elseif ($user['role'] === 'it' && $assignee == $user['id']) {
        // IT user can only assign to themselves
    } else {
        if ($is_ajax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Forbidden']);
            exit;
        }
        http_response_code(403);
        exit('Forbidden');
    }
    
    // When assigning a pending ticket, change status to 'open'
    $ticket_stmt = $pdo->prepare('SELECT status FROM tickets WHERE id = ?');
    $ticket_stmt->execute([$ticket_id]);
    $ticket = $ticket_stmt->fetch();
    $new_status = ($ticket && $ticket['status'] === 'pending') ? 'open' : null;
    
    if ($new_status) {
        $stmt = $pdo->prepare('UPDATE tickets SET assigned_to = ?, status = ?, updated_at = NOW() WHERE id = ?');
        $stmt->execute([$assignee, $new_status, $ticket_id]);
    } else {
        $stmt = $pdo->prepare('UPDATE tickets SET assigned_to = ?, updated_at = NOW() WHERE id = ?');
        $stmt->execute([$assignee, $ticket_id]);
    }
    
    if ($assignee) {
        // Get ticket title and user_id
        $ticket_stmt = $pdo->prepare('SELECT title, user_id FROM tickets WHERE id = ?');
        $ticket_stmt->execute([$ticket_id]);
        $ticket = $ticket_stmt->fetch();
        
        if ($ticket) {
            // Notify the IT person that they're assigned
            create_notification($assignee, $user['id'], 'ticket_assigned', "Ticket assigned to you: " . substr($ticket['title'], 0, 30) . "...", "it_ticket_detail.php?id=$ticket_id", $ticket_id);
            
            // Notify the ticket creator with the IT person's name
            $assignee_stmt = $pdo->prepare('SELECT name, department_id FROM users WHERE id = ?');
            $assignee_stmt->execute([$assignee]);
            $assignee_info = $assignee_stmt->fetch();
            
            if ($assignee_info && $ticket['user_id']) {
                create_notification($ticket['user_id'], $assignee, 'ticket_assigned_to_user', 
                    "Your ticket has been assigned to " . $assignee_info['name'] . ": " . substr($ticket['title'], 0, 25) . "...", 
                    "user_ticket_detail.php?id=$ticket_id", $ticket_id);
            }
        }
    }
    
    if ($is_ajax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => true]);
        exit;
    }
    
    header('Location: ../views/it_tickets.php');
    exit;
}
if ($action === 'change_status'){
    // admin or it
    if (!in_array($user['role'], ['admin','it'])){
        http_response_code(403); exit('Forbidden');
    }
    $ticket_id = intval($_POST['ticket_id']);
    $status = $_POST['status'];
    $stmt = $pdo->prepare('UPDATE tickets SET status = ?, updated_at = NOW() WHERE id = ?');
    $stmt->execute([$status, $ticket_id]);
    
    // Get ticket info
    $ticket_stmt = $pdo->prepare('SELECT title, user_id FROM tickets WHERE id = ?');
    $ticket_stmt->execute([$ticket_id]);
    $ticket = $ticket_stmt->fetch();
    if ($ticket) {
        if ($status === 'resolved') {
            // Notify the ticket creator
            create_notification($ticket['user_id'], $user['id'], 'ticket_resolved', "Your ticket has been resolved: " . substr($ticket['title'], 0, 30) . "...", "user_ticket_detail.php?id=$ticket_id", $ticket_id);
        }
        // Notify admins about status change
        $admin_stmt = $pdo->prepare("SELECT id FROM users WHERE role IN ('admin', 'superadmin')");
        $admin_stmt->execute();
        $admins = $admin_stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($admins as $admin) {
            create_notification($admin['id'], $user['id'], 'ticket_status_changed', "Ticket status changed to $status: " . substr($ticket['title'], 0, 30) . "...", "admin_ticket_detail.php?id=$ticket_id", $ticket_id);
        }
    }
    
    header('Location: ../views/admin_tickets.php');
    exit;
}

header('Location: ../views/admin_tickets.php');
