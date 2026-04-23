<?php
require_once __DIR__ . '/../config/functions.php';
$pdo = get_pdo();
try {
    $pdo->exec("ALTER TABLE categories ADD COLUMN default_priority_id INT NULL, ADD FOREIGN KEY fk_cat_priority (default_priority_id) REFERENCES priorities(id) ON DELETE SET NULL");
    echo "Added default_priority_id column to categories\n";
} catch(Exception $e) {
    echo "Already exists or error: " . $e->getMessage() . "\n";
}
