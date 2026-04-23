<?php
require_once __DIR__ . '/../config/functions.php';
require_login();
require_role('admin');

$pdo = get_pdo();
$msg = '';

// Handle concern priority assignment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_concern_priorities'])) {
    $cat_priorities = $_POST['cat_priority'] ?? [];
    foreach ($cat_priorities as $cat_id => $pri_id) {
        $pdo->prepare("UPDATE categories SET default_priority_id=? WHERE id=?")
            ->execute([$pri_id ?: null, $cat_id]);
    }
    header("Location: admin_priorities.php?tab=concerns&msg=Concern+priorities+saved"); exit;
}

$active_tab = $_GET['tab'] ?? 'priorities';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_priority'])) {
    $id = $_POST['priority_id'] ?: null;
    $name = $_POST['name'];
    $rank = $_POST['ranking'];
    $color = $_POST['color_code'];

    if ($id) {
        $stmt = $pdo->prepare("UPDATE priorities SET name=?, ranking=?, color_code=? WHERE id=?");
        $stmt->execute([$name, $rank, $color, $id]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO priorities (name, ranking, color_code) VALUES (?, ?, ?)");
        $stmt->execute([$name, $rank, $color]);
    }
    header("Location: admin_priorities.php?msg=Priority saved");
    exit;
}

// Handle Archive
if (isset($_GET['archive'])) {
    $stmt = $pdo->prepare("UPDATE priorities SET is_archived = 1 WHERE id = ?");
    $stmt->execute([$_GET['archive']]);
    header("Location: admin_priorities.php?msg=Priority archived"); exit;
}

// Handle Restore
if (isset($_GET['restore'])) {
    $stmt = $pdo->prepare("UPDATE priorities SET is_archived = 0 WHERE id = ?");
    $stmt->execute([$_GET['restore']]);
    header("Location: admin_priorities.php?msg=Priority restored"); exit;
}

if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM priorities WHERE id=?");
    $stmt->execute([$_GET['delete']]);
    header("Location: admin_priorities.php?msg=Deleted"); exit;
}

// Get filter parameters
$search = $_GET['search'] ?? '';
$f_view = $_GET['view'] ?? 'active'; // 'active' or 'archived'

// Build query with filters
$query = "SELECT * FROM priorities WHERE is_archived = " . ($f_view === 'archived' ? '1' : '0');
$params = [];

if ($search) {
    $query .= " AND name LIKE ?";
    $params[] = '%' . $search . '%';
}

// Pagination
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

// Count total for pagination
$count_query = "SELECT COUNT(*) FROM priorities WHERE is_archived = " . ($f_view === 'archived' ? '1' : '0');
if ($search) $count_query .= " AND name LIKE ?";

$count_stmt = $pdo->prepare($count_query);
$count_stmt->execute($params);
$total_rows = $count_stmt->fetchColumn();
$total_pages = ceil($total_rows / $limit);

$query .= " ORDER BY ranking ASC LIMIT $limit OFFSET $offset";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$priorities = $stmt->fetchAll();

// Fetch all priorities for dropdown (unfiltered)
$all_priorities = $pdo->query("SELECT * FROM priorities WHERE is_archived=0 ORDER BY ranking ASC")->fetchAll();

// Fetch categories with their current default priority
$categories_list = $pdo->query("SELECT c.*, p.name as priority_name, p.color_code FROM categories c LEFT JOIN priorities p ON c.default_priority_id = p.id ORDER BY c.type ASC, c.name ASC")->fetchAll();

// Separate hardware and software categories
$hardware_categories = array_filter($categories_list, function($cat) {
    return strtoupper($cat['type']) === 'HARDWARE';
});
$software_categories = array_filter($categories_list, function($cat) {
    return strtoupper($cat['type']) === 'SOFTWARE';
});
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Priority Management - Admin Panel</title>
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
                <h1 class="content-title">Priority Management</h1>
                <button onclick="openModal()" class="btn-primary" style="width: auto; margin: 0;">Add New Priority</button>
            </header>

            <?php if ($msg || isset($_GET['msg'])): ?>
                <div class="alert alert-success" style="padding:15px; background:#dcfce7; color:#166534; margin-bottom:20px; border-radius:6px;"><?= htmlspecialchars($msg ?: $_GET['msg']) ?></div>
            <?php endif; ?>

            <!-- Concerns Priority Mapping Section (Two Column Layout) -->
            <div class="card" style="margin-bottom: 30px;">
                <div style="padding: 20px; border-bottom: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: center;">
                    <h2 style="font-size: 18px; font-weight: 700; color: #1e293b; margin: 0;">Automated Concern Priorities</h2>
                    <p style="font-size: 13px; color: #64748b; margin: 0;">Set default priorities for hardware and software concerns.</p>
                </div>
                <form method="POST">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1px; background: #f1f5f9;">
                        <!-- Hardware Column -->
                        <div style="background: #fff; padding: 0;">
                            <div style="padding: 12px 20px; background: #f8fafc; border-bottom: 1px solid #f1f5f9; font-weight: 800; color: #008cc9; font-size: 11px; letter-spacing: 1px; text-transform: uppercase;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 4px; vertical-align: middle;"><rect x="2" y="2" width="20" height="8" rx="2" ry="2"></rect><rect x="2" y="14" width="20" height="8" rx="2" ry="2"></rect><line x1="6" y1="6" x2="6" y2="6"></line><line x1="6" y1="18" x2="6" y2="18"></line></svg>
                                Hardware Concerns
                            </div>
                            <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                                <table class="data-table" style="border: 0;">
                                    <thead style="position: sticky; top: 0; z-index: 10; background: #fff;">
                                        <tr>
                                            <th style="font-size: 10px; padding: 10px 20px;">CONCERN NAME</th>
                                            <th style="font-size: 10px; padding: 10px 20px;">PRIORITY</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($hardware_categories)): ?>
                                            <tr><td colspan="2" style="text-align: center; padding: 20px; color: #94a3b8; font-size: 12px;">No hardware concerns found</td></tr>
                                        <?php else: ?>
                                            <?php foreach ($hardware_categories as $cat): ?>
                                                <tr>
                                                    <td style="font-weight: 600; color: #1e293b; font-size: 13px; padding: 10px 20px;"><?= htmlspecialchars($cat['name']) ?></td>
                                                    <td style="padding: 10px 20px;">
                                                        <select name="cat_priority[<?= $cat['id'] ?>]" style="padding: 6px; border-radius: 6px; border: 1px solid #e2e8f0; width: 100%; font-size: 12px; font-weight: 500;" required>
                                                            <?php foreach ($all_priorities as $p): ?>
                                                                <option value="<?= $p['id'] ?>" <?= ($cat['default_priority_id'] == $p['id']) ? 'selected' : '' ?> style="color: <?= $p['color_code'] ?>; font-weight: bold;">
                                                                    <?= htmlspecialchars($p['name']) ?>
                                                                </option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Software Column -->
                        <div style="background: #fff; padding: 0; border-left: 1px solid #f1f5f9;">
                            <div style="padding: 12px 20px; background: #f8fafc; border-bottom: 1px solid #f1f5f9; font-weight: 800; color: #008cc9; font-size: 11px; letter-spacing: 1px; text-transform: uppercase;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 4px; vertical-align: middle;"><path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"></path><polyline points="14 2 14 8 20 8"></polyline></svg>
                                Software Concerns
                            </div>
                            <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                                <table class="data-table" style="border: 0;">
                                    <thead style="position: sticky; top: 0; z-index: 10; background: #fff;">
                                        <tr>
                                            <th style="font-size: 10px; padding: 10px 20px;">CONCERN NAME</th>
                                            <th style="font-size: 10px; padding: 10px 20px;">PRIORITY</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($software_categories)): ?>
                                            <tr><td colspan="2" style="text-align: center; padding: 20px; color: #94a3b8; font-size: 12px;">No software concerns found</td></tr>
                                        <?php else: ?>
                                            <?php foreach ($software_categories as $cat): ?>
                                                <tr>
                                                    <td style="font-weight: 600; color: #1e293b; font-size: 13px; padding: 10px 20px;"><?= htmlspecialchars($cat['name']) ?></td>
                                                    <td style="padding: 10px 20px;">
                                                        <select name="cat_priority[<?= $cat['id'] ?>]" style="padding: 6px; border-radius: 6px; border: 1px solid #e2e8f0; width: 100%; font-size: 12px; font-weight: 500;" required>
                                                            <?php foreach ($all_priorities as $p): ?>
                                                                <option value="<?= $p['id'] ?>" <?= ($cat['default_priority_id'] == $p['id']) ? 'selected' : '' ?> style="color: <?= $p['color_code'] ?>; font-weight: bold;">
                                                                    <?= htmlspecialchars($p['name']) ?>
                                                                </option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <div style="padding: 20px; text-align: right; border-top: 1px solid #f1f5f9; background: #f8fafc;">
                        <button type="submit" name="save_concern_priorities" class="btn-primary" style="width: auto; margin: 0; padding: 10px 24px; font-size: 14px;">Update Concern Mappings</button>
                    </div>
                </form>
            </div>

            <hr style="margin: 40px 0; border: 0; border-top: 2px dashed #e2e8f0;">

            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h2 style="font-size: 18px; font-weight: 700; color: #1e293b; margin: 0;">Priority Levels Configuration</h2>
                <div class="view-toggle">
                    <a href="?view=active" class="toggle-btn <?= $f_view === 'active' ? 'active' : '' ?>">Active Levels</a>
                    <a href="?view=archived" class="toggle-btn <?= $f_view === 'archived' ? 'active' : '' ?>">Archived Levels</a>
                </div>
            </div>

            <!-- Filters Section -->
            <div class="card" style="margin-bottom: 20px; padding: 20px;">
                <form method="GET" style="display: flex; gap: 12px; flex-wrap: wrap; align-items: flex-end;">
                    <input type="hidden" name="view" value="<?= $f_view ?>">
                    <div style="flex: 1; min-width: 200px;">
                        <label style="display:block; font-size:12px; font-weight:600; margin-bottom:4px; color: #64748b; text-transform: uppercase;">Search Levels</label>
                        <input type="text" name="search" placeholder="Search by name..." value="<?= htmlspecialchars($search) ?>" style="width:100%; padding:10px; border:1px solid #e2e8f0; border-radius:6px; font-size:14px;">
                    </div>
                    <div style="display: flex; gap: 10px;">
                        <button type="submit" style="padding:10px 20px; background:#3b82f6; color:#fff; border:none; border-radius:6px; cursor:pointer; font-weight:600;">Filter</button>
                        <a href="admin_priorities.php" style="padding:10px 20px; background:#f1f5f9; color:#333; border:none; border-radius:6px; cursor:pointer; font-weight:600; text-decoration:none; display:inline-block;">Reset</a>
                    </div>
                </form>
            </div>

            <div class="card">
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>RANK</th>
                                <th>NAME</th>
                                <th>COLOR</th>
                                <th>ACTIONS</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($priorities as $p): ?>
                                <tr>
                                    <td style="font-weight: 700; color: #1e293b;"><?= $p['ranking'] ?></td>
                                    <td>
                                        <span class="priority-badge" style="background: <?= $p['color_code'] ?>20; color: <?= $p['color_code'] ?>; border: 1px solid <?= $p['color_code'] ?>;">
                                            <?= htmlspecialchars($p['name']) ?>
                                        </span>
                                    </td>
                                    <td style="font-family: monospace; color: #64748b;"><?= $p['color_code'] ?></td>
                                    <td class="table-actions">
                                        <button onclick='openModal(<?= json_encode($p) ?>)' class="action-btn edit" title="Edit Priority">
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                            <span class="action-label">Edit</span>
                                        </button>
                                        <?php if ($f_view === 'active'): ?>
                                            <a href="#" class="action-btn delete" title="Archive Priority" onclick="showConfirm('Archive this priority?', () => window.location.href='?archive=<?= $p['id'] ?>', 'warning')">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="21 8 21 21 3 21 3 8"></polyline><rect x="1" y="3" width="22" height="5"></rect><line x1="10" y1="12" x2="14" y2="12"></line></svg>
                                                <span class="action-label">Archive</span>
                                            </a>
                                        <?php else: ?>
                                            <a href="#" class="action-btn edit" title="Restore Priority" onclick="showConfirm('Restore this priority?', () => window.location.href='?restore=<?= $p['id'] ?>', 'success')">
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
                        Showing <?= count($priorities) ?> of <?= $total_rows ?> levels.
                    </div>
                    <div class="footer-right">
                        <div class="rows-per-page">
                            <span>Rows</span>
                            <select onchange="location.href='?<?= http_build_query(array_merge($_GET, ['page' => 1])) ?>&limit='+this.value">
                                <option value="10" <?= $limit == 10 ? 'selected' : '' ?>>10</option>
                                <option value="20" <?= $limit == 20 ? 'selected' : '' ?>>20</option>
                                <option value="50" <?= $limit == 50 ? 'selected' : '' ?>>50</option>
                            </select>
                        </div>
                        <div class="page-info">
                            <span>Page <?= $page ?> of <?= max(1, $total_pages) ?></span>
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

    <!-- Priority Modal -->
    <div id="pModal" style="display:none; position:fixed; z-index:100; left:0; top:0; width:100%; height:100%; background:rgba(0,0,0,0.5);">
        <div style="background:#fff; margin:10% auto; padding:30px; border-radius:12px; width:400px;">
            <h2 id="modalTitle">Add Priority</h2>
            <form method="POST">
                <input type="hidden" name="priority_id" id="f-id">
                <div style="margin-bottom:12px;">
                    <label style="display:block; font-size:12px; font-weight:600; margin-bottom:4px;">Priority Name</label>
                    <input type="text" name="name" id="f-name" required placeholder="e.g. Critical" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:6px;">
                </div>
                <div style="margin-bottom:12px;">
                    <label style="display:block; font-size:12px; font-weight:600; margin-bottom:4px;">Ranking (1=Highest)</label>
                    <input type="number" name="ranking" id="f-rank" required min="1" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:6px;">
                </div>
                <div style="margin-bottom:20px;">
                    <label style="display:block; font-size:12px; font-weight:600; margin-bottom:4px;">Color Hex</label>
                    <input type="color" name="color_code" id="f-color" style="width:100%; height:40px; border:none; padding:0; cursor:pointer;">
                </div>
                <div style="display:flex; gap:10px; justify-content:flex-end;">
                    <button type="button" onclick="closeModal()" style="padding:10px 20px; border:none; background:#f1f5f9; border-radius:6px; cursor:pointer;">Cancel</button>
                    <button type="submit" name="save_priority" class="btn-primary" style="width:auto; margin:0; padding:10px 20px;">Save Priority</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openModal(p = null) {
            document.getElementById('modalTitle').innerText = p ? 'Edit Priority' : 'Add Priority';
            document.getElementById('f-id').value = p ? p.id : '';
            document.getElementById('f-name').value = p ? p.name : '';
            document.getElementById('f-rank').value = p ? p.ranking : '1';
            document.getElementById('f-color').value = p ? p.color_code : '#000000';
            document.getElementById('pModal').style.display = 'block';
        }
        function closeModal() { document.getElementById('pModal').style.display = 'none'; }
    </script>
</body>
</html>
