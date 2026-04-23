<?php
require_once __DIR__ . '/../config/functions.php';
require_login();
$user = current_user();
$pdo = get_pdo();

// Build query based on role
if ($user['role'] === 'admin'){
    $stmt = $pdo->query('SELECT t.*, u.name AS owner_name, a.name AS assignee_name FROM tickets t JOIN users u ON t.user_id = u.id LEFT JOIN users a ON t.assigned_to = a.id ORDER BY t.created_at DESC');
    $tickets = $stmt->fetchAll();
} elseif ($user['role'] === 'it'){
    $stmt = $pdo->prepare('SELECT t.*, u.name AS owner_name, a.name AS assignee_name FROM tickets t JOIN users u ON t.user_id = u.id LEFT JOIN users a ON t.assigned_to = a.id WHERE t.assigned_to = ? OR t.status = "open" ORDER BY t.created_at DESC');
    $stmt->execute([$user['id']]);
    $tickets = $stmt->fetchAll();
} else {
    $stmt = $pdo->prepare('SELECT t.*, u.name AS owner_name, a.name AS assignee_name FROM tickets t JOIN users u ON t.user_id = u.id LEFT JOIN users a ON t.assigned_to = a.id WHERE t.user_id = ? ORDER BY t.created_at DESC');
    $stmt->execute([$user['id']]);
    $tickets = $stmt->fetchAll();
}
?>
<!doctype html>
<html>
<head><meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Tickets</title><link rel="stylesheet" href="styles.css"></head>
<body>
<div class="container">
  <h2>Tickets</h2>
  <p><a href="<?=( $user['role']==='user' ? 'dashboard_user.php' : ($user['role']==='it' ? 'dashboard_it.php' : 'dashboard_admin.php') )?>">Dashboard</a> | <a href="create_ticket.php">Create Ticket</a> | <a href="logout.php">Logout</a></p>
  <table>
    <tr><th>ID</th><th>Title</th><th>Owner</th><th>Assignee</th><th>Status</th><th>Created</th><th>Actions</th></tr>
    <?php foreach($tickets as $t): ?>
    <tr>
      <td><?=htmlspecialchars($t['id'])?></td>
      <td><?=htmlspecialchars($t['title'])?></td>
      <td><?=htmlspecialchars($t['owner_name'])?></td>
      <td><?=htmlspecialchars($t['assignee_name'] ?? '-')?></td>
      <td><?=htmlspecialchars($t['status'])?></td>
      <td><?=htmlspecialchars($t['created_at'])?></td>
      <td>
        <?php if($user['role'] === 'admin'): ?>
          <form style="display:inline" method="post" action="../controllers/ticket_action.php">
            <input type="hidden" name="action" value="assign">
            <input type="hidden" name="ticket_id" value="<?=$t['id']?>">
            <select name="assignee_id">
              <option value="">--assign to--</option>
              <?php
                $its = $pdo->query("SELECT id, name FROM users WHERE role='it'")->fetchAll();
                foreach($its as $it) echo '<option value="'.$it['id'].'">'.htmlspecialchars($it['name']).'</option>';
              ?>
            </select>
            <button type="submit">Assign</button>
          </form>
        <?php endif; ?>

        <?php if(in_array($user['role'], ['admin','it'])): ?>
          <form style="display:inline" method="post" action="../controllers/ticket_action.php">
            <input type="hidden" name="action" value="change_status">
            <input type="hidden" name="ticket_id" value="<?=$t['id']?>">
            <select name="status">
              <option value="open">open</option>
              <option value="in_progress">in_progress</option>
              <option value="resolved">resolved</option>
              <option value="closed">closed</option>
            </select>
            <button type="submit">Set</button>
          </form>
        <?php endif; ?>

      </td>
    </tr>
    <?php endforeach; ?>
  </table>
  </div>
</body>
</html>
