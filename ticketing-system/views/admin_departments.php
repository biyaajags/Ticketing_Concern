<?php
require_once __DIR__ . '/../config/functions.php';
require_login();
require_role('admin');

$pdo = get_pdo();
$msg = '';
$err = '';

// Handle department rename
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['rename_department'])) {
    $dept_id = (int)$_POST['dept_id'];
    $new_name = trim($_POST['new_name'] ?? '');
    if ($new_name === '') {
        $err = 'Department name cannot be empty.';
    } else {
        $dup = $pdo->prepare("SELECT id FROM departments WHERE name = ? AND id != ?");
        $dup->execute([$new_name, $dept_id]);
        if ($dup->fetch()) {
            $err = 'A department with that name already exists.';
        } else {
            $upd = $pdo->prepare("UPDATE departments SET name = ? WHERE id = ?");
            $upd->execute([$new_name, $dept_id]);
            header("Location: admin_departments.php?msg=Department+renamed+successfully");
            exit;
        }
    }
}

// Handle department delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_department'])) {
    $dept_id = (int)$_POST['dept_id'];
    $chk = $pdo->prepare("SELECT COUNT(*) FROM users WHERE department_id = ? AND is_active = 1 AND is_archived = 0");
    $chk->execute([$dept_id]);
    $active_count = $chk->fetchColumn();
    if ($active_count > 0) {
        $err = "Cannot delete: $active_count active user(s) are still assigned to this department. Reassign them first.";
    } else {
        $pdo->prepare("UPDATE users SET department_id = NULL WHERE department_id = ?")->execute([$dept_id]);
        $pdo->prepare("UPDATE tickets SET department_id = NULL WHERE department_id = ?")->execute([$dept_id]);
        $pdo->prepare("DELETE FROM departments WHERE id = ?")->execute([$dept_id]);
        header("Location: admin_departments.php?msg=Department+deleted+successfully");
        exit;
    }
}

// Handle add department
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_department'])) {
    $new_name = trim($_POST['dept_name'] ?? '');
    if ($new_name === '') {
        $err = 'Department name cannot be empty.';
    } else {
        $dup = $pdo->prepare("SELECT id FROM departments WHERE name = ?");
        $dup->execute([$new_name]);
        if ($dup->fetch()) {
            $err = 'A department with that name already exists.';
        } else {
            $pdo->prepare("INSERT INTO departments (name) VALUES (?)")->execute([$new_name]);
            header("Location: admin_departments.php?msg=Department+added+successfully");
            exit;
        }
    }
}

// Get filter parameters
$search = $_GET['search'] ?? '';

// Build query — count only active, non-archived users
$query = "SELECT d.*, 
          (SELECT COUNT(*) FROM users u WHERE u.department_id = d.id AND u.is_active = 1 AND u.is_archived = 0) as user_count
          FROM departments d WHERE 1=1";
$params = [];

if ($search) {
    $query .= " AND d.name LIKE ?";
    $params[] = '%' . $search . '%';
}

// Pagination
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

$count_query = "SELECT COUNT(*) FROM departments d WHERE 1=1";
if ($search) $count_query .= " AND d.name LIKE ?";
$count_stmt = $pdo->prepare($count_query);
$count_stmt->execute($params);
$total_rows = $count_stmt->fetchColumn();
$total_pages = ceil($total_rows / $limit);

$query .= " ORDER BY d.name ASC LIMIT $limit OFFSET $offset";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$departments = $stmt->fetchAll();

// Pre-fetch users per department for the View modal
$dept_users = [];
foreach ($departments as $d) {
    $u_stmt = $pdo->prepare("SELECT name, email, role FROM users WHERE department_id = ? AND is_active = 1 AND is_archived = 0 ORDER BY name ASC");
    $u_stmt->execute([$d['id']]);
    $dept_users[$d['id']] = $u_stmt->fetchAll();
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Departments - Admin Panel</title>
    <link rel="stylesheet" href="../public/styles.css?v=<?= filemtime(__DIR__ . '/../public/styles.css') ?>">
    <style>
        .dept-actions { display: flex; gap: 6px; justify-content: flex-end; }
        .dept-btn { padding: 6px 12px; border: none; border-radius: 6px; font-size: 12px; font-weight: 600; cursor: pointer; transition: all 0.2s; display: inline-flex; align-items: center; gap: 5px; }
        .dept-btn-edit { background: #eff6ff; color: #2563eb; }
        .dept-btn-edit:hover { background: #dbeafe; }
        .dept-btn-delete { background: #fef2f2; color: #dc2626; }
        .dept-btn-delete:hover { background: #fee2e2; }
        .dept-btn-view { background: #f0fdf4; color: #16a34a; }
        .dept-btn-view:hover { background: #dcfce7; }

        .modal-overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 9999; justify-content: center; align-items: center; }
        .modal-overlay.active { display: flex; }
        .modal-box { background: #fff; border-radius: 16px; padding: 30px; width: 420px; max-width: 90vw; box-shadow: 0 25px 50px rgba(0,0,0,0.15); animation: modalIn 0.2s ease-out; }
        @keyframes modalIn { from { transform: scale(0.95) translateY(10px); opacity: 0; } to { transform: scale(1) translateY(0); opacity: 1; } }
        .modal-title { font-size: 18px; font-weight: 700; margin-bottom: 16px; }
        .modal-input { width: 100%; padding: 12px 14px; border: 1.5px solid #e2e8f0; border-radius: 10px; font-size: 14px; margin-bottom: 16px; transition: border-color 0.2s; box-sizing: border-box; }
        .modal-input:focus { outline: none; border-color: var(--primary-color, #E87722); box-shadow: 0 0 0 3px rgba(232,119,34,0.12); }
        .modal-actions { display: flex; gap: 10px; justify-content: flex-end; }
        .modal-btn { padding: 10px 20px; border: none; border-radius: 8px; font-size: 14px; font-weight: 600; cursor: pointer; transition: all 0.2s; }
        .modal-btn-primary { background: var(--primary-color, #E87722); color: #fff; }
        .modal-btn-primary:hover { opacity: 0.9; }
        .modal-btn-danger { background: #dc2626; color: #fff; }
        .modal-btn-danger:hover { background: #b91c1c; }
        .modal-btn-cancel { background: #f1f5f9; color: #475569; }
        .modal-btn-cancel:hover { background: #e2e8f0; }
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
                <h1 class="content-title">Department Directory</h1>
                <div style="display: flex; gap: 10px;">
                    <button onclick="document.getElementById('add-dept-modal').classList.add('active')" class="btn-primary" style="width: auto; margin: 0; display: inline-flex; align-items: center; gap: 8px;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                        Add Department
                    </button>
                </div>
            </header>

            <?php if (isset($_GET['msg'])): ?>
                <div style="padding:14px 18px; background:#dcfce7; color:#166534; margin-bottom:20px; border-radius:10px; font-size:14px; font-weight:600; border:1px solid #bbf7d0;">&#10003; <?= htmlspecialchars($_GET['msg']) ?></div>
            <?php endif; ?>
            <?php if ($err): ?>
                <div style="padding:14px 18px; background:#fef2f2; color:#991b1b; margin-bottom:20px; border-radius:10px; font-size:14px; font-weight:600; border:1px solid #fecaca;"><?= htmlspecialchars($err) ?></div>
            <?php endif; ?>

            <!-- Filters Section -->
            <div class="card" style="margin-bottom: 20px; padding: 20px;">
                <h3 style="margin-top: 0; margin-bottom: 15px; font-size: 16px; font-weight: 600;">Filters</h3>
                <form method="GET" style="display: flex; gap: 12px; flex-wrap: wrap; align-items: flex-end;">
                    <div style="flex: 1; min-width: 200px;">
                        <label style="display:block; font-size:12px; font-weight:600; margin-bottom:4px;">Search by Name</label>
                        <input type="text" name="search" placeholder="Search..." value="<?= htmlspecialchars($search) ?>" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:6px; font-size:14px;">
                    </div>
                    <div style="display: flex; gap: 10px;">
                        <button type="submit" style="padding:10px 20px; background:var(--primary-color, #3b82f6); color:#fff; border:none; border-radius:6px; cursor:pointer; font-weight:600;">Filter</button>
                        <a href="admin_departments.php" style="padding:10px 20px; background:#f1f5f9; color:#333; border:none; border-radius:6px; cursor:pointer; font-weight:600; text-decoration:none; display:inline-block;">Reset</a>
                    </div>
                </form>
            </div>

            <div class="card">
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>DEPARTMENT NAME</th>
                                <th>ASSIGNED USERS</th>
                                <th>CREATED</th>
                                <th style="text-align: right;">ACTIONS</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($departments as $d): ?>
                                <tr>
                                    <td style="font-weight: 600;"><?= htmlspecialchars($d['name']) ?></td>
                                    <td>
                                        <span style="display: inline-block; background: <?= $d['user_count'] > 0 ? '#e0f2fe' : '#f1f5f9' ?>; color: <?= $d['user_count'] > 0 ? '#0369a1' : '#94a3b8' ?>; padding: 4px 12px; border-radius: 999px; font-size: 13px; font-weight: 600;"><?= $d['user_count'] ?> user<?= $d['user_count'] != 1 ? 's' : '' ?></span>
                                    </td>
                                    <td style="font-size: 13px; color: var(--text-muted, #64748b);"><?= date('M d, Y', strtotime($d['created_at'])) ?></td>
                                    <td>
                                        <div class="dept-actions">
                                            <button class="dept-btn dept-btn-view" onclick='openViewModal(<?= $d["id"] ?>, <?= json_encode(htmlspecialchars($d["name"])) ?>)' <?= $d['user_count'] == 0 ? 'disabled style="opacity:0.4;cursor:not-allowed;background:#f1f5f9;color:#94a3b8;"' : '' ?>>
                                                <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                                View
                                            </button>
                                            <button class="dept-btn dept-btn-edit" onclick="openRenameModal(<?= $d['id'] ?>, '<?= htmlspecialchars(addslashes($d['name']), ENT_QUOTES) ?>')">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                                Rename
                                            </button>
                                            <button class="dept-btn dept-btn-delete" onclick="openDeleteModal(<?= $d['id'] ?>, '<?= htmlspecialchars(addslashes($d['name']), ENT_QUOTES) ?>', <?= $d['user_count'] ?>)">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                                Delete
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($departments)): ?>
                                <tr><td colspan="4" style="text-align: center; padding: 40px; color: #94a3b8;">No departments found.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <!-- Pagination Footer -->
                <div class="table-footer">
                    <div class="footer-left">
                        <?= $total_rows ?> department<?= $total_rows != 1 ? 's' : '' ?> total.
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

    <!-- Add Department Modal -->
    <div id="add-dept-modal" class="modal-overlay" onclick="if(event.target===this)this.classList.remove('active')">
        <div class="modal-box">
            <div class="modal-title">Add New Department</div>
            <form method="POST">
                <input type="text" name="dept_name" class="modal-input" placeholder="Department name..." required autofocus>
                <div class="modal-actions">
                    <button type="button" class="modal-btn modal-btn-cancel" onclick="this.closest('.modal-overlay').classList.remove('active')">Cancel</button>
                    <button type="submit" name="add_department" class="modal-btn modal-btn-primary">Add Department</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Rename Department Modal -->
    <div id="rename-dept-modal" class="modal-overlay" onclick="if(event.target===this)this.classList.remove('active')">
        <div class="modal-box">
            <div class="modal-title">Rename Department</div>
            <form method="POST">
                <input type="hidden" name="dept_id" id="rename-dept-id">
                <input type="text" name="new_name" id="rename-dept-input" class="modal-input" placeholder="New name..." required>
                <div class="modal-actions">
                    <button type="button" class="modal-btn modal-btn-cancel" onclick="this.closest('.modal-overlay').classList.remove('active')">Cancel</button>
                    <button type="submit" name="rename_department" class="modal-btn modal-btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Department Modal -->
    <div id="delete-dept-modal" class="modal-overlay" onclick="if(event.target===this)this.classList.remove('active')">
        <div class="modal-box">
            <div class="modal-title" style="color: #dc2626;">Delete Department</div>
            <p id="delete-dept-msg" style="color: #475569; font-size: 14px; margin-bottom: 20px; line-height: 1.6;"></p>
            <form method="POST" id="delete-dept-form">
                <input type="hidden" name="dept_id" id="delete-dept-id">
                <div class="modal-actions">
                    <button type="button" class="modal-btn modal-btn-cancel" onclick="this.closest('.modal-overlay').classList.remove('active')">Cancel</button>
                    <button type="submit" name="delete_department" id="delete-dept-btn" class="modal-btn modal-btn-danger">Delete</button>
                </div>
            </form>
        </div>
    </div>

    <!-- View Users Modal -->
    <div id="view-users-modal" class="modal-overlay" onclick="if(event.target===this)this.classList.remove('active')">
        <div class="modal-box" style="width: 520px;">
            <div class="modal-title" id="view-users-title">Department Users</div>
            <div id="view-users-list" style="max-height: 400px; overflow-y: auto;"></div>
            <div class="modal-actions" style="margin-top: 16px;">
                <button type="button" class="modal-btn modal-btn-cancel" onclick="this.closest('.modal-overlay').classList.remove('active')">Close</button>
            </div>
        </div>
    </div>

    <script>
    // Pre-loaded user data from PHP
    var deptUsersData = <?= json_encode($dept_users) ?>;

    function openViewModal(deptId, deptName) {
        document.getElementById('view-users-title').textContent = deptName + ' — Users';
        var list = document.getElementById('view-users-list');
        var users = deptUsersData[deptId] || [];
        if (users.length === 0) {
            list.innerHTML = '<p style="color:#94a3b8; text-align:center; padding: 20px;">No active users in this department.</p>';
        } else {
            var html = '';
            users.forEach(function(u, i) {
                var initials = u.name.split(' ').map(function(w){return w[0]}).join('').toUpperCase().substring(0,2);
                var roleBg = u.role === 'it' ? '#dbeafe' : (u.role === 'admin' ? '#fef3c7' : '#f0fdf4');
                var roleColor = u.role === 'it' ? '#1d4ed8' : (u.role === 'admin' ? '#92400e' : '#16a34a');
                html += '<div style="display:flex; align-items:center; gap:12px; padding:12px 0;' + (i < users.length - 1 ? ' border-bottom:1px solid #f1f5f9;' : '') + '">';
                html += '<div style="width:40px;height:40px;border-radius:50%;background:var(--primary-color,#E87722);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:14px;flex-shrink:0;">' + initials + '</div>';
                html += '<div style="flex:1;min-width:0;"><div style="font-weight:600;font-size:14px;color:var(--text-body,#1e293b);">' + u.name + '</div><div style="font-size:12px;color:var(--text-muted,#64748b);">' + u.email + '</div></div>';
                html += '<span style="background:' + roleBg + ';color:' + roleColor + ';padding:3px 10px;border-radius:999px;font-size:11px;font-weight:600;text-transform:uppercase;">' + u.role + '</span>';
                html += '</div>';
            });
            list.innerHTML = html;
        }
        document.getElementById('view-users-modal').classList.add('active');
    }

    function openRenameModal(id, name) {
        document.getElementById('rename-dept-id').value = id;
        document.getElementById('rename-dept-input').value = name;
        document.getElementById('rename-dept-modal').classList.add('active');
        setTimeout(function() { document.getElementById('rename-dept-input').focus(); }, 100);
    }

    function openDeleteModal(id, name, userCount) {
        document.getElementById('delete-dept-id').value = id;
        var msgEl = document.getElementById('delete-dept-msg');
        var btn = document.getElementById('delete-dept-btn');
        if (userCount > 0) {
            msgEl.innerHTML = 'Cannot delete <strong>' + name + '</strong> because it has <strong>' + userCount + ' active user(s)</strong> assigned. Reassign the users to another department first.';
            btn.disabled = true;
            btn.style.opacity = '0.5';
            btn.style.cursor = 'not-allowed';
        } else {
            msgEl.innerHTML = 'Are you sure you want to permanently delete <strong>' + name + '</strong>? This action cannot be undone.';
            btn.disabled = false;
            btn.style.opacity = '1';
            btn.style.cursor = 'pointer';
        }
        document.getElementById('delete-dept-modal').classList.add('active');
    }
    </script>
</body>
</html>
