<?php
/**
 * Inject Comprehensive Test Data for Ticketing System
 * Creates sample tickets, comments, and notifications for testing
 */

require_once __DIR__ . '/config/db.php';

try {
    $pdo = get_pdo();
    echo "=== INJECTING TEST DATA ===\n\n";
    
    // Get existing users and departments
    $users = $pdo->query("SELECT id, role FROM users ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    $departments = $pdo->query("SELECT id FROM departments ORDER BY id")->fetchAll(PDO::FETCH_COLUMN);
    $priorities = $pdo->query("SELECT id, name FROM priorities ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    $categories = $pdo->query("SELECT id FROM categories ORDER BY id")->fetchAll(PDO::FETCH_COLUMN);
    
    if (empty($users) || empty($departments) || empty($priorities) || empty($categories)) {
        echo "✗ Error: Missing required base data (users, departments, priorities, categories)\n";
        exit(1);
    }
    
    // Get IT users for assignment
    $it_users = array_filter($users, function($u) { return $u['role'] === 'it'; });
    $user_users = array_filter($users, function($u) { return $u['role'] === 'user'; });
    $admin_user = array_values(array_filter($users, function($u) { return $u['role'] === 'admin'; }))[0] ?? $users[0];
    
    if (empty($it_users) || empty($user_users)) {
        echo "✗ Error: Need both IT users and regular users\n";
        exit(1);
    }
    
    // Clear existing test data (keep first 4 user accounts)
    echo "[1/5] Cleaning old test data...\n";
    $pdo->exec("DELETE FROM notifications WHERE created_at > DATE_SUB(NOW(), INTERVAL 1 DAY)");
    $pdo->exec("DELETE FROM ticket_comments WHERE created_at > DATE_SUB(NOW(), INTERVAL 1 DAY)");
    $pdo->exec("DELETE FROM ticket_transfers WHERE created_at > DATE_SUB(NOW(), INTERVAL 1 DAY)");
    $pdo->exec("DELETE FROM tickets WHERE created_at > DATE_SUB(NOW(), INTERVAL 1 DAY)");
    echo "  ✓ Cleaned old data\n\n";
    
    // Create sample tickets
    echo "[2/5] Creating sample tickets...\n";
    $ticket_data = [
        // Open tickets
        ['title' => 'Printer not working in Sales Department', 'description' => 'HP LaserJet printer offline. Cannot print documents.', 'priority' => 1, 'status' => 'open', 'category' => 1],
        ['title' => 'Network connectivity issues', 'description' => 'Intermittent disconnections on 3rd floor', 'priority' => 2, 'status' => 'open', 'category' => 2],
        ['title' => 'Need VPN access setup', 'description' => 'New employee requires remote access configuration', 'priority' => 3, 'status' => 'pending', 'category' => 6],
        
        // In Progress tickets
        ['title' => 'Email forwarding not working', 'description' => 'User unable to receive forwarded emails', 'priority' => 2, 'status' => 'in_progress', 'category' => 4],
        ['title' => 'Monitor replacement needed', 'description' => 'Broken monitor in accounting - needs replacement', 'priority' => 3, 'status' => 'in_progress', 'category' => 3],
        ['title' => 'Software license renewal', 'description' => 'Adobe Creative Suite licenses expiring next week', 'priority' => 2, 'status' => 'in_progress', 'category' => 5],
        
        // Hold tickets
        ['title' => 'Password reset request', 'description' => 'User forgot Windows login password', 'priority' => 3, 'status' => 'hold', 'category' => 6],
        ['title' => 'Database connection timeout', 'description' => 'Application experiencing DB connectivity issues', 'priority' => 1, 'status' => 'hold', 'category' => 5],
        
        // Resolved tickets
        ['title' => 'Keyboard replacement', 'description' => 'Non-responsive keyboard key', 'priority' => 4, 'status' => 'resolved', 'category' => 4],
        ['title' => 'Internet speed slow', 'description' => 'WiFi connection very slow in northwest wing', 'priority' => 3, 'status' => 'resolved', 'category' => 2],
        
        // Closed tickets
        ['title' => 'System update installed', 'description' => 'Windows update completed successfully', 'priority' => 5, 'status' => 'closed', 'category' => 5],
    ];
    
    $tickets_created = [];
    foreach ($ticket_data as $idx => $data) {
        $user = $user_users[array_rand($user_users)];
        $it_assigned = $data['status'] !== 'pending' && $data['status'] !== 'open' ? $it_users[array_rand($it_users)]['id'] : null;
        $dept = $departments[array_rand($departments)];
        
        $stmt = $pdo->prepare("INSERT INTO tickets (title, description, user_id, assigned_to, department_id, priority_id, category_id, status, created_at, updated_at) 
                               VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())");
        $stmt->execute([$data['title'], $data['description'], $user['id'], $it_assigned, $dept, $data['priority'], $data['category'], $data['status']]);
        $tickets_created[] = $pdo->lastInsertId();
    }
    echo "  ✓ Created " . count($tickets_created) . " tickets\n\n";
    
    // Add comments to tickets
    echo "[3/5] Adding ticket comments...\n";
    $comments_created = 0;
    foreach (array_slice($tickets_created, 0, 8) as $ticket_id) {
        $commenter = $users[array_rand($users)];
        $comments = [
            'Working on this issue now.',
            'Waiting for user feedback.',
            'Issue reproduced. Investigating.',
            'Can you provide more details?',
            'This has been resolved.',
            'Please restart your system.',
        ];
        
        for ($i = 0; $i < rand(1, 3); $i++) {
            $stmt = $pdo->prepare("INSERT INTO ticket_comments (ticket_id, user_id, comment, created_at) VALUES (?, ?, ?, NOW())");
            $stmt->execute([$ticket_id, $commenter['id'], $comments[array_rand($comments)]]);
            $comments_created++;
        }
    }
    echo "  ✓ Created " . $comments_created . " comments\n\n";
    
    // Create notifications
    echo "[4/5] Creating notifications...\n";
    $notification_types = ['ticket_assigned', 'ticket_updated', 'comment_added', 'ticket_resolved', 'mention'];
    $notifications_created = 0;
    
    foreach (array_slice($tickets_created, 0, 6) as $ticket_id) {
        foreach ($it_users as $it_user) {
            $actor = $users[array_rand($users)];
            $type = $notification_types[array_rand($notification_types)];
            $messages = [
                'ticket_assigned' => 'Ticket #' . $ticket_id . ' has been assigned to you',
                'ticket_updated' => 'Ticket #' . $ticket_id . ' has been updated',
                'comment_added' => 'New comment on Ticket #' . $ticket_id,
                'ticket_resolved' => 'Ticket #' . $ticket_id . ' has been resolved',
                'mention' => 'You were mentioned in Ticket #' . $ticket_id,
            ];
            
            $stmt = $pdo->prepare("INSERT INTO notifications (user_id, actor_id, type, message, url, ticket_id, is_read, created_at) 
                                   VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
            $stmt->execute([
                $it_user['id'],
                $actor['id'],
                $type,
                $messages[$type],
                'it_ticket_detail.php?id=' . $ticket_id,
                $ticket_id,
                rand(0, 1)
            ]);
            $notifications_created++;
        }
    }
    echo "  ✓ Created " . $notifications_created . " notifications\n\n";
    
    // Create ticket transfers (IT to IT transfers)
    echo "[5/5] Creating ticket transfers...\n";
    $transfers_created = 0;
    foreach (array_slice($tickets_created, 0, 3) as $ticket_id) {
        if (count($it_users) >= 2) {
            $from_it = $it_users[0];
            $to_it = $it_users[1];
            
            $stmt = $pdo->prepare("INSERT INTO ticket_transfers (ticket_id, transferred_by, transferred_to, status, created_at, updated_at) 
                                   VALUES (?, ?, ?, ?, NOW(), NOW())");
            $stmt->execute([$ticket_id, $from_it['id'], $to_it['id'], 'accepted']);
            $transfers_created++;
        }
    }
    echo "  ✓ Created " . $transfers_created . " ticket transfers\n\n";
    
    // Summary
    echo "====================================\n";
    echo "✅ TEST DATA INJECTION COMPLETE\n";
    echo "====================================\n\n";
    
    echo "Data Summary:\n";
    echo "  • Tickets: " . count($tickets_created) . "\n";
    echo "  • Comments: " . $comments_created . "\n";
    echo "  • Notifications: " . $notifications_created . "\n";
    echo "  • Ticket Transfers: " . $transfers_created . "\n\n";
    
    // Show statistics
    $ticket_count = $pdo->query("SELECT COUNT(*) FROM tickets")->fetchColumn();
    $comment_count = $pdo->query("SELECT COUNT(*) FROM ticket_comments")->fetchColumn();
    $notification_count = $pdo->query("SELECT COUNT(*) FROM notifications")->fetchColumn();
    
    echo "Total Database Records:\n";
    echo "  • Total Tickets: " . $ticket_count . "\n";
    echo "  • Total Comments: " . $comment_count . "\n";
    echo "  • Total Notifications: " . $notification_count . "\n\n";
    
    echo "✅ Database is ready with test data!\n";
    
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
    exit(1);
}
?>
