<?php
/**
 * Database Connection Troubleshooting
 * This script helps diagnose database connection issues
 */

// Start output
echo "<!DOCTYPE html>
<html>
<head>
    <title>Database Troubleshooting</title>
    <style>
        body { font-family: Arial; margin: 20px; background: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        h1 { color: #333; border-bottom: 3px solid #007bff; }
        .section { margin: 20px 0; padding: 15px; background: #f9f9f9; border-left: 4px solid #007bff; }
        .success { color: #28a745; font-weight: bold; }
        .error { color: #dc3545; font-weight: bold; }
        .code { background: #f4f4f4; padding: 10px; border-radius: 4px; font-family: monospace; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; margin: 15px 0; }
        table td { padding: 10px; border-bottom: 1px solid #ddd; }
        table tr:nth-child(even) { background: #f9f9f9; }
    </style>
</head>
<body>
<div class='container'>
    <h1>Database Connection Troubleshooting</h1>";

// Test 1: .env file
echo "<div class='section'><strong>Step 1: Check .env File</strong><br>";
$env_file = __DIR__ . '/../.env';
if (file_exists($env_file)) {
    echo "<span class='success'>✓ .env file found</span><br>";
    $lines = file($env_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    echo "Contents: (" . count($lines) . " lines)<br>";
    echo "<div class='code'>";
    foreach ($lines as $line) {
        if (strpos(trim($line), 'DB_') === 0) {
            echo htmlspecialchars($line) . "<br>";
        }
    }
    echo "</div>";
} else {
    echo "<span class='error'>✗ .env file NOT found at: $env_file</span>";
}
echo "</div>";

// Test 2: Load .env
echo "<div class='section'><strong>Step 2: Load .env Variables</strong><br>";
if (file_exists($env_file)) {
    $lines = file($env_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) continue;
        if (strpos($line, '=') === false) continue;
        list($key, $value) = explode('=', $line, 2);
        $_ENV[trim($key)] = trim($value);
    }
    echo "<span class='success'>✓ Loaded " . count(array_filter($_ENV, function($v) { return strpos($v, '') === 0; })) . " environment variables</span><br>";
}

// Test 3: Database credentials
echo "<div class='section'><strong>Step 3: Database Credentials</strong><br>";
echo "<table>";
echo "<tr><td>Host</td><td><code>" . ($_ENV['DB_HOST'] ?? 'NOT SET') . "</code></td></tr>";
echo "<tr><td>Database</td><td><code>" . ($_ENV['DB_NAME'] ?? 'NOT SET') . "</code></td></tr>";
echo "<tr><td>User</td><td><code>" . ($_ENV['DB_USER'] ?? 'NOT SET') . "</code></td></tr>";
echo "<tr><td>Password</td><td>" . (!empty($_ENV['DB_PASSWORD']) ? "(set)" : "<span class='error'>EMPTY</span>") . "</td></tr>";
echo "<tr><td>Charset</td><td><code>" . ($_ENV['DB_CHARSET'] ?? 'utf8mb4') . "</code></td></tr>";
echo "</table>";
echo "</div>";

// Test 4: Try connection
echo "<div class='section'><strong>Step 4: Test Database Connection</strong><br>";
try {
    $host = $_ENV['DB_HOST'] ?? '127.0.0.1';
    $db = $_ENV['DB_NAME'] ?? 'ticketing_system';
    $user = $_ENV['DB_USER'] ?? 'root';
    $pass = $_ENV['DB_PASSWORD'] ?? '';
    $charset = $_ENV['DB_CHARSET'] ?? 'utf8mb4';
    
    $dsn = "mysql:host=$host;dbname=$db;charset=$charset";
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    
    echo "<span class='success'>✓ Database connection successful!</span><br>";
    echo "Connected to: <code>$db</code> on <code>$host</code>";
    
    // Test 5: Check tables
    echo "<br><br><strong>Step 5: Check Tables</strong><br>";
    $stmt = $pdo->query("SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA='$db' ORDER BY TABLE_NAME");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo "Found " . count($tables) . " tables:<br>";
    echo "<div class='code'>";
    foreach ($tables as $table) {
        echo "✓ $table<br>";
    }
    echo "</div>";
    
    // Test 6: Check users
    if (in_array('users', $tables)) {
        echo "<br><strong>Step 6: Check Users Table</strong><br>";
        $users = $pdo->query("SELECT COUNT(*) as count FROM users")->fetch();
        echo "<span class='success'>✓ Users table has " . $users['count'] . " records</span><br>";
        
        $user_list = $pdo->query("SELECT id, email, role FROM users LIMIT 5")->fetchAll();
        echo "<table><tr><th>ID</th><th>Email</th><th>Role</th></tr>";
        foreach ($user_list as $u) {
            echo "<tr><td>{$u['id']}</td><td>{$u['email']}</td><td>{$u['role']}</td></tr>";
        }
        echo "</table>";
    }
    
} catch (PDOException $e) {
    echo "<span class='error'>✗ Connection Failed!</span><br>";
    echo "Error: " . htmlspecialchars($e->getMessage()) . "<br>";
    echo "<div class='code'>DSN: mysql:host=$host;dbname=$db;charset=$charset</div>";
}

echo "</div>";
echo "<p style='text-align: center; margin-top: 30px;'>";
echo "<a href='index.php' style='background: #007bff; color: white; padding: 10px 20px; border-radius: 4px; text-decoration: none;'>Return to Login</a>";
echo "</p>";
echo "</div></body></html>";
?>
