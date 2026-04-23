<?php
// Determine current page based on current script name
$current_page = basename($_SERVER['PHP_SELF']);
?>

<aside class="sidebar">
    <div class="sidebar-header">
        <a href="dashboard_superadmin.php" class="sidebar-logo" style="justify-content: center;">
            <?php
                require_once __DIR__ . '/../config/functions.php';
                $logoUrl = get_logo_url();
                if ($logoUrl) {
                    echo '<img src="' . htmlspecialchars($logoUrl) . '" alt="Logo" style="height: 70px; width: auto; max-width: 100%;">';
                } else {
                    echo '<span style="font-weight:bold;">SUPER ADMIN</span>';
                }
            ?>
        </a>
        <div class="admin-label">SUPER ADMIN</div>
    </div>
    <div style="display: flex; flex-direction: column; height: calc(100% - 90px);">
        <div class="sidebar-section-header">Admin Sections</div>
        <ul class="sidebar-nav" style="flex-grow: 1;">
            <li>
                <a href="dashboard_superadmin.php" class="<?= $current_page == 'dashboard_superadmin.php' ? 'active' : '' ?>" data-tooltip="Dashboard">
                    <!-- same dashboard icon -->
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect></svg>
                    <span>Dashboard</span>
                </a>
            </li>
            <!-- reuse all admin links since superadmin can access everything -->
            <li>
                <a href="admin_tickets.php" class="<?= $current_page == 'admin_tickets.php' ? 'active' : '' ?>" data-tooltip="Tickets">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 9a3 3 0 0 1 3-3h14a3 3 0 0 1 3 3v6a3 3 0 0 1-3 3H5a3 3 0 0 1-3-3V9z"></path><path d="M9 6v12"></path><path d="M15 6v12"></path></svg>
                    <span>Tickets</span>
                </a>
            </li>
            <li>
                <a href="admin_accounts.php" class="<?= $current_page == 'admin_accounts.php' ? 'active' : '' ?>" data-tooltip="Accounts">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                    <span>Accounts</span>
                </a>
            </li>
            <li>
                <a href="admin_departments.php" class="<?= $current_page == 'admin_departments.php' ? 'active' : '' ?>" data-tooltip="Departments">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>
                    <span>Departments</span>
                </a>
            </li>
            <li>
                <a href="admin_categories.php" class="<?= $current_page == 'admin_categories.php' ? 'active' : '' ?>" data-tooltip="Concerns">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"></path></svg>
                    <span>Concerns</span>
                </a>
            </li>
            <li>
                <a href="admin_priorities.php" class="<?= $current_page == 'admin_priorities.php' ? 'active' : '' ?>" data-tooltip="Priorities">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"></path></svg>
                    <span>Priorities</span>
                </a>
            </li>
            <li>
                <a href="admin_reports.php" class="<?= $current_page == 'admin_reports.php' ? 'active' : '' ?>" data-tooltip="Reports">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"></line><line x1="12" y1="20" x2="12" y2="4"></line><line x1="6" y1="20" x2="6" y2="14"></line></svg>
                    <span>Reports</span>
                </a>
            </li>
            <li>
                <a href="admin_settings.php" class="<?= $current_page == 'admin_settings.php' ? 'active' : '' ?>" data-tooltip="Settings">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>
                    <span>Settings</span>
                </a>
            </li>
        </ul>
    </div>
</aside>