<?php
require_once __DIR__ . '/../config/functions.php';

$pdo = get_pdo();

// Handle restart
if (isset($_GET['restart'])) {
    unset($_SESSION['fp_step'], $_SESSION['fp_user_id'], $_SESSION['fp_questions'], $_SESSION['fp_email']);
    header("Location: forgot_password.php"); exit;
}

$step = $_SESSION['fp_step'] ?? 1;
$fp_user_id = $_SESSION['fp_user_id'] ?? null;
$fp_questions = $_SESSION['fp_questions'] ?? [];

$error = '';
$success = '';

// Step 1: Enter email → find user, load questions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['find_user'])) {
    $email = trim($_POST['email'] ?? '');
    $stmt = $pdo->prepare("SELECT id, name FROM users WHERE email = ? AND is_active = 1");
    $stmt->execute([$email]);
    $found = $stmt->fetch();
    if (!$found) {
        $error = "No active account found with that email address.";
        $step = 1;
    } else {
        // Check if they have security questions set up
        $sqStmt = $pdo->prepare("SELECT usa.id, usa.question_id, usa.answer_hash, sq.question_text AS question FROM user_security_answers usa
            JOIN security_questions sq ON usa.question_id = sq.id WHERE usa.user_id = ?");
        $sqStmt->execute([$found['id']]);
        $answers = $sqStmt->fetchAll();
        if (count($answers) < 3) {
            $error = "This account does not have security questions set up. Please contact your administrator.";
            $step = 1;
        } else {
            // Randomly pick the 3 questions
            shuffle($answers);
            $questions_to_show = array_slice($answers, 0, 3);
            $_SESSION['fp_step'] = 2;
            $_SESSION['fp_user_id'] = $found['id'];
            $_SESSION['fp_questions'] = $questions_to_show;
            $_SESSION['fp_email'] = $email;
            header("Location: forgot_password.php");
            exit;
        }
    }
}

// Step 2: Verify answers
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['verify_answers'])) {
    if (!$fp_user_id || empty($fp_questions)) {
        $step = 1;
        unset($_SESSION['fp_step'], $_SESSION['fp_user_id'], $_SESSION['fp_questions']);
    } else {
        $all_correct = true;
        for ($i = 0; $i < 3; $i++) {
            $submitted = strtolower(trim($_POST['answer'][$i] ?? ''));
            $stored_hash = $fp_questions[$i]['answer_hash'];
            if (!password_verify($submitted, $stored_hash)) {
                $all_correct = false;
                break;
            }
        }
        if (!$all_correct) {
            $error = "One or more answers are incorrect. Please try again.";
            $step = 2;
        } else {
            $_SESSION['fp_step'] = 3;
            header("Location: forgot_password.php");
            exit;
        }
    }
}

// Step 3: Set new password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password'])) {
    if (!$fp_user_id || ($_SESSION['fp_step'] ?? 1) !== 3) {
        header("Location: forgot_password.php"); exit;
    }
    $new_pass = $_POST['new_password'] ?? '';
    $confirm_pass = $_POST['confirm_password'] ?? '';
    if (strlen($new_pass) < 6) {
        $error = "Password must be at least 6 characters.";
        $step = 3;
    } elseif ($new_pass !== $confirm_pass) {
        $error = "Passwords do not match.";
        $step = 3;
    } else {
        $hashed = password_hash($new_pass, PASSWORD_DEFAULT);
        $pdo->prepare("UPDATE users SET password=? WHERE id=?")->execute([$hashed, $fp_user_id]);
        // Clear session
        unset($_SESSION['fp_step'], $_SESSION['fp_user_id'], $_SESSION['fp_questions'], $_SESSION['fp_email']);
        $success = "Your password has been reset successfully. You can now login.";
        $step = 'done';
    }
}

$step = $_SESSION['fp_step'] ?? $step;
$fp_questions = $_SESSION['fp_questions'] ?? [];
?>
<!doctype html>
<html class="auth-html">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - IT Ticketing</title>
    <?php if ($favicon = get_favicon_url()): ?>
        <link rel="icon" href="<?= htmlspecialchars($favicon) ?>" type="image/png">
    <?php endif; ?>
    <link rel="stylesheet" href="styles.css">
    <style>
        .fp-card { max-width: 480px; width: 100%; }
        .fp-step-title { font-size: 20px; font-weight: 700; color: #1e293b; margin-bottom: 6px; }
        .fp-step-sub { font-size: 14px; color: #64748b; margin-bottom: 24px; }
        .form-group-fp { margin-bottom: 16px; }
        .form-group-fp label { display: block; font-size: 12px; font-weight: 700; text-transform: uppercase; color: #64748b; margin-bottom: 6px; letter-spacing: 0.5px; }
        .form-group-fp input { width: 100%; padding: 12px; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 14px; box-sizing: border-box; }
        .form-group-fp input:focus { border-color: #0096d6; outline: none; }
        .error-box { background: #fef2f2; color: #991b1b; padding: 12px 16px; border-radius: 8px; font-size: 14px; margin-bottom: 16px; border: 1px solid #fecaca; }
        .success-box { background: #f0fdf4; color: #166534; padding: 12px 16px; border-radius: 8px; font-size: 14px; margin-bottom: 16px; border: 1px solid #bbf7d0; }
        .question-box { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 16px; margin-bottom: 18px; }
        .question-text { font-size: 14px; font-weight: 600; color: #1e293b; margin-bottom: 10px; }
    </style>
</head>
<body class="login-bg auth-bg">
    <div class="login-wrapper">
        <div class="login-card fp-card">
            <?php
            $logoUrl = get_logo_url();
            if ($logoUrl) echo '<div class="logo-wrap"><img src="' . htmlspecialchars($logoUrl) . '" alt="Logo" class="login-logo"></div>';
            ?>

            <?php if ($step === 'done'): ?>
                <div class="fp-step-title">Password Reset</div>
                <div class="success-box"><?= htmlspecialchars($success) ?></div>
                <a href="index.php" class="btn-primary" style="display:block; text-align:center; text-decoration:none;">Back to Login</a>

            <?php elseif ($step == 1): ?>
                <div class="fp-step-title">Forgot Password</div>
                <div class="fp-step-sub">Enter your email address to begin the password reset process.</div>
                <?php if ($error): ?><div class="error-box"><?= htmlspecialchars($error) ?></div><?php endif; ?>
                <form method="POST">
                    <div class="form-group-fp">
                        <label>Email Address</label>
                        <input type="email" name="email" placeholder="Enter your email" required autofocus>
                    </div>
                    <button type="submit" name="find_user" class="btn-primary">CONTINUE</button>
                </form>
                <p style="text-align:center; margin-top:16px; font-size:14px;"><a href="index.php" style="color:#0096d6; text-decoration:none;">← Back to Login</a></p>

            <?php elseif ($step == 2): ?>
                <div class="fp-step-title">Security Verification</div>
                <div class="fp-step-sub">Answer the 3 security questions to verify your identity.</div>
                <?php if ($error): ?><div class="error-box"><?= htmlspecialchars($error) ?></div><?php endif; ?>
                <form method="POST">
                    <?php foreach ($fp_questions as $idx => $q): ?>
                    <div class="question-box">
                        <div class="question-text"><?= htmlspecialchars($q['question']) ?></div>
                        <input type="text" name="answer[]" placeholder="Your answer" required style="width:100%; padding:10px; border:1px solid #ddd; border-radius:6px; font-size:14px; box-sizing:border-box;">
                    </div>
                    <?php endforeach; ?>
                    <button type="submit" name="verify_answers" class="btn-primary">VERIFY ANSWERS</button>
                </form>
                <p style="text-align:center; margin-top:16px; font-size:14px;"><a href="forgot_password.php?restart=1" style="color:#0096d6; text-decoration:none;">← Start Over</a></p>

            <?php elseif ($step == 3): ?>
                <div class="fp-step-title">Set New Password</div>
                <div class="fp-step-sub">Identity verified. Please set a new password for your account.</div>
                <?php if ($error): ?><div class="error-box"><?= htmlspecialchars($error) ?></div><?php endif; ?>
                <form method="POST">
                    <div class="form-group-fp">
                        <label>New Password</label>
                        <input type="password" name="new_password" placeholder="Minimum 6 characters" required>
                    </div>
                    <div class="form-group-fp">
                        <label>Confirm Password</label>
                        <input type="password" name="confirm_password" placeholder="Repeat your new password" required>
                    </div>
                    <button type="submit" name="reset_password" class="btn-primary">RESET PASSWORD</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
