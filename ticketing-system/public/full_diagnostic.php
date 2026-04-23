<?php
require_once __DIR__ . '/config/functions.php';
require_login();
$user = current_user();
$pdo = get_pdo();

?>
<!DOCTYPE html>
<html>
<head>
    <title>Complete Notification Diagnostic</title>
    <style>
        body { font-family: monospace; margin: 15px; background: #1e1e1e; color: #d4d4d4; }
        h2 { color: #4ec9b0; border-bottom: 1px solid #444; padding-bottom: 5px; margin-top: 20px; }
        .section { background: #252526; padding: 15px; margin: 10px 0; border-left: 3px solid #0096d6; }
        .good { color: #4ec9b0; }
        .bad { color: #f48771; }
        .info { color: #9cdcfe; }
        table { border-collapse: collapse; width: 100%; margin: 10px 0; }
        th, td { border: 1px solid #444; padding: 8px; text-align: left; }
        th { background: #2d2d30; color: #4ec9b0; }
        tr:nth-child(even) { background: #1e1e1e; }
        tr:nth-child(odd) { background: #252526; }
        .code { background: #1e1e1e; padding: 10px; border-left: 2px solid #0096d6; margin: 5px 0; }
    </style>
</head>
<body>

<h1>🔍 Complete Notification System Diagnostic</h1>

<div class="section">
    <h2>Current User</h2>
    <div><span class="info">ID:</span> <span class="good"><?= $user['id'] ?></span></div>
    <div><span class="info">Name:</span> <span class="good"><?= htmlspecialchars($user['name']) ?></span></div>
    <div><span class="info">Role:</span> <span class="good"><?= $user['role'] ?></span></div>
</div>

<div class="section">
    <h2>📊 Notification Database Analysis</h2>
    
    <?php
    // Total notifications in system
    $total = $pdo->query("SELECT COUNT(*) as cnt FROM notifications")->fetch()['cnt'];
    echo "<div><span class='info'>Total Notifications in Database:</span> <strong>$total</strong></div><br>";
    
    // Notifications for current user
    $user_total = $pdo->prepare("SELECT COUNT(*) as cnt FROM notifications WHERE user_id = ?");
    $user_total->execute([$user['id']]);
    $user_count = $user_total->fetch()['cnt'];
    echo "<div><span class='info'>Notifications for YOU:</span> ";
    echo ($user_count > 0 ? "<span class='good'>$user_count</span>" : "<span class='bad'>$user_count (NONE!)</span>");
    echo "</div><br>";
    
    // Unread for current user
    $unread = get_unread_notification_count($user['id']);
    echo "<div><span class='info'>Unread for YOU:</span> ";
    echo ($unread > 0 ? "<span class='good'>$unread</span>" : "<span class='bad'>$unread (NONE!)</span>");
    echo "</div>";
    ?>
</div>

<div class="section">
    <h2>🔗 Testing fetch_notifications() Function</h2>
    <?php
    $fetched = fetch_notifications($user['id'], 10);
    echo "<div><span class='info'>fetch_notifications returned:</span> <strong>" . count($fetched) . "</strong> records</div><br>";
    
    if (empty($fetched)) {
        echo "<span class='bad'>❌ Function returned NO notifications for this user!</span>";
    } else {
        echo "<span class='good'>✓ Function returned notifications</span>";
        echo "<table>";
        echo "<tr><th>ID</th><th>Type</th><th>Message Preview</th><th>Read?</th></tr>";
        foreach (array_slice($fetched, 0, 5) as $n) {
            echo "<tr>";
            echo "<td>" . $n['id'] . "</td>";
            echo "<td>" . $n['type'] . "</td>";
            echo "<td>" . htmlspecialchars(substr($n['message'] ?? '(NULL)', 0, 50)) . "</td>";
            echo "<td>" . ($n['is_read'] ? 'Yes' : 'No') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    ?>
</div>

<div class="section">
    <h2>📡 Testing API Response</h2>
    <?php
    // Simulate get_notifications.php response
    $count = get_unread_notification_count($user['id']);
    $notifs = fetch_notifications($user['id'], 20);
    
    $api_response = [
        'count' => $count,
        'notifications' => $notifs,
        'items' => $notifs
    ];
    
    $json = json_encode($api_response, JSON_PRETTY_PRINT);
    
    echo "<div><span class='info'>API will return:</span></div>";
    echo "<div class='code'>";
    // Show just the structure, not full data
    if (empty($notifs)) {
        echo "{ \"count\": 0, \"notifications\": [], \"items\": [] }";
    } else {
        echo "{ \"count\": " . $count . ", \"notifications\": [ ... " . count($notifs) . " items ... ], \"items\": [ ... ] }";
    }
    echo "</div>";
    ?>
</div>

<div class="section">
    <h2>📋 Your Notifications (All)</h2>
    <?php
    $all_user_notifs = $pdo->prepare("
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
    $all_user_notifs->execute([$user['id']]);
    $your_notifs = $all_user_notifs->fetchAll();
    
    if (empty($your_notifs)) {
        echo "<span class='bad'>❌ You have NO notifications in the database</span>";
    } else {
        echo "<table>";
        echo "<tr><th>ID</th><th>Type</th><th>From</th><th>Message</th><th>Status</th><th>Time</th></tr>";
        foreach ($your_notifs as $n) {
            echo "<tr>";
            echo "<td>" . $n['id'] . "</td>";
            echo "<td>" . $n['type'] . "</td>";
            echo "<td>" . ($n['actor_name'] ?? 'System') . "</td>";
            echo "<td>" . htmlspecialchars(substr($n['message'] ?? '(empty)', 0, 40)) . "</td>";
            echo "<td>" . ($n['is_read'] ? 'Read' : '<span class="bad">UNREAD</span>') . "</td>";
            echo "<td>" . date('H:i:s', strtotime($n['created_at'])) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    ?>
</div>

<div class="section">
    <h2>🎯 Are Tickets Being Assigned?</h2>
    <?php
    // Check if there are any assigned tickets
    $assigned = $pdo->query("SELECT COUNT(*) as cnt FROM tickets WHERE assigned_to IS NOT NULL")->fetch()['cnt'];
    $pending = $pdo->query("SELECT COUNT(*) as cnt FROM tickets WHERE status = 'pending'")->fetch()['cnt'];
    $total_tickets = $pdo->query("SELECT COUNT(*) as cnt FROM tickets")->fetch()['cnt'];
    
    echo "<div><span class='info'>Total Tickets:</span> $total_tickets</div>";
    echo "<div><span class='info'>Pending Tickets:</span> $pending</div>";
    echo "<div><span class='info'>Assigned Tickets:</span> $assigned</div><br>";
    
    if ($total_tickets == 0) {
        echo "<span class='bad'>❌ No tickets in system! Create some test tickets first.</span>";
    } else if ($assigned == 0) {
        echo "<span class='bad'>⚠ No tickets are currently assigned! Assign one to trigger notifications.</span>";
    } else {
        echo "<span class='good'>✓ Tickets exist and are assigned</span>";
    }
    ?>
</div>

<div class="section">
    <h2>🧪 Manual Test: Does create_notification() work?</h2>
    <?php
    if ($_POST['action'] === 'test_create') {
        $test_msg = "TEST: " . date('Y-m-d H:i:s');
        
        try {
            create_notification(
                $user['id'],
                $user['id'],
                'test',
                $test_msg,
                'dashboard.php',
                null
            );
            
            // Check if it was created
            $check = $pdo->prepare("SELECT COUNT(*) as cnt FROM notifications WHERE user_id = ? AND type = 'test' AND message = ?");
            $check->execute([$user['id'], $test_msg]);
            $test_exists = $check->fetch()['cnt'] > 0;
            
            if ($test_exists) {
                echo "<span class='good'>✅ Test notification CREATED successfully!</span><br>";
                echo "Message: $test_msg<br>";
                echo "Check your notifications now - it should appear!";
            } else {
                echo "<span class='bad'>❌ create_notification() didn't work!</span>";
            }
        } catch (Exception $e) {
            echo "<span class='bad'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</span>";
        }
    } else {
        echo "<form method='POST'>";
        echo "<input type='hidden' name='action' value='test_create'>";
        echo "<button type='submit'>Create Test Notification</button>";
        echo "</form>";
    }
    ?>
</div>

<div class="section">
    <h2>📝 Next Steps</h2>
    <ul>
        <li>If "Notifications for YOU" shows <span class="bad">0</span>: No one has created notifications for you yet</li>
        <li>Try clicking "Create Test Notification" above</li>
        <li>Then check your Dashboard notifications - you should see it appear</li>
        <li>If it still doesn't appear, the problem is in the JavaScript display</li>
        <li>If "Notifications for YOU" shows a number > 0 but you don't see them: The JavaScript isn't displaying them</li>
    </ul>
</div>

</body>
</html>
