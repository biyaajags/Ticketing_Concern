<?php
// Load .env file FIRST before anything else
$env_file = __DIR__ . '/../.env';
if (file_exists($env_file)) {
    $env_lines = file($env_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($env_lines as $line) {
        if (strpos(trim($line), '#') === 0) continue; // Skip comments
        if (strpos($line, '=') === false) continue;
        list($key, $value) = explode('=', $line, 2);
        $_ENV[trim($key)] = trim($value);
    }
}

require_once __DIR__ . '/db.php';

// Start session - moved after db.php include
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Helper function to get app URL from .env
function app_url($path = '') {
    $base = $_ENV['APP_URL'] ?? 'http://10.20.38.224/ticketing-system';
    return $base . ($path ? '/' . ltrim($path, '/') : '');
}

function current_user(){
    if (empty($_SESSION['user_id'])) return null;
    static $user = null;
    if ($user) return $user;
    $pdo = get_pdo();
    // include department for RBAC filtering later
    $stmt = $pdo->prepare('SELECT id, name, email, role, department_id, created_at FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    return $user ?: null;
}

function require_login(){
    if (empty($_SESSION['user_id'])){
        header('Location: ' . app_url('public/index.php'));
        exit;
    }
}

function require_role($roles = []){
    $user = current_user();
    // superadmin has full access
    if ($user && $user['role'] === 'superadmin') {
        return;
    }
    if (!$user || !in_array($user['role'], (array)$roles)){
        http_response_code(403);
        echo '<h1>Access Denied</h1><p>You do not have permission to view this page.</p>';
        exit;
    }
}

function redirect_to_dashboard(){
    $user = current_user();
    if (!$user) header('Location: ' . app_url('public/index.php'));
    $role = $user['role'];
    // redirect to appropriate dashboard
    if ($role === 'superadmin') header('Location: ' . app_url('public/dashboard_superadmin.php'));
    elseif ($role === 'admin') header('Location: ' . app_url('public/dashboard_admin.php'));
    elseif ($role === 'it') header('Location: ' . app_url('public/dashboard_it.php'));
    else header('Location: ' . app_url('public/dashboard_user.php'));
    exit;
}

// Notifications helper: create a notification record
function create_notification($recipient_id, $actor_id, $type, $message = null, $url = null, $ticket_id = null){
    $pdo = get_pdo();
    
    // Ensure message is never null or empty
    if (empty($message)) {
        // Generate default message based on type if not provided
        switch ($type) {
            case 'ticket_assigned':
                $message = 'Ticket has been assigned to you.';
                break;
            case 'ticket_assigned_to_user':
                $message = 'Your ticket has been assigned to an IT specialist.';
                break;
            case 'ticket_transfer_request':
                $message = 'You have received a ticket transfer request.';
                break;
            case 'ticket_transfer_initiated':
                $message = 'Your ticket is being transferred.';
                break;
            case 'ticket_transfer_accepted':
                $message = 'A ticket transfer has been accepted.';
                break;
            case 'ticket_reassigned':
                $message = 'Your ticket has been reassigned.';
                break;
            case 'ticket_transfer_rejected':
                $message = 'A ticket transfer has been rejected.';
                break;
            case 'ticket_transfer_activity':
                $message = 'There has been transfer activity on a ticket.';
                break;
            case 'ticket_status_update':
                $message = 'A ticket status has been updated.';
                break;
            case 'ticket_update':
                $message = 'A ticket has been updated.';
                break;
            case 'comment':
                $message = 'A new comment has been added.';
                break;
            default:
                $message = 'You have a new notification.';
        }
    }
    
    $stmt = $pdo->prepare("INSERT INTO notifications (user_id, actor_id, type, message, url, ticket_id, is_read, created_at) VALUES (?, ?, ?, ?, ?, ?, 0, NOW())");
    $stmt->execute([$recipient_id, $actor_id, $type, $message, $url, $ticket_id]);
}

function get_unread_notification_count($user_id){
    $pdo = get_pdo();
    $stmt = $pdo->prepare("SELECT COUNT(*) AS cnt FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$user_id]);
    $r = $stmt->fetch();
    return $r ? (int)$r['cnt'] : 0;
}

function fetch_notifications($user_id, $limit = 20){
    $pdo = get_pdo();
    $stmt = $pdo->prepare("SELECT n.*, u.name as actor_name FROM notifications n LEFT JOIN users u ON n.actor_id = u.id WHERE n.user_id = ? ORDER BY n.created_at DESC LIMIT ?");
    $stmt->bindValue(1, $user_id, PDO::PARAM_INT);
    $stmt->bindValue(2, (int)$limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function mark_notification_read($notif_id){
    $pdo = get_pdo();
    $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ?");
    $stmt->execute([$notif_id]);
}

function delete_notification($notif_id){
    $pdo = get_pdo();
    $stmt = $pdo->prepare("DELETE FROM notifications WHERE id = ?");
    $stmt->execute([$notif_id]);
}

// Get logo path with cache-busting to force refresh on update
function get_logo_url() {
    $logoFile = __DIR__ . '/../public/uploads/logo.png';
    if (file_exists($logoFile)) {
        $mtime = filemtime($logoFile);
        return '../public/uploads/logo.png?v=' . $mtime;
    }
    return null;
}

// Get tab icon (favicon) path with cache-busting
function get_tab_icon_url() {
    $tabIconFile = __DIR__ . '/../public/uploads/tab_icon.png';
    if (file_exists($tabIconFile)) {
        $mtime = filemtime($tabIconFile);
        return '../public/uploads/tab_icon.png?v=' . $mtime;
    }
    return null;
}

// Fav icon fallback: use tab icon first, then logo
function get_favicon_url() {
    $tabIcon = get_tab_icon_url();
    if ($tabIcon) {
        return $tabIcon;
    }
    return get_logo_url();
}

// Theme color helpers
function install_theme_table() {
    $pdo = get_pdo();
    $pdo->exec("CREATE TABLE IF NOT EXISTS theme_colors (
        id TINYINT PRIMARY KEY,
        primary_color VARCHAR(7) NOT NULL DEFAULT '#F58220',
        primary_dark VARCHAR(7) NOT NULL DEFAULT '#0072CE',
        primary_light VARCHAR(7) NOT NULL DEFAULT '#00A99D',
        bg_color VARCHAR(7) NOT NULL DEFAULT '#F5F0EB',
        card_bg VARCHAR(7) NOT NULL DEFAULT '#FFFFFF',
        border_color VARCHAR(7) NOT NULL DEFAULT '#E0D8D0',
        text_body VARCHAR(7) NOT NULL DEFAULT '#2D2D2D',
        text_muted VARCHAR(7) NOT NULL DEFAULT '#888888',
        text_heading VARCHAR(7) NOT NULL DEFAULT '#F58220',
        sidebar_bg VARCHAR(7) NOT NULL DEFAULT '#1A1A1A',
        sidebar_active VARCHAR(7) NOT NULL DEFAULT '#1A1A1A',
        sidebar_text VARCHAR(7) NOT NULL DEFAULT '#888888',
        sidebar_width VARCHAR(7) NOT NULL DEFAULT '260',
        sidebar_radius VARCHAR(7) NOT NULL DEFAULT '20',
        button_radius VARCHAR(7) NOT NULL DEFAULT '8',
        button_height VARCHAR(7) NOT NULL DEFAULT '48',
        sidebar_button_height VARCHAR(7) NOT NULL DEFAULT '48',
        sidebar_button_width VARCHAR(7) NOT NULL DEFAULT '200',
        sidebar_button_radius VARCHAR(7) NOT NULL DEFAULT '8',
        font_family VARCHAR(50) NOT NULL DEFAULT 'Inter, system-ui, sans-serif',
        button_min_width VARCHAR(7) NOT NULL DEFAULT '120',
        toggle_color VARCHAR(7) NOT NULL DEFAULT '#F58220',
        button_color VARCHAR(7) NOT NULL DEFAULT '#0072CE',
        sidebar_active_text VARCHAR(7) NOT NULL DEFAULT '#ffffff',
        button_gradient_start VARCHAR(7) NOT NULL DEFAULT '#F58220',
        button_gradient_end VARCHAR(7) NOT NULL DEFAULT '#E87722',
        welcome_card_gradient_start VARCHAR(7) NOT NULL DEFAULT '#1d4ed8',
        welcome_card_gradient_end VARCHAR(7) NOT NULL DEFAULT '#2563eb',
        /* Backwards compatibility columns */
        color1 VARCHAR(7) NOT NULL DEFAULT '#F58220',
        color2 VARCHAR(7) NOT NULL DEFAULT '#0072CE',
        color3 VARCHAR(7) NOT NULL DEFAULT '#00A99D',
        color4 VARCHAR(7) NOT NULL DEFAULT '#ffffff',
        color_icon VARCHAR(7) NOT NULL DEFAULT '#475569',
        color_theme VARCHAR(7) NOT NULL DEFAULT '#475569',
        color_hw VARCHAR(7) NOT NULL DEFAULT '#475569',
        color_sw VARCHAR(7) NOT NULL DEFAULT '#475569',
        color_nav VARCHAR(7) NOT NULL DEFAULT '#475569',
        color_text VARCHAR(7) NOT NULL DEFAULT '#1f2937'
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // ensure row exists
    $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM theme_colors WHERE id = 1");
    $r = $stmt->fetch();
    if (!$r || $r['cnt'] == 0) {
        $stmt = $pdo->prepare("INSERT INTO theme_colors (id) VALUES (1)");
        $stmt->execute();
    } else {
        // Migration: check if new columns exist
        $cols = [
            'primary_color' => '#F58220', 'primary_dark' => '#0072CE', 'primary_light' => '#00A99D',
            'bg_color' => '#F5F0EB', 'card_bg' => '#FFFFFF', 'border_color' => '#E0D8D0',
            'text_body' => '#2D2D2D', 'text_muted' => '#888888', 'text_heading' => '#F58220',
            'sidebar_bg' => '#1A1A1A', 'sidebar_active' => '#1A1A1A', 'sidebar_text' => '#888888',
            'sidebar_width' => '260', 'sidebar_radius' => '20', 'button_radius' => '8',
            'button_height' => '48',
            'sidebar_button_height' => '48', 'sidebar_button_width' => '200',
            'sidebar_button_radius' => '8',
            'font_family' => 'Inter, system-ui, sans-serif',
            'toggle_color' => '#F58220', 'button_color' => '#0072CE',
            'sidebar_active_text' => '#ffffff',
            'button_gradient_start' => '#F58220', 'button_gradient_end' => '#E87722',
            'welcome_card_gradient_start' => '#1d4ed8', 'welcome_card_gradient_end' => '#2563eb'
        ];
        foreach ($cols as $col => $def) {
            try {
                $pdo->query("SELECT $col FROM theme_colors LIMIT 1");
            } catch (PDOException $e) {
                $pdo->exec("ALTER TABLE theme_colors ADD COLUMN $col VARCHAR(50) NOT NULL DEFAULT '$def'");
            }
        }
    }
}

function get_custom_presets() {
    $pdo = get_pdo();
    $pdo->exec("CREATE TABLE IF NOT EXISTS custom_presets (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(50) NOT NULL,
        primary_color VARCHAR(7) NOT NULL,
        primary_dark VARCHAR(7) NOT NULL,
        primary_light VARCHAR(7) NOT NULL,
        bg_color VARCHAR(7) NOT NULL,
        card_bg VARCHAR(7) NOT NULL,
        border_color VARCHAR(7) NOT NULL,
        text_body VARCHAR(7) NOT NULL,
        text_muted VARCHAR(7) NOT NULL,
        text_heading VARCHAR(7) NOT NULL,
        sidebar_bg VARCHAR(7) NOT NULL,
        sidebar_active VARCHAR(7) NOT NULL,
        sidebar_text VARCHAR(7) NOT NULL,
        sidebar_width VARCHAR(7) NOT NULL DEFAULT '260',
        sidebar_radius VARCHAR(7) NOT NULL DEFAULT '20',
        button_radius VARCHAR(7) NOT NULL DEFAULT '8',
        button_height VARCHAR(7) NOT NULL DEFAULT '48',
        sidebar_button_height VARCHAR(7) NOT NULL DEFAULT '48',
        sidebar_button_width VARCHAR(7) NOT NULL DEFAULT '200',
        sidebar_button_radius VARCHAR(7) NOT NULL DEFAULT '8',
        font_family VARCHAR(50) NOT NULL DEFAULT 'Inter, system-ui, sans-serif',
        button_min_width VARCHAR(7) NOT NULL DEFAULT '120',
        toggle_color VARCHAR(7) NOT NULL DEFAULT '#E87722',
        button_color VARCHAR(7) NOT NULL DEFAULT '#C9631A',
        sidebar_active_text VARCHAR(7) NOT NULL DEFAULT '#ffffff',
        button_gradient_start VARCHAR(7) NOT NULL DEFAULT '#F58220',
        button_gradient_end VARCHAR(7) NOT NULL DEFAULT '#E87722',
        welcome_card_gradient_start VARCHAR(7) NOT NULL DEFAULT '#1d4ed8',
        welcome_card_gradient_end VARCHAR(7) NOT NULL DEFAULT '#2563eb',
        /* Backwards compatibility columns */
        color1 VARCHAR(7) NOT NULL DEFAULT '#3b82f6',
        color2 VARCHAR(7) NOT NULL DEFAULT '#00A99D',
        color3 VARCHAR(7) NOT NULL DEFAULT '#0072CE',
        color4 VARCHAR(7) NOT NULL DEFAULT '#ffffff',
        color_icon VARCHAR(7) NOT NULL DEFAULT '#475569',
        color_theme VARCHAR(7) NOT NULL DEFAULT '#475569',
        color_hw VARCHAR(7) NOT NULL DEFAULT '#475569',
        color_sw VARCHAR(7) NOT NULL DEFAULT '#475569',
        color_nav VARCHAR(7) NOT NULL DEFAULT '#475569',
        color_text VARCHAR(7) NOT NULL DEFAULT '#1f2937',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    
    // Migration for custom_presets
    $cols = [
        'primary_color' => '#E87722', 'primary_dark' => '#C9631A', 'primary_light' => '#F4A55A',
        'bg_color' => '#F5F0EB', 'card_bg' => '#FFFFFF', 'border_color' => '#E0D8D0',
        'text_body' => '#2D2D2D', 'text_muted' => '#888888', 'text_heading' => '#E87722',
        'sidebar_bg' => '#1A1A1A', 'sidebar_active' => '#1A1A1A', 'sidebar_text' => '#888888',
        'sidebar_width' => '260', 'sidebar_radius' => '20', 'button_radius' => '8',
        'button_height' => '48',
        'sidebar_button_height' => '48', 'sidebar_button_width' => '200',
        'sidebar_button_radius' => '8',
        'font_family' => 'Inter, system-ui, sans-serif',
        'toggle_color' => '#E87722', 'button_color' => '#C9631A',
        'sidebar_active_text' => '#ffffff',
        'button_gradient_start' => '#F58220', 'button_gradient_end' => '#E87722',
        'welcome_card_gradient_start' => '#1d4ed8', 'welcome_card_gradient_end' => '#2563eb'
    ];
    foreach ($cols as $col => $def) {
        try {
            $pdo->query("SELECT $col FROM custom_presets LIMIT 1");
        } catch (PDOException $e) {
            $pdo->exec("ALTER TABLE custom_presets ADD COLUMN $col VARCHAR(50) NOT NULL DEFAULT '$def'");
        }
    }
    
    return $pdo->query("SELECT * FROM custom_presets ORDER BY created_at DESC")->fetchAll();
}

function add_custom_preset($name, $data) {
    $pdo = get_pdo();
    $sql = "INSERT INTO custom_presets (name, primary_color, primary_dark, primary_light, bg_color, card_bg, border_color, text_body, text_muted, text_heading, sidebar_bg, sidebar_active, sidebar_text, sidebar_width, sidebar_radius, button_radius, button_height, sidebar_button_height, sidebar_button_width, sidebar_button_radius, font_family, toggle_color, button_color, sidebar_active_text, button_gradient_start, button_gradient_end, welcome_card_gradient_start, welcome_card_gradient_end) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([
        $name, $data['primary_color'], $data['primary_dark'], $data['primary_light'],
        $data['bg_color'], $data['card_bg'], $data['border_color'],
        $data['text_body'], $data['text_muted'], $data['text_heading'],
        $data['sidebar_bg'], $data['sidebar_active'], $data['sidebar_text'],
        $data['sidebar_width'] ?? '260', $data['sidebar_radius'] ?? '20', $data['button_radius'] ?? '8',
        $data['button_height'] ?? '48',
        $data['sidebar_button_height'] ?? '48', $data['sidebar_button_width'] ?? '200',
        $data['sidebar_button_radius'] ?? '8',
        $data['font_family'] ?? 'Inter, system-ui, sans-serif',
        $data['toggle_color'] ?? '#E87722', $data['button_color'] ?? '#C9631A', $data['sidebar_active_text'] ?? '#ffffff',
        $data['button_gradient_start'] ?? '#F58220', $data['button_gradient_end'] ?? '#E87722',
        $data['welcome_card_gradient_start'] ?? '#1d4ed8', $data['welcome_card_gradient_end'] ?? '#2563eb'
    ]);
}

function delete_custom_preset($id) {
    $pdo = get_pdo();
    $stmt = $pdo->prepare("DELETE FROM custom_presets WHERE id = ?");
    return $stmt->execute([$id]);
}

function get_theme_colors() {
    install_theme_table();
    $pdo = get_pdo();
    $stmt = $pdo->query("SELECT * FROM theme_colors WHERE id = 1");
    $row = $stmt->fetch();
    if ($row) return $row;
    return [
        'primary_color' => '#F58220', 'primary_dark' => '#0072CE', 'primary_light' => '#00A99D',
        'bg_color' => '#F5F0EB', 'card_bg' => '#FFFFFF', 'border_color' => '#E0D8D0',
        'text_body' => '#2D2D2D', 'text_muted' => '#888888', 'text_heading' => '#F58220',
        'sidebar_bg' => '#1A1A1A', 'sidebar_active' => '#1A1A1A', 'sidebar_text' => '#888888',
        'sidebar_width' => '260', 'sidebar_radius' => '20', 'button_radius' => '8',
        'button_height' => '48',
        'sidebar_button_height' => '48', 'sidebar_button_width' => '200',
        'sidebar_button_radius' => '8',
        'font_family' => 'Inter, system-ui, sans-serif',
        'toggle_color' => '#F58220', 'button_color' => '#0072CE',
        'sidebar_active_text' => '#ffffff',
        'button_gradient_start' => '#F58220', 'button_gradient_end' => '#E87722',
        'welcome_card_gradient_start' => '#1d4ed8', 'welcome_card_gradient_end' => '#2563eb'
    ];
}

function set_theme_colors($data) {
    install_theme_table();
    $pdo = get_pdo();
    $sql = "UPDATE theme_colors SET 
        primary_color = ?, primary_dark = ?, primary_light = ?, 
        bg_color = ?, card_bg = ?, border_color = ?, 
        text_body = ?, text_muted = ?, text_heading = ?, 
        sidebar_bg = ?, sidebar_active = ?, sidebar_text = ?,
        sidebar_width = ?, sidebar_radius = ?, button_radius = ?,
        button_height = ?, sidebar_button_height = ?, sidebar_button_width = ?, sidebar_button_radius = ?, font_family = ?,
        toggle_color = ?, button_color = ?, sidebar_active_text = ?,
        button_gradient_start = ?, button_gradient_end = ?,
        welcome_card_gradient_start = ?, welcome_card_gradient_end = ?,
        color1 = ?, color2 = ?, color3 = ?, color4 = ?, color_text = ?, color_nav = ?
        WHERE id = 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        strtolower($data['primary_color']), strtolower($data['primary_dark']), strtolower($data['primary_light']),
        strtolower($data['bg_color']), strtolower($data['card_bg']), strtolower($data['border_color']),
        strtolower($data['text_body']), strtolower($data['text_muted']), strtolower($data['text_heading']),
        strtolower($data['sidebar_bg']), strtolower($data['sidebar_active']), strtolower($data['sidebar_text']),
        strtolower($data['sidebar_width'] ?? '260'), strtolower($data['sidebar_radius'] ?? '20'), strtolower($data['button_radius'] ?? '8'),
        strtolower($data['button_height'] ?? '48'), strtolower($data['sidebar_button_height'] ?? '48'), strtolower($data['sidebar_button_width'] ?? '200'), strtolower($data['sidebar_button_radius'] ?? '8'),
        ($data['font_family'] ?? 'Inter, system-ui, sans-serif'),
        strtolower($data['toggle_color'] ?? '#F58220'), strtolower($data['button_color'] ?? '#0072CE'), strtolower($data['sidebar_active_text'] ?? '#ffffff'),
        strtolower($data['button_gradient_start'] ?? '#F58220'), strtolower($data['button_gradient_end'] ?? '#E87722'),
        strtolower($data['welcome_card_gradient_start'] ?? '#1d4ed8'), strtolower($data['welcome_card_gradient_end'] ?? '#2563eb'),
        // Sync backwards compatibility colors
        strtolower($data['primary_color']), strtolower($data['primary_dark']), strtolower($data['primary_light']),
        strtolower($data['bg_color']), strtolower($data['text_body']), strtolower($data['sidebar_text'])
    ]);
}

/**
 * Check for tickets that have been pending for >= 20 hours.
 * Auto-escalate: set to highest priority (Critical) and notify all admins.
 * Runs on every admin page load; uses priority_escalated flag to avoid duplicate notifications.
 */
function check_pending_ticket_escalation() {
    $pdo = get_pdo();

    // Get the highest priority (lowest ranking number = most critical)
    $critical = $pdo->query("SELECT id FROM priorities ORDER BY ranking ASC LIMIT 1")->fetchColumn();
    if (!$critical) return; // No priorities configured

    // Find pending tickets older than 20 hours that haven't been escalated yet
    $stmt = $pdo->prepare("SELECT id, title FROM tickets
        WHERE status = 'pending'
        AND priority_escalated = 0
        AND created_at <= NOW() - INTERVAL 20 HOUR");
    $stmt->execute();
    $overdue = $stmt->fetchAll();

    if (empty($overdue)) return;

    // Get all admin and superadmin IDs
    $admins = $pdo->query("SELECT id FROM users WHERE role IN ('admin','superadmin') AND is_active = 1")->fetchAll();

    foreach ($overdue as $ticket) {
        // Set priority to Critical and mark as escalated
        $pdo->prepare("UPDATE tickets SET priority_id = ?, priority_escalated = 1, updated_at = NOW() WHERE id = ?")
            ->execute([$critical, $ticket['id']]);

        // Notify all admins
        $short_title = substr($ticket['title'], 0, 50);
        foreach ($admins as $admin) {
            create_notification(
                $admin['id'],
                null,
                'ticket_escalated',
                "⚠ Ticket #" . $ticket['id'] . " has been pending for over 20 hours and has been escalated to Critical priority: \"" . $short_title . "\"",
                "admin_ticket_detail.php?id=" . $ticket['id'],
                $ticket['id']
            );
        }
    }
}

