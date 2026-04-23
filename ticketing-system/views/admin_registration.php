<?php
require_once __DIR__ . '/../config/functions.php';
require_login();
require_role('admin');

$pdo = get_pdo();
$user = current_user();
$msg = '';
$err = '';

// Handle Create User
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_user'])) {
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'user';

    if ($name && $email && $password) {
        // RBAC: preventing normal admin from adding admins or superadmins
        if ($user && $user['role'] === 'admin' && in_array($role, ['admin','superadmin'])) {
            $err = "Insufficient permissions to assign this role.";
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            try {
                $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
                $stmt->execute([$name, $email, $hashed, $role]);
                header("Location: admin_registration.php?msg=User created successfully");
                exit;
            } catch (PDOException $e) {
                $err = "Error: " . $e->getMessage();
            }
        }
    } else {
        $err = "All fields are required.";
    }
}

// Handle Reset Password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password'])) {
    $user_id = $_POST['user_id'] ?? '';
    $new_password = $_POST['new_password'] ?? '';

    if ($user_id && $new_password) {
        $hashed = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->execute([$hashed, $user_id]);
        header("Location: admin_registration.php?msg=Password reset successfully");
        exit;
    } else {
        $err = "User and new password are required.";
    }
}

// Get filter parameters
$search = $_GET['search'] ?? '';
$role_filter = $_GET['role'] ?? '';

// Build query with filters
$query = "SELECT id, name, email, role FROM users WHERE 1=1";
$params = [];
// admin role should only see non-admin accounts in list
if ($user && $user['role'] === 'admin') {
    $query .= " AND role IN ('user','it')";
}

if ($search) {
    $query .= " AND (name LIKE ? OR email LIKE ?)";
    $searchTerm = '%' . $search . '%';
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

if ($role_filter) {
    $query .= " AND role = ?";
    $params[] = $role_filter;
}

$query .= " ORDER BY created_at DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$users = $stmt->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Registration - Admin Panel</title>
    <link rel="stylesheet" href="../public/styles.css">
    <style>
        .form-grid { display: grid; grid-template-columns: 1fr 1.5fr; gap: 30px; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; font-size: 13px; font-weight: 600; color: #4b5563; margin-bottom: 5px; }
        .form-group input, .form-group select { width: 100%; padding: 10px; border: 1px solid #e5e7eb; border-radius: 6px; }
        .btn-submit { background: #0d9488; color: white; border: none; padding: 10px 20px; border-radius: 6px; cursor: pointer; font-weight: 600; }
        .alert { padding: 15px; border-radius: 6px; margin-bottom: 20px; font-size: 14px; }
        .alert-success { background: #dcfce7; color: #166534; }
        .alert-error { background: #fee2e2; color: #991b1b; }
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
                <h1 class="content-title">User Management</h1>
            </header>

            <?php if ($msg): ?>
                <div class="alert alert-success"><?= htmlspecialchars($msg) ?></div>
            <?php endif; ?>
            <?php if ($err): ?>
                <div class="alert alert-error"><?= htmlspecialchars($err) ?></div>
            <?php endif; ?>

            <div class="form-grid">
                <div class="card">
                    <h2 class="content-title" style="font-size: 18px; margin-bottom: 20px;">Create New Account</h2>
                    <form method="POST">
                        <div class="form-group">
                            <label>Full Name</label>
                            <input type="text" name="name" required>
                        </div>
                        <div class="form-group">
                            <label>Email Address</label>
                            <input type="email" name="email" required>
                        </div>
                        <div class="form-group">
                            <label>Initial Password</label>
                            <input type="password" name="password" required>
                        </div>
                        <div class="form-group">
                            <label>Role</label>
                            <select name="role">
                                <option value="user">User</option>
                                <option value="it">IT Staff</option>
                                <?php if ($user && $user['role'] === 'superadmin'): ?>
                                    <option value="admin">Administrator</option>
                                <?php endif; ?>
                            </select>
                        </div>
                        <button type="submit" name="create_user" class="btn-submit">Create User</button>
                    </form>
                </div>

                <div class="card">
                    <h2 class="content-title" style="font-size: 18px; margin-bottom: 20px;">Existing Users</h2>
                    
                    <!-- Filters Section -->
                    <div style="margin-bottom: 20px; padding: 15px; background: #f8fafc; border-radius: 8px; border: 1px solid #e2e8f0;">
                        <h3 style="margin-top: 0; margin-bottom: 12px; font-size: 13px; font-weight: 600;">Filters</h3>
                        <form method="GET" style="display: flex; gap: 10px; flex-wrap: wrap; align-items: flex-end;">
                            <!-- Search Box -->
                            <div style="flex: 1; min-width: 150px;">
                                <label style="display:block; font-size:11px; font-weight:600; margin-bottom:4px;">Search by Name or Email</label>
                                <input type="text" name="search" placeholder="Search..." value="<?= htmlspecialchars($search) ?>" style="width:100%; padding:8px; border:1px solid #ddd; border-radius:6px; font-size:13px;">
                            </div>

                            <!-- Role Filter -->
                            <div style="min-width: 120px;">
                                <label style="display:block; font-size:11px; font-weight:600; margin-bottom:4px;">Role</label>
                                <select name="role" style="width:100%; padding:8px; border:1px solid #ddd; border-radius:6px; font-size:13px;">
                                    <option value="">All Roles</option>
                                    <option value="user" <?= $role_filter === 'user' ? 'selected' : '' ?>>User</option>
                                    <option value="it" <?= $role_filter === 'it' ? 'selected' : '' ?>>IT Staff</option>
                                    <?php if ($user && $user['role'] === 'superadmin'): ?>
                                        <option value="admin" <?= $role_filter === 'admin' ? 'selected' : '' ?>>Admin</option>
                                    <?php endif; ?>
                                </select>
                            </div>

                            <!-- Action Buttons -->
                            <div style="display: flex; gap: 8px;">
                                <button type="submit" style="padding:8px 15px; background:#3b82f6; color:#fff; border:none; border-radius:6px; cursor:pointer; font-weight:600; font-size:13px;">Filter</button>
                                <a href="admin_registration.php" style="padding:8px 15px; background:#f1f5f9; color:#333; border:none; border-radius:6px; cursor:pointer; font-weight:600; text-decoration:none; display:inline-block; font-size:13px;">Reset</a>
                            </div>
                        </form>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr style="border-bottom: 2px solid #f1f5f9; text-align: left;">
                                    <th style="padding: 10px; font-size: 13px;">Name</th>
                                    <th style="padding: 10px; font-size: 13px;">Role</th>
                                    <th style="padding: 10px; font-size: 13px;">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0;">
                                    <td colspan="3" style="padding: 8px 10px; font-size: 12px; color: #64748b;"><strong><?= count($users) ?></strong> user<?= count($users) !== 1 ? 's' : '' ?> found</td>
                                </tr>
                                <?php foreach ($users as $u): ?>
                                    <tr style="border-bottom: 1px solid #f1f5f9;">
                                        <td style="padding: 10px; font-size: 14px;">
                                            <strong><?= htmlspecialchars($u['name']) ?></strong><br>
                                            <small style="color: #64748b;"><?= htmlspecialchars($u['email']) ?></small>
                                        </td>
                                        <td style="padding: 10px; font-size: 14px;">
                                            <span class="status-badge" style="background: #f1f5f9; color: #475569;"><?= $u['role'] ?></span>
                                        </td>
                                        <td style="padding: 10px;">
                                            <button onclick="document.getElementById('reset-<?= $u['id'] ?>').style.display='block'" style="background: none; border: none; color: #0284c7; cursor: pointer; font-size: 12px; font-weight: 600;">Reset Password</button>
                                            
                                            <div id="reset-<?= $u['id'] ?>" style="display: none; margin-top: 10px;">
                                                <form method="POST" style="display: flex; gap: 5px;">
                                                    <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                                    <input type="password" name="new_password" placeholder="New pass" style="padding: 5px; font-size: 12px; width: 100px;" required>
                                                    <button type="submit" name="reset_password" class="btn-submit" style="padding: 5px 10px; font-size: 12px;">Go</button>
                                                    <button type="button" onclick="this.parentElement.parentElement.style.display='none'" style="padding: 5px; font-size: 12px; background: #e5e7eb; border: none; border-radius: 4px;">X</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
