<?php
require_once __DIR__ . '/../config/functions.php';
require_login();
require_role('user');
$user = current_user();
$pdo = get_pdo();

$user_id = $user['id'];

// Stats
$stats_sql = "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = 'open' THEN 1 ELSE 0 END) as open,
                SUM(CASE WHEN status = 'hold' THEN 1 ELSE 0 END) as hold,
                SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved
              FROM tickets WHERE user_id = ?";
$stmt_stats = $pdo->prepare($stats_sql);
$stmt_stats->execute([$user_id]);
$stats = $stmt_stats->fetch();

$resolved_rate = $stats['total'] ? min(100, round($stats['resolved'] / $stats['total'] * 100)) : 0;

$priority_breakdown_stmt = $pdo->prepare("SELECT p.name AS priority_name, COUNT(t.id) AS total FROM priorities p LEFT JOIN tickets t ON t.priority_id = p.id AND t.user_id = ? GROUP BY p.id ORDER BY p.ranking ASC");
$priority_breakdown_stmt->execute([$user_id]);
$priority_breakdown = $priority_breakdown_stmt->fetchAll();

// Get overall queue statistics (pending and open tickets across all users)
$queue_stats_sql = "SELECT COUNT(*) as total_queue FROM tickets WHERE status IN ('pending', 'open')";
$queue_stats = $pdo->query($queue_stats_sql)->fetch();

// Recent Tickets with queue position
$recent_sql = "SELECT t.*, p.name as priority_name, p.color_code 
               FROM tickets t 
               LEFT JOIN priorities p ON t.priority_id = p.id 
               WHERE t.user_id = ? 
               ORDER BY t.created_at DESC LIMIT 5";
$stmt_recent = $pdo->prepare($recent_sql);
$stmt_recent->execute([$user_id]);
$recent_tickets = $stmt_recent->fetchAll();

// Get pending/open tickets for queue display (oldest first) - User's tickets only
$queue_tickets_sql = "SELECT t.*, u.name as requester_name, p.name as priority_name, p.color_code, c.name as category_name
                      FROM tickets t
                      LEFT JOIN users u ON t.user_id = u.id
                      LEFT JOIN priorities p ON t.priority_id = p.id
                      LEFT JOIN categories c ON t.category_id = c.id
                      WHERE t.status IN ('pending', 'open') AND t.user_id = ?
                      ORDER BY t.created_at ASC LIMIT 5";
$stmt_queue = $pdo->prepare($queue_tickets_sql);
$stmt_queue->execute([$user_id]);
$queue_tickets = $stmt_queue->fetchAll();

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
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Healthway</title>
    <link rel="stylesheet" href="../public/styles.css?v=<?= filemtime(__DIR__ . '/../public/styles.css') ?>">
</head>
<body class="dashboard-body">
    <?php include 'header.php'; ?>
    <div class="dashboard-layout">
        <?php include 'user_sidebar.php'; ?>
        
        <main class="main-content">
            <header class="content-header">
                <div class="dashboard-hero-card">
                    <span class="hero-badge">System Operational</span>
                    <h1 class="hero-title">Welcome back, <?= htmlspecialchars($user['name']) ?>!</h1>
                    <p class="hero-subtitle">Your dashboard is ready with the latest ticket insights, queue overview, and action items for faster issue resolution.</p>
                </div>
            </header>

            <div class="stats-grid">
                <div class="stats-card total" onclick="window.location.href='user_tickets.php'" style="cursor:pointer; transition:transform 0.2s, box-shadow 0.2s;" onmouseover="this.style.transform='translateY(-4px)'; this.style.boxShadow='0 10px 15px -3px rgba(0,0,0,0.1)'" onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 4px 6px rgba(0,0,0,0.05)'">
                    <div class="stats-icon" style="background: #f8fafc; color: #1e293b;"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg></div>
                    <div class="stats-info">
                        <h3>Total Submitted</h3>
                        <p><?= $stats['total'] ?: 0 ?></p>
                    </div>
                </div>
                <div class="stats-card open" onclick="window.location.href='user_tickets.php?status=open'" style="cursor:pointer; transition:transform 0.2s, box-shadow 0.2s;" onmouseover="this.style.transform='translateY(-4px)'; this.style.boxShadow='0 10px 15px -3px rgba(0,0,0,0.1)'" onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 4px 6px rgba(0,0,0,0.05)'">
                    <div class="stats-icon icon-open"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg></div>
                    <div class="stats-info">
                        <h3>Open</h3>
                        <p><?= $stats['open'] ?: 0 ?></p>
                    </div>
                </div>
                <div class="stats-card hold" onclick="window.location.href='user_tickets.php?status=hold'" style="cursor:pointer; transition:transform 0.2s, box-shadow 0.2s;" onmouseover="this.style.transform='translateY(-4px)'; this.style.boxShadow='0 10px 15px -3px rgba(0,0,0,0.1)'" onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 4px 6px rgba(0,0,0,0.05)'">
                    <div class="stats-icon icon-hold"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg></div>
                    <div class="stats-info">
                        <h3>On Hold</h3>
                        <p><?= $stats['hold'] ?: 0 ?></p>
                    </div>
                </div>
                <div class="stats-card resolved" onclick="window.location.href='user_tickets.php?status=resolved'" style="cursor:pointer; transition:transform 0.2s, box-shadow 0.2s;" onmouseover="this.style.transform='translateY(-4px)'; this.style.boxShadow='0 10px 15px -3px rgba(0,0,0,0.1)'" onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 4px 6px rgba(0,0,0,0.05)'">
                    <div class="stats-icon icon-resolved"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg></div>
                    <div class="stats-info">
                        <h3>Resolved</h3>
                        <p><?= $stats['resolved'] ?: 0 ?></p>
                    </div>
                </div>

                <div class="stats-card queue" onclick="window.location.href='user_tickets.php'" style="cursor:pointer; transition:transform 0.2s, box-shadow 0.2s;" onmouseover="this.style.transform='translateY(-4px)'; this.style.boxShadow='0 10px 15px -3px rgba(0,0,0,0.1)'" onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 4px 6px rgba(0,0,0,0.05)'">
                    <div class="stats-icon" style="background: #0096d620; color: #0096d6;"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="8" y1="6" x2="21" y2="6"></line><line x1="8" y1="12" x2="21" y2="12"></line><line x1="8" y1="18" x2="21" y2="18"></line><line x1="3" y1="6" x2="3.01" y2="6"></line><line x1="3" y1="12" x2="3.01" y2="12"></line><line x1="3" y1="18" x2="3.01" y2="18"></line></svg></div>
                    <div class="stats-info">
                        <h3 style="color: #0096d6;">Queue Overview</h3>
                        <p style="font-size: 24px; color: #0096d6; font-weight: 700;"><?= $queue_stats['total_queue'] ?: 0 ?></p>
                        <div style="font-size: 11px; color: #64748b; margin-top: 4px;">Tickets waiting</div>
                    </div>
                </div>
            </div>

            <div class="queue-dashboard-grid">
                <section class="panel-card">
                    <div class="panel-card-header">
                        <div>
                            <h2 class="panel-title">Ticket Queue</h2>
                            <p class="panel-subtitle">Active concerns requiring attention</p>
                        </div>
                        <div class="queue-summary"><?= count($queue_tickets) ?> ticket(s) waiting</div>
                    </div>

                    <?php if (empty($queue_tickets)): ?>
                        <div class="empty-state">
                            <p>No active queue tickets right now.</p>
                        </div>
                    <?php else: ?>
                        <div class="queue-list">
                            <?php foreach (array_slice($queue_tickets, 0, 4) as $idx => $q): 
                                $position = $idx + 1;
                                $is_first = ($position === 1);
                                $ahead = $position - 1;
                                $status_label = strtoupper(str_replace('_', ' ', $q['status']));
                                $item_class = $is_first ? 'queue-item highlight' : 'queue-item';
                            ?>
                                <div class="<?= $item_class ?>">
                                    <div class="queue-item-index"><?= $position ?></div>
                                    <div class="queue-item-body">
                                        <div class="queue-item-top">
                                            <div class="queue-item-heading">Ticket #<?= htmlspecialchars($q['id']) ?></div>
                                            <div class="queue-item-note"><?= $is_first ? '⭐ Being Processed' : ($ahead === 1 ? '1 ahead of you' : $ahead . ' ahead of you') ?></div>
                                        </div>
                                        <div class="queue-item-title"><?= htmlspecialchars($q['title'] ?: 'No title') ?></div>
                                        <div class="queue-item-details">
                                            <span>Submitted by: <strong><?= htmlspecialchars($q['requester_name']) ?></strong></span>
                                            <span><?= date('M d, Y \a\t H:i', strtotime($q['created_at'])) ?></span>
                                        </div>
                                    </div>
                                    <div class="queue-item-badges">
                                        <span class="priority-badge" style="background: <?= $q['color_code'] ?>20; color: <?= $q['color_code'] ?>; border-color: <?= $q['color_code'] ?>;">
                                            <?= htmlspecialchars($q['priority_name']) ?>
                                        </span>
                                        <span class="status-badge status-<?= htmlspecialchars($q['status']) ?>"><?= $status_label ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <?php if (count($queue_tickets) > 4): ?>
                            <div class="queue-list-footer">
                                <a href="user_tickets.php" class="view-more-link">View full queue</a>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </section>

                <div class="overview-column">
                    <section class="panel-card overview-card">
                        <div class="panel-card-header">
                            <div>
                                <h2 class="panel-title">Queue Overview</h2>
                                <p class="panel-subtitle">Current backlog and ticket distribution</p>
                            </div>
                            <div class="overview-value"><?= $queue_stats['total_queue'] ?: 0 ?></div>
                        </div>

                        <div class="overview-label">Tickets currently waiting</div>
                        <div class="progress-track">
                            <div class="progress-bar" style="width: <?= $resolved_rate ?>%;"></div>
                        </div>

                        <div class="overview-chips">
                            <div class="overview-chip">
                                <strong><?= $stats['open'] ?: 0 ?></strong>
                                <span>Open</span>
                            </div>
                            <div class="overview-chip">
                                <strong><?= $stats['hold'] ?: 0 ?></strong>
                                <span>On Hold</span>
                            </div>
                            <div class="overview-chip">
                                <strong><?= $stats['resolved'] ?: 0 ?></strong>
                                <span>Resolved</span>
                            </div>
                        </div>
                    </section>

                    <section class="panel-card priority-breakdown">
                        <div class="panel-card-header">
                            <div>
                                <h2 class="panel-title">Priority Breakdown</h2>
                                <p class="panel-subtitle">By priority level</p>
                            </div>
                            <a href="user_tickets.php" class="view-more-link">View all</a>
                        </div>
                        <div class="priority-list">
                            <?php foreach ($priority_breakdown as $p): 
                                $slug = strtolower(preg_replace('/[^a-z0-9]+/', '-', $p['priority_name']));
                            ?>
                                <div class="priority-item <?= htmlspecialchars($slug) ?>">
                                    <div>
                                        <span class="priority-bullet"></span>
                                        <span class="priority-item-title"><?= htmlspecialchars($p['priority_name']) ?></span>
                                    </div>
                                    <span class="priority-item-count"><?= $p['total'] ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </section>
                </div>
            </div>

            <div class="card">
                <div class="content-header" style="margin-bottom: 20px;">
                    <h2 class="content-title" style="font-size: 18px;">Recent Concerns</h2>
                    <a href="user_tickets.php" style="font-size: 13px; color: var(--theme-accent); font-weight: 600; text-decoration: none;">View All →</a>
                </div>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr style="border-bottom: 2px solid #f1f5f9; text-align: left;">
                                <th style="padding: 12px; font-size: 11px; color: #64748b;">ID</th>
                                <th style="padding: 12px; font-size: 11px; color: #64748b;">TITLE</th>
                                <th style="padding: 12px; font-size: 11px; color: #64748b;">PRIORITY</th>
                                <th style="padding: 12px; font-size: 11px; color: #64748b;">STATUS</th>
                                <th style="padding: 12px; font-size: 11px; color: #64748b;">QUEUE POSITION</th>
                                <th style="padding: 12px; font-size: 11px; color: #64748b;">SUBMITTED</th>
                                <th style="padding: 12px; font-size: 11px; color: #64748b;">ACTION</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_tickets as $t): 
                                $queue_info = getQueuePosition($t['id'], $t['status'], $user_id, $pdo);
                                $show_queue = in_array($t['status'], ['pending', 'open']);
                            ?>
                                <tr style="border-bottom: 1px solid #f1f5f9;">
                                    <td style="padding: 12px; font-weight: 700;">#<?= $t['id'] ?></td>
                                    <td style="padding: 12px;">
                                        <div style="font-size: 14px; font-weight: 600;"><?= htmlspecialchars($t['title']) ?></div>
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
                                                <?= $queue_info['your_position'] ?> of <?= $queue_info['total_in_queue'] ?>
                                            </div>
                                            <div style="font-size: 11px; color: #64748b; margin-top: 2px;">
                                                <?php 
                                                    $ahead = $queue_info['your_position'] - 1;
                                                    if ($ahead === 0) {
                                                        echo "You're next! ⭐";
                                                    } else {
                                                        echo $ahead . " ahead of you";
                                                    }
                                                ?>
                                            </div>
                                        <?php else: ?>
                                            <div style="font-size: 12px; color: #94a3b8;">—</div>
                                        <?php endif; ?>
                                    </td>
                                    <td style="padding: 12px; font-size: 12px; color: #94a3b8;"><?= date('M d, Y', strtotime($t['created_at'])) ?></td>
                                    <td style="padding: 12px;">
                                        <a href="user_ticket_detail.php?id=<?= $t['id'] ?>" class="btn-primary" style="margin:0; padding: 6px 12px; font-size: 11px; width: auto; text-decoration: none;">VIEW</a>
                                    </td>
                                </tr>
                            <?php endforeach; if(empty($recent_tickets)): ?>
                                <tr><td colspan="7" style="padding: 30px; text-align: center; color: #94a3b8;">You haven't submitted any concerns yet.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <script>
        // Load all notifications (for View All link)
        function loadAllNotifications(e) {
            e.preventDefault();
            // Navigate to notifications in header or view ticket details
            window.location.href = 'user_tickets.php';
        }
    </script>
</body>
</html>
