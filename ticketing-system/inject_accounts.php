<?php
// Insert test accounts into ticketing_system database

$pdo = new PDO('mysql:host=127.0.0.1;dbname=ticketing_system;charset=utf8mb4', 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);

// User accounts to insert
$accounts = [
    [
        'name' => 'Super Admin',
        'email' => 'superadmin@example.com',
        'password' => 'password_123',
        'role' => 'superadmin',
        'department_id' => 1
    ],
    [
        'name' => 'Administrator',
        'email' => 'admin@example.com',
        'password' => 'password_123',
        'role' => 'admin',
        'department_id' => 1
    ],
    [
        'name' => 'IT Support',
        'email' => 'IT@example.com',
        'password' => 'password_123',
        'role' => 'it',
        'department_id' => 1
    ],
    [
        'name' => 'User One',
        'email' => 'user1@example.com',
        'password' => 'password_1',
        'role' => 'user',
        'department_id' => 2
    ]
];

echo "--- Inserting User Accounts ---\n\n";

$stmt = $pdo->prepare("INSERT INTO users (name, email, password, role, department_id, is_active) VALUES (?, ?, ?, ?, ?, 1)");

foreach ($accounts as $account) {
    try {
        // Hash password
        $hashed_password = password_hash($account['password'], PASSWORD_DEFAULT);
        
        // Insert user
        $stmt->execute([
            $account['name'],
            $account['email'],
            $hashed_password,
            $account['role'],
            $account['department_id']
        ]);
        
        echo "✓ [{$account['role']}] {$account['email']}\n";
        echo "   Password: {$account['password']}\n\n";
        
    } catch (Exception $e) {
        echo "✗ Error inserting {$account['email']}: " . $e->getMessage() . "\n\n";
    }
}

// Verify
echo "--- Verification ---\n";
$verify = $pdo->query("SELECT id, name, email, role FROM users ORDER BY id");
$users = $verify->fetchAll(PDO::FETCH_ASSOC);

echo "Total Users: " . count($users) . "\n\n";
foreach ($users as $user) {
    echo "  {$user['id']}. [{$user['role']}] {$user['name']} ({$user['email']})\n";
}

echo "\n✅ User accounts created successfully!\n";
?>
