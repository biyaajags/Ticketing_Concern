<?php
require_once __DIR__ . '/../config/functions.php';
require_login();
require_role('admin');

$pdo = get_pdo();
$user = current_user();

$filter_from = $_GET['from'] ?? '';
$filter_to = $_GET['to'] ?? '';
$date_conditions = [];
$date_params = [];
if ($filter_from) {
    $date_conditions[] = "t.created_at >= ?";
    $date_params[] = date('Y-m-d 00:00:00', strtotime($filter_from));
}
if ($filter_to) {
    $date_conditions[] = "t.created_at <= ?";
    $date_params[] = date('Y-m-d 23:59:59', strtotime($filter_to));
}
$date_filter_sql = $date_conditions ? ' AND ' . implode(' AND ', $date_conditions) : '';

// Tickets per Department
if ($user && $user['role'] === 'admin' && $user['department_id']) {
    $dept_stats_stmt = $pdo->prepare("SELECT d.name, COUNT(t.id) as count 
        FROM departments d 
        LEFT JOIN tickets t ON t.department_id = d.id 
        WHERE d.id = ? " . $date_filter_sql . "
        GROUP BY d.id");
    $dept_stats_stmt->execute(array_merge([$user['department_id']], $date_params));
    $dept_stats = $dept_stats_stmt->fetchAll();
} else {
    $dept_stats_stmt = $pdo->prepare("SELECT d.name, COUNT(t.id) as count 
        FROM departments d 
        LEFT JOIN tickets t ON t.department_id = d.id 
        WHERE 1=1 " . $date_filter_sql . "
        GROUP BY d.id ORDER BY count DESC");
    $dept_stats_stmt->execute($date_params);
    $dept_stats = $dept_stats_stmt->fetchAll();
}

// Tickets per Priority
if ($user && $user['role'] === 'admin' && $user['department_id']) {
    $priority_stats_stmt = $pdo->prepare("SELECT p.name, p.color_code, COUNT(t.id) as count 
        FROM priorities p 
        LEFT JOIN tickets t ON t.priority_id = p.id 
        WHERE t.department_id = ? " . $date_filter_sql . "
        GROUP BY p.id ORDER BY p.ranking ASC");
    $priority_stats_stmt->execute(array_merge([$user['department_id']], $date_params));
    $priority_stats = $priority_stats_stmt->fetchAll();
} else {
    $priority_stats_stmt = $pdo->prepare("SELECT p.name, p.color_code, COUNT(t.id) as count 
        FROM priorities p 
        LEFT JOIN tickets t ON t.priority_id = p.id 
        WHERE 1=1 " . $date_filter_sql . "
        GROUP BY p.id ORDER BY p.ranking ASC");
    $priority_stats_stmt->execute($date_params);
    $priority_stats = $priority_stats_stmt->fetchAll();
}

// Tickets per Status
if ($user && $user['role'] === 'admin' && $user['department_id']) {
    $status_stats_stmt = $pdo->prepare("SELECT status, COUNT(*) as count FROM tickets t WHERE department_id = ? " . $date_filter_sql . " GROUP BY status");
    $status_stats_stmt->execute(array_merge([$user['department_id']], $date_params));
    $status_stats = $status_stats_stmt->fetchAll();
} else {
    $status_stats_stmt = $pdo->prepare("SELECT status, COUNT(*) as count FROM tickets t WHERE 1=1 " . $date_filter_sql . " GROUP BY status");
    $status_stats_stmt->execute($date_params);
    $status_stats = $status_stats_stmt->fetchAll();
}

// IT performance
$it_perf_stmt = $pdo->prepare("SELECT u.name, COUNT(t.id) as resolved 
    FROM users u 
    LEFT JOIN tickets t ON t.assigned_to = u.id AND t.status = 'resolved' " . ($date_filter_sql ? 'AND ' . implode(' AND ', $date_conditions) : '') . "
    WHERE u.role IN ('it', 'admin')
    GROUP BY u.id ORDER BY resolved DESC");
$it_perf_stmt->execute($date_params);
$it_perf = $it_perf_stmt->fetchAll();

// Total / resolved / open / pending summary
$summary_params = $date_params;
if ($user && $user['role'] === 'admin' && $user['department_id']) {
    $summary_query = "SELECT
            COUNT(*) as total,
            SUM(status = 'resolved') as resolved,
            SUM(status = 'open') as open,
            SUM(status = 'pending') as pending
        FROM tickets t WHERE department_id = ? " . $date_filter_sql;
    array_unshift($summary_params, $user['department_id']);
} else {
    $summary_query = "SELECT
            COUNT(*) as total,
            SUM(status = 'resolved') as resolved,
            SUM(status = 'open') as open,
            SUM(status = 'pending') as pending
        FROM tickets t WHERE 1=1 " . $date_filter_sql;
}
$summary_stmt = $pdo->prepare($summary_query);
$summary_stmt->execute($summary_params);
$summary_stats = $summary_stmt->fetch();

$total_tickets = $summary_stats['total'] ?: 1;

// Latest tickets for table (analytics content)
$ticket_where = '1=1';
$ticket_params = [];
if ($user && $user['role'] === 'admin' && $user['department_id']) {
    $ticket_where .= ' AND t.department_id = ?';
    $ticket_params[] = $user['department_id'];
}
if ($filter_from) {
    $ticket_where .= ' AND t.created_at >= ?';
    $ticket_params[] = date('Y-m-d 00:00:00', strtotime($filter_from));
}
if ($filter_to) {
    $ticket_where .= ' AND t.created_at <= ?';
    $ticket_params[] = date('Y-m-d 23:59:59', strtotime($filter_to));
}
$latest_tickets_stmt = $pdo->prepare("SELECT t.id, t.title AS subject, t.status, t.created_at, p.name AS priority, d.name AS department, u.name AS assigned_to
    FROM tickets t
    LEFT JOIN priorities p ON t.priority_id = p.id
    LEFT JOIN departments d ON t.department_id = d.id
    LEFT JOIN users u ON t.assigned_to = u.id
    WHERE $ticket_where
    ORDER BY t.created_at DESC
    LIMIT 20");
$latest_tickets_stmt->execute($ticket_params);
$latest_tickets = $latest_tickets_stmt->fetchAll();

// Ticket creation trend (dates)
if (!$filter_from && !$filter_to) {
    $trend_start = date('Y-m-d', strtotime('-59 days'));
    $trend_where = "created_at >= ?";
    $trend_prms = [$trend_start . ' 00:00:00'];
} else {
    $trend_start = date('Y-m-d', strtotime($filter_from));
    $trend_where = "1=1 ";
    $trend_prms = [];
}

if ($user && $user['role'] === 'admin' && $user['department_id']) {
    $trend_where .= " AND department_id = ?";
    $trend_prms[] = $user['department_id'];
    if($filter_from) {
        $trend_where .= " AND created_at >= ?";
        $trend_prms[] = date('Y-m-d 00:00:00', strtotime($filter_from));
    }
    if($filter_to) {
        $trend_where .= " AND created_at <= ?";
        $trend_prms[] = date('Y-m-d 23:59:59', strtotime($filter_to));
    }
} else {
    if($filter_from) {
        $trend_where .= " AND created_at >= ?";
        $trend_prms[] = date('Y-m-d 00:00:00', strtotime($filter_from));
    }
    if($filter_to) {
        $trend_where .= " AND created_at <= ?";
        $trend_prms[] = date('Y-m-d 23:59:59', strtotime($filter_to));
    }
}

$trend_stmt = $pdo->prepare("SELECT DATE(created_at) as date, status, COUNT(*) as count FROM tickets WHERE $trend_where GROUP BY DATE(created_at), status ORDER BY DATE(created_at) ASC");
$trend_stmt->execute($trend_prms);
$trends_raw = $trend_stmt->fetchAll();

// Process trends for multi-dataset chart
$trend_dates = [];
$status_data = [
    'open' => [],
    'pending' => [],
    'resolved' => [],
    'hold' => [],
    'in_progress' => [],
    'closed' => [],
    'critical' => []
];

// Determine date range
$start = new DateTime($trend_start);
$end = $filter_to ? new DateTime($filter_to) : new DateTime();
$interval = new DateInterval('P1D');
$period = new DatePeriod($start, $interval, $end->modify('+1 day'));

foreach ($period as $date) {
    $d = $date->format('Y-m-d');
    $display_d = $date->format('M d');
    $trend_dates[] = $display_d;
    foreach($status_data as $s => $arr) {
        $status_data[$s][$d] = 0;
    }
}

foreach ($trends_raw as $row) {
    $s = strtolower($row['status']);
    if (isset($status_data[$s][$row['date']])) {
        $status_data[$s][$row['date']] = (int)$row['count'];
    }
}

// Convert to indexed arrays for Chart.js
$chart_series = [];
foreach($status_data as $s => $vals) {
    $chart_series[$s] = array_values($vals);
}


// Tickets by Category
if ($user && $user['role'] === 'admin' && $user['department_id']) {
    $cat_stats_stmt = $pdo->prepare("SELECT c.name, COUNT(t.id) as count 
        FROM categories c 
        LEFT JOIN tickets t ON t.category_id = c.id AND t.department_id = ? " . $date_filter_sql . "
        GROUP BY c.id ORDER BY count DESC LIMIT 8");
    $cat_stats_stmt->execute(array_merge([$user['department_id']], $date_params));
} else {
    $cat_stats_stmt = $pdo->prepare("SELECT c.name, COUNT(t.id) as count 
        FROM categories c 
        LEFT JOIN tickets t ON t.category_id = c.id " . $date_filter_sql . "
        GROUP BY c.id ORDER BY count DESC LIMIT 8");
    $cat_stats_stmt->execute($date_params);
}
$cat_stats = $cat_stats_stmt->fetchAll();

// Most Frequent Concern Subjects (Top 5)
if ($user && $user['role'] === 'admin' && $user['department_id']) {
    $subject_stats_stmt = $pdo->prepare("SELECT title as subject, COUNT(*) as count 
        FROM tickets t 
        WHERE department_id = ? " . $date_filter_sql . "
        GROUP BY title ORDER BY count DESC LIMIT 5");
    $subject_stats_stmt->execute(array_merge([$user['department_id']], $date_params));
} else {
    $subject_stats_stmt = $pdo->prepare("SELECT title as subject, COUNT(*) as count 
        FROM tickets t 
        WHERE 1=1 " . $date_filter_sql . "
        GROUP BY title ORDER BY count DESC LIMIT 5");
    $subject_stats_stmt->execute($date_params);
}
$subject_stats = $subject_stats_stmt->fetchAll();

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    // Fetch ALL tickets for the detailed log
    $export_stmt = $pdo->prepare("SELECT t.id, t.title AS subject, t.description, t.status, t.created_at, t.updated_at, 
                                        p.name AS priority, d.name AS department, c.name AS category, 
                                        u1.name AS submitter, u2.name AS assigned_to
                                 FROM tickets t
                                 LEFT JOIN priorities p ON t.priority_id = p.id
                                 LEFT JOIN departments d ON t.department_id = d.id
                                 LEFT JOIN categories c ON t.category_id = c.id
                                 LEFT JOIN users u1 ON t.user_id = u1.id
                                 LEFT JOIN users u2 ON t.assigned_to = u2.id
                                 WHERE $ticket_where
                                 ORDER BY t.created_at DESC");
    $export_stmt->execute($ticket_params);
    $all_tickets = $export_stmt->fetchAll();

    $filename = 'Executive_Report_' . date('Ymd_His') . '.xls';
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');

    // Start HTML Output
    echo "<html xmlns:o=\"urn:schemas-microsoft-com:office:office\" xmlns:x=\"urn:schemas-microsoft-com:office:excel\" xmlns:ss=\"urn:schemas-microsoft-com:office:spreadsheet\" xmlns=\"http://www.w3.org/TR/REC-html40\">";
    echo "<head><meta http-equiv=\"content-type\" content=\"application/vnd.ms-excel; charset=UTF-8\">";
    echo "<style>
        .header { background-color: #f8fafc; color: #1e293b; font-weight: bold; font-size: 14pt; }
        .section-header { background-color: #f1f5f9; font-weight: bold; border-bottom: 2px solid #e2e8f0; height: 30px; vertical-align: middle; }
        .label { font-weight: bold; color: #64748b; }
        .data-table { border-collapse: collapse; width: 100%; }
        .data-table th { background-color: #f1f5f9; border: 1px solid #cbd5e1; padding: 8px; text-align: left; font-weight: bold; color: #334155; }
        .data-table td { border: 1px solid #e2e8f0; padding: 8px; vertical-align: top; }
        .zebra { background-color: #f8fafc; }
        .status-pill { font-weight: 600; text-transform: uppercase; font-size: 9pt; }
        .insight-card { border: 1px solid #e2e8f0; margin-bottom: 10px; padding: 10px; }
    </style></head><body>";

    // 1. Report Metadata
    echo "<table>";
    echo "<tr><td colspan='11' class='header'>TICKETING SYSTEM - EXECUTIVE ANALYTICS REPORT</td></tr>";
    echo "<tr><td class='label'>Generated On:</td><td colspan='10'>" . date('F d, Y H:i:s') . "</td></tr>";
    echo "<tr><td class='label'>Generated By:</td><td colspan='10'>" . $user['name'] . " (" . ucfirst($user['role']) . ")</td></tr>";
    echo "<tr><td class='label'>Date Filter:</td><td colspan='10'>" . ($filter_from ?: 'Beginning') . " to " . ($filter_to ?: 'Present') . "</td></tr>";
    echo "<tr><td colspan='11'>&nbsp;</td></tr>";

    // 2. Summary Insights
    echo "<tr><td colspan='11' class='section-header'>&nbsp;SUMMARY INSIGHTS</td></tr>";
    $top_dept = !empty($dept_stats) ? $dept_stats[0]['name'] : 'N/A';
    $top_cat = !empty($cat_stats) ? $cat_stats[0]['name'] : 'N/A';
    $res_rate = number_format(($summary_stats['resolved'] / max(1, $summary_stats['total'])) * 100, 1) . '%';
    
    echo "<tr><td class='label'>Performance:</td><td colspan='10'>The team has achieved a " . $res_rate . " resolution rate for the selected period.</td></tr>";
    echo "<tr><td class='label'>High Volume:</td><td colspan='10'>The '" . $top_dept . "' department has the highest number of submitted concerns.</td></tr>";
    echo "<tr><td class='label'>Common Issue:</td><td colspan='10'>The most frequently reported concern category is '" . $top_cat . "'.</td></tr>";
    echo "<tr><td colspan='11'>&nbsp;</td></tr>";

    // 3. Executive Metrics
    echo "<tr><td colspan='11' class='section-header'>&nbsp;EXECUTIVE METRICS OVERVIEW</td></tr>";
    echo "<tr><th style='width: 150pt;'>Metric</th><th style='width: 100pt;'>Count</th><th style='width: 100pt;'>Percentage (%)</th><th colspan='8'></th></tr>";
    echo "<tr><td>Total Tickets</td><td>" . $summary_stats['total'] . "</td><td>100%</td><td colspan='8'></td></tr>";
    foreach ($status_stats as $ss) {
        $perc = ($ss['count'] / max(1, $summary_stats['total'])) * 100;
        echo "<tr><td>" . ucfirst($ss['status']) . "</td><td>" . $ss['count'] . "</td><td>" . number_format($perc, 1) . "%</td><td colspan='8'></td></tr>";
    }
    echo "<tr><td colspan='11'>&nbsp;</td></tr>";

    // 4. Categorical Distributions
    echo "<tr><td colspan='11' class='section-header'>&nbsp;DISTRIBUTION ANALYTICS</td></tr>";
    echo "<tr><th colspan='2'>Department Distribution</th><th></th><th colspan='2'>Top Subjects</th><th></th><th colspan='2'>Priority Split</th><th colspan='3'></th></tr>";
    
    $max_rows = max(count($dept_stats), count($subject_stats), count($priority_stats));
    for ($i = 0; $i < $max_rows; $i++) {
        echo "<tr>";
        // Dept
        $ds = $dept_stats[$i] ?? null;
        echo "<td>" . ($ds ? $ds['name'] : '') . "</td><td>" . ($ds ? $ds['count'] : '') . "</td>";
        echo "<td></td>";
        // Subject
        $subj = $subject_stats[$i] ?? null;
        echo "<td>" . ($subj ? $subj['subject'] : '') . "</td><td>" . ($subj ? $subj['count'] : '') . "</td>";
        echo "<td></td>";
        // Priority
        $ps = $priority_stats[$i] ?? null;
        echo "<td>" . ($ps ? $ps['name'] : '') . "</td><td>" . ($ps ? $ps['count'] : '') . "</td>";
        echo "<td colspan='3'></td>";
        echo "</tr>";
    }
    echo "<tr><td colspan='11'>&nbsp;</td></tr>";

    // 5. Detailed Log
    echo "<tr><td colspan='11' class='section-header'>&nbsp;DETAILED TICKET LOG (ALL RECORDS)</td></tr>";
    echo "</table>";

    echo "<table class='data-table'>";
    echo "<thead><tr>
            <th style='width: 40pt;'>ID</th>
            <th style='width: 180pt;'>Subject</th>
            <th style='width: 250pt;'>Description</th>
            <th style='width: 100pt;'>Submitter</th>
            <th style='width: 100pt;'>Department</th>
            <th style='width: 100pt;'>Category</th>
            <th style='width: 80pt;'>Priority</th>
            <th style='width: 100pt;'>Assigned To</th>
            <th style='width: 80pt;'>Status</th>
            <th style='width: 120pt;'>Created At</th>
            <th style='width: 120pt;'>Updated At</th>
          </tr></thead><tbody>";

    $z = 0;
    foreach ($all_tickets as $t) {
        $zebra = ($z++ % 2 == 0) ? "" : "class='zebra'";
        echo "<tr $zebra>";
        echo "<td>" . $t['id'] . "</td>";
        echo "<td>" . htmlspecialchars($t['subject']) . "</td>";
        echo "<td>" . htmlspecialchars(str_replace(["\r", "\n"], ' ', strip_tags($t['description']))) . "</td>";
        echo "<td>" . htmlspecialchars($t['submitter']) . "</td>";
        echo "<td>" . htmlspecialchars($t['department']) . "</td>";
        echo "<td>" . htmlspecialchars($t['category']) . "</td>";
        echo "<td>" . htmlspecialchars($t['priority']) . "</td>";
        echo "<td>" . htmlspecialchars($t['assigned_to'] ?: 'Unassigned') . "</td>";
        echo "<td>" . ucfirst($t['status']) . "</td>";
        echo "<td>" . date('M d, Y H:i', strtotime($t['created_at'])) . "</td>";
        echo "<td>" . date('M d, Y H:i', strtotime($t['updated_at'])) . "</td>";
        echo "</tr>";
    }
    echo "</tbody></table>";

    echo "</body></html>";
    exit;
}?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports & Analytics - Admin Panel</title>
    <link rel="stylesheet" href="../public/styles.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
            <header class="content-header" style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 30px;">
                <div>
                    <h1 class="content-title" style="margin-bottom: 5px;">Reports & Analytics</h1>
                    <p style="font-size: 14px; color: #64748b; margin: 0;">Monitor system performance and ticket distributions</p>
                </div>
                
                <div style="background: #fff; padding: 12px; border-radius: 16px; border: 1px solid #e2e8f0; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05), 0 2px 4px -1px rgba(0,0,0,0.03);">
                    <form method="GET" style="display: flex; align-items: flex-end; gap: 12px; margin: 0;">
                        <div style="display: flex; flex-direction: column; gap: 4px;">
                            <label style="font-size: 10px; font-weight: 800; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.5px; padding-left: 4px;">Date From</label>
                            <div style="position: relative; display: flex; align-items: center;">
                                <input type="date" name="from" value="<?= htmlspecialchars($filter_from) ?>" style="padding: 8px 12px; font-size: 14px; width: 160px; border: 1px solid #e2e8f0; border-radius: 10px; background: #f8fafc; color: #1e293b; font-weight: 600; outline: none; transition: all 0.2s;">
                            </div>
                        </div>
                        <div style="display: flex; flex-direction: column; gap: 4px;">
                            <label style="font-size: 10px; font-weight: 800; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.5px; padding-left: 4px;">Date To</label>
                            <div style="position: relative; display: flex; align-items: center;">
                                <input type="date" name="to" value="<?= htmlspecialchars($filter_to) ?>" style="padding: 8px 12px; font-size: 14px; width: 160px; border: 1px solid #e2e8f0; border-radius: 10px; background: #f8fafc; color: #1e293b; font-weight: 600; outline: none; transition: all 0.2s;">
                            </div>
                        </div>
                        
                        <div style="display: flex; gap: 10px;">
                            <button type="submit" class="btn-primary" style="padding: 10px 24px; border-radius: 10px; font-size: 14px; font-weight: 700; display: flex; align-items: center; gap: 8px; box-shadow: 0 4px 6px -1px rgba(245, 130, 32, 0.2);">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                                Apply Filter
                            </button>

                            <button type="submit" name="export" value="csv" style="height: 44px; background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 0 20px; font-size: 14px; font-weight: 700; color: #1e293b; cursor: pointer; display: flex; align-items: center; gap: 10px; transition: all 0.2s; box-shadow: 0 2px 4px rgba(0,0,0,0.02);">
                                <div style="width: 24px; height: 24px; border-radius: 6px; background: #f1f5f9; display: flex; align-items: center; justify-content: center; color: #64748b;">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                                </div>
                                <span>Export Report</span>
                            </button>
                        </div>
                    </form>
                </div>
            </header>

            <!-- Key Highlights / Quick Insights -->
            <div class="stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 25px; margin-bottom: 30px;">
                <div class="card" style="padding: 24px; border-left: 5px solid #3b82f6; display: flex; align-items: center; gap: 20px;">
                    <div style="width: 56px; height: 56px; border-radius: 12px; background: rgba(59, 130, 246, 0.1); color: #3b82f6; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                    </div>
                    <div>
                        <h3 style="font-size: 13px; color: #64748b; text-transform: uppercase; letter-spacing: 1px; margin: 0 0 4px; font-weight: 700;">Top Reporting Department</h3>
                        <p style="font-size: 20px; font-weight: 800; color: #1e293b; margin: 0;">
                            <?= !empty($dept_stats) ? htmlspecialchars($dept_stats[0]['name']) : 'N/A' ?>
                            <span style="font-size: 14px; color: #3b82f6; font-weight: 600; margin-left: 8px;">(<?= !empty($dept_stats) ? $dept_stats[0]['count'] : 0 ?> tickets)</span>
                        </p>
                    </div>
                </div>

                <div class="card" style="padding: 24px; border-left: 5px solid #d946ef; display: flex; align-items: center; gap: 20px;">
                    <div style="width: 56px; height: 56px; border-radius: 12px; background: rgba(217, 70, 239, 0.1); color: #d946ef; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"></path><line x1="4" y1="22" x2="4" y2="15"></line></svg>
                    </div>
                    <div>
                        <h3 style="font-size: 13px; color: #64748b; text-transform: uppercase; letter-spacing: 1px; margin: 0 0 4px; font-weight: 700;">Most Frequent Category</h3>
                        <p style="font-size: 20px; font-weight: 800; color: #1e293b; margin: 0;">
                            <?= !empty($cat_stats) ? htmlspecialchars($cat_stats[0]['name']) : 'N/A' ?>
                            <span style="font-size: 14px; color: #d946ef; font-weight: 600; margin-left: 8px;">(<?= !empty($cat_stats) ? $cat_stats[0]['count'] : 0 ?> times)</span>
                        </p>
                    </div>
                </div>

                <div class="card" style="padding: 24px; border-left: 5px solid #10b981; display: flex; align-items: center; gap: 20px;">
                    <div style="width: 56px; height: 56px; border-radius: 12px; background: rgba(16, 185, 129, 0.1); color: #10b981; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                    </div>
                    <div>
                        <h3 style="font-size: 13px; color: #64748b; text-transform: uppercase; letter-spacing: 1px; margin: 0 0 4px; font-weight: 700;">Resolution Score</h3>
                        <p style="font-size: 20px; font-weight: 800; color: #1e293b; margin: 0;">
                            <?= number_format(($summary_stats['resolved'] / max(1, $summary_stats['total'])) * 100, 1) ?>%
                            <span style="font-size: 14px; color: #10b981; font-weight: 600; margin-left: 8px;">Rate</span>
                        </p>
                    </div>
                </div>
            </div>

            <!-- Top Recurring Specific Concerns -->
            <div class="card" style="margin-bottom: 25px; padding: 25px;">
                <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 20px;">
                    <div style="width: 40px; height: 40px; border-radius: 8px; background: #fff7ed; color: #ea580c; display: flex; align-items: center; justify-content: center;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16c0 1.1.9 2 2 2h12a2 2 0 0 0 2-2V8l-6-6z"></path><path d="M14 3v5h5M16 13H8M16 17H8M10 9H8"></path></svg>
                    </div>
                    <h2 style="font-size: 17px; margin: 0; color: #1e293b; font-weight: 700;">Most Common Recurring Concern Subjects</h2>
                </div>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                    <?php if (empty($subject_stats)): ?>
                        <p style="color: #94a3b8; font-size: 14px;">No recurring subjects found.</p>
                    <?php endif; ?>
                    <?php foreach ($subject_stats as $idx => $subj): ?>
                        <div style="padding: 15px; background: #f8fafc; border-radius: 12px; border: 1px solid #e2e8f0; position: relative; overflow: hidden;">
                            <div style="position: absolute; top: -10px; right: -10px; width: 40px; height: 40px; border-radius: 50%; background: rgba(234, 88, 12, 0.05); display: flex; align-items: flex-end; justify-content: flex-start; padding: 10px; font-weight: 900; color: #ea580c; font-size: 20px; opacity: 0.3;">
                                #<?= $idx + 1 ?>
                            </div>
                            <h4 style="font-size: 14px; font-weight: 700; color: #1e293b; margin: 0 0 8px; display: -webkit-box; -webkit-line-clamp: 1; -webkit-box-orient: vertical; overflow: hidden;"><?= htmlspecialchars($subj['subject']) ?></h4>
                            <div style="display: flex; align-items: center; justify-content: space-between;">
                                <span style="font-size: 12px; color: #64748b; font-weight: 500;">Occurrence</span>
                                <span style="font-size: 13px; font-weight: 800; color: #ea580c;"><?= $subj['count'] ?> times</span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <!-- ChartJS Visual Charts -->
            <div class="stats-grid" style="gap: 25px; margin-bottom: 25px;">
                <div class="card" style="padding: 25px;">
                    <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 25px;">
                        <div style="width: 40px; height: 40px; border-radius: 8px; background: #e0f2fe; color: #0ea5e9; display: flex; align-items: center; justify-content: center;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21.21 15.89A10 10 0 1 1 8 2.83"></path><path d="M22 12A10 10 0 0 0 12 2v10z"></path></svg>
                        </div>
                        <h2 style="font-size: 17px; margin: 0; color: #1e293b; font-weight: 700;">Daily Ticket Status Trends</h2>
                    </div>
                    <!-- Chart Canvas -->
                    <div style="position: relative; height: 280px; width: 100%;">
                        <canvas id="statusTrendChart"></canvas>
                    </div>
                </div>

                <div class="card" style="padding: 25px;">
                    <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 25px;">
                        <div style="width: 40px; height: 40px; border-radius: 8px; background: #fcf5ff; color: #d946ef; display: flex; align-items: center; justify-content: center;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 17l4 4 4-4m-4-5v9"></path><path d="M20.88 18.09A5 5 0 0 0 18 9h-1.26A8 8 0 1 0 3 16.29"></path></svg>
                        </div>
                        <h2 style="font-size: 17px; margin: 0; color: #1e293b; font-weight: 700;">Most Frequent Concern Categories</h2>
                    </div>
                    <!-- Categorical representation -->
                    <div style="position: relative; height: 280px; width: 100%; display: flex; justify-content: center;">
                        <canvas id="categoryChart"></canvas>
                    </div>
                    <?php if(empty($cat_stats)): ?>
                        <div style="text-align: center; color: #94a3b8; font-size: 13px; margin-top: -150px;">No category statistics available</div>
                    <?php endif; ?>
                </div>
            </div>



            <!-- IT Performance Leaderboard -->
            <div class="card" style="margin-bottom: 25px; padding: 25px;">
                <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 20px;">
                    <div style="width: 40px; height: 40px; border-radius: 8px; background: #dcfce7; color: #10b981; display: flex; align-items: center; justify-content: center;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
                    </div>
                    <h2 style="font-size: 17px; margin: 0; color: #1e293b; font-weight: 700;">IT Staff Resolution Leaderboard</h2>
                </div>
                <div class="table-responsive">
                    <table class="data-table" style="width: 100%; border-collapse: separate; border-spacing: 0 8px;">
                        <thead>
                            <tr style="text-align: left;">
                                <th style="padding: 0 15px 10px; font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase;">Staff Member</th>
                                <th style="padding: 0 15px 10px; font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase;">Resolved Tickets</th>
                                <th style="padding: 0 15px 10px; font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase;">Performance Measure</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $max_resolved = 0;
                            foreach($it_perf as $it) if($it['resolved'] > $max_resolved) $max_resolved = $it['resolved'];
                            $max_resolved = max(1, $max_resolved);
                            
                            foreach ($it_perf as $index => $it): 
                                $perc = ($it['resolved'] / $max_resolved) * 100;
                                $medal = '';
                                if ($index === 0) $medal = '🥇';
                                elseif ($index === 1) $medal = '🥈';
                                elseif ($index === 2) $medal = '🥉';
                            ?>
                                <tr style="background: #f8fafc; transition: all 0.2s;">
                                    <td style="padding: 15px; font-size: 14px; font-weight: 700; color: #1e293b; border-radius: 8px 0 0 8px;">
                                        <div style="display: flex; align-items: center; gap: 10px;">
                                            <div style="width: 32px; height: 32px; border-radius: 50%; background: #e2e8f0; display: flex; align-items: center; justify-content: center; font-size: 12px; color: #64748b; font-weight: 800;">
                                                <?= strtoupper(substr($it['name'], 0, 2)) ?>
                                            </div>
                                            <?= htmlspecialchars($it['name']) ?> <?= $medal ?>
                                        </div>
                                    </td>
                                    <td style="padding: 15px; font-size: 16px; font-weight: 800; color: #10b981;"><?= $it['resolved'] ?></td>
                                    <td style="padding: 15px; width: 60%; border-radius: 0 8px 8px 0;">
                                        <div style="height: 10px; background: #e2e8f0; border-radius: 5px; overflow: hidden;">
                                            <div style="width: <?= $perc ?>%; height: 100%; background: linear-gradient(90deg, #34d399, #10b981); border-radius: 5px;"></div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if(empty($it_perf)): ?>
                                <tr><td colspan="3" style="text-align:center; padding:20px; color:#94a3b8;">No data available</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Latest Tickets -->
            <div class="card" style="padding: 25px;">
                <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 20px;">
                    <div style="width: 40px; height: 40px; border-radius: 8px; background: #fff3cd; color: #d97706; display: flex; align-items: center; justify-content: center;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                    </div>
                    <h2 style="font-size: 17px; margin: 0; color: #1e293b; font-weight: 700;">Latest Operations (Up to 20)</h2>
                </div>
                <div class="table-responsive">
                    <table class="data-table" style="width: 100%;">
                        <thead>
                            <tr style="border-bottom: 2px solid #f1f5f9; text-align: left;">
                                <th style="padding: 12px; font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase;">Ticket Info</th>
                                <th style="padding: 12px; font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase;">Department</th>
                                <th style="padding: 12px; font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase;">Assigned To</th>
                                <th style="padding: 12px; font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase;">Status</th>
                                <th style="padding: 12px; font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase;">Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($latest_tickets as $ticket): ?>
                                <tr style="border-bottom: 1px solid #f1f5f9; transition: background 0.2s;" onmouseover="this.style.background='#f8fafc'" onmouseout="this.style.background='transparent'">
                                    <td style="padding: 16px 12px;">
                                        <div style="font-weight: 700; color: #1e293b; font-size: 14px; margin-bottom: 4px;">#<?= $ticket['id'] ?> &mdash; <?= htmlspecialchars($ticket['subject'] ?: 'N/A') ?></div>
                                        <?php if ($ticket['priority']): ?>
                                            <span style="font-size: 11px; padding: 2px 8px; background: #f1f5f9; border-radius: 10px; font-weight: 600; color: #475569;">Priority: <?= htmlspecialchars($ticket['priority']) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="padding: 12px; font-size: 13px; color: #475569;"><?= htmlspecialchars($ticket['department'] ?? 'N/A') ?></td>
                                    <td style="padding: 12px; font-size: 13px; font-weight: 600; color: #1e293b;"><?= htmlspecialchars($ticket['assigned_to'] ?? 'Unassigned') ?></td>
                                    <td style="padding: 12px;">
                                        <span class="status-badge status-<?= $ticket['status'] ?>"><?= strtoupper(str_replace('_', ' ', $ticket['status'])) ?></span>
                                    </td>
                                    <td style="padding: 12px; font-size: 12px; color: #64748b; font-weight: 500;"><?= date('M d, Y H:i', strtotime($ticket['created_at'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if(empty($latest_tickets)): ?>
                                <tr><td colspan="5" style="text-align:center; padding:30px; color:#94a3b8;">No tickets found.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <!-- Initialize Charts -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const trendCtx = document.getElementById('statusTrendChart');
        if (trendCtx) {
            new Chart(trendCtx, {
                type: 'bar',
                data: {
                    labels: <?= json_encode($trend_dates) ?>,
                    datasets: [
                        {
                            label: 'Open',
                            data: <?= json_encode($chart_series['open']) ?>,
                            backgroundColor: '#3b82f6',
                            borderRadius: 4
                        },
                        {
                            label: 'Pending',
                            data: <?= json_encode($chart_series['pending']) ?>,
                            backgroundColor: '#f59e0b',
                            borderRadius: 4
                        },
                        {
                            label: 'Resolved',
                            data: <?= json_encode($chart_series['resolved']) ?>,
                            backgroundColor: '#10b981',
                            borderRadius: 4
                        },
                        {
                            label: 'In Progress',
                            data: <?= json_encode($chart_series['in_progress']) ?>,
                            backgroundColor: '#8b5cf6',
                            borderRadius: 4
                        },
                        {
                            label: 'On Hold',
                            data: <?= json_encode($chart_series['hold']) ?>,
                            backgroundColor: '#F58220',
                            borderRadius: 4
                        },
                        {
                            label: 'Closed',
                            data: <?= json_encode($chart_series['closed']) ?>,
                            backgroundColor: '#64748b',
                            borderRadius: 4
                        },
                        {
                            label: 'Critical',
                            data: <?= json_encode($chart_series['critical']) ?>,
                            backgroundColor: '#ef4444',
                            borderRadius: 4
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { 
                            position: 'top',
                            labels: {
                                usePointStyle: true,
                                padding: 20,
                                font: { size: 12, weight: '600' }
                            }
                        },
                        tooltip: {
                            mode: 'index',
                            intersect: false
                        }
                    },
                    scales: {
                        x: {
                            stacked: true,
                            grid: { display: false },
                            ticks: { font: { size: 11 } }
                        },
                        y: {
                            stacked: true,
                            beginAtZero: true,
                            ticks: { precision: 0 },
                            grid: { color: '#f1f5f9', borderDash: [4, 4] }
                        }
                    }
                }
            });
        }

        const catCtx = document.getElementById('categoryChart');
        if (catCtx) {
            const catLabels = <?= json_encode(array_column($cat_stats, 'name')) ?>;
            const catData = <?= json_encode(array_column($cat_stats, 'count')) ?>;
            
            if (catLabels.length > 0) {
                new Chart(catCtx, {
                    type: 'doughnut',
                    data: {
                        labels: catLabels,
                        datasets: [{
                            data: catData,
                            backgroundColor: [
                                '#d946ef', '#8b5cf6', '#3b82f6', '#0ea5e9',
                                '#10b981', '#84cc16', '#f59e0b', '#ef4444'
                            ],
                            borderWidth: 0,
                            hoverOffset: 4
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '70%',
                        plugins: {
                            legend: {
                                position: 'right',
                                labels: {
                                    usePointStyle: true,
                                    padding: 20,
                                    color: '#475569',
                                    font: { size: 12, family: "'Inter', sans-serif" }
                                }
                            }
                        }
                    }
                });
            }
        }
    });
    </script>
</body>
</html>
