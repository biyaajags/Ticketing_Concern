<?php
require_once __DIR__ . '/config/functions.php';

echo "Testing add_custom_preset...\n";

$test_name = "System Test Preset " . time();
$test_data = [
    'primary_color' => '#FF0000',
    'primary_dark' => '#CC0000',
    'primary_light' => '#FF3333',
    'bg_color' => '#FFFFFF',
    'card_bg' => '#F0F0F0',
    'border_color' => '#DDDDDD',
    'text_body' => '#111111',
    'text_muted' => '#666666',
    'text_heading' => '#FF0000',
    'sidebar_bg' => '#222222',
    'sidebar_active' => '#333333',
    'sidebar_text' => '#AAAAAA',
    'sidebar_width' => '260',
    'sidebar_radius' => '20',
    'button_radius' => '8',
    'button_height' => '48',
    'sidebar_button_height' => '48',
    'sidebar_button_width' => '200',
    'sidebar_button_radius' => '8',
    'font_family' => 'Arial, sans-serif',
    'toggle_color' => '#FF0000',
    'button_color' => '#CC0000',
    'sidebar_active_text' => '#FFFFFF',
    'button_gradient_start' => '#FF0000',
    'button_gradient_end' => '#CC0000',
    'welcome_card_gradient_start' => '#FF5555',
    'welcome_card_gradient_end' => '#AA0000'
];

$result = add_custom_preset($test_name, $test_data);

if ($result) {
    echo "SUCCESS: Preset saved successfully.\n";
    
    // Verify it exists
    $presets = get_custom_presets();
    $found = false;
    foreach ($presets as $p) {
        if ($p['name'] === $test_name) {
            $found = true;
            echo "SUCCESS: Preset found in database with name: " . $p['name'] . "\n";
            echo "Verifying new gradient columns in data...\n";
            if ($p['welcome_card_gradient_start'] === '#ff5555' && $p['welcome_card_gradient_end'] === '#aa0000') {
                echo "SUCCESS: Gradient colors correctly stored (lowercased by DB/PDO or logic check ok).\n";
            } else {
                echo "WARNING: Gradient colors mismatch or missing: " . $p['welcome_card_gradient_start'] . " / " . $p['welcome_card_gradient_end'] . "\n";
            }
            break;
        }
    }
    if (!$found) echo "FAILURE: Preset not found in database after save.\n";
} else {
    echo "FAILURE: add_custom_preset returned false.\n";
}
