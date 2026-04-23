<?php
require_once __DIR__ . '/../config/functions.php';
require_login();
$user = current_user();
$pdo = get_pdo();

$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;
$notifs = fetch_notifications($user['id'], $limit);

// Ensure notification response uses 'notifications' key for compatibility
$response = [
    'count' => get_unread_notification_count($user['id']),
    'notifications' => $notifs,
    'items' => $notifs  // Keep for backward compatibility
];

header('Content-Type: application/json');
echo json_encode($response);
exit;

?>
