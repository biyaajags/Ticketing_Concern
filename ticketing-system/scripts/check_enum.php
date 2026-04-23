<?php
require_once __DIR__ . '/../config/db.php';

$pdo = get_pdo();
$result = $pdo->query("SHOW COLUMNS FROM users WHERE Field = 'role'");
$col = $result->fetch(PDO::FETCH_ASSOC);

echo "Current role ENUM definition:\n";
echo "  Type: {$col['Type']}\n\n";

// Extract the enum values
if (preg_match("/enum\('([^']*)'\)/i", $col['Type'], $matches)) {
    $values = explode("','", $matches[1]);
    echo "Allowed values:\n";
    foreach ($values as $v) {
        echo "  - $v\n";
    }
}

// Check if superadmin is in the list
if (strpos($col['Type'], 'superadmin') === false) {
    echo "\n❌ 'superadmin' is NOT in the ENUM!\n";
    echo "   This is why the account creation failed.\n";
} else {
    echo "\n✓ 'superadmin' is in the ENUM\n";
}
?>
