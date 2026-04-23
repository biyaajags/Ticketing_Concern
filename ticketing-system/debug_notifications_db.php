<?php
require_once __DIR__ . '/config/functions.php';
require_login();
$user = current_user();
$pdo = get_pdo();

echo "<pre style='background: #f4f4f4; padding: 20px; font-family: monospace;'>";
echo "=== NOTIFICATION DATABASE DEBUG ===\n\n";

echo "Current User:\n";
echo "  ID: " . $user['id'] . "\n";
echo "  Name: " . $user['name'] . "\n";
echo "  Role: " . $user['role'] . "\n\n";

// Check total notifications in database
echo "Total Notifications in Database:\n";
$total = $pdo->query("SELECT COUNT(*) as cnt FROM notifications")->fetch()['cnt'];
echo "  Total: $total\n\n";

// Check ALL notifications
echo "ALL Notifications in Database:\n";
$all_notifs = $pdo->query("
    SELECT 
        n.id,
        n.user_id,
        n.actor_id,
        n.type,
        n.message,
        n.is_read,
        n.created_at,
        u_recipient.name as recipient_name,
        u_actor.name as actor_name
    FROM notifications n
    LEFT JOIN users u_recipient ON n.user_id = u_recipient.id
    LEFT JOIN users u_actor ON n.actor_id = u_actor.id
    ORDER BY n.created_at DESC
    LIMIT 20
")->fetchAll();

if (empty($all_notifs)) {
    echo "  NO NOTIFICATIONS IN DATABASE!\n";
} else {
    foreach ($all_notifs as $n) {
        echo "\n  [ID: " . $n['id'] . "]\n";
        echo "    Recipient: " . ($n['recipient_name'] ?? 'Unknown(ID:' . $n['user_id'] . ')') . "\n";
        echo "    From: " . ($n['actor_name'] ?? 'Unknown(ID:' . $n['actor_id'] . ')') . "\n";
        echo "    Type: " . $n['type'] . "\n";
        echo "    Message: " . ($n['message'] ?? '(NULL)') . "\n";
        echo "    Read: " . ($n['is_read'] ? 'YES' : 'NO') . "\n";
        echo "    Created: " . $n['created_at'] . "\n";
    }
}

echo "\n\nNotifications for Current User (" . $user['name'] . "):\n";
$user_notifs = $pdo->prepare("
    SELECT 
        n.id,
        n.type,
        n.message,
        n.is_read,
        n.created_at,
        u.name as actor_name
    FROM notifications n
    LEFT JOIN users u ON n.actor_id = u.id
    WHERE n.user_id = ?
    ORDER BY n.created_at DESC
    LIMIT 20
");
$user_notifs->execute([$user['id']]);
$user_notifs_data = $user_notifs->fetchAll();

if (empty($user_notifs_data)) {
    echo "  NO NOTIFICATIONS FOR THIS USER!\n";
} else {
    foreach ($user_notifs_data as $n) {
        echo "\n  [ID: " . $n['id'] . "]\n";
        echo "    Type: " . $n['type'] . "\n";
        echo "    Message: " . ($n['message'] ?? '(NULL)') . "\n";
        echo "    Read: " . ($n['is_read'] ? 'YES' : 'NO') . "\n";
        echo "    Created: " . $n['created_at'] . "\n";
    }
}

echo "\n\nTesting fetch_notifications() function:\n";
$fetched = fetch_notifications($user['id'], 10);
echo "  Returned: " . count($fetched) . " notifications\n";
if (!empty($fetched)) {
    foreach ($fetched as $n) {
        echo "    - " . substr($n['message'] ?? '(NULL)', 0, 50) . "\n";
    }
}

echo "\n\nTesting get_unread_notification_count() function:\n";
$unread = get_unread_notification_count($user['id']);
echo "  Unread count: " . $unread . "\n";

echo "\n\nChecking All Tickets:\n";
$tickets = $pdo->query("SELECT id, title, user_id, assigned_to FROM tickets LIMIT 5")->fetchAll();
if (empty($tickets)) {
    echo "  NO TICKETS IN DATABASE!\n";
} else {
    foreach ($tickets as $t) {
        echo "\n  Ticket #" . $t['id'] . ": " . $t['title'] . "\n";
        echo "    Requester ID: " . $t['user_id'] . "\n";
        echo "    Assigned to: " . ($t['assigned_to'] ?? 'Unassigned') . "\n";
    }
}

echo "\n\nChecking Users:\n";
$users = $pdo->query("SELECT id, name, role FROM users LIMIT 10")->fetchAll();
foreach ($users as $u) {
    echo "  " . $u['id'] . ": " . $u['name'] . " (" . $u['role'] . ")\n";
}

echo "\n\n=== API RESPONSE TEST ===\n\n";

// Simulate what get_notifications.php returns
$stmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM notifications WHERE user_id = ? AND is_read = 0");
$stmt->execute([$user['id']]);
$count_result = $stmt->fetch();
$api_count = $count_result['cnt'];

$api_notifs = fetch_notifications($user['id'], 20);

$api_response = [
    'count' => $api_count,
    'notifications' => $api_notifs,
    'items' => $api_notifs
];

echo "API Response:\n";
echo json_encode($api_response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

echo "\n</pre>";
?>
