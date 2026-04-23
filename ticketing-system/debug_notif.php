<?php
require 'config/functions.php';
$pdo = get_pdo();
$s = $pdo->query('SELECT SUM(is_read=0) as unread FROM notifications');
echo "Unread: " . $s->fetchColumn() . "\n";
