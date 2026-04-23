<?php
require_once __DIR__ . '/../config/functions.php';
require_login();
$user = current_user();
$pdo = get_pdo();

if ($_SERVER['REQUEST_METHOD'] === 'POST'){
    $title = trim($_POST['title'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $hw_type = $_POST['hardware_type'] ?? null;
    $sw_type = $_POST['software_type'] ?? null;

    if ($title && $desc){
        $stmt = $pdo->prepare('INSERT INTO tickets (title, description, user_id, hardware_type_id, software_type_id) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$title, $desc, $user['id'], $hw_type, $sw_type]);
        header('Location: view_tickets.php');
        exit;
    } else {
        $err = 'Please provide title and description';
    }
}

$hw_types = $pdo->query("SELECT * FROM hardware_types ORDER BY name ASC")->fetchAll();
$sw_types = $pdo->query("SELECT * FROM software_types ORDER BY name ASC")->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Ticket - IT Ticketing</title>
    <?php if ($favicon = get_favicon_url()): ?>
        <link rel="icon" href="<?= htmlspecialchars($favicon) ?>" type="image/png">
    <?php endif; ?>
    <link rel="stylesheet" href="styles.css">
    <style>
        .container { max-width: 600px; margin: 40px auto; padding: 20px; background: white; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; font-weight: 600; margin-bottom: 8px; color: #374151; }
        .form-group input, .form-group textarea, .form-group select { width: 100%; padding: 12px; border: 1px solid #d1d5db; border-radius: 6px; }
        .btn-submit { background: #0d9488; color: white; padding: 12px 24px; border: none; border-radius: 6px; font-weight: 600; cursor: pointer; }
    </style>
</head>
<body style="background: #f3f4f6; font-family: 'Segoe UI', sans-serif;">
<div class="container">
  <h2 style="margin-bottom: 24px; color: #111827;">Create New Ticket</h2>
  <?php if(!empty($err)) echo '<p class="error" style="color: #dc2626; margin-bottom: 16px;">'.htmlspecialchars($err).'</p>'; ?>
  
  <form method="post">
    <div class="form-group">
        <label>Title</label>
        <input name="title" required placeholder="Brief summary of the issue">
    </div>

    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
        <div class="form-group">
            <label>Hardware Type (Optional)</label>
            <select name="hardware_type">
                <option value="">None</option>
                <?php foreach ($hw_types as $hw): ?>
                    <option value="<?= $hw['id'] ?>"><?= htmlspecialchars($hw['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Software Type (Optional)</label>
            <select name="software_type">
                <option value="">None</option>
                <?php foreach ($sw_types as $sw): ?>
                    <option value="<?= $sw['id'] ?>"><?= htmlspecialchars($sw['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <div class="form-group">
        <label>Description</label>
        <textarea name="description" rows="6" required placeholder="Please provide details about the problem"></textarea>
    </div>

    <div style="display: flex; gap: 10px; align-items: center;">
        <button type="submit" class="btn-submit">Submit Ticket</button>
        <a href="view_tickets.php" style="color: #6b7280; text-decoration: none; font-size: 14px;">Cancel</a>
    </div>
  </form>
</div>
</body>
</html>
