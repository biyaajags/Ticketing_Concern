<?php
// if accessed directly via public URL redirect to friendly wrapper
if (basename($_SERVER['PHP_SELF']) === 'admin_config.php') {
    $qs = $_SERVER['QUERY_STRING'];
    header('Location: admin_settings.php' . ($qs ? '?' . $qs : ''));
    exit;
}

require_once __DIR__ . '/../config/functions.php';
require_login();
require_role('admin');

$pdo = get_pdo();
$msg = '';
$err = '';

$current = current_user();
$profile_error = '';
$profile_success = '';

// Handle current admin account updates and password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_account'])) {
    $new_name = trim($_POST['name'] ?? '');
    $new_email = trim($_POST['email'] ?? '');
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if ($new_name === '') {
        $profile_error = 'Name cannot be empty.';
    } elseif ($new_email === '' || !filter_var($new_email, FILTER_VALIDATE_EMAIL)) {
        $profile_error = 'Please provide a valid email address.';
    } else {
        // ensure email uniqueness
        $dup = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id != ?');
        $dup->execute([$new_email, $current['id']]);
        if ($dup->fetch()) {
            $profile_error = 'Email is already used by another account.';
        }
    }

    if ($profile_error === '' && $new_password !== '') {
        if (strlen($new_password) < 6) {
            $profile_error = 'New password must be at least 6 characters.';
        } elseif ($new_password !== $confirm_password) {
            $profile_error = 'New password and confirmation do not match.';
        } else {
            $passRow = $pdo->prepare('SELECT password FROM users WHERE id = ?');
            $passRow->execute([$current['id']]);
            $passData = $passRow->fetch();
            if (!isset($passData['password']) || !password_verify($current_password, $passData['password'])) {
                $profile_error = 'Current password is incorrect.';
            }
        }
    }

    if ($profile_error === '') {
        $updateSql = 'UPDATE users SET name = ?, email = ?' . ($new_password !== '' ? ', password = ?' : '') . ' WHERE id = ?';
        $stmt = $pdo->prepare($updateSql);
        if ($new_password !== '') {
            $hash = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt->execute([$new_name, $new_email, $hash, $current['id']]);
        } else {
            $stmt->execute([$new_name, $new_email, $current['id']]);
        }

        $profile_success = 'Account details updated successfully.';
        header('Location: admin_settings.php?msg=Account+updated#account');
        exit;
    }
}

// prepare paths for icon upload
$uploadDir = __DIR__ . '/../public/uploads/';
$logoFilename = 'logo.png';
$logoFullPath = $uploadDir . $logoFilename;
$logoWebPath = '../public/uploads/' . $logoFilename;

$tabIconFilename = 'tab_icon.png';
$tabIconFullPath = $uploadDir . $tabIconFilename;
$tabIconWebPath = '../public/uploads/' . $tabIconFilename;

// Handle icon removal
if (isset($_GET['remove_icon'])) {
    if (file_exists($logoFullPath)) {
        unlink($logoFullPath);
        header("Location: admin_settings.php?msg=Icon removed");
        exit;
    }
}

// Handle tab icon removal
if (isset($_GET['remove_tab_icon'])) {
    if (file_exists($tabIconFullPath)) {
        unlink($tabIconFullPath);
        header("Location: admin_settings.php?msg=Tab icon removed");
        exit;
    }
}

// Handle icon upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_icon'])) {
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    if (!empty($_FILES['sidebar_icon']['name'])) {
        $file = $_FILES['sidebar_icon'];
        $allowed = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/svg+xml', 'image/webp'];
        if ($file['size'] > 5 * 1024 * 1024) {
            $err = 'Icon must be smaller than 5MB.';
        } elseif (!in_array(mime_content_type($file['tmp_name']), $allowed)) {
            $err = 'Unsupported file type. Use JPG, PNG, GIF, SVG or WEBP.';
        } else {
            if (move_uploaded_file($file['tmp_name'], $logoFullPath)) {
                $msg = 'Icon uploaded successfully';
                header("Location: admin_settings.php?msg=" . urlencode($msg));
                exit;
            } else {
                $err = 'Failed to move uploaded file.';
            }
        }
    } else {
        $err = 'No file selected.';
    }
}

// Handle tab icon upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_tab_icon'])) {
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    if (!empty($_FILES['tab_icon']['name'])) {
        $file = $_FILES['tab_icon'];
        $allowed = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/svg+xml', 'image/webp'];
        if ($file['size'] > 5 * 1024 * 1024) {
            $err = 'Tab icon must be smaller than 5MB.';
        } elseif (!in_array(mime_content_type($file['tmp_name']), $allowed)) {
            $err = 'Unsupported file type. Use JPG, PNG, GIF, SVG or WEBP.';
        } else {
            if (move_uploaded_file($file['tmp_name'], $tabIconFullPath)) {
                $msg = 'Tab icon uploaded successfully';
                header("Location: admin_settings.php?msg=" . urlencode($msg));
                exit;
            } else {
                $err = 'Failed to move uploaded file.';
            }
        }
    } else {
        $err = 'No file selected for tab icon.';
    }
}

// Handle theme color update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_theme'])) {
    $data = [
        'primary_color' => $_POST['primary_color'] ?? '#F58220',
        'primary_dark' => $_POST['primary_dark'] ?? '#0072CE',
        'primary_light' => $_POST['primary_light'] ?? '#00A99D',
        'bg_color' => $_POST['bg_color'] ?? '#F5F0EB',
        'card_bg' => $_POST['card_bg'] ?? '#FFFFFF',
        'border_color' => $_POST['border_color'] ?? '#E0D8D0',
        'text_body' => $_POST['text_body'] ?? '#2D2D2D',
        'text_muted' => $_POST['text_muted'] ?? '#888888',
        'text_heading' => $_POST['text_heading'] ?? '#F58220',
        'sidebar_bg' => $_POST['sidebar_bg'] ?? '#1A1A1A',
        'sidebar_active' => $_POST['sidebar_active'] ?? '#1A1A1A',
        'sidebar_text' => $_POST['sidebar_text'] ?? '#888888',
        'sidebar_width' => $_POST['sidebar_width'] ?? '260',
        'sidebar_radius' => $_POST['sidebar_radius'] ?? '20',
        'button_radius' => $_POST['button_radius'] ?? '8',
        'button_height' => $_POST['button_height'] ?? '48',
        'sidebar_button_height' => $_POST['sidebar_button_height'] ?? '48',
        'sidebar_button_width' => $_POST['sidebar_button_width'] ?? '200',
        'sidebar_button_radius' => $_POST['sidebar_button_radius'] ?? '8',
        'font_family' => $_POST['font_family'] ?? 'Inter, system-ui, sans-serif',
        'toggle_color' => $_POST['toggle_color'] ?? '#F58220',
        'button_color' => $_POST['button_color'] ?? '#0072CE',
        'sidebar_active_text' => $_POST['sidebar_active_text'] ?? '#ffffff',
        'button_gradient_start' => $_POST['button_gradient_start'] ?? '#F58220',
        'button_gradient_end' => $_POST['button_gradient_end'] ?? '#E87722',
        'welcome_card_gradient_start' => $_POST['welcome_card_gradient_start'] ?? '#1d4ed8',
        'welcome_card_gradient_end' => $_POST['welcome_card_gradient_end'] ?? '#2563eb'
    ];

    $colorPattern = '/^#[0-9a-fA-F]{6}$/';
    $numericPattern = '/^[0-9]+$/';
    $valid = true;
    foreach ($data as $key => $val) {
        if ($key === 'font_family') {
            continue;
        }
        if (in_array($key, ['sidebar_width', 'sidebar_radius', 'button_radius', 'button_height', 'sidebar_button_height', 'sidebar_button_width', 'sidebar_button_radius'])) {
            if (!preg_match($numericPattern, $val)) {
                $valid = false;
                break;
            }
        } else {
            if (!preg_match($colorPattern, $val)) {
                $valid = false;
                break;
            }
        }
    }

    if ($valid) {
        set_theme_colors($data);
        header("Location: admin_settings.php?msg=Theme updated#theme");
        exit;
    } else {
        $err = 'Invalid color values. Must be hex like #RRGGBB.';
    }
}

// Handle save as preset
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_preset'])) {
    $name = $_POST['preset_name'] ?? 'Custom Theme';
    $data = [
        'primary_color' => $_POST['primary_color'] ?? '#E87722',
        'primary_dark' => $_POST['primary_dark'] ?? '#C9631A',
        'primary_light' => $_POST['primary_light'] ?? '#F4A55A',
        'bg_color' => $_POST['bg_color'] ?? '#F5F0EB',
        'card_bg' => $_POST['card_bg'] ?? '#FFFFFF',
        'border_color' => $_POST['border_color'] ?? '#E0D8D0',
        'text_body' => $_POST['text_body'] ?? '#2D2D2D',
        'text_muted' => $_POST['text_muted'] ?? '#888888',
        'text_heading' => $_POST['text_heading'] ?? '#E87722',
        'sidebar_bg' => $_POST['sidebar_bg'] ?? '#1A1A1A',
        'sidebar_active' => $_POST['sidebar_active'] ?? '#1A1A1A',
        'sidebar_text' => $_POST['sidebar_text'] ?? '#888888',
        'sidebar_width' => $_POST['sidebar_width'] ?? '260',
        'sidebar_radius' => $_POST['sidebar_radius'] ?? '20',
        'button_radius' => $_POST['button_radius'] ?? '8',
        'button_height' => $_POST['button_height'] ?? '48',
        'sidebar_button_height' => $_POST['sidebar_button_height'] ?? '48',
        'sidebar_button_width' => $_POST['sidebar_button_width'] ?? '200',
        'sidebar_button_radius' => $_POST['sidebar_button_radius'] ?? '8',
        'font_family' => $_POST['font_family'] ?? 'Inter, system-ui, sans-serif',
        'toggle_color' => $_POST['toggle_color'] ?? '#E87722',
        'button_color' => $_POST['button_color'] ?? '#C9631A',
        'sidebar_active_text' => $_POST['sidebar_active_text'] ?? '#ffffff',
        'button_gradient_start' => $_POST['button_gradient_start'] ?? '#F58220',
        'button_gradient_end' => $_POST['button_gradient_end'] ?? '#E87722',
        'welcome_card_gradient_start' => $_POST['welcome_card_gradient_start'] ?? '#1d4ed8',
        'welcome_card_gradient_end' => $_POST['welcome_card_gradient_end'] ?? '#2563eb'
    ];

    $colorPattern = '/^#[0-9a-fA-F]{6}$/';
    $numericPattern = '/^[0-9]+$/';
    $valid = true;
    foreach ($data as $key => $val) {
        if ($key === 'font_family') {
            continue;
        }
        if (in_array($key, ['sidebar_width', 'sidebar_radius', 'button_radius', 'button_height', 'sidebar_button_height', 'sidebar_button_width', 'sidebar_button_radius'])) {
            if (!preg_match($numericPattern, $val)) {
                $valid = false;
                break;
            }
        } else {
            if (!preg_match($colorPattern, $val)) {
                $valid = false;
                break;
            }
        }
    }

    if ($valid) {
        add_custom_preset($name, $data);
        header("Location: admin_settings.php?msg=Preset saved#theme");
        exit;
    }
}

// Handle delete preset
if (isset($_GET['del_preset'])) {
    delete_custom_preset((int) $_GET['del_preset']);
    header("Location: admin_settings.php?msg=Preset deleted");
    exit;
}

// load current theme colors for form defaults
$theme = get_theme_colors();
$custom_presets = get_custom_presets();

?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configuration - Admin Panel</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&family=Roboto:wght@400;700&family=Open+Sans:wght@400;600;700&family=Montserrat:wght@400;600;700&family=Playfair+Display:wght@400;700&family=Dancing+Script&family=Pacifico&family=Rubik:wght@400;500;600&family=Orbitron:wght@400;700&family=Special+Elite&family=Fredoka+One&family=Quicksand:wght@400;600&family=Caveat&family=Bebas+Neue&family=Amatic+SC&family=Plus+Jakarta+Sans:wght@400;600;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="styles.css">
    <style>
        .card {
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .card:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.08);
        }

        /* Custom scrollbar for lists */
        div::-webkit-scrollbar {
            width: 6px;
        }

        div::-webkit-scrollbar-track {
            background: #f1f5f9;
            border-radius: 10px;
        }

        div::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 10px;
        }

        div::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }

        /* Animation for alerts */
        @keyframes slideIn {
            from {
                transform: translateY(-10px);
                opacity: 0;
            }

            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .alert {
            animation: slideIn 0.3s ease-out;
        }

        /* File input hover effect */
        #logoInput:hover+#dropzone {
            border-color: #00A99D !important;
            background: #f0fdfa !important;
        }

        .settings-section {
            display: none;
        }

        .settings-section.active {
            display: block !important;
            animation: fadeIn 0.3s ease-in-out;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(5px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .tab-link.active {
            background: #f1f5f9;
            border-left: 4px solid var(--primary-color);
            color: var(--primary-color) !important;
            padding-left: 11px !important;
            /* adjust for border */
            font-weight: 700 !important;
        }

        .tab-link:hover:not(.active) {
            background: #f8fafc;
            color: var(--primary-light) !important;
        }

        .preset-chip {
            transition: all 0.2s ease;
        }

        .preset-chip:hover {
            transform: scale(1.15);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15) !important;
            z-index: 1;
        }

        .preset-chip:active {
            transform: scale(0.95);
        }

        /* Modal Enhanced Styles */
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(15, 23, 42, 0.4);
            backdrop-filter: blur(8px);
            z-index: 2000;
            justify-content: center;
            align-items: center;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .modal-overlay.active {
            display: flex;
            opacity: 1;
        }

        .modal-container {
            background: #fff;
            padding: 32px;
            border-radius: 20px;
            width: 100%;
            max-width: 420px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.15);
            transform: scale(0.9);
            transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .modal-overlay.active .modal-container {
            transform: scale(1);
        }

        #presetNameInput:focus {
            border-color: var(--primary-color) !important;
            box-shadow: 0 0 0 4px rgba(0, 169, 157, 0.1) !important;
            outline: none;
        }

        /* New Preset Card Styles */
        .theme-preset-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 16px;
        }

        .theme-preset-card {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 18px;
            cursor: pointer;
            transition: all 0.25s ease;
            overflow: hidden;
            width: 100%;
            min-height: 220px;
            display: flex;
            flex-direction: column;
        }

        .theme-preset-card:hover {
            border-color: var(--button-color, #E87722);
            transform: translateY(-2px);
            box-shadow: 0 12px 28px rgba(15, 23, 42, 0.08);
        }

        .theme-preset-card.active {
            border-color: var(--button-color, #E87722);
            box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.18);
        }

        .theme-visual-preview {
            min-height: 80px;
            display: flex;
            align-items: center;
            padding: 14px;
            gap: 10px;
            background: #f8fafc;
        }

        .preview-sidebar {
            width: 22px;
            height: 100%;
            border-radius: 10px;
        }

        .preset-section-title {
            grid-column: 1 / -1;
            font-size: 11px;
            font-weight: 800;
            color: #94a3b8;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin: 20px 0 8px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .preset-section-title::after {
            content: '';
            flex: 1;
            height: 1px;
            background: #f1f5f9;
        }

        .btn-secondary.hover-lift {
            transition: all 0.2s ease;
        }

        .btn-secondary.hover-lift:hover {
            transform: translateY(-2px);
            background: #e2e8f0;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
        }

        .preview-content {
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            gap: 8px;
        }

        .preview-header {
            height: 10px;
            border-radius: 999px;
            width: 70%;
        }

        .preview-line {
            height: 6px;
            border-radius: 999px;
            width: 100%;
            opacity: 0.45;
        }

        .theme-info {
            padding: 16px;
            text-align: left;
            border-top: 1px solid #f1f5f9;
            background: transparent;
        }

        .theme-name {
            font-size: 14px;
            font-weight: 700;
            color: #1f2937;
            line-height: 1.2;
        }

        .theme-card-meta {
            margin-top: 6px;
            font-size: 12px;
            color: #64748b;
        }

        .color-group-card {
            background: #fff;
            border: 1px solid #eef2f6;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
        }

        .color-group-title {
            font-size: 11px;
            font-weight: 700;
            color: #94a3b8;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 15px;
            display: block;
        }

        .color-input-row {
            display: grid;
            grid-template-columns: 1fr auto;
            align-items: center;
            gap: 15px;
            margin-bottom: 12px;
        }

        .color-input-row:last-child {
            margin-bottom: 0;
        }

        .color-label {
            font-size: 13px;
            font-weight: 500;
            color: #475569;
        }

        .color-picker-wrapper {
            display: flex;
            align-items: center;
            gap: 10px;
            background: #f8fafc;
            padding: 4px 8px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
        }

        .color-hex-text {
            font-family: monospace;
            font-size: 12px;
            color: #64748b;
            width: 60px;
        }

        input[type="color"] {
            -webkit-appearance: none;
            border: none;
            width: 24px;
            height: 24px;
            border-radius: 4px;
            cursor: pointer;
            background: none;
        }

        input[type="color"]::-webkit-color-swatch-wrapper {
            padding: 0;
        }

        input[type="color"]::-webkit-color-swatch {
            border: 1px solid #e2e8f0;
            border-radius: 4px;
        }

        /* Live Preview Styles */
        .live-preview-container {
            position: sticky;
            top: 20px;
            background: #fff;
            border: 1px solid #eef2f6;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.05);
            min-height: 420px;
        }

        .preview-window-header {
            background: #f8fafc;
            padding: 10px 15px;
            border-bottom: 1px solid #f1f5f9;
            display: flex;
            gap: 6px;
        }

        .dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
        }

        /* Matching the actual admin system layout */
        .live-preview-app {
            display: grid;
            grid-template-columns: 150px 1fr;
            grid-template-rows: 44px 1fr;
            height: 350px;
            font-family: var(--font-family, 'Inter', system-ui, sans-serif);
        }

        .live-preview-sidebar {
            grid-row: 1 / span 2;
            grid-column: 1;
            background: var(--sidebar-bg);
            color: var(--sidebar-text);
            padding: 10px 6px;
            display: flex;
            flex-direction: column;
            gap: 8px;
            font-size: 10px;
            border-right: 1px solid var(--border-color);
            border-radius: 0 16px 16px 0;
            min-width: 150px;
            max-width: 150px;
            transition: all 0.2s;
        }

        .live-preview-sidebar .nav-item {
            display: flex;
            align-items: center;
            justify-content: center;
            height: var(--sidebar-button-height, 34px);
            width: calc(100% - 12px);
            margin: 4px 6px;
            border-radius: var(--sidebar-button-radius, 12px);
            background: var(--primary-color);
            color: #fff;
            opacity: 0.9;
            transition: all 0.2s;
        }

        .live-preview-sidebar .nav-item.active {
            background: var(--sidebar-active);
            color: #fff;
            border-left: 3px solid var(--primary-color);
            border-radius: var(--sidebar-button-radius, 8px);
            opacity: 1;
        }

        .live-preview-header {
            grid-column: 2;
            grid-row: 1;
            background: var(--card-bg);
            border-bottom: 1px solid var(--border-color);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 15px;
            color: var(--text-body);
        }

        .live-preview-header-logo {
            font-size: 11px;
            font-weight: 700;
            color: var(--primary-color);
            letter-spacing: 0.02em;
        }

        .live-preview-body {
            grid-column: 2;
            grid-row: 2;
            background: var(--bg-color);
            padding: 16px;
            overflow: auto;
        }

        .live-preview-card {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 10px;
            padding: 10px;
            color: var(--text-body);
        }

        .live-preview-card h3 {
            margin: 0 0 8px 0;
            font-size: 12px;
            color: var(--text-heading);
        }

        .live-preview-card p {
            margin: 0;
            color: var(--text-muted);
            font-size: 11px;
        }

        .live-preview-body .btn-primary,
        .live-preview-body .btn-secondary {
            min-width: 100px;
            max-width: 130px;
            width: auto;
            padding: 10px 16px;
            font-size: 12px;
        }

        .live-preview-body>div {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: center;
        }

        .font-picker-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
            margin-top: 10px;
        }

        .font-card {
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            gap: 6px;
            min-height: 72px;
            padding: 14px 16px;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
            color: #0f172a;
            cursor: pointer;
            transition: all 0.16s ease;
            text-align: center;
        }

        .font-card strong {
            display: block;
            font-size: 14px;
            line-height: 1.2;
        }

        .font-card span {
            display: block;
            font-size: 12px;
            color: #64748b;
        }

        .font-card.selected {
            border-color: var(--button-color);
            background: rgba(59, 130, 246, 0.12);
        }

        .font-card:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 18px rgba(15, 23, 42, 0.06);
        }

        .font-card[data-font="Inter, system-ui, sans-serif"] {
            font-family: Inter, system-ui, sans-serif !important;
        }

        .font-card[data-font="'Roboto', sans-serif"] {
            font-family: 'Roboto', sans-serif !important;
        }

        .font-card[data-font="'Open Sans', sans-serif"] {
            font-family: 'Open Sans', sans-serif !important;
        }

        .font-card[data-font="'Montserrat', sans-serif"] {
            font-family: 'Montserrat', sans-serif !important;
        }

        .font-card[data-font="'Playfair Display', serif"] {
            font-family: 'Playfair Display', serif !important;
        }

        .font-card[data-font="'Dancing Script', cursive"] {
            font-family: 'Dancing Script', cursive !important;
        }

        .font-card[data-font="'Pacifico', cursive"] {
            font-family: 'Pacifico', cursive !important;
        }

        .font-card[data-font="'Rubik', sans-serif"] {
            font-family: 'Rubik', sans-serif !important;
        }

        .font-card[data-font="'Orbitron', sans-serif"] {
            font-family: 'Orbitron', sans-serif !important;
        }

        .font-card[data-font="'Special Elite', cursive"] {
            font-family: 'Special Elite', cursive !important;
        }

        .font-card[data-font="'Fredoka One', cursive"] {
            font-family: 'Fredoka One', cursive !important;
        }

        .font-card[data-font="'Quicksand', sans-serif"] {
            font-family: 'Quicksand', sans-serif !important;
        }

        .font-card[data-font="'Caveat', cursive"] {
            font-family: 'Caveat', cursive !important;
        }

        .font-card[data-font="'Bebas Neue', cursive"] {
            font-family: 'Bebas Neue', cursive !important;
        }

        .font-card[data-font="'Amatic SC', cursive"] {
            font-family: 'Amatic SC', cursive !important;
        }

        .range-control {
            display: grid;
            gap: 10px;
            margin-bottom: 18px;
        }

        .customization-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px;
        }

        .range-control label {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 13px;
            color: #475569;
            font-weight: 600;
        }

        .range-control input[type="range"] {
            width: 100%;
            accent-color: #3B82F6;
        }

        .range-value {
            font-size: 13px;
            color: #0F172A;
        }
    </style>
</head>

<body class="dashboard-body">
    <?php include 'header.php'; ?>
    <div class="dashboard-layout">
        <?php
        $u = current_user();
        if ($u && $u['role'] === 'superadmin')
            include 'superadmin_sidebar.php';
        else
            include 'admin_sidebar.php';
        ?>

        <main class="main-content">
            <header class="content-header">
                <h1 class="content-title">System Settings</h1>
            </header>

            <?php if ($msg || isset($_GET['msg'])): ?>
                <div class="alert alert-success"
                    style="padding:15px; background:#dcfce7; color:#166534; margin-bottom:20px; border-radius:6px;">
                    <?= htmlspecialchars($msg ?: $_GET['msg']) ?>
                </div>
            <?php endif; ?>

            <div style="display: flex; gap: 30px; align-items: flex-start;">
                <!-- Settings Navigation Sidebar -->
                <div
                    style="width: 240px; flex-shrink: 0; background: #fff; border-radius: 12px; border: 1px solid #eef2f6; overflow: hidden; box-shadow: 0 4px 6px rgba(0,0,0,0.02);">
                    <div
                        style="padding: 15px 20px; background: #f8fafc; border-bottom: 1px solid #f1f5f9; font-size: 12px; font-weight: 700; color: #64748b; letter-spacing: 0.05em;">
                        CONFIGURATION SECTIONS</div>
                    <ul id="settings-tabs" style="list-style: none; padding: 10px; margin: 0;">
                        <li>
                            <a href="#account" class="tab-link active" onclick="switchTab(event, 'account')"
                                style="display: flex; align-items: center; gap: 12px; padding: 12px 15px; border-radius: 8px; text-decoration: none; color: var(--text-body); font-size: 14px; font-weight: 500; transition: all 0.2s;">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                    <circle cx="12" cy="7" r="4"></circle>
                                </svg>
                                Account & Security
                            </a>
                        </li>
                        <li>
                            <a href="#icon" class="tab-link" onclick="switchTab(event, 'icon')"
                                style="display: flex; align-items: center; gap: 12px; padding: 12px 15px; border-radius: 8px; text-decoration: none; color: var(--text-body); font-size: 14px; font-weight: 500; transition: all 0.2s;">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                                    <circle cx="8.5" cy="8.5" r="1.5"></circle>
                                    <polyline points="21 15 16 10 5 21"></polyline>
                                </svg>
                                Icon Management
                            </a>
                        </li>
                        <li>
                            <a href="#theme" class="tab-link" onclick="switchTab(event, 'theme')"
                                style="display: flex; align-items: center; gap: 12px; padding: 12px 15px; border-radius: 8px; text-decoration: none; color: var(--text-body); font-size: 14px; font-weight: 500; transition: all 0.2s;">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="12" cy="12" r="10"></circle>
                                    <path d="M12 2v20"></path>
                                    <path d="M12 12l8.5 8.5"></path>
                                    <path d="M12 12l-8.5 8.5"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                                Themes
                            </a>
                        </li>
                        <li>
                            <a href="#customization" class="tab-link" onclick="switchTab(event, 'customization')"
                                style="display: flex; align-items: center; gap: 12px; padding: 12px 15px; border-radius: 8px; text-decoration: none; color: var(--text-body); font-size: 14px; font-weight: 500; transition: all 0.2s;">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path
                                        d="M20 10h-3.17a6.002 6.002 0 0 0-1.32-3.17L16 5l-2-2-1.83 1.83A6.002 6.002 0 0 0 9 3.17V0H7v3.17a6.002 6.002 0 0 0-3.17 1.32L1 4l2 2 1.83-1.83A6.002 6.002 0 0 0 3.17 9H0v2h3.17a6.002 6.002 0 0 0 1.32 3.17L4 19l2 2 1.83-1.83A6.002 6.002 0 0 0 9 20.83V24h2v-3.17a6.002 6.002 0 0 0 3.17-1.32L16 19l2-2-1.83-1.83A6.002 6.002 0 0 0 20.83 13H24v-2h-3.17A6.002 6.002 0 0 0 20 10z">
                                    </path>
                                </svg>
                                Customization
                            </a>
                        </li>
                    </ul>
                </div>

                <!-- Settings Content Area -->
                <div style="flex-grow: 1;">
                    <!-- Account management section -->
                    <div id="account" class="settings-section active">
                        <div class="card" style="margin-bottom: 24px; border: 1px solid #eef2f6;">
                            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 20px;">
                                <div style="background: rgba(0, 169, 157, 0.1); padding: 8px; border-radius: 8px;">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#00A99D"
                                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                        <circle cx="12" cy="7" r="4"></circle>
                                    </svg>
                                </div>
                                <h2 class="content-title" style="font-size: 18px; margin: 0;">Account & Security</h2>
                            </div>

                            <?php if ($profile_error): ?>
                                <div class="alert alert-error"
                                    style="padding: 12px 16px; background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; margin-bottom: 20px; border-radius: 8px; font-size: 14px;">
                                    <?= htmlspecialchars($profile_error) ?>
                                </div>
                            <?php elseif ($profile_success || isset($_GET['msg']) && $_GET['msg'] === 'Account updated'): ?>
                                <div class="alert alert-success"
                                    style="padding: 12px 16px; background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; margin-bottom: 20px; border-radius: 8px; font-size: 14px;">
                                    <?= htmlspecialchars($profile_success ?: 'Account details updated successfully.') ?>
                                </div>
                            <?php endif; ?>

                            <form method="POST" style="display: grid; gap: 18px;">
                                <input type="hidden" name="update_account" value="1" />
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                                    <div>
                                        <label
                                            style="display: block; font-size: 12px; font-weight: 700; color: #475569; text-transform: uppercase; margin-bottom: 8px;">Full
                                            Name</label>
                                        <input type="text" name="name" class="form-control"
                                            value="<?= htmlspecialchars($current['name']) ?>" required>
                                    </div>
                                    <div>
                                        <label
                                            style="display: block; font-size: 12px; font-weight: 700; color: #475569; text-transform: uppercase; margin-bottom: 8px;">Email</label>
                                        <input type="email" name="email" class="form-control"
                                            value="<?= htmlspecialchars($current['email']) ?>" required>
                                    </div>
                                </div>

                                <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 15px;">
                                    <div>
                                        <label
                                            style="display: block; font-size: 12px; font-weight: 700; color: #475569; text-transform: uppercase; margin-bottom: 8px;">Current
                                            Password</label>
                                        <input type="password" name="current_password" class="form-control"
                                            placeholder="Current password" autocomplete="current-password">
                                    </div>
                                    <div>
                                        <label
                                            style="display: block; font-size: 12px; font-weight: 700; color: #475569; text-transform: uppercase; margin-bottom: 8px;">New
                                            Password</label>
                                        <input type="password" name="new_password" class="form-control"
                                            placeholder="New password" autocomplete="new-password">
                                    </div>
                                    <div>
                                        <label
                                            style="display: block; font-size: 12px; font-weight: 700; color: #475569; text-transform: uppercase; margin-bottom: 8px;">Confirm
                                            Password</label>
                                        <input type="password" name="confirm_password" class="form-control"
                                            placeholder="Confirm new password" autocomplete="new-password">
                                    </div>
                                </div>

                                <button type="submit" class="btn-primary"
                                    style="padding: 12px 30px; width: fit-content;">Save Account Settings</button>
                                <small style="color: #64748b;">Leave password fields empty to keep existing password
                                    unchanged.</small>
                            </form>
                        </div>
                    </div>

                    <!-- Icon management section -->
                    <div id="icon" class="settings-section">
                        <div class="card" style="margin-bottom: 24px; border: 1px solid #eef2f6;">
                            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 20px;">
                                <div style="background: rgba(0, 169, 157, 0.1); padding: 8px; border-radius: 8px;">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#00A99D"
                                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                                        <circle cx="8.5" cy="8.5" r="1.5"></circle>
                                        <polyline points="21 15 16 10 5 21"></polyline>
                                    </svg>
                                </div>
                                <h2 class="content-title" style="font-size: 18px; margin: 0;">Icon Management</h2>
                            </div>

                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px; align-items: start;">
                                <!-- Current Icon Display -->
                                <div
                                    style="background: #f8fafc; padding: 20px; border-radius: 12px; border: 1px dashed #cbd5e1;">
                                    <p
                                        style="margin: 0 0 15px 0; font-size: 13px; font-weight: 600; color: #475569; display: flex; align-items: center; gap: 6px;">
                                        Current Logo
                                        <?php
                                        require_once __DIR__ . '/../config/functions.php';
                                        $logoUrl = get_logo_url();
                                        $tabIconUrl = get_tab_icon_url();
                                        if ($logoUrl):
                                            ?>
                                            <span
                                                style="background: #dcfce7; color: #166534; font-size: 10px; padding: 2px 8px; border-radius: 10px; font-weight: 700;">LIVE</span>
                                        <?php endif; ?>
                                    </p>

                                    <div style="display: flex; flex-direction: column; align-items: center; gap: 20px;">
                                        <?php if ($logoUrl): ?>
                                            <div
                                                style="background: #ffffff; padding: 15px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); width: 100%; display: flex; justify-content: center; align-items: center; min-height: 140px;">
                                                <img id="logoPreview" src="<?= htmlspecialchars($logoUrl) ?>"
                                                    alt="Current icon"
                                                    style="max-height: 100px; max-width: 100%; object-fit: contain;">
                                            </div>
                                            <a href="admin_settings.php?remove_icon=1"
                                                style="display: flex; align-items: center; gap: 6px; color: #ef4444; font-size: 13px; font-weight: 600; text-decoration: none; padding: 8px 16px; border: 1px solid #fee2e2; border-radius: 6px; background: #fff; transition: all 0.2s;"
                                                onmouseover="this.style.background='#fef2f2'"
                                                onmouseout="this.style.background='#fff'">
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none"
                                                    stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                                    stroke-linejoin="round">
                                                    <polyline points="3 6 5 6 21 6"></polyline>
                                                    <path
                                                        d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2">
                                                    </path>
                                                </svg>
                                                Remove Icon
                                            </a>
                                        <?php else: ?>
                                            <div
                                                style="background: #ffffff; padding: 40px; border-radius: 8px; width: 100%; text-align: center; color: #94a3b8; font-size: 14px;">
                                                No icon uploaded yet.
                                            </div>
                                        <?php endif; ?>

                                        <p
                                            style="margin: 0 0 15px 0; font-size: 13px; font-weight: 600; color: #475569; display: flex; align-items: center; gap: 6px;">
                                            Current Tab Icon
                                            <?php if ($tabIconUrl): ?>
                                                <span
                                                    style="background: #dcfce7; color: #166534; font-size: 10px; padding: 2px 8px; border-radius: 10px; font-weight: 700;">LIVE</span>
                                            <?php endif; ?>
                                        </p>
                                        <div
                                            style="display: flex; flex-direction: column; align-items: center; gap: 20px;">
                                            <?php if ($tabIconUrl): ?>
                                                <div
                                                    style="background: #ffffff; padding: 15px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); width: 100%; display: flex; justify-content: center; align-items: center; min-height: 140px;">
                                                    <img id="tabIconPreview" src="<?= htmlspecialchars($tabIconUrl) ?>"
                                                        alt="Current tab icon"
                                                        style="max-height: 80px; max-width: 100%; object-fit: contain;">
                                                </div>
                                                <a href="admin_settings.php?remove_tab_icon=1"
                                                    style="display: flex; align-items: center; gap: 6px; color: #ef4444; font-size: 13px; font-weight: 600; text-decoration: none; padding: 8px 16px; border: 1px solid #fee2e2; border-radius: 6px; background: #fff; transition: all 0.2s;"
                                                    onmouseover="this.style.background='#fef2f2'"
                                                    onmouseout="this.style.background='#fff'">
                                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none"
                                                        stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                                        stroke-linejoin="round">
                                                        <polyline points="3 6 5 6 21 6"></polyline>
                                                        <path
                                                            d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2">
                                                        </path>
                                                    </svg>
                                                    Remove Tab Icon
                                                </a>
                                            <?php else: ?>
                                                <div
                                                    style="background: #ffffff; padding: 40px; border-radius: 8px; width: 100%; text-align: center; color: #94a3b8; font-size: 14px;">
                                                    No tab icon uploaded yet.
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>

                                <!-- Upload Form -->
                                <div>
                                    <p style="margin: 0 0 15px 0; font-size: 13px; font-weight: 600; color: #475569;">
                                        Upload New Icon</p>
                                    <form method="POST" enctype="multipart/form-data"
                                        style="display: flex; flex-direction: column; gap: 15px;">
                                        <div style="position: relative; width: 100%;">
                                            <input type="file" id="logoInput" name="sidebar_icon"
                                                accept=".png,.jpg,.jpeg,.gif,.svg,.webp" required
                                                style="position: absolute; width: 100%; height: 100%; opacity: 0; cursor: pointer; z-index: 2;">
                                            <div style="border: 2px dashed #e2e8f0; border-radius: 8px; padding: 30px 20px; text-align: center; background: #fff; transition: all 0.2s;"
                                                id="dropzone">
                                                <svg width="32" height="32" viewBox="0 0 24 24" fill="none"
                                                    stroke="#64748b" stroke-width="2" stroke-linecap="round"
                                                    stroke-linejoin="round" style="margin-bottom: 10px;">
                                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                                    <polyline points="17 8 12 3 7 8"></polyline>
                                                    <line x1="12" y1="3" x2="12" y2="15"></line>
                                                </svg>
                                                <p
                                                    style="margin: 0; font-size: 14px; color: #1e293b; font-weight: 500;">
                                                    Click to upload or drag and drop</p>
                                                <p style="margin: 5px 0 0 0; font-size: 12px; color: #64748b;">PNG, JPG,
                                                    SVG up to 5MB</p>
                                            </div>
                                        </div>

                                        <div id="previewContainer"
                                            style="display:none; border: 1px solid #bae6fd; border-radius: 8px; padding: 12px; background: #f0f9ff;">
                                            <div
                                                style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 8px;">
                                                <span style="font-size: 12px; font-weight: 600; color: #0369a1;">File
                                                    Preview:</span>
                                                <span id="fileNameDisplay"
                                                    style="font-size: 11px; color: #0c4a6e; opacity: 0.7;"></span>
                                            </div>
                                            <div
                                                style="background: white; padding: 10px; border-radius: 4px; display: flex; justify-content: center;">
                                                <img id="uploadPreview"
                                                    style="max-height: 80px; max-width: 100%; object-fit: contain;">
                                            </div>
                                        </div>

                                        <button type="submit" name="upload_icon" class="btn-primary"
                                            style="margin-top: 5px;">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none"
                                                stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                                stroke-linejoin="round">
                                                <polyline points="16 16 12 12 8 16"></polyline>
                                                <line x1="12" y1="12" x2="12" y2="21"></line>
                                                <path d="M20.39 18.39A5 5 0 0 0 18 9h-1.26A8 8 0 1 0 3 16.3"></path>
                                                <polyline points="16 16 12 12 8 16"></polyline>
                                            </svg>
                                            Upload & Apply Icon
                                        </button>
                                    </form>

                                    <div
                                        style="margin-top: 24px; padding: 18px; border: 1px solid #e2e8f0; border-radius: 10px; background: #f8fafc;">
                                        <p
                                            style="margin: 0 0 8px 0; font-size: 13px; font-weight: 600; color: #475569;">
                                            Upload Tab Icon (Favicon)</p>
                                        <form method="POST" enctype="multipart/form-data"
                                            style="display: flex; flex-direction: column; gap: 12px;">
                                            <div style="position: relative; width: 100%;">
                                                <input type="file" id="tabIconInput" name="tab_icon"
                                                    accept=".png,.jpg,.jpeg,.gif,.svg,.webp" required
                                                    style="position: absolute; width: 100%; height: 100%; opacity: 0; cursor: pointer; z-index: 2;">
                                                <div id="tabDropzone"
                                                    style="border: 2px dashed #e2e8f0; border-radius: 8px; padding: 30px 20px; text-align: center; background: #fff; transition: all 0.2s;">
                                                    <svg width="32" height="32" viewBox="0 0 24 24" fill="none"
                                                        stroke="#64748b" stroke-width="2" stroke-linecap="round"
                                                        stroke-linejoin="round" style="margin-bottom: 10px;">
                                                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                                        <polyline points="17 8 12 3 7 8"></polyline>
                                                        <line x1="12" y1="3" x2="12" y2="15"></line>
                                                    </svg>
                                                    <p
                                                        style="margin: 0; font-size: 14px; color: #1e293b; font-weight: 500;">
                                                        Click to upload or drag and drop</p>
                                                    <p style="margin: 5px 0 0 0; font-size: 12px; color: #64748b;">PNG,
                                                        JPG, SVG, GIF, WEBP up to 5MB</p>
                                                </div>
                                            </div>

                                            <div id="tabPreviewContainer"
                                                style="display:none; border: 1px solid #bae6fd; border-radius: 8px; padding: 12px; background: #f0f9ff;">
                                                <div
                                                    style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 8px;">
                                                    <span
                                                        style="font-size: 12px; font-weight: 600; color: #0369a1;">File
                                                        Preview:</span>
                                                    <span id="tabFileNameDisplay"
                                                        style="font-size: 11px; color: #0c4a6e; opacity: 0.7;"></span>
                                                </div>
                                                <div
                                                    style="background: white; padding: 10px; border-radius: 4px; display: flex; justify-content: center;">
                                                    <img id="tabUploadPreview"
                                                        style="max-height: 80px; max-width: 100%; object-fit: contain;">
                                                </div>
                                            </div>

                                            <button type="submit" name="upload_tab_icon" class="btn-primary"
                                                style="padding: 11px 16px;">Upload Tab Icon</button>
                                            <small style="color: #64748b;">This image will be used as a browser tab
                                                icon. PNG, JPG, SVG, GIF, WEBP up to 5MB.</small>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <?php if ($err): ?>
                                <div class="alert alert-error"
                                    style="padding: 12px 16px; background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; margin-top: 20px; border-radius: 8px; font-size: 14px; display: flex; align-items: center; gap: 10px;">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <circle cx="12" cy="12" r="10"></circle>
                                        <line x1="12" y1="8" x2="12" y2="12"></line>
                                        <line x1="12" y1="16" x2="12.01" y2="16"></line>
                                    </svg>
                                    <?= htmlspecialchars($err) ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Theme color section -->
                    <div id="theme" class="settings-section">
                        <div class="card" style="margin-bottom: 24px; border: 1px solid #eef2f6;">
                            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 25px;">
                                <div style="background: rgba(232, 119, 34, 0.1); padding: 10px; border-radius: 10px;">
                                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#E87722"
                                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <circle cx="12" cy="12" r="10"></circle>
                                        <path d="M12 2v20"></path>
                                        <path d="M12 12l8.5 8.5"></path>
                                        <path d="M12 12l-8.5 8.5"></path>
                                        <circle cx="12" cy="12" r="3"></circle>
                                    </svg>
                                </div>
                                <div>
                                    <h2 class="content-title" style="font-size: 20px; margin: 0;">Theme & Appearance
                                        Settings</h2>
                                    <p style="margin: 2px 0 0 0; font-size: 13px; color: #64748b;">Customize the look
                                        and feel of your application</p>
                                </div>
                            </div>

                            <!-- Preset Themes Row -->
                            <div style="margin-bottom: 35px;">
                                <div style="font-size: 14px; font-weight: 700; color: #1e293b; margin-bottom: 15px;">
                                    Preset Themes</div>
                                <div class="theme-preset-grid">
                                    <div class="preset-section-title">System Library</div>
                                    <!-- Default Orange -->
                                    <?php
                                    $orange = [
                                        'primary_color' => '#E87722',
                                        'primary_dark' => '#C9631A',
                                        'primary_light' => '#F4A55A',
                                        'bg_color' => '#F5F0EB',
                                        'card_bg' => '#FFFFFF',
                                        'border_color' => '#E0D8D0',
                                        'text_body' => '#2D2D2D',
                                        'text_muted' => '#888888',
                                        'text_heading' => '#E87722',
                                        'sidebar_bg' => '#1A1A1A',
                                        'sidebar_active' => '#E87722',
                                        'sidebar_text' => '#888888',
                                        'sidebar_width' => '260',
                                        'sidebar_radius' => '20',
                                        'button_radius' => '8',
                                        'button_height' => '48',
                                        'sidebar_button_height' => '48',
                                        'sidebar_button_width' => '200',
                                        'toggle_color' => '#E87722',
                                        'button_color' => '#C9631A',
                                        'sidebar_active_text' => '#ffffff',
                                        'button_gradient_start' => '#F58220',
                                        'button_gradient_end' => '#E87722',
                                        'welcome_card_gradient_start' => '#E87722',
                                        'welcome_card_gradient_end' => '#C9631A'
                                    ];
                                    $is_orange = true;
                                    foreach ($orange as $k => $v)
                                        if (($theme[$k] ?? '') != $v) {
                                            $is_orange = false;
                                            break;
                                        }
                                    ?>
                                    <div class="theme-preset-card <?= $is_orange ? 'active' : '' ?>"
                                        onclick="applyFullPreset(<?= htmlspecialchars(json_encode($orange)) ?>, this)">
                                        <div class="theme-visual-preview" style="background: #F5F0EB;">
                                            <div class="preview-sidebar" style="background: #1A1A1A;"></div>
                                            <div class="preview-content">
                                                <div class="preview-header" style="background: #E87722;"></div>
                                                <div class="preview-line" style="background: #2D2D2D;"></div>
                                                <div class="preview-line" style="background: #2D2D2D; width: 80%;">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="theme-info">
                                            <div class="theme-name">Default Orange</div>
                                        </div>
                                    </div>

                                    <!-- Blue Ocean -->
                                    <?php
                                    $blue = [
                                        'primary_color' => '#0056b3',
                                        'primary_dark' => '#003d80',
                                        'primary_light' => '#337acc',
                                        'bg_color' => '#f0f7ff',
                                        'card_bg' => '#ffffff',
                                        'border_color' => '#d0e1f9',
                                        'text_body' => '#1a202c',
                                        'text_muted' => '#718096',
                                        'text_heading' => '#0056b3',
                                        'sidebar_bg' => '#003366',
                                        'sidebar_active' => '#004080',
                                        'sidebar_text' => '#cbd5e0',
                                        'toggle_color' => '#0056b3',
                                        'button_color' => '#003d80',
                                        'sidebar_active_text' => '#ffffff',
                                        'button_gradient_start' => '#0056b3',
                                        'button_gradient_end' => '#003d80',
                                        'welcome_card_gradient_start' => '#0056b3',
                                        'welcome_card_gradient_end' => '#003d80'
                                    ];
                                    $is_blue = true;
                                    foreach ($blue as $k => $v)
                                        if (($theme[$k] ?? '') != $v) {
                                            $is_blue = false;
                                            break;
                                        }
                                    ?>
                                    <div class="theme-preset-card <?= $is_blue ? 'active' : '' ?>"
                                        onclick="applyFullPreset(<?= htmlspecialchars(json_encode($blue)) ?>, this)">
                                        <div class="theme-visual-preview" style="background: #f0f7ff;">
                                            <div class="preview-sidebar" style="background: #003366;"></div>
                                            <div class="preview-content">
                                                <div class="preview-header" style="background: #0056b3;"></div>
                                                <div class="preview-line" style="background: #1a202c;"></div>
                                            </div>
                                        </div>
                                        <div class="theme-info">
                                            <div class="theme-name">Blue Ocean</div>
                                        </div>
                                    </div>

                                    <!-- Forest Green -->
                                    <?php
                                    $forest = [
                                        'primary_color' => '#2f855a',
                                        'primary_dark' => '#22543d',
                                        'primary_light' => '#48bb78',
                                        'bg_color' => '#f0fff4',
                                        'card_bg' => '#ffffff',
                                        'border_color' => '#c6f6d5',
                                        'text_body' => '#1a202c',
                                        'text_muted' => '#718096',
                                        'text_heading' => '#2f855a',
                                        'sidebar_bg' => '#1c4532',
                                        'sidebar_active' => '#22543d',
                                        'sidebar_text' => '#c6f6d5',
                                        'toggle_color' => '#2f855a',
                                        'button_color' => '#22543d',
                                        'sidebar_active_text' => '#ffffff',
                                        'button_gradient_start' => '#2f855a',
                                        'button_gradient_end' => '#22543d',
                                        'welcome_card_gradient_start' => '#2f855a',
                                        'welcome_card_gradient_end' => '#22543d'
                                    ];
                                    $is_forest = true;
                                    foreach ($forest as $k => $v)
                                        if (($theme[$k] ?? '') != $v) {
                                            $is_forest = false;
                                            break;
                                        }
                                    ?>
                                    <div class="theme-preset-card <?= $is_forest ? 'active' : '' ?>"
                                        onclick="applyFullPreset(<?= htmlspecialchars(json_encode($forest)) ?>, this)">
                                        <div class="theme-visual-preview" style="background: #f0fff4;">
                                            <div class="preview-sidebar" style="background: #1c4532;"></div>
                                            <div class="preview-content">
                                                <div class="preview-header" style="background: #2f855a;"></div>
                                                <div class="preview-line" style="background: #1a202c;"></div>
                                            </div>
                                        </div>
                                        <div class="theme-info">
                                            <div class="theme-name">Forest Green</div>
                                        </div>
                                    </div>

                                    <!-- Royal Purple -->
                                    <?php
                                    $purple = [
                                        'primary_color' => '#6b46c1',
                                        'primary_dark' => '#44337a',
                                        'primary_light' => '#9f7aea',
                                        'bg_color' => '#faf5ff',
                                        'card_bg' => '#ffffff',
                                        'border_color' => '#e9d8fd',
                                        'text_body' => '#1a202c',
                                        'text_muted' => '#718096',
                                        'text_heading' => '#6b46c1',
                                        'sidebar_bg' => '#322659',
                                        'sidebar_active' => '#44337a',
                                        'sidebar_text' => '#e9d8fd',
                                        'toggle_color' => '#6b46c1',
                                        'button_color' => '#44337a',
                                        'sidebar_active_text' => '#ffffff',
                                        'button_gradient_start' => '#6b46c1',
                                        'button_gradient_end' => '#44337a',
                                        'welcome_card_gradient_start' => '#6b46c1',
                                        'welcome_card_gradient_end' => '#44337a'
                                    ];
                                    $is_purple = true;
                                    foreach ($purple as $k => $v)
                                        if (($theme[$k] ?? '') != $v) {
                                            $is_purple = false;
                                            break;
                                        }
                                    ?>
                                    <div class="theme-preset-card <?= $is_purple ? 'active' : '' ?>"
                                        onclick="applyFullPreset(<?= htmlspecialchars(json_encode($purple)) ?>, this)">
                                        <div class="theme-visual-preview" style="background: #faf5ff;">
                                            <div class="preview-sidebar" style="background: #322659;"></div>
                                            <div class="preview-content">
                                                <div class="preview-header" style="background: #6b46c1;"></div>
                                                <div class="preview-line" style="background: #1a202c;"></div>
                                            </div>
                                        </div>
                                        <div class="theme-info">
                                            <div class="theme-name">Royal Purple</div>
                                        </div>
                                    </div>

                                    <!-- Cherry Red -->
                                    <?php
                                    $red = [
                                        'primary_color' => '#c53030',
                                        'primary_dark' => '#9b2c2c',
                                        'primary_light' => '#f56565',
                                        'bg_color' => '#fff5f5',
                                        'card_bg' => '#ffffff',
                                        'border_color' => '#fed7d7',
                                        'text_body' => '#1a202c',
                                        'text_muted' => '#718096',
                                        'text_heading' => '#c53030',
                                        'sidebar_bg' => '#742a2a',
                                        'sidebar_active' => '#9b2c2c',
                                        'sidebar_text' => '#fed7d7',
                                        'sidebar_width' => '260',
                                        'sidebar_radius' => '20',
                                        'button_radius' => '8',
                                        'button_height' => '48',
                                        'sidebar_button_height' => '48',
                                        'sidebar_button_width' => '200',
                                        'toggle_color' => '#c53030',
                                        'button_color' => '#9b2c2c',
                                        'sidebar_active_text' => '#ffffff',
                                        'button_gradient_start' => '#c53030',
                                        'button_gradient_end' => '#9b2c2c',
                                        'welcome_card_gradient_start' => '#c53030',
                                        'welcome_card_gradient_end' => '#9b2c2c'
                                    ];
                                    $is_red = true;
                                    foreach ($red as $k => $v)
                                        if (($theme[$k] ?? '') != $v) {
                                            $is_red = false;
                                            break;
                                        }
                                    ?>
                                    <div class="theme-preset-card <?= $is_red ? 'active' : '' ?>"
                                        onclick="applyFullPreset(<?= htmlspecialchars(json_encode($red)) ?>, this)">
                                        <div class="theme-visual-preview" style="background: #fff5f5;">
                                            <div class="preview-sidebar" style="background: #742a2a;"></div>
                                            <div class="preview-content">
                                                <div class="preview-header" style="background: #c53030;"></div>
                                                <div class="preview-line" style="background: #1a202c;"></div>
                                            </div>
                                        </div>
                                        <div class="theme-info">
                                            <div class="theme-name">Cherry Red</div>
                                        </div>
                                    </div>

                                    <!-- Dark Mode -->
                                    <?php
                                    $dark = [
                                        'primary_color' => '#E87722',
                                        'primary_dark' => '#C9631A',
                                        'primary_light' => '#F4A55A',
                                        'bg_color' => '#121212',
                                        'card_bg' => '#1e1e1e',
                                        'border_color' => '#333333',
                                        'text_body' => '#e0e0e0',
                                        'text_muted' => '#a0a0a0',
                                        'text_heading' => '#ffffff',
                                        'sidebar_bg' => '#000000',
                                        'sidebar_active' => '#1e1e1e',
                                        'sidebar_text' => '#a0a0a0',
                                        'sidebar_width' => '260',
                                        'sidebar_radius' => '20',
                                        'button_radius' => '8',
                                        'button_height' => '48',
                                        'sidebar_button_height' => '48',
                                        'sidebar_button_width' => '200',
                                        'toggle_color' => '#E87722',
                                        'button_color' => '#C9631A',
                                        'sidebar_active_text' => '#ffffff',
                                        'button_gradient_start' => '#E87722',
                                        'button_gradient_end' => '#C9631A',
                                        'welcome_card_gradient_start' => '#F4A55A',
                                        'welcome_card_gradient_end' => '#D16B1F'
                                    ];
                                    $is_dark = true;
                                    foreach ($dark as $k => $v)
                                        if (($theme[$k] ?? '') != $v) {
                                            $is_dark = false;
                                            break;
                                        }
                                    ?>
                                    <div class="theme-preset-card <?= $is_dark ? 'active' : '' ?>"
                                        onclick="applyFullPreset(<?= htmlspecialchars(json_encode($dark)) ?>, this)">
                                        <div class="theme-visual-preview" style="background: #121212;">
                                            <div class="preview-sidebar" style="background: #000000;"></div>
                                            <div class="preview-content">
                                                <div class="preview-header" style="background: #E87722;"></div>
                                                <div class="preview-line" style="background: #e0e0e0;"></div>
                                            </div>
                                        </div>
                                        <div class="theme-info" style="background:#1e1e1e;">
                                            <div class="theme-name" style="color:#fff;">Dark Mode</div>
                                        </div>
                                    </div>

                                    <!-- Brand Harmony (Orange/Blue/Teal) -->
                                    <?php
                                    $brand = [
                                        'primary_color' => '#F58220',
                                        'primary_dark' => '#0072CE',
                                        'primary_light' => '#00A99D',
                                        'bg_color' => '#F7F8FA',
                                        'card_bg' => '#FFFFFF',
                                        'border_color' => '#DDE4ED',
                                        'text_body' => '#1F2937',
                                        'text_muted' => '#64748B',
                                        'text_heading' => '#0072CE',
                                        'sidebar_bg' => '#0E273E',
                                        'sidebar_active' => '#0072CE',
                                        'sidebar_text' => '#DDE4ED',
                                        'sidebar_width' => '260',
                                        'sidebar_radius' => '20',
                                        'button_radius' => '8',
                                        'button_height' => '48',
                                        'sidebar_button_height' => '48',
                                        'sidebar_button_width' => '200',
                                        'toggle_color' => '#F58220',
                                        'button_color' => '#0072CE',
                                        'sidebar_active_text' => '#ffffff',
                                        'button_gradient_start' => '#F58220',
                                        'button_gradient_end' => '#0072CE',
                                        'welcome_card_gradient_start' => '#1d4ed8',
                                        'welcome_card_gradient_end' => '#2563eb'
                                    ];
                                    $is_brand = true;
                                    foreach ($brand as $k => $v)
                                        if (($theme[$k] ?? '') != $v) {
                                            $is_brand = false;
                                            break;
                                        }
                                    ?>
                                    <div class="theme-preset-card <?= $is_brand ? 'active' : '' ?>"
                                        onclick="applyFullPreset(<?= htmlspecialchars(json_encode($brand)) ?>, this)">
                                        <div class="theme-visual-preview" style="background: #F7F8FA;">
                                            <div class="preview-sidebar" style="background: #0E273E;"></div>
                                            <div class="preview-content">
                                                <div class="preview-header" style="background: #F58220;"></div>
                                                <div class="preview-line" style="background: #0072CE;"></div>
                                            </div>
                                        </div>
                                        <div class="theme-info">
                                            <div class="theme-name">Brand Harmony</div>
                                        </div>
                                    </div>

                                    <div class="preset-section-title">Custom Gallery</div>

                                    <?php if (!empty($custom_presets)): ?>
                                        <?php foreach ($custom_presets as $p): ?>
                                            <?php
                                            $is_custom = true;
                                            $p_theme = [
                                                'primary_color' => $p['primary_color'],
                                                'primary_dark' => $p['primary_dark'],
                                                'primary_light' => $p['primary_light'],
                                                'bg_color' => $p['bg_color'],
                                                'card_bg' => $p['card_bg'],
                                                'border_color' => $p['border_color'],
                                                'text_body' => $p['text_body'],
                                                'text_muted' => $p['text_muted'],
                                                'text_heading' => $p['text_heading'],
                                                'sidebar_bg' => $p['sidebar_bg'],
                                                'sidebar_active' => $p['sidebar_active'],
                                                'sidebar_text' => $p['sidebar_text'],
                                                'sidebar_width' => $p['sidebar_width'] ?? '260',
                                                'sidebar_radius' => $p['sidebar_radius'] ?? '20',
                                                'button_radius' => $p['button_radius'] ?? '8',
                                                'button_height' => $p['button_height'] ?? '48',
                                                'sidebar_button_height' => $p['sidebar_button_height'] ?? '48',
                                                'sidebar_button_width' => $p['sidebar_button_width'] ?? '200',
                                                'toggle_color' => $p['toggle_color'] ?? '#F58220',
                                                'button_color' => $p['button_color'] ?? '#0072CE',
                                                'sidebar_active_text' => $p['sidebar_active_text'] ?? '#ffffff',
                                                'button_gradient_start' => $p['button_gradient_start'] ?? '#F58220',
                                                'button_gradient_end' => $p['button_gradient_end'] ?? '#E87722',
                                                'welcome_card_gradient_start' => $p['welcome_card_gradient_start'] ?? '#1d4ed8',
                                                'welcome_card_gradient_end' => $p['welcome_card_gradient_end'] ?? '#2563eb'
                                            ];
                                            foreach ($p_theme as $k => $v) {
                                                if (($theme[$k] ?? '') != $v) {
                                                    $is_custom = false;
                                                    break;
                                                }
                                            }
                                            ?>
                                            <div class="theme-preset-card <?= $is_custom ? 'active' : '' ?>"
                                                onclick="applyFullPreset(<?= htmlspecialchars(json_encode($p_theme)) ?>, this)">
                                                <div class="theme-visual-preview"
                                                    style="background: <?= htmlspecialchars($p['bg_color']) ?>;">
                                                    <div class="preview-sidebar"
                                                        style="background: <?= htmlspecialchars($p['sidebar_bg']) ?>;"></div>
                                                    <div class="preview-content">
                                                        <div class="preview-header"
                                                            style="background: <?= htmlspecialchars($p['primary_color']) ?>;">
                                                        </div>
                                                        <div class="preview-line"
                                                            style="background: <?= htmlspecialchars($p['primary_dark']) ?>;">
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="theme-info"
                                                    style="display: flex; justify-content: space-between; align-items: center;">
                                                    <div class="theme-name"><?= htmlspecialchars($p['name']) ?></div>
                                                    <button type="button"
                                                        onclick="event.stopPropagation(); showConfirm('Delete preset: <?= addslashes($p['name']) ?>?', () => window.location.href='?del_preset=<?= $p['id'] ?>', 'green')"
                                                        style="background: none; border: none; color: #ef4444; cursor: pointer; padding: 2px 6px; border-radius: 4px; font-size: 12px;"
                                                        title="Delete preset">
                                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none"
                                                            stroke="currentColor" stroke-width="2">
                                                            <polyline points="3 6 5 6 21 6"></polyline>
                                                            <path
                                                                d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2">
                                                            </path>
                                                        </svg>
                                                    </button>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div
                                style="display: grid; grid-template-columns: 1fr 320px; gap: 30px; align-items: start;">
                                <!-- Custom Colors Form -->
                                <div>
                                    <div
                                        style="font-size: 14px; font-weight: 700; color: #1e293b; margin-bottom: 20px;">
                                        Custom Colors</div>
                                    <form method="POST" id="theme-form">
                                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                                            <!-- Primary Colors -->
                                            <div class="color-group-card">
                                                <span class="color-group-title">Primary Colors</span>
                                                <div class="color-input-row">
                                                    <span class="color-label">Primary Color</span>
                                                    <div class="color-picker-wrapper">
                                                        <span
                                                            class="color-hex-text"><?= $theme['primary_color'] ?></span>
                                                        <input type="color" name="primary_color"
                                                            value="<?= $theme['primary_color'] ?>"
                                                            oninput="updateHexText(this)">
                                                    </div>
                                                </div>
                                                <div class="color-input-row">
                                                    <span class="color-label">Primary Dark</span>
                                                    <div class="color-picker-wrapper">
                                                        <span
                                                            class="color-hex-text"><?= $theme['primary_dark'] ?></span>
                                                        <input type="color" name="primary_dark"
                                                            value="<?= $theme['primary_dark'] ?>"
                                                            oninput="updateHexText(this)">
                                                    </div>
                                                </div>
                                                <div class="color-input-row">
                                                    <span class="color-label">Primary Light</span>
                                                    <div class="color-picker-wrapper">
                                                        <span
                                                            class="color-hex-text"><?= $theme['primary_light'] ?></span>
                                                        <input type="color" name="primary_light"
                                                            value="<?= $theme['primary_light'] ?>"
                                                            oninput="updateHexText(this)">
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Dashboard Elements -->
                                            <div class="color-group-card">
                                                <span class="color-group-title">Dashboard Hero Card</span>
                                                <div class="color-input-row" style="margin-bottom: 20px;">
                                                    <div style="flex: 1;">
                                                        <span class="color-label"
                                                            style="display: block; margin-bottom: 4px;">Hero Gradient
                                                            Start</span>
                                                        <div class="color-picker-wrapper">
                                                            <span
                                                                class="color-hex-text"><?= $theme['welcome_card_gradient_start'] ?></span>
                                                            <input type="color" name="welcome_card_gradient_start"
                                                                value="<?= $theme['welcome_card_gradient_start'] ?>"
                                                                oninput="updateHexText(this)">
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="color-input-row">
                                                    <div style="flex: 1;">
                                                        <span class="color-label"
                                                            style="display: block; margin-bottom: 4px;">Hero Gradient
                                                            End</span>
                                                        <div class="color-picker-wrapper">
                                                            <span
                                                                class="color-hex-text"><?= $theme['welcome_card_gradient_end'] ?></span>
                                                            <input type="color" name="welcome_card_gradient_end"
                                                                value="<?= $theme['welcome_card_gradient_end'] ?>"
                                                                oninput="updateHexText(this)">
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Background & Card -->
                                            <div class="color-group-card">
                                                <span class="color-group-title">Background & Card</span>
                                                <div class="color-input-row">
                                                    <span class="color-label">Background</span>
                                                    <div class="color-picker-wrapper">
                                                        <span class="color-hex-text"><?= $theme['bg_color'] ?></span>
                                                        <input type="color" name="bg_color"
                                                            value="<?= $theme['bg_color'] ?>"
                                                            oninput="updateHexText(this)">
                                                    </div>
                                                </div>
                                                <div class="color-input-row">
                                                    <span class="color-label">Card Background</span>
                                                    <div class="color-picker-wrapper">
                                                        <span class="color-hex-text"><?= $theme['card_bg'] ?></span>
                                                        <input type="color" name="card_bg"
                                                            value="<?= $theme['card_bg'] ?>"
                                                            oninput="updateHexText(this)">
                                                    </div>
                                                </div>
                                                <div class="color-input-row">
                                                    <span class="color-label">Border Color</span>
                                                    <div class="color-picker-wrapper">
                                                        <span
                                                            class="color-hex-text"><?= $theme['border_color'] ?></span>
                                                        <input type="color" name="border_color"
                                                            value="<?= $theme['border_color'] ?>"
                                                            oninput="updateHexText(this)">
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Text Colors -->
                                            <div class="color-group-card">
                                                <span class="color-group-title">Text Colors</span>
                                                <div class="color-input-row">
                                                    <span class="color-label">Body Text</span>
                                                    <div class="color-picker-wrapper">
                                                        <span class="color-hex-text"><?= $theme['text_body'] ?></span>
                                                        <input type="color" name="text_body"
                                                            value="<?= $theme['text_body'] ?>"
                                                            oninput="updateHexText(this)">
                                                    </div>
                                                </div>
                                                <div class="color-input-row">
                                                    <span class="color-label">Muted Text</span>
                                                    <div class="color-picker-wrapper">
                                                        <span class="color-hex-text"><?= $theme['text_muted'] ?></span>
                                                        <input type="color" name="text_muted"
                                                            value="<?= $theme['text_muted'] ?>"
                                                            oninput="updateHexText(this)">
                                                    </div>
                                                </div>
                                                <div class="color-input-row">
                                                    <span class="color-label">Heading Color</span>
                                                    <div class="color-picker-wrapper">
                                                        <span
                                                            class="color-hex-text"><?= $theme['text_heading'] ?></span>
                                                        <input type="color" name="text_heading"
                                                            value="<?= $theme['text_heading'] ?>"
                                                            oninput="updateHexText(this)">
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Sidebar -->
                                            <div class="color-group-card">
                                                <span class="color-group-title">Sidebar</span>
                                                <div class="color-input-row">
                                                    <span class="color-label">Sidebar Background</span>
                                                    <div class="color-picker-wrapper">
                                                        <span class="color-hex-text"><?= $theme['sidebar_bg'] ?></span>
                                                        <input type="color" name="sidebar_bg"
                                                            value="<?= $theme['sidebar_bg'] ?>"
                                                            oninput="updateHexText(this)">
                                                    </div>
                                                </div>
                                                <div class="color-input-row">
                                                    <span class="color-label">Sidebar Active</span>
                                                    <div class="color-picker-wrapper">
                                                        <span
                                                            class="color-hex-text"><?= $theme['sidebar_active'] ?></span>
                                                        <input type="color" name="sidebar_active"
                                                            value="<?= $theme['sidebar_active'] ?>"
                                                            oninput="updateHexText(this)">
                                                    </div>
                                                </div>
                                                <div class="color-input-row">
                                                    <span class="color-label">Sidebar Text</span>
                                                    <div class="color-picker-wrapper">
                                                        <span
                                                            class="color-hex-text"><?= $theme['sidebar_text'] ?></span>
                                                        <input type="color" name="sidebar_text"
                                                            value="<?= $theme['sidebar_text'] ?>"
                                                            oninput="updateHexText(this)">
                                                    </div>
                                                </div>
                                                <div class="color-input-row">
                                                    <span class="color-label">Sidebar Active Text</span>
                                                    <div class="color-picker-wrapper">
                                                        <span
                                                            class="color-hex-text"><?= $theme['sidebar_active_text'] ?></span>
                                                        <input type="color" name="sidebar_active_text"
                                                            value="<?= $theme['sidebar_active_text'] ?>"
                                                            oninput="updateHexText(this)">
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Toggle & Button Colors -->
                                            <div class="color-group-card" style="margin-top: 20px;">
                                                <span class="color-group-title">Toggle & Button Colors</span>
                                                <div class="color-input-row">
                                                    <span class="color-label">Toggle Active Color</span>
                                                    <div class="color-picker-wrapper">
                                                        <span
                                                            class="color-hex-text"><?= $theme['toggle_color'] ?></span>
                                                        <input type="color" name="toggle_color"
                                                            value="<?= $theme['toggle_color'] ?>"
                                                            oninput="updateHexText(this)">
                                                    </div>
                                                </div>
                                                <div class="color-input-row">
                                                    <span class="color-label">Button Color</span>
                                                    <div class="color-picker-wrapper">
                                                        <span
                                                            class="color-hex-text"><?= $theme['button_color'] ?></span>
                                                        <input type="color" name="button_color"
                                                            value="<?= $theme['button_color'] ?>"
                                                            oninput="updateHexText(this)">
                                                    </div>
                                                </div>
                                                <div class="color-input-row">
                                                    <span class="color-label">Button Gradient Start</span>
                                                    <div class="color-picker-wrapper">
                                                        <span
                                                            class="color-hex-text"><?= $theme['button_gradient_start'] ?></span>
                                                        <input type="color" name="button_gradient_start"
                                                            value="<?= $theme['button_gradient_start'] ?>"
                                                            oninput="updateHexText(this)">
                                                    </div>
                                                </div>
                                                <div class="color-input-row">
                                                    <span class="color-label">Button Gradient End</span>
                                                    <div class="color-picker-wrapper">
                                                        <span
                                                            class="color-hex-text"><?= $theme['button_gradient_end'] ?></span>
                                                        <input type="color" name="button_gradient_end"
                                                            value="<?= $theme['button_gradient_end'] ?>"
                                                            oninput="updateHexText(this)">
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div style="display: flex; gap: 12px; margin-top: 10px;">
                                            <button type="submit" name="update_theme" class="btn-primary"
                                                style="flex: 1; height: 48px; border-radius: 12px; font-weight: 700; background: var(--primary-color);">Save
                                                Theme Changes</button>
                                            <button type="button" onclick="openPresetModal()" class="btn-secondary hover-lift"
                                                style="padding: 0 25px; height: 48px; border-radius: 12px; font-weight: 600;">Save
                                                as Preset</button>
                                        </div>
                                </div>

                                <!-- Live Preview Sidebar -->
                                <div>
                                    <div
                                        style="font-size: 14px; font-weight: 700; color: #1e293b; margin-bottom: 20px;">
                                        Live Preview</div>
                                    <div class="live-preview-container" style="background: var(--bg-color);">
                                        <div class="preview-window-header">
                                            <div class="dot" style="background: #ff5f57;"></div>
                                            <div class="dot" style="background: #febc2e;"></div>
                                            <div class="dot" style="background: #28c840;"></div>
                                        </div>

                                        <!-- Mock App Layout (system design style) -->
                                        <div class="live-preview-app">
                                            <div class="live-preview-sidebar">
                                                <div class="nav-item active" title="Dashboard">D</div>
                                                <div class="nav-item" title="Tickets">T</div>
                                                <div class="nav-item" title="Accounts">A</div>
                                                <div class="nav-item" title="Departments">P</div>
                                                <div class="nav-item" title="Settings">S</div>
                                            </div>

                                            <div class="live-preview-header">
                                                <div class="live-preview-header-logo">Healthway</div>
                                                <div style="display:flex; gap: 8px; align-items:center;">
                                                    <div
                                                        style="width: 16px; height: 16px; border-radius: 50%; background: var(--border-color);">
                                                    </div>
                                                    <div
                                                        style="width: 16px; height: 16px; border-radius: 50%; background: var(--border-color);">
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="live-preview-body">
                                                <div
                                                    style="background: linear-gradient(135deg, var(--welcome-card-gradient-start), var(--welcome-card-gradient-end)); border-radius: 12px; padding: 12px; color: #fff; margin-bottom: 12px; box-shadow: 0 10px 20px rgba(0,0,0,0.1);">
                                                    <div
                                                        style="font-size: 8px; opacity: 0.8; margin-bottom: 4px; text-transform: uppercase;">
                                                        System Operational</div>
                                                    <div style="font-size: 14px; font-weight: 800; margin-bottom: 4px;">
                                                        Welcome back, USER!</div>
                                                    <div style="font-size: 10px; opacity: 0.9;">Your dashboard is ready
                                                        with the latest insights.</div>
                                                </div>
                                                <div
                                                    style="margin-bottom:10px; font-size:10px; color:var(--text-muted);">
                                                    System Settings</div>
                                                <div class="live-preview-card">
                                                    <h3>Appearance</h3>
                                                    <p>Preview reflects the actual system panel: sidebar, topbar, cards,
                                                        text hierarchy.</p>
                                                    <div style="margin-top:8px; display:flex; gap:6px; flex-wrap:wrap;">
                                                        <span
                                                            style="background: var(--primary-color); color: #fff; border-radius: 6px; padding: 4px 8px; font-size: 10px;">Primary</span>
                                                        <span
                                                            style="background: var(--primary-dark); color: #fff; border-radius: 6px; padding: 4px 8px; font-size: 10px;">Primary
                                                            Dark</span>
                                                        <span
                                                            style="background: var(--primary-light); color: #fff; border-radius: 6px; padding: 4px 8px; font-size: 10px;">Primary
                                                            Light</span>
                                                    </div>
                                                </div>

                                                <div class="live-preview-card" style="margin-top: 10px;">
                                                    <h3 style="margin-bottom:6px;">Quick snapshot</h3>
                                                    <p style="font-size: 11px;">The theme is applied in the same
                                                        structure used by Dashboard and ticket lists.</p>
                                                    <div
                                                        style="margin-top:8px; display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
                                                        <div style="display:flex; align-items:center; gap:4px;">
                                                            <span
                                                                style="font-size:9px; color:var(--text-muted);">Toggle:</span>
                                                            <div
                                                                style="width: 24px; height: 14px; background: var(--toggle-color); border-radius: 7px; position: relative;">
                                                                <div
                                                                    style="width: 10px; height: 10px; background: #fff; border-radius: 50%; position: absolute; top: 2px; right: 2px;">
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div style="display:flex; align-items:center; gap:4px;">
                                                            <span
                                                                style="font-size:9px; color:var(--text-muted);">Button:</span>
                                                            <span
                                                                style="background: linear-gradient(135deg, var(--button-gradient-start), var(--button-gradient-end)); color: #fff; border-radius: 4px; padding: 2px 8px; font-size: 9px;">Btn</span>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div
                                        style="margin-top: 15px; padding: 12px; background: #fffbeb; border: 1px solid #fef3c7; border-radius: 10px; display: flex; gap: 10px;">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#d97706"
                                            stroke-width="2">
                                            <circle cx="12" cy="12" r="10"></circle>
                                            <line x1="12" y1="16" x2="12" y2="12"></line>
                                            <line x1="12" y1="8" x2="12.01" y2="8"></line>
                                        </svg>
                                        <small style="color: #92400e; font-size: 11px; line-height: 1.4;">Colors are
                                            updated in real-time in this preview. Click Save to apply
                                            system-wide.</small>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>

                    <div id="customization" class="settings-section">
                        <div class="card" style="border: 1px solid #eef2f6;">
                            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 25px;">
                                <div style="background: rgba(59, 130, 246, 0.1); padding: 10px; border-radius: 10px;">
                                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#3B82F6"
                                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path
                                            d="M12 2a2 2 0 0 1 2 2v1.1a6.8 6.8 0 0 1 2.4 1.4l.78-.78a2 2 0 0 1 2.83 0l1.42 1.42a2 2 0 0 1 0 2.83l-.78.78a6.8 6.8 0 0 1 1.4 2.4H20a2 2 0 0 1 2 2v2.5a2 2 0 0 1-2 2h-1.1a6.8 6.8 0 0 1-1.4 2.4l.78.78a2 2 0 0 1 0 2.83l-1.42 1.42a2 2 0 0 1-2.83 0l-.78-.78a6.8 6.8 0 0 1-2.4 1.4V20a2 2 0 0 1-2 2h-2.5a2 2 0 0 1-2-2v-1.1a6.8 6.8 0 0 1-2.4-1.4l-.78.78a2 2 0 0 1-2.83 0L2.34 18.6a2 2 0 0 1 0-2.83l.78-.78a6.8 6.8 0 0 1-1.4-2.4H2a2 2 0 0 1-2-2V10.5a2 2 0 0 1 2-2h1.1a6.8 6.8 0 0 1 1.4-2.4l-.78-.78a2 2 0 0 1 0-2.83L4.1 2.34a2 2 0 0 1 2.83 0l.78.78A6.8 6.8 0 0 1 10 2.1V2Zm0 5a5 5 0 1 0 0 10 5 5 0 0 0 0-10Z">
                                        </path>
                                    </svg>
                                </div>
                                <div>
                                    <h2 class="content-title" style="font-size: 20px; margin: 0;">Customization</h2>
                                    <p style="margin: 2px 0 0 0; font-size: 13px; color: #64748b;">Adjust sidebar size,
                                        button shape, and corner radius with live preview.</p>
                                </div>
                            </div>

                            <div
                                style="display: grid; grid-template-columns: 1fr 320px; gap: 30px; align-items: start;">
                                <div>
                                    <div
                                        style="font-size: 14px; font-weight: 700; color: #1e293b; margin-bottom: 20px;">
                                        Sidebar & Button Controls</div>
                                    <div class="customization-grid">
                                        <div class="range-control">
                                            <label>Sidebar Width <span
                                                    class="range-value"><?= htmlspecialchars($theme['sidebar_width'] ?? 260) ?>px</span></label>
                                            <input type="range" name="sidebar_width" min="180" max="320"
                                                value="<?= htmlspecialchars($theme['sidebar_width'] ?? 260) ?>"
                                                oninput="updateRangeValue(this)">
                                        </div>

                                        <div class="range-control">
                                            <label>Sidebar Radius <span
                                                    class="range-value"><?= htmlspecialchars($theme['sidebar_radius'] ?? 20) ?>px</span></label>
                                            <input type="range" name="sidebar_radius" min="0" max="40"
                                                value="<?= htmlspecialchars($theme['sidebar_radius'] ?? 20) ?>"
                                                oninput="updateRangeValue(this)">
                                        </div>

                                        <div class="range-control">
                                            <label>Button Height <span
                                                    class="range-value"><?= htmlspecialchars($theme['button_height'] ?? 48) ?>px</span></label>
                                            <input type="range" name="button_height" min="36" max="64"
                                                value="<?= htmlspecialchars($theme['button_height'] ?? 48) ?>"
                                                oninput="updateRangeValue(this)">
                                        </div>

                                        <div class="range-control">
                                            <label>Button Radius <span
                                                    class="range-value"><?= htmlspecialchars($theme['button_radius'] ?? 8) ?>px</span></label>
                                            <input type="range" name="button_radius" min="0" max="40"
                                                value="<?= htmlspecialchars($theme['button_radius'] ?? 8) ?>"
                                                oninput="updateRangeValue(this)">
                                        </div>

                                        <div class="range-control">
                                            <label>Sidebar Button Height <span
                                                    class="range-value"><?= htmlspecialchars($theme['sidebar_button_height'] ?? 48) ?>px</span></label>
                                            <input type="range" name="sidebar_button_height" min="30" max="80"
                                                value="<?= htmlspecialchars($theme['sidebar_button_height'] ?? 48) ?>"
                                                oninput="updateRangeValue(this)">
                                        </div>

                                        <div class="range-control">
                                            <label>Sidebar Button Radius <span
                                                    class="range-value"><?= htmlspecialchars($theme['sidebar_button_radius'] ?? 8) ?>px</span></label>
                                            <input type="range" name="sidebar_button_radius" min="0" max="40"
                                                value="<?= htmlspecialchars($theme['sidebar_button_radius'] ?? 8) ?>"
                                                oninput="updateRangeValue(this)">
                                        </div>
                                    </div>

                                    <div
                                        style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 18px; margin-top: 18px;">
                                        <input type="hidden" name="font_family" id="font_family_input"
                                            value="<?= htmlspecialchars($theme['font_family'] ?? 'Inter, system-ui, sans-serif') ?>">
                                        <div
                                            style="font-size: 14px; font-weight: 700; color: #1e293b; margin-bottom: 12px;">
                                            Font Family</div>
                                        <p style="margin: 0 0 12px 0; font-size: 13px; color: #64748b;">Select a font
                                            style for the live preview and saved theme.</p>
                                        <div class="font-picker-grid">
                                            <div class="font-card <?= htmlspecialchars($theme['font_family'] ?? '') === 'Inter, system-ui, sans-serif' ? 'selected' : '' ?>"
                                                data-font="Inter, system-ui, sans-serif"
                                                onclick="selectFontFamily(this)">
                                                <strong>Business</strong>
                                                <span>Inter</span>
                                            </div>
                                            <div class="font-card <?= htmlspecialchars($theme['font_family'] ?? '') === "'Playfair Display', serif" ? 'selected' : '' ?>"
                                                data-font="'Playfair Display', serif" onclick="selectFontFamily(this)">
                                                <strong>Fancy</strong>
                                                <span>Playfair</span>
                                            </div>
                                            <div class="font-card <?= htmlspecialchars($theme['font_family'] ?? '') === "'Open Sans', sans-serif" ? 'selected' : '' ?>"
                                                data-font="'Open Sans', sans-serif" onclick="selectFontFamily(this)">
                                                <strong>Calm</strong>
                                                <span>Open Sans</span>
                                            </div>
                                            <div class="font-card <?= htmlspecialchars($theme['font_family'] ?? '') === "'Pacifico', cursive" ? 'selected' : '' ?>"
                                                data-font="'Pacifico', cursive" onclick="selectFontFamily(this)">
                                                <strong>Playful</strong>
                                                <span>Pacifico</span>
                                            </div>
                                            <div class="font-card <?= htmlspecialchars($theme['font_family'] ?? '') === "'Quicksand', sans-serif" ? 'selected' : '' ?>"
                                                data-font="'Quicksand', sans-serif" onclick="selectFontFamily(this)">
                                                <strong>Cute</strong>
                                                <span>Quicksand</span>
                                            </div>
                                            <div class="font-card <?= htmlspecialchars($theme['font_family'] ?? '') === "'Caveat', cursive" ? 'selected' : '' ?>"
                                                data-font="'Caveat', cursive" onclick="selectFontFamily(this)">
                                                <strong>Artistic</strong>
                                                <span>Caveat</span>
                                            </div>
                                            <div class="font-card <?= htmlspecialchars($theme['font_family'] ?? '') === "'Special Elite', cursive" ? 'selected' : '' ?>"
                                                data-font="'Special Elite', cursive" onclick="selectFontFamily(this)">
                                                <strong>Vintage</strong>
                                                <span>Special Elite</span>
                                            </div>
                                            <div class="font-card <?= htmlspecialchars($theme['font_family'] ?? '') === "'Bebas Neue', cursive" ? 'selected' : '' ?>"
                                                data-font="'Bebas Neue', cursive" onclick="selectFontFamily(this)">
                                                <strong>Loud</strong>
                                                <span>Bebas Neue</span>
                                            </div>
                                            <div class="font-card <?= htmlspecialchars($theme['font_family'] ?? '') === "'Roboto', sans-serif" ? 'selected' : '' ?>"
                                                data-font="'Roboto', sans-serif" onclick="selectFontFamily(this)">
                                                <strong>Sophisticated</strong>
                                                <span>Roboto</span>
                                            </div>
                                            <div class="font-card <?= htmlspecialchars($theme['font_family'] ?? '') === "'Plus Jakarta Sans', sans-serif" ? 'selected' : '' ?>"
                                                data-font="'Plus Jakarta Sans', sans-serif"
                                                onclick="selectFontFamily(this)">
                                                <strong>Jakarta</strong>
                                                <span>Plus Jakarta Sans</span>
                                            </div>
                                            <div class="font-card <?= htmlspecialchars($theme['font_family'] ?? '') === "'Orbitron', sans-serif" ? 'selected' : '' ?>"
                                                data-font="'Orbitron', sans-serif" onclick="selectFontFamily(this)">
                                                <strong>Futuristic</strong>
                                                <span>Orbitron</span>
                                            </div>
                                            <div class="font-card <?= htmlspecialchars($theme['font_family'] ?? '') === "'Rubik', sans-serif" ? 'selected' : '' ?>"
                                                data-font="'Rubik', sans-serif" onclick="selectFontFamily(this)">
                                                <strong>Active</strong>
                                                <span>Rubik</span>
                                            </div>
                                            <div class="font-card <?= htmlspecialchars($theme['font_family'] ?? '') === "'Segoe UI', Tahoma, Geneva, Verdana, sans-serif" ? 'selected' : '' ?>"
                                                data-font="'Segoe UI', Tahoma, Geneva, Verdana, sans-serif"
                                                onclick="selectFontFamily(this)">
                                                <strong>Stiff</strong>
                                                <span>Segoe UI</span>
                                            </div>
                                            <div class="font-card <?= htmlspecialchars($theme['font_family'] ?? '') === "'Montserrat', sans-serif" ? 'selected' : '' ?>"
                                                data-font="'Montserrat', sans-serif" onclick="selectFontFamily(this)">
                                                <strong>Innovative</strong>
                                                <span>Montserrat</span>
                                            </div>
                                            <div class="font-card <?= htmlspecialchars($theme['font_family'] ?? '') === "'Fredoka One', cursive" ? 'selected' : '' ?>"
                                                data-font="'Fredoka One', cursive" onclick="selectFontFamily(this)">
                                                <strong>Happy</strong>
                                                <span>Fredoka</span>
                                            </div>
                                            <div class="font-card <?= htmlspecialchars($theme['font_family'] ?? '') === "'Amatic SC', cursive" ? 'selected' : '' ?>"
                                                data-font="'Amatic SC', cursive" onclick="selectFontFamily(this)">
                                                <strong>Childlike</strong>
                                                <span>Amatic SC</span>
                                            </div>
                                            <div class="font-card <?= htmlspecialchars($theme['font_family'] ?? '') === "'Dancing Script', cursive" ? 'selected' : '' ?>"
                                                data-font="'Dancing Script', cursive" onclick="selectFontFamily(this)">
                                                <strong>Excited</strong>
                                                <span>Dancing Script</span>
                                            </div>
                                        </div>
                                    </div>

                                    <button type="submit" name="update_theme" class="btn-primary"
                                        style="margin-top: 18px; width: 100%; height: 44px; border-radius: 12px; font-weight: 700;">Save
                                        Customization</button>
                                </div>

                                <div>
                                    <div
                                        style="font-size: 14px; font-weight: 700; color: #1e293b; margin-bottom: 20px;">
                                        Live Customization Preview</div>
                                    <div class="live-preview-container" style="background: var(--bg-color);">
                                        <div class="preview-window-header">
                                            <div class="dot" style="background: #ff5f57;"></div>
                                            <div class="dot" style="background: #febc2e;"></div>
                                            <div class="dot" style="background: #28c840;"></div>
                                        </div>
                                        <div class="live-preview-app">
                                            <div class="live-preview-sidebar">
                                                <div class="nav-item active" title="Dashboard">D</div>
                                                <div class="nav-item" title="Tickets">T</div>
                                                <div class="nav-item" title="Reports">R</div>
                                            </div>
                                            <div class="live-preview-body" style="padding: 20px;">
                                                <div
                                                    style="font-size: 12px; color: var(--text-muted); margin-bottom: 12px;">
                                                    Preview buttons and sidebar sizing</div>
                                                <div
                                                    style="display: flex; gap: 12px; flex-wrap: wrap; align-items: center;">
                                                    <button type="button" class="btn-primary">Save</button>
                                                    <button type="button" class="btn-secondary">Cancel</button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div
                                        style="margin-top: 15px; padding: 12px; background: #eff6ff; border: 1px solid #dbeafe; border-radius: 10px; color: #1e40af; font-size: 12px;">
                                        These controls let you fine-tune sidebar width, rounded corners and button
                                        sizing with an instant preview.
                                    </div>
                                </div>
                            </div>
                        </div>

                        </form>



                    </div>
                </div>
        </main>
    </div>

    <!-- Save Preset Modal (Moved to root for visibility) -->
    <div id="save-preset-modal" class="modal-overlay">
        <div class="modal-container">
            <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 24px;">
                <div style="width: 40px; height: 40px; background: rgba(0, 169, 157, 0.1); border-radius: 12px; display: flex; align-items: center; justify-content: center; color: var(--primary-color);">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
                        <polyline points="17 21 17 13 7 13 7 21"></polyline>
                        <polyline points="7 3 7 8 15 8"></polyline>
                    </svg>
                </div>
                <div>
                    <h3 style="margin: 0; font-size: 18px; color: #0f172a; font-weight: 700;">Save Custom Preset</h3>
                    <p style="margin: 4px 0 0; font-size: 13px; color: #64748b;">Give your creative theme a unique name.</p>
                </div>
            </div>
            <form method="POST">
                <div id="modal-hidden-fields"></div>
                <div style="margin-bottom: 24px;">
                    <label style="display: block; font-size: 13px; font-weight: 600; color: #475569; margin-bottom: 8px;">Theme Name</label>
                    <input type="text" name="preset_name" id="presetNameInput" placeholder="e.g. Midnight Horizon" required
                        style="width: 100%; padding: 12px 16px; border: 1.5px solid #e2e8f0; border-radius: 10px; font-size: 14px; transition: all 0.2s;">
                </div>
                <div style="display: flex; gap: 12px;">
                    <button type="submit" name="save_preset" class="btn-primary"
                        style="flex: 2; height: 48px; border-radius: 10px; font-weight: 600;">Save Preset</button>
                    <button type="button"
                        onclick="closePresetModal()"
                        class="btn-secondary"
                        style="flex: 1; height: 48px; background: #f1f5f9; color: #475569; border: none; border-radius: 10px; font-weight: 600;">Cancel</button>
                </div>
            </form>
        </div>
    </div>
</body>
<script>
    function updateHexText(input) {
        const wrapper = input.closest('.color-picker-wrapper');
        if (wrapper) {
            const hexText = wrapper.querySelector('.color-hex-text');
            if (hexText) hexText.textContent = input.value.toUpperCase();
        }
        updateLivePreview();
    }

    function updateRangeValue(input) {
        const control = input.closest('.range-control');
        if (control) {
            const display = control.querySelector('.range-value');
            if (display) display.textContent = input.value + 'px';
        }
        updateLivePreview();
    }

    function updateLivePreview() {
        const form = document.getElementById('theme-form');
        const root = document.documentElement;
        const previewContainer = document.querySelector('.live-preview-container');

        const formData = new FormData(form);
        const unitValues = {
            sidebar_width: 'px',
            sidebar_radius: 'px',
            button_radius: 'px',
            button_height: 'px',
            sidebar_button_height: 'px',
            sidebar_button_radius: 'px',
            button_min_width: 'px'
        };

        for (let [key, value] of formData.entries()) {
            const cssVar = '--' + key.replace(/_/g, '-');
            const unit = unitValues[key] || '';
            const formatted = value && unit ? `${value}${unit}` : value;
            root.style.setProperty(cssVar, formatted);
            if (previewContainer) {
                previewContainer.style.setProperty(cssVar, formatted);
            }
        }

        // Keep the preview panel and the main UI in sync for immediate system-wide feedback
        document.body.style.background = root.style.getPropertyValue('--bg-color') || '';
        document.body.style.color = root.style.getPropertyValue('--text-body') || '';

        const sidebar = document.querySelector('.sidebar');
        if (sidebar) {
            sidebar.style.background = root.style.getPropertyValue('--sidebar-bg') || '';
            sidebar.style.color = root.style.getPropertyValue('--sidebar-text') || '';
            sidebar.style.borderRightColor = root.style.getPropertyValue('--border-color') || '';
        }

        const sidebarActiveItems = document.querySelectorAll('.sidebar a.active, .sidebar .active');
        sidebarActiveItems.forEach(item => {
            item.style.background = root.style.getPropertyValue('--sidebar-active') || '';
            item.style.color = root.style.getPropertyValue('--sidebar-active-text') || root.style.getPropertyValue('--text-heading') || '';
        });

        // Ensure archive/active toggle uses chosen sidebar active color and contrast-checked text
        const toggleBg = formData.get('sidebar_active') || root.style.getPropertyValue('--sidebar-active') || '';
        if (toggleBg) {
            root.style.setProperty('--toggle-bg', toggleBg);

            const hex = toggleBg.trim().replace('#', '');
            if (/^[0-9a-fA-F]{6}$/.test(hex)) {
                const r = parseInt(hex.substr(0, 2), 16);
                const g = parseInt(hex.substr(2, 2), 16);
                const b = parseInt(hex.substr(4, 2), 16);
                const yiq = ((r * 299) + (g * 587) + (b * 114)) / 1000;
                root.style.setProperty('--toggle-text', yiq >= 128 ? '#1f2937' : '#ffffff');
            }
        }
    }

    function applyFullPreset(data, element) {
        for (let key in data) {
            const input = document.querySelector(`input[name="${key}"]`);
            if (input) {
                input.value = data[key];
                if (input.type === 'color') {
                    updateHexText(input);
                } else if (input.type === 'range') {
                    updateRangeValue(input);
                }
            }
        }

        if (element) {
            document.querySelectorAll('.theme-preset-card').forEach(card => card.classList.remove('active'));
            element.classList.add('active');
        }

        updateLivePreview();
    }

    function openPresetModal() {
        console.log("Preset Modal Opening...");
        const form = document.getElementById('theme-form');
        const modal = document.getElementById('save-preset-modal');
        const hiddenFields = document.getElementById('modal-hidden-fields');
        const input = document.getElementById('presetNameInput');

        hiddenFields.innerHTML = '';
        const formData = new FormData(form);
        for (let [key, value] of formData.entries()) {
            // SKIP the regular update button so it doesn't trigger the wrong block in PHP
            if (key === 'update_theme') continue;

            const hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = key;
            hidden.value = value;
            hiddenFields.appendChild(hidden);
        }

        modal.classList.add('active');
        setTimeout(() => input.focus(), 100);
    }

    function closePresetModal() {
        const modal = document.getElementById('save-preset-modal');
        modal.classList.remove('active');
    }

    // Modal Keyboard Support
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closePresetModal();
    });

    // Initialize preview on load
    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('.range-control input[type="range"]').forEach(input => {
            const control = input.closest('.range-control');
            const display = control?.querySelector('.range-value');
            if (display) display.textContent = input.value + 'px';
        });
        updateLivePreview();
    });

    function selectFontFamily(element) {
        const font = element.dataset.font;
        const input = document.getElementById('font_family_input');
        if (!input || !font) return;
        input.value = font;
        document.querySelectorAll('.font-card').forEach(card => card.classList.remove('selected'));
        element.classList.add('selected');
        updateLivePreview();
    }

    function switchTab(e, tabId) {
        if (e) e.preventDefault();

        // Update tabs
        document.querySelectorAll('.tab-link').forEach(link => {
            link.classList.remove('active');
        });
        const activeLink = document.querySelector(`a[href="#${tabId}"]`);
        if (activeLink) activeLink.classList.add('active');

        // Update sections
        document.querySelectorAll('.settings-section').forEach(section => {
            section.classList.remove('active');
        });
        const targetSection = document.getElementById(tabId);
        if (targetSection) {
            targetSection.classList.add('active');
        } else {
            const fallback = document.getElementById('account');
            if (fallback) fallback.classList.add('active');
        }

        // Save to localStorage
        localStorage.setItem('activeSettingsTab', tabId);

        // Update URL hash without jumping
        history.replaceState(null, null, `#${tabId}`);
    }

    // Initialize on load
    document.addEventListener('DOMContentLoaded', () => {
        // Priority: 1. URL hash, 2. localStorage, 3. Default 'icon'
        let initialTab = location.hash.replace('#', '') || localStorage.getItem('activeSettingsTab') || 'account';

        // Ensure the tab exists, otherwise fallback to default
        if (!document.getElementById(initialTab)) {
            initialTab = 'icon';
        }

        switchTab(null, initialTab);
    });

    // Live preview for logo upload
    document.getElementById('logoInput')?.addEventListener('change', function (e) {
        const file = e.target.files[0];
        const dropzone = document.getElementById('dropzone');
        const fileNameDisplay = document.getElementById('fileNameDisplay');

        if (file) {
            const reader = new FileReader();
            reader.onload = function (event) {
                document.getElementById('uploadPreview').src = event.target.result;
                document.getElementById('previewContainer').style.display = 'block';
                if (fileNameDisplay) fileNameDisplay.textContent = file.name;
                if (dropzone) {
                    dropzone.style.borderColor = '#00A99D';
                    dropzone.style.background = '#f0fdfa';
                }
            };
            reader.readAsDataURL(file);
        }
    });

    // Drag and drop effects
    const logoInput = document.getElementById('logoInput');
    const dropzone = document.getElementById('dropzone');
    const tabIconInput = document.getElementById('tabIconInput');
    const tabDropzone = document.getElementById('tabDropzone');

    if (logoInput && dropzone) {
        logoInput.addEventListener('dragenter', () => {
            dropzone.style.borderColor = '#00A99D';
            dropzone.style.background = '#f0fdfa';
        });
        logoInput.addEventListener('dragleave', () => {
            if (!logoInput.files.length) {
                dropzone.style.borderColor = '#e2e8f0';
                dropzone.style.background = '#fff';
            }
        });
    }

    if (tabIconInput && tabDropzone) {
        tabIconInput.addEventListener('change', function (e) {
            const file = e.target.files[0];
            const fileNameDisplay = document.getElementById('tabFileNameDisplay');
            if (file) {
                const reader = new FileReader();
                reader.onload = function (event) {
                    document.getElementById('tabUploadPreview').src = event.target.result;
                    document.getElementById('tabPreviewContainer').style.display = 'block';
                    if (fileNameDisplay) fileNameDisplay.textContent = file.name;
                    tabDropzone.style.borderColor = '#00A99D';
                    tabDropzone.style.background = '#f0fdfa';
                };
                reader.readAsDataURL(file);
            }
        });

        tabIconInput.addEventListener('dragenter', () => {
            tabDropzone.style.borderColor = '#00A99D';
            tabDropzone.style.background = '#f0fdfa';
        });
        tabIconInput.addEventListener('dragleave', () => {
            if (!tabIconInput.files.length) {
                tabDropzone.style.borderColor = '#e2e8f0';
                tabDropzone.style.background = '#fff';
            }
        });
    }

    // Auto-refresh logo preview when uploaded successfully
    if (new URLSearchParams(window.location.search).get('msg') === 'Icon uploaded successfully') {
        setTimeout(function () {
            const logoImg = document.getElementById('logoPreview');
            if (logoImg) {
                const url = logoImg.src.split('?')[0];
                logoImg.src = url + '?v=' + Date.now();
            }
        }, 100);
    }
</script>

</html>