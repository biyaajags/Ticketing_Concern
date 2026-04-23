<?php
require_once __DIR__ . '/../config/functions.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST'){
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'user';
    if ($name && $email && $password){
        $pdo = get_pdo();
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)');
        try{
            $stmt->execute([$name, $email, $hash, $role]);
            header('Location: index.php');
            exit;
        }catch(PDOException $e){
            $err = 'Could not register: ' . $e->getMessage();
        }
    } else {
        $err = 'Please fill all fields';
    }
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Register - IT Ticketing</title>
  <?php if ($favicon = get_favicon_url()): ?>
    <link rel="icon" href="<?= htmlspecialchars($favicon) ?>" type="image/png">
  <?php endif; ?>
  <link rel="stylesheet" href="styles.css">
  </head>
<body>
<div class="container">
  <h2>Register</h2>
  <?php if(!empty($err)) echo '<p class="error">'.htmlspecialchars($err).'</p>'; ?>
  <form method="post">
    <label>Name</label>
    <input name="name" required>
    <label>Email</label>
    <input type="email" name="email" required>
    <label>Password</label>
    <input type="password" name="password" required>
    <label>Role</label>
    <select name="role">
      <option value="user">User</option>
      <option value="it">IT</option>
      <option value="admin">Admin</option>
    </select>
    <button type="submit">Register</button>
  </form>
  <p>Back to <a href="index.php">Login</a></p>
  </div>
</body>
</html>
