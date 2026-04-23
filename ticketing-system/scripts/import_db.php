<?php
// Import SQL file using PDO to avoid mysql client issues on Windows.
require_once __DIR__ . '/../config/db.php';

$file = __DIR__ . '/../database/db_init.sql';
if (!file_exists($file)){
    echo "SQL file not found: $file\n";
    exit(1);
}

$sql = file_get_contents($file);
// Remove CRLF issues and comments
$lines = preg_split("/;[\r\n]+/", $sql);
$pdo = get_pdo();
foreach ($lines as $statement){
    $stmt = trim($statement);
    if ($stmt === '') continue;
    // Remove leading comments like -- ...
    $stmt = preg_replace('/^--.*$/m', '', $stmt);
    if (trim($stmt) === '') continue;
    try{
        $pdo->exec($stmt);
        echo "OK: " . substr(trim($stmt),0,60) . "\n";
    }catch(PDOException $e){
        echo "ERROR: " . $e->getMessage() . "\n";
    }
}

echo "Import finished.\n";
