<?php
require_once __DIR__ . '/config/functions.php';
require_login();
$user = current_user();
$pdo = get_pdo();

echo "=== NOTIFICATION DIAGNOSTICS FOR USER: " . $user['name'] . " ===\n\n";

// Check if user has any notifications
$stmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM notifications WHERE user_id = ?");
$stmt->execute([$user['id']]);
$result = $stmt->fetch();
echo "Total notifications for this user: " . $result['cnt'] . "\n";

// Show all recent notifications with message preview
echo "\n=== LAST 10 NOTIFICATIONS ===\n";
$stmt = $pdo->prepare("
    SELECT 
        n.id,
        n.type,
        n.message,
        n.is_read,
        n.created_at,
        u.name as actor_name,
        t.title as ticket_title
    FROM notifications n
    LEFT JOIN users u ON n.actor_id = u.id
    LEFT JOIN tickets t ON n.ticket_id = t.id
    WHERE n.user_id = ?
    ORDER BY n.created_at DESC
    LIMIT 10
");
$stmt->execute([$user['id']]);
$notifs = $stmt->fetchAll();

if (empty($notifs)) {
    echo "No notifications found!\n";
} else {
    foreach ($notifs as $idx => $n) {
        echo "\n[#" . ($idx + 1) . "]\n";
        echo "  Type: " . $n['type'] . "\n";
        echo "  From: " . ($n['actor_name'] ?? 'System') . "\n";
        echo "  Time: " . $n['created_at'] . "\n";
        echo "  Read: " . ($n['is_read'] ? 'Yes' : 'No (UNREAD)') . "\n";
        echo "  Message: " . ($n['message'] ?? '(EMPTY MESSAGE)') . "\n";
        echo "  Ticket: " . ($n['ticket_title'] ?? 'N/A') . "\n";
    }
}

// Check if notifications field is nullable in database
echo "\n=== CHECKING DATABASE COLUMN DEFINITIONS ===\n";
$stmt = $pdo->query("DESCRIBE notifications");
$columns = $stmt->fetchAll();
foreach ($columns as $col) {
    if ($col['Field'] === 'message') {
        echo "Message column:\n";
        echo "  Type: " . $col['Type'] . "\n";
        echo "  Null: " . $col['Null'] . "\n";
        echo "  Default: " . ($col['Default'] ?? 'None') . "\n";
    }
}

// Check sample notification insert
echo "\n=== SAMPLE NOTIFICATION DATA ===\n";
$stmt = $pdo->prepare("
    SELECT 
        n.id,
        n.user_id,
        n.actor_id,
        n.type,
        n.message,
        n.url,
        n.ticket_id,
        n.is_read,
        n.created_at
    FROM notifications
    WHERE user_id = ?
    LIMIT 1
");
$stmt->execute([$user['id']]);
$sample = $stmt->fetch();

if ($sample) {
    echo json_encode($sample, JSON_PRETTY_PRINT) . "\n";
} else {
    echo "No notifications to sample\n";
}

echo "\n";
?>
