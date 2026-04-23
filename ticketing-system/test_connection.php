<?php
$env_file = __DIR__ . '/.env';
echo "Checking .env file...\n";
echo "File exists: " . (file_exists($env_file) ? "YES" : "NO") . "\n";

if (file_exists($env_file)) {
    $lines = file($env_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    echo "Lines found: " . count($lines) . "\n\n";
    
    echo "Database Configuration:\n";
    foreach ($lines as $line) {
        if (strpos(trim($line), 'DB_') === 0 || strpos(trim($line), 'APP_') === 0) {
            echo $line . "\n";
        }
    }
}

echo "\n--- Testing Database Connection ---\n";
require_once 'config/functions.php';
try {
    $pdo = get_pdo();
    echo "✓ Connected to database: " . $_ENV['DB_NAME'] . "\n";
    
    $stmt = $pdo->query("SELECT COUNT(*) as user_count FROM users");
    $result = $stmt->fetch();
    echo "✓ Users table found with " . $result['user_count'] . " users\n";
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
}
?>
