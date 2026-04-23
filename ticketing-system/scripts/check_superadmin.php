<?php
require_once __DIR__ . '/../config/db.php';

$pdo = get_pdo();
$stmt = $pdo->prepare('SELECT id, name, email, role FROM users WHERE email = ?');
$stmt->execute(['superadmin@example.com']);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

echo "=== Super Admin Database Check ===\n\n";

if ($user) {
    echo "✓ Super admin account EXISTS in database\n";
    echo "  ID: {$user['id']}\n";
    echo "  Name: {$user['name']}\n";
    echo "  Email: {$user['email']}\n";
    echo "  Role: {$user['role']}\n\n";
    
    if ($user['role'] === 'superadmin') {
        echo "✓ Role is correctly set to 'superadmin'\n";
    } else {
        echo "❌ ERROR: Role is '{$user['role']}' but should be 'superadmin'\n";
    }
} else {
    echo "❌ Super admin account NOT found in database\n";
    echo "\nChecking all users:\n";
    $all = $pdo->query('SELECT id, name, email, role FROM users')->fetchAll(PDO::FETCH_ASSOC);
    foreach ($all as $u) {
        echo "  - {$u['name']} ({$u['email']}) - Role: {$u['role']}\n";
    }
}
?>
