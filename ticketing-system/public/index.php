<?php
require_once __DIR__ . '/../config/functions.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST'){
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $pdo = get_pdo();
    $stmt = $pdo->prepare('SELECT id, password, role, name FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $u = $stmt->fetch();
    if ($u && password_verify($password, $u['password'])){
        $_SESSION['user_id'] = $u['id'];
        $_SESSION['role'] = $u['role'];
        redirect_to_dashboard();
    } else {
        $err = 'Invalid credentials';
    }
}
?>
<!doctype html>
<html class="auth-html">
<head>
  <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login - IT Ticketing</title>
  <?php if ($favicon = get_favicon_url()): ?>
    <link rel="icon" href="<?= htmlspecialchars($favicon) ?>" type="image/png">
  <?php endif; ?>
  <link rel="stylesheet" href="styles.css">
  </head>
<body class="login-bg auth-bg">
  <div class="login-wrapper">
    <div class="login-card">
      <div class="logo-wrap">
        <?php
            $logoUrl = get_logo_url();
            if ($logoUrl) {
                echo '<img src="' . htmlspecialchars($logoUrl) . '" alt="Logo" class="login-logo">';
            } else {
                echo '<h2 class="login-logo" style="margin-bottom:20px;">Healthway</h2>';
            }
        ?>
      </div>
      <h1 class="login-title">Login</h1>
      <p class="login-sub">Please enter your credentials to access your account</p>
      <?php if(!empty($err)) echo '<p class="error">'.htmlspecialchars($err).'</p>'; ?>
      <form method="post" class="login-form">
        <label class="field-label">USERNAME</label>
        <input type="email" name="email" placeholder="Enter your username" required>

        <label class="field-label">PASSWORD</label>
        <div class="password-wrap">
          <input type="password" name="password" placeholder="Enter your password" required>
          <button type="button" class="eye" aria-label="Toggle password">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-eye"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
          </button>
        </div>

        <div style="text-align:right; margin-bottom:10px; margin-top:-5px;">
          <a href="forgot_password.php" style="font-size:13px; color:#0096d6; text-decoration:none; font-weight:600;">Forgot Password?</a>
        </div>
        <button type="submit" class="btn-primary">
          <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-log-in"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path><polyline points="10 17 15 12 10 7"></polyline><line x1="15" y1="12" x2="3" y2="12"></line></svg>
          Sign In
        </button>
      </form>
    </div>
  </div>
  <script>
    document.querySelectorAll('.eye').forEach(function(btn){
      btn.addEventListener('click', function(){
        var input = this.parentNode.querySelector('input');
        if (input.type === 'password') { 
          input.type = 'text'; 
          this.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-eye-off"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.06M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>';
        } else { 
          input.type = 'password'; 
          this.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-eye"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>';
        }
      });
    });
  </script>
</body>
</html>
