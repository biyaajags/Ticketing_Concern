<?php
require_once __DIR__ . '/config/functions.php';
require_login();
$user = current_user();
$pdo = get_pdo();

echo "<!DOCTYPE html>
<html>
<head>
    <title>Notification System Diagnostics</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; }
        .card { background: white; padding: 20px; border-radius: 8px; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .card h2 { color: #333; border-bottom: 2px solid #0096d6; padding-bottom: 10px; }
        .status { padding: 10px 15px; border-radius: 4px; margin-bottom: 10px; }
        .status.error { background: #fee; color: #c33; }
        .status.success { background: #efe; color: #3c3; }
        .status.warning { background: #ffe; color: #cc3; }
        .status.info { background: #eef; color: #33c; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 10px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #f9f9f9; font-weight: bold; }
        tr:hover { background: #f5f5f5; }
        .code { background: #f0f0f0; padding: 10px; border-radius: 4px; font-family: monospace; word-break: break-all; }
    </style>
</head>
<body>
<div class='container'>
    <h1>Notification System Diagnostics</h1>
    <p>Logged in as: <strong>" . htmlspecialchars($user['name']) . "</strong> (" . $user['role'] . ")</p>
";

// 1. Check if notifications can be created
echo "<div class='card'>
    <h2>1. Test Notification Creation</h2>";

$test_message = "Test notification: " . date('Y-m-d H:i:s');
try {
    create_notification($user['id'], $user['id'], 'test', $test_message, 'dashboard.php', null);
    echo "<div class='status success'>✓ Successfully created test notification</div>";
} catch (Exception $e) {
    echo "<div class='status error'>✗ Error creating notification: " . htmlspecialchars($e->getMessage()) . "</div>";
}

echo "</div>";

// 2. Check all unread notifications for current user
echo "<div class='card'>
    <h2>2. Your Notifications</h2>";

$stmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM notifications WHERE user_id = ? AND is_read = 0");
$stmt->execute([$user['id']]);
$result = $stmt->fetch();
$unread_count = $result['cnt'];

echo "<div class='status info'>Unread notifications: <strong>" . $unread_count . "</strong></div>";

$stmt = $pdo->prepare("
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
    LIMIT 10
");
$stmt->execute([$user['id']]);
$notifs = $stmt->fetchAll();

if (empty($notifs)) {
    echo "<div class='status warning'>No notifications found for your account</div>";
} else {
    echo "<table>
        <tr>
            <th>ID</th>
            <th>Type</th>
            <th>Message</th>
            <th>Status</th>
            <th>Created</th>
        </tr>";
    
    foreach ($notifs as $n) {
        $message_display = !empty($n['message']) 
            ? htmlspecialchars(substr($n['message'], 0, 60)) . (strlen($n['message']) > 60 ? '...' : '')
            : '<span style="color: #999;">(empty)</span>';
        
        echo "<tr>
            <td>" . $n['id'] . "</td>
            <td>" . htmlspecialchars($n['type']) . "</td>
            <td>" . $message_display . "</td>
            <td>" . ($n['is_read'] ? 'Read' : '<strong>UNREAD</strong>') . "</td>
            <td>" . date('Y-m-d H:i', strtotime($n['created_at'])) . "</td>
        </tr>";
    }
    
    echo "</table>";
}

echo "</div>";

// 3. Check API response
echo "<div class='card'>
    <h2>3. Notification API Response</h2>";

$stmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM notifications WHERE user_id = ? AND is_read = 0");
$stmt->execute([$user['id']]);
$count = $stmt->fetch()['cnt'];

$notifs = fetch_notifications($user['id'], 5);

$api_response = [
    'count' => $count,
    'notifications' => $notifs,
    'items' => $notifs
];

echo "<div class='code'>" . htmlspecialchars(json_encode($api_response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)) . "</div>";

echo "</div>";

// 4. Check if notification messages contain content
echo "<div class='card'>
    <h2>4. Message Content Analysis</h2>";

$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN message IS NULL THEN 1 ELSE 0 END) as null_count,
        SUM(CASE WHEN message = '' THEN 1 ELSE 0 END) as empty_count,
        SUM(CASE WHEN message IS NOT NULL AND message != '' THEN 1 ELSE 0 END) as valid_count
    FROM notifications
    WHERE user_id = ?
");
$stmt->execute([$user['id']]);
$analysis = $stmt->fetch();

echo "<table>
    <tr><th>Metric</th><th>Count</th></tr>
    <tr><td>Total Notifications</td><td>" . $analysis['total'] . "</td></tr>
    <tr><td>NULL Messages</td><td>" . $analysis['null_count'] . "</td></tr>
    <tr><td>Empty Messages ('')</td><td>" . $analysis['empty_count'] . "</td></tr>
    <tr><td>Valid Messages</td><td>" . $analysis['valid_count'] . "</td></tr>
</table>";

echo "</div>";

// 5. Check JavaScript notification loading
echo "<div class='card'>
    <h2>5. JavaScript Notification Loading Test</h2>";

echo "<p>Click the button to test notification loading with your actual API:</p>";
echo "<button onclick=\"testNotifications()\" style='padding: 10px 20px; background: #0096d6; color: white; border: none; border-radius: 4px; cursor: pointer;'>Test Notification API</button>";
echo "<div id='test-result' style='margin-top: 20px;'></div>";

echo "
<script>
function testNotifications() {
    const resultDiv = document.getElementById('test-result');
    resultDiv.innerHTML = '<div class=\"status info\">Loading...</div>';
    
    fetch('../public/get_notifications.php')
        .then(r => r.json())
        .then(data => {
            console.log('API Response:', data);
            
            let html = '<div class=\"status success\">✓ API Response Received</div>';
            html += '<div class=\"code\">Count: ' + (data.count || 0) + ' unread<br>';
            html += 'Notifications: ' + (data.notifications ? data.notifications.length : 0) + ' items<br>';
            html += 'Items: ' + (data.items ? data.items.length : 0) + ' items</div>';
            
            if (!data.notifications && !data.items) {
                html += '<div class=\"status error\">✗ API not returning \"notifications\" or \"items\" key</div>';
            }
            
            const notifList = data.notifications || data.items || [];
            if (notifList.length === 0) {
                html += '<div class=\"status warning\">No notifications in API response</div>';
            } else {
                html += '<table><tr><th>Type</th><th>Message</th><th>Read</th></tr>';
                notifList.slice(0, 5).forEach(n => {
                    html += '<tr><td>' + (n.type || '?') + '</td><td>' + 
                            (n.message ? n.message.substring(0, 50) + '...' : '(empty)') + 
                            '</td><td>' + (n.is_read ? 'Yes' : 'No') + '</td></tr>';
                });
                html += '</table>';
            }
            
            resultDiv.innerHTML = html;
        })
        .catch(e => {
            console.error('Error:', e);
            resultDiv.innerHTML = '<div class=\"status error\">✗ Error loading notifications: ' + e.message + '</div>';
        });
}
</script>
";

echo "</div>";

// 6. Check database schema
echo "<div class='card'>
    <h2>6. Database Schema Check</h2>";

try {
    $columns = $pdo->query("DESCRIBE notifications")->fetchAll();
    echo "<table>
        <tr><th>Field</th><th>Type</th><th>Null</th><th>Default</th></tr>";
    
    foreach ($columns as $col) {
        $null_status = $col['Null'] === 'YES' ? 'Yes' : 'No';
        $default = $col['Default'] ?? 'None';
        echo "<tr><td>" . htmlspecialchars($col['Field']) . "</td><td>" . htmlspecialchars($col['Type']) . "</td><td>" . $null_status . "</td><td>" . $default . "</td></tr>";
    }
    
    echo "</table>";
} catch (Exception $e) {
    echo "<div class='status error'>Error reading table schema: " . htmlspecialchars($e->getMessage()) . "</div>";
}

echo "</div>";

echo "</div>
</body>
</html>";
?>
