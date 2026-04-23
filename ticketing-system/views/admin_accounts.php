<?php
require_once __DIR__ . '/../config/functions.php';
require_login();
require_role('admin');

$pdo = get_pdo();
$user = current_user();
$msg = '';
$err = '';

// Create/Edit User
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_user'])) {
    $uid = $_POST['user_id'] ?: null;
    $name = $_POST['name'];
    $email = $_POST['email'];
    $role = $_POST['role'];
    $dept = $_POST['department_id'] ?: null;
    $new_dept_name = trim($_POST['new_department'] ?? '');
    $active = isset($_POST['is_active']) ? 1 : 0;
    
    // enforce RBAC on role changes/creation
    $current = current_user();
    if ($current && $current['role'] === 'admin') {
        if ($uid) {
            // editing an existing account
            if ($uid != $current['id']) {
                // fetch original user data for further checks
                $check = $pdo->prepare("SELECT role, department_id FROM users WHERE id=?");
                $check->execute([$uid]);
                $orig = $check->fetch(PDO::FETCH_ASSOC);
                if (!$orig) {
                    header("Location: admin_accounts.php?msg=User+not+found");
                    exit;
                }
                // admins may only edit users/IT staff within their own department
                // they cannot touch other admins or superadmins
                if (in_array($orig['role'], ['admin','superadmin']) || ($orig['department_id'] != $current['department_id'])) {
                    header("Location: admin_accounts.php?msg=Cannot+modify+this+account");
                    exit;
                }
                // when editing others, they also can't elevate roles
                if (in_array($role, ['admin','superadmin'])) {
                    header("Location: admin_accounts.php?msg=Insufficient+permissions");
                    exit;
                }
            } else {
                // editing self: allow name/email/status changes but disallow elevation to superadmin
                if ($role === 'superadmin') {
                    header("Location: admin_accounts.php?msg=Insufficient+permissions");
                    exit;
                }
            }
        } else {
            // creating a new user: cannot choose admin or superadmin roles
            if (in_array($role, ['admin','superadmin'])) {
                header("Location: admin_accounts.php?msg=Insufficient+permissions");
                exit;
            }
        }
    }

    try {
        // Handle department creation for new accounts (User/IT roles only)
        if (!$uid && !empty($new_dept_name) && in_array($role, ['user', 'it'])) {
            // Check if department already exists
            $existing_dept = $pdo->prepare("SELECT id FROM departments WHERE name = ?");
            $existing_dept->execute([$new_dept_name]);
            $dept_row = $existing_dept->fetch();
            
            if ($dept_row) {
                // Use existing department
                $dept = $dept_row['id'];
            } else {
                // Create new department
                $create_dept = $pdo->prepare("INSERT INTO departments (name) VALUES (?)");
                $create_dept->execute([$new_dept_name]);
                $dept = $pdo->lastInsertId();
            }
        }
        
        if ($uid) {
            // Update existing user
            $stmt = $pdo->prepare("UPDATE users SET name=?, email=?, role=?, department_id=?, is_active=? WHERE id=?");
            $stmt->execute([$name, $email, $role, $dept, $active, $uid]);
            header("Location: admin_accounts.php?msg=User updated successfully");
        } else {
            // Create new user
            $pass = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role, department_id, is_active) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$name, $email, $pass, $role, $dept, $active]);
            header("Location: admin_accounts.php?msg=User created successfully");
        }
        exit;
    } catch (PDOException $e) { $err = $e->getMessage(); }
}

// Reset Password
$reset_error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_pass'])) {
    $uid = $_POST['user_id'];
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if ($new_password === '' || $confirm_password === '') {
        $reset_error = 'Please enter and confirm the new password.';
    } elseif ($new_password !== $confirm_password) {
        $reset_error = 'New password and confirmation do not match.';
    } elseif (strlen($new_password) < 6) {
        $reset_error = 'Password must be at least 6 characters.';
    } else {
        $pass = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET password=? WHERE id=?");
        $stmt->execute([$pass, $uid]);
        header("Location: admin_accounts.php?msg=Password reset successfully");
        exit;
    }
}

// Handle Archive
if (isset($_GET['archive'])) {
    $stmt = $pdo->prepare("UPDATE users SET is_archived = 1 WHERE id = ?");
    $stmt->execute([$_GET['archive']]);
    header("Location: admin_accounts.php?msg=User archived"); exit;
}

// Handle Restore
if (isset($_GET['restore'])) {
    $stmt = $pdo->prepare("UPDATE users SET is_archived = 0 WHERE id = ?");
    $stmt->execute([$_GET['restore']]);
    header("Location: admin_accounts.php?msg=User restored"); exit;
}

// Delete User (keep it for now but we will replace UI)
if (isset($_GET['delete'])) {
    $current_user_id = $_SESSION['user_id'] ?? null;
    $delete_id = $_GET['delete'];
    
    // Prevent deletion of own account
    if ($delete_id == $current_user_id) {
        header("Location: admin_accounts.php?msg=Cannot+delete+your+own+account"); exit;
    }
    
    $stmt = $pdo->prepare("DELETE FROM users WHERE id=?");
    $stmt->execute([$delete_id]);
    header("Location: admin_accounts.php?msg=Deleted"); exit;
}

// --- Security Questions CRUD ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_sq'])) {
    $sq_id = $_POST['sq_id'] ?? '';
    $sq_text = trim($_POST['sq_text'] ?? '');
    if ($sq_text) {
        if ($sq_id) {
            $pdo->prepare("UPDATE security_questions SET question_text=?, is_active=? WHERE id=?")->execute([$sq_text, isset($_POST['sq_active'])?1:0, $sq_id]);
            header("Location: admin_accounts.php?tab=sq&msg=Security+question+updated"); exit;
        } else {
            $pdo->prepare("INSERT INTO security_questions (question_text, is_active) VALUES (?,1)")->execute([$sq_text]);
            header("Location: admin_accounts.php?tab=sq&msg=Security+question+added"); exit;
        }
    }
}
if (isset($_GET['delete_sq'])) {
    $pdo->prepare("DELETE FROM security_questions WHERE id=?")->execute([$_GET['delete_sq']]);
    header("Location: admin_accounts.php?tab=sq&msg=Security+question+deleted"); exit;
}
if (isset($_GET['reset_sq_user'])) {
    $pdo->prepare("DELETE FROM user_security_answers WHERE user_id=?")->execute([$_GET['reset_sq_user']]);
    header("Location: admin_accounts.php?msg=Security+Q%26A+reset+for+user"); exit;
}

// Get filter parameters
$search = $_GET['search'] ?? '';
$role_filter = $_GET['role'] ?? '';
$dept_filter = $_GET['dept'] ?? '';
$status_filter = $_GET['status'] ?? '';
$f_view = $_GET['view'] ?? 'active'; // 'active' or 'archived'

$user = current_user();

// Build query with filters
$query = "SELECT u.*, d.name as dept_name FROM users u LEFT JOIN departments d ON u.department_id = d.id WHERE u.is_archived = " . ($f_view === 'archived' ? '1' : '0');
$params = [];

// if the logged‑in user is a regular admin (not superadmin), show user/it only (all departments)
if ($user && $user['role'] === 'admin') {
    $query .= " AND u.role IN ('user','it')";
} 

// Exclude the currently logged-in user from the list
if ($user && $user['id']) {
    $query .= " AND u.id != ?";
    $params[] = $user['id'];
}
if ($search) {
    $query .= " AND (u.name LIKE ? OR u.email LIKE ?)";
    $searchTerm = '%' . $search . '%';
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

if ($role_filter) {
    $query .= " AND u.role = ?";
    $params[] = $role_filter;
}

if ($dept_filter) {
    $query .= " AND u.department_id = ?";
    $params[] = $dept_filter;
}

if ($status_filter !== '') {
    $query .= " AND u.is_active = ?";
    $params[] = (int)$status_filter;
}

// Pagination
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

// Count total for pagination
$count_query = "SELECT COUNT(*) FROM users u WHERE u.is_archived = " . ($f_view === 'archived' ? '1' : '0');
// We'll build the rest of the count query and parameters below
// Build count query with proper parameters
$count_params = [];
// Exclude current user
if ($user && $user['id']) {
    $count_query .= " AND u.id != ?";
    $count_params[] = $user['id'];
}
// Admin role restrictions
if ($user && $user['role'] === 'admin') {
    $count_query .= " AND u.role IN ('user','it')";
}
if ($search) {
    $count_query .= " AND (u.name LIKE ? OR u.email LIKE ?)";
    $count_params[] = '%' . $search . '%';
    $count_params[] = '%' . $search . '%';
}
if ($role_filter) {
    $count_query .= " AND u.role = ?";
    $count_params[] = $role_filter;
}
if ($dept_filter) {
    $count_query .= " AND u.department_id = ?";
    $count_params[] = $dept_filter;
}
if ($status_filter !== '') {
    $count_query .= " AND u.is_active = ?";
    $count_params[] = (int)$status_filter;
}

$count_stmt = $pdo->prepare($count_query);
$count_stmt->execute($count_params);
$total_rows = $count_stmt->fetchColumn();
$total_pages = ceil($total_rows / $limit);

$query .= " ORDER BY u.created_at DESC LIMIT $limit OFFSET $offset";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$users = $stmt->fetchAll();

$depts = $pdo->query("SELECT * FROM departments ORDER BY name ASC")->fetchAll();
$security_questions_list = $pdo->query("SELECT * FROM security_questions ORDER BY id ASC")->fetchAll();
$active_tab = $_GET['tab'] ?? 'accounts';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Management - Admin Panel</title>
    <link rel="stylesheet" href="../public/styles.css">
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
                <h1 class="content-title">Account Management</h1>
                <div style="display: flex; gap: 10px; align-items: center;">
                    <?php if ($active_tab === 'accounts'): ?>
                    <div class="view-toggle">
                        <a href="?view=active" class="toggle-btn <?= $f_view === 'active' ? 'active' : '' ?>">Active</a>
                        <a href="?view=archived" class="toggle-btn <?= $f_view === 'archived' ? 'active' : '' ?>">Archived</a>
                    </div>
                    <button onclick="openUserModal()" class="btn-primary" style="width: auto; margin: 0;">Add New Account</button>
                    <?php else: ?>
                    <button onclick="openSQModal()" class="btn-primary" style="width: auto; margin: 0;">Add New Question</button>
                    <?php endif; ?>
                </div>
            </header>
            <!-- Tab Navigation -->
            <div style="display:flex; gap:4px; margin-bottom:20px; border-bottom:2px solid #e2e8f0;">
                <a href="?tab=accounts" style="padding:10px 20px; text-decoration:none; font-size:14px; font-weight:600; color:<?= $active_tab==='accounts'?'#0096d6':'#64748b' ?>; border-bottom:<?= $active_tab==='accounts'?'2px solid #0096d6':'2px solid transparent' ?>; margin-bottom:-2px;">Accounts</a>
                <a href="?tab=sq" style="padding:10px 20px; text-decoration:none; font-size:14px; font-weight:600; color:<?= $active_tab==='sq'?'#0096d6':'#64748b' ?>; border-bottom:<?= $active_tab==='sq'?'2px solid #0096d6':'2px solid transparent' ?>; margin-bottom:-2px;">Security Questions</a>
            </div>

            <?php if ($msg || isset($_GET['msg'])): ?>
                <div class="alert alert-success" style="padding:15px; background:#dcfce7; color:#166534; margin-bottom:20px; border-radius:6px;"><?= htmlspecialchars($msg ?: $_GET['msg']) ?></div>
            <?php endif; ?>
            <?php if (!empty($reset_error)): ?>
                <div class="alert alert-danger" style="padding:15px; background:#fee2e2; color:#991b1b; margin-bottom:20px; border-radius:6px;"><?= htmlspecialchars($reset_error) ?></div>
            <?php endif; ?>

            <?php if ($active_tab === 'sq'): ?>
            <!-- Security Questions Tab -->
            <div class="card">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>QUESTION</th>
                            <th>STATUS</th>
                            <th>ACTIONS</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($security_questions_list as $sq): ?>
                        <tr>
                            <td style="padding:12px; font-size:14px;"><?= $sq['id'] ?></td>
                            <td style="padding:12px; font-size:14px;"><?= htmlspecialchars($sq['question_text']) ?></td>
                            <td style="padding:12px;">
                                <span style="background:<?= $sq['is_active']?'#dcfce7':'#fee2e2' ?>; color:<?= $sq['is_active']?'#166534':'#991b1b' ?>; padding:3px 10px; border-radius:12px; font-size:12px; font-weight:600;">
                                    <?= $sq['is_active'] ? 'Active' : 'Inactive' ?>
                                </span>
                            </td>
                            <td class="table-actions">
                                <button onclick='openSQModal(<?= json_encode($sq) ?>)' class="action-btn edit" title="Edit">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                    <span class="action-label">Edit</span>
                                </button>
                                <a href="#" class="action-btn delete" onclick="showConfirm('Delete this security question? Users who selected it may be affected.', () => window.location.href='?delete_sq=<?= $sq['id'] ?>&tab=sq', 'danger')" title="Delete">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6l-1 14H6L5 6"></path><path d="M10 11v6"></path><path d="M14 11v6"></path><path d="M9 6V4h6v2"></path></svg>
                                    <span class="action-label">Delete</span>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($security_questions_list)): ?>
                        <tr><td colspan="4" style="padding:20px; text-align:center; color:#64748b;">No security questions yet. Add some using the button above.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <!-- Filters Section -->
            <div class="card" style="margin-bottom: 20px; padding: 20px;">
                <h3 style="margin-top: 0; margin-bottom: 15px; font-size: 16px; font-weight: 600;">Filters</h3>
                <form method="GET" style="display: flex; gap: 12px; flex-wrap: wrap; align-items: flex-end;">
                    <!-- Search Box -->
                    <div style="flex: 1; min-width: 200px;">
                        <label style="display:block; font-size:12px; font-weight:600; margin-bottom:4px;">Search by Name or Email</label>
                        <input type="text" name="search" placeholder="Search..." value="<?= htmlspecialchars($search) ?>" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:6px; font-size:14px;">
                    </div>

                    <!-- Role Filter -->
                    <div style="min-width: 150px;">
                        <label style="display:block; font-size:12px; font-weight:600; margin-bottom:4px;">Role</label>
                        <select name="role" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:6px; font-size:14px;">
                            <option value="">All Roles</option>
                            <option value="user" <?= $role_filter === 'user' ? 'selected' : '' ?>>User</option>
                            <option value="it" <?= $role_filter === 'it' ? 'selected' : '' ?>>IT Staff</option>
                            <?php if ($user && $user['role'] === 'superadmin'): ?>
                                <option value="admin" <?= $role_filter === 'admin' ? 'selected' : '' ?>>Admin</option>
                                <option value="superadmin" <?= $role_filter === 'superadmin' ? 'selected' : '' ?>>Super Admin</option>
                            <?php endif; ?>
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

                    <!-- Status Filter -->
                    <div style="min-width: 130px;">
                        <label style="display:block; font-size:12px; font-weight:600; margin-bottom:4px;">Status</label>
                        <select name="status" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:6px; font-size:14px;">
                            <option value="">All Status</option>
                            <option value="1" <?= $status_filter === '1' ? 'selected' : '' ?>>Active</option>
                            <option value="0" <?= $status_filter === '0' ? 'selected' : '' ?>>Inactive</option>
                        </select>
                    </div>

                    <!-- Action Buttons -->
                    <div style="display: flex; gap: 10px;">
                        <button type="submit" style="padding:10px 20px; background:#3b82f6; color:#fff; border:none; border-radius:6px; cursor:pointer; font-weight:600;">Filter</button>
                        <a href="admin_accounts.php" style="padding:10px 20px; background:#f1f5f9; color:#333; border:none; border-radius:6px; cursor:pointer; font-weight:600; text-decoration:none; display:inline-block;">Reset</a>
                    </div>
                </form>
            </div>

            <div class="card">
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>NAME</th>
                                <th>EMAIL</th>
                                <th>ROLE</th>
                                <th>DEPARTMENT</th>
                                <th>STATUS</th>
                                <th>ACTIONS</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $u): ?>
                                <tr style="border-bottom: 1px solid #f1f5f9;">
                                    <td style="padding: 12px; font-size: 14px; font-weight: 600;"><?= htmlspecialchars($u['name']) ?></td>
                                    <td style="padding: 12px; font-size: 14px;"><?= htmlspecialchars($u['email']) ?></td>
                                    <td style="padding: 12px; font-size: 14px; text-transform: uppercase;"><?= $u['role'] ?></td>
                                    <td style="padding: 12px; font-size: 14px; color: #64748b;"><?= htmlspecialchars($u['dept_name'] ?: 'None') ?></td>
                                    <td style="padding: 12px;">
                                        <span class="status-badge" style="background: <?= $u['is_active'] ? '#dcfce7' : '#fee2e2' ?>; color: <?= $u['is_active'] ? '#166534' : '#991b1b' ?>;">
                                            <?= $u['is_active'] ? 'Active' : 'Inactive' ?>
                                        </span>
                                    </td>
                                    <td class="table-actions">
                                        <button onclick='openUserModal(<?= json_encode($u) ?>)' class="action-btn edit" title="Edit Account">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                            <span class="action-label">Edit</span>
                                        </button>
                                        <button onclick='openResetModal(<?= $u['id'] ?>)' class="action-btn pass" title="Reset Password">
                                             <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                                             <span class="action-label">Reset</span>
                                         </button>
                                         <a href="#" class="action-btn" style="color:#8b5cf6;" title="Reset Security Q&A" onclick="showConfirm('Reset security Q&A for this user? They will need to set it up again.', () => window.location.href='?reset_sq_user=<?= $u['id'] ?>', 'warning')">
                                             <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
                                             <span class="action-label">Reset Q&A</span>
                                         </a>
                                        <?php if ($f_view === 'active'): ?>
                                            <a href="#" class="action-btn delete" title="Archive Account" onclick="showConfirm('Archive this account? They will no longer be able to login.', () => window.location.href='?archive=<?= $u['id'] ?>', 'warning')">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="21 8 21 21 3 21 3 8"></polyline><rect x="1" y="3" width="22" height="5"></rect><line x1="10" y1="12" x2="14" y2="12"></line></svg>
                                                <span class="action-label">Archive</span>
                                            </a>
                                        <?php else: ?>
                                            <a href="#" class="action-btn edit" title="Restore Account" onclick="showConfirm('Restore this account?', () => window.location.href='?restore=<?= $u['id'] ?>', 'success')">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"></path><polyline points="3 3 3 8 8 8"></polyline></svg>
                                                <span class="action-label">Restore</span>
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
            <?php endif; // end accounts/sq tab ?>
        </main>
    </div>

    <!-- Security Question Modal -->
    <div id="sqModal" style="display:none; position:fixed; z-index:100; left:0; top:0; width:100%; height:100%; background:rgba(0,0,0,0.5);">
        <div style="background:#fff; margin:10% auto; padding:30px; border-radius:12px; width:480px; max-width:95%;">
            <h2 id="sqModalTitle" style="margin-top:0;">Add Security Question</h2>
            <form method="POST">
                <input type="hidden" name="sq_id" id="sq-id">
                <div style="margin-bottom:15px;">
                    <label style="display:block; font-size:12px; font-weight:600; margin-bottom:6px;">Question Text</label>
                    <textarea name="sq_text" id="sq-text" required rows="3" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:6px; font-size:14px; resize:vertical;"></textarea>
                </div>
                <div id="sq-active-wrap" style="margin-bottom:15px; display:none;">
                    <label style="display:flex; align-items:center; gap:8px; font-size:14px; cursor:pointer;">
                        <input type="checkbox" name="sq_active" id="sq-active" value="1" checked> Active
                    </label>
                </div>
                <div style="display:flex; gap:10px; justify-content:flex-end;">
                    <button type="button" onclick="closeModal('sqModal')" style="padding:10px 20px; border:none; background:#f1f5f9; border-radius:6px; cursor:pointer;">Cancel</button>
                    <button type="submit" name="save_sq" class="btn-primary" style="width:auto; margin:0; padding:10px 20px;">Save Question</button>
                </div>
            </form>
        </div>
    </div>

    <!-- User Modal -->
    <div id="userModal" style="display:none; position:fixed; z-index:100; left:0; top:0; width:100%; height:100%; background:rgba(0,0,0,0.5);">
        <div style="background:#fff; margin:5% auto; padding:30px; border-radius:12px; width:450px;">
            <h2 id="modalTitle">Add Account</h2>
            <form method="POST">
                <input type="hidden" name="user_id" id="f-id">
                <div style="margin-bottom:12px;">
                    <label style="display:block; font-size:12px; font-weight:600; margin-bottom:4px;">Full Name</label>
                    <input type="text" name="name" id="f-name" required style="width:100%; padding:10px; border:1px solid #ddd; border-radius:6px;">
                </div>
                <div style="margin-bottom:12px;">
                    <label style="display:block; font-size:12px; font-weight:600; margin-bottom:4px;">Email</label>
                    <input type="email" name="email" id="f-email" required style="width:100%; padding:10px; border:1px solid #ddd; border-radius:6px;">
                </div>
                <div id="pass-field" style="margin-bottom:12px;">
                    <label style="display:block; font-size:12px; font-weight:600; margin-bottom:4px;">Initial Password</label>
                    <input type="password" name="password" id="f-pass" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:6px;">
                </div>
                <div style="margin-bottom:12px;">
                    <label style="display:block; font-size:12px; font-weight:600; margin-bottom:4px;">Role</label>
                    <select name="role" id="f-role" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:6px;">
                        <option value="user">User</option>
                        <option value="it">IT Staff</option>
                        <?php if ($user): ?>
                            <?php if ($user['role'] === 'superadmin'): ?>
                                <option value="admin">Admin</option>
                                <option value="superadmin">Super Admin</option>
                            <?php elseif ($user['role'] === 'admin'): ?>
                                <!-- show admin role so an admin editing their own account doesn't lose it -->
                                <option value="admin">Admin</option>
                            <?php endif; ?>
                        <?php endif; ?>
                    </select>
                </div>
                <div style="margin-bottom:12px;" id="dept-field">
                    <label style="display:block; font-size:12px; font-weight:600; margin-bottom:4px;">Department <span id="dept-required" style="color:red;"></span></label>
                    <select name="department_id" id="f-dept" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:6px; margin-bottom:8px;">
                        <option value="">Select existing department...</option>
                        <?php foreach($depts as $d): ?>
                            <option value="<?= $d['id'] ?>"><?= htmlspecialchars($d['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <input type="text" name="new_department" id="f-new-dept" placeholder="Or enter new department name" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:6px; font-size:13px;">
                </div>
                <div style="margin-bottom:20px;">
                    <label style="display:flex; align-items:center; gap:8px; font-size:14px;">
                        <input type="checkbox" name="is_active" id="f-active" checked> Is Active
                    </label>
                </div>
                <div style="display:flex; gap:10px; justify-content:flex-end;">
                    <button type="button" onclick="closeModal('userModal')" style="padding:10px 20px; border:none; background:#f1f5f9; border-radius:6px; cursor:pointer;">Cancel</button>
                    <button type="submit" name="save_user" class="btn-primary" style="width:auto; margin:0; padding:10px 20px;" onclick="return validateForm(event);">Save Account</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Password Modal -->
    <div id="passModal" style="display:none; position:fixed; z-index:100; left:0; top:0; width:100%; height:100%; background:rgba(0,0,0,0.5);">
        <div style="background:#fff; margin:15% auto; padding:30px; border-radius:12px; width:400px;">
            <h2>Reset Password</h2>
            <form method="POST">
                <input type="hidden" name="reset_pass" value="1">
                <input type="hidden" name="user_id" id="r-id">
                <div style="margin-bottom:15px;">
                    <label style="display:block; font-size:12px; font-weight:600; margin-bottom:4px;">New Password</label>
                    <input type="password" name="new_password" id="r-new-password" required style="width:100%; padding:10px; border:1px solid #ddd; border-radius:6px;">
                </div>
                <div style="margin-bottom:20px;">
                    <label style="display:block; font-size:12px; font-weight:600; margin-bottom:4px;">Confirm New Password</label>
                    <input type="password" name="confirm_password" id="r-confirm-password" required style="width:100%; padding:10px; border:1px solid #ddd; border-radius:6px;">
                </div>
                <div style="display:flex; gap:10px; justify-content:flex-end;">
                    <button type="button" onclick="closeModal('passModal')" style="padding:10px 20px; border:none; background:#f1f5f9; border-radius:6px; cursor:pointer;">Cancel</button>
                    <button type="button" class="btn-primary" style="width:auto; margin:0; padding:10px 20px;" onclick="confirmReset(this.form)">Reset Now</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function confirmReset(form) {
            const newPass = form.querySelector('[name="new_password"]').value;
            const confirmPass = form.querySelector('[name="confirm_password"]').value;

            if (newPass.length < 6) {
                if (typeof showAlert === 'function') showAlert('Password must be at least 6 characters.', 'danger');
                else alert('Password must be at least 6 characters.');
                return;
            }

            if (newPass !== confirmPass) {
                if (typeof showAlert === 'function') showAlert('Password and confirmation do not match.', 'danger');
                else alert('Password and confirmation do not match.');
                return;
            }

            showConfirm('Are you sure you want to reset this user\'s password?', function() {
                form.submit();
            }, 'primary');
        }
        // expose current user role for client-side restrictions
        const currentRole = <?= json_encode($user['role']) ?>;

        function validateForm(e) {
            const isCreating = !document.getElementById('f-id').value;
            const role = document.getElementById('f-role').value;
            
            if (isCreating && (role === 'user' || role === 'it')) {
                if (!validateDept()) {
                    e.preventDefault();
                    showAlert('Department is required for new User/IT accounts. Please select an existing department or enter a new one.', 'danger');
                    return false;
                }
            }
            return true;
        }
        
        function openUserModal(user = null) {
            document.getElementById('modalTitle').innerText = user ? 'Edit Account' : 'Add Account';
            document.getElementById('f-id').value = user ? user.id : '';
            document.getElementById('f-name').value = user ? user.name : '';
            document.getElementById('f-email').value = user ? user.email : '';
            document.getElementById('f-role').value = user ? user.role : 'user';
            document.getElementById('f-dept').value = user ? user.department_id || '' : '';
            document.getElementById('f-new-dept').value = '';
            document.getElementById('f-active').checked = user ? (user.is_active == 1) : true;
            document.getElementById('pass-field').style.display = user ? 'none' : 'block';
            document.getElementById('f-pass').required = !user;
            
            // disable role selector if admin is editing an admin account (i.e. self)
            const roleSelect = document.getElementById('f-role');
            if (currentRole === 'admin' && user && user.role === 'admin') {
                roleSelect.disabled = true;
            } else {
                roleSelect.disabled = false;
            }

            // Update department requirement based on role and mode
            updateDepartmentRequirement();
            
            document.getElementById('userModal').style.display = 'block';
        }
        
        function updateDepartmentRequirement() {
            const isCreating = !document.getElementById('f-id').value;
            const role = document.getElementById('f-role').value;
            const deptField = document.getElementById('dept-field');
            const deptRequired = document.getElementById('dept-required');
            const deptSelect = document.getElementById('f-dept');
            const deptInput = document.getElementById('f-new-dept');
            
            // Department is required for new User/IT accounts
            if (isCreating && (role === 'user' || role === 'it')) {
                deptRequired.innerText = '*';
                deptField.style.borderLeft = '3px solid #ef4444';
                deptField.style.paddingLeft = '10px';
                // Add validation
                deptSelect.addEventListener('change', validateDept);
                deptInput.addEventListener('input', validateDept);
            } else {
                deptRequired.innerText = '';
                deptField.style.borderLeft = 'none';
                deptField.style.paddingLeft = '0';
            }
        }
        
        function validateDept() {
            const deptSelect = document.getElementById('f-dept');
            const deptInput = document.getElementById('f-new-dept');
            const isValid = deptSelect.value || deptInput.value.trim();
            return isValid;
        }
        
        // Update requirement when role changes
        document.addEventListener('DOMContentLoaded', function() {
            const roleSelect = document.getElementById('f-role');
            if (roleSelect) {
                roleSelect.addEventListener('change', updateDepartmentRequirement);
            }
        });
        
        function openResetModal(id) {
            document.getElementById('r-id').value = id;
            document.getElementById('passModal').style.display = 'block';
        }
        function closeModal(id) { document.getElementById(id).style.display = 'none'; }

        function openSQModal(sq = null) {
            document.getElementById('sqModalTitle').innerText = sq ? 'Edit Security Question' : 'Add Security Question';
            document.getElementById('sq-id').value = sq ? sq.id : '';
            document.getElementById('sq-text').value = sq ? sq.question_text : '';
            document.getElementById('sq-active-wrap').style.display = sq ? 'block' : 'none';
            if (sq) document.getElementById('sq-active').checked = sq.is_active == 1;
            document.getElementById('sqModal').style.display = 'block';
        }
    </script>
</body>
</html>
