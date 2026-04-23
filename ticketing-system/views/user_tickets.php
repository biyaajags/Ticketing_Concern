<?php
require_once __DIR__ . '/../config/functions.php';
require_login();
require_role('user');
$user = current_user();
$pdo = get_pdo();

$user_id = $user['id'];
$msg = $_GET['msg'] ?? '';

// Function to get queue position for a ticket (user's queue only)
function getQueuePosition($ticket_id, $status, $user_id, $pdo) {
    // Count total tickets in the user's queue (pending and open tickets, ordered by created_at)
    $total_stmt = $pdo->prepare("SELECT COUNT(*) as total FROM tickets WHERE status IN ('pending', 'open') AND user_id = ? ORDER BY created_at ASC");
    $total_stmt->execute([$user_id]);
    $total = $total_stmt->fetch()['total'];
    
    // Count how many of the user's tickets in queue were created before this one
    $position_stmt = $pdo->prepare("SELECT COUNT(*) as before_count FROM tickets WHERE status IN ('pending', 'open') AND user_id = ? AND created_at < (SELECT created_at FROM tickets WHERE id = ?) ORDER BY created_at ASC");
    $position_stmt->execute([$user_id, $ticket_id]);
    $before_count = $position_stmt->fetch()['before_count'];
    
    $position = $before_count + 1;
    
    return [
        'total_in_queue' => $total,
        'your_position' => $position
    ];
}

// Get filter parameters
$status_filter = $_GET['status'] ?? '';
$priority_filter = $_GET['priority'] ?? '';
$category_filter = $_GET['category'] ?? '';
$search = $_GET['search'] ?? '';

// Fetch User's Tickets with filters
$query = "SELECT t.*, p.name as priority_name, p.color_code, c.name as category_name, c.type as category_type
        FROM tickets t 
        LEFT JOIN priorities p ON t.priority_id = p.id 
        LEFT JOIN categories c ON t.category_id = c.id
        WHERE t.user_id = ?";
$params = [$user_id];

if ($search) {
    $query .= " AND (t.id = ? OR t.title LIKE ?)";
    $params[] = is_numeric($search) ? $search : -1;
    $params[] = '%' . $search . '%';
}

if ($status_filter) {
    $query .= " AND t.status = ?";
    $params[] = $status_filter;
}

if ($priority_filter) {
    $query .= " AND t.priority_id = ?";
    $params[] = $priority_filter;
}

if ($category_filter) {
    $query .= " AND t.category_id = ?";
    $params[] = $category_filter;
}

// Pagination
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

// Count total for pagination
$count_query = "SELECT COUNT(*) FROM tickets t WHERE t.user_id = ?";
$count_params = [$user_id];
if ($search) {
    $count_query .= " AND (t.id = ? OR t.title LIKE ?)";
    $count_params[] = is_numeric($search) ? $search : -1;
    $count_params[] = '%' . $search . '%';
}
if ($status_filter) { $count_query .= " AND t.status = ?"; $count_params[] = $status_filter; }
if ($priority_filter) { $count_query .= " AND t.priority_id = ?"; $count_params[] = $priority_filter; }
if ($category_filter) { $count_query .= " AND t.category_id = ?"; $count_params[] = $category_filter; }

$count_stmt = $pdo->prepare($count_query);
$count_stmt->execute($count_params);
$total_rows = $count_stmt->fetchColumn();
$total_pages = ceil($total_rows / $limit);

$query .= " ORDER BY t.created_at DESC LIMIT $limit OFFSET $offset";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$tickets = $stmt->fetchAll();

// Get priorities and categories for filter dropdowns
$priorities = $pdo->query("SELECT * FROM priorities ORDER BY ranking ASC")->fetchAll();
$categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Tickets - Healthway</title>
    <link rel="stylesheet" href="../public/styles.css">
</head>
<body class="dashboard-body">
    <?php include 'header.php'; ?>
    <div class="dashboard-layout">
        <?php include 'user_sidebar.php'; ?>
        
        <main class="main-content">
            <header class="content-header">
                <h1 class="content-title">My Tickets</h1>
                <a href="user_create_ticket.php" class="btn-primary" style="width: auto; text-decoration: none;">CREATE NEW CONCERN</a>
            </header>

            <?php if ($msg == 'created'): ?>
                <div style="background: #ecfdf5; color: #059669; padding: 12px; border-radius: 8px; margin-bottom: 20px; font-size: 14px; font-weight: 600; display: flex; align-items: center; gap: 8px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                    Concern has been submitted successfully!
                </div>
            <?php endif; ?>

            <!-- Filters Section -->
            <div class="card" style="margin-bottom: 20px; padding: 20px;">
                <h3 style="margin-top: 0; margin-bottom: 15px; font-size: 16px; font-weight: 600;">Filters</h3>
                <form method="GET" style="display: flex; gap: 12px; flex-wrap: wrap; align-items: flex-end;">
                    <!-- Search Box -->
                    <div style="flex: 1; min-width: 200px;">
                        <label style="display:block; font-size:12px; font-weight:600; margin-bottom:4px;">Search by ID or Title</label>
                        <input type="text" name="search" placeholder="Search..." value="<?= htmlspecialchars($search) ?>" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:6px; font-size:14px;">
                    </div>

                    <!-- Status Filter -->
                    <div style="min-width: 130px;">
                        <label style="display:block; font-size:12px; font-weight:600; margin-bottom:4px;">Status</label>
                        <select name="status" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:6px; font-size:14px;">
                            <option value="">All Status</option>
                            <option value="open" <?= $status_filter === 'open' ? 'selected' : '' ?>>Open</option>
                            <option value="in-progress" <?= $status_filter === 'in-progress' ? 'selected' : '' ?>>In Progress</option>
                            <option value="resolved" <?= $status_filter === 'resolved' ? 'selected' : '' ?>>Resolved</option>
                            <option value="closed" <?= $status_filter === 'closed' ? 'selected' : '' ?>>Closed</option>
                        </select>
                    </div>

                    <!-- Priority Filter -->
                    <div style="min-width: 130px;">
                        <label style="display:block; font-size:12px; font-weight:600; margin-bottom:4px;">Priority</label>
                        <select name="priority" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:6px; font-size:14px;">
                            <option value="">All Priority</option>
                            <?php foreach ($priorities as $p): ?>
                                <option value="<?= $p['id'] ?>" <?= $priority_filter == $p['id'] ? 'selected' : '' ?>><?= htmlspecialchars($p['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Category Filter -->
                    <div style="min-width: 130px;">
                        <label style="display:block; font-size:12px; font-weight:600; margin-bottom:4px;">Category</label>
                        <select name="category" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:6px; font-size:14px;">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= $c['id'] ?>" <?= $category_filter == $c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Action Buttons -->
                    <div style="display: flex; gap: 10px;">
                        <button type="submit" style="padding:10px 20px; background:#3b82f6; color:#fff; border:none; border-radius:6px; cursor:pointer; font-weight:600;">Filter</button>
                        <a href="user_tickets.php" style="padding:10px 20px; background:#f1f5f9; color:#333; border:none; border-radius:6px; cursor:pointer; font-weight:600; text-decoration:none; display:inline-block;">Reset</a>
                    </div>
                </form>
            </div>

            <div class="card">
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>TICKET ID</th>
                                <th>CONCERN</th>
                                <th>CATEGORY</th>
                                <th>PRIORITY (VIEW ONLY)</th>
                                <th>STATUS</th>
                                <th>QUEUE POSITION</th>
                                <th>SUBMITTED</th>
                                <th>ACTION</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tickets as $t): 
                                $queue_info = getQueuePosition($t['id'], $t['status'], $user_id, $pdo);
                                $show_queue = in_array($t['status'], ['pending', 'open']);
                            ?>
                                <tr style="border-bottom: 1px solid #f1f5f9;">
                                    <td style="padding: 12px; font-weight: 700;">#<?= $t['id'] ?></td>
                                    <td style="padding: 12px; max-width: 220px;">
                                        <div style="font-size: 13px; color: var(--text-body, #334155); line-height: 1.5; overflow: hidden; text-overflow: ellipsis; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical;">
                                            <?= htmlspecialchars($t['description']) ?>
                                        </div>
                                    </td>
                                    <td style="padding: 12px;">
                                        <div style="font-size: 14px; font-weight: 600; color: var(--text-body, #1e293b);"><?= htmlspecialchars($t['category_name'] ?: 'N/A') ?></div>
                                        <?php if (!empty($t['category_type'])): ?>
                                            <?php
                                                $type_upper = strtoupper($t['category_type']);
                                                $is_hw = ($type_upper === 'HARDWARE');
                                            ?>
                                            <span style="display: inline-block; margin-top: 4px; padding: 2px 8px; border-radius: 4px; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; background: <?= $is_hw ? '#dbeafe' : '#f3e8ff' ?>; color: <?= $is_hw ? '#1d4ed8' : '#7c3aed' ?>;">
                                                <?= $is_hw ? '🖥 Hardware' : '💿 Software' ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="padding: 12px;">
                                        <span class="priority-badge" style="background: <?= $t['color_code'] ?>20; color: <?= $t['color_code'] ?>; border-color: <?= $t['color_code'] ?>;">
                                            <?= htmlspecialchars($t['priority_name']) ?>
                                        </span>
                                    </td>
                                    <td style="padding: 12px;">
                                        <span class="status-badge status-<?= $t['status'] ?>"><?= strtoupper(str_replace('_', ' ', $t['status'])) ?></span>
                                    </td>
                                    <td style="padding: 12px;">
                                        <?php if ($show_queue): ?>
                                            <div style="font-size: 13px; font-weight: 600; color: #0096d6;">
                                                <?= $queue_info['your_position'] ?>/<?= $queue_info['total_in_queue'] ?>
                                            </div>
                                            <div style="font-size: 11px; color: #64748b; margin-top: 2px;">
                                                <?php 
                                                    $ahead = $queue_info['your_position'] - 1;
                                                    if ($ahead === 0) {
                                                        echo "You're next! ⭐";
                                                    } else {
                                                        echo $ahead . " ahead";
                                                    }
                                                ?>
                                            </div>
                                        <?php else: ?>
                                            <div style="font-size: 12px; color: #94a3b8;">—</div>
                                        <?php endif; ?>
                                    </td>
                                    <td style="padding: 12px; font-size: 12px; color: #94a3b8;"><?= date('M d, Y', strtotime($t['created_at'])) ?></td>
                                    <td style="padding: 12px;">
                                        <a href="user_ticket_detail.php?id=<?= $t['id'] ?>" class="btn-primary" style="margin:0; padding: 6px 12px; font-size: 11px; width: auto; text-decoration: none;">VIEW DETAIL</a>
                                    </td>
                                </tr>
                            <?php endforeach; if(empty($tickets)): ?>
                                <tr><td colspan="8" style="padding: 30px; text-align: center; color: #94a3b8;">No concerns found.</td></tr>
                            <?php endif; ?>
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
</body>
</html>
