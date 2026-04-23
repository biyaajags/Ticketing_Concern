<?php
require_once __DIR__ . '/config/functions.php';

echo "Running migrations...\n";

// This will trigger install_theme_table via get_theme_colors
echo "Checking theme_colors table...\n";
$theme = get_theme_colors();
echo "theme_colors table checked.\n";

// This will trigger get_custom_presets migrations
echo "Checking custom_presets table...\n";
$presets = get_custom_presets();
echo "custom_presets table checked (" . count($presets) . " presets found).\n";

// Try to verify columns exist
$pdo = get_pdo();
try {
    $stmt = $pdo->query("DESCRIBE custom_presets");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "Current custom_presets columns: " . implode(', ', $columns) . "\n";
    
    if (in_array('toggle_color', $columns) && in_array('button_color', $columns)) {
        echo "SUCCESS: Missing columns detected and added.\n";
    } else {
        echo "FAILURE: toggle_color or button_color still missing.\n";
    }
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
