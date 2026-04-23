<?php
require_once __DIR__ . '/../config/functions.php';
require_login();
require_role(['it', 'admin']);
$user = current_user();
$pdo = get_pdo();

$it_id = $user['id'];

// Pending Tickets (new tickets waiting to be accepted)
$pending_stmt = $pdo->prepare("SELECT COUNT(*) FROM tickets WHERE status = 'pending'");
$pending_stmt->execute();
$count_pending = $pending_stmt->fetchColumn();

// IT Stats (Personal)
$total_assigned = $pdo->prepare("SELECT COUNT(*) FROM tickets WHERE assigned_to = ?");
$total_assigned->execute([$it_id]);
$count_assigned = $total_assigned->fetchColumn();

$open_assigned = $pdo->prepare("SELECT COUNT(*) FROM tickets WHERE assigned_to = ? AND status = 'open'");
$open_assigned->execute([$it_id]);
$count_open = $open_assigned->fetchColumn();

$hold_assigned = $pdo->prepare("SELECT COUNT(*) FROM tickets WHERE assigned_to = ? AND status = 'hold'");
$hold_assigned->execute([$it_id]);
$count_hold = $hold_assigned->fetchColumn();

$resolved_assigned = $pdo->prepare("SELECT COUNT(*) FROM tickets WHERE assigned_to = ? AND status = 'resolved'");
$resolved_assigned->execute([$it_id]);
$count_resolved = $resolved_assigned->fetchColumn();

$critical_p_id = $pdo->query("SELECT id FROM priorities WHERE ranking = 1 LIMIT 1")->fetchColumn();
$critical_assigned = $pdo->prepare("SELECT COUNT(*) FROM tickets t JOIN priorities p ON t.priority_id = p.id WHERE t.assigned_to = ? AND p.ranking = 1 AND t.status != 'resolved'");
$critical_assigned->execute([$it_id]);
$count_critical = $critical_assigned->fetchColumn();

// Resolved Today (Personal)
$resolved_today = $pdo->prepare("SELECT COUNT(*) FROM tickets WHERE assigned_to = ? AND status = 'resolved' AND DATE(updated_at) = CURDATE()");
$resolved_today->execute([$it_id]);
$count_today = $resolved_today->fetchColumn();

// Ticket Queue (All unassigned + personally assigned tickets)
// Ticket Queue (Pending + personally assigned tickets)
$queue_sql = "SELECT t.*, u.name as requester, it.name as assigned_to_name, d.name as dept_name, p.name as priority_name, p.color_code, c.name as category_name 
              FROM tickets t 
              JOIN users u ON t.user_id = u.id 
              LEFT JOIN users it ON t.assigned_to = it.id 
              LEFT JOIN departments d ON t.department_id = d.id 
              LEFT JOIN priorities p ON t.priority_id = p.id 
              LEFT JOIN categories c ON t.category_id = c.id 
              WHERE (t.assigned_to = ? OR t.status = 'pending') AND t.status NOT IN ('resolved', 'closed')
              ORDER BY CASE WHEN t.status = 'pending' THEN 0 ELSE 1 END ASC, t.assigned_to = ? DESC, p.ranking ASC, t.created_at ASC";
$stmt_queue = $pdo->prepare($queue_sql);
$stmt_queue->execute([$it_id, $it_id]);
$queue_tickets = $stmt_queue->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IT Dashboard - Healthway</title>
    <link rel="stylesheet" href="../public/styles.css?v=<?= filemtime(__DIR__ . '/../public/styles.css') ?>">
    <style>
        .summary-grid { display: grid; grid-template-columns: repeat(5, 1fr); gap: 15px; margin-bottom: 30px; }
        .summary-card { padding: 15px; border-radius: 12px; background: #fff; box-shadow: 0 4px 6px rgba(0,0,0,0.05); border-top: 4px solid #ddd; }
        .summary-card.assigned { border-top-color: var(--theme-accent); }
        .summary-card.open { border-top-color: #3b82f6; }
        .summary-card.hold { border-top-color: #F58220; }
        .summary-card.resolved { border-top-color: #00A99D; }
        .summary-card.critical { border-top-color: #ef4444; }
        .summary-card h3 { font-size: 11px; color: #64748b; margin: 0 0 5px; text-transform: uppercase; }
        .summary-card p { font-size: 24px; font-weight: 800; margin: 0; color: #1e293b; }
    </style>
</head>
<body class="dashboard-body">
    <?php include 'header.php'; ?>
    <div class="dashboard-layout">
        <?php include 'it_sidebar.php'; ?>
        
        <main class="main-content">
            <header class="content-header">
                <div class="dashboard-hero-card">
                    <span class="hero-badge">IT Dashboard</span>
                    <h1 class="hero-title">Welcome back, <?= htmlspecialchars($user['name']) ?>!</h1>
                    <p class="hero-subtitle">Track pending tickets, handle assigned requests, and resolve critical system issues efficiently.</p>
                </div>
            </header>

            <div class="summary-grid">
                <div class="summary-card pending" onclick="window.location.href='it_tickets.php?status=pending'" style="border-left-color: #f59e0b; cursor:pointer; transition:transform 0.2s, box-shadow 0.2s;" onmouseover="this.style.transform='translateY(-4px)'; this.style.boxShadow='0 10px 15px -3px rgba(0,0,0,0.1)'" onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 4px 6px rgba(0,0,0,0.05)'">
                    <h3>Pending</h3>
                    <p style="color: #f59e0b;"><?= $count_pending ?></p>
                </div>
                <div class="summary-card assigned" onclick="window.location.href='it_tickets.php?my=1'" style="cursor:pointer; transition:transform 0.2s, box-shadow 0.2s;" onmouseover="this.style.transform='translateY(-4px)'; this.style.boxShadow='0 10px 15px -3px rgba(0,0,0,0.1)'" onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 4px 6px rgba(0,0,0,0.05)'">
                    <h3>Assigned</h3>
                    <p><?= $count_assigned ?></p>
                </div>
                <div class="summary-card open" onclick="window.location.href='it_tickets.php?status=open'" style="cursor:pointer; transition:transform 0.2s, box-shadow 0.2s;" onmouseover="this.style.transform='translateY(-4px)'; this.style.boxShadow='0 10px 15px -3px rgba(0,0,0,0.1)'" onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 4px 6px rgba(0,0,0,0.05)'">
                    <h3>My Open</h3>
                    <p><?= $count_open ?></p>
                </div>
                <div class="summary-card hold" onclick="window.location.href='it_tickets.php?status=hold'" style="cursor:pointer; transition:transform 0.2s, box-shadow 0.2s;" onmouseover="this.style.transform='translateY(-4px)'; this.style.boxShadow='0 10px 15px -3px rgba(0,0,0,0.1)'" onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 4px 6px rgba(0,0,0,0.05)'">
                    <h3>On Hold</h3>
                    <p><?= $count_hold ?></p>
                </div>
                <div class="summary-card resolved" onclick="window.location.href='it_tickets.php?status=resolved'" style="cursor:pointer; transition:transform 0.2s, box-shadow 0.2s;" onmouseover="this.style.transform='translateY(-4px)'; this.style.boxShadow='0 10px 15px -3px rgba(0,0,0,0.1)'" onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 4px 6px rgba(0,0,0,0.05)'">
                    <h3>Resolved</h3>
                    <p><?= $count_resolved ?></p>
                </div>
                <div class="summary-card critical" onclick="window.location.href='it_tickets.php?priority=<?= $critical_p_id ?>'" style="cursor:pointer; transition:transform 0.2s, box-shadow 0.2s;" onmouseover="this.style.transform='translateY(-4px)'; this.style.boxShadow='0 10px 15px -3px rgba(0,0,0,0.1)'" onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 4px 6px rgba(0,0,0,0.05)'">
                    <h3>Critical</h3>
                    <p style="color: #ef4444;"><?= $count_critical ?></p>
                </div>
            </div>

            <div class="card">
                <div class="content-header" style="margin-bottom: 20px;">
                    <h2 class="content-title" style="font-size: 18px;">Active Ticket Queue (FIFO + Priority)</h2>
                </div>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr style="border-bottom: 2px solid #f1f5f9; text-align: left;">
                                <th style="padding: 12px; font-size: 11px; color: #64748b;">ID</th>
                                <th style="padding: 12px; font-size: 11px; color: #64748b;">REQUESTER</th>
                                <th style="padding: 12px; font-size: 11px; color: #64748b;">DEPARTMENT</th>
                                <th style="padding: 12px; font-size: 11px; color: #64748b;">PRIORITY</th>
                                <th style="padding: 12px; font-size: 11px; color: #64748b;">STATUS</th>
                                <th style="padding: 12px; font-size: 11px; color: #64748b;">ASSIGNED</th>
                                <th style="padding: 12px; font-size: 11px; color: #64748b;">CREATED</th>
                                <th style="padding: 12px; font-size: 11px; color: #64748b;">ACTION</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($queue_tickets as $t): ?>
                                <tr style="border-bottom: 1px solid #f1f5f9; <?= $t['status'] === 'pending' ? 'background: #fffbeb;' : '' ?>">
                                    <td style="padding: 12px; font-weight: 700;">#<?= $t['id'] ?></td>
                                    <td style="padding: 12px;">
                                        <div style="font-size: 14px; font-weight: 600;"><?= htmlspecialchars($t['requester']) ?></div>
                                        <div style="font-size: 12px; color: #64748b;"><?= htmlspecialchars($t['title']) ?></div>
                                    </td>
                                    <td style="padding: 12px; font-size: 13px;"><?= htmlspecialchars($t['dept_name'] ?: 'N/A') ?></td>
                                    <td style="padding: 12px;">
                                        <span class="priority-badge" style="background: <?= $t['color_code'] ?>20; color: <?= $t['color_code'] ?>; border-color: <?= $t['color_code'] ?>;">
                                            <?= htmlspecialchars($t['priority_name']) ?>
                                        </span>
                                    </td>
                                    <td style="padding: 12px;">
                                        <span class="status-badge status-<?= $t['status'] ?>"><?= strtoupper(str_replace('_', ' ', $t['status'])) ?></span>
                                    </td>
                                    <td style="padding: 12px; font-size: 12px;">
                                        <?php if ($t['status'] === 'pending'): ?>
                                            <span style="background: #fcd34d; color: #78350f; padding: 4px 8px; border-radius: 4px; font-weight: 600;">PENDING</span>
                                        <?php else: ?>
                                            <span style="color: #10b981; font-weight: 600;"><?= htmlspecialchars($t['assigned_to_name'] ?: '✓ Assigned') ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="padding: 12px; font-size: 12px; color: #94a3b8;"><?= date('M d, H:i', strtotime($t['created_at'])) ?></td>
                                    <td style="padding: 12px;">
                                        <?php if ($t['status'] === 'pending'): ?>
                                            <button onclick="acceptTicket(<?= $t['id'] ?>, '<?= htmlspecialchars(addslashes($t['category_name'] ?: 'No Category')) ?>', '<?= htmlspecialchars(addslashes($t['dept_name'] ?: 'N/A')) ?>')" class="btn-primary" style="margin:0; padding: 6px 12px; font-size: 11px; width: auto; background: #10b981; border: none; cursor: pointer;">ACCEPT</button>
                                        <?php else: ?>
                                            <a href="it_ticket_detail.php?id=<?= $t['id'] ?>" class="btn-primary" style="margin:0; padding: 6px 12px; font-size: 11px; width: auto; text-decoration: none;">UPDATE</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; if(empty($queue_tickets)): ?>
                                <tr><td colspan="7" style="padding: 30px; text-align: center; color: #94a3b8;">No active assigned tickets</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <script>
        function acceptTicket(ticketId, ticketCategory, ticketDept) {
            showConfirm(`Accept ticket in category "${ticketCategory}" (Dept: ${ticketDept})?\n\nThis ticket will be assigned to you.`, function() {
                const params = new URLSearchParams();
                params.append('action', 'assign');
                params.append('ticket_id', ticketId);
                params.append('assignee_id', '<?= $user['id'] ?>');
                params.append('ajax', '1');
                
                fetch('../controllers/ticket_action.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                    body: params
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showAlert('Ticket accepted! It has been assigned to you.');
                        setTimeout(() => location.reload(), 1500);
                    } else {
                        showAlert('Error: ' + (data.message || 'Failed to accept ticket'), 'danger');
                    }
                })
                .catch(error => {
                    showAlert('Error accepting ticket: ' + error, 'danger');
                });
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
</body>
</html>
