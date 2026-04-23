<?php
require_once __DIR__ . '/../config/functions.php';
require_login();
$user = current_user();
$pdo = get_pdo();

if (isset($_POST['all']) && $_POST['all'] === 'true') {
    // Mark ALL notifications for this user as read
    $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$user['id']]);
    echo json_encode(['ok' => true]);
    exit;
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
if ($id){
    // ensure the notification belongs to the user
    $stmt = $pdo->prepare("SELECT id FROM notifications WHERE id = ? AND user_id = ?");
    $stmt->execute([$id, $user['id']]);
    if ($stmt->fetch()){
        mark_notification_read($id);
        echo json_encode(['ok' => true]);
        exit;
    }
}
echo json_encode(['ok' => false]);
exit;
?>
