<?php
require 'config/functions.php';
$pdo = get_pdo();
$stmt = $pdo->query('SELECT status, created_at FROM tickets');
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo "Total tickets: " . count($rows) . "\n";
foreach($rows as $row) {
    echo "Status: [{$row['status']}], Created At: [{$row['created_at']}]\n";
}
