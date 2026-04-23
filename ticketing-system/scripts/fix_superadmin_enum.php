<?php
require_once __DIR__ . '/../config/db.php';

$pdo = get_pdo();

try {
    echo "Updating role ENUM to include 'superadmin'...\n\n";
    
    // Alter the table to add superadmin to the ENUM
    $sql = "ALTER TABLE users MODIFY role ENUM('superadmin','admin','it','user') NOT NULL DEFAULT 'user'";
    $pdo->exec($sql);
    
    echo "✓ ENUM updated successfully!\n\n";
    
    // Now update the super admin user with the correct role
    $stmt = $pdo->prepare("UPDATE users SET role = 'superadmin' WHERE email = ?");
    $stmt->execute(['superadmin@example.com']);
    
    echo "✓ Super admin account role updated to 'superadmin'\n\n";
    
    // Verify
    $stmt = $pdo->prepare("SELECT id, name, email, role FROM users WHERE email = ?");
    $stmt->execute(['superadmin@example.com']);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo "Super Admin Account Updated:\n";
    echo "  ID: {$user['id']}\n";
    echo "  Name: {$user['name']}\n";
    echo "  Email: {$user['email']}\n";
    echo "  Role: {$user['role']}\n\n";
    
    echo "✅ All set! You can now login with:\n";
    echo "   Email: superadmin@example.com\n";
    echo "   Password: password_123\n";
    
} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    exit(1);
}
?>
