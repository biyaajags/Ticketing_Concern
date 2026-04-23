<?php
require_once __DIR__ . '/config/functions.php';
require_login();
$user = current_user();
$pdo = get_pdo();

?>
<!DOCTYPE html>
<html>
<head>
    <title>Ticket Assignment & Notification Test</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 900px; margin: 0 auto; }
        .card { background: white; padding: 20px; border-radius: 8px; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .card h2 { color: #333; border-bottom: 2px solid #0096d6; padding-bottom: 10px; margin-top: 0; }
        table { width: 100%; border-collapse: collapse; margin: 15px 0; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #f9f9f9; font-weight: bold; }
        tr:hover { background: #f5f5f5; }
        .status { padding: 12px 15px; border-radius: 4px; margin-bottom: 15px; }
        .status.error { background: #fee; color: #c33; border-left: 4px solid #c33; }
        .status.success { background: #efe; color: #3c3; border-left: 4px solid #3c3; }
        .status.warning { background: #ffe; color: #cc3; border-left: 4px solid #cc3; }
        .status.info { background: #eef; color: #33c; border-left: 4px solid #33c; }
        button { padding: 10px 20px; background: #0096d6; color: white; border: none; border-radius: 4px; cursor: pointer; font-weight: bold; }
        button:hover { background: #0077aa; }
        select { padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; }
    </style>
</head>
<body>
<div class="container">
    <h1>Notification System Test</h1>
    <p>Logged in as: <strong><?= htmlspecialchars($user['name']) ?></strong> (<?= $user['role'] ?>)</p>

<?php

// Check if user is admin or superadmin
if (!in_array($user['role'], ['admin', 'superadmin'])) {
    echo "<div class='status error'>";
    echo "You must be an Admin or Superadmin to test ticket assignment. Current role: " . $user['role'];
    echo "</div>";
    echo "</div></body></html>";
    exit;
}

echo "<div class='card'>";
echo "<h2>1. Available Pending Tickets</h2>";

$tickets = $pdo->query("
    SELECT 
        t.id,
        t.title,
        t.status,
        u.name as requester_name,
        it.name as assigned_to_name
    FROM tickets t
    JOIN users u ON t.user_id = u.id
    LEFT JOIN users it ON t.assigned_to = it.id
    WHERE t.status = 'pending'
    LIMIT 10
")->fetchAll();

if (empty($tickets)) {
    echo "<div class='status warning'>No pending tickets found. Create some test tickets first.</div>";
} else {
    echo "<table>";
    echo "<tr><th>Ticket ID</th><th>Title</th><th>Requester</th><th>Current Assignment</th><th>Action</th></tr>";
    
    foreach ($tickets as $t) {
        echo "<tr>";
        echo "<td>#" . $t['id'] . "</td>";
        echo "<td>" . htmlspecialchars(substr($t['title'], 0, 40)) . "</td>";
        echo "<td>" . htmlspecialchars($t['requester_name']) . "</td>";
        echo "<td>" . ($t['assigned_to_name'] ?? 'Unassigned') . "</td>";
        echo "<td>";
        echo "<form method='POST' style='display: inline;'>";
        echo "<input type='hidden' name='test_assign' value='" . $t['id'] . "'>";
        echo "<select name='assign_to' required>";
        echo "<option value=''>Select IT Staff...</option>";
        
        $it_staff = $pdo->query("SELECT id, name FROM users WHERE role IN ('it', 'admin') ORDER BY name")->fetchAll();
        foreach ($it_staff as $it) {
            echo "<option value='" . $it['id'] . "'>" . htmlspecialchars($it['name']) . "</option>";
        }
        
        echo "</select>";
        echo " <button type='submit'>Assign</button>";
        echo "</form>";
        echo "</td>";
        echo "</tr>";
    }
    
    echo "</table>";
}

echo "</div>";

// Handle assignment with detailed output
if ($_POST['test_assign'] ?? false) {
    $ticket_id = intval($_POST['test_assign']);
    $assign_to_id = intval($_POST['assign_to']);
    
    echo "<div class='card'>";
    echo "<h2>2. Assignment Result</h2>";
    
    // Get ticket info
    $ticket_stmt = $pdo->prepare("SELECT id, title, user_id, status FROM tickets WHERE id = ?");
    $ticket_stmt->execute([$ticket_id]);
    $ticket = $ticket_stmt->fetch();
    
    if (!$ticket) {
        echo "<div class='status error'>Ticket #" . $ticket_id . " not found</div>";
    } else {
        echo "<div class='status info'>";
        echo "Ticket: #" . $ticket['id'] . " - " . htmlspecialchars($ticket['title']) . "<br>";
        echo "Status Before: " . $ticket['status'] . "<br>";
        echo "User ID (Requester): " . $ticket['user_id'] . " - ";
        
        $req_stmt = $pdo->prepare("SELECT name FROM users WHERE id = ?");
        $req_stmt->execute([$ticket['user_id']]);
        $requester = $req_stmt->fetch();
        echo $requester ? htmlspecialchars($requester['name']) : 'Unknown';
        echo "<br>";
        echo "Assigned To ID: " . $assign_to_id . " - ";
        
        $assigned_stmt = $pdo->prepare("SELECT name FROM users WHERE id = ?");
        $assigned_stmt->execute([$assign_to_id]);
        $assigned = $assigned_stmt->fetch();
        echo $assigned ? htmlspecialchars($assigned['name']) : 'Unknown';
        echo "</div>";
        
        // Perform the assignment (manual, same logic as admin_tickets.php)
        try {
            $new_status = ($ticket['status'] === 'pending') ? 'open' : $ticket['status'];
            
            $update_stmt = $pdo->prepare("UPDATE tickets SET assigned_to = ?, status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
            $update_stmt->execute([$assign_to_id, $new_status, $ticket_id]);
            
            echo "<div class='status info'>✓ Ticket updated in database</div>";
            
            // Now create notifications (same as admin_tickets.php)
            $title_preview = substr($ticket['title'], 0, 40) . (strlen($ticket['title']) > 40 ? '...' : '');
            
            // 1. Notify assigned IT member
            echo "<div class='status info'><strong>Creating notifications...</strong></div>";
            
            echo "<p><strong>Notification 1: Assign to IT Staff</strong></p>";
            echo "<ul>";
            echo "<li>Recipient ID: " . $assign_to_id . "</li>";
            echo "<li>Actor ID: " . $user['id'] . " (" . htmlspecialchars($user['name']) . ")</li>";
            echo "<li>Type: ticket_assigned</li>";
            echo "<li>Message: Ticket assigned to you: " . $title_preview . "</li>";
            echo "</ul>";
            
            create_notification(
                $assign_to_id,
                $user['id'],
                'ticket_assigned',
                "Ticket assigned to you: " . $title_preview,
                "it_ticket_detail.php?id=" . $ticket_id,
                $ticket_id
            );
            
            echo "<div class='status success'>✓ Created notification for IT staff</div>";
            
            // 2. Notify user/requester
            echo "<p><strong>Notification 2: Notify Ticket Requester</strong></p>";
            echo "<ul>";
            echo "<li>Recipient ID: " . $ticket['user_id'] . " (Ticket Requester)</li>";
            echo "<li>Actor ID: " . $user['id'] . " (" . htmlspecialchars($user['name']) . ")</li>";
            echo "<li>Type: ticket_assigned_to_user</li>";
            echo "<li>Message: Your ticket has been assigned to an IT specialist: " . $title_preview . "</li>";
            echo "</ul>";
            
            create_notification(
                $ticket['user_id'],
                $user['id'],
                'ticket_assigned_to_user',
                "Your ticket has been assigned to an IT specialist: " . $title_preview,
                "user_ticket_detail.php?id=" . $ticket_id,
                $ticket_id
            );
            
            echo "<div class='status success'>✓ Created notification for ticket requester</div>";
            
            // 3. Notify other admins
            echo "<p><strong>Notification 3: Notify Other Admins</strong></p>";
            
            $admins_stmt = $pdo->prepare("SELECT id, name FROM users WHERE role IN ('admin', 'superadmin') AND id != ?");
            $admins_stmt->execute([$user['id']]);
            $admins = $admins_stmt->fetchAll();
            
            echo "<ul><li>Other Admins: " . count($admins) . "</li></ul>";
            
            foreach ($admins as $admin) {
                create_notification(
                    $admin['id'],
                    $user['id'],
                    'ticket_update',
                    "Ticket #" . $ticket_id . " assigned - " . $title_preview,
                    "admin_tickets.php",
                    $ticket_id
                );
                echo "<div class='status success'>✓ Notified admin: " . htmlspecialchars($admin['name']) . "</div>";
            }
            
            echo "<div class='status success'><strong>✓ All notifications created successfully!</strong></div>";
            
            // Verify by fetching the notifications
            echo "<h2>3. Verification: Check Notifications Created</h2>";
            
            echo "<p><strong>Notifications for Ticket Requester (User who requested the ticket):</strong></p>";
            $requester_notifs = $pdo->prepare("SELECT id, type, message, is_read, created_at FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
            $requester_notifs->execute([$ticket['user_id']]);
            $req_notifs_data = $requester_notifs->fetchAll();
            
            if (empty($req_notifs_data)) {
                echo "<div class='status error'>❌ No notifications found for requester!</div>";
            } else {
                echo "<table>";
                echo "<tr><th>Type</th><th>Message</th><th>Read</th><th>Created</th></tr>";
                foreach ($req_notifs_data as $n) {
                    echo "<tr>";
                    echo "<td>" . htmlspecialchars($n['type']) . "</td>";
                    echo "<td>" . htmlspecialchars(substr($n['message'] ?? '(empty)', 0, 60)) . "</td>";
                    echo "<td>" . ($n['is_read'] ? 'Yes' : '<strong>No</strong>') . "</td>";
                    echo "<td>" . date('H:i:s', strtotime($n['created_at'])) . "</td>";
                    echo "</tr>";
                }
                echo "</table>";
                echo "<div class='status success'>✓ Notifications visible in database</div>";
            }
            
            echo "<p><strong>Notifications for Assigned IT Staff:</strong></p>";
            $it_notifs = $pdo->prepare("SELECT id, type, message, is_read, created_at FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
            $it_notifs->execute([$assign_to_id]);
            $it_notifs_data = $it_notifs->fetchAll();
            
            if (empty($it_notifs_data)) {
                echo "<div class='status error'>❌ No notifications found for IT staff!</div>";
            } else {
                echo "<table>";
                echo "<tr><th>Type</th><th>Message</th><th>Read</th><th>Created</th></tr>";
                foreach ($it_notifs_data as $n) {
                    echo "<tr>";
                    echo "<td>" . htmlspecialchars($n['type']) . "</td>";
                    echo "<td>" . htmlspecialchars(substr($n['message'] ?? '(empty)', 0, 60)) . "</td>";
                    echo "<td>" . ($n['is_read'] ? 'Yes' : '<strong>No</strong>') . "</td>";
                    echo "<td>" . date('H:i:s', strtotime($n['created_at'])) . "</td>";
                    echo "</tr>";
                }
                echo "</table>";
                echo "<div class='status success'>✓ Notifications visible in database</div>";
            }
            
        } catch (Exception $e) {
            echo "<div class='status error'><strong>Error during assignment:</strong><br>" . htmlspecialchars($e->getMessage()) . "</div>";
        }
    }
    
    echo "</div>";
}

?>

</div>
</body>
</html>
