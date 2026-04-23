<?php
require_once __DIR__ . '/../config/functions.php';
require_login();
require_role('user');
$user = current_user();
$pdo = get_pdo();

$user_id = $user['id'];
$msg = $_GET['msg'] ?? '';

// Fetch stats
$stats_sql = "SELECT
                COUNT(*) as total,
                SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved
              FROM tickets WHERE user_id = ?";
$stmt = $pdo->prepare($stats_sql);
$stmt->execute([$user_id]);
$stats = $stmt->fetch();

// Fetch department
$dept_name = null;
if (isset($user['department_id']) && $user['department_id']) {
    $dept_stmt = $pdo->prepare("SELECT name FROM departments WHERE id = ?");
    $dept_stmt->execute([$user['department_id']]);
    $dept_name = $dept_stmt->fetchColumn();
}

// Fetch security questions list (for dropdown)
$sq_list = $pdo->query("SELECT id, question_text AS question FROM security_questions WHERE is_active=1 ORDER BY id ASC")->fetchAll();

// Check if user already has security answers set up
$sq_answers_count = $pdo->prepare("SELECT COUNT(*) FROM user_security_answers WHERE user_id=?");
$sq_answers_count->execute([$user_id]);
$sq_setup_done = $sq_answers_count->fetchColumn() >= 3;

// Fetch complete user row for password validation on change
$user_row_stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
$user_row_stmt->execute([$user_id]);
$user_row = $user_row_stmt->fetch();

$profile_error = '';
$profile_success = '';
$sq_error = '';
$sq_success = '';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $new_name = trim($_POST['name'] ?? '');

    if ($new_name === '') {
        $profile_error = 'Name cannot be empty.';
    } else {
        $update = $pdo->prepare("UPDATE users SET name = ? WHERE id = ?");
        $update->execute([$new_name, $user_id]);
        $user['name'] = $new_name;
        header("Location: user_profile.php?msg=profile_updated");
        exit;
    }
}

// Handle security Q&A save
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_security_qa'])) {
    if ($sq_setup_done) {
        $sq_error = "Security questions are already set up. Contact admin to reset.";
    } else {
        $q_ids = $_POST['sq_question'] ?? [];
        $answers = $_POST['sq_answer'] ?? [];
        if (count($q_ids) !== 3 || count(array_unique($q_ids)) !== 3) {
            $sq_error = "Please select 3 different questions.";
        } else {
            $all_answered = true;
            foreach ($answers as $ans) {
                if (trim($ans) === '') { $all_answered = false; break; }
            }
            if (!$all_answered) {
                $sq_error = "Please provide an answer for each question.";
            } else {
                try {
                    for ($i = 0; $i < 3; $i++) {
                        $hash = password_hash(strtolower(trim($answers[$i])), PASSWORD_DEFAULT);
                        $ins = $pdo->prepare("INSERT INTO user_security_answers (user_id, question_id, answer_hash) VALUES (?,?,?) ON DUPLICATE KEY UPDATE answer_hash=VALUES(answer_hash)");
                        $ins->execute([$user_id, $q_ids[$i], $hash]);
                    }
                    $sq_setup_done = true;
                    $sq_success = "Security questions saved successfully!";
                } catch (Exception $e) {
                    $sq_error = "Error saving: " . $e->getMessage();
                }
            }
        }
    }
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (!isset($user_row['password']) || !password_verify($current_password, $user_row['password'])) {
        $error = "Current password is incorrect.";
    } elseif ($new_password === '') {
        $error = "New password cannot be empty.";
    } elseif ($new_password !== $confirm_password) {
        $error = "New password and confirmation do not match.";
    } elseif (strlen($new_password) < 6) {
        $error = "Password must be at least 6 characters.";
    } else {
        $hashed = password_hash($new_password, PASSWORD_DEFAULT);
        $update = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
        $update->execute([$hashed, $user_id]);
        header("Location: user_profile.php?msg=updated");
        exit;
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Healthway</title>
    <link rel="stylesheet" href="../public/styles.css">
</head>
<body class="dashboard-body">
    <?php include 'header.php'; ?>
    <div class="dashboard-layout">
        <?php include 'user_sidebar.php'; ?>
        
        <main class="main-content">
            <header class="content-header">
                <h1 class="content-title">My Profile</h1>
            </header>

            <?php if ($msg == 'updated'): ?>
                <div style="background: #ecfdf5; color: #059669; padding: 12px; border-radius: 8px; margin-bottom: 20px; font-size: 14px; font-weight: 600;">
                    Your password has been updated successfully.
                </div>
            <?php endif; ?>

            <div style="display: grid; grid-template-columns: 250px 1fr; gap: 20px;">
                <!-- Configuration Sections Menu -->
                <div class="card" style="height: fit-content;">
                    <h3 style="font-size: 12px; color: #64748b; font-weight: 700; text-transform: uppercase; margin-bottom: 20px; letter-spacing: 0.5px;">Configuration Sections</h3>
                    <div style="display: flex; flex-direction: column; gap: 8px;">
                        <button onclick="showSection('personal')" class="section-btn active" id="btn-personal" style="padding: 12px 15px; border: none; background: #eff6ff; color: #0096d6; border-radius: 8px; text-align: left; font-size: 14px; font-weight: 600; cursor: pointer; display: flex; align-items: center; gap: 10px; transition: all 0.2s;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                            Personal Info
                        </button>
                        <button onclick="showSection('summary')" class="section-btn" id="btn-summary" style="padding: 12px 15px; border: none; background: transparent; color: #64748b; border-radius: 8px; text-align: left; font-size: 14px; font-weight: 600; cursor: pointer; display: flex; align-items: center; gap: 10px; transition: all 0.2s;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>
                            Ticket Summary
                        </button>
                        <button onclick="showSection('security')" class="section-btn" id="btn-security" style="padding: 12px 15px; border: none; background: transparent; color: #64748b; border-radius: 8px; text-align: left; font-size: 14px; font-weight: 600; cursor: pointer; display: flex; align-items: center; gap: 10px; transition: all 0.2s;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
                            Security Settings
                        </button>
                        <button onclick="showSection('secqa')" class="section-btn" id="btn-secqa" style="padding: 12px 15px; border: none; background: transparent; color: #64748b; border-radius: 8px; text-align: left; font-size: 14px; font-weight: 600; cursor: pointer; display: flex; align-items: center; gap: 10px; transition: all 0.2s;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"></path><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>
                            Security Q&A
                        </button>
                    </div>
                </div>

                <!-- Sections Content -->
                <div>
                    <!-- Personal Information Section -->
                    <div id="section-personal" class="profile-section" style="display: block;">
                        <!-- Profile Hero Card -->
                        <div class="card" style="padding: 0; overflow: hidden; margin-bottom: 20px;">
                            <div style="background: linear-gradient(135deg, var(--welcome-card-gradient-start, #1d4ed8), var(--welcome-card-gradient-end, #2563eb)); padding: 32px 30px 60px; position: relative;">
                                <div style="display: flex; align-items: center; gap: 20px;">
                                    <!-- Avatar -->
                                    <div style="width: 80px; height: 80px; border-radius: 50%; background: rgba(255,255,255,0.2); backdrop-filter: blur(12px); border: 3px solid rgba(255,255,255,0.4); display: flex; align-items: center; justify-content: center; font-size: 32px; font-weight: 800; color: #fff; text-transform: uppercase; flex-shrink: 0;">
                                        <?= strtoupper(substr($user['name'], 0, 1)) . (strpos($user['name'], ' ') !== false ? strtoupper(substr(strstr($user['name'], ' '), 1, 1)) : '') ?>
                                    </div>
                                    <div style="flex: 1; min-width: 0;">
                                        <h2 style="margin: 0 0 4px; font-size: 24px; color: #fff; font-weight: 800;"><?= htmlspecialchars($user['name']) ?></h2>
                                        <div style="color: rgba(255,255,255,0.85); font-size: 14px; margin-bottom: 10px;"><?= htmlspecialchars($user['email']) ?></div>
                                        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                                            <span style="background: rgba(255,255,255,0.2); backdrop-filter: blur(8px); color: #fff; padding: 5px 14px; border-radius: 999px; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; border: 1px solid rgba(255,255,255,0.25);">
                                                <?= ucfirst(htmlspecialchars($user['role'])) ?>
                                            </span>
                                            <?php if ($dept_name): ?>
                                            <span style="background: rgba(255,255,255,0.2); backdrop-filter: blur(8px); color: #fff; padding: 5px 14px; border-radius: 999px; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; border: 1px solid rgba(255,255,255,0.25);">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="vertical-align: -2px; margin-right: 4px;"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>
                                                <?= htmlspecialchars($dept_name) ?>
                                            </span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                <!-- Decorative circles -->
                                <div style="position: absolute; width: 160px; height: 160px; border-radius: 50%; background: rgba(255,255,255,0.08); top: -40px; right: -30px;"></div>
                                <div style="position: absolute; width: 100px; height: 100px; border-radius: 50%; background: rgba(255,255,255,0.06); bottom: -20px; right: 80px;"></div>
                            </div>
                            <!-- Quick Stats Bar -->
                            <div style="display: grid; grid-template-columns: repeat(3, 1fr); margin: -28px 24px 0; position: relative; z-index: 2;">
                                <div style="background: var(--card-bg, #fff); border-radius: 12px 0 0 12px; padding: 18px 16px; text-align: center; box-shadow: 0 4px 15px rgba(0,0,0,0.08); border: 1px solid var(--border-color, #e0d8d0); border-right: none;">
                                    <div style="font-size: 22px; font-weight: 800; color: var(--text-heading, #1e293b);"><?= $stats['total'] ?: 0 ?></div>
                                    <div style="font-size: 10px; color: var(--text-muted, #64748b); font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; margin-top: 2px;">Tickets</div>
                                </div>
                                <div style="background: var(--card-bg, #fff); padding: 18px 16px; text-align: center; box-shadow: 0 4px 15px rgba(0,0,0,0.08); border-top: 1px solid var(--border-color, #e0d8d0); border-bottom: 1px solid var(--border-color, #e0d8d0);">
                                    <div style="font-size: 22px; font-weight: 800; color: #10b981;"><?= $stats['resolved'] ?: 0 ?></div>
                                    <div style="font-size: 10px; color: var(--text-muted, #64748b); font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; margin-top: 2px;">Resolved</div>
                                </div>
                                <div style="background: var(--card-bg, #fff); border-radius: 0 12px 12px 0; padding: 18px 16px; text-align: center; box-shadow: 0 4px 15px rgba(0,0,0,0.08); border: 1px solid var(--border-color, #e0d8d0); border-left: none;">
                                    <div style="font-size: 22px; font-weight: 800; color: var(--primary-color, #E87722);"><?= isset($user['created_at']) ? date('Y', strtotime($user['created_at'])) : '—' ?></div>
                                    <div style="font-size: 10px; color: var(--text-muted, #64748b); font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; margin-top: 2px;">Member Since</div>
                                </div>
                            </div>
                            <div style="padding: 40px 24px 20px;"></div>
                        </div>

                        <!-- Edit Profile Card -->
                        <div class="card">
                            <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 24px;">
                                <div style="width: 40px; height: 40px; border-radius: 10px; background: linear-gradient(135deg, var(--primary-color, #E87722), var(--primary-dark, #C9631A)); display: flex; align-items: center; justify-content: center;">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                </div>
                                <div>
                                    <h2 style="font-size: 16px; margin: 0; font-weight: 700;">Edit Profile</h2>
                                    <p style="font-size: 12px; color: var(--text-muted, #64748b); margin: 2px 0 0;">Update your personal details below</p>
                                </div>
                            </div>

                            <?php if ($profile_error): ?>
                                <div style="background:#fef2f2; color:#991b1b; padding:14px; border-radius:10px; margin-bottom:20px; font-size:14px; font-weight:600; border: 1px solid #fecaca;">⚠ <?= htmlspecialchars($profile_error) ?></div>
                            <?php elseif ($msg === 'profile_updated'): ?>
                                <div style="background:#ecfdf5; color:#166534; padding:14px; border-radius:10px; margin-bottom:20px; font-size:14px; font-weight:600; border: 1px solid #bbf7d0;">✅ Profile updated successfully.</div>
                            <?php endif; ?>

                            <form method="POST">
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                                    <div>
                                        <label style="font-size: 11px; color: var(--text-muted, #64748b); font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; display: block; margin-bottom: 6px;">Full Name</label>
                                        <input type="text" name="name" value="<?= htmlspecialchars($user['name']) ?>" style="width: 100%; padding: 12px 14px; border: 1.5px solid var(--border-color, #d1d5db); border-radius: 10px; font-size: 14px; font-weight: 500; transition: border-color 0.2s, box-shadow 0.2s; background: var(--card-bg, #fff);" required onfocus="this.style.borderColor='var(--primary-color)'; this.style.boxShadow='0 0 0 3px rgba(232,119,34,0.12)';" onblur="this.style.borderColor='var(--border-color)'; this.style.boxShadow='none';">
                                    </div>
                                    <div>
                                        <label style="font-size: 11px; color: var(--text-muted, #64748b); font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; display: block; margin-bottom: 6px;">Email Address</label>
                                        <input type="email" value="<?= htmlspecialchars($user['email']) ?>" style="width: 100%; padding: 12px 14px; border: 1.5px solid var(--border-color, #d1d5db); border-radius: 10px; font-size: 14px; font-weight: 500; background: #f8fafc; color: var(--text-muted, #94a3b8); cursor: not-allowed;" readonly>
                                        <small style="color: var(--text-muted, #64748b); font-size: 11px; margin-top: 4px; display: block;">Contact an administrator to change your email.</small>
                                    </div>
                                </div>

                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 24px;">
                                    <div>
                                        <label style="font-size: 11px; color: var(--text-muted, #64748b); font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; display: block; margin-bottom: 6px;">Department</label>
                                        <div style="padding: 12px 14px; border: 1.5px solid var(--border-color, #d1d5db); border-radius: 10px; background: #f8fafc; font-size: 14px; font-weight: 600; color: var(--text-body, #1e293b); display: flex; align-items: center; gap: 8px;">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="var(--primary-color, #E87722)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>
                                            <?= htmlspecialchars($dept_name ?: 'No Department Assigned') ?>
                                        </div>
                                    </div>
                                    <div>
                                        <label style="font-size: 11px; color: var(--text-muted, #64748b); font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; display: block; margin-bottom: 6px;">Account Role</label>
                                        <div style="padding: 12px 14px; border: 1.5px solid var(--border-color, #d1d5db); border-radius: 10px; background: #f8fafc; font-size: 14px; font-weight: 600; color: var(--text-body, #1e293b); display: flex; align-items: center; gap: 8px;">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="var(--primary-color, #E87722)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
                                            <?= ucfirst(htmlspecialchars($user['role'])) ?>
                                        </div>
                                    </div>
                                </div>

                                <?php if (isset($user['created_at'])): ?>
                                <div style="margin-bottom: 24px;">
                                    <label style="font-size: 11px; color: var(--text-muted, #64748b); font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; display: block; margin-bottom: 6px;">Member Since</label>
                                    <div style="padding: 12px 14px; border: 1.5px solid var(--border-color, #d1d5db); border-radius: 10px; background: #f8fafc; font-size: 14px; font-weight: 600; color: var(--text-body, #1e293b); display: flex; align-items: center; gap: 8px;">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="var(--primary-color, #E87722)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                                        <?= date('F d, Y', strtotime($user['created_at'])) ?>
                                    </div>
                                </div>
                                <?php endif; ?>

                                <button type="submit" name="update_profile" class="btn-primary" style="width: auto; padding: 12px 32px; font-weight: 700; letter-spacing: 0.5px;">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="vertical-align: -3px; margin-right: 6px;"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                    Update Profile
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- Ticket Summary Section -->
                    <div id="section-summary" class="profile-section" style="display: none;">
                        <div class="card">
                            <h2 style="font-size: 16px; margin-bottom: 20px;">Ticket Summary</h2>
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                                <div style="background: #f8fafc; padding: 20px; border-radius: 12px; text-align: center; border: 1px solid #e2e8f0;">
                                    <div style="font-size: 28px; font-weight: 800; color: #1e293b;"><?= $stats['total'] ?: 0 ?></div>
                                    <div style="font-size: 11px; color: #64748b; font-weight: 700; margin-top: 4px;">TOTAL SUBMITTED</div>
                                </div>
                                <div style="background: #f0fdf4; padding: 20px; border-radius: 12px; text-align: center; border: 1px solid #00A99D20; border-bottom: 4px solid #00A99D;">
                                    <div style="font-size: 28px; font-weight: 800; color: #00A99D;"><?= $stats['resolved'] ?: 0 ?></div>
                                    <div style="font-size: 11px; color: #00A99D; font-weight: 700; margin-top: 4px;">RESOLVED</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Security Settings Section -->
                    <div id="section-security" class="profile-section" style="display: none;">
                        <div class="card">
                            <h2 style="font-size: 16px; margin-bottom: 20px;">Security Settings</h2>
                            <form method="POST">
                                <div class="form-group" style="margin-bottom: 15px;">
                                    <label class="field-label">CURRENT PASSWORD</label>
                                    <input type="password" name="current_password" class="form-control" placeholder="Current password" required>
                                </div>
                                <div class="form-group" style="margin-bottom: 15px;">
                                    <label class="field-label">NEW PASSWORD</label>
                                    <input type="password" name="new_password" class="form-control" placeholder="Enter new password (min 6 chars)" required>
                                </div>
                                <div class="form-group" style="margin-bottom: 15px;">
                                    <label class="field-label">CONFIRM NEW PASSWORD</label>
                                    <input type="password" name="confirm_password" class="form-control" placeholder="Re-enter new password" required>
                                </div>
                                <?php if (isset($error) && $error !== ''): ?>
                                    <div style="color: #ef4444; margin-bottom: 15px; font-size: 13px; font-weight: 600;"><?= htmlspecialchars($error) ?></div>
                                <?php endif; ?>
                                <button type="submit" name="change_password" class="btn-primary" style="width: auto; padding: 12px 30px;">CHANGE PASSWORD</button>
                            </form>
                        </div>
                    </div>

                    <!-- Security Q&A Section -->
                    <div id="section-secqa" class="profile-section" style="display: none;">
                        <div class="card">
                            <h2 style="font-size: 16px; margin-bottom: 5px;">Security Q&A</h2>
                            <?php if ($sq_setup_done && !$sq_success): ?>
                                <div style="background:#f0fdf4; color:#166534; padding:14px; border-radius:8px; margin-bottom:20px; font-size:14px; font-weight:600; border:1px solid #bbf7d0;">
                                    ✅ Your security questions are set up. Contact your admin to reset them if needed.
                                </div>
                            <?php else: ?>
                                <?php if ($sq_success): ?>
                                    <div style="background:#f0fdf4; color:#166534; padding:14px; border-radius:8px; margin-bottom:15px; font-size:14px; font-weight:600;">✅ <?= htmlspecialchars($sq_success) ?></div>
                                <?php endif; ?>
                                <?php if ($sq_error): ?>
                                    <div style="background:#fef2f2; color:#991b1b; padding:14px; border-radius:8px; margin-bottom:15px; font-size:14px; font-weight:600;">⚠ <?= htmlspecialchars($sq_error) ?></div>
                                <?php endif; ?>
                                <?php if (!$sq_setup_done): ?>
                                <div style="background:#fefce8; border:1px solid #fde68a; color:#92400e; padding:14px; border-radius:8px; margin-bottom:20px; font-size:14px;">
                                    ⚠ <strong>Setup Required</strong><br>Please select 3 security questions and answer them. This is a one-time setup to help secure your account.
                                </div>
                                <form method="POST">
                                    <?php for ($i = 0; $i < 3; $i++): ?>
                                    <div style="margin-bottom:20px;">
                                        <label style="font-size:14px; font-weight:700; display:block; margin-bottom:8px;">Question <?= $i+1 ?></label>
                                        <select name="sq_question[]" required onchange="filterQuestions()" class="sq-select" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:8px; font-size:14px; margin-bottom:8px;">
                                            <option value="">-- Select a Question --</option>
                                            <?php foreach ($sq_list as $sq): ?>
                                            <option value="<?= $sq['id'] ?>"><?= htmlspecialchars($sq['question']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <input type="text" name="sq_answer[]" placeholder="Your answer (case-insensitive)" required style="width:100%; padding:10px; border:1px solid #ddd; border-radius:8px; font-size:14px;">
                                    </div>
                                    <?php endfor; ?>
                                    <button type="submit" name="save_security_qa" class="btn-primary" style="width:auto; padding:12px 30px; background:#0096d6; letter-spacing:1px;">SAVE SECURITY QUESTIONS</button>
                                </form>
                                <script>
                                function filterQuestions() {
                                    const selects = document.querySelectorAll('.sq-select');
                                    selects.forEach(sel => {
                                        const others = Array.from(selects).filter(s => s !== sel).map(s => s.value);
                                        Array.from(sel.options).forEach(opt => {
                                            if (opt.value && others.includes(opt.value)) {
                                                opt.disabled = true; opt.style.color = '#ccc';
                                            } else {
                                                opt.disabled = false; opt.style.color = '';
                                            }
                                        });
                                    });
                                }
                                document.querySelectorAll('.sq-select').forEach(s => s.addEventListener('change', filterQuestions));
                                </script>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        function showSection(sectionName) {
            // Hide all sections
            document.querySelectorAll('.profile-section').forEach(section => {
                section.style.display = 'none';
            });
            
            // Remove active state from all buttons
            document.querySelectorAll('.section-btn').forEach(btn => {
                btn.style.background = 'transparent';
                btn.style.color = '#64748b';
            });
            
            // Show selected section
            document.getElementById('section-' + sectionName).style.display = 'block';
            
            // Set active state to clicked button
            const activeBtn = document.getElementById('btn-' + sectionName);
            activeBtn.style.background = '#eff6ff';
            activeBtn.style.color = '#0096d6';
        }

        // Auto-open section from URL param (e.g. ?section=secqa)
        document.addEventListener('DOMContentLoaded', function() {
            const params = new URLSearchParams(window.location.search);
            const section = params.get('section');
            if (section && document.getElementById('section-' + section)) {
                showSection(section);
            }
        });
    </script>
</body>
</html>
