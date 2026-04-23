<?php
// Connect to MySQL without database first
try {
    $pdo = new PDO('mysql:host=127.0.0.1;charset=utf8mb4', 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Create database
try {
    $pdo->exec("CREATE DATABASE IF NOT EXISTS ticketing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "✓ Database 'ticketing' ready\n";
} catch (PDOException $e) {
    echo "Database error: " . $e->getMessage() . PHP_EOL;
}

// Switch to ticketing database
$pdo->exec("USE ticketing");

// Read and execute the SQL statements
$sql = file_get_contents('database/db_init.sql');

// Remove CREATE DATABASE and USE statements as we already handled them
$sql = preg_replace('/CREATE DATABASE[^;]+;/i', '', $sql);
$sql = preg_replace('/USE\s+ticketing;/i', '', $sql);

$raw_statements = explode(';', $sql);
echo "Total statements found: " . count($raw_statements) . "\n";

$statements = array_filter($raw_statements, function($s) {
    return trim(str_replace(['--', '/*', '*/'], '', $s)) !== '';
});

echo "Filtered statements: " . count($statements) . "\n\n";

$count = 0;
$errors = [];

foreach ($statements as $i => $stmt) {
    $stmt = trim($stmt);
    if ($stmt && !preg_match('/^--/', $stmt) && !preg_match('/^\/\*/', $stmt)) {
        echo "Executing: " . substr($stmt, 0, 60) . "...\n";
        try {
            $pdo->exec($stmt);
            $count++;
        } catch (PDOException $e) {
            echo "  ERROR: " . $e->getMessage() . PHP_EOL;
            $errors[] = $e->getMessage();
        }
    }
}

echo "\n✅ Database setup complete! ($count statements executed)\n";

if (!empty($errors)) {
    echo "\n⚠ Some errors occurred:\n";
    foreach ($errors as $error) {
        echo "  - $error\n";
    }
}

// Verify tables
echo "\nTables created:\n";
try {
    $stmt = $pdo->query("SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA='ticketing' ORDER BY TABLE_NAME");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    foreach ($tables as $table) {
        echo "  ✓ $table\n";
    }
} catch (PDOException $e) {
    echo "  Error verifying tables: " . $e->getMessage() . PHP_EOL;
}
?>
