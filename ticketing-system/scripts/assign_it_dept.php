<?php
require_once '../config/db.php';
$pdo = get_pdo();

// Find the IT user
$it_stmt = $pdo->query("SELECT id FROM users WHERE role = 'it' LIMIT 1");
$it_user_id = $it_stmt->fetchColumn();

// Find the department from the tickets
$dept_stmt = $pdo->query("SELECT DISTINCT department_id FROM tickets WHERE department_id IS NOT NULL LIMIT 1");
$dept_id = $dept_stmt->fetchColumn();

if ($it_user_id && $dept_id) {
    $update_stmt = $pdo->prepare("UPDATE users SET department_id = ? WHERE id = ?");
    $update_stmt->execute([$dept_id, $it_user_id]);
    echo "IT user (ID: $it_user_id) assigned to department (ID: $dept_id)\n";
} else {
    echo "Could not find IT user or department\n";
}

// Verify
$check_stmt = $pdo->prepare("SELECT name, department_id FROM users WHERE id = ?");
$check_stmt->execute([$it_user_id]);
$user = $check_stmt->fetch();
echo "Updated user: {$user['name']}, Dept ID: {$user['department_id']}\n";
?>
