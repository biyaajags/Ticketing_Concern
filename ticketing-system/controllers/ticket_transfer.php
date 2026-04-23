<?php
require_once __DIR__ . '/../config/functions.php';
require_login();
$user = current_user();
$pdo = get_pdo();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    exit('Invalid request');
}

$action = $_POST['action'] ?? '';

// ========== REQUEST TRANSFER ==========
if ($action === 'request_transfer') {
    $ticket_id = intval($_POST['ticket_id']);
    $transfer_to_id = intval($_POST['transfer_to_id']);
    $transfer_message = trim($_POST['transfer_message'] ?? '');

    // Verify current user is assigned to this ticket or is admin
    $ticket_stmt = $pdo->prepare('SELECT id, assigned_to, user_id, title FROM tickets WHERE id = ?');
    $ticket_stmt->execute([$ticket_id]);
    $ticket = $ticket_stmt->fetch();

    if (!$ticket) {
        http_response_code(404);
        exit('Ticket not found');
    }

    // Only assigned IT or admin can transfer
    if ($user['role'] !== 'admin' && $ticket['assigned_to'] != $user['id']) {
        http_response_code(403);
        exit('You cannot transfer this ticket');
    }

    // Verify receiving user exists and is IT
    $recv_stmt = $pdo->prepare('SELECT id, name FROM users WHERE id = ? AND role = "it"');
    $recv_stmt->execute([$transfer_to_id]);
    $receiver = $recv_stmt->fetch();

    if (!$receiver) {
        http_response_code(404);
        exit('Receiving IT member not found');
    }

    try {
        // Create transfer request
        $pdo->beginTransaction();
        
        $insert_stmt = $pdo->prepare("INSERT INTO ticket_transfers (ticket_id, transferred_by, transferred_to, status, created_at) 
                                      VALUES (?, ?, ?, 'pending', NOW())");
        $insert_stmt->execute([$ticket_id, $user['id'], $transfer_to_id]);

        // Create notification for receiving IT
        create_notification(
            $transfer_to_id, 
            $user['id'], 
            'ticket_transfer_request',
            "Ticket transfer request: " . substr($ticket['title'], 0, 40) . "...",
            "it_ticket_detail.php?id=$ticket_id",
            $ticket_id
        );
        
        // Notify ticket requester that their ticket is being transferred
        create_notification(
            $ticket['user_id'],
            $user['id'],
            'ticket_transfer_initiated',
            "Your ticket is being transferred to another IT specialist: " . substr($ticket['title'], 0, 40) . "...",
            "user_ticket_detail.php?id=" . $ticket_id,
            $ticket_id
        );
        
        // Notify admins and superadmins of transfer request
        $admins_stmt = $pdo->prepare("SELECT id FROM users WHERE role IN ('admin', 'superadmin')");
        $admins_stmt->execute();
        $admins = $admins_stmt->fetchAll();
        
        foreach ($admins as $admin) {
            create_notification(
                $admin['id'],
                $user['id'],
                'ticket_transfer_activity',
                "Ticket transfer request - " . substr($ticket['title'], 0, 40) . "...",
                "admin_tickets.php",
                $ticket_id
            );
        }

        $pdo->commit();

        // Redirect back with success message
        header('Location: ../public/it_ticket_detail.php?id=' . $ticket_id . '&msg=transfer_sent');
        exit;
    } catch (Exception $e) {
        $pdo->rollBack();
        http_response_code(500);
        exit('Error: ' . $e->getMessage());
    }
}

// ========== ACCEPT TRANSFER ==========
if ($action === 'accept_transfer') {
    $transfer_id = intval($_POST['transfer_id']);

    // Get transfer info
    $transfer_stmt = $pdo->prepare('SELECT t.*, tk.title, tk.user_id FROM ticket_transfers t 
                                     JOIN tickets tk ON t.ticket_id = tk.id 
                                     WHERE t.id = ?');
    $transfer_stmt->execute([$transfer_id]);
    $transfer = $transfer_stmt->fetch();

    if (!$transfer) {
        http_response_code(404);
        exit('Transfer request not found');
    }

    // Only the receiver can accept
    if ($transfer['transferred_to'] != $user['id']) {
        http_response_code(403);
        exit('You cannot accept this transfer');
    }

    // Can only accept pending transfers
    if ($transfer['status'] !== 'pending') {
        http_response_code(400);
        exit('This transfer is no longer pending');
    }

    try {
        $pdo->beginTransaction();

        // Update transfer status to accepted
        $update_transfer = $pdo->prepare("UPDATE ticket_transfers SET status = 'accepted', updated_at = NOW() WHERE id = ?");
        $update_transfer->execute([$transfer_id]);

        // Assign ticket to the accepting IT
        $assign_ticket = $pdo->prepare("UPDATE tickets SET assigned_to = ?, updated_at = NOW() WHERE id = ?");
        $assign_ticket->execute([$user['id'], $transfer['ticket_id']]);

        // Notify original assigner that transfer was accepted
        create_notification(
            $transfer['transferred_by'],
            $user['id'],
            'ticket_transfer_accepted',
            "Transfer accepted by " . $user['name'] . " for: " . substr($transfer['title'], 0, 40) . "...",
            "it_ticket_detail.php?id=" . $transfer['ticket_id'],
            $transfer['ticket_id']
        );

        // Notify ticket requester of reassignment
        create_notification(
            $transfer['user_id'],
            $user['id'],
            'ticket_reassigned',
            "Your ticket has been reassigned: " . substr($transfer['title'], 0, 40) . "...",
            "user_ticket_detail.php?id=" . $transfer['ticket_id'],
            $transfer['ticket_id']
        );
        
        // Notify admins and superadmins of accepted transfer
        $admins_stmt = $pdo->prepare("SELECT id FROM users WHERE role IN ('admin', 'superadmin')");
        $admins_stmt->execute();
        $admins = $admins_stmt->fetchAll();
        
        foreach ($admins as $admin) {
            create_notification(
                $admin['id'],
                $user['id'],
                'ticket_transfer_activity',
                "Transfer accepted by " . $user['name'] . " - Ticket #" . $transfer['ticket_id'],
                "admin_tickets.php",
                $transfer['ticket_id']
            );
        }

        $pdo->commit();

        header('Location: ../public/dashboard_it.php?msg=transfer_accepted');
        exit;
    } catch (Exception $e) {
        $pdo->rollBack();
        http_response_code(500);
        exit('Error: ' . $e->getMessage());
    }
}

// ========== REJECT TRANSFER ==========
if ($action === 'reject_transfer') {
    $transfer_id = intval($_POST['transfer_id']);
    $rejection_reason = trim($_POST['rejection_reason'] ?? '');

    if (empty($rejection_reason)) {
        http_response_code(400);
        exit('Please provide a rejection reason');
    }

    // Get transfer info
    $transfer_stmt = $pdo->prepare('SELECT t.*, tk.title FROM ticket_transfers t 
                                     JOIN tickets tk ON t.ticket_id = tk.id 
                                     WHERE t.id = ?');
    $transfer_stmt->execute([$transfer_id]);
    $transfer = $transfer_stmt->fetch();

    if (!$transfer) {
        http_response_code(404);
        exit('Transfer request not found');
    }

    // Only the receiver can reject
    if ($transfer['transferred_to'] != $user['id']) {
        http_response_code(403);
        exit('You cannot reject this transfer');
    }

    // Can only reject pending transfers
    if ($transfer['status'] !== 'pending') {
        http_response_code(400);
        exit('This transfer is no longer pending');
    }

    try {
        $pdo->beginTransaction();

        // Update transfer status to rejected with reason
        $update_transfer = $pdo->prepare("UPDATE ticket_transfers SET status = 'rejected', rejection_reason = ?, updated_at = NOW() WHERE id = ?");
        $update_transfer->execute([$rejection_reason, $transfer_id]);

        // Notify original assigner of rejection
        create_notification(
            $transfer['transferred_by'],
            $user['id'],
            'ticket_transfer_rejected',
            "Transfer rejected by " . $user['name'] . ": " . substr($rejection_reason, 0, 50) . "...",
            "it_ticket_detail.php?id=" . $transfer['ticket_id'],
            $transfer['ticket_id']
        );
        
        // Notify ticket requester that transfer was rejected
        // Get ticket user_id for requester notification
        $ticket_info = $pdo->prepare("SELECT user_id FROM tickets WHERE id = ?");
        $ticket_info->execute([$transfer['ticket_id']]);
        $ticket_user = $ticket_info->fetch();
        
        if ($ticket_user) {
            create_notification(
                $ticket_user['user_id'],
                $user['id'],
                'ticket_transfer_rejected',
                "Ticket transfer was rejected, still assigned to original IT: " . substr($transfer['title'], 0, 40) . "...",
                "user_ticket_detail.php?id=" . $transfer['ticket_id'],
                $transfer['ticket_id']
            );
        }
        
        // Notify admins and superadmins of rejected transfer
        $admins_stmt = $pdo->prepare("SELECT id FROM users WHERE role IN ('admin', 'superadmin')");
        $admins_stmt->execute();
        $admins = $admins_stmt->fetchAll();
        
        foreach ($admins as $admin) {
            create_notification(
                $admin['id'],
                $user['id'],
                'ticket_transfer_activity',
                "Transfer rejected by " . $user['name'] . " - Ticket #" . $transfer['ticket_id'],
                "admin_tickets.php",
                $transfer['ticket_id']
            );
        }

        $pdo->commit();

        header('Location: ../public/dashboard_it.php?msg=transfer_rejected');
        exit;
    } catch (Exception $e) {
        $pdo->rollBack();
        http_response_code(500);
        exit('Error: ' . $e->getMessage());
    }
}

exit('Invalid action');
?>
