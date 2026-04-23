<?php
/**
 * Create a Super Admin Account
 * Run this script once to create the super admin user
 */

require_once __DIR__ . '/../config/db.php';

try {
    $pdo = get_pdo();
    
    // Hash the password
    $password = 'password_123';
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    
    // Check if super admin already exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute(['superadmin@example.com']);
    $existing = $stmt->fetch();
    
    if ($existing) {
        echo "Super admin user already exists (ID: {$existing['id']}). Updating...\n";
        // Update existing user
        $stmt = $pdo->prepare("UPDATE users SET name = ?, password = ?, role = ?, is_active = 1 WHERE email = ?");
        $stmt->execute(['Super Admin', $hashedPassword, 'superadmin', 'superadmin@example.com']);
        echo "✓ Super admin account updated successfully!\n";
    } else {
        echo "Creating new super admin account...\n";
        // Create new super admin user
        $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role, is_active) VALUES (?, ?, ?, ?, 1)");
        $stmt->execute(['Super Admin', 'superadmin@example.com', $hashedPassword, 'superadmin']);
        $userId = $pdo->lastInsertId();
        echo "✓ Super admin account created successfully!\n";
        echo "  User ID: {$userId}\n";
    }
    
    echo "\n📝 Super Admin Credentials:\n";
    echo "   Email: superadmin@example.com\n";
    echo "   Password: password_123\n";
    echo "\n✅ You can now login and access the Super Admin Dashboard!\n";
    
} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    exit(1);
}
?>
