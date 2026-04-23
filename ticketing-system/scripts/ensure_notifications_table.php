<?php
/**
 * Migration Script: Ensure notifications table EXISTS and has correct structure
 * Run this script if notifications aren't working
 */

require_once __DIR__ . '/../config/db.php';

$pdo = get_pdo();

echo "=== Notifications Table Migration ===\n\n";

try {
    // 1. Check if notifications table exists
    $check_table = $pdo->query("SHOW TABLES LIKE 'notifications'")->fetch();
    
    if (!$check_table) {
        echo "1. Creating notifications table...\n";
        
        $create_sql = "CREATE TABLE IF NOT EXISTS notifications (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            actor_id INT DEFAULT NULL,
            type VARCHAR(50) NOT NULL,
            message TEXT,
            url VARCHAR(255) DEFAULT NULL,
            ticket_id INT DEFAULT NULL,
            is_read TINYINT(1) DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE SET NULL,
            FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        
        $pdo->exec($create_sql);
        echo "   ✓ Table created successfully\n\n";
    } else {
        echo "1. Notifications table already exists\n\n";
    }
    
    // 2. Check and add missing columns if needed
    echo "2. Checking table structure...\n";
    
    $columns = $pdo->query("DESCRIBE notifications")->fetchAll();
    $column_names = array_column($columns, 'Field');
    
    $required_columns = [
        'id' => 'INT AUTO_INCREMENT PRIMARY KEY',
        'user_id' => 'INT NOT NULL',
        'actor_id' => 'INT DEFAULT NULL',
        'type' => 'VARCHAR(50) NOT NULL',
        'message' => 'TEXT',
        'url' => 'VARCHAR(255) DEFAULT NULL',
        'ticket_id' => 'INT DEFAULT NULL',
        'is_read' => 'TINYINT(1) DEFAULT 0',
        'created_at' => 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP'
    ];
    
    foreach ($required_columns as $col_name => $col_def) {
        if (in_array($col_name, $column_names)) {
            echo "   ✓ $col_name\n";
        } else {
            echo "   ⚠ Missing column: $col_name - adding...\n";
            
            // Map column types
            switch ($col_name) {
                case 'id':
                    $pdo->exec("ALTER TABLE notifications ADD COLUMN id INT AUTO_INCREMENT PRIMARY KEY FIRST");
                    break;
                case 'user_id':
                    $pdo->exec("ALTER TABLE notifications ADD COLUMN user_id INT NOT NULL");
                    break;
                case 'actor_id':
                    $pdo->exec("ALTER TABLE notifications ADD COLUMN actor_id INT DEFAULT NULL");
                    break;
                case 'type':
                    $pdo->exec("ALTER TABLE notifications ADD COLUMN type VARCHAR(50) NOT NULL");
                    break;
                case 'message':
                    $pdo->exec("ALTER TABLE notifications ADD COLUMN message TEXT");
                    break;
                case 'url':
                    $pdo->exec("ALTER TABLE notifications ADD COLUMN url VARCHAR(255) DEFAULT NULL");
                    break;
                case 'ticket_id':
                    $pdo->exec("ALTER TABLE notifications ADD COLUMN ticket_id INT DEFAULT NULL");
                    break;
                case 'is_read':
                    $pdo->exec("ALTER TABLE notifications ADD COLUMN is_read TINYINT(1) DEFAULT 0");
                    break;
                case 'created_at':
                    $pdo->exec("ALTER TABLE notifications ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP");
                    break;
            }
            
            echo "      ✓ Column added\n";
        }
    }
    
    echo "\n3. Verifying table structure:\n";
    $verify = $pdo->query("DESCRIBE notifications")->fetchAll();
    foreach ($verify as $col) {
        echo "   " . str_pad($col['Field'], 15) . " | " . str_pad($col['Type'], 20) . " | " . (($col['Null'] === 'YES') ? 'NULL' : 'NOT NULL') . "\n";
    }
    
    echo "\n4. Sample data:\n";
    $count = $pdo->query("SELECT COUNT(*) as cnt FROM notifications")->fetch()['cnt'];
    echo "   Total notifications: $count\n";
    
    echo "\n✅ Notifications table is ready!\n";
    echo "\nYou can now use the https://links notification system.\n";
    
} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    exit(1);
}
?>
