<?php
require_once __DIR__ . '/../config/functions.php';
require_login();
require_role(['it', 'admin']);
$user = current_user();
$pdo = get_pdo();

$it_id = $user['id'];
$status_filter = $_GET['status'] ?? '';
$priority_filter = $_GET['priority'] ?? '';
$dept_filter = $_GET['dept'] ?? '';
$search = $_GET['search'] ?? '';
$my_tickets_only = isset($_GET['my']);

$sql = "SELECT t.*, u.name as requester, it.name as assigned_to_name, d.name as dept_name, p.name as priority_name, p.color_code, p.ranking, c.name as category_name
        FROM tickets t 
        JOIN users u ON t.user_id = u.id 
        LEFT JOIN users it ON t.assigned_to = it.id
        LEFT JOIN departments d ON t.department_id = d.id 
        LEFT JOIN priorities p ON t.priority_id = p.id
        LEFT JOIN categories c ON t.category_id = c.id";

$params = [];

// Apply filters based on whether showing "My Tickets" or status-based tickets
if ($my_tickets_only) {
    // My Tickets: only tickets assigned to current user
    $sql .= " WHERE t.assigned_to = ?";
    $params[] = $it_id;
} else if ($status_filter === 'pending') {
    // Pending: tickets with pending status (all IT can see)
    $sql .= " WHERE t.status = 'pending'";
} else if ($status_filter === 'open') {
    // Open: only tickets assigned to current IT user
    $sql .= " WHERE t.assigned_to = ? AND t.status = 'open'";
    $params[] = $it_id;
} else if ($status_filter === 'hold') {
    // On Hold: all IT users can see
    $sql .= " WHERE t.status = 'hold'";
} else if ($status_filter === 'resolved') {
    // Resolved: all IT users can see
    $sql .= " WHERE t.status = 'resolved'";
} else {
    // Default: show all tickets
    $sql .= " WHERE 1=1";
}

if ($search) {
    $sql .= " AND (t.id = ? OR u.name LIKE ? OR t.title LIKE ?)";
    $params[] = is_numeric($search) ? $search : -1;
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}

// Skip status filter if status_filter is 'pending', 'open', 'hold', 'resolved' - they're already handled in initial WHERE clause
if ($status_filter && !in_array($status_filter, ['pending', 'open', 'hold', 'resolved'])) {
    $sql .= " AND t.status = ?";
    $params[] = $status_filter;
}

if ($priority_filter) {
    $sql .= " AND t.priority_id = ?";
    $params[] = $priority_filter;
}

if ($dept_filter) {
    $sql .= " AND t.department_id = ?";
    $params[] = $dept_filter;
}

// Pagination
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

// Count total for pagination
if ($my_tickets_only) {
    $count_sql = "SELECT COUNT(*) FROM tickets t WHERE t.assigned_to = ?";
    $count_params = [$it_id];
} else if ($status_filter === 'pending') {
    $count_sql = "SELECT COUNT(*) FROM tickets t WHERE t.status = 'pending'";
    $count_params = [];
} else if ($status_filter === 'open') {
    $count_sql = "SELECT COUNT(*) FROM tickets t WHERE t.assigned_to = ? AND t.status = 'open'";
    $count_params = [$it_id];
} else if ($status_filter === 'hold') {
    $count_sql = "SELECT COUNT(*) FROM tickets t WHERE t.status = 'hold'";
    $count_params = [];
} else if ($status_filter === 'resolved') {
    $count_sql = "SELECT COUNT(*) FROM tickets t WHERE t.status = 'resolved'";
    $count_params = [];
} else {
    $count_sql = "SELECT COUNT(*) FROM tickets t WHERE 1=1";
    $count_params = [];
}
if ($search) {
    $count_sql .= " AND (t.id = ? OR t.title LIKE ? OR EXISTS (SELECT 1 FROM users u WHERE u.id = t.user_id AND u.name LIKE ?))";
    $count_params[] = is_numeric($search) ? $search : -1;
    $count_params[] = '%' . $search . '%';
    $count_params[] = '%' . $search . '%';
}

// Skip status filter if status_filter is 'pending', 'open', 'hold', 'resolved' - they're already handled in initial WHERE clause
if ($status_filter && !in_array($status_filter, ['pending', 'open', 'hold', 'resolved'])) { 
    $count_sql .= " AND t.status = ?"; 
    $count_params[] = $status_filter; 
}
if ($priority_filter) { 
    $count_sql .= " AND t.priority_id = ?"; 
    $count_params[] = $priority_filter; 
}
if ($dept_filter) { 
    $count_sql .= " AND t.department_id = ?"; 
    $count_params[] = $dept_filter; 
}

$count_stmt = $pdo->prepare($count_sql);
$count_stmt->execute($count_params);
$total_rows = $count_stmt->fetchColumn();
$total_pages = ceil($total_rows / $limit);

$sql .= " ORDER BY CASE WHEN t.assigned_to = ? THEN 0 ELSE 1 END ASC, COALESCE(p.ranking, 999) ASC, t.created_at ASC LIMIT $limit OFFSET $offset";
$params[] = $it_id;

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$tickets = $stmt->fetchAll();

// Get priorities and departments for filter dropdowns
$priorities = $pdo->query("SELECT * FROM priorities ORDER BY ranking ASC")->fetchAll();
$depts = $pdo->query("SELECT * FROM departments ORDER BY name ASC")->fetchAll();

// Get pending transfer requests for the current IT member
$transfer_requests = [];
if ($status_filter === 'pending' || $status_filter === 'open') {
    $transfer_sql = "SELECT tt.id as transfer_id, tt.ticket_id, tt.transferred_by, tt.status as transfer_status, 
                            t.title, t.description, t.user_id, t.department_id, u.name as requester, sender.name as transferred_by_name,
                            d.name as dept_name, p.name as priority_name, p.color_code, c.name as category_name
                     FROM ticket_transfers tt
                     JOIN tickets t ON tt.ticket_id = t.id
                     JOIN users u ON t.user_id = u.id
                     JOIN users sender ON tt.transferred_by = sender.id
                     LEFT JOIN departments d ON t.department_id = d.id
                     LEFT JOIN priorities p ON t.priority_id = p.id
                     LEFT JOIN categories c ON t.category_id = c.id
                     WHERE tt.transferred_to = ? AND tt.status = 'pending'";
    $transfer_params = [$it_id];
    
    if ($search) {
        $transfer_sql .= " AND (t.id = ? OR u.name LIKE ? OR t.title LIKE ?)";
        $transfer_params[] = is_numeric($search) ? $search : -1;
        $transfer_params[] = '%' . $search . '%';
        $transfer_params[] = '%' . $search . '%';
    }
    
    if ($priority_filter) {
        $transfer_sql .= " AND t.priority_id = ?";
        $transfer_params[] = $priority_filter;
    }
    
    if ($dept_filter) {
        $transfer_sql .= " AND t.department_id = ?";
        $transfer_params[] = $dept_filter;
    }
    
    $transfer_stmt = $pdo->prepare($transfer_sql);
    $transfer_stmt->execute($transfer_params);
    $transfer_requests = $transfer_stmt->fetchAll();
    
    // Merge transfer requests with count
    $total_rows += count($transfer_requests);
}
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
        <?php include 'it_sidebar.php'; ?>
        
        <main class="main-content">
            <header class="content-header">
                <h1 class="content-title">
                    <?php
                    if ($my_tickets_only) {
                        echo "My Tickets";
                    } else if ($status_filter === 'pending') {
                        echo "Pending Tickets";
                    } else if ($status_filter === 'open') {
                        echo "Open Tickets";
                    } else if ($status_filter === 'hold') {
                        echo "On Hold Tickets";
                    } else if ($status_filter === 'resolved') {
                        echo "Resolved Tickets";
                    } else {
                        echo "Tickets";
                    }
                    ?>
                </h1>
            </header>

            <!-- Filters Section -->
            <div class="card" style="margin-bottom: 20px; padding: 20px;">
                <h3 style="margin-top: 0; margin-bottom: 15px; font-size: 16px; font-weight: 600;">Filters</h3>
                <form method="GET" style="display: flex; gap: 12px; flex-wrap: wrap; align-items: flex-end;">
                    <!-- Search Box -->
                    <div style="flex: 1; min-width: 200px;">
                        <label style="display:block; font-size:12px; font-weight:600; margin-bottom:4px;">Search by ID, Requester or Title</label>
                        <input type="text" name="search" placeholder="Search..." value="<?= htmlspecialchars($search) ?>" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:6px; font-size:14px;">
                    </div>

                    <!-- Status Filter -->
                    <div style="min-width: 130px;">
                        <label style="display:block; font-size:12px; font-weight:600; margin-bottom:4px;">Status</label>
                        <select name="status" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:6px; font-size:14px;">
                            <option value="">All Status</option>
                            <option value="pending" <?= $status_filter === 'pending' ? 'selected' : '' ?>>Pending</option>
                            <option value="open" <?= $status_filter === 'open' ? 'selected' : '' ?>>Open</option>
                            <option value="hold" <?= $status_filter === 'hold' ? 'selected' : '' ?>>On Hold</option>
                            <option value="resolved" <?= $status_filter === 'resolved' ? 'selected' : '' ?>>Resolved</option>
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

                    <!-- Department Filter -->
                    <div style="min-width: 150px;">
                        <label style="display:block; font-size:12px; font-weight:600; margin-bottom:4px;">Department</label>
                        <select name="dept" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:6px; font-size:14px;">
                            <option value="">All Departments</option>
                            <?php foreach ($depts as $d): ?>
                                <option value="<?= $d['id'] ?>" <?= $dept_filter == $d['id'] ? 'selected' : '' ?>><?= htmlspecialchars($d['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Action Buttons -->
                    <div style="display: flex; gap: 10px;">
                        <button type="submit" style="padding:10px 20px; background:#3b82f6; color:#fff; border:none; border-radius:6px; cursor:pointer; font-weight:600;">Filter</button>
                        <a href="it_tickets.php" style="padding:10px 20px; background:#f1f5f9; color:#333; border:none; border-radius:6px; cursor:pointer; font-weight:600; text-decoration:none; display:inline-block;">Reset</a>
                    </div>
                </form>
            </div>

            <div class="card">
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr style="border-bottom: 2px solid #f1f5f9; text-align: left;">
                                <th style="padding: 12px; font-size: 11px; color: #64748b;">TICKET NO.</th>
                                <th style="padding: 12px; font-size: 11px; color: #64748b;">REQUESTER</th>
                                <?php if (!$my_tickets_only): ?>
                                <th style="padding: 12px; font-size: 11px; color: #64748b;">DEPARTMENT</th>
                                <?php endif; ?>
                                <th style="padding: 12px; font-size: 11px; color: #64748b;">CONCERN CATEGORY</th>
                                <th style="padding: 12px; font-size: 11px; color: #64748b;">PRIORITY</th>
                                <th style="padding: 12px; font-size: 11px; color: #64748b;">ASSIGNED TO</th>
                                <th style="padding: 12px; font-size: 11px; color: #64748b;">STATUS</th>
                                <th style="padding: 12px; font-size: 11px; color: #64748b;">CREATED</th>
                                <th style="padding: 12px; font-size: 11px; color: #64748b;">ACTION</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            // Display regular tickets
                            foreach ($tickets as $t): ?>
                                <tr style="border-bottom: 1px solid #f1f5f9;">
                                    <td style="padding: 12px; font-weight: 700;">#<?= $t['id'] ?></td>
                                    <td style="padding: 12px;">
                                        <div style="font-size: 14px; font-weight: 600;"><?= htmlspecialchars($t['requester']) ?></div>
                                        <div style="font-size: 12px; color: #64748b;"><?= htmlspecialchars($t['title']) ?></div>
                                    </td>
                                    <?php if (!$my_tickets_only): ?>
                                    <td style="padding: 12px; font-size: 13px;"><?= htmlspecialchars($t['dept_name'] ?: 'N/A') ?></td>
                                    <?php endif; ?>
                                    <td style="padding: 12px; font-size: 13px; color: #64748b;">
                                        <?= htmlspecialchars($t['category_name'] ?: 'N/A') ?>
                                    </td>
                                    <td style="padding: 12px;">
                                        <span class="priority-badge" style="background: <?= $t['color_code'] ?>20; color: <?= $t['color_code'] ?>; border-color: <?= $t['color_code'] ?>;">
                                            <?= htmlspecialchars($t['priority_name']) ?>
                                        </span>
                                    </td>
                                    <td style="padding: 12px; font-size: 13px; font-weight: 600; color: #0ea5e9;">
                                        <?= htmlspecialchars($t['assigned_to_name'] ?: 'Unassigned') ?>
                                    </td>
                                    <td style="padding: 12px;">
                                        <span class="status-badge status-<?= $t['status'] ?>"><?= strtoupper(str_replace('_', ' ', $t['status'])) ?></span>
                                    </td>
                                    <td style="padding: 12px; font-size: 12px; color: #94a3b8;"><?= date('M d, Y', strtotime($t['created_at'])) ?></td>
                                    <td style="padding: 12px;">
                                        <?php if ($status_filter === 'pending'): ?>
                                            <button onclick="acceptTicket(<?= $t['id'] ?>, '<?= htmlspecialchars($t['category_name'] ?: 'No Category') ?>', '<?= htmlspecialchars($t['dept_name'] ?: 'N/A') ?>')" class="btn-primary" style="margin:0; padding: 6px 12px; font-size: 11px; width: auto; background: #10b981; border: none; cursor: pointer;">ACCEPT</button>
                                        <?php else: ?>
                                            <a href="it_ticket_detail.php?id=<?= $t['id'] ?>" class="btn-primary" style="margin:0; padding: 6px 12px; font-size: 11px; width: auto; text-decoration: none;">VIEW/UPDATE</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; 
                            
                            // Display pending transfer requests
                            foreach ($transfer_requests as $tr): ?>
                                <tr style="border-bottom: 1px solid #f1f5f9; background: #f5f3ff;">
                                    <td style="padding: 12px; font-weight: 700;">#<?= $tr['ticket_id'] ?></td>
                                    <td style="padding: 12px;">
                                        <div style="font-size: 14px; font-weight: 600;"><?= htmlspecialchars($tr['requester']) ?></div>
                                        <div style="font-size: 12px; color: #64748b;"><?= htmlspecialchars($tr['title']) ?></div>
                                        <div style="font-size: 11px; color: #8b5cf6; font-weight: 600;">📲 Transfer from <?= htmlspecialchars($tr['transferred_by_name']) ?></div>
                                    </td>
                                    <?php if (!$my_tickets_only): ?>
                                    <td style="padding: 12px; font-size: 13px;"><?= htmlspecialchars($tr['dept_name'] ?: 'N/A') ?></td>
                                    <?php endif; ?>
                                    <td style="padding: 12px; font-size: 13px; color: #64748b;">
                                        <?= htmlspecialchars($tr['category_name'] ?: 'N/A') ?>
                                    </td>
                                    <td style="padding: 12px;">
                                        <span class="priority-badge" style="background: <?= $tr['color_code'] ?>20; color: <?= $tr['color_code'] ?>; border-color: <?= $tr['color_code'] ?>;">
                                            <?= htmlspecialchars($tr['priority_name']) ?>
                                        </span>
                                    </td>
                                    <td style="padding: 12px;">
                                        <span style="background: #f5d5ff; color: #8b5cf6; padding: 4px 8px; border-radius: 4px; font-weight: 600; font-size: 11px;">TRANSFER REQUEST</span>
                                    </td>
                                    <td style="padding: 12px;">
                                        <span class="status-badge" style="background: #fef3c7; color: #d97706; border-color: #fcd34d;">TRANSFER</span>
                                    </td>
                                    <td style="padding: 12px; font-size: 12px; color: #94a3b8;"><?= date('M d, Y', strtotime($t['created_at'] ?? 'now')) ?></td>
                                    <td style="padding: 12px;">
                                        <button onclick="openAcceptModal(<?= $tr['transfer_id'] ?>, <?= $tr['ticket_id'] ?>, '<?= htmlspecialchars(addslashes($tr['title'])) ?>', '<?= htmlspecialchars(addslashes($tr['transferred_by_name'])) ?>')" class="btn-primary" style="margin: 0 5px 5px 0; padding: 6px 12px; font-size: 11px; width: auto; background: #10b981; border: none; cursor: pointer;">ACCEPT</button>
                                        <button onclick="openRejectModal(<?= $tr['transfer_id'] ?>)" class="btn-secondary" style="margin: 0; padding: 6px 12px; font-size: 11px; width: auto; background: #ef4444; color: white; border: none; cursor: pointer;">REJECT</button>
                                    </td>
                                </tr>
                            <?php endforeach;
                            
                            if(empty($tickets) && empty($transfer_requests)): ?>
                                <tr><td colspan="<?= $my_tickets_only ? 8 : 9 ?>" style="padding: 30px; text-align: center; color: #94a3b8;">No tickets found</td></tr>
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
    <script>
        function acceptTicket(ticketId, ticketCategory, ticketDept) {
            showConfirm('Accept ticket #' + ticketId + '?\n\nCategory: ' + ticketCategory + '\nDepartment: ' + ticketDept + '\n\nThis will assign the ticket to you.', function() {
                // Submit form to assign ticket
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = '../controllers/ticket_action.php';
                
                const actionField = document.createElement('input');
                actionField.type = 'hidden';
                actionField.name = 'action';
                actionField.value = 'assign';
                
                const ticketField = document.createElement('input');
                ticketField.type = 'hidden';
                ticketField.name = 'ticket_id';
                ticketField.value = ticketId;
                
                const assigneeField = document.createElement('input');
                assigneeField.type = 'hidden';
                assigneeField.name = 'assignee_id';
                assigneeField.value = '<?= $it_id ?>'; // Current user ID
                
                form.appendChild(actionField);
                form.appendChild(ticketField);
                form.appendChild(assigneeField);
                document.body.appendChild(form);
                form.submit();
            }, 'primary');
        }

        function openAcceptModal(transferId, ticketId, ticketTitle, fromName) {
            document.getElementById('acceptModal').style.display = 'block';
            document.getElementById('acceptTransferId').value = transferId;
            document.getElementById('acceptTicketId').value = ticketId;
            document.getElementById('acceptTicketTitle').textContent = ticketTitle;
            document.getElementById('acceptFromName').textContent = fromName;
        }

        function closeAcceptModal() {
            document.getElementById('acceptModal').style.display = 'none';
        }

        function openRejectModal(transferId) {
            document.getElementById('rejectModal').style.display = 'block';
            document.getElementById('rejectTransferId').value = transferId;
        }

        function closeRejectModal() {
            document.getElementById('rejectModal').style.display = 'none';
        }

        function submitAccept() {
            const transferId = document.getElementById('acceptTransferId').value;
            const formData = new FormData();
            formData.append('action', 'accept_transfer');
            formData.append('transfer_id', transferId);

            fetch('../controllers/ticket_transfer.php', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (response.ok) {
                    location.reload();
                } else {
                    showAlert('Error accepting transfer', 'danger');
                }
            });
        }

        function submitReject() {
            const transferId = document.getElementById('rejectTransferId').value;
            const reason = document.getElementById('rejectionReason').value.trim();
            
            if (!reason) {
                showAlert('Please provide a rejection reason', 'warning');
                return;
            }

            const formData = new FormData();
            formData.append('action', 'reject_transfer');
            formData.append('transfer_id', transferId);
            formData.append('rejection_reason', reason);

            fetch('../controllers/ticket_transfer.php', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (response.ok) {
                    location.reload();
                } else {
                    showAlert('Error rejecting transfer', 'danger');
                }
            });
        }

        window.onclick = function(event) {
            const acceptModal = document.getElementById('acceptModal');
            const rejectModal = document.getElementById('rejectModal');
            if (event.target == acceptModal) {
                acceptModal.style.display = 'none';
            }
            if (event.target == rejectModal) {
                rejectModal.style.display = 'none';
            }
        }
    </script>

    <!-- Accept Transfer Modal -->
    <div id="acceptModal" class="modal" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.4);">
        <div class="modal-content" style="background-color: #fefafb; margin: 10% auto; padding: 30px; border-radius: 12px; width: 90%; max-width: 500px; box-shadow: 0 10px 40px rgba(0,0,0,0.2);">
            <span class="close" onclick="closeAcceptModal()" style="color: #aaa; float: right; font-size: 28px; font-weight: bold; cursor: pointer;">&times;</span>
            
            <h2 style="margin-bottom: 20px; color: #1e293b;">✅ Accept Ticket Transfer</h2>
            
            <div style="background: #ecfdf5; padding: 15px; border-radius: 8px; margin-bottom: 20px; border-left: 4px solid #10b981;">
                <div style="font-size: 12px; color: #059669; margin-bottom: 5px;">TICKET</div>
                <div id="acceptTicketTitle" style="font-size: 16px; font-weight: 700; color: #065f46;"></div>
                <div style="font-size: 12px; color: #059669; margin-top: 10px;">TRANSFERRED BY</div>
                <div id="acceptFromName" style="font-size: 14px; font-weight: 600; color: #065f46;"></div>
            </div>

            <p style="color: #64748b; margin-bottom: 20px;">By accepting this ticket, it will be assigned to you for resolution.</p>

            <form style="display: flex; gap: 10px; justify-content: flex-end;">
                <input type="hidden" id="acceptTransferId">
                <input type="hidden" id="acceptTicketId">
                <button type="button" onclick="closeAcceptModal()" class="btn-secondary">Cancel</button>
                <button type="button" onclick="submitAccept()" class="btn-primary" style="background: #10b981;">Accept Ticket</button>
            </form>
        </div>
    </div>

    <!-- Reject Transfer Modal -->
    <div id="rejectModal" class="modal" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.4);">
        <div class="modal-content" style="background-color: #fefafb; margin: 10% auto; padding: 30px; border-radius: 12px; width: 90%; max-width: 500px; box-shadow: 0 10px 40px rgba(0,0,0,0.2);">
            <span class="close" onclick="closeRejectModal()" style="color: #aaa; float: right; font-size: 28px; font-weight: bold; cursor: pointer;">&times;</span>
            
            <h2 style="margin-bottom: 20px; color: #1e293b;">❌ Reject Ticket Transfer</h2>
            
            <p style="color: #64748b; margin-bottom: 20px;">Please provide a reason for rejecting this transfer request. The originating IT member will be notified.</p>

            <form style="display: flex; flex-direction: column; gap: 15px;">
                <input type="hidden" id="rejectTransferId">
                
                <div class="form-group">
                    <label style="display: block; font-size: 12px; font-weight: 600; margin-bottom: 8px; color: #64748b; text-transform: uppercase;">Rejection Reason (Required)</label>
                    <textarea id="rejectionReason" class="form-control" rows="5" placeholder="e.g., Currently overloaded with tickets, Ticket requires specialist knowledge I don't have, Personal leave starting tomorrow..." required></textarea>
                </div>

                <div style="display: flex; gap: 10px; justify-content: flex-end;">
                    <button type="button" onclick="closeRejectModal()" class="btn-secondary">Cancel</button>
                    <button type="button" onclick="submitReject()" class="btn-primary" style="background: #ef4444;">Reject Transfer</button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
