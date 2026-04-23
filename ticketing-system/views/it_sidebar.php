<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<aside class="sidebar">
    <div class="sidebar-header">
        <a href="dashboard_it.php" class="sidebar-logo" style="justify-content: center;">
            <?php
                require_once __DIR__ . '/../config/functions.php';
                $logoUrl = get_logo_url();
                if ($logoUrl) {
                    echo '<img src="' . htmlspecialchars($logoUrl) . '" alt="Logo" style="height: 70px; width: auto; max-width: 100%;">';
                } else {
                    echo '<span style="font-weight:bold;">IT</span>';
                }
            ?>
        </a>
        <div class="admin-label" style="background: linear-gradient(to right, var(--theme-secondary), var(--theme-accent));">IT STAFF</div>
    </div>
    <div style="display: flex; flex-direction: column; height: calc(100% - 90px);">
        <div class="sidebar-section-header">Staff Sections</div>
        <ul class="sidebar-nav" style="flex-grow: 1;">
            <li>
                <a href="dashboard_it.php" class="<?= $current_page == 'dashboard_it.php' ? 'active' : '' ?>" data-tooltip="Dashboard">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect></svg>
                    <span>Dashboard</span>
                </a>
            </li>
            <li class="nav-group">
                <a href="#" class="nav-group-toggle" data-tooltip="Tickets">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 9a3 3 0 0 1 3-3h14a3 3 0 0 1 3 3v6a3 3 0 0 1-3 3H5a3 3 0 0 1-3-3V9z"></path><path d="M9 6v12"></path><path d="M15 6v12"></path></svg>
                    <span>Tickets</span>
                    <svg class="nav-arrow" xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>
                </a>
                <ul class="nav-submenu">
                    <li>
                        <a href="it_tickets.php?status=pending" class="<?= $current_page == 'it_tickets.php' && ($_GET['status']??'') == 'pending' && !isset($_GET['my']) ? 'active' : '' ?>" data-tooltip="Pending Tickets">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><path d="M12 6v6l4 2"></path></svg>
                            <span>Pending</span>
                        </a>
                    </li>
                    <li>
                        <a href="it_tickets.php?status=open" class="<?= $current_page == 'it_tickets.php' && ($_GET['status']??'') == 'open' && !isset($_GET['my']) ? 'active' : '' ?>" data-tooltip="Open Tickets">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"></path><path d="M12 17h.01"></path></svg>
                            <span>Open</span>
                        </a>
                    </li>
                    <li>
                        <a href="it_tickets.php?status=hold" class="<?= $current_page == 'it_tickets.php' && ($_GET['status']??'') == 'hold' && !isset($_GET['my']) ? 'active' : '' ?>" data-tooltip="On Hold Tickets">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 15v4a3 3 0 0 0 3 3l4-9a3.9 3.9 0 0 0-1-4.4"></path><path d="M14 12a2 2 0 0 0 2-2V5a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v5a2 2 0 0 0 2 2z"></path></svg>
                            <span>On Hold</span>
                        </a>
                    </li>
                    <li>
                        <a href="it_tickets.php?status=resolved" class="<?= $current_page == 'it_tickets.php' && ($_GET['status']??'') == 'resolved' && !isset($_GET['my']) ? 'active' : '' ?>" data-tooltip="Resolved Tickets">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                            <span>Resolved</span>
                        </a>
                    </li>
                </ul>
            </li>
            <li>
                <a href="it_tickets.php?my=1" class="<?= $current_page == 'it_tickets.php' && isset($_GET['my']) ? 'active' : '' ?>" data-tooltip="My Tickets">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14,2 14,8 20,8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10,9 9,9 8,9"></polyline></svg>
                    <span>My Tickets</span>
                </a>
            </li>
            <li>
                <a href="it_profile.php" class="<?= $current_page == 'it_profile.php' ? 'active' : '' ?>" data-tooltip="Profile">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                    <span>Profile</span>
                </a>
            </li>
        </ul>
    </div>
</aside>
