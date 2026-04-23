<?php
require_once __DIR__ . '/../config/functions.php';
require_login();
require_role(['it', 'admin']);
$user = current_user();
$pdo = get_pdo();

$it_id = $user['id'];
$msg = $_GET['msg'] ?? '';

// Fetch IT Stats
$stats_sql = "SELECT
                COUNT(*) as total,
                SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved,
                SUM(CASE WHEN status = 'open' THEN 1 ELSE 0 END) as open,
                SUM(CASE WHEN status = 'hold' THEN 1 ELSE 0 END) as hold
              FROM tickets WHERE assigned_to = ?";
$stmt = $pdo->prepare($stats_sql);
$stmt->execute([$it_id]);
$stats = $stmt->fetch();

// Fetch security questions list
$sq_list = $pdo->query("SELECT id, question_text AS question FROM security_questions WHERE is_active=1 ORDER BY id ASC")->fetchAll();

// Check if user already has security answers
$sq_answers_count = $pdo->prepare("SELECT COUNT(*) FROM user_security_answers WHERE user_id=?");
$sq_answers_count->execute([$it_id]);
$sq_setup_done = $sq_answers_count->fetchColumn() >= 3;

// Fetch password for verification during changes
$user_row_stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
$user_row_stmt->execute([$it_id]);
$user_row = $user_row_stmt->fetch();

$profile_error = '';
$profile_success = '';
$sq_error = '';
$sq_success = '';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $new_name = trim($_POST['name'] ?? '');
    $new_email = trim($_POST['email'] ?? '');

    if ($new_name === '') {
        $profile_error = 'Name cannot be empty.';
    } elseif (!in_array($user['role'], ['admin', 'superadmin']) && $new_email !== $user['email']) {
        $profile_error = 'Only Admin and Super Admin can change the email address.';
    } elseif (in_array($user['role'], ['admin', 'superadmin'])) {
        if ($new_email === '') {
            $profile_error = 'Email cannot be empty.';
        } elseif (!filter_var($new_email, FILTER_VALIDATE_EMAIL)) {
            $profile_error = 'Invalid email format.';
        } else {
            $exists = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $exists->execute([$new_email, $user['id']]);
            if ($exists->fetch()) {
                $profile_error = 'Email is already used by another account.';
            }
        }
    }

    if ($profile_error === '') {
        $updateFields = ['name'];
        $updateValues = [$new_name];

        if (in_array($user['role'], ['admin', 'superadmin'])) {
            $updateFields[] = 'email';
            $updateValues[] = $new_email;
            $user['email'] = $new_email;
        }

        $updateValues[] = $it_id;
        $sql = 'UPDATE users SET ' . implode(' = ?, ', $updateFields) . ' = ? WHERE id = ?';
        $pdo->prepare($sql)->execute($updateValues);

        $user['name'] = $new_name;
        header('Location: it_profile.php?msg=profile_updated');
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
            foreach ($answers as $ans) { if (trim($ans) === '') { $all_answered = false; break; } }
            if (!$all_answered) {
                $sq_error = "Please provide an answer for each question.";
            } else {
                try {
                    for ($i = 0; $i < 3; $i++) {
                        $hash = password_hash(strtolower(trim($answers[$i])), PASSWORD_DEFAULT);
                        $ins = $pdo->prepare("INSERT INTO user_security_answers (user_id, question_id, answer_hash) VALUES (?,?,?) ON DUPLICATE KEY UPDATE answer_hash=VALUES(answer_hash)");
                        $ins->execute([$it_id, $q_ids[$i], $hash]);
                    }
                    $sq_setup_done = true;
                    $sq_success = "Security questions saved successfully!";
                } catch (Exception $e) {
                    $sq_error = "Error: " . $e->getMessage();
                }
            }
        }
    }
}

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
        $update->execute([$hashed, $it_id]);
        header("Location: it_profile.php?msg=updated");
        exit;
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IT Profile - Healthway</title>
    <link rel="stylesheet" href="../public/styles.css">
</head>
<body class="dashboard-body">
    <?php include 'header.php'; ?>
    <div class="dashboard-layout">
        <?php include 'it_sidebar.php'; ?>
        
        <main class="main-content">
            <header class="content-header">
                <h1 class="content-title">My Profile</h1>
            </header>

            <?php if ($msg == 'updated'): ?>
                <div style="background: #ecfdf5; color: #059669; padding: 12px; border-radius: 8px; margin-bottom: 20px; font-size: 14px; font-weight: 600;">
                    Password updated successfully.
                </div>
            <?php endif; ?>

            <div style="display: grid; grid-template-columns: 250px 1fr; gap: 20px;">
                <!-- Configuration Sections Menu -->
                <div class="card" style="height: fit-content;">
                    <h3 style="font-size: 12px; color: #64748b; font-weight: 700; text-transform: uppercase; margin-bottom: 20px; letter-spacing: 0.5px;">Configuration Sections</h3>
                    <div style="display: flex; flex-direction: column; gap: 8px;">
                        <button onclick="showSection('account')" class="section-btn active" id="btn-account" style="padding: 12px 15px; border: none; background: #eff6ff; color: #0096d6; border-radius: 8px; text-align: left; font-size: 14px; font-weight: 600; cursor: pointer; display: flex; align-items: center; gap: 10px; transition: all 0.2s;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                            Account Info
                        </button>
                        <button onclick="showSection('performance')" class="section-btn" id="btn-performance" style="padding: 12px 15px; border: none; background: transparent; color: #64748b; border-radius: 8px; text-align: left; font-size: 14px; font-weight: 600; cursor: pointer; display: flex; align-items: center; gap: 10px; transition: all 0.2s;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="2" x2="12" y2="22"></line><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path></svg>
                            Performance
                        </button>
                        <button onclick="showSection('security')" class="section-btn" id="btn-security" style="padding: 12px 15px; border: none; background: transparent; color: #64748b; border-radius: 8px; text-align: left; font-size: 14px; font-weight: 600; cursor: pointer; display: flex; align-items: center; gap: 10px; transition: all 0.2s;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
                            Security
                        </button>
                        <button onclick="showSection('secqa')" class="section-btn" id="btn-secqa" style="padding: 12px 15px; border: none; background: transparent; color: #64748b; border-radius: 8px; text-align: left; font-size: 14px; font-weight: 600; cursor: pointer; display: flex; align-items: center; gap: 10px; transition: all 0.2s;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"></path><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>
                            Security Q&A
                        </button>
                    </div>
                </div>

                <!-- Sections Content -->
                <div>
                    <!-- Account Information Section -->
                    <div id="section-account" class="profile-section" style="display: block;">
                        <div class="card">
                            <h2 style="font-size: 16px; margin-bottom: 20px;">Account Information</h2>

                            <?php if ($profile_error): ?>
                                <div style="background:#fef2f2; color:#991b1b; padding:14px; border-radius:8px; margin-bottom:15px; font-size:14px; font-weight:600;">⚠ <?= htmlspecialchars($profile_error) ?></div>
                            <?php elseif ($msg === 'profile_updated'): ?>
                                <div style="background:#ecfdf5; color:#166534; padding:14px; border-radius:8px; margin-bottom:15px; font-size:14px; font-weight:600;">✅ Profile updated successfully.</div>
                            <?php endif; ?>

                            <form method="POST">
                                <div style="margin-bottom: 15px;">
                                    <label style="font-size: 11px; color: #64748b; font-weight: 700; text-transform: uppercase;">Name</label>
                                    <input type="text" name="name" value="<?= htmlspecialchars($user['name']) ?>" style="width:100%; padding:10px; border:1px solid #d1d5db; border-radius:8px;" required>
                                </div>
                                <div style="margin-bottom: 15px;">
                                    <label style="font-size: 11px; color: #64748b; font-weight: 700; text-transform: uppercase;">Email</label>
                                    <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" style="width:100%; padding:10px; border:1px solid #d1d5db; border-radius:8px;" <?= in_array($user['role'], ['admin', 'superadmin']) ? '' : 'readonly' ?> required>
                                    <?php if (!in_array($user['role'], ['admin', 'superadmin'])): ?>
                                        <small style="color:#64748b; font-size:12px;">Only Admin/Super Admin can change email.</small>
                                    <?php endif; ?>
                                </div>
                                <div style="margin-bottom: 15px;">
                                    <label style="font-size: 11px; color: #64748b; font-weight: 700; text-transform: uppercase;">Role</label>
                                    <div style="font-size: 16px; font-weight: 600; color: var(--theme-accent);"><?= htmlspecialchars(strtoupper($user['role'])) ?></div>
                                </div>

                                <button type="submit" name="update_profile" class="btn-primary" style="margin-top: 8px;">UPDATE PROFILE</button>
                            </form>
                        </div>
                    </div>

                    <!-- Performance Overview Section -->
                    <div id="section-performance" class="profile-section" style="display: none;">
                        <div class="card">
                            <h2 style="font-size: 16px; margin-bottom: 20px;">Performance Overview</h2>
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                                <div style="background: #f8fafc; padding: 15px; border-radius: 8px; text-align: center;">
                                    <div style="font-size: 24px; font-weight: 800; color: #1e293b;"><?= $stats['total'] ?: 0 ?></div>
                                    <div style="font-size: 11px; color: #64748b; font-weight: 700;">TOTAL TICKETS</div>
                                </div>
                                <div style="background: #f0fdf4; padding: 15px; border-radius: 8px; text-align: center; border-bottom: 3px solid #00A99D;">
                                    <div style="font-size: 24px; font-weight: 800; color: #00A99D;"><?= $stats['resolved'] ?: 0 ?></div>
                                    <div style="font-size: 11px; color: #00A99D; font-weight: 700;">RESOLVED</div>
                                </div>
                                <div style="background: #eff6ff; padding: 15px; border-radius: 8px; text-align: center; border-bottom: 3px solid #3b82f6;">
                                    <div style="font-size: 24px; font-weight: 800; color: #3b82f6;"><?= $stats['open'] ?: 0 ?></div>
                                    <div style="font-size: 11px; color: #3b82f6; font-weight: 700;">OPEN</div>
                                </div>
                                <div style="background: #fff7ed; padding: 15px; border-radius: 8px; text-align: center; border-bottom: 3px solid #F58220;">
                                    <div style="font-size: 24px; font-weight: 800; color: #F58220;"><?= $stats['hold'] ?: 0 ?></div>
                                    <div style="font-size: 11px; color: #F58220; font-weight: 700;">ON HOLD</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Security Section -->
                    <div id="section-security" class="profile-section" style="display: none;">
                        <div class="card">
                            <h2 style="font-size: 16px; margin-bottom: 20px;">Security</h2>
                            <form method="POST">
                                <div class="form-group" style="margin-bottom: 10px;">
                                    <label>Current Password</label>
                                    <input type="password" name="current_password" class="form-control" placeholder="Current password" required>
                                </div>
                                <div class="form-group" style="margin-bottom: 10px;">
                                    <label>New Password</label>
                                    <input type="password" name="new_password" class="form-control" placeholder="Enter new password (min 6 chars)" required>
                                </div>
                                <div class="form-group" style="margin-bottom: 10px;">
                                    <label>Confirm New Password</label>
                                    <input type="password" name="confirm_password" class="form-control" placeholder="Re-enter new password" required>
                                </div>
                                <button type="submit" name="change_password" class="btn-primary" style="margin-top: 10px;">UPDATE PASSWORD</button>
                            </form>
                            <?php if (isset($error) && $error !== ''): ?>
                                <div style="color: #ef4444; margin-top: 10px; font-size: 14px;"><?= htmlspecialchars($error) ?></div>
                            <?php endif; ?>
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
                                    ⚠ <strong>Setup Required</strong><br>Please select 3 security questions and answer them.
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
                                    <button type="submit" name="save_security_qa" class="btn-primary" style="width:auto; padding:12px 30px; letter-spacing:1px;">SAVE SECURITY QUESTIONS</button>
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
