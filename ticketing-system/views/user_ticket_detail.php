<?php
require_once __DIR__ . '/../config/functions.php';
require_login();
require_role('user');
$user = current_user();
$pdo = get_pdo();

// Function to process comments with embedded images
function process_comment_with_images($comment) {
    // First escape HTML for security
    $comment = htmlspecialchars($comment);
    // Then replace [IMAGE: data-url] placeholders with actual img tags
    $comment = preg_replace('/\[IMAGE:\s*(data:image\/[^;]+;base64,[^\]]+)\]/', 
                           '<br><img src="$1" style="max-width: 100%; height: auto; border-radius: 8px; margin: 10px 0;" alt="Pasted image"><br>', 
                           $comment);
    return nl2br($comment);
}

$ticket_id = $_GET['id'] ?? 0;
if (!$ticket_id) {
    header("Location: dashboard_user.php");
    exit;
}

// Fetch user ticket
$stmt = $pdo->prepare("SELECT t.*, d.name as dept_name, p.name as priority_name, p.color_code, 
                              c.name as category_name, c.type as category_type,
                              it.name as it_name
                       FROM tickets t 
                       LEFT JOIN departments d ON t.department_id = d.id 
                       LEFT JOIN priorities p ON t.priority_id = p.id 
                       LEFT JOIN categories c ON t.category_id = c.id
                       LEFT JOIN users it ON t.assigned_to = it.id
                       WHERE t.id = ? AND t.user_id = ?");
$stmt->execute([$ticket_id, $user['id']]);
$ticket = $stmt->fetch();

if (!$ticket) {
    die("Ticket not found or access denied.");
}

// Handle Comment Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $comment = trim($_POST['comment'] ?? '');
    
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

    if ($comment !== '' || $attachment_path) {
        try {
            $comment_stmt = $pdo->prepare("INSERT INTO ticket_comments (ticket_id, user_id, comment, attachment, created_at) VALUES (?, ?, ?, ?, NOW())");
            $comment_stmt->execute([$ticket_id, $user['id'], $comment, $attachment_path]);

            // Notify recipients: assigned IT (if any) and all admins, exclude the actor
            $recipients = [];
            // assigned IT
            if (!empty($ticket['assigned_to'])) $recipients[] = $ticket['assigned_to'];

            // all admins
            $admin_stmt = $pdo->prepare("SELECT id FROM users WHERE role = 'admin'");
            $admin_stmt->execute();
            $admins = $admin_stmt->fetchAll();
            foreach ($admins as $a) $recipients[] = $a['id'];

            // unique and exclude actor
            $recipients = array_unique($recipients);
            foreach ($recipients as $rid){
                if ($rid == $user['id']) continue;
                $msg = $user['name'] . " commented on Ticket #" . $ticket_id . ": " . substr($comment, 0, 120);
                // Determine correct URL based on recipient role
                $r_check = $pdo->prepare("SELECT role FROM users WHERE id = ?");
                $r_check->execute([$rid]);
                $r_data = $r_check->fetch();
                if ($r_data && in_array($r_data['role'], ['admin', 'superadmin'])) {
                    $notif_url = "admin_ticket_detail.php?id=" . $ticket_id;
                } elseif ($r_data && $r_data['role'] === 'it') {
                    $notif_url = "it_ticket_detail.php?id=" . $ticket_id;
                } else {
                    $notif_url = "user_ticket_detail.php?id=" . $ticket_id;
                }
                create_notification($rid, $user['id'], 'comment', $msg, $notif_url, $ticket_id);
            }

            header("Location: user_ticket_detail.php?id=" . $ticket_id . "&msg=sent");
            exit;
        } catch (Exception $e) {
            $error = "Failed to add comment: " . $e->getMessage();
        }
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
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Concern Detail #<?= $ticket['id'] ?> - Healthway</title>
    <link rel="stylesheet" href="../public/styles.css">
    <style>
        .detail-grid { display: grid; grid-template-columns: 1fr 300px; gap: 20px; }
        .info-item { margin-bottom: 15px; }
        .info-label { font-size: 11px; color: #64748b; font-weight: 700; text-transform: uppercase; margin-bottom: 4px; }
        .info-value { font-size: 14px; color: #1e293b; font-weight: 600; }
        
        .reply-form { background: #fff; padding: 20px; border-radius: 12px; border: 1px solid #e2e8f0; margin-top: 20px; }
    </style>
</head>
<body class="dashboard-body">
    <?php include 'header.php'; ?>
    <div class="dashboard-layout">
        <?php include 'user_sidebar.php'; ?>
        
        <main class="main-content">
            <header class="content-header">
                <div>
                    <h1 class="content-title">Concern Category: <?= htmlspecialchars($ticket['category_name'] ?: 'General') ?></h1>
                    <div style="font-size: 13px; color: #64748b; margin-top: 4px;">Ticket ID #<?= $ticket['id'] ?> • Submitted on <?= date('F d, Y', strtotime($ticket['created_at'])) ?></div>
                </div>
                <a href="user_tickets.php" class="btn-secondary" style="width: auto; text-decoration: none;">BACK TO LIST</a>
            </header>

            <div class="detail-grid">
                <div>
                    <!-- Concern Description -->
                    <div class="card" style="margin-bottom: 20px;">
                        <h2 style="font-size: 16px; margin-bottom: 15px; border-bottom: 1px solid #f1f5f9; padding-bottom: 10px;">CONCERN DESCRIPTION</h2>
                        <div style="padding: 15px; background: #fdfdfd; border-radius: 8px; white-space: pre-wrap; line-height: 1.6; font-size: 15px; color: #334155;">
                            <?= htmlspecialchars($ticket['description']) ?>
                        </div>
                    </div>

                    <!-- Conversation History -->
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
                                            <div class="chat-info"><?= htmlspecialchars($c['user_name']) ?> <small>(<?= strtoupper($c['user_role'] == 'user' ? 'You' : $c['user_role']) ?>)</small></div>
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
                                <p style="text-align: center; color: #94a3b8; font-style: italic;">No updates yet. Our IT team will respond soon.</p>
                            <?php endif; ?>
                        </div>

                        <?php if ($ticket['status'] != 'resolved' && $ticket['status'] != 'closed'): ?>
                        <form method="POST" class="reply-form" enctype="multipart/form-data">
                            <h3 style="font-size: 14px; margin-bottom: 15px;">ADD A COMMENT / REPLY</h3>
                            <div class="form-group" style="margin-bottom: 15px;">
                                <textarea name="comment" id="comment-textarea" class="form-control" rows="4" placeholder="Type your reply here... You can also paste images/screenshots directly."></textarea>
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

                            <button type="submit" class="btn-primary" style="margin: 0; width: auto; padding: 10px 30px;">SEND REPLY</button>
                        </form>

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
                        </script>
                        <?php else: ?>
                            <div style="background: #ecfdf5; border-left: 4px solid #00A99D; padding: 15px; border-radius: 8px; margin-top: 30px;">
                                <div style="font-weight: 700; color: #00A99D; margin-bottom: 4px;">TICKET RESOLVED</div>
                                <p style="font-size: 13px; color: #065f46; margin: 0;">This concern has been marked as resolved. If you have further issues, please create a new concern.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <aside>
                    <div class="card">
                        <h2 style="font-size: 14px; margin-bottom: 15px; border-bottom: 1px solid #f1f5f9; padding-bottom: 10px;">TRACKING STATUS</h2>
                        
                        <div class="info-item">
                            <div class="info-label">Status</div>
                            <span class="status-badge status-<?= $ticket['status'] ?>"><?= strtoupper(str_replace('_', ' ', $ticket['status'])) ?></span>
                        </div>

                        <div class="info-item">
                            <div class="info-label">Priority</div>
                            <?php if ($ticket['priority_name']): ?>
                            <span class="priority-badge" style="background: <?= $ticket['color_code'] ?>20; color: <?= $ticket['color_code'] ?>; border-color: <?= $ticket['color_code'] ?>;">
                                <?= htmlspecialchars($ticket['priority_name']) ?>
                            </span>
                            <?php else: ?>
                            <span style="font-size:13px; color:#94a3b8; font-style:italic;">Pending Review</span>
                            <?php endif; ?>
                        </div>

                        <div class="info-item">
                            <div class="info-label">Category</div>
                            <div class="info-value"><?= htmlspecialchars($ticket['category_name'] ?: 'General') ?></div>
                            <div style="font-size: 11px; color: #64748b; text-transform: uppercase;"><?= htmlspecialchars($ticket['category_type'] ?: '') ?></div>
                        </div>

                        <div class="info-item">
                            <div class="info-label">Department</div>
                            <div class="info-value"><?= htmlspecialchars($ticket['dept_name'] ?: 'N/A') ?></div>
                        </div>

                        <hr style="margin: 15px 0; border: 0; border-top: 1px solid #f1f5f9;">

                        <div class="info-item">
                            <div class="info-label">Assigned IT</div>
                            <div class="info-value" style="color: #00A99D;"><?= htmlspecialchars($ticket['it_name'] ?: 'Awaiting IT...') ?></div>
                        </div>
                    </div>
                </aside>
            </div>
        </main>
    </div>

    <script>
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
                    
                    break; // Only handle the first image
                }
            }
        });
    </script>
</body>
</html>
