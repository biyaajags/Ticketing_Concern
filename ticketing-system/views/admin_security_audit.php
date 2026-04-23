<?php
require_once __DIR__ . '/../config/functions.php';
require_login();
require_role(['superadmin', 'admin']);

$pdo = get_pdo();

// Fetch all users with their security Q&A setup status
$sql = "SELECT 
            u.id,
            u.name,
            u.email,
            u.role,
            CASE 
                WHEN usa.user_id IS NOT NULL THEN TRUE
                ELSE FALSE
            END as has_security_setup,
            COUNT(usa.id) as answer_count
        FROM users u
        LEFT JOIN user_security_answers usa ON u.id = usa.user_id
        WHERE u.role IN ('user', 'it')
        GROUP BY u.id, u.name, u.email, u.role
        ORDER BY u.role DESC, u.name ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute();
$users = $stmt->fetchAll();

// Fetch questions for reference
$questions_sql = "SELECT id, question_text FROM security_questions ORDER BY created_at DESC";
$questions = $pdo->query($questions_sql)->fetchAll(PDO::FETCH_KEY_PAIR) ?: [];

// Handle export to CSV
if (isset($_GET['export'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="security_qa_audit_' . date('Y-m-d_H-i-s') . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    // CSV Headers
    fputcsv($output, ['User Name', 'Email', 'Role', 'Security Q&A Setup', 'Answers Setup Count', 'Setup Date']);
    
    foreach ($users as $user) {
        // Get setup date
        $setup_date_sql = "SELECT MIN(created_at) as setup_date FROM user_security_answers WHERE user_id = ?";
        $setup_stmt = $pdo->prepare($setup_date_sql);
        $setup_stmt->execute([$user['id']]);
        $setup_date_result = $setup_stmt->fetch();
        $setup_date = $user['has_security_setup'] ? date('Y-m-d H:i', strtotime($setup_date_result['setup_date'])) : 'Not Set';
        
        fputcsv($output, [
            $user['name'],
            $user['email'],
            strtoupper($user['role']),
            $user['has_security_setup'] ? 'Yes' : 'No',
            $user['answer_count'],
            $setup_date
        ]);
    }
    
    fclose($output);
    exit;
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Security Q&A Audit - Healthway</title>
    <link rel="stylesheet" href="../public/styles.css">
    <style>
        .audit-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        .audit-table th {
            background: #f1f5f9;
            padding: 12px;
            text-align: left;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            border-bottom: 2px solid #e2e8f0;
            color: #64748b;
        }
        .audit-table td {
            padding: 12px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 14px;
        }
        .audit-table tbody tr:hover {
            background: #f8fafc;
        }
        .status-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
        }
        .status-setup {
            background: #ecfdf5;
            color: #059669;
        }
        .status-not-setup {
            background: #fef2f2;
            color: #991b1b;
        }
        .role-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
        }
        .role-user {
            background: #eff6ff;
            color: #0c4a6e;
        }
        .role-it {
            background: #f0fdf4;
            color: #166534;
        }
        .expand-btn {
            background: none;
            border: none;
            color: #0096d6;
            cursor: pointer;
            font-size: 16px;
            padding: 0;
            width: 20px;
            height: 20px;
        }
        .answers-details {
            display: none;
            background: #f8fafc;
            padding: 15px;
            border-radius: 6px;
            margin-top: 10px;
        }
        .answer-item {
            margin-bottom: 12px;
            padding-bottom: 12px;
            border-bottom: 1px solid #e2e8f0;
        }
        .answer-item:last-child {
            border-bottom: none;
            margin-bottom: 0;
        }
        .answer-question {
            font-weight: 600;
            color: #1e293b;
            font-size: 13px;
            margin-bottom: 4px;
        }
        .answer-text {
            color: #64748b;
            font-size: 12px;
            font-family: monospace;
            background: white;
            padding: 6px 8px;
            border-radius: 4px;
            border-left: 3px solid #0096d6;
        }
        .controls {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            align-items: center;
        }
        .btn-export {
            background: #0096d6;
            color: white;
            border: none;
            padding: 10px 15px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .btn-export:hover {
            background: #0078b8;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 25px;
        }
        .stat-card {
            background: #f8fafc;
            padding: 15px;
            border-radius: 8px;
            border-left: 4px solid #0096d6;
        }
        .stat-value {
            font-size: 28px;
            font-weight: 800;
            color: #1e293b;
        }
        .stat-label {
            font-size: 11px;
            color: #64748b;
            font-weight: 700;
            text-transform: uppercase;
            margin-top: 5px;
        }
        .filter-controls {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }
        .filter-btn {
            background: white;
            border: 1px solid #e2e8f0;
            padding: 8px 12px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            color: #64748b;
            transition: all 0.2s;
        }
        .filter-btn.active {
            background: #0096d6;
            color: white;
            border-color: #0096d6;
        }
        .filter-btn:hover {
            border-color: #0096d6;
        }
    </style>
</head>
<body class="dashboard-body">
    <?php include 'header.php'; ?>
    <div class="dashboard-layout">
        <?php include 'admin_sidebar.php'; ?>
        
        <main class="main-content">
            <header class="content-header">
                <h1 class="content-title">Security Q&A Audit</h1>
                <p style="color: #64748b; font-size: 14px; margin-top: 8px;">View all user accounts and their security question setup status for record-keeping purposes</p>
            </header>

            <!-- Statistics -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-value"><?= count($users) ?></div>
                    <div class="stat-label">Total Users</div>
                </div>
                <div class="stat-card" style="border-left-color: #00A99D;">
                    <div class="stat-value" style="color: #00A99D;"><?= count(array_filter($users, fn($u) => $u['has_security_setup'])) ?></div>
                    <div class="stat-label">Security Q&A Setup</div>
                </div>
                <div class="stat-card" style="border-left-color: #ef4444;">
                    <div class="stat-value" style="color: #ef4444;"><?= count(array_filter($users, fn($u) => !$u['has_security_setup'])) ?></div>
                    <div class="stat-label">Not Configured</div>
                </div>
                <div class="stat-card" style="border-left-color: #f59e0b;">
                    <div class="stat-value" style="color: #f59e0b;"><?= round((count(array_filter($users, fn($u) => $u['has_security_setup'])) / count($users) * 100), 1) ?>%</div>
                    <div class="stat-label">Setup Completion Rate</div>
                </div>
            </div>

            <!-- Controls -->
            <div class="controls">
                <a href="?export=csv" class="btn-export">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                    Export to CSV
                </a>
            </div>

            <!-- Users Table -->
            <div class="card">
                <table class="audit-table">
                    <thead>
                        <tr>
                            <th style="width: 30px;"></th>
                            <th>User Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Security Q&A Setup</th>
                            <th>Answers Count</th>
                            <th>Setup Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                            <?php
                                // Get answers for this user
                                $answers_sql = "SELECT question_id, answer_hash, created_at FROM user_security_answers WHERE user_id = ? ORDER BY created_at ASC";
                                $answers_stmt = $pdo->prepare($answers_sql);
                                $answers_stmt->execute([$user['id']]);
                                $answers = $answers_stmt->fetchAll();
                                
                                // Get setup date
                                $setup_date = $user['has_security_setup'] ? (!empty($answers) ? date('Y-m-d H:i', strtotime($answers[0]['created_at'])) : 'N/A') : 'Not Set';
                            ?>
                            <tr>
                                <td>
                                    <?php if ($user['has_security_setup'] && !empty($answers)): ?>
                                        <button class="expand-btn" onclick="toggleAnswers(this, 'user-<?= $user['id'] ?>')">▶</button>
                                    <?php endif; ?>
                                </td>
                                <td style="font-weight: 600;"><?= htmlspecialchars($user['name']) ?></td>
                                <td><?= htmlspecialchars($user['email']) ?></td>
                                <td>
                                    <span class="role-badge role-<?= strtolower($user['role']) ?>">
                                        <?= htmlspecialchars($user['role']) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($user['has_security_setup']): ?>
                                        <span class="status-badge status-setup">✓ Configured</span>
                                    <?php else: ?>
                                        <span class="status-badge status-not-setup">✗ Not Setup</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($user['has_security_setup']): ?>
                                        <strong><?= $user['answer_count'] ?></strong> answer<?= $user['answer_count'] != 1 ? 's' : '' ?>
                                    <?php else: ?>
                                        <span style="color: #9ca3af;">—</span>
                                    <?php endif; ?>
                                </td>
                                <td><small><?= $setup_date ?></small></td>
                            </tr>
                            <?php if ($user['has_security_setup'] && !empty($answers)): ?>
                                <tr>
                                    <td colspan="7">
                                        <div class="answers-details" id="answers-user-<?= $user['id'] ?>">
                                            <h4 style="margin-top: 0; color: #1e293b; font-size: 13px; font-weight: 700;">Security Answers Provided:</h4>
                                            <?php foreach ($answers as $answer): ?>
                                                <div class="answer-item">
                                                    <div class="answer-question">
                                                        <?= htmlspecialchars($questions[$answer['question_id']] ?? 'Question not found') ?>
                                                    </div>
                                                    <div class="answer-text">
                                                        [Answer Hash Stored] - Verified on <?= date('Y-m-d H:i', strtotime($answer['created_at'])) ?>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Legend -->
            <div style="margin-top: 25px; padding: 15px; background: #f8fafc; border-radius: 8px; border-left: 4px solid #64748b;">
                <h3 style="font-size: 12px; color: #64748b; font-weight: 700; text-transform: uppercase; margin: 0 0 10px 0;">Note on Security</h3>
                <p style="margin: 0; font-size: 13px; color: #475569;">
                    Security answer hashes are stored securely using bcrypt. The actual answer text is not displayed in this audit for security purposes. 
                    This table shows that users have successfully completed their security Q&A setup and the setup dates for record-keeping.
                </p>
            </div>
        </main>
    </div>

    <script>
        function toggleAnswers(btn, id) {
            const details = document.getElementById('answers-' + id);
            if (details.style.display === 'none') {
                details.style.display = 'block';
                btn.textContent = '▼';
            } else {
                details.style.display = 'none';
                btn.textContent = '▶';
            }
        }
    </script>
</body>
</html>
