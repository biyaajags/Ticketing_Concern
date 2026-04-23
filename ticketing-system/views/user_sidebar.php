<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<aside class="sidebar">
    <div class="sidebar-header">
        <a href="dashboard_user.php" class="sidebar-logo" style="justify-content: center;">
            <?php
                require_once __DIR__ . '/../config/functions.php';
                $logoUrl = get_logo_url();
                if ($logoUrl) {
                    echo '<img src="' . htmlspecialchars($logoUrl) . '" alt="Logo" style="height: 70px; width: auto; max-width: 100%;">';
                } else {
                    echo '<span style="font-weight:bold;">APP</span>';
                }
            ?>
        </a>
        <div class="admin-label" style="background: linear-gradient(to right, var(--theme-accent), var(--theme-secondary));">STAFFS</div>
    </div>
    <div style="display: flex; flex-direction: column; height: calc(100% - 90px);">
        <div class="sidebar-section-header">Staff Sections</div>
        <ul class="sidebar-nav" style="flex-grow: 1;">
            <li>
                <a href="dashboard_user.php" class="<?= $current_page == 'dashboard_user.php' ? 'active' : '' ?>" data-tooltip="Dashboard">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect></svg>
                    <span>Dashboard</span>
                </a>
            </li>
            <li>
                <a href="user_create_ticket.php" class="<?= $current_page == 'user_create_ticket.php' ? 'active' : '' ?>" data-tooltip="Create">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                    <span>Submit Concern</span>
                </a>
            </li>
            <li>
                <a href="user_tickets.php" class="<?= $current_page == 'user_tickets.php' ? 'active' : '' ?>" data-tooltip="My Tickets">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>
                    <span>My Tickets</span>
                </a>
            </li>
            <li>
                <a href="user_profile.php" class="<?= $current_page == 'user_profile.php' ? 'active' : '' ?>" data-tooltip="Profile">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                    <span>Profile</span>
                </a>
            </li>
        </ul>
    </div>
</aside>
