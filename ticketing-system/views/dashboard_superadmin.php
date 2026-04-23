<?php
require_once __DIR__ . '/../config/functions.php';
require_login();
require_role('superadmin');
$user = current_user();
$pdo = get_pdo();

// Stats - Focused on last 14 days
$cutoff_date = date('Y-m-d H:i:s', strtotime('-14 days'));

// Total tickets in last 2 weeks
$total_stmt = $pdo->prepare("SELECT COUNT(*) FROM tickets WHERE created_at >= ?");
$total_stmt->execute([$cutoff_date]);
$total = $total_stmt->fetchColumn();

// Open tickets in last 2 weeks
$open_stmt = $pdo->prepare("SELECT COUNT(*) FROM tickets WHERE status='open' AND created_at >= ?");
$open_stmt->execute([$cutoff_date]);
$open = $open_stmt->fetchColumn();

$resolved_today = $pdo->query("SELECT COUNT(*) FROM tickets WHERE status='resolved' AND DATE(updated_at) = CURDATE()")->fetchColumn();

$critical_p_id = $pdo->query("SELECT id FROM priorities WHERE ranking = 1 LIMIT 1")->fetchColumn();
$critical_stmt = $pdo->prepare("SELECT COUNT(*) FROM tickets t JOIN priorities p ON t.priority_id = p.id WHERE p.ranking = 1 AND t.status != 'resolved' AND t.created_at >= ?");
$critical_stmt->execute([$cutoff_date]);
$critical = $critical_stmt->fetchColumn();

// Progress Bars Data - Last 14 days
$status_counts_stmt = $pdo->prepare("SELECT status, COUNT(*) as c FROM tickets WHERE created_at >= ? GROUP BY status");
$status_counts_stmt->execute([$cutoff_date]);
$status_counts = $status_counts_stmt->fetchAll(PDO::FETCH_KEY_PAIR);
$total_for_bars = max(1, array_sum($status_counts));

// Priority Distribution - Last 14 days
$priority_dist_stmt = $pdo->prepare("SELECT p.name, p.color_code, COUNT(t.id) as c 
    FROM priorities p 
    LEFT JOIN tickets t ON t.priority_id = p.id AND t.created_at >= ?
    GROUP BY p.id ORDER BY p.ranking ASC");
$priority_dist_stmt->execute([$cutoff_date]);
$priority_dist = $priority_dist_stmt->fetchAll();

// Recent Tickets (Last 2 weeks)
$recent_sql = "SELECT t.*, u.name as requester, d.name as dept_name, p.name as priority_name, p.color_code 
               FROM tickets t 
               JOIN users u ON t.user_id = u.id 
               LEFT JOIN departments d ON t.department_id = d.id 
               LEFT JOIN priorities p ON t.priority_id = p.id 
               WHERE t.status != 'closed' AND t.created_at >= ?
               ORDER BY p.ranking ASC, t.created_at ASC 
               LIMIT 10";
$recent_stmt = $pdo->prepare($recent_sql);
$recent_stmt->execute([$cutoff_date]);
$recent_tickets = $recent_stmt->fetchAll();

// Queue Monitor (Global Awareness)
$current_ticket = $pdo->query("SELECT t.*, u.name as requester, a.name as assigned_to, d.name as dept_name, p.name as priority_name
    FROM tickets t
    LEFT JOIN users u ON t.user_id = u.id
    LEFT JOIN users a ON t.assigned_to = a.id
    LEFT JOIN departments d ON t.department_id = d.id
    LEFT JOIN priorities p ON t.priority_id = p.id
    WHERE t.status IN ('in_progress','open','pending')
    ORDER BY FIELD(t.status,'in_progress','open','pending'), p.ranking ASC, t.created_at ASC
    LIMIT 1")->fetch();

// Recent Notifications
$notifications = fetch_notifications($user['id'], 5);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Super Admin Dashboard - Hospital Ticketing</title>
    <link rel="stylesheet" href="../public/styles.css?v=<?= filemtime(__DIR__ . '/../public/styles.css') ?>">
    <style>
        /* reuse admin styles */
        .summary-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 30px; }
        .summary-card { padding: 20px; border-radius: 12px; background: #fff; box-shadow: 0 4px 6px rgba(0,0,0,0.05); border-left: 5px solid #ddd; }
        .summary-card.total { border-left-color: #3b82f6; }
        .summary-card.open { border-left-color: #0ea5e9; }
        .summary-card.critical { border-left-color: #ef4444; }
        .summary-card.resolved { border-left-color: #10b981; }
        .summary-card h3 { font-size: 12px; color: #64748b; margin: 0 0 8px; text-transform: uppercase; letter-spacing: 1px; }
        .summary-card p { font-size: 28px; font-weight: 800; margin: 0; color: #1e293b; }

        .progress-section { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 30px; }
        .progress-bar-container { height: 8px; background: #f1f5f9; border-radius: 4px; margin-top: 8px; overflow: hidden; }
        .progress-fill { height: 100%; transition: width 0.5s ease-in-out; }

        .notifications-list { max-height: 300px; overflow-y: auto; }
        .notification-item { padding: 12px; border-bottom: 1px solid #f1f5f9; cursor: pointer; transition: background 0.2s; }
        .notification-item:hover { background: #f8fafc; }
        .notification-item.unread { background: #eff6ff; }
        .notification-msg { font-size: 14px; font-weight: 500; color: #1e293b; margin-bottom: 4px; }
        .notification-meta { font-size: 12px; color: #64748b; }

        .queue-widget { background: #ffffff; border: 1px solid #dbeafe; border-radius: 12px; padding: 20px; margin-bottom: 20px; box-shadow: 0 4px 8px rgba(15, 23, 42, 0.06); }
        .queue-widget-title { font-size: 14px; font-weight: 800; text-transform: uppercase; letter-spacing: 1px; color: #1e3a8a; margin-bottom: 16px; text-align: center; }
        .queue-ticket-badge { background: #e0e7ff; color: #1e40af; font-size: 38px; font-weight: 800; text-align: center; border-radius: 16px; padding: 20px 16px; margin: 0 auto 8px auto; max-width: 200px; }
        .queue-ticket-subtitle { text-align: center; color: #475569; font-weight: 600; margin-bottom: 16px; text-transform: uppercase; font-size: 13px; }
        .queue-info-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
        .queue-info-card { background:#f8fafc; border:1px solid #bfdbfe; border-radius:10px; padding:10px 12px; }
        .queue-info-card strong { display:block; color:#0f172a; font-size:12px; margin-bottom:3px; text-transform: uppercase; }
        .queue-info-card span { color:#334155; font-size:13px; font-weight: 600; }
    </style>
</head>
<body class="dashboard-body">
    <?php include 'header.php'; ?>
    <div class="dashboard-layout">
        <?php include $user['role'] === 'superadmin' ? 'superadmin_sidebar.php' : 'admin_sidebar.php'; ?>
        
        <main class="main-content">
            <header class="content-header">
                <div class="dashboard-hero-card">
                    <span class="hero-badge">Super Admin</span>
                    <h1 class="hero-title">Welcome back, <?= htmlspecialchars($user['name']) ?>!</h1>
                    <p class="hero-subtitle">Monitor system health, oversee ticket flow, and act on high-priority alerts with confidence.</p>
                </div>
            </header>

            <div class="summary-grid">
                <div class="summary-card total" onclick="window.location.href='admin_tickets.php'" style="cursor:pointer; transition:transform 0.2s, box-shadow 0.2s;" onmouseover="this.style.transform='translateY(-4px)'; this.style.boxShadow='0 10px 15px -3px rgba(0,0,0,0.1)'" onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 4px 6px rgba(0,0,0,0.05)'">
                    <h3>Total Tickets</h3>
                    <p><?= $total ?></p>
                </div>
                <div class="summary-card open" onclick="window.location.href='admin_tickets.php?status=open'" style="cursor:pointer; transition:transform 0.2s, box-shadow 0.2s;" onmouseover="this.style.transform='translateY(-4px)'; this.style.boxShadow='0 10px 15px -3px rgba(0,0,0,0.1)'" onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 4px 6px rgba(0,0,0,0.05)'">
                    <h3>Open Tickets</h3>
                    <p><?= $open ?></p>
                </div>
                <div class="summary-card critical" onclick="window.location.href='admin_tickets.php?priority=<?= $critical_p_id ?>'" style="cursor:pointer; transition:transform 0.2s, box-shadow 0.2s;" onmouseover="this.style.transform='translateY(-4px)'; this.style.boxShadow='0 10px 15px -3px rgba(0,0,0,0.1)'" onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 4px 6px rgba(0,0,0,0.05)'">
                    <h3>Critical Issues</h3>
                    <p style="color: #ef4444;"><?= $critical ?></p>
                </div>
                <div class="summary-card resolved" onclick="window.location.href='admin_tickets.php?status=resolved'" style="cursor:pointer; transition:transform 0.2s, box-shadow 0.2s;" onmouseover="this.style.transform='translateY(-4px)'; this.style.boxShadow='0 10px 15px -3px rgba(0,0,0,0.1)'" onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 4px 6px rgba(0,0,0,0.05)'">
                    <h3>Resolved Today</h3>
                    <p style="color: #10b981;"><?= $resolved_today ?></p>
                </div>
            </div>

            <div class="queue-widget">
                <div class="queue-widget-title">In Queue</div>
                <?php if ($current_ticket): ?>
                    <div class="queue-ticket-badge">#<?= $current_ticket['id'] ?></div>
                    <div class="queue-ticket-subtitle"><?= htmlspecialchars(strtoupper($current_ticket['title'] ?? $current_ticket['subject'] ?? 'No title')) ?></div>
                    <div class="queue-info-grid">
                        <div class="queue-info-card"><strong>Assigned to</strong><span><?= htmlspecialchars($current_ticket['assigned_to'] ?? 'Unassigned') ?></span></div>
                        <div class="queue-info-card"><strong>Status</strong><span><?= htmlspecialchars(ucfirst(str_replace('_', ' ', $current_ticket['status']))) ?></span></div>
                        <div class="queue-info-card"><strong>Priority</strong><span><?= htmlspecialchars(ucfirst($current_ticket['priority_name'] ?? 'N/A')) ?></span></div>
                        <div class="queue-info-card"><strong>Created</strong><span><?= date('Y-m-d H:i', strtotime($current_ticket['created_at'])) ?></span></div>
                    </div>
                <?php else: ?>
                    <div class="queue-ticket-badge" style="background:#f1f5f9; color:#64748b;">--</div>
                    <div class="queue-ticket-subtitle">No ticket is currently being processed</div>
                <?php endif; ?>
            </div>

            <div class="progress-section">
                <div class="card">
                    <h2 style="font-size: 16px; margin-bottom: 20px;">Ticket Status Distribution <span style="font-size: 11px; color: #94a3b8; font-weight: normal; margin-left: 8px;">(Last 14 Days)</span></h2>
                    <?php 
                    foreach($status_counts as $s => $count): 
                        $perc = ($count / $total_for_bars) * 100;
                    ?>
                        <div style="margin-bottom: 15px;">
                            <div style="display: flex; justify-content: space-between; font-size: 12px; font-weight: 600;">
                                <span style="text-transform: capitalize;"><?= str_replace('_', ' ', $s) ?></span>
                                <span><?= $count ?> (<?= round($perc) ?>%)</span>
                            </div>
                            <div class="progress-bar-container">
                                <div class="progress-fill status-<?= $s ?>" style="width: <?= $perc ?>%;"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="card">
                    <h2 style="font-size: 16px; margin-bottom: 20px;">Priority Distribution <span style="font-size: 11px; color: #94a3b8; font-weight: normal; margin-left: 8px;">(Last 14 Days)</span></h2>
                    <?php foreach($priority_dist as $p): 
                        $perc = ($p['c'] / $total_for_bars) * 100;
                    ?>
                        <div style="margin-bottom: 15px;">
                            <div style="display: flex; justify-content: space-between; font-size: 12px; font-weight: 600;">
                                <span><?= htmlspecialchars($p['name']) ?></span>
                                <span><?= $p['c'] ?></span>
                            </div>
                            <div class="progress-bar-container">
                                <div class="progress-fill" style="width: <?= $perc ?>%; background: <?= $p['color_code'] ?>;"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="card">
                <div class="content-header" style="margin-bottom: 20px;">
                    <h2 class="content-title" style="font-size: 18px;">Recent Tickets</h2>
                    <a href="<?= APP_URL ?>/index.php?page=tickets" style="font-size: 13px; color: #3b82f6; font-weight: 600; text-decoration: none;">View All Tickets →</a>
                </div>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr style="border-bottom: 2px solid #f1f5f9; text-align: left;">
                                <th style="padding: 12px; font-size: 11px; color: #64748b;">TICKET ID</th>
                                <th style="padding: 12px; font-size: 11px; color: #64748b;">USER</th>
                                <th style="padding: 12px; font-size: 11px; color: #64748b;">DEPARTMENT</th>
                                <th style="padding: 12px; font-size: 11px; color: #64748b;">PRIORITY</th>
                                <th style="padding: 12px; font-size: 11px; color: #64748b;">STATUS</th>
                                <th style="padding: 12px; font-size: 11px; color: #64748b;">CREATED</th>
                                <th style="padding: 12px; font-size: 11px; color: #64748b;">ACTIONS</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_tickets as $t): ?>
                                <tr style="border-bottom: 1px solid #f1f5f9;">
                                    <td style="padding: 12px; font-size: 13px; font-weight: 700;">#<?= $t['id'] ?></td>
                                    <td style="padding: 12px; font-size: 13px; font-weight: 600;"><?= htmlspecialchars($t['requester']) ?></td>
                                    <td style="padding: 12px; font-size: 13px; color: #64748b;"><?= htmlspecialchars($t['dept_name'] ?: 'N/A') ?></td>
                                    <td style="padding: 12px;">
                                        <span class="priority-badge" style="background: <?= $t['color_code'] ?>20; color: <?= $t['color_code'] ?>; border-color: <?= $t['color_code'] ?>;">
                                            <?= htmlspecialchars($t['priority_name']) ?>
                                        </span>
                                    </td>
                                    <td style="padding: 12px;">
                                        <span class="status-badge status-<?= $t['status'] ?>"><?= strtoupper(str_replace('_', ' ', $t['status'])) ?></span>
                                    </td>
                                    <td style="padding: 12px; font-size: 12px; color: #94a3b8;"><?= date('M d, H:i', strtotime($t['created_at'])) ?></td>
                                    <td style="padding: 12px;">
                                        <a href="<?= APP_URL ?>/index.php?page=view_ticket&id=<?= $t['id'] ?>" style="color: #3b82f6; text-decoration: none; font-weight: 700; font-size: 12px;">VIEW</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <?php if (!empty($recent_tickets)): ?>
            <div class="card">
                <div class="content-header" style="margin-bottom: 20px;">
                    <h2 class="content-title" style="font-size: 18px;">Recent Tickets <span style="font-size: 12px; color: #94a3b8; font-weight: normal; margin-left: 8px;">(Last 14 Days)</span></h2>
                </div>
                <div class="notifications-list">
                    <?php foreach ($recent_tickets as $t): ?>
                        <a href="<?= APP_URL ?>/index.php?page=view_ticket&id=<?= $t['id'] ?>" class="notification-item" style="text-decoration: none;">
                            <div class="notification-msg" style="font-weight: 700; color: #1e293b;">#<?= $t['id'] ?> - <?= htmlspecialchars($t['title'] ?? $t['subject'] ?? 'Untitled') ?></div>
                            <div class="notification-meta" style="display: flex; flex-wrap: wrap; gap: 0.75rem;">By <?= htmlspecialchars($t['requester'] ?? 'Unknown') ?> • <?= htmlspecialchars($t['status']) ?> • <?= htmlspecialchars($t['priority_name'] ?? 'N/A') ?> • <?= date('M d, H:i', strtotime($t['created_at'])) ?></div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </main>
    </div>
    <script>
        function markAndNavigate(notifId, url) {
            fetch('../public/mark_notification_read.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'id=' + encodeURIComponent(notifId)
            }).then(() => {
                window.location.href = url;
            });
        }
    </script>
</body>
</html>