<?php
// Creates default users with secure password hashes.
// Run: php scripts/create_default_users.php  (from ticketing-system folder)

require_once __DIR__ . '/../config/db.php';

$pdo = get_pdo();

$users = [
    ['Administrator', 'admin@example.com', 'password_1', 'admin'],
    ['IT Support', 'IT@example.com', 'password_1', 'it'],
    ['User One', 'user1@example.com', 'password_1', 'user'],
];

foreach ($users as $u) {
    list($name, $email, $plain, $role) = $u;
    // Check exists
    $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        echo "$email already exists\n";
        continue;
    }
    $hash = password_hash($plain, PASSWORD_DEFAULT);
    $ins = $pdo->prepare('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)');
    $ins->execute([$name, $email, $hash, $role]);
    echo "Created $email with role $role\n";
}

echo "Done.\n";
