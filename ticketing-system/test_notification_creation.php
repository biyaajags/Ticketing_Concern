<?php
require_once __DIR__ . '/config/functions.php';
require_login();
$user = current_user();
$pdo = get_pdo();

// Simple test: Create a test notification for current user
echo "<h2>Quick Notification Test</h2>";
echo "<p>Current User: " . htmlspecialchars($user['name']) . " (ID: " . $user['id'] . ", Role: " . $user['role'] . ")</p>";

if ($_POST['action'] === 'create_test') {
    $test_msg = "Test notification at " . date('H:i:s') . " for " . $user['name'];
    
    try {
        create_notification(
            $user['id'],  // recipient
            $user['id'],  // actor (self)
            'test_notification',
            $test_msg,
            'dashboard.php',
            null
        );
        
        echo "<div style='background: #efe; padding: 15px; border-radius: 5px; color: #3a3;'>";
        echo "<strong>✓ Test notification created!</strong><br>";
        echo "Message: " . htmlspecialchars($test_msg) . "<br>";
        echo "Recipient ID: " . $user['id'] . "<br>";
        echo "Now check your notifications in the header dropdown.";
        echo "</div>";
    } catch (Exception $e) {
        echo "<div style='background: #fee; padding: 15px; border-radius: 5px; color: #c33;'>";
        echo "<strong>✗ Error creating notification:</strong><br>";
        echo htmlspecialchars($e->getMessage());
        echo "</div>";
    }
}

// Show current notifications
echo "<h2>Your Current Notifications</h2>";

$stmt = $pdo->prepare("
    SELECT 
        n.id,
        n.type,
        n.message,
        n.is_read,
        n.created_at
    FROM notifications
    WHERE n.user_id = ?
    ORDER BY n.created_at DESC
    LIMIT 10
");
$stmt->execute([$user['id']]);
$notifs = $stmt->fetchAll();

if (empty($notifs)) {
    echo "<p style='color: #999;'>No notifications yet</p>";
} else {
    echo "<table style='width: 100%; border-collapse: collapse;'>";
    echo "<tr style='background: #f9f9f9;'>";
    echo "<th style='padding: 10px; border: 1px solid #ddd; text-align: left;'>Type</th>";
    echo "<th style='padding: 10px; border: 1px solid #ddd; text-align: left;'>Message</th>";
    echo "<th style='padding: 10px; border: 1px solid #ddd; text-align: left;'>Status</th>";
    echo "<th style='padding: 10px; border: 1px solid #ddd; text-align: left;'>Created</th>";
    echo "</tr>";
    
    foreach ($notifs as $n) {
        echo "<tr>";
        echo "<td style='padding: 10px; border: 1px solid #ddd;'>" . htmlspecialchars($n['type']) . "</td>";
        echo "<td style='padding: 10px; border: 1px solid #ddd;'>" . htmlspecialchars(substr($n['message'] ?? '(empty)', 0, 60)) . "</td>";
        echo "<td style='padding: 10px; border: 1px solid #ddd;'>" . ($n['is_read'] ? 'Read' : '<strong>Unread</strong>') . "</td>";
        echo "<td style='padding: 10px; border: 1px solid #ddd;'>" . date('Y-m-d H:i', strtotime($n['created_at'])) . "</td>";
        echo "</tr>";
    }
    
    echo "</table>";
}

echo "<h2>Create a Test Notification</h2>";
echo "<form method='POST'>";
echo "<input type='hidden' name='action' value='create_test'>";
echo "<button type='submit' style='padding: 10px 20px; background: #0096d6; color: white; border: none; border-radius: 5px; cursor: pointer;'>Create Test Notification</button>";
echo "</form>";

echo "<hr>";
echo "<h2>Test API Response</h2>";
echo "<p>This simulates what get_notifications.php returns:</p>";

$statement = $pdo->prepare("SELECT COUNT(*) as cnt FROM notifications WHERE user_id = ? AND is_read = 0");
$statement->execute([$user['id']]);
$count = $statement->fetch()['cnt'];

$fetched_notifs = fetch_notifications($user['id'], 10);

$response = [
    'count' => $count,
    'notifications' => $fetched_notifs,
    'items' => $fetched_notifs
];

echo "<pre style='background: #f4f4f4; padding: 15px; border-radius: 5px; overflow-x: auto;'>";
echo htmlspecialchars(json_encode($response, JSON_PRETTY_PRINT));
echo "</pre>";

echo "<p><strong>API Response Summary:</strong></p>";
echo "<ul>";
echo "<li>Unread Count: " . $count . "</li>";
echo "<li>Total Notifications in Response: " . count($fetched_notifs) . "</li>";
if (!empty($fetched_notifs)) {
    echo "<li>First notification: " . htmlspecialchars(substr($fetched_notifs[0]['message'] ?? '(empty)', 0, 50)) . "</li>";
}
echo "</ul>";
?>
