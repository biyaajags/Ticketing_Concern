<?php
require_once __DIR__ . '/../config/functions.php';
// inject theme variables into style
$theme_colors = get_theme_colors();

function calcContrastText($hex) {
    $hex = ltrim($hex, '#');
    if (strlen($hex) === 3) {
        $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    }
    $r = hexdec(substr($hex, 0, 2));
    $g = hexdec(substr($hex, 2, 2));
    $b = hexdec(substr($hex, 4, 2));
    $yiq = (($r * 299) + ($g * 587) + ($b * 114)) / 1000;
    return $yiq >= 128 ? '#1f2937' : '#ffffff';
}

$toggleText = calcContrastText($theme_colors['sidebar_active'] ?? '#0072CE');
$sidebarActiveText = $theme_colors['sidebar_active_text'] ?? $toggleText;
?>
<style>
:root {
    /* Legacy variables for backwards compatibility */
    --theme-primary: <?= htmlspecialchars($theme_colors['primary_color'] ?? $theme_colors['color1']) ?>;
    --theme-secondary: <?= htmlspecialchars($theme_colors['primary_dark'] ?? $theme_colors['color2']) ?>;
    --theme-accent: <?= htmlspecialchars($theme_colors['primary_light'] ?? $theme_colors['color3']) ?>;
    --theme-toggle: <?= htmlspecialchars($theme_colors['bg_color'] ?? $theme_colors['color4']) ?>;
    --theme-nav-link: <?= htmlspecialchars($theme_colors['sidebar_text'] ?? $theme_colors['color_nav'] ?? $theme_colors['color_icon']) ?>;
    --theme-page-text: <?= htmlspecialchars($theme_colors['text_body'] ?? $theme_colors['color_text'] ?? '#1f2937') ?>;

    /* New variables matching the UI */
    --primary-color: <?= htmlspecialchars($theme_colors['primary_color'] ?? '#E87722') ?>;
    --primary-dark: <?= htmlspecialchars($theme_colors['primary_dark'] ?? '#C9631A') ?>;
    --primary-light: <?= htmlspecialchars($theme_colors['primary_light'] ?? '#F4A55A') ?>;
    
    --bg-color: <?= htmlspecialchars($theme_colors['bg_color'] ?? '#F5F0EB') ?>;
    --card-bg: <?= htmlspecialchars($theme_colors['card_bg'] ?? '#FFFFFF') ?>;
    --border-color: <?= htmlspecialchars($theme_colors['border_color'] ?? '#E0D8D0') ?>;
    
    --text-body: <?= htmlspecialchars($theme_colors['text_body'] ?? '#2D2D2D') ?>;
    --text-muted: <?= htmlspecialchars($theme_colors['text_muted'] ?? '#888888') ?>;
    --text-heading: <?= htmlspecialchars($theme_colors['text_heading'] ?? '#E87722') ?>;
    
    --sidebar-bg: <?= htmlspecialchars($theme_colors['sidebar_bg'] ?? '#1A1A1A') ?>;
    --sidebar-active: <?= htmlspecialchars($theme_colors['sidebar_active'] ?? '#1A1A1A') ?>;
    --sidebar-text: <?= htmlspecialchars($theme_colors['sidebar_text'] ?? '#888888') ?>;
    --sidebar-active-text: <?= htmlspecialchars($sidebarActiveText) ?>;
    --toggle-bg: <?= htmlspecialchars($theme_colors['sidebar_active'] ?? '#1A1A1A') ?>;
    --toggle-text: <?= htmlspecialchars($toggleText) ?>;
    --button-gradient-start: <?= htmlspecialchars($theme_colors['button_gradient_start'] ?? '#F58220') ?>;
    --button-gradient-end: <?= htmlspecialchars($theme_colors['button_gradient_end'] ?? '#E87722') ?>;
    --welcome-card-gradient-start: <?= htmlspecialchars($theme_colors['welcome_card_gradient_start'] ?? '#1d4ed8') ?>;
    --welcome-card-gradient-end: <?= htmlspecialchars($theme_colors['welcome_card_gradient_end'] ?? '#2563eb') ?>;
    --sidebar-width: <?= htmlspecialchars($theme_colors['sidebar_width'] ?? '260') ?>px;
    --sidebar-radius: <?= htmlspecialchars($theme_colors['sidebar_radius'] ?? '20') ?>px;
    --button-radius: <?= htmlspecialchars($theme_colors['button_radius'] ?? '8') ?>px;
    --button-height: <?= htmlspecialchars($theme_colors['button_height'] ?? '48') ?>px;
    --sidebar-button-height: <?= htmlspecialchars($theme_colors['sidebar_button_height'] ?? '48') ?>px;
    --sidebar-button-width: <?= htmlspecialchars($theme_colors['sidebar_button_width'] ?? '200') ?>px;
    --sidebar-button-radius: <?= htmlspecialchars($theme_colors['sidebar_button_radius'] ?? '8') ?>px;
    --font-family: <?= strip_tags($theme_colors['font_family'] ?? 'Inter, system-ui, sans-serif') ?>;
    --button-min-width: <?= htmlspecialchars($theme_colors['button_min_width'] ?? '120') ?>px;
}

/* Apply selected font-family directly to all elements */
* {
    font-family: var(--font-family) !important;
}
</style>
<?php
// Add the full Google Fonts library exactly as it is in the admin settings header
// This prevents 400 Bad Request errors for fonts that do not support certain weights.
echo '<link rel="preconnect" href="https://fonts.googleapis.com">' . "\n";
echo '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>' . "\n";
echo '<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&family=Roboto:wght@400;700&family=Open+Sans:wght@400;600;700&family=Montserrat:wght@400;600;700&family=Playfair+Display:wght@400;700&family=Dancing+Script&family=Pacifico&family=Rubik:wght@400;500;600&family=Orbitron:wght@400;700&family=Special+Elite&family=Fredoka+One&family=Quicksand:wght@400;600&family=Caveat&family=Bebas+Neue&family=Amatic+SC&family=Plus+Jakarta+Sans:wght@400;600;700&display=swap" rel="stylesheet">' . "\n";

$faviconUrl = get_favicon_url();
if ($faviconUrl):
    $faviconUrlEscaped = json_encode($faviconUrl);
    echo '<script>(function(){var link=document.querySelector("link[rel=\'icon\']")||document.createElement("link");link.rel="icon";link.type="image/png";link.href=' . $faviconUrlEscaped . ';if(!document.head.contains(link)){document.head.appendChild(link);} })();</script>';
endif;

$current_user = current_user();
$page_base = basename($_SERVER['PHP_SELF']);
$page_title = "Dashboard";
if (strpos($page_base, 'tickets') !== false) {
    if (isset($_GET['my'])) {
        $page_title = "My Tickets";
    } else if (isset($_GET['status'])) {
        $status = $_GET['status'];
        if ($status === 'pending') $page_title = "Pending Tickets";
        elseif ($status === 'open') $page_title = "Open Tickets";
        elseif ($status === 'hold') $page_title = "On Hold Tickets";
        elseif ($status === 'resolved') $page_title = "Resolved Tickets";
        else $page_title = "Tickets";
    } else {
        $page_title = "Tickets";
    }
}
elseif (strpos($page_base, 'accounts') !== false) $page_title = "Accounts";
elseif (strpos($page_base, 'departments') !== false) $page_title = "Departments";
elseif (strpos($page_base, 'categories') !== false) $page_title = "Concerns";
elseif (strpos($page_base, 'priorities') !== false) $page_title = "Priorities";
elseif (strpos($page_base, 'reports') !== false) $page_title = "Reports";
elseif (strpos($page_base, 'settings') !== false) $page_title = "Settings";
elseif (strpos($page_base, 'profile') !== false) $page_title = "Profile";
elseif (strpos($page_base, 'create_ticket') !== false) $page_title = "Create Ticket";
?>
<header class="top-header">
    <div class="header-content">
        <div class="header-left">
            <button id="sidebar-toggle" class="sidebar-toggle">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="12" x2="21" y2="12"></line><line x1="3" y1="6" x2="21" y2="6"></line><line x1="3" y1="18" x2="21" y2="18"></line></svg>
            </button>
            <h1 class="header-title"><?= $page_title ?></h1>
        </div>
        
        <div class="header-actions">
            <!-- Vertical Divider -->
            <div class="header-divider"></div>
            
            <!-- Notification Icon -->
            <div class="header-notif-wrapper">
                <button id="header-notif-btn" class="header-notif-btn" title="Notifications">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path></svg>
                    <span id="header-notif-count" class="header-notif-badge"></span>
                </button>
                <div id="header-notif-menu" class="header-notif-menu">
                    <div class="notif-header" style="display: flex; justify-content: space-between; align-items: center;">
                        <span>NOTIFICATIONS</span>
                        <a href="#" onclick="markAllNotificationsRead(event)" style="font-size: 13px; color: #ff4d4f; text-decoration: none; text-transform: none; font-weight: 600; padding: 2px 8px; border-radius: 4px; background: rgba(255,255,255,0.9);">Mark all read</a>
                    </div>
                    <div id="header-notif-list" class="notif-items"></div>
                    <a href="<?= (strpos($_SERVER['PHP_SELF'], 'it') !== false ? 'it_notifications.php' : (strpos($_SERVER['PHP_SELF'], 'admin') !== false ? 'admin_notifications.php' : 'user_notifications.php')) ?>" class="notif-footer">View all notifications</a>
                </div>
            </div>
            
            <!-- Profile Dropdown -->
            <div class="header-profile-wrapper">
                <button id="profile-btn" class="profile-btn" title="Profile">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                </button>
                <div id="profile-menu" class="profile-menu">
                    <?php
                        $currentUser = current_user();
                        if ($currentUser && in_array($currentUser['role'], ['admin', 'superadmin'])) {
                            $profileLink = 'admin_settings.php#account';
                        } elseif ($currentUser && $currentUser['role'] === 'it') {
                            $profileLink = 'it_profile.php';
                        } else {
                            $profileLink = 'user_profile.php';
                        }
                    ?>
                    <a href="<?= $profileLink ?>" class="profile-menu-item">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                        Profile
                    </a>
                    <a href="<?= strpos($_SERVER['PHP_SELF'], 'admin') !== false ? 'admin_settings.php' : '#' ?>" class="profile-menu-item">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>
                        Settings
                    </a>
                    <hr style="margin: 8px 0; border: 0; border-top: 1px solid #e5e7eb;">
                    <a href="#" onclick="showLogoutPrompt(event)" class="profile-menu-item logout">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                        Log out
                    </a>
                </div>
            </div>
        </div>
    </div>
</header>

<script>
    // Sidebar toggle functionality — responsive
    document.getElementById('sidebar-toggle').addEventListener('click', function() {
        if (window.innerWidth <= 1120) {
            // Mobile/tablet: overlay sidebar
            document.body.classList.toggle('sidebar-visible');
        } else {
            // Desktop: collapse sidebar
            document.body.classList.toggle('sidebar-collapsed');
        }
    });

    // Close sidebar overlay when clicking the backdrop
    document.addEventListener('click', function(e) {
        if (document.body.classList.contains('sidebar-visible') && e.target === document.body) {
            // Clicked the ::before backdrop pseudo-element area
        }
    });

    // Close mobile sidebar when clicking outside it
    window.addEventListener('click', function(e) {
        if (!document.body.classList.contains('sidebar-visible')) return;
        const sidebar = document.querySelector('.sidebar');
        const toggle = document.getElementById('sidebar-toggle');
        if (sidebar && !sidebar.contains(e.target) && !toggle.contains(e.target)) {
            document.body.classList.remove('sidebar-visible');
        }
    });

    // Notification dropdown toggle
    document.getElementById('header-notif-btn').addEventListener('click', function(e) {
        e.preventDefault();
        e.stopPropagation();
        const menu = document.getElementById('header-notif-menu');
        const isOpen = menu.classList.contains('open');
        
        // Close other menus
        document.getElementById('profile-menu').classList.remove('open');
        
        if (isOpen) {
            menu.classList.remove('open');
        } else {
            menu.classList.add('open');
            loadHeaderNotifications();
        }
    });

    // Close notification menu when clicking outside
    document.addEventListener('click', function(e) {
        const wrapper = document.querySelector('.header-notif-wrapper');
        const menu = document.getElementById('header-notif-menu');
        if (wrapper && !wrapper.contains(e.target)) {
            menu.classList.remove('open');
        }
    });

    // Load and display notifications in header panel
    function loadHeaderNotifications() {
        fetch('../public/get_notifications.php')
            .then(r => r.json())
            .then(data => {
                const listContainer = document.getElementById('header-notif-list');
                const notifList = data.notifications || [];
                
                if (notifList.length === 0) {
                    listContainer.innerHTML = '<div style="padding: 30px; text-align: center; color: #9ca3af; font-size: 14px;">No notifications</div>';
                    return;
                }
                
                // FIFO: Show only the 5 latest notifications
                listContainer.innerHTML = notifList.slice(0, 5).map(n => {
                    const time = formatTime(n.created_at);
                    return `
                        <div class="notif-item ${!n.is_read ? 'unread' : ''}" onclick="markNotifRead(${n.id}, '${n.url}', this)">
                            <div class="notif-avatar"></div>
                            <div class="notif-content">
                                <div class="notif-message">${escapeHtml(n.message)}</div>
                                <div class="notif-time">${time}</div>
                            </div>
                        </div>
                    `;
                }).join('');
            }).catch(e => console.error(e));
    }

    // Format time for display
    function formatTime(datetime) {
        const now = new Date();
        const then = new Date(datetime);
        const diffMs = now - then;
        const diffMins = Math.floor(diffMs / 60000);
        const diffHours = Math.floor(diffMs / 3600000);
        const diffDays = Math.floor(diffMs / 86400000);
        
        if (diffMins < 1) return 'Just now';
        if (diffMins < 60) return diffMins + 'm ago';
        if (diffHours < 24) return diffHours + 'h ago';
        if (diffDays < 7) {
            if (diffDays === 1) return 'Yesterday, ' + then.toLocaleTimeString('en-US', {hour: '2-digit', minute: '2-digit'});
            return diffDays + 'd ago';
        }
        return then.toLocaleDateString() + ' ' + then.toLocaleTimeString('en-US', {hour: '2-digit', minute: '2-digit'});
    }

    // Escape HTML for safety
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    // Mark notification as read and navigate if URL exists
    async function markNotifRead(notifId, url, element = null) {
        // Remove unread styling instantly for immediate feedback
        if (element) {
            element.classList.remove('unread');
        }

        // Hide the menu immediately when an item is clicked
        const menu = document.getElementById('header-notif-menu');
        if (menu) menu.classList.remove('open');
        
        try {
            const response = await fetch('../public/mark_notification_read.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'id=' + notifId
            });
            const data = await response.json();
            
            if (!data.ok) {
                console.error("Failed to mark as read in DB");
            }
        } catch (err) {
            console.error('Error marking notif read:', err);
        }
        
        // Navigate or sync after fetch completes
        if (url && url !== '#') {
            window.location.href = url;
        } else {
            syncHeaderNotifications();
        }
    }

    // Mark all notifications as read
    async function markAllNotificationsRead(event) {
        event.preventDefault();
        event.stopPropagation();
        
        try {
            const response = await fetch('../public/mark_notification_read.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'all=true'
            });
            const data = await response.json();
            
            if (data.ok) {
                // Instantly update UI for dropdown components
                document.querySelectorAll('.notif-item.unread').forEach(el => el.classList.remove('unread'));
                syncHeaderNotifications();
                
                // If on the full notifications page, clean up visually there too
                document.querySelectorAll('.notif-full-item.unread').forEach(el => el.classList.remove('unread'));
            }
        } catch (err) {
            console.error('Error marking all as read:', err);
        }
    }

    // Force refresh when user navigates back (BFCache fix)
    window.addEventListener('pageshow', function (event) {
        if (event.persisted) {
            window.location.reload();
        }
    });

    // View all notifications - now handled by links
    function viewAllNotifications(e) {
        // legacy placeholder
    }

    // Profile dropdown toggle
    document.getElementById('profile-btn').addEventListener('click', function(e) {
        e.preventDefault();
        e.stopPropagation();
        const menu = document.getElementById('profile-menu');
        
        // Close other menus
        document.getElementById('header-notif-menu').classList.remove('open');
        
        menu.classList.toggle('open');
    });

    // Close profile menu when clicking outside
    document.addEventListener('click', function(e) {
        const wrapper = document.querySelector('.header-profile-wrapper');
        if (wrapper && !wrapper.contains(e.target)) {
            document.getElementById('profile-menu').classList.remove('open');
        }
    });

    // Sync header and sidebar notifications
    function syncHeaderNotifications() {
        fetch('../public/get_notifications.php')
            .then(r => r.json())
            .then(data => {
                const count = data.count || 0;
                const headerBadge = document.getElementById('header-notif-count');
                if (headerBadge) {
                    // Set text content to empty string if count is 0 to hide the badge via CSS :not(:empty)
                    headerBadge.textContent = count > 0 ? ' ' : '';
                }
            }).catch(e => console.error(e));
    }

    // Initial sync and periodic updates
    syncHeaderNotifications();
    setInterval(syncHeaderNotifications, 10000);

    // Navigation group toggle with persistence
    document.addEventListener('DOMContentLoaded', function() {
        const navGroups = document.querySelectorAll('.nav-group');
        navGroups.forEach(function(navGroup) {
            const toggle = navGroup.querySelector('.nav-group-toggle');
            const groupId = 'nav-group-' + Array.from(navGroups).indexOf(navGroup); // Simple ID based on position

            // Check saved state
            const savedState = localStorage.getItem(groupId);
            if (savedState === 'expanded') {
                navGroup.classList.add('active');
            }

            // Toggle handler
            toggle.addEventListener('click', function(e) {
                e.preventDefault();
                navGroup.classList.toggle('active');
                const isActive = navGroup.classList.contains('active');
                localStorage.setItem(groupId, isActive ? 'expanded' : 'collapsed');
            });
        });
    });
</script>

<script>
// apply theme colors to inline styles that use original hardcoded values
(function(){
    document.addEventListener('DOMContentLoaded', function(){
        const theme = <?= json_encode($theme_colors) ?>;
        const mapping = {
            '#3b82f6': theme.color1,
            '#00A99D': theme.color2,
            '#0072CE': theme.color3,
            // fallback colors used for success/warning/etc
            '#dcfce7': theme.color1 + '22', // light variant
            '#166534': theme.color1,
            '#f1f5f9': '#ffffff',
            '#64748b': '#6b7280'
        };
        document.querySelectorAll('[style]').forEach(function(el){
            const style = el.style;
            ['background','backgroundColor','color','borderColor','borderLeftColor'].forEach(function(prop){
                if(style[prop]){
                    Object.keys(mapping).forEach(function(orig){
                        const newc = mapping[orig];
                        if(style[prop].toLowerCase().includes(orig.toLowerCase())){
                            style[prop] = style[prop].replace(new RegExp(orig,'gi'), newc);
                        }
                    });
                }
            });
        });
    });
})();
</script>

<?php include_once 'confirm_modal.php'; ?>

<?php
// Security Question Setup Reminder
// Only show for user/it roles and not on profile pages (where they set it up)
if ($current_user && in_array($current_user['role'], ['user', 'it'])) {
    $sq_page = ($current_user['role'] === 'user') ? 'user_profile.php' : 'it_profile.php';
    $is_profile_page = (strpos($page_base, 'profile') !== false);
    
    if (!$is_profile_page) {
        try {
            $sq_check = $pdo->prepare("SELECT COUNT(*) FROM user_security_answers WHERE user_id = ?");
            $sq_check->execute([$current_user['id']]);
            $sq_count = $sq_check->fetchColumn();
            $needs_sq_setup = ($sq_count < 3);
        } catch (Exception $e) {
            $needs_sq_setup = false;
        }
        
        if ($needs_sq_setup):
?>
<!-- Security Question Setup Reminder Modal -->
<div id="sq-reminder-overlay" style="
    position: fixed; top: 0; left: 0; width: 100%; height: 100%;
    background: rgba(0,0,0,0.6); backdrop-filter: blur(4px);
    z-index: 99999; display: flex; justify-content: center; align-items: center;
">
    <div style="
        background: #fff; border-radius: 20px; padding: 40px; width: 480px; max-width: 92vw;
        box-shadow: 0 25px 60px rgba(0,0,0,0.25); text-align: center;
        animation: sqPopIn 0.3s ease-out;
    ">
        <style>
            @keyframes sqPopIn { from { transform: scale(0.9) translateY(20px); opacity: 0; } to { transform: scale(1) translateY(0); opacity: 1; } }
            @keyframes sqPulse { 0%, 100% { transform: scale(1); } 50% { transform: scale(1.05); } }
        </style>
        <!-- Shield Icon -->
        <div style="
            width: 72px; height: 72px; border-radius: 50%;
            background: linear-gradient(135deg, #fef3c7, #fde68a);
            display: flex; align-items: center; justify-content: center;
            margin: 0 auto 20px;
        ">
            <svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="#d97706" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                <line x1="12" y1="8" x2="12" y2="12"></line>
                <line x1="12" y1="16" x2="12.01" y2="16"></line>
            </svg>
        </div>
        
        <h2 style="font-size: 22px; font-weight: 800; color: #1e293b; margin: 0 0 8px;">Security Setup Required</h2>
        <p style="font-size: 14px; color: #64748b; line-height: 1.7; margin: 0 0 20px;">
            Your account doesn't have security questions configured yet. This is required to protect your account and enable password recovery.
        </p>
        
        <div style="
            background: #fffbeb; border: 1px solid #fde68a; border-radius: 12px;
            padding: 16px; margin-bottom: 24px; text-align: left;
        ">
            <div style="font-size: 13px; font-weight: 700; color: #92400e; margin-bottom: 8px;">
                📋 How to set up:
            </div>
            <ol style="margin: 0; padding-left: 18px; font-size: 13px; color: #78350f; line-height: 1.8;">
                <li>Go to your <strong>Profile</strong> page</li>
                <li>Click the <strong>"Security Q&A"</strong> tab on the left sidebar</li>
                <li>Select <strong>3 different security questions</strong></li>
                <li>Provide your answers and click <strong>Save</strong></li>
            </ol>
        </div>
        
        <a href="<?= $sq_page ?>?section=secqa" style="
            display: inline-block; padding: 14px 40px;
            background: linear-gradient(135deg, var(--primary-color, #E87722), var(--primary-dark, #C9631A));
            color: #fff; border-radius: 12px; font-weight: 700; font-size: 15px;
            text-decoration: none; letter-spacing: 0.5px;
            transition: all 0.2s; box-shadow: 0 4px 15px rgba(232,119,34,0.3);
            animation: sqPulse 2s ease-in-out infinite;
        " onmouseover="this.style.transform='translateY(-2px)';this.style.boxShadow='0 8px 25px rgba(232,119,34,0.4)'" 
           onmouseout="this.style.transform='';this.style.boxShadow='0 4px 15px rgba(232,119,34,0.3)'">
            Proceed to Setup →
        </a>
        
        <p style="font-size: 11px; color: #94a3b8; margin: 16px 0 0;">This is a one-time setup to help secure your account.</p>
    </div>
</div>
<?php
        endif;
    }
}
?>
