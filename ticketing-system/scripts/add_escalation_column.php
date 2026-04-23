<?php
require_once __DIR__ . '/../config/functions.php';
$pdo = get_pdo();
try {
    $pdo->exec("ALTER TABLE tickets ADD COLUMN priority_escalated TINYINT(1) DEFAULT 0");
    echo "Added priority_escalated column\n";
} catch(Exception $e) {
    echo "Already exists or error: " . $e->getMessage() . "\n";
}
