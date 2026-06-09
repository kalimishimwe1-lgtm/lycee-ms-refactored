<?php
require_once 'config/database.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                // Validation
                $errors = [];
                $name = sanitize($_POST['name']);
                $subject = sanitize($_POST['subject']);
                $level = $_POST['level'];
                $phone = sanitize($_POST['phone']);
                $email = sanitize($_POST['email']);
                
                if(empty($name) || strlen($name) < 3) $errors[] = "Name must be at least 3 characters";
                if(empty($subject)) $errors[] = "Subject is required";
                if(empty($level)) $errors[] = "Level is required";
                if(empty($phone)) $errors[] = "Phone number is required";
                if(empty($email)) $errors[] = "Email is required";
                if(!validateEmail($email)) $errors[] = "Invalid email format";
                if(!validatePhone($phone)) $errors[] = "Invalid phone format";
                
                // Check if email exists
                $check = $pdo->prepare("SELECT id FROM teachers WHERE email = ?");
                $check->execute([$email]);
                if($check->fetch()) $errors[] = "Email already exists";
                
                if(empty($errors)) {
                    $stmt = $pdo->prepare("INSERT INTO teachers (name, subject, level, phone, email) VALUES (?, ?, ?, ?, ?)");
                    $stmt->execute([$name, $subject, $level, $phone, $email]);
                    $_SESSION['message'] = "Teacher added successfully";
                    $_SESSION['message_type'] = "success";
                } else {
                    $_SESSION['message'] = implode(", ", $errors);
                    $_SESSION['message_type'] = "error";
                }
                break;
                
            case 'edit':
                $id = $_POST['teacher_id'];
                $name = sanitize($_POST['name']);
                $subject = sanitize($_POST['subject']);
                $level = $_POST['level'];
                $phone = sanitize($_POST['phone']);
                $email = sanitize($_POST['email']);
                
                $errors = [];
                if(empty($name) || strlen($name) < 3) $errors[] = "Name must be at least 3 characters";
                if(empty($subject)) $errors[] = "Subject is required";
                if(empty($phone)) $errors[] = "Phone number is required";
                if(empty($email)) $errors[] = "Email is required";
                if(!validateEmail($email)) $errors[] = "Invalid email format";
                
                // Check if email exists for other teachers
                $check = $pdo->prepare("SELECT id FROM teachers WHERE email = ? AND id != ?");
                $check->execute([$email, $id]);
                if($check->fetch()) $errors[] = "Email already exists";
                
                if(empty($errors)) {
                    $stmt = $pdo->prepare("UPDATE teachers SET name = ?, subject = ?, level = ?, phone = ?, email = ? WHERE id = ?");
                    $stmt->execute([$name, $subject, $level, $phone, $email, $id]);
                    $_SESSION['message'] = "Teacher updated successfully";
                    $_SESSION['message_type'] = "success";
                } else {
                    $_SESSION['message'] = implode(", ", $errors);
                    $_SESSION['message_type'] = "error";
                }
                break;
                
            case 'delete':
                $stmt = $pdo->prepare("DELETE FROM teachers WHERE id = ?");
                $stmt->execute([$_POST['teacher_id']]);
                $_SESSION['message'] = "Teacher deleted successfully";
                $_SESSION['message_type'] = "success";
                break;
        }
        redirect('teachers.php');
    }
}

// Get filters
$search = isset($_GET['search']) ? '%' . $_GET['search'] . '%' : '%';
$level_filter = $_GET['level'] ?? '';

$sql = "SELECT * FROM teachers WHERE name LIKE ? OR subject LIKE ? OR email LIKE ? OR phone LIKE ?";
$params = [$search, $search, $search, $search];

if($level_filter) {
    $sql .= " AND level LIKE ?";
    $params[] = '%' . $level_filter . '%';
}
$sql .= " ORDER BY name";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$teachers = $stmt->fetchAll();

// Get unread messages count
$unread_count = $pdo->query("SELECT COUNT(*) FROM support_messages WHERE status = 'unread'")->fetchColumn();

$message = $_SESSION['message'] ?? '';
$message_type = $_SESSION['message_type'] ?? '';
unset($_SESSION['message']);
unset($_SESSION['message_type']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Teachers - Lycee de Muhura</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700;900&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        :root {
            --bg: #0a0a0a;
            --bg-card: #161616;
            --bg-input: #1a1a1a;
            --fg: #f0ece4;
            --fg-muted: #8a8578;
            --accent: #c9a84c;
            --accent-dim: rgba(201,168,76,0.15);
            --border: #2a2a2a;
            --radius: 10px;
            --radius-lg: 16px;
            --transition: 0.3s cubic-bezier(0.4,0,0.2,1);
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'DM Sans', sans-serif;
            background: var(--bg);
            color: var(--fg);
        }
        
        /* Sidebar Layout */
        .admin-container {
            display: flex;
            min-height: 100vh;
        }
        .sidebar {
            width: 280px;
            background: var(--bg-card);
            border-right: 1px solid var(--border);
            position: fixed;
            left: 0;
            top: 0;
            bottom: 0;
            overflow-y: auto;
            z-index: 100;
        }
        .sidebar-header {
            padding: 1.5rem;
            border-bottom: 1px solid var(--border);
            text-align: center;
        }
        .sidebar-header h3 {
            font-family: 'Playfair Display', serif;
            color: var(--accent);
        }
        .sidebar-nav {
            padding: 1rem 0;
        }
        .sidebar-nav a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 1.5rem;
            color: var(--fg-muted);
            text-decoration: none;
            transition: var(--transition);
        }
        .sidebar-nav a:hover, .sidebar-nav a.active {
            background: var(--accent-dim);
            color: var(--accent);
            border-left: 3px solid var(--accent);
        }
        .sidebar-nav a i { width: 24px; }
        .badge-count {
            background: #e74c3c;
            color: white;
            border-radius: 20px;
            padding: 2px 8px;
            font-size: 0.7rem;
            margin-left: auto;
        }
        
        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: 280px;
            padding: 1.5rem;
        }
        .top-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--border);
            flex-wrap: wrap;
            gap: 1rem;
        }
        .top-bar h1 { font-family: 'Playfair Display', serif; font-size: 1.5rem; }
        .top-bar h1 span { color: var(--accent); }
        .user-info { display: flex; align-items: center; gap: 1rem; }
        .logout-btn {
            background: rgba(231,76,60,0.15);
            color: #e74c3c;
            padding: 8px 16px;
            border-radius: var(--radius);
            text-decoration: none;
        }
        
        /* Alerts */
        .alert {
            padding: 12px 16px;
            border-radius: var(--radius);
            margin-bottom: 1rem;
        }
        .alert-success {
            background: rgba(46,204,113,0.15);
            color: #2ecc71;
            border-left: 3px solid #2ecc71;
        }
        .alert-error {
            background: rgba(231,76,60,0.15);
            color: #e74c3c;
            border-left: 3px solid #e74c3c;
        }
        
        /* Search Bar */
        .search-bar {
            display: flex;
            gap: 12px;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
        }
        .search-input-wrap {
            flex: 1;
            min-width: 250px;
            position: relative;
        }
        .search-input-wrap i {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--fg-muted);
        }
        .search-input-wrap input {
            width: 100%;
            background: var(--bg-input);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 10px 12px 10px 38px;
            color: var(--fg);
            outline: none;
        }
        .search-input-wrap input:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px var(--accent-dim);
        }
        .filter-select {
            background: var(--bg-input);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 10px 16px;
            color: var(--fg);
            cursor: pointer;
            outline: none;
        }
        .filter-select:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px var(--accent-dim);
        }
        
        /* Buttons */
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            border-radius: var(--radius);
            text-decoration: none;
            font-weight: 600;
            transition: var(--transition);
            cursor: pointer;
            border: none;
            font-family: inherit;
        }
        .btn-primary { background: var(--accent); color: var(--bg); }
        .btn-primary:hover { background: #d4b35a; transform: translateY(-2px); }
        .btn-outline { background: transparent; border: 1px solid var(--border); color: var(--fg); }
        .btn-outline:hover { border-color: var(--accent); color: var(--accent); background: var(--accent-dim); }
        .btn-sm { padding: 6px 12px; font-size: 0.8rem; }
        .btn-danger { background: #e74c3c; color: white; }
        .btn-danger:hover { background: #c0392b; }
        .btn-icon {
            background: none;
            border: none;
            color: var(--accent);
            cursor: pointer;
            padding: 6px;
            border-radius: 6px;
            transition: var(--transition);
        }
        .btn-icon:hover { background: var(--accent-dim); }
        .btn-danger-icon { color: #e74c3c; }
        .btn-danger-icon:hover { background: rgba(231,76,60,0.15); }
        
        /* Table */
        .table-wrap {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            overflow-x: auto;
        }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px 16px; text-align: left; border-bottom: 1px solid var(--border); }
        th { color: var(--fg-muted); font-weight: 600; font-size: 0.75rem; text-transform: uppercase; }
        tr:hover td { background: rgba(201,168,76,0.03); }
        
        /* Badge */
        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 600;
        }
        .badge-subject {
            background: var(--accent-dim);
            color: var(--accent);
        }
        
        /* Action Buttons */
        .action-btns { display: flex; gap: 8px; }
        
        /* Modal */
        .modal-overlay {
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.8);
            backdrop-filter: blur(8px);
            z-index: 2000;
            display: none;
            align-items: center;
            justify-content: center;
        }
        .modal-overlay.active { display: flex; }
        .modal {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            width: 100%;
            max-width: 550px;
            max-height: 90vh;
            overflow-y: auto;
            padding: 2rem;
        }
        .modal h3 {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            font-family: 'Playfair Display', serif;
        }
        .close-modal {
            background: none;
            border: none;
            color: var(--fg-muted);
            font-size: 1.2rem;
            cursor: pointer;
            padding: 4px 8px;
        }
        .close-modal:hover { color: var(--accent); }
        
        /* Form */
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }
        .form-group {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        .form-group.full { grid-column: 1 / -1; }
        .form-group label {
            font-size: 0.7rem;
            font-weight: 600;
            color: var(--fg-muted);
            text-transform: uppercase;
        }
        .form-group input, .form-group select, .form-group textarea {
            background: var(--bg-input);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 10px 12px;
            color: var(--fg);
            font-family: inherit;
            outline: none;
        }
        .form-group input:focus, .form-group select:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px var(--accent-dim);
        }
        .form-actions {
            grid-column: 1 / -1;
            display: flex;
            gap: 12px;
            margin-top: 1rem;
        }
        
        /* Social Sidebar */
        .social-sidebar {
            position: fixed;
            bottom: 20px;
            left: 20px;
            z-index: 200;
        }
        .social-sidebar a {
            display: block;
            width: 40px;
            height: 40px;
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 10px;
            color: var(--fg-muted);
            transition: var(--transition);
        }
        .social-sidebar a:hover { background: var(--accent); color: var(--bg); transform: scale(1.1); }
        
        /* WhatsApp Float */
        .whatsapp-float {
            position: fixed;
            bottom: 20px;
            right: 20px;
            width: 55px;
            height: 55px;
            background: #25D366;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 200;
            box-shadow: 0 4px 15px rgba(0,0,0,0.3);
            transition: var(--transition);
        }
        .whatsapp-float:hover { transform: scale(1.1); }
        .whatsapp-float a { color: white; font-size: 1.8rem; }
        
        /* Color Picker */
        .color-picker-btn {
            position: fixed;
            bottom: 20px;
            right: 90px;
            width: 50px;
            height: 50px;
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            z-index: 200;
            transition: var(--transition);
        }
        .color-picker-btn:hover { transform: scale(1.1); border-color: var(--accent); }
        .color-picker-btn i { font-size: 1.2rem; color: var(--accent); }
        .color-panel {
            position: fixed;
            bottom: 80px;
            right: 90px;
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            padding: 1rem;
            width: 200px;
            display: none;
            z-index: 200;
        }
        .color-panel.active { display: block; animation: slideIn 0.3s ease; }
        @keyframes slideIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .color-panel h4 { font-size: 0.8rem; margin-bottom: 0.8rem; text-align: center; }
        .color-options {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 8px;
        }
        .color-option {
            width: 100%;
            aspect-ratio: 1;
            border-radius: 50%;
            cursor: pointer;
            border: 2px solid transparent;
            transition: all 0.2s;
        }
        .color-option:hover { transform: scale(1.1); border-color: white; }
        
        @media (max-width: 768px) {
            .sidebar { width: 0; display: none; }
            .main-content { margin-left: 0; }
            .form-grid { grid-template-columns: 1fr; }
            .search-bar { flex-direction: column; }
            .social-sidebar { display: none; }
        }
    </style>
</head>
<body>
<?php $activePage = 'teachers'; require __DIR__ . '/includes/header.php'; ?>
    <div class="admin-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <svg width="50" height="50" viewBox="0 0 100 100">
                    <path d="M50 5 L90 20 L90 55 Q90 85 50 97 Q10 85 10 55 L10 20 Z" fill="none" stroke="var(--accent)" stroke-width="3"/>
                    <path d="M50 38 L30 28 L35 35 L50 42 Z" fill="var(--accent)" opacity="0.9"/>
                    <path d="M50 38 L70 28 L65 35 L50 42 Z" fill="var(--accent)" opacity="0.9"/>
                    <ellipse cx="50" cy="48" rx="5" ry="8" fill="var(--accent)"/>
                    <circle cx="50" cy="36" r="4" fill="var(--accent)"/>
                </svg>
                <h3>Lycee de Muhura</h3>
                <p style="font-size:0.7rem; color:var(--fg-muted);">Admin Panel</p>
            </div>
            <div class="sidebar-nav">
                <a href="admin-dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
                <a href="students.php"><i class="fas fa-users"></i> Students</a>
                <a href="teachers.php" class="active"><i class="fas fa-chalkboard-user"></i> Teachers</a>
                <a href="messages.php"><i class="fas fa-envelope"></i> Messages
                    <?php if($unread_count > 0): ?>
                        <span class="badge-count"><?php echo $unread_count; ?></span>
                    <?php endif; ?>
                </a>
                <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="main-content">
            <div class="top-bar">
                <div>
                    <h1>Manage <span>Teachers</span></h1>
                    <p style="color:var(--fg-muted); font-size:0.85rem;">View, add, edit, and manage faculty records</p>
                </div>
                <div class="user-info">
                    <span><i class="fas fa-user-shield"></i> <?php echo htmlspecialchars($_SESSION['admin_username']); ?></span>
                    <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
                </div>
            </div>
            
            <?php if($message): ?>
                <div class="alert alert-<?php echo $message_type; ?>">
                    <i class="fas fa-<?php echo $message_type == 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>
            
            <!-- Search and Add -->
            <div class="search-bar">
                <div class="search-input-wrap">
                    <i class="fas fa-search"></i>
                    <input type="text" id="searchInput" placeholder="Search by name, subject, email, or phone..." value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>" onkeyup="applyFilters()">
                </div>
                <select class="filter-select" id="levelFilter" onchange="applyFilters()">
                    <option value="">All Levels</option>
                    <option value="Level 3" <?php echo ($_GET['level'] ?? '') == 'Level 3' ? 'selected' : ''; ?>>Level 3</option>
                    <option value="Level 4" <?php echo ($_GET['level'] ?? '') == 'Level 4' ? 'selected' : ''; ?>>Level 4</option>
                    <option value="Level 5" <?php echo ($_GET['level'] ?? '') == 'Level 5' ? 'selected' : ''; ?>>Level 5</option>
                    <option value="All Levels" <?php echo ($_GET['level'] ?? '') == 'All Levels' ? 'selected' : ''; ?>>All Levels</option>
                </select>
                <button class="btn btn-primary" onclick="openAddTeacherModal()"><i class="fas fa-user-plus"></i> Add Teacher</button>
                <button class="btn btn-outline btn-sm" onclick="clearFilters()"><i class="fas fa-times"></i> Clear</button>
            </div>
            
            <!-- Teachers Table -->
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Subject</th>
                            <th>Level</th>
                            <th>Phone</th>
                            <th>Email</th>
                            <th>WhatsApp</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(empty($teachers)): ?>
                            <tr>
                                <td colspan="8" style="text-align: center; padding: 40px;">
                                    <i class="fas fa-chalkboard-user" style="font-size: 2rem; opacity: 0.3;"></i>
                                    <p style="margin-top: 0.5rem;">No teachers found</p>
                                    <button class="btn btn-primary btn-sm" onclick="openAddTeacherModal()" style="margin-top: 1rem;">Add Your First Teacher</button>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach($teachers as $teacher): ?>
                                <tr>
                                    <td><?php echo $teacher['id']; ?></td>
                                    <td><strong><?php echo htmlspecialchars($teacher['name']); ?></strong></td>
                                    <td><span class="badge badge-subject"><?php echo htmlspecialchars($teacher['subject']); ?></span></td>
                                    <td><?php echo $teacher['level']; ?></td>
                                    <td><?php echo htmlspecialchars($teacher['phone']); ?></td>
                                    <td><?php echo htmlspecialchars($teacher['email']); ?></td>
                                    <td>
                                        <a href="https://wa.me/<?php echo preg_replace('/[^0-9]/', '', $teacher['phone']); ?>" target="_blank" class="btn-icon" style="color:#25D366;">
                                            <i class="fab fa-whatsapp"></i> Chat
                                        </a>
                                    </td>
                                    <td class="action-btns">
                                        <button class="btn-icon" onclick="editTeacher(<?php echo $teacher['id']; ?>)" title="Edit"><i class="fas fa-edit"></i></button>
                                        <button class="btn-icon btn-danger-icon" onclick="deleteTeacher(<?php echo $teacher['id']; ?>, '<?php echo htmlspecialchars($teacher['name']); ?>')" title="Delete"><i class="fas fa-trash"></i></button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Teacher Stats -->
            <div style="margin-top: 1rem; font-size: 0.8rem; color: var(--fg-muted);">
                <i class="fas fa-chalkboard-user"></i> Total Teachers: <?php echo count($teachers); ?>
            </div>
        </div>
    </div>
    
    <!-- Social Media Sidebar -->
    <div class="social-sidebar">
        <a href="https://wa.me/250788123456" target="_blank"><i class="fab fa-whatsapp"></i></a>
        <a href="#" target="_blank"><i class="fab fa-facebook-f"></i></a>
        <a href="#" target="_blank"><i class="fab fa-instagram"></i></a>
        <a href="#" target="_blank"><i class="fab fa-twitter"></i></a>
        <a href="#" target="_blank"><i class="fab fa-linkedin-in"></i></a>
        <a href="#" target="_blank"><i class="fab fa-youtube"></i></a>
    </div>
    
    <!-- WhatsApp Float -->
    <div class="whatsapp-float">
        <a href="https://wa.me/250788123456" target="_blank"><i class="fab fa-whatsapp"></i></a>
    </div>
    
    <!-- Color Picker -->
    <div class="color-picker-btn" onclick="toggleColorPicker()">
        <i class="fas fa-palette"></i>
    </div>
    <div class="color-panel" id="colorPanel">
        <h4>Choose Theme Color</h4>
        <div class="color-options">
            <div class="color-option" style="background:#c9a84c;" onclick="changeColor('#c9a84c')"></div>
            <div class="color-option" style="background:#e74c3c;" onclick="changeColor('#e74c3c')"></div>
            <div class="color-option" style="background:#2ecc71;" onclick="changeColor('#2ecc71')"></div>
            <div class="color-option" style="background:#3498db;" onclick="changeColor('#3498db')"></div>
            <div class="color-option" style="background:#9b59b6;" onclick="changeColor('#9b59b6')"></div>
            <div class="color-option" style="background:#f39c12;" onclick="changeColor('#f39c12')"></div>
            <div class="color-option" style="background:#1abc9c;" onclick="changeColor('#1abc9c')"></div>
            <div class="color-option" style="background:#e91e63;" onclick="changeColor('#e91e63')"></div>
            <div class="color-option" style="background:#ff6b35;" onclick="changeColor('#ff6b35')"></div>
            <div class="color-option" style="background:#00bcd4;" onclick="changeColor('#00bcd4')"></div>
            <div class="color-option" style="background:#8bc34a;" onclick="changeColor('#8bc34a')"></div>
            <div class="color-option" style="background:#ff5722;" onclick="changeColor('#ff5722')"></div>
            <div class="color-option" style="background:#607d8b;" onclick="changeColor('#607d8b')"></div>
            <div class="color-option" style="background:#795548;" onclick="changeColor('#795548')"></div>
            <div class="color-option" style="background:#4caf50;" onclick="changeColor('#4caf50')"></div>
            <div class="color-option" style="background:#ff9800;" onclick="changeColor('#ff9800')"></div>
        </div>
    </div>
    
    <!-- Add Teacher Modal -->
    <div id="addTeacherModal" class="modal-overlay">
        <div class="modal">
            <h3>Add New Teacher <button class="close-modal" onclick="closeModal('addTeacherModal')">&times;</button></h3>
            <form method="POST" action="" onsubmit="return validateTeacherForm()">
                <input type="hidden" name="action" value="add">
                <div class="form-grid">
                    <div class="form-group full">
                        <label>Full Name *</label>
                        <input type="text" name="name" id="teacherName" required>
                        <small style="color:var(--fg-muted); font-size:0.7rem;">Minimum 3 characters</small>
                    </div>
                    <div class="form-group">
                        <label>Subject *</label>
                        <input type="text" name="subject" id="teacherSubject" required>
                    </div>
                    <div class="form-group">
                        <label>Level Assigned *</label>
                        <select name="level" id="teacherLevel" required>
                            <option value="">Select level</option>
                            <option value="Level 3">Level 3</option>
                            <option value="Level 4">Level 4</option>
                            <option value="Level 5">Level 5</option>
                            <option value="Level 3, 4">Level 3 & 4</option>
                            <option value="Level 4, 5">Level 4 & 5</option>
                            <option value="All Levels">All Levels</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Phone *</label>
                        <input type="tel" name="phone" id="teacherPhone" placeholder="+250 788 123 456" required>
                        <small style="color:var(--fg-muted); font-size:0.7rem;">Format: +250 788 123 456</small>
                    </div>
                    <div class="form-group">
                        <label>Email *</label>
                        <input type="email" name="email" id="teacherEmail" placeholder="teacher@lycee.rw" required>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Add Teacher</button>
                    <button type="button" class="btn btn-outline" onclick="closeModal('addTeacherModal')">Cancel</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Edit Teacher Modal -->
    <div id="editTeacherModal" class="modal-overlay">
        <div class="modal">
            <h3>Edit Teacher <button class="close-modal" onclick="closeModal('editTeacherModal')">&times;</button></h3>
            <form method="POST" action="">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="teacher_id" id="editTeacherId">
                <div class="form-grid">
                    <div class="form-group full">
                        <label>Full Name *</label>
                        <input type="text" name="name" id="editTeacherName" required>
                    </div>
                    <div class="form-group">
                        <label>Subject *</label>
                        <input type="text" name="subject" id="editTeacherSubject" required>
                    </div>
                    <div class="form-group">
                        <label>Level Assigned *</label>
                        <select name="level" id="editTeacherLevel" required>
                            <option value="Level 3">Level 3</option>
                            <option value="Level 4">Level 4</option>
                            <option value="Level 5">Level 5</option>
                            <option value="Level 3, 4">Level 3 & 4</option>
                            <option value="Level 4, 5">Level 4 & 5</option>
                            <option value="All Levels">All Levels</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Phone *</label>
                        <input type="tel" name="phone" id="editTeacherPhone" required>
                    </div>
                    <div class="form-group">
                        <label>Email *</label>
                        <input type="email" name="email" id="editTeacherEmail" required>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Changes</button>
                    <button type="button" class="btn btn-outline" onclick="closeModal('editTeacherModal')">Cancel</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        // Filter functions
        function applyFilters() {
            const search = document.getElementById('searchInput').value;
            const level = document.getElementById('levelFilter').value;
            window.location.href = `teachers.php?search=${encodeURIComponent(search)}&level=${encodeURIComponent(level)}`;
        }
        
        function clearFilters() {
            window.location.href = 'teachers.php';
        }
        
        // Modal functions
        function openAddTeacherModal() {
            document.getElementById('addTeacherModal').classList.add('active');
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('active');
        }
        
        // Validate teacher form
        function validateTeacherForm() {
            const name = document.getElementById('teacherName')?.value.trim();
            const phone = document.getElementById('teacherPhone')?.value.trim();
            const email = document.getElementById('teacherEmail')?.value.trim();
            
            if(name && name.length < 3) {
                alert('Name must be at least 3 characters');
                return false;
            }
            if(phone && !/^[\+0-9\s\-\(\)]{10,}$/.test(phone)) {
                alert('Please enter a valid phone number');
                return false;
            }
            if(email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                alert('Please enter a valid email address');
                return false;
            }
            return true;
        }
        
        // Edit teacher
        function editTeacher(id) {
            // Fetch teacher data via AJAX
            fetch(`get-teacher.php?id=${id}`)
                .then(response => response.json())
                .then(data => {
                    if(data.success) {
                        document.getElementById('editTeacherId').value = data.teacher.id;
                        document.getElementById('editTeacherName').value = data.teacher.name;
                        document.getElementById('editTeacherSubject').value = data.teacher.subject;
                        document.getElementById('editTeacherLevel').value = data.teacher.level;
                        document.getElementById('editTeacherPhone').value = data.teacher.phone;
                        document.getElementById('editTeacherEmail').value = data.teacher.email;
                        document.getElementById('editTeacherModal').classList.add('active');
                    } else {
                        alert('Error loading teacher data');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Could not load teacher data');
                });
        }
        
        // Delete teacher
        function deleteTeacher(id, name) {
            if(confirm(`Are you sure you want to delete teacher "${name}"? This action cannot be undone.`)) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="teacher_id" value="${id}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        // Color Picker
        let colorPanelOpen = false;
        function toggleColorPicker() {
            const panel = document.getElementById('colorPanel');
            panel.classList.toggle('active');
            colorPanelOpen = panel.classList.contains('active');
        }
        
        function changeColor(color) {
            document.documentElement.style.setProperty('--accent', color);
            const r = parseInt(color.slice(1,3), 16);
            const g = parseInt(color.slice(3,5), 16);
            const b = parseInt(color.slice(5,7), 16);
            document.documentElement.style.setProperty('--accent-dim', `rgba(${r},${g},${b},0.15)`);
            localStorage.setItem('lycee_accent_color', color);
        }
        
        // Load saved color
        const savedColor = localStorage.getItem('lycee_accent_color');
        if(savedColor) changeColor(savedColor);
        
        // Close modals when clicking outside
        document.addEventListener('click', function(e) {
            if(e.target.classList.contains('modal-overlay')) {
                e.target.classList.remove('active');
            }
            const panel = document.getElementById('colorPanel');
            const btn = document.querySelector('.color-picker-btn');
            if(panel && btn && !btn.contains(e.target) && !panel.contains(e.target)) {
                panel.classList.remove('active');
            }
        });
        
        // Close modals with Escape key
        document.addEventListener('keydown', function(e) {
            if(e.key === 'Escape') {
                document.querySelectorAll('.modal-overlay').forEach(modal => {
                    modal.classList.remove('active');
                });
            }
        });
    </script>
<?php require __DIR__ . '/includes/footer.php'; ?>
</body>
</html>