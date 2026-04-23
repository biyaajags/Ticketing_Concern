<?php
require_once __DIR__ . '/../config/functions.php';
require_login();
require_role('admin');

$pdo = get_pdo();
$user = current_user();
$msg = '';

// Check for pending ticket escalations
check_pending_ticket_escalation();

// Handle Quick Assign (from pending to IT)
if (isset($_POST['quick_assign_ticket_id']) && isset($_POST['quick_assign_to'])) {
    $tid = intval($_POST['quick_assign_ticket_id']);
    $assignee_id = intval($_POST['quick_assign_to']);
    
    // Get current ticket status and info
    $ticket_check = $pdo->prepare("SELECT status, user_id, title FROM tickets WHERE id = ?");
    $ticket_check->execute([$tid]);
    $ticket = $ticket_check->fetch();
    
    if ($ticket) {
        // If ticket is pending, assign and change to open; otherwise just assign
        $new_status = ($ticket['status'] === 'pending') ? 'open' : $ticket['status'];
        $stmt = $pdo->prepare("UPDATE tickets SET assigned_to = ?, status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
        $stmt->execute([$assignee_id, $new_status, $tid]);
        
        $admin_user = current_user();
        $ticket_title = !empty($ticket['title']) ? $ticket['title'] : 'Ticket #' . $tid;
        $title_preview = substr($ticket_title, 0, 40) . (strlen($ticket_title) > 40 ? '...' : '');
        
        // Notify assigned IT member
        create_notification(
            $assignee_id, 
            $admin_user['id'], 
            'ticket_assigned', 
            "Ticket assigned to you: " . $title_preview, 
            "it_ticket_detail.php?id=$tid", 
            $tid
        );
        
        // Notify user (ticket requester) that their ticket was assigned
        create_notification(
            $ticket['user_id'],
            $admin_user['id'],
            'ticket_assigned_to_user',
            "Your ticket has been assigned to an IT specialist: " . $title_preview,
            "user_ticket_detail.php?id=" . $tid,
            $tid
        );
        
        // Notify other admins and superadmins
        $admins_stmt = $pdo->prepare("SELECT id FROM users WHERE role IN ('admin', 'superadmin') AND id != ?");
        $admins_stmt->execute([$admin_user['id']]);
        $admins = $admins_stmt->fetchAll();
        
        foreach ($admins as $admin) {
            create_notification(
                $admin['id'],
                $admin_user['id'],
                'ticket_update',
                "Ticket #$tid assigned - " . $title_preview,
                "admin_tickets.php",
                $tid
            );
        }
    }
    header("Location: admin_tickets.php?msg=Ticket%20#$tid%20assigned");
    exit;
}

// Handle Updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_ticket'])) {
    $tid = $_POST['ticket_id'];
    $status = $_POST['status'];
    $priority = $_POST['priority_id'];
    $assigned = $_POST['assigned_to'] ?: null;
    $category = $_POST['category_id'] ?: null;

    // Get current ticket data before update
    $ticket_before = $pdo->prepare("SELECT assigned_to, status, user_id, title FROM tickets WHERE id = ?");
    $ticket_before->execute([$tid]);
    $old_ticket = $ticket_before->fetch();

    $stmt = $pdo->prepare("UPDATE tickets SET status=?, priority_id=?, assigned_to=?, category_id=?, updated_at=CURRENT_TIMESTAMP WHERE id=?");
    $stmt->execute([$status, $priority, $assigned, $category, $tid]);
    
    // Get updated ticket for notifications
    $ticket_after = $pdo->prepare("SELECT id, title, user_id FROM tickets WHERE id = ?");
    $ticket_after->execute([$tid]);
    $new_ticket = $ticket_after->fetch();
    
    $admin_user = current_user();
    $ticket_title = !empty($new_ticket['title']) ? $new_ticket['title'] : 'Ticket #' . $tid;
    $title_preview = substr($ticket_title, 0, 40) . (strlen($ticket_title) > 40 ? '...' : '');
    $title_preview_short = substr($ticket_title, 0, 30) . (strlen($ticket_title) > 30 ? '...' : '');
    
    // Notify user (requester) if ticket was assigned
    if ($assigned && $assigned != $old_ticket['assigned_to']) {
        create_notification(
            $new_ticket['user_id'],
            $admin_user['id'],
            'ticket_assigned_to_user',
            "Your ticket has been assigned to an IT specialist: " . $title_preview,
            "user_ticket_detail.php?id=" . $tid,
            $tid
        );
    }
    
    // Notify assigned IT if assignment changed
    if ($assigned && $assigned != $old_ticket['assigned_to']) {
        create_notification(
            $assigned,
            $admin_user['id'],
            'ticket_assigned',
            "Ticket assigned to you by admin: " . $title_preview,
            "it_ticket_detail.php?id=$tid",
            $tid
        );
    }
    
    // Notify admins and superadmins of ticket update
    $admins_stmt = $pdo->prepare("SELECT id FROM users WHERE role IN ('admin', 'superadmin') AND id != ?");
    $admins_stmt->execute([$admin_user['id']]);
    $admins = $admins_stmt->fetchAll();
    
    foreach ($admins as $admin) {
        $activity = [];
        if ($status !== $old_ticket['status']) {
            $activity[] = "Status changed to " . ucfirst($status);
        }
        if ($assigned !== $old_ticket['assigned_to']) {
            $activity[] = "Reassigned";
        }
        if (!empty($activity)) {
            create_notification(
                $admin['id'],
                $admin_user['id'],
                'ticket_update',
                implode(", ", $activity) . " - Ticket #$tid: " . $title_preview_short,
                "admin_tickets.php",
                $tid
            );
        }
    }
    
    header("Location: admin_tickets.php?msg=Ticket #$tid updated");
    exit;
}

// Handle Archive
if (isset($_GET['archive'])) {
    $stmt = $pdo->prepare("UPDATE tickets SET is_archived = 1 WHERE id = ?");
    $stmt->execute([$_GET['archive']]);
    header("Location: admin_tickets.php?msg=Ticket #{$_GET['archive']} archived"); exit;
}

// Handle Restore
if (isset($_GET['restore'])) {
    $stmt = $pdo->prepare("UPDATE tickets SET is_archived = 0 WHERE id = ?");
    $stmt->execute([$_GET['restore']]);
    header("Location: admin_tickets.php?msg=Ticket #{$_GET['restore']} restored"); exit;
}

// Filters
$f_status = $_GET['status'] ?? '';
$f_priority = $_GET['priority'] ?? '';
$f_dept = $_GET['dept'] ?? '';
$f_search = $_GET['search'] ?? '';
$f_date_start = $_GET['date_start'] ?? '';
$f_date_end = $_GET['date_end'] ?? '';
$f_view = $_GET['view'] ?? 'all'; // 'active', 'archived', or 'all'
$f_sort = $_GET['sort'] ?? 'date_new'; // 'date_new', 'date_old', 'alpha_asc', 'alpha_desc', 'priority'

$where = " WHERE 1=1";
if ($f_view === 'archived') {
    $where = " WHERE t.is_archived = 1";
} elseif ($f_view === 'active') {
    $where = " WHERE t.is_archived = 0";
}
$params = [];

// NOTE: Admin sees ALL tickets from ALL departments
// Previously: department restriction for normal admins (removed to show all tickets)

if ($f_status) { $where .= " AND t.status = ? "; $params[] = $f_status; }
if ($f_priority) { $where .= " AND t.priority_id = ? "; $params[] = $f_priority; }
if ($f_dept) { $where .= " AND t.department_id = ? "; $params[] = $f_dept; }
if ($f_date_start) { $where .= " AND DATE(t.created_at) >= ? "; $params[] = $f_date_start; }
if ($f_date_end) { $where .= " AND DATE(t.created_at) <= ? "; $params[] = $f_date_end; }
if ($f_search) {
    $where .= " AND (t.id = ? OR u.name LIKE ? OR t.title LIKE ?) ";
    $params[] = is_numeric($f_search) ? $f_search : -1;
    $params[] = "%$f_search%";
    $params[] = "%$f_search%";
}

// Pagination
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

// Count total for pagination
$where_count = " WHERE 1=1";
if ($f_view === 'archived') {
    $where_count = " WHERE t.is_archived = 1";
} elseif ($f_view === 'active') {
    $where_count = " WHERE t.is_archived = 0";
}
// note: $where already contains department restriction for admins
$where_count .= str_replace('WHERE 1=1', '', $where);
$count_sql = "SELECT COUNT(*) FROM tickets t JOIN users u ON t.user_id = u.id $where";
$count_stmt = $pdo->prepare($count_sql);
$count_stmt->execute($params);
$total_rows = $count_stmt->fetchColumn();
$total_pages = ceil($total_rows / $limit);

// Build ORDER BY clause based on sort selection
$order_by = "ORDER BY ";
switch ($f_sort) {
    case 'date_old':
        $order_by .= "t.created_at ASC";
        break;
    case 'alpha_asc':
        $order_by .= "u.name ASC, t.created_at DESC";
        break;
    case 'alpha_desc':
        $order_by .= "u.name DESC, t.created_at DESC";
        break;
    case 'priority':
        $order_by .= "p.ranking ASC, t.created_at DESC";
        break;
    case 'date_new':
    default:
        $order_by .= "t.created_at DESC";
}

$sql = "SELECT t.*, u.name as requester, d.name as dept_name, p.name as priority_name, p.color_code, it.name as it_name 
        FROM tickets t 
        JOIN users u ON t.user_id = u.id 
        LEFT JOIN departments d ON t.department_id = d.id 
        LEFT JOIN priorities p ON t.priority_id = p.id 
        LEFT JOIN users it ON t.assigned_to = it.id
        $where 
        $order_by
        LIMIT $limit OFFSET $offset";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$tickets = $stmt->fetchAll();

$priorities = $pdo->query("SELECT * FROM priorities ORDER BY ranking ASC")->fetchAll();
$depts = $pdo->query("SELECT * FROM departments ORDER BY name ASC")->fetchAll();
$categories = $pdo->query("SELECT * FROM categories ORDER BY type ASC, name ASC")->fetchAll();
$it_staff = $pdo->query("SELECT id, name FROM users WHERE role IN ('it', 'admin')")->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ticket Management - Admin Panel</title>
    <link rel="stylesheet" href="../public/styles.css">
    <style>
        .filter-panel { background: #fff; padding: 20px; border-radius: 12px; margin-bottom: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .filter-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 15px; }
        .filter-group label { display: block; font-size: 11px; font-weight: 700; color: #64748b; margin-bottom: 5px; text-transform: uppercase; }
        .filter-group input, .filter-group select { width: 100%; padding: 8px; border: 1px solid #e2e8f0; border-radius: 6px; font-size: 13px; }
        .filter-panel .filter-group:last-child { display: flex; flex-wrap: wrap; align-items: flex-end; gap: 10px; }
        .filter-panel .filter-group:last-child .btn-primary,
        .filter-panel .filter-group:last-child a.btn-primary {
            min-width: 0 !important;
            padding: 8px 14px !important;
            font-size: 13px !important;
        }
        .filter-panel .filter-group:last-child input[type="hidden"] {
            display: none;
        }
    </style>
</head>
<body class="dashboard-body">
    <?php include 'header.php'; ?>
    <div class="dashboard-layout">
        <?php
            $u = current_user();
            if ($u && $u['role'] === 'superadmin') include 'superadmin_sidebar.php';
            else include 'admin_sidebar.php';
        ?>
        
        <main class="main-content">
            <header class="content-header">
                <h1 class="content-title">Ticket Management</h1>
                <div class="view-toggle">
                    <a href="?view=all" class="toggle-btn <?= $f_view === 'all' ? 'active' : '' ?>">All</a>
                    <a href="?view=active" class="toggle-btn <?= $f_view === 'active' ? 'active' : '' ?>">Active</a>
                    <a href="?view=archived" class="toggle-btn <?= $f_view === 'archived' ? 'active' : '' ?>">Archived</a>
                </div>
            </header>

            <div class="filter-panel">
                <form method="GET">
                    <div class="filter-grid">
                        <div class="filter-group">
                            <label>Search</label>
                            <input type="text" name="search" value="<?= htmlspecialchars($f_search) ?>" placeholder="ID, Name, Title...">
                        </div>
                        <div class="filter-group">
                            <label>Status</label>
                            <select name="status">
                                <option value="">All</option>
                                <option value="pending" <?= $f_status == 'pending' ? 'selected' : '' ?>>Pending</option>
                                <option value="open" <?= $f_status == 'open' ? 'selected' : '' ?>>Open</option>
                                <option value="hold" <?= $f_status == 'hold' ? 'selected' : '' ?>>Hold</option>
                                <option value="in_progress" <?= $f_status == 'in_progress' ? 'selected' : '' ?>>In Progress</option>
                                <option value="resolved" <?= $f_status == 'resolved' ? 'selected' : '' ?>>Resolved</option>
                            </select>
                        </div>
                        <div class="filter-group">
                            <label>Priority</label>
                            <select name="priority">
                                <option value="">All</option>
                                <?php foreach($priorities as $p): ?>
                                    <option value="<?= $p['id'] ?>" <?= $f_priority == $p['id'] ? 'selected' : '' ?>><?= htmlspecialchars($p['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="filter-group">
                            <label>Department</label>
                            <select name="dept">
                                <option value="">All</option>
                                <?php foreach($depts as $d): ?>
                                    <option value="<?= $d['id'] ?>" <?= $f_dept == $d['id'] ? 'selected' : '' ?>><?= htmlspecialchars($d['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="filter-group">
                            <label>From</label>
                            <input type="date" name="date_start" value="<?= $f_date_start ?>">
                        </div>
                        <div class="filter-group">
                            <label>Sort By</label>
                            <select name="sort">
                                <option value="date_new" <?= $f_sort == 'date_new' ? 'selected' : '' ?>>Date (Newest)</option>
                                <option value="date_old" <?= $f_sort == 'date_old' ? 'selected' : '' ?>>Date (Oldest)</option>
                                <option value="alpha_asc" <?= $f_sort == 'alpha_asc' ? 'selected' : '' ?>>Name (A-Z)</option>
                                <option value="alpha_desc" <?= $f_sort == 'alpha_desc' ? 'selected' : '' ?>>Name (Z-A)</option>
                                <option value="priority" <?= $f_sort == 'priority' ? 'selected' : '' ?>>Priority</option>
                            </select>
                        </div>
                        <div class="filter-group" style="display: flex; align-items: flex-end; gap: 5px;">
                            <input type="hidden" name="view" value="<?= htmlspecialchars($f_view) ?>">
                            <button type="submit" class="btn-primary" style="margin:0; padding: 8px 15px;">Filter</button>
                            <a href="admin_tickets.php" class="btn-primary" style="margin:0; padding: 8px 15px; background: #64748b; text-decoration: none;">Clear</a>
                        </div>
                    </div>
                </form>
            </div>

            <div class="card">
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>REQUESTER</th>
                                <th>DEPT</th>
                                <th>CONCERN</th>
                                <th>PRIORITY</th>
                                <th>STATUS</th>
                                <th>ASSIGNED</th>
                                <th>ACTIONS</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tickets as $t): ?>
                                <tr>
                                    <td style="font-weight: 700;">#<?= $t['id'] ?></td>
                                    <td>
                                        <div style="font-size: 14px; font-weight: 600;"><?= htmlspecialchars($t['requester']) ?></div>
                                        <div style="font-size: 12px; color: #64748b;"><?= htmlspecialchars($t['title']) ?></div>
                                    </td>
                                    <td style="font-size: 13px;"><?= htmlspecialchars($t['dept_name'] ?: 'N/A') ?></td>
                                    <td style="font-size: 13px; color: #64748b;">
                                        <?= htmlspecialchars(strlen($t['description']) > 50 ? substr($t['description'], 0, 50) . '...' : $t['description']) ?>
                                    </td>
                                    <td>
                                        <?php if ($t['priority_name']): ?>
                                        <span class="priority-badge" style="background: <?= $t['color_code'] ?>20; color: <?= $t['color_code'] ?>; border-color: <?= $t['color_code'] ?>;">
                                            <?= htmlspecialchars($t['priority_name']) ?>
                                        </span>
                                        <?php else: ?>
                                        <span style="font-size:12px; color:#94a3b8; font-style:italic;">Not Set</span>
                                        <?php endif; ?>
                                        <?php if ($t['priority_escalated']): ?>
                                        <span style="display:inline-block; margin-top:4px; font-size:11px; background:#fef2f2; color:#dc2626; border:1px solid #fecaca; border-radius:10px; padding:2px 7px; font-weight:700;">⚠ Auto-Escalated</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?= $t['status'] ?>"><?= strtoupper(str_replace('_', ' ', $t['status'])) ?></span>
                                    </td>
                                    <td style="font-size: 13px; color: #64748b;">
                                        <?= htmlspecialchars($t['it_name'] ?: 'Unassigned') ?>
                                    </td>
                                    <td class="table-actions">
                                        <a href="admin_ticket_detail.php?id=<?= $t['id'] ?>" class="action-btn view" title="View Details">
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                            <span class="action-label">View</span>
                                        </a>
                                        <?php if ($t['status'] === 'pending') : ?>
                                            <button onclick="openQuickAssignModal(<?= $t['id'] ?>, '<?= htmlspecialchars(addslashes($t['title'])) ?>')" class="action-btn" style="color: #10b981;" title="Quick Assign to IT">
                                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                                                <span class="action-label">Assign</span>
                                            </button>
                                        <?php endif; ?>
                                        <button onclick='openModal(<?= json_encode($t) ?>)' class="action-btn edit" title="Edit Ticket">
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                            <span class="action-label">Edit</span>
                                        </button>
                                        <?php if ($f_view === 'archived'): ?>
                                            <a href="#" class="action-btn restore" title="Restore Ticket" onclick="showConfirm('RESTORE this ticket?', () => window.location.href='?restore=<?= $t['id'] ?>', 'success')" style="color: #10b981;">
                                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 4 23 10 19 10"></polyline><polyline points="1 20 1 14 5 14"></polyline><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.64A9 9 0 0 0 20.49 15"></path></svg>
                                                <span class="action-label">Restore</span>
                                            </a>
                                        <?php else: ?>
                                            <a href="#" class="action-btn delete" title="Archive Ticket" onclick="showConfirm('ARCHIVE this ticket?', () => window.location.href='?archive=<?= $t['id'] ?>', 'warning')">
                                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 8V21H3V8"></path><rect x="1" y="3" width="22" height="5"></rect><line x1="10" y1="12" x2="14" y2="12"></line></svg>
                                                <span class="action-label">Archive</span>
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <!-- Pagination Footer -->
                <div class="table-footer">
                    <div class="footer-left">
                        0 of <?= $total_rows ?> row(s) selected.
                    </div>
                    <div class="footer-right">
                        <div class="rows-per-page">
                            <span>Rows per page</span>
                            <select onchange="location.href='?<?= http_build_query(array_merge($_GET, ['page' => 1])) ?>&limit='+this.value">
                                <option value="10" <?= $limit == 10 ? 'selected' : '' ?>>10</option>
                                <option value="20" <?= $limit == 20 ? 'selected' : '' ?>>20</option>
                                <option value="50" <?= $limit == 50 ? 'selected' : '' ?>>50</option>
                                <option value="100" <?= $limit == 100 ? 'selected' : '' ?>>100</option>
                            </select>
                        </div>
                        <div class="page-info">
                            <span>Page</span>
                            <span class="page-number"><?= $page ?></span>
                            <span>of <?= max(1, $total_pages) ?></span>
                        </div>
                        <div class="pagination-controls">
                            <a href="?<?= http_build_query(array_merge($_GET, ['page' => max(1, $page - 1)])) ?>" class="pagination-btn <?= $page <= 1 ? 'disabled' : '' ?>">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"></polyline></svg>
                            </a>
                            <a href="?<?= http_build_query(array_merge($_GET, ['page' => min($total_pages, $page + 1)])) ?>" class="pagination-btn <?= $page >= $total_pages ? 'disabled' : '' ?>">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"></polyline></svg>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Edit Modal -->
    <div id="editModal" style="display:none; position:fixed; z-index:100; left:0; top:0; width:100%; height:100%; background:rgba(0,0,0,0.5);">
        <div style="background:#fff; margin:10% auto; padding:30px; border-radius:12px; width:450px;">
            <h2>Override Ticket #<span id="m-id"></span></h2>
            <form method="POST">
                <input type="hidden" name="ticket_id" id="f-id">
                <div style="margin-bottom:12px;">
                    <label style="display:block; font-size:12px; font-weight:600; margin-bottom:4px;">Status Override</label>
                    <select name="status" id="f-status" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:6px;">
                        <option value="open">Open</option>
                        <option value="hold">Hold</option>
                        <option value="in_progress">In Progress</option>
                        <option value="resolved">Resolved</option>
                        <option value="closed">Closed</option>
                    </select>
                </div>
                <div style="margin-bottom:12px;">
                    <label style="display:block; font-size:12px; font-weight:600; margin-bottom:4px;">Priority Level</label>
                    <select name="priority_id" id="f-priority" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:6px;">
                        <?php foreach($priorities as $p): ?>
                            <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div style="margin-bottom:12px;">
                    <label style="display:block; font-size:12px; font-weight:600; margin-bottom:4px;">Concern Type</label>
                    <select name="category_type" id="f-category_type" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:6px;">
                        <option value="">-- SELECT CATEGORY --</option>
                        <option value="HARDWARE">HARDWARE</option>
                        <option value="SOFTWARE">SOFTWARE</option>
                    </select>
                </div>
                <div style="margin-bottom:20px;">
                    <label style="display:block; font-size:12px; font-weight:600; margin-bottom:4px;">Concern</label>
                    <select name="category_id" id="f-category_id" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:6px;" disabled>
                        <option value="">-- Select a concern --</option>
                    </select>
                </div>
                <div style="margin-bottom:20px;">
                    <label style="display:block; font-size:12px; font-weight:600; margin-bottom:4px;">Reassign To</label>
                    <select name="assigned_to" id="f-assigned" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:6px;">
                        <option value="">Unassigned</option>
                        <?php foreach($it_staff as $it): ?>
                            <option value="<?= $it['id'] ?>"><?= htmlspecialchars($it['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div style="display:flex; gap:10px; justify-content:flex-end;">
                    <button type="button" onclick="closeModal()" style="padding:10px 20px; border:none; background:#f1f5f9; border-radius:6px; cursor:pointer;">Cancel</button>
                    <button type="submit" name="update_ticket" class="btn-primary" style="width:auto; margin:0; padding:10px 20px;">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Categories data grouped by type (uppercase keys)
        const categoriesData = {
            "HARDWARE": <?php echo json_encode(array_values(array_filter($categories, function($cat) { return strtoupper($cat['type']) === 'HARDWARE'; }))); ?>,
            "SOFTWARE": <?php echo json_encode(array_values(array_filter($categories, function($cat) { return strtoupper($cat['type']) === 'SOFTWARE'; }))); ?>
        };

        // Handle category type selection
        document.getElementById('f-category_type').addEventListener('change', function() {
            const selectedType = this.value;
            const categorySelect = document.getElementById('f-category_id');
            
            // Clear the concern dropdown
            categorySelect.innerHTML = '<option value="">-- Select a concern --</option>';
            
            if (selectedType && categoriesData[selectedType] && categoriesData[selectedType].length > 0) {
                // Populate with categories of selected type
                categoriesData[selectedType].forEach(function(cat) {
                    const option = document.createElement('option');
                    option.value = cat.id;
                    option.textContent = cat.name;
                    categorySelect.appendChild(option);
                });
                categorySelect.disabled = false;
            } else {
                categorySelect.disabled = true;
            }
        });

        function openModal(t) {
            document.getElementById('m-id').innerText = t.id;
            document.getElementById('f-id').value = t.id;
            document.getElementById('f-status').value = t.status;
            document.getElementById('f-priority').value = t.priority_id || '';
            document.getElementById('f-assigned').value = t.assigned_to || '';
            
            // Set category type and populate concern dropdown
            if (t.category_id) {
                // Find the category and its type
                const allCats = Object.values(categoriesData).flat();
                const cat = allCats.find(c => c.id == t.category_id);
                if (cat) {
                    const catType = categoriesData.HARDWARE.find(c => c.id == cat.id) ? 'HARDWARE' : 'SOFTWARE';
                    document.getElementById('f-category_type').value = catType;
                    document.getElementById('f-category_type').dispatchEvent(new Event('change'));
                    
                    // Set the category after a brief delay to allow dropdown to populate
                    setTimeout(function() {
                        document.getElementById('f-category_id').value = t.category_id;
                    }, 100);
                }
            } else {
                document.getElementById('f-category_type').value = '';
                document.getElementById('f-category_id').innerHTML = '<option value="">-- Select a concern --</option>';
                document.getElementById('f-category_id').disabled = true;
            }
            
            document.getElementById('editModal').style.display = 'block';
        }
        
        function closeModal() { document.getElementById('editModal').style.display = 'none'; }

        function openQuickAssignModal(ticketId, ticketTitle) {
            document.getElementById('quickAssignModal').style.display = 'block';
            document.getElementById('qa-ticket-id').value = ticketId;
            document.getElementById('qa-ticket-title').textContent = ticketTitle;
        }

        function closeQuickAssignModal() {
            document.getElementById('quickAssignModal').style.display = 'none';
        }

        function submitQuickAssign() {
            const ticketId = document.getElementById('qa-ticket-id').value;
            const assignToId = document.getElementById('qa-assign-to').value;
            
            if (!assignToId) {
                alert('Please select an IT member');
                return;
            }

            const form = document.createElement('form');
            form.method = 'POST';
            form.style.display = 'none';
            
            const ticketField = document.createElement('input');
            ticketField.type = 'hidden';
            ticketField.name = 'quick_assign_ticket_id';
            ticketField.value = ticketId;
            
            const assignField = document.createElement('input');
            assignField.type = 'hidden';
            assignField.name = 'quick_assign_to';
            assignField.value = assignToId;
            
            form.appendChild(ticketField);
            form.appendChild(assignField);
            document.body.appendChild(form);
            form.submit();
        }

        window.onclick = function(event) {
            const quickModal = document.getElementById('quickAssignModal');
            if (event.target == quickModal) {
                quickModal.style.display = 'none';
            }
        }
    </script>

    <!-- Quick Assign Modal -->
    <div id="quickAssignModal" style="display: none; position: fixed; z-index: 100; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5);">
        <div style="background: #fff; margin: 15% auto; padding: 30px; border-radius: 12px; width: 450px;">
            <h2 style="margin-bottom: 20px;">🔗 Assign Pending Ticket</h2>
            
            <div style="background: #fefafb; padding: 15px; border-radius: 8px; border-left: 4px solid #10b981; margin-bottom: 20px;">
                <div style="font-size: 12px; color: #059669; margin-bottom: 5px; text-transform: uppercase; font-weight: 600;">Ticket</div>
                <div id="qa-ticket-title" style="font-size: 16px; font-weight: 700; color: #065f46;"></div>
            </div>

            <div style="margin-bottom: 20px;">
                <label style="display: block; font-size: 12px; font-weight: 600; margin-bottom: 8px; text-transform: uppercase; color: #64748b;">Select IT Member</label>
                <select id="qa-assign-to" style="width: 100%; padding: 10px; border: 1px solid #e2e8f0; border-radius: 6px; font-size: 14px;">
                    <option value="">-- Choose an IT member --</option>
                    <?php foreach($it_staff as $it): ?>
                        <option value="<?= $it['id'] ?>"><?= htmlspecialchars($it['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <p style="font-size: 13px; color: #64748b; margin-bottom: 20px;">When assigned, this pending ticket will automatically move to "Open" status and be assigned to the selected IT member.</p>

            <div style="display: flex; gap: 10px; justify-content: flex-end;">
                <button type="button" onclick="closeQuickAssignModal()" style="padding: 10px 20px; border: none; background: #f1f5f9; border-radius: 6px; cursor: pointer; font-weight: 600;">Cancel</button>
                <button type="button" onclick="submitQuickAssign()" style="padding: 10px 20px; border: none; background: #10b981; color: white; border-radius: 6px; cursor: pointer; font-weight: 600;">Assign Ticket</button>
            </div>

            <input type="hidden" id="qa-ticket-id">
        </div>
    </div>
</body>
</html>
