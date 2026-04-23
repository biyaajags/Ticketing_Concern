<?php
require_once __DIR__ . '/../config/functions.php';
require_login();
require_role(['it', 'admin']);
$user = current_user();
$pdo = get_pdo();

// Function to process comments with embedded images
function process_comment_with_images($comment) {
    // Replace [IMAGE: data-url] with actual img tags
    $comment = preg_replace('/\[IMAGE:\s*(data:image\/[^;]+;base64,[^\]]+)\]/', 
                           '<br><img src="$1" style="max-width: 100%; height: auto; border-radius: 8px; margin: 10px 0;" alt="Pasted image"><br>', 
                           $comment);
    return nl2br(htmlspecialchars($comment));
}

$ticket_id = $_GET['id'] ?? 0;
if (!$ticket_id) {
    header("Location: dashboard_it.php");
    exit;
}

// Fetch ticket
$stmt = $pdo->prepare("SELECT t.*, u.name as requester, u.email as requester_email, 
                              d.name as dept_name, p.name as priority_name, p.color_code,
                              c.name as category_name, c.type as category_type
                       FROM tickets t 
                       JOIN users u ON t.user_id = u.id 
                       LEFT JOIN departments d ON t.department_id = d.id 
                       LEFT JOIN priorities p ON t.priority_id = p.id 
                       LEFT JOIN categories c ON t.category_id = c.id
                       WHERE t.id = ?");
$stmt->execute([$ticket_id]);
$ticket = $stmt->fetch();

if (!$ticket) {
    die("Ticket not found.");
}

// Handle Status Update & Comment
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_status = $_POST['status'] ?? $ticket['status'];
    $comment = trim($_POST['comment'] ?? '');
    
    // Begin transaction
    $pdo->beginTransaction();
    try {
        // Handle file upload
        $attachment_path = null;
        if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = __DIR__ . '/../public/uploads/comments/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
            
            $file_ext = strtolower(pathinfo($_FILES['attachment']['name'], PATHINFO_EXTENSION));
            $allowed_exts = ['jpg', 'jpeg', 'png', 'gif'];
            
            if (in_array($file_ext, $allowed_exts)) {
                $new_filename = uniqid('comment_', true) . '.' . $file_ext;
                $target_path = $upload_dir . $new_filename;
                
                if (move_uploaded_file($_FILES['attachment']['tmp_name'], $target_path)) {
                    $attachment_path = 'uploads/comments/' . $new_filename;
                }
            }
        }

        // Track if status changed
        $status_changed = ($new_status !== $ticket['status']);

        // Update ticket status
        $update_stmt = $pdo->prepare("UPDATE tickets SET status = ?, updated_at = NOW() WHERE id = ?");
        $update_stmt->execute([$new_status, $ticket_id]);

        // Handle Resolved Details if status changed to 'resolved'
        if ($new_status === 'resolved' && $status_changed) {
            $action_taken = trim($_POST['resolved_action'] ?? '');
            
            // Handle resolution image upload
            $resolved_image_path = null;
            if (isset($_FILES['resolved_image']) && $_FILES['resolved_image']['error'] === UPLOAD_ERR_OK) {
                $upload_dir = __DIR__ . '/../public/uploads/resolved/';
                if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
                
                $file_ext = strtolower(pathinfo($_FILES['resolved_image']['name'], PATHINFO_EXTENSION));
                $allowed_exts = ['jpg', 'jpeg', 'png', 'gif'];
                
                if (in_array($file_ext, $allowed_exts)) {
                    $new_filename = uniqid('resolved_', true) . '.' . $file_ext;
                    $target_path = $upload_dir . $new_filename;
                    
                    if (move_uploaded_file($_FILES['resolved_image']['tmp_name'], $target_path)) {
                        $resolved_image_path = 'uploads/resolved/' . $new_filename;
                    }
                }
            }
            
            // Insert or update resolved details
            if (!empty($action_taken) || $resolved_image_path) {
                $resolved_check = $pdo->prepare("SELECT id FROM resolved_details WHERE ticket_id = ?");
                $resolved_check->execute([$ticket_id]);
                $existing = $resolved_check->fetch();
                
                if ($existing) {
                    // Update existing
                    $resolved_stmt = $pdo->prepare("UPDATE resolved_details SET action_taken = ?, image_path = ? WHERE ticket_id = ?");
                    $resolved_stmt->execute([$action_taken, $resolved_image_path, $ticket_id]);
                } else {
                    // Insert new
                    $resolved_stmt = $pdo->prepare("INSERT INTO resolved_details (ticket_id, action_taken, image_path, created_by) VALUES (?, ?, ?, ?)");
                    $resolved_stmt->execute([$ticket_id, $action_taken, $resolved_image_path, $user['id']]);
                }
            }
        }

        // Add comment if provided or if attachment exists
        if ($comment !== '' || $attachment_path) {
            $comment_stmt = $pdo->prepare("INSERT INTO ticket_comments (ticket_id, user_id, comment, attachment, created_at) VALUES (?, ?, ?, ?, NOW())");
            $comment_stmt->execute([$ticket_id, $user['id'], $comment, $attachment_path]);

            // Notify recipients: requester, assigned IT (if any), all admins/superadmins (exclude actor)
            $recipients = [];
            if (!empty($ticket['user_id'])) $recipients[] = $ticket['user_id'];
            if (!empty($ticket['assigned_to'])) $recipients[] = $ticket['assigned_to'];
            $admin_stmt = $pdo->prepare("SELECT id FROM users WHERE role IN ('admin', 'superadmin')");
            $admin_stmt->execute();
            $admins = $admin_stmt->fetchAll();
            foreach ($admins as $a) $recipients[] = $a['id'];

            $recipients = array_unique($recipients);
            foreach ($recipients as $rid){
                if ($rid == $user['id']) continue;
                $msg = $user['name'] . " updated Ticket #" . $ticket_id . ": " . substr($comment, 0, 120);
                // Determine correct URL based on recipient role
                $r_check = $pdo->prepare("SELECT role FROM users WHERE id = ?");
                $r_check->execute([$rid]);
                $r_data = $r_check->fetch();
                if ($r_data && $r_data['role'] === 'user') {
                    $notif_url = "user_ticket_detail.php?id=" . $ticket_id;
                } elseif ($r_data && in_array($r_data['role'], ['admin', 'superadmin'])) {
                    $notif_url = "admin_ticket_detail.php?id=" . $ticket_id;
                } else {
                    $notif_url = "it_ticket_detail.php?id=" . $ticket_id;
                }
                create_notification($rid, $user['id'], 'comment', $msg, $notif_url, $ticket_id);
            }
        }
        
        // Notify admins/superadmins if status changed (even without comment)
        if ($status_changed) {
            $admin_stmt = $pdo->prepare("SELECT id FROM users WHERE role IN ('admin', 'superadmin')");
            $admin_stmt->execute();
            $admins = $admin_stmt->fetchAll();
            
            foreach ($admins as $admin) {
                if ($admin['id'] != $user['id']) {
                    create_notification(
                        $admin['id'],
                        $user['id'],
                        'ticket_status_update',
                        "Ticket #" . $ticket_id . " status changed to " . ucfirst($new_status),
                        "admin_tickets.php",
                        $ticket_id
                    );
                }
            }
            
            // Also notify the ticket requester of status change
            if (!empty($ticket['user_id']) && $ticket['user_id'] != $user['id']) {
                create_notification(
                    $ticket['user_id'],
                    $user['id'],
                    'ticket_status_update',
                    "Your ticket status has been updated to " . ucfirst($new_status),
                    "user_ticket_detail.php?id=" . $ticket_id,
                    $ticket_id
                );
            }
        }

        $pdo->commit();
        header("Location: it_ticket_detail.php?id=" . $ticket_id . "&msg=updated");
        exit;
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = "Update failed: " . $e->getMessage();
    }
}

// Fetch comments
$comments_stmt = $pdo->prepare("SELECT tc.*, u.name as user_name, u.role as user_role 
                                FROM ticket_comments tc 
                                JOIN users u ON tc.user_id = u.id 
                                WHERE tc.ticket_id = ? 
                                ORDER BY tc.created_at ASC");
$comments_stmt->execute([$ticket_id]);
$comments = $comments_stmt->fetchAll();

// Fetch resolved details if ticket is resolved
$resolved_details = null;
if ($ticket['status'] === 'resolved') {
    $resolved_stmt = $pdo->prepare("SELECT * FROM resolved_details WHERE ticket_id = ?");
    $resolved_stmt->execute([$ticket_id]);
    $resolved_details = $resolved_stmt->fetch();
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ticket Details #<?= $ticket['id'] ?> - Healthway</title>
    <link rel="stylesheet" href="../public/styles.css">
    <style>
        .detail-grid { display: grid; grid-template-columns: 1fr 300px; gap: 20px; }
        .info-item { margin-bottom: 15px; }
        .info-label { font-size: 11px; color: #64748b; font-weight: 700; text-transform: uppercase; margin-bottom: 4px; }
        .info-value { font-size: 14px; color: #1e293b; font-weight: 600; }
        
        .status-form { background: #fff; padding: 20px; border-radius: 12px; border: 1px solid #e2e8f0; }
    </style>
</head>
<body class="dashboard-body">
    <?php include 'header.php'; ?>
    <div class="dashboard-layout">
        <?php include 'it_sidebar.php'; ?>
        
        <main class="main-content">
            <header class="content-header">
                <div>
                    <h1 class="content-title">Ticket #<?= $ticket['id'] ?>: <?= htmlspecialchars($ticket['category_name'] ?: 'No Category') ?></h1>
                    <div style="font-size: 13px; color: #64748b; margin-top: 4px;">Created on <?= date('F d, Y \a\t H:i', strtotime($ticket['created_at'])) ?></div>
                    <div style="font-size: 12px; color: #475569; margin-top: 2px;">Category type: <?= htmlspecialchars($ticket['category_type'] ?? '') ?></div>
                </div>
                <a href="it_tickets.php" class="btn-secondary" style="width: auto; text-decoration: none;">BACK TO LIST</a>
            </header>

            <?php if (isset($_GET['msg']) && $_GET['msg'] == 'updated'): ?>
                <div style="background: #ecfdf5; color: #059669; padding: 12px; border-radius: 8px; margin-bottom: 20px; font-size: 14px; font-weight: 600;">
                    Ticket has been updated successfully.
                </div>
            <?php endif; ?>

            <div class="detail-grid">
                <div>
                    <!-- Concern Detail -->
                    <div class="card" style="margin-bottom: 20px;">
                        <h2 style="font-size: 16px; margin-bottom: 15px; border-bottom: 1px solid #f1f5f9; padding-bottom: 10px;">CONCERN DESCRIPTION</h2>
                        <div style="padding: 10px; background: #fdfdfd; border-radius: 8px; white-space: pre-wrap; line-height: 1.6; font-size: 15px;">
                            <?= htmlspecialchars($ticket['description']) ?>
                        </div>
                    </div>

                    <!-- Comment Section -->
                    <div class="card">
                        <h2 style="font-size: 16px; margin-bottom: 20px;">CONVERSATION HISTORY</h2>
                        <div class="chat-container">
                            <?php foreach ($comments as $c): 
                                $is_mine = ($c['user_id'] == $user['id']);
                                $side = $is_mine ? 'right' : 'left';
                                $initials = strtoupper(substr($c['user_name'], 0, 1) . (strpos($c['user_name'], ' ') !== false ? substr(explode(' ', $c['user_name'])[1], 0, 1) : ''));
                            ?>
                                <div class="chat-message <?= $side ?>">
                                    <?php if (!$is_mine): ?>
                                        <div class="chat-avatar <?= strtolower($c['user_role']) ?>" title="<?= htmlspecialchars($c['user_name']) ?>"><?= $initials ?></div>
                                    <?php endif; ?>
                                    
                                    <div style="display: flex; flex-direction: column; max-width: 80%;">
                                        <?php if (!$is_mine): ?>
                                            <div class="chat-info"><?= htmlspecialchars($c['user_name']) ?> <small>(<?= strtoupper($c['user_role']) ?>)</small></div>
                                        <?php endif; ?>
                                        <div class="chat-bubble">
                                            <?= process_comment_with_images($c['comment']) ?>

                                            <?php if (!empty($c['attachment'])): ?>
                                                <div class="chat-attachment">
                                                    <a href="../public/<?= htmlspecialchars($c['attachment']) ?>" target="_blank">
                                                        <img src="../public/<?= htmlspecialchars($c['attachment']) ?>" alt="Attachment">
                                                    </a>
                                                </div>
                                            <?php endif; ?>

                                            <div class="chat-time"><?= date('M d, H:i', strtotime($c['created_at'])) ?></div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; if(empty($comments)): ?>
                                <p style="text-align: center; color: #94a3b8; font-style: italic;">No conversation yet.</p>
                            <?php endif; ?>
                        </div>

                        <hr style="margin: 30px 0; border: 0; border-top: 1px solid #f1f5f9;">

                        <?php if ($ticket['status'] === 'pending' && empty($ticket['assigned_to'])): ?>
                            <div style="background: #fdfdfd; padding: 30px; border-radius: 12px; border: 2px dashed #e2e8f0; text-align: center; margin-top: 30px;">
                                <h3 style="font-size: 16px; color: #1e293b; margin-bottom: 10px;">Ticket Unassigned</h3>
                                <p style="color: #64748b; font-size: 14px; margin-bottom: 20px;">This ticket is currently pending. Accept it to start working on a resolution.</p>
                                <form method="POST" action="../controllers/ticket_action.php">
                                    <input type="hidden" name="action" value="assign">
                                    <input type="hidden" name="ticket_id" value="<?= $ticket['id'] ?>">
                                    <input type="hidden" name="assignee_id" value="<?= $user['id'] ?>">
                                    <button type="submit" class="btn-primary" style="background: #10b981; margin: 0 auto; width: auto; padding: 12px 30px; font-size: 14px; box-shadow: 0 4px 6px -1px rgba(16, 185, 129, 0.4);">
                                        ACCEPT TICKET
                                    </button>
                                </form>
                            </div>
                        <?php else: ?>
                            <form method="POST" class="status-form" enctype="multipart/form-data">
                                <h3 style="font-size: 14px; margin-bottom: 15px;">ADD UPDATE / REPLY</h3>
                                
                                <div class="form-group" style="margin-bottom: 15px;">
                                    <label class="info-label">Update Status</label>
                                    <select name="status" id="status-select" class="form-control" style="padding: 8px;" onchange="toggleResolvedFields()">
                                        <option value="open" <?= $ticket['status'] == 'open' ? 'selected' : '' ?>>Open</option>
                                        <option value="hold" <?= $ticket['status'] == 'hold' ? 'selected' : '' ?>>On Hold</option>
                                        <option value="resolved" <?= $ticket['status'] == 'resolved' ? 'selected' : '' ?>>Resolved</option>
                                    </select>
                                </div>

                                <!-- Resolved Fields - Hidden by default -->
                                <div id="resolved-fields" style="display: <?= $ticket['status'] === 'resolved' ? 'block' : 'none' ?>; background: #f0f7ff; padding: 15px; border-radius: 8px; border-left: 4px solid #0096d6; margin-bottom: 15px;">
                                    <div class="form-group" style="margin-bottom: 15px;">
                                        <label class="info-label">Action Taken</label>
                                        <textarea name="resolved_action" class="form-control" rows="3" placeholder="Describe what actions were taken to resolve the issue..."></textarea>
                                    </div>

                                    <div class="form-group" style="margin-bottom: 0;">
                                        <label class="info-label">Evidence Image / Documentation</label>
                                        <div class="file-input-wrapper">
                                            <input type="file" name="resolved_image" id="resolved_image" accept="image/*" style="display: none;" onchange="updateResolvedFileName(this)">
                                            <label for="resolved_image" class="file-input-label">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect><circle cx="8.5" cy="8.5" r="1.5"></circle><polyline points="21 15 16 10 5 21"></polyline></svg>
                                                &nbsp;Choose Image
                                            </label>
                                            <span id="resolved-file-name" style="font-size: 12px; color: #64748b;">No file chosen</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group" style="margin-bottom: 15px;">
                                    <label class="info-label">Comment / Notes</label>
                                    <textarea name="comment" id="comment-textarea" class="form-control" rows="4" placeholder="Type your progress update or reply here... You can also paste images/screenshots directly."></textarea>
                                </div>

                                <div class="form-group" style="margin-bottom: 20px;">
                                    <label class="info-label">Attach Image / Screenshot</label>
                                    <div class="file-input-wrapper">
                                        <input type="file" name="attachment" id="attachment" accept="image/*" style="display: none;" onchange="updateFileName(this)">
                                        <label for="attachment" class="file-input-label">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect><circle cx="8.5" cy="8.5" r="1.5"></circle><polyline points="21 15 16 10 5 21"></polyline></svg>
                                            &nbsp;Choose Image
                                        </label>
                                        <span id="file-name" style="font-size: 12px; color: #64748b;">No file chosen</span>
                                    </div>
                                    <div id="image-preview-container" style="display: none; margin-top: 10px;">
                                        <img id="image-preview" src="" style="max-width: 200px; max-height: 200px; border-radius: 8px; border: 1px solid #e2e8f0; display: block; margin-bottom: 5px;">
                                        <button type="button" onclick="clearAttachment()" style="background: none; border: none; color: #ef4444; font-size: 12px; font-weight: 600; cursor: pointer; padding: 0;">Remove Image</button>
                                    </div>
                                </div>

                                <button type="submit" class="btn-primary" style="margin: 0;">SUBMIT UPDATE</button>
                            </form>
                        <?php endif; ?>

                        <script>
                        function updateFileName(input) {
                            const file = input.files[0];
                            const fileNameDisplay = document.getElementById('file-name');
                            const previewContainer = document.getElementById('image-preview-container');
                            const previewImg = document.getElementById('image-preview');

                            if (file) {
                                fileNameDisplay.textContent = file.name;
                                if (file.type.startsWith('image/')) {
                                    const reader = new FileReader();
                                    reader.onload = function(e) {
                                        previewImg.src = e.target.result;
                                        previewContainer.style.display = 'block';
                                    }
                                    reader.readAsDataURL(file);
                                } else {
                                    previewContainer.style.display = 'none';
                                }
                            } else {
                                fileNameDisplay.textContent = 'No file chosen';
                                previewContainer.style.display = 'none';
                                previewImg.src = '';
                            }
                        }

                        function clearAttachment() {
                            const fileInput = document.getElementById('attachment');
                            fileInput.value = ''; // clears the input
                            updateFileName(fileInput);
                        }

                        function updateResolvedFileName(input) {
                            const fileName = input.files[0] ? input.files[0].name : 'No file chosen';
                            document.getElementById('resolved-file-name').textContent = fileName;
                        }

                        function toggleResolvedFields() {
                            const statusSelect = document.getElementById('status-select');
                            const resolvedFields = document.getElementById('resolved-fields');
                            if (statusSelect.value === 'resolved') {
                                resolvedFields.style.display = 'block';
                            } else {
                                resolvedFields.style.display = 'none';
                            }
                        }

                        // Handle image paste in comment textarea
                        document.getElementById('comment-textarea').addEventListener('paste', function(e) {
                            const items = e.clipboardData.items;
                            for (let i = 0; i < items.length; i++) {
                                if (items[i].type.indexOf('image') !== -1) {
                                    e.preventDefault(); // Stop base64 string from pasting
                                    const file = items[i].getAsFile();
                                    
                                    // Create a FileList-like object using DataTransfer
                                    const dt = new DataTransfer();
                                    const timestamp = new Date().getTime();
                                    const newFile = new File([file], 'pasted_screenshot_' + timestamp + '.png', {type: file.type});
                                    
                                    dt.items.add(newFile);
                                    
                                    const fileInput = document.getElementById('attachment');
                                    fileInput.files = dt.files;
                                    updateFileName(fileInput);
                                    
                                    break;
                                }
                            }
                        });
                        </script>
                    </div>
                </div>

                <aside>
                    <div class="card">
                        <h2 style="font-size: 14px; margin-bottom: 15px; border-bottom: 1px solid #f1f5f9; padding-bottom: 10px;">TICKET INFO</h2>
                        
                        <div class="info-item">
                            <div class="info-label">Current Status</div>
                            <span class="status-badge status-<?= $ticket['status'] ?>"><?= strtoupper(str_replace('_', ' ', $ticket['status'])) ?></span>
                        </div>

                        <div class="info-item">
                            <div class="info-label">Priority</div>
                            <?php if ($ticket['priority_name']): ?>
                            <span class="priority-badge" style="background: <?= $ticket['color_code'] ?>20; color: <?= $ticket['color_code'] ?>; border-color: <?= $ticket['color_code'] ?>;">
                                <?= htmlspecialchars($ticket['priority_name']) ?>
                            </span>
                            <?php else: ?>
                            <span style="font-size:13px; color:#94a3b8; font-style:italic;">Pending Admin Review</span>
                            <?php endif; ?>
                        </div>

                        <div class="info-item">
                            <div class="info-label">Requester</div>
                            <div class="info-value"><?= htmlspecialchars($ticket['requester']) ?></div>
                            <div style="font-size: 11px; color: #64748b;"><?= htmlspecialchars($ticket['requester_email']) ?></div>
                        </div>

                        <div class="info-item">
                            <div class="info-label">Department</div>
                            <div class="info-value"><?= htmlspecialchars($ticket['dept_name'] ?: 'Not Assigned') ?></div>
                        </div>

                        <div class="info-item">
                            <div class="info-label">Category</div>
                            <div class="info-value"><?= htmlspecialchars($ticket['category_name'] ?: 'General') ?></div>
                            <div style="font-size: 11px; color: #64748b; text-transform: uppercase;"><?= htmlspecialchars($ticket['category_type'] ?: '') ?></div>
                        </div>

                        <hr style="margin: 20px 0; border: 0; border-top: 1px solid #f1f5f9;">

                        <?php if ($ticket['status'] === 'resolved' && $resolved_details): ?>
                        <div class="info-item">
                            <button type="button" class="btn-primary" onclick="openResolvedDetailsModal()" style="width: 100%; text-align: center; margin-bottom: 10px; background: #059669;">VIEW RESOLUTION DETAILS</button>
                        </div>
                        <?php endif; ?>

                        <div class="info-item">
                            <button type="button" class="btn-primary" onclick="openTransferModal()" style="width: 100%; text-align: center; margin-bottom: 10px;">TRANSFER</button>
                        </div>
                    </div>
                </aside>
            </div>
        </main>
    </div>

    <!-- Transfer Modal -->
    <div id="transferModal" class="modal" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.4);">
        <div class="modal-content" style="background-color: #fefafb; margin: 5% auto; padding: 30px; border-radius: 12px; width: 90%; max-width: 500px; box-shadow: 0 10px 40px rgba(0,0,0,0.2);">
            <span class="close" onclick="closeTransferModal()" style="color: #aaa; float: right; font-size: 28px; font-weight: bold; cursor: pointer;">&times;</span>
            
            <h2 style="margin-bottom: 20px; color: #1e293b;">Transfer Ticket to Another IT</h2>
            
            <form method="POST" action="../controllers/ticket_transfer.php">
                <input type="hidden" name="action" value="request_transfer">
                <input type="hidden" name="ticket_id" value="<?= $ticket['id'] ?>">
                
                <div class="form-group" style="margin-bottom: 20px;">
                    <label class="info-label">Select IT Member to Transfer To</label>
                    <select name="transfer_to_id" id="transfer_to_id" class="form-control" required style="padding: 10px;">
                        <option value="">-- Choose an IT member --</option>
                        <?php 
                        // Get all IT members to allow cross-department transferring
                        $it_list_sql = "SELECT id, name, department_id FROM users WHERE role = 'it' AND id != ? ORDER BY name ASC";
                        $it_list_params = [$user['id']];
                        $it_stmt = $pdo->prepare($it_list_sql);
                        $it_stmt->execute($it_list_params);
                        $it_members = $it_stmt->fetchAll();
                        foreach ($it_members as $it_member): 
                        ?>
                            <option value="<?= $it_member['id'] ?>"><?= htmlspecialchars($it_member['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group" style="margin-bottom: 20px;">
                    <label class="info-label">Optional Message (to the receiving IT)</label>
                    <textarea name="transfer_message" class="form-control" rows="4" placeholder="Add any notes about this ticket..."></textarea>
                </div>

                <div style="display: flex; gap: 10px; justify-content: flex-end;">
                    <button type="button" onclick="closeTransferModal()" class="btn-secondary">Cancel</button>
                    <button type="submit" class="btn-primary">Send Transfer Request</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Resolved Details Modal -->
    <div id="resolvedDetailsModal" class="modal" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.4);">
        <div class="modal-content" style="background-color: #fefafb; margin: 5% auto; padding: 30px; border-radius: 12px; width: 90%; max-width: 600px; box-shadow: 0 10px 40px rgba(0,0,0,0.2); max-height: 80vh; overflow-y: auto;">
            <span class="close" onclick="closeResolvedDetailsModal()" style="color: #aaa; float: right; font-size: 28px; font-weight: bold; cursor: pointer;">&times;</span>
            
            <h2 style="margin-bottom: 20px; color: #059669;">✓ Resolution Details</h2>
            
            <?php if ($resolved_details): ?>
                <?php if (!empty($resolved_details['action_taken'])): ?>
                <div style="background: #f0fdf4; padding: 15px; border-radius: 8px; border-left: 4px solid #059669; margin-bottom: 20px;">
                    <h3 style="font-size: 13px; color: #475569; text-transform: uppercase; margin-bottom: 10px; font-weight: 700;">Action Taken</h3>
                    <p style="font-size: 14px; color: #1e293b; line-height: 1.6; white-space: pre-wrap;">
                        <?= htmlspecialchars($resolved_details['action_taken']) ?>
                    </p>
                </div>
                <?php endif; ?>

                <?php if (!empty($resolved_details['image_path'])): ?>
                <div style="background: #f0fdf4; padding: 15px; border-radius: 8px; border-left: 4px solid #059669; margin-bottom: 20px;">
                    <h3 style="font-size: 13px; color: #475569; text-transform: uppercase; margin-bottom: 10px; font-weight: 700;">Evidence / Documentation</h3>
                    <a href="../public/<?= htmlspecialchars($resolved_details['image_path']) ?>" target="_blank" style="display: inline-block; margin-bottom: 10px;">
                        <img src="../public/<?= htmlspecialchars($resolved_details['image_path']) ?>" alt="Evidence" style="max-width: 100%; height: auto; border-radius: 8px; max-height: 400px;">
                    </a>
                    <div style="text-align: center;">
                        <a href="../public/<?= htmlspecialchars($resolved_details['image_path']) ?>" target="_blank" style="font-size: 12px; color: var(--theme-accent); font-weight: 600; text-decoration: none;">View Full Image →</a>
                    </div>
                </div>
                <?php endif; ?>

                <div style="text-align: right; font-size: 11px; color: #94a3b8; margin-top: 20px;">
                    Resolved on: <?= date('F d, Y \a\t H:i', strtotime($resolved_details['created_at'])) ?>
                </div>
            <?php else: ?>
                <p style="text-align: center; color: #64748b;">No resolution details available.</p>
            <?php endif; ?>

            <div style="margin-top: 20px; text-align: right;">
                <button type="button" onclick="closeResolvedDetailsModal()" class="btn-secondary">Close</button>
            </div>
        </div>
    </div>

    <style>
        .modal {
            animation: fadeIn 0.3s ease-in;
        }
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        .modal-content {
            animation: slideIn 0.3s ease-out;
        }
        @keyframes slideIn {
            from { transform: translateY(-50px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
    </style>

    <script>
        function openTransferModal() {
            document.getElementById('transferModal').style.display = 'block';
        }

        function closeTransferModal() {
            document.getElementById('transferModal').style.display = 'none';
        }

        function openResolvedDetailsModal() {
            document.getElementById('resolvedDetailsModal').style.display = 'block';
        }

        function closeResolvedDetailsModal() {
            document.getElementById('resolvedDetailsModal').style.display = 'none';
        }

        window.onclick = function(event) {
            const transferModal = document.getElementById('transferModal');
            const resolvedModal = document.getElementById('resolvedDetailsModal');
            
            if (event.target == transferModal) {
                transferModal.style.display = 'none';
            }
            if (event.target == resolvedModal) {
                resolvedModal.style.display = 'none';
            }
        }
    </script>
</body>
</html>
