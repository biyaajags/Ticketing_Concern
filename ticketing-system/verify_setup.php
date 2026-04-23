<?php
echo "====================================\n";
echo "TICKETING SYSTEM - SETUP VERIFICATION\n";
echo "====================================\n\n";

// Load .env first
if (file_exists(__DIR__ . '/.env')) {
    $env_lines = file(__DIR__ . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($env_lines as $line) {
        if (strpos(trim($line), '#') === 0) continue;
        if (strpos($line, '=') === false) continue;
        list($key, $value) = explode('=', $line, 2);
        $_ENV[trim($key)] = trim($value);
    }
}

// Test 1: Environment
echo "[1/5] Checking Environment...\n";
if (file_exists(__DIR__ . '/.env')) {
    echo "  ✓ .env file found\n";
} else {
    echo "  ✗ .env file NOT found\n";
    exit(1);
}

// Test 2: Database Connection
echo "\n[2/5] Testing Database Connection...\n";
require_once __DIR__ . '/config/db.php';
try {
    $pdo = get_pdo();
    echo "  ✓ Connected to database: " . $_ENV['DB_NAME'] . "\n";
} catch (Exception $e) {
    echo "  ✗ Failed to connect: " . $e->getMessage() . "\n";
    exit(1);
}

// Test 3: Tables
echo "\n[3/5] Verifying Tables...\n";
$tables_to_check = [
    'departments', 'priorities', 'categories', 
    'users', 'tickets', 'ticket_comments', 
    'notifications', 'ticket_transfers',
    'security_questions', 'user_security_answers'
];

$stmt = $pdo->query("SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA='" . $_ENV['DB_NAME'] . "'");
$existing_tables = $stmt->fetchAll(PDO::FETCH_COLUMN);

foreach ($tables_to_check as $table) {
    if (in_array($table, $existing_tables)) {
        echo "  ✓ $table\n";
    } else {
        echo "  ✗ $table (MISSING)\n";
    }
}

// Test 4: User Accounts
echo "\n[4/5] Checking User Accounts...\n";
$users = $pdo->query("SELECT id, name, email, role FROM users ORDER BY id")->fetchAll();
if (count($users) > 0) {
    echo "  ✓ Found " . count($users) . " user accounts:\n";
    foreach ($users as $user) {
        echo "    - [{$user['role']}] {$user['email']}\n";
    }
} else {
    echo "  ✗ No user accounts found\n";
}

// Test 5: Seed Data
echo "\n[5/5] Checking Seed Data...\n";
$seed_data = [
    'priorities' => 5,
    'departments' => 6,
    'categories' => 6,
    'security_questions' => 8
];

$all_ok = true;
foreach ($seed_data as $table => $expected_count) {
    $count = $pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn();
    if ($count >= $expected_count) {
        echo "  ✓ $table: $count records\n";
    } else {
        echo "  ✗ $table: $count records (expected $expected_count)\n";
        $all_ok = false;
    }
}

// Summary
echo "\n====================================\n";
if ($all_ok && count($users) > 0 && count($existing_tables) == count($tables_to_check)) {
    echo "✅ SYSTEM IS READY TO USE!\n";
    echo "\nAccess the application at:\n";
    echo "  URL: http://10.20.38.224/TICKECT%20CONCERN/ticketing-system/public/\n";
    echo "\nTest Login Credentials:\n";
    echo "  Email: superadmin@example.com\n";
    echo "  Password: password_123\n";
} else {
    echo "⚠ SYSTEM HAS ISSUES - PLEASE FIX ABOVE ERRORS\n";
}
echo "====================================\n";
?>
