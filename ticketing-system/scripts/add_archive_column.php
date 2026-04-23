<?php
require_once __DIR__ . '/../config/functions.php';

$pdo = get_pdo();

$tables = ['tickets', 'users', 'categories', 'departments', 'priorities'];

foreach ($tables as $table) {
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM `$table` LIKE 'is_archived'");
        if (!$stmt->fetch()) {
            $pdo->exec("ALTER TABLE `$table` ADD COLUMN `is_archived` TINYINT(1) DEFAULT 0");
            echo "Added is_archived to $table\n";
        } else {
            echo "is_archived already exists in $table\n";
        }
    } catch (Exception $e) {
        echo "Error updating $table: " . $e->getMessage() . "\n";
    }
}
