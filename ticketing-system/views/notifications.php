<?php
require_once __DIR__ . '/../config/functions.php';
require_login();
$user = current_user();
$pdo = get_pdo();

// Fetch all notifications (or a larger limit for the "view all" page)
$notifs = fetch_notifications($user['id'], 100);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - Healthway</title>
    <link rel="stylesheet" href="../public/styles.css">
    <style>
        .notif-page-container {
            max-width: 850px;
            margin: 20px auto;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.03);
            overflow: hidden;
            border: 1px solid #f1f5f9;
        }
        .notif-page-header {
            padding: 24px 30px;
            border-bottom: 2px solid #f8fafc;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .notif-page-title {
            font-size: 20px;
            font-weight: 700;
            color: #0f172a;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .notif-full-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        .notif-full-item {
            display: flex;
            align-items: center;
            gap: 20px;
            padding: 20px 30px;
            border-bottom: 1px solid #e2e8f0;
            cursor: pointer;
            transition: all 0.2s ease;
            position: relative;
            background: #f1f5f9; /* Grey background for READ items */
        }
        .notif-full-item:last-child {
            border-bottom: none;
        }
        .notif-full-item:hover {
            background: #e2e8f0;
            transform: translateY(-1px);
        }
        .notif-full-item.unread {
            background: #ffffff; /* White background for UNREAD items */
        }
        .notif-full-item.unread::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 4px;
            background: #00A99D; /* Match exact theme color */
            border-radius: 0 2px 2px 0;
        }
        .notif-full-content {
            flex: 1;
        }
        .notif-full-message {
            font-size: 15px;
            color: #1e293b;
            font-weight: 500;
            margin-bottom: 6px;
            line-height: 1.4;
        }
        .notif-full-time {
            font-size: 12px;
            color: #94a3b8;
            font-family: monospace;
            font-weight: 500;
        }
        .notif-delete-btn {
            background: transparent;
            border: none;
            color: #cbd5e1;
            cursor: pointer;
            padding: 10px;
            border-radius: 6px;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .notif-delete-btn:hover {
            color: #ef4444;
            background: #fee2e2;
        }
    </style>
</head>
<body class="dashboard-body">
    <?php include 'header.php'; ?>
    <div class="dashboard-layout">
        <?php 
            if ($user['role'] === 'superadmin') include 'superadmin_sidebar.php';
            elseif ($user['role'] === 'admin') include 'admin_sidebar.php';
            elseif ($user['role'] === 'it') include 'it_sidebar.php';
            else include 'user_sidebar.php';
        ?>
        
        <main class="main-content">
            <div class="notif-page-container">
                <div class="notif-page-header">
                    <h1 class="notif-page-title">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: #00A99D;"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path></svg>
                        All Notifications
                    </h1>
                </div>
                <div class="notif-full-list" id="notif-list-container">
                    <?php if (empty($notifs)): ?>
                        <div style="padding: 60px 40px; text-align: center; color: #94a3b8;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="margin-bottom: 15px; opacity: 0.5;"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path><line x1="2" y1="2" x2="22" y2="22"></line></svg>
                            <p style="font-size: 15px; font-weight: 500;">You have no notifications yet.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($notifs as $n): ?>
                            <div class="notif-full-item <?= !$n['is_read'] ? 'unread' : '' ?>" id="notif-row-<?= $n['id'] ?>" onclick="markNotifRead(<?= $n['id'] ?>, '<?= $n['url'] ?>', this)">
                                <div class="notif-avatar">
                                    <div style="background: #f1f5f9; width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#00A99D" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path></svg>
                                    </div>
                                </div>
                                <div class="notif-full-content">
                                    <div class="notif-full-message"><?= htmlspecialchars($n['message']) ?></div>
                                    <div class="notif-full-time"><?= date('M d, Y - H:i', strtotime($n['created_at'])) ?></div>
                                </div>
                                <button type="button" class="notif-delete-btn" onclick="deleteNotif(event, <?= $n['id'] ?>)" title="Delete Notification">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path><line x1="10" y1="11" x2="10" y2="17"></line><line x1="14" y1="11" x2="14" y2="17"></line></svg>
                                </button>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <script>
        function deleteNotif(event, id) {
            // Stop the row click (markNotifRead) from triggering
            event.stopPropagation();
            
            if (!confirm('Are you sure you want to delete this notification?')) {
                return;
            }
            
            const row = document.getElementById('notif-row-' + id);
            if (row) {
                // Visual feedback instantly
                row.style.opacity = '0.5';
                
                fetch('../public/delete_notification.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                    body: 'id=' + id
                })
                .then(response => response.json())
                .then(data => {
                    if (data.ok) {
                        // Smoothly remove item
                        row.style.transition = 'all 0.3s ease';
                        row.style.maxHeight = '0px';
                        row.style.padding = '0';
                        row.style.border = 'none';
                        row.style.opacity = '0';
                        setTimeout(() => {
                            row.remove();
                            // Check if list is empty
                            if (document.querySelectorAll('.notif-full-item').length === 0) {
                                document.getElementById('notif-list-container').innerHTML = `
                                    <div style="padding: 60px 40px; text-align: center; color: #94a3b8;">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="margin-bottom: 15px; opacity: 0.5;"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path><line x1="2" y1="2" x2="22" y2="22"></line></svg>
                                        <p style="font-size: 15px; font-weight: 500;">You have no notifications yet.</p>
                                    </div>
                                `;
                            }
                        }, 300);
                        
                        // Also sync header notifications to update the counter
                        if (typeof syncHeaderNotifications === 'function') {
                            syncHeaderNotifications();
                        }
                    } else {
                        alert('Failed to delete notification.');
                        row.style.opacity = '1';
                    }
                })
                .catch(err => {
                    console.error('Error:', err);
                    alert('Network error while deleting.');
                    row.style.opacity = '1';
                });
            }
        }
    </script>
</body>
</html>
