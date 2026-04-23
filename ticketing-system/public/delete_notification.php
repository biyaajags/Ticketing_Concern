<?php
require_once __DIR__ . '/../config/functions.php';
require_login();
$user = current_user();
$pdo = get_pdo();

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
if ($id) {
    // ensure the notification belongs to the user
    $stmt = $pdo->prepare("SELECT id FROM notifications WHERE id = ? AND user_id = ?");
    $stmt->execute([$id, $user['id']]);
    if ($stmt->fetch()) {
        delete_notification($id);
        echo json_encode(['ok' => true]);
        exit;
    }
}
echo json_encode(['ok' => false]);
exit;
