<?php
require_once __DIR__ . '/config/functions.php';
$pdo = get_pdo();

echo "=== DATABASE SCHEMA VERIFICATION ===\n\n";

// Check if notifications table exists
echo "1. Checking notifications table structure:\n";
try {
    $result = $pdo->query("DESCRIBE notifications")->fetchAll();
    foreach ($result as $col) {
        echo "   " . $col['Field'] . " (" . $col['Type'] . ") " . 
             ($col['Null'] === 'YES' ? 'NULL' : 'NOT NULL') . 
             ($col['Default'] ? " DEFAULT=" . $col['Default'] : '') . "\n";
    }
} catch (Exception $e) {
    echo "   ERROR: Notifications table not found!\n";
    echo "   " . $e->getMessage() . "\n";
}

// Check sample notifications
echo "\n2. Sample notifications from database:\n";
try {
    $stmt = $pdo->prepare("
        SELECT 
            n.id,
            n.type,
            n.message,
            n.created_at,
            u.name as actor_name,
            COUNT(CASE WHEN n.is_read = 0 THEN 1 END) as unread_count
        FROM notifications n
        LEFT JOIN users u ON n.actor_id = u.id
        GROUP BY n.id, n.type, n.message, n.created_at, u.name
        ORDER BY n.created_at DESC
        LIMIT 5
    ");
    $stmt->execute();
    $notifs = $stmt->fetchAll();
    
    if (empty($notifs)) {
        echo "   No notifications in database.\n";
    } else {
        foreach ($notifs as $n) {
            echo "\n   ID: " . $n['id'] . "\n";
            echo "   Type: " . $n['type'] . "\n";
            echo "   From: " . ($n['actor_name'] ?? 'Unknown') . "\n";
            echo "   Message: " . ($n['message'] ?? '(EMPTY)') . "\n";
            echo "   Created: " . $n['created_at'] . "\n";
        }
    }
} catch (Exception $e) {
    echo "   ERROR: " . $e->getMessage() . "\n";
}

// Check all notification types in system
echo "\n3. Notification types in system:\n";
try {
    $result = $pdo->query("
        SELECT type, COUNT(*) as count 
        FROM notifications 
        GROUP BY type 
        ORDER BY count DESC
    ")->fetchAll();
    
    if (empty($result)) {
        echo "   No notifications found.\n";
    } else {
        foreach ($result as $row) {
            echo "   - " . $row['type'] . ": " . $row['count'] . "\n";
        }
    }
} catch (Exception $e) {
    echo "   ERROR: " . $e->getMessage() . "\n";
}

// Check notification counts by user
echo "\n4. Unread notifications per user:\n";
try {
    $result = $pdo->query("
        SELECT 
            u.id,
            u.name,
            u.role,
            COUNT(CASE WHEN n.is_read = 0 THEN 1 END) as unread,
            COUNT(n.id) as total
        FROM users u
        LEFT JOIN notifications n ON u.id = n.user_id
        WHERE u.role IN ('user', 'it', 'admin', 'superadmin')
        GROUP BY u.id, u.name, u.role
        ORDER BY unread DESC
    ")->fetchAll();
    
    foreach ($result as $row) {
        if ($row['total'] > 0) {
            echo "   " . $row['name'] . " (" . $row['role'] . "): " . 
                 $row['unread'] . " unread, " . $row['total'] . " total\n";
        }
    }
} catch (Exception $e) {
    echo "   ERROR: " . $e->getMessage() . "\n";
}

echo "\n";
?>
