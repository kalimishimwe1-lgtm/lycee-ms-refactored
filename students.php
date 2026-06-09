<?php
require_once 'config.php';
requireAdminLogin();

// Approve student
if (isset($_GET['approve'])) {
    $student_id = (int)$_GET['approve'];
    $default_password = bin2hex(random_bytes(4));
    $hashed_password = password_hash($default_password, PASSWORD_DEFAULT);
    
    $stmt = $conn->prepare("UPDATE students SET status = 'approved', approved_by = ?, approved_date = NOW(), login_password = ? WHERE id = ?");
    $stmt->bind_param("isi", $_SESSION['admin_id'], $hashed_password, $student_id);
    $stmt->execute();
    
    showToast("Student approved successfully!", "success");
    redirect('admin-students.php');
}

// Reject student
if (isset($_GET['reject'])) {
    $student_id = (int)$_GET['reject'];
    $stmt = $conn->prepare("UPDATE students SET status = 'rejected' WHERE id = ?");
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    showToast("Student rejected.", "success");
    redirect('admin-students.php');
}

// Delete student
if (isset($_GET['delete'])) {
    $student_id = (int)$_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM students WHERE id = ?");
    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    showToast("Student deleted!", "success");
    redirect('admin-students.php');
}

// Get all students
$students = $conn->query("SELECT * FROM students ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Students - Admin Panel</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700;800&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        :root {
            --bg: #0a0a0a;
            --bg-card: #161616;
            --fg: #f0ece4;
            --fg-muted: #8a8578;
            --accent: #c9a84c;
            --accent-dim: rgba(201,168,76,0.15);
            --success: #2ecc71;
            --danger: #e74c3c;
            --border: #2a2a2a;
            --radius: 10px;
            --radius-lg: 16px;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'DM Sans', sans-serif;
            background: var(--bg);
            color: var(--fg);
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
        }
        .sidebar-header {
            padding: 1.5rem;
            border-bottom: 1px solid var(--border);
            text-align: center;
        }
        .sidebar-header h3 {
            font-family: 'Playfair Display', serif;
            color: var(--accent);
            margin-top: 10px;
        }
        .sidebar-nav { padding: 1rem 0; }
        .sidebar-nav a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 1.5rem;
            color: var(--fg-muted);
            text-decoration: none;
            transition: 0.3s ease;
        }
        .sidebar-nav a:hover, .sidebar-nav a.active {
            background: var(--accent-dim);
            color: var(--accent);
            border-left: 3px solid var(--accent);
        }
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
        }
        .top-bar h1 { font-family: 'Playfair Display', serif; font-size: 1.5rem; }
        .top-bar h1 span { color: var(--accent); }
        .card {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            overflow: hidden;
        }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px 16px; text-align: left; border-bottom: 1px solid var(--border); }
        th { color: var(--fg-muted); font-weight: 600; font-size: 0.75rem; text-transform: uppercase; }
        tr:hover td { background: rgba(201,168,76,0.03); }
        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 600;
        }
        .status-approved { background: rgba(46,204,113,0.15); color: var(--success); }
        .status-pending { background: rgba(243,156,18,0.15); color: #f39c12; }
        .status-rejected { background: rgba(231,76,60,0.15); color: var(--danger); }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: var(--radius);
            text-decoration: none;
            font-weight: 600;
            font-size: 0.8rem;
            border: none;
            cursor: pointer;
        }
        .btn-success { background: var(--success); color: white; }
        .btn-danger { background: var(--danger); color: white; }
        .btn-outline { background: transparent; border: 1px solid var(--border); color: var(--fg); }
        .action-btns { display: flex; gap: 6px; flex-wrap: wrap; }
        .empty-state { text-align: center; padding: 3rem; color: var(--fg-muted); }
        .toast-container {
            position: fixed;
            top: 80px;
            right: 20px;
            z-index: 1000;
        }
        .toast {
            background: var(--bg-card);
            border-radius: var(--radius);
            padding: 12px 20px;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: slideIn 0.3s ease;
            border-left: 3px solid;
        }
        .toast.success { border-left-color: var(--success); }
        .toast.success i { color: var(--success); }
        @keyframes slideIn {
            from { opacity: 0; transform: translateX(100px); }
            to { opacity: 1; transform: translateX(0); }
        }
        @media (max-width: 768px) {
            .sidebar { display: none; }
            .main-content { margin-left: 0; }
        }
    </style>
</head>
<body>
    <div class="toast-container"><?php echo displayToast(); ?></div>
    
    <div class="sidebar">
        <div class="sidebar-header">
            <svg width="50" height="50" viewBox="0 0 100 100">
                <path d="M50 5 L90 20 L90 55 Q90 85 50 97 Q10 85 10 55 L10 20 Z" fill="none" stroke="var(--accent)" stroke-width="3"/>
            </svg>
            <h3>Lycee de Muhura</h3>
        </div>
        <div class="sidebar-nav">
            <a href="admin-dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            <a href="admin-students.php" class="active"><i class="fas fa-users"></i> Students</a>
            <a href="admin-messages.php"><i class="fas fa-envelope"></i> Messages</a>
            <a href="admin-news.php"><i class="fas fa-newspaper"></i> News</a>
            <a href="admin-logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>
    
    <div class="main-content">
        <div class="top-bar">
            <h1>Manage <span>Students</span></h1>
            <a href="admin-dashboard.php" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Back</a>
        </div>
        
        <div class="card">
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>ID</th><th>Name</th><th>Email</th><th>Phone</th><th>Level</th><th>Parent</th><th>Status</th><th>Date</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        <?php if($students->num_rows == 0): ?>
                            <tr><td colspan="9" class="empty-state">No students registered yet</td></tr>
                        <?php else: ?>
                            <?php while($s = $students->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $s['id']; ?></td>
                                <td><?php echo htmlspecialchars($s['first_name'] . ' ' . $s['last_name']); ?></td>
                                <td><?php echo htmlspecialchars($s['email']); ?></td>
                                <td><?php echo htmlspecialchars($s['phone']); ?></td>
                                <td><?php echo $s['level']; ?></td>
                                <td><?php echo htmlspecialchars($s['parent_name']); ?></td>
                                <td><span class="status-badge status-<?php echo $s['status']; ?>"><?php echo ucfirst($s['status']); ?></span></td>
                                <td><?php echo date('M d, Y', strtotime($s['created_at'])); ?></td>
                                <td><div class="action-btns">
                                    <?php if($s['status'] == 'pending'): ?>
                                        <a href="?approve=<?php echo $s['id']; ?>" class="btn btn-success" onclick="return confirm('Approve this student?')"><i class="fas fa-check"></i> Approve</a>
                                        <a href="?reject=<?php echo $s['id']; ?>" class="btn btn-danger" onclick="return confirm('Reject this student?')"><i class="fas fa-times"></i> Reject</a>
                                    <?php endif; ?>
                                    <a href="?delete=<?php echo $s['id']; ?>" class="btn btn-danger" onclick="return confirm('Delete this student?')"><i class="fas fa-trash"></i> Delete</a>
                                </div></td>
                            </tr>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>