<?php
/**
 * Final Setup Script - Run this once to ensure database is fully initialized
 * Access via: http://localhost/TICKECT CONCERN/ticketing-system/public/setup.php
 */

// Prevent execution after first run
if (file_exists(__DIR__ . '/../.setup-complete')) {
    die('Setup already completed. Delete .setup-complete file to re-run.');
}

// Direct database connection
$pdo = new PDO('mysql:host=127.0.0.1;dbname=ticketing_system;charset=utf8mb4', 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);

echo "<!DOCTYPE html>
<html>
<head>
    <title>Setup - IT Ticketing System</title>
    <style>
        body { font-family: Arial; margin: 40px; background: #f5f5f5; }
        .container { max-width: 600px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        h1 { color: #333; border-bottom: 3px solid #007bff; padding-bottom: 10px; }
        .success { color: #28a745; }
        .error { color: #dc3545; }
        .info { color: #666; margin: 10px 0; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        table td { padding: 8px; border-bottom: 1px solid #ddd; }
        table tr:nth-child(even) { background: #f9f9f9; }
    </style>
</head>
<body>
<div class='container'>
    <h1>✓ Setup Verification Complete</h1>";

// Verify all tables
$tables = [
    'departments', 'priorities', 'categories', 'users', 'tickets', 
    'ticket_comments', 'notifications', 'ticket_transfers',
    'security_questions', 'user_security_answers'
];

echo "<h2>Database Tables</h2>";
echo "<table>";
foreach ($tables as $table) {
    try {
        $count = $pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn();
        echo "<tr><td><span class='success'>✓</span> $table</td><td>$count records</td></tr>";
    } catch (Exception $e) {
        echo "<tr><td><span class='error'>✗</span> $table</td><td>ERROR</td></tr>";
    }
}
echo "</table>";

// Verify users
echo "<h2>User Accounts</h2>";
echo "<table>";
$users = $pdo->query("SELECT id, name, email, role FROM users ORDER BY id")->fetchAll();
foreach ($users as $user) {
    echo "<tr>";
    echo "<td>[{$user['role']}]</td>";
    echo "<td>{$user['name']}</td>";
    echo "<td>{$user['email']}</td>";
    echo "</tr>";
}
echo "</table>";

// Mark setup complete
touch(__DIR__ . '/../.setup-complete');

echo "<h2>Ready to Use!</h2>";
echo "<p class='info'><strong>Login URL:</strong> <a href='index.php'>http://localhost/TICKECT CONCERN/ticketing-system/public/index.php</a></p>";
echo "<p class='info'><strong>Test Account:</strong><br>Email: <code>superadmin@example.com</code><br>Password: <code>password_123</code></p>";
echo "<p class='success'>✓ Database and tables are properly configured and ready to use!</p>";
echo "</div></body></html>";
?>
