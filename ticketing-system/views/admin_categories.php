<?php
require_once __DIR__ . '/../config/functions.php';
require_login();
require_role('admin');

$pdo = get_pdo();
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_cat'])) {
    $id = $_POST['cat_id'] ?: null;
    $name = $_POST['name'];
    $type = $_POST['type'];
    
    if ($id) {
        $stmt = $pdo->prepare("UPDATE categories SET name=?, type=? WHERE id=?");
        $stmt->execute([$name, $type, $id]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO categories (name, type) VALUES (?, ?)");
        $stmt->execute([$name, $type]);
    }
    header("Location: admin_categories.php?msg=Concern saved");
    exit;
}

// Handle Archive
if (isset($_GET['archive'])) {
    $stmt = $pdo->prepare("UPDATE categories SET is_archived = 1 WHERE id = ?");
    $stmt->execute([$_GET['archive']]);
    header("Location: admin_categories.php?msg=Concern archived"); exit;
}

// Handle Restore
if (isset($_GET['restore'])) {
    $stmt = $pdo->prepare("UPDATE categories SET is_archived = 0 WHERE id = ?");
    $stmt->execute([$_GET['restore']]);
    header("Location: admin_categories.php?msg=Concern restored"); exit;
}

if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM categories WHERE id=?");
    $stmt->execute([$_GET['delete']]);
    header("Location: admin_categories.php?msg=Deleted"); exit;
}

// Get filter parameters
$search = $_GET['search'] ?? '';
$type_filter = $_GET['type'] ?? '';
$f_view = $_GET['view'] ?? 'active'; // 'active' or 'archived'

// Build query with filters
$query = "SELECT * FROM categories WHERE is_archived = " . ($f_view === 'archived' ? '1' : '0');
$params = [];

if ($search) {
    $query .= " AND name LIKE ?";
    $params[] = '%' . $search . '%';
}

if ($type_filter) {
    $query .= " AND type = ?";
    $params[] = $type_filter;
}

// Pagination
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

// Count total for pagination
$count_query = "SELECT COUNT(*) FROM categories WHERE is_archived = " . ($f_view === 'archived' ? '1' : '0');
if ($search) $count_query .= " AND name LIKE ?";
if ($type_filter) $count_query .= " AND type = ?";

$count_stmt = $pdo->prepare($count_query);
$count_stmt->execute($params);
$total_rows = $count_stmt->fetchColumn();
$total_pages = ceil($total_rows / $limit);

$query .= " ORDER BY type ASC, name ASC LIMIT $limit OFFSET $offset";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$categories = $stmt->fetchAll();

// Main table data (Existing concerns)
$submitted_concerns_data = $categories;

// separate hardware/software for two-column display
$hardware_data = array_filter($submitted_concerns_data, function($c){ return $c['type'] === 'hardware'; });
$software_data = array_filter($submitted_concerns_data, function($c){ return $c['type'] === 'software'; });
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Concern - Admin Panel</title>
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
                <h1 class="content-title">Create Concern</h1>
                <div style="display: flex; gap: 10px; align-items: center;">
                    <div class="view-toggle">
                        <a href="?view=active" class="toggle-btn <?= $f_view === 'active' ? 'active' : '' ?>">Active</a>
                        <a href="?view=archived" class="toggle-btn <?= $f_view === 'archived' ? 'active' : '' ?>">Archived</a>
                    </div>
                    <button onclick="openModal()" class="btn-primary" style="width: auto; margin: 0;">Create Concern</button>
                </div>
            </header>

            <?php if ($msg || isset($_GET['msg'])): ?>
                <div class="alert alert-success" style="padding:15px; background:#dcfce7; color:#166534; margin-bottom:20px; border-radius:6px;"><?= htmlspecialchars($msg ?: $_GET['msg']) ?></div>
            <?php endif; ?>

            <!-- Filters Section -->
            <div class="card" style="margin-bottom: 20px; padding: 20px;">
                <h3 style="margin-top: 0; margin-bottom: 15px; font-size: 16px; font-weight: 600;">Filters</h3>
                <form method="GET" style="display: flex; gap: 12px; flex-wrap: wrap; align-items: flex-end;">
                    <!-- Search Box -->
                    <div style="flex: 1; min-width: 200px;">
                        <label style="display:block; font-size:12px; font-weight:600; margin-bottom:4px;">Search by Name</label>
                        <input type="text" name="search" placeholder="Search..." value="<?= htmlspecialchars($search) ?>" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:6px; font-size:14px;">
                    </div>

                    <!-- Type Filter -->
                    <div style="min-width: 150px;">
                        <label style="display:block; font-size:12px; font-weight:600; margin-bottom:4px;">Category Type</label>
                        <select name="type" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:6px; font-size:14px;">
                            <option value="">All Types</option>
                            <option value="hardware" <?= $type_filter === 'hardware' ? 'selected' : '' ?>>Hardware</option>
                            <option value="software" <?= $type_filter === 'software' ? 'selected' : '' ?>>Software</option>
                        </select>
                    </div>

                    <!-- Action Buttons -->
                    <div style="display: flex; gap: 10px;">
                        <button type="submit" style="padding:10px 20px; background:#3b82f6; color:#fff; border:none; border-radius:6px; cursor:pointer; font-weight:600;">Filter</button>
                        <a href="admin_categories.php" style="padding:10px 20px; background:#f1f5f9; color:#333; border:none; border-radius:6px; cursor:pointer; font-weight:600; text-decoration:none; display:inline-block;">Reset</a>
                    </div>
                </form>
            </div>

            <div class="card">
                <div style="display:flex; gap:20px; flex-wrap:wrap;">
                    <!-- hardware column -->
                    <div style="flex:1; min-width:300px;">
                        <h3 style="margin-top:0; margin-bottom:10px;">Hardware</h3>
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>CONCERN</th>
                                        <th>ACTION</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($hardware_data as $tc): ?>
                                        <tr>
                                            <td style="color: #1e293b; font-weight: 600; word-break: break-word;"><?= htmlspecialchars($tc['name'] ?: 'N/A') ?></td>
                                            <td class="table-actions" style="justify-content: flex-end;">
                                                <button onclick='openModal(<?= json_encode($tc) ?>)' class="action-btn edit" title="Edit Concern">
                                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                                    <span class="action-label">Edit</span>
                                                </button>
                                                <?php if ($f_view === 'active'): ?>
                                                    <a href="#" class="action-btn delete" title="Archive Concern" onclick="showConfirm('Archive this concern?', () => window.location.href='?archive=<?= $tc['id'] ?>', 'warning')">
                                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="21 8 21 21 3 21 3 8"></polyline><rect x="1" y="3" width="22" height="5"></rect><line x1="10" y1="12" x2="14" y2="12"></line></svg>
                                                        <span class="action-label">Archive</span>
                                                    </a>
                                                <?php else: ?>
                                                    <a href="#" class="action-btn edit" title="Restore Concern" onclick="showConfirm('Restore this concern?', () => window.location.href='?restore=<?= $tc['id'] ?>', 'success')">
                                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"></path><polyline points="3 3 3 8 8 8"></polyline></svg>
                                                        <span class="action-label">Restore</span>
                                                    </a>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; if(empty($hardware_data)): ?>
                                        <tr><td colspan="2" style="text-align:center;color:#94a3b8;">No hardware concerns.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- software column -->
                    <div style="flex:1; min-width:300px;">
                        <h3 style="margin-top:0; margin-bottom:10px;">Software</h3>
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>CONCERN</th>
                                        <th>ACTION</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($software_data as $tc): ?>
                                        <tr>
                                            <td style="color: #1e293b; font-weight: 600; word-break: break-word;"><?= htmlspecialchars($tc['name'] ?: 'N/A') ?></td>
                                            <td class="table-actions" style="justify-content: flex-end;">
                                                <button onclick='openModal(<?= json_encode($tc) ?>)' class="action-btn edit" title="Edit Concern">
                                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                                    <span class="action-label">Edit</span>
                                                </button>
                                                <?php if ($f_view === 'active'): ?>
                                                    <a href="#" class="action-btn delete" title="Archive Concern" onclick="showConfirm('Archive this concern?', () => window.location.href='?archive=<?= $tc['id'] ?>', 'warning')">
                                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="21 8 21 21 3 21 3 8"></polyline><rect x="1" y="3" width="22" height="5"></rect><line x1="10" y1="12" x2="14" y2="12"></line></svg>
                                                        <span class="action-label">Archive</span>
                                                    </a>
                                                <?php else: ?>
                                                    <a href="#" class="action-btn edit" title="Restore Concern" onclick="showConfirm('Restore this concern?', () => window.location.href='?restore=<?= $tc['id'] ?>', 'success')">
                                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"></path><polyline points="3 3 3 8 8 8"></polyline></svg>
                                                        <span class="action-label">Restore</span>
                                                    </a>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; if(empty($software_data)): ?>
                                        <tr><td colspan="2" style="text-align:center;color:#94a3b8;">No software concerns.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Pagination Footer unchanged -->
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

    <!-- Category Modal -->
    <div id="cModal" style="display:none; position:fixed; z-index:100; left:0; top:0; width:100%; height:100%; background:rgba(0,0,0,0.5);">
        <div style="background:#fff; margin:5% auto; padding:40px; border-radius:12px; width:1100px; max-width: 95%;">
            <div style="display: grid; grid-template-columns: 350px 1fr; gap: 40px;">
                <!-- Left side: Form -->
                <div id="create-concern-form-container">
                    <h2 id="modalTitle" style="margin-top: 0; margin-bottom: 25px; font-size: 20px; font-weight: 700; color: #1e293b;">Create Concern</h2>
                    
                    <form method="POST">
                        <input type="hidden" name="cat_id" id="f-id">
                        <div style="margin-bottom:15px;">
                            <label style="display:block; font-size:12px; font-weight:600; margin-bottom:8px; text-transform: uppercase; color: #64748b;">CATEGORY TYPE</label>
                            <select name="type" id="f-type" required style="width:100%; padding:12px; border:1px solid #e2e8f0; border-radius:8px;">
                                <option value="hardware">HARDWARE</option>
                                <option value="software">SOFTWARE</option>
                            </select>
                        </div>

                        <div style="margin-bottom:25px;">
                            <label style="display:block; font-size:12px; font-weight:600; margin-bottom:8px; text-transform: uppercase; color: #64748b;">CONCERN</label>
                            <input type="text" name="name" id="f-name" required style="width:100%; padding:12px; border:1px solid #e2e8f0; border-radius:8px;" placeholder="Type the concern name">
                        </div>
                        <div style="display:flex; gap:12px; justify-content:flex-start;">
                            <button type="submit" name="save_cat" class="btn-primary" style="width:auto; margin:0; padding:12px 25px;">Create Concern</button>
                            <button type="button" onclick="closeModal()" style="padding:12px 25px; border:none; background:#f1f5f9; color: #475569; font-weight: 600; border-radius:8px; cursor:pointer;">Cancel</button>
                        </div>
                    </form>
                </div>

                <!-- Right side: Existing Concern Types -->
                <div style="background: #f8fafc; padding: 25px; border-radius: 12px; border: 1px solid #e2e8f0; max-height: 500px; overflow-y: auto;">
                    <h3 style="margin-top: 0; margin-bottom: 20px; font-size: 16px; font-weight: 700; color: #1e293b; display: flex; align-items: center; gap: 8px;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                        Existing Concern Types
                    </h3>
                    
                    <div style="width: 100%;">
                        <div style="display: grid; grid-template-columns: 80px 1fr 80px; gap: 10px; padding-bottom: 10px; border-bottom: 2px solid #e2e8f0; margin-bottom: 10px; font-size: 10px; font-weight: 800; color: #64748b; text-transform: uppercase;">
                            <div>TYPE</div>
                            <div>CONCERN NAME</div>
                            <div style="text-align: right;">ACTIONS</div>
                        </div>
                        <div id="existing-concerns-mini-list">
                            <?php foreach ($categories as $c): ?>
                                <div style="background: white; padding: 12px; border-radius: 8px; margin-bottom: 8px; border: 1px solid #e2e8f0; display: grid; grid-template-columns: 80px 1fr 80px; gap: 10px; align-items: center; font-size: 11px;">
                                    <div style="font-weight: 700; text-transform: uppercase; color: <?= strtolower($c['type'])=='hardware' ? '#0d9488' : '#8b5cf6' ?>;">
                                        <?= htmlspecialchars(strtoupper($c['type'])) ?>
                                    </div>

                                    <div style="font-weight: 600; color: #1e293b;"><?= htmlspecialchars($c['name']) ?></div>
                                    <div style="text-align: right; display: flex; gap: 5px; justify-content: flex-end;">
                                        <button onclick='openModal(<?= json_encode($c) ?>)' class="action-btn edit" title="Edit">
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                            <span class="action-label">Edit</span>
                                        </button>
                                        <?php if ($f_view === 'active'): ?>
                                            <a href="#" class="action-btn delete" title="Archive" onclick="showConfirm('Archive this concern?', () => window.location.href='?archive=<?= $c['id'] ?>', 'warning')">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="21 8 21 21 3 21 3 8"></polyline><rect x="1" y="3" width="22" height="5"></rect><line x1="10" y1="12" x2="14" y2="12"></line></svg>
                                            </a>
                                        <?php else: ?>
                                            <a href="#" class="action-btn edit" title="Restore" onclick="showConfirm('Restore this concern?', () => window.location.href='?restore=<?= $c['id'] ?>', 'success')">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"></path><polyline points="3 3 3 8 8 8"></polyline></svg>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function openModal(c = null) {
            document.getElementById('modalTitle').innerText = c ? 'Edit Concern' : 'Create Concern';
            document.getElementById('f-id').value = c ? c.id : '';
            document.getElementById('f-type').value = c ? c.type : 'hardware';
            document.getElementById('f-name').value = c ? c.name : '';
            document.querySelector('button[name="save_cat"]').innerText = c ? 'Save Concern' : 'Create Concern';
            document.getElementById('cModal').style.display = 'block';
        }
        function closeModal() { document.getElementById('cModal').style.display = 'none'; }
    </script>
</body>
</html>
