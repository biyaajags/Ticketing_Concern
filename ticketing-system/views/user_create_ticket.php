<?php
require_once __DIR__ . '/../config/functions.php';
require_login();
require_role('user');
$user = current_user();
$pdo = get_pdo();

// Fetch Categories and Departments
$categories = $pdo->query("SELECT * FROM categories ORDER BY type ASC, name ASC")->fetchAll();
$departments = $pdo->query("SELECT * FROM departments ORDER BY name ASC")->fetchAll();

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $description = trim($_POST['description'] ?? '');
    $category_id = $_POST['category_id'] ?? null;
    $department_id = $_POST['department_id'] ?: (isset($user['department_id']) ? $user['department_id'] : null); // Use user's dept if not provided
    
    if ($description === '') {
        $error = "Please fill in all required fields.";
    } else {
        // Auto-generate title from first 50 chars of description
        $title = substr($description, 0, 50);
        
        try {
            // Get default priority for the category if it exists
            $cat_stmt = $pdo->prepare("SELECT default_priority_id FROM categories WHERE id = ?");
            $cat_stmt->execute([$category_id]);
            $default_priority = $cat_stmt->fetchColumn();

            // Priority is set from category default, or NULL if not set
            $insert_sql = "INSERT INTO tickets (title, description, user_id, category_id, department_id, priority_id, status, created_at)
                           VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW())";
            $stmt = $pdo->prepare($insert_sql);
            $stmt->execute([$title, $description, $user['id'], $category_id, $department_id, $default_priority ?: null]);
            $ticket_id = $pdo->lastInsertId();
            
            // Notify IT users in the department
            $it_stmt = $pdo->prepare("SELECT id FROM users WHERE role = 'it' AND department_id = ?");
            $it_stmt->execute([$department_id]);
            $it_users = $it_stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($it_users as $it_user) {
                create_notification($it_user['id'], $user['id'], 'ticket_created', "New ticket created in your department: " . substr($title, 0, 30) . "...", "it_ticket_detail.php?id=$ticket_id", $ticket_id);
            }
            
            // Notify admins and superadmin
            $admin_stmt = $pdo->prepare("SELECT id FROM users WHERE role IN ('admin', 'superadmin')");
            $admin_stmt->execute();
            $admins = $admin_stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($admins as $admin) {
                create_notification($admin['id'], $user['id'], 'ticket_created', "New ticket created: " . substr($title, 0, 30) . "...", "admin_ticket_detail.php?id=$ticket_id", $ticket_id);
            }
            
            header("Location: user_tickets.php?msg=created");
            exit;
        } catch (Exception $e) {
            $error = "Error creating ticket: " . $e->getMessage();
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submit Concern - Healthway</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;700&family=Montserrat:wght@300;400;600;700&family=Poppins:wght@300;400;600;700&family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../public/styles.css">
    <style>
        body {
            font-family: 'Inter', sans-serif;
        }
        .content-title {
            font-family: 'Poppins', sans-serif;
            font-weight: 700;
            text-align: center;
            margin-bottom: 40px;
        }
        .form-control {
            display: block;
            width: 100%;
            padding: 14px 18px;
            border: 1.5px solid #e2e8f0;
            border-radius: 10px;
            background: #ffffff;
            color: #1e293b;
            font-size: 14px;
            font-family: 'Inter', sans-serif;
            transition: all 0.2s;
        }
        .form-control:focus {
            outline: none;
            border-color: var(--theme-accent);
            box-shadow: 0 0 0 4px rgba(0, 114, 206, 0.1);
        }
        .field-label {
            display: block;
            font-size: 13px;
            font-weight: 700;
            color: #475569;
            margin-bottom: 10px;
            text-transform: uppercase;
            letter-spacing: 0.75px;
            font-family: 'Poppins', sans-serif;
        }
        .form-group {
            margin-bottom: 28px;
        }
        .btn-submit {
            background: var(--theme-accent);
            color: white;
            border: none;
            padding: 14px 32px;
            border-radius: 10px;
            font-weight: 700;
            font-size: 15px;
            cursor: pointer;
            transition: all 0.2s;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-family: 'Poppins', sans-serif;
        }
        .btn-submit:hover {
            background: #0056a3;
            transform: translateY(-2px);
            box-shadow: 0 8px 15px rgba(0, 114, 206, 0.2);
        }
        .btn-cancel {
            color: #64748b;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            padding: 14px 32px;
            border-radius: 10px;
            transition: all 0.2s;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-family: 'Poppins', sans-serif;
        }
        .btn-cancel:hover {
            background: #f1f5f9;
            color: #1e293b;
        }
        .note-box {
            background: #f0f7ff;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 30px;
            border-left: 5px solid var(--theme-accent);
            display: flex;
            align-items: center;
            gap: 15px;
        }
        .submit-concern-card {
            max-width: 850px;
            margin: 0 auto;
            border-radius: 20px;
            padding: 50px;
            background: #ffffff;
            box-shadow: 0 20px 40px -10px rgba(0,0,0,0.05);
        }
    </style>
</head>
<body class="dashboard-body">
    <?php include 'header.php'; ?>
    <div class="dashboard-layout">
        <?php include 'user_sidebar.php'; ?>
        
        <main class="main-content" style="display: flex; flex-direction: column; justify-content: center; min-height: 100vh;">
            <div class="submit-concern-card">
                <h1 class="content-title">Submit Concern</h1>
                
                <form method="POST">
                    <?php if (isset($error)): ?>
                        <div style="background: #fef2f2; color: #ef4444; padding: 18px; border-radius: 12px; margin-bottom: 30px; font-size: 14px; font-weight: 600; border-left: 5px solid #ef4444; font-family: 'Inter', sans-serif;">
                            <?= htmlspecialchars($error) ?>
                        </div>
                    <?php endif; ?>


                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-bottom: 30px;">
                        <div>
                            <label class="field-label">CATEGORY TYPE <span style="color: #ef4444;">*</span></label>
                            <select id="category_type" class="form-control" required>
                                <option value="">-- SELECT HARDWARE OR SOFTWARE --</option>
                                <option value="HARDWARE">HARDWARE</option>
                                <option value="SOFTWARE">SOFTWARE</option>
                            </select>
                        </div>
                        <div>
                            <label class="field-label">DEPARTMENT</label>
                            <select name="department_id" class="form-control">
                                <?php if (!isset($user['department_id']) || !$user['department_id']): ?>
                                    <option value="">-- Select Department --</option>
                                <?php endif; ?>
                                <?php foreach ($departments as $dept): ?>
                                    <option value="<?= $dept['id'] ?>" <?= (isset($user['department_id']) && $user['department_id'] == $dept['id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($dept['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="field-label">CONCERN <span style="color: #ef4444;">*</span></label>
                        <select name="category_id" id="category_id" class="form-control" required>
                            <option value="">-- Select a concern --</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="field-label">CONCERN DESCRIPTION <span style="color: #ef4444;">*</span></label>
                        <textarea name="description" class="form-control" rows="8" style="resize: vertical;" placeholder="Please provide detailed information about your concern..." required></textarea>
                    </div>

                    <div class="note-box">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="var(--theme-accent)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                        <p style="font-size: 14px; color: #475569; margin: 0; line-height: 1.6; font-family: 'Inter', sans-serif;">
                            <strong>Note:</strong> Your ticket priority will be automatically set based on the selected concern category. Our IT staff will review it shortly.
                        </p>
                    </div>

                    <div style="display: flex; align-items: center; justify-content: center; gap: 20px;">
                        <button type="submit" class="btn-submit">SUBMIT CONCERN</button>
                        <a href="dashboard_user.php" class="btn-cancel">CANCEL</a>
                    </div>
                </form>
            </div>
        </main>
    </div>

    <script>
        // Categories data grouped by type (uppercase keys)
        const categoriesData = {
            "HARDWARE": <?php echo json_encode(array_values(array_filter($categories, function($cat) { return strtoupper($cat['type']) === 'HARDWARE'; }))); ?>,
            "SOFTWARE": <?php echo json_encode(array_values(array_filter($categories, function($cat) { return strtoupper($cat['type']) === 'SOFTWARE'; }))); ?>
        };

        // Handle category type selection
        document.getElementById('category_type').addEventListener('change', function() {
            const selectedType = this.value;
            const categorySelect = document.getElementById('category_id');
            
            // Clear the concern dropdown
            categorySelect.innerHTML = '<option value="">-- Select a concern --</option>';
            
            if (selectedType && categoriesData[selectedType] && categoriesData[selectedType].length > 0) {
                // Populate with categories of selected type
                categoriesData[selectedType].forEach(function(cat) {
                    const option = document.createElement('option');
                    option.value = cat.id;
                    option.textContent = cat.name;
                    categorySelect.appendChild(option);
                });
                categorySelect.disabled = false;
            } else {
                categorySelect.disabled = true;
            }
        });
    </script>
</body>
</html>
