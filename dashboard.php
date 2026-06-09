<?php
require_once 'config.php';
requireLogin();

// Handle AJAX requests
if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
    header('Content-Type: application/json');
    
    $action = $_POST['action'] ?? $_GET['action'] ?? '';
    
    switch ($action) {
        case 'get_stats':
            $stats = [];
            $result = $conn->query("SELECT COUNT(*) as total FROM students");
            $stats['total'] = $result->fetch_assoc()['total'];
            
            $result = $conn->query("SELECT COUNT(*) as total FROM students WHERE status = 'Confirmed'");
            $stats['confirmed'] = $result->fetch_assoc()['total'];
            
            $result = $conn->query("SELECT COUNT(*) as total FROM students WHERE status = 'Pending'");
            $stats['pending'] = $result->fetch_assoc()['total'];
            
            $result = $conn->query("SELECT COUNT(*) as total FROM students WHERE status = 'Rejected'");
            $stats['rejected'] = $result->fetch_assoc()['total'];
            
            echo json_encode(['success' => true, 'stats' => $stats]);
            break;
            
        case 'get_students':
            $search = $_GET['search'] ?? '';
            $level = $_GET['level'] ?? '';
            $status = $_GET['status'] ?? '';
            
            $sql = "SELECT * FROM students WHERE 1=1";
            if ($search) {
                $search = $conn->real_escape_string($search);
                $sql .= " AND (name LIKE '%$search%' OR email LIKE '%$search%' OR phone LIKE '%$search%' OR parent_name LIKE '%$search%')";
            }
            if ($level) {
                $level = $conn->real_escape_string($level);
                $sql .= " AND level = '$level'";
            }
            if ($status) {
                $status = $conn->real_escape_string($status);
                $sql .= " AND status = '$status'";
            }
            $sql .= " ORDER BY id DESC";
            
            $result = $conn->query($sql);
            $students = [];
            while ($row = $result->fetch_assoc()) {
                $students[] = $row;
            }
            echo json_encode(['success' => true, 'students' => $students]);
            break;
            
        case 'get_teachers':
            $result = $conn->query("SELECT * FROM teachers ORDER BY id");
            $teachers = [];
            while ($row = $result->fetch_assoc()) {
                $teachers[] = $row;
            }
            echo json_encode(['success' => true, 'teachers' => $teachers]);
            break;
            
        case 'get_class_summary':
            $levels = ['Level 3', 'Level 4', 'Level 5'];
            $summary = [];
            foreach ($levels as $level) {
                $total = $conn->query("SELECT COUNT(*) as count FROM students WHERE level = '$level'")->fetch_assoc()['count'];
                $confirmed = $conn->query("SELECT COUNT(*) as count FROM students WHERE level = '$level' AND status = 'Confirmed'")->fetch_assoc()['count'];
                $pending = $conn->query("SELECT COUNT(*) as count FROM students WHERE level = '$level' AND status = 'Pending'")->fetch_assoc()['count'];
                $rejected = $conn->query("SELECT COUNT(*) as count FROM students WHERE level = '$level' AND status = 'Rejected'")->fetch_assoc()['count'];
                $summary[] = ['level' => $level, 'total' => $total, 'confirmed' => $confirmed, 'pending' => $pending, 'rejected' => $rejected];
            }
            echo json_encode(['success' => true, 'summary' => $summary]);
            break;
            
        case 'add_student':
            $name = $conn->real_escape_string($_POST['name']);
            $dob = $conn->real_escape_string($_POST['dob']);
            $gender = $conn->real_escape_string($_POST['gender']);
            $phone = $conn->real_escape_string($_POST['phone']);
            $email = $conn->real_escape_string($_POST['email']);
            $level = $conn->real_escape_string($_POST['level']);
            $address = $conn->real_escape_string($_POST['address']);
            $parent_name = $conn->real_escape_string($_POST['parent_name']);
            $parent_phone = $conn->real_escape_string($_POST['parent_phone']);
            $prev_school = $conn->real_escape_string($_POST['prev_school']);
            $status = $conn->real_escape_string($_POST['status']);
            $reg_date = date('Y-m-d');
            
            $sql = "INSERT INTO students (name, dob, gender, phone, email, level, address, parent_name, parent_phone, prev_school, status, registration_date) 
                    VALUES ('$name', '$dob', '$gender', '$phone', '$email', '$level', '$address', '$parent_name', '$parent_phone', '$prev_school', '$status', '$reg_date')";
            
            if ($conn->query($sql)) {
                echo json_encode(['success' => true, 'message' => 'Student added successfully', 'id' => $conn->insert_id]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Error: ' . $conn->error]);
            }
            break;
            
        case 'update_student':
            $id = (int)$_POST['id'];
            $name = $conn->real_escape_string($_POST['name']);
            $dob = $conn->real_escape_string($_POST['dob']);
            $gender = $conn->real_escape_string($_POST['gender']);
            $phone = $conn->real_escape_string($_POST['phone']);
            $email = $conn->real_escape_string($_POST['email']);
            $level = $conn->real_escape_string($_POST['level']);
            $address = $conn->real_escape_string($_POST['address']);
            $parent_name = $conn->real_escape_string($_POST['parent_name']);
            $parent_phone = $conn->real_escape_string($_POST['parent_phone']);
            $prev_school = $conn->real_escape_string($_POST['prev_school']);
            $status = $conn->real_escape_string($_POST['status']);
            
            $sql = "UPDATE students SET name='$name', dob='$dob', gender='$gender', phone='$phone', email='$email', 
                    level='$level', address='$address', parent_name='$parent_name', parent_phone='$parent_phone', 
                    prev_school='$prev_school', status='$status' WHERE id=$id";
            
            if ($conn->query($sql)) {
                echo json_encode(['success' => true, 'message' => 'Student updated successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Error: ' . $conn->error]);
            }
            break;
            
        case 'delete_student':
            $id = (int)$_POST['id'];
            $sql = "DELETE FROM students WHERE id=$id";
            if ($conn->query($sql)) {
                echo json_encode(['success' => true, 'message' => 'Student deleted successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Error: ' . $conn->error]);
            }
            break;
            
        case 'confirm_student':
            $id = (int)$_POST['id'];
            $sql = "UPDATE students SET status='Confirmed' WHERE id=$id";
            if ($conn->query($sql)) {
                echo json_encode(['success' => true, 'message' => 'Student confirmed successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Error: ' . $conn->error]);
            }
            break;
            
        case 'add_teacher':
            $name = $conn->real_escape_string($_POST['name']);
            $subject = $conn->real_escape_string($_POST['subject']);
            $level = $conn->real_escape_string($_POST['level']);
            $phone = $conn->real_escape_string($_POST['phone']);
            $email = $conn->real_escape_string($_POST['email']);
            
            $sql = "INSERT INTO teachers (name, subject, level, phone, email) VALUES ('$name', '$subject', '$level', '$phone', '$email')";
            if ($conn->query($sql)) {
                echo json_encode(['success' => true, 'message' => 'Teacher added successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Error: ' . $conn->error]);
            }
            break;
            
        case 'update_teacher':
            $id = (int)$_POST['id'];
            $name = $conn->real_escape_string($_POST['name']);
            $subject = $conn->real_escape_string($_POST['subject']);
            $level = $conn->real_escape_string($_POST['level']);
            $phone = $conn->real_escape_string($_POST['phone']);
            $email = $conn->real_escape_string($_POST['email']);
            
            $sql = "UPDATE teachers SET name='$name', subject='$subject', level='$level', phone='$phone', email='$email' WHERE id=$id";
            if ($conn->query($sql)) {
                echo json_encode(['success' => true, 'message' => 'Teacher updated successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Error: ' . $conn->error]);
            }
            break;
            
        case 'delete_teacher':
            $id = (int)$_POST['id'];
            $sql = "DELETE FROM teachers WHERE id=$id";
            if ($conn->query($sql)) {
                echo json_encode(['success' => true, 'message' => 'Teacher deleted successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Error: ' . $conn->error]);
            }
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Lycee de muhura</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700;900&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        :root {
            --bg: #0a0a0a;
            --bg-elevated: #111111;
            --bg-card: #161616;
            --bg-input: #1a1a1a;
            --fg: #f0ece4;
            --fg-muted: #8a8578;
            --accent: #c9a84c;
            --accent-dim: rgba(201,168,76,0.15);
            --danger: #e74c3c;
            --success: #2ecc71;
            --border: #2a2a2a;
            --radius: 10px;
            --radius-lg: 16px;
            --shadow: 0 8px 32px rgba(0,0,0,0.5);
            --transition: 0.3s cubic-bezier(0.4,0,0.2,1);
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'DM Sans', sans-serif;
            background: var(--bg);
            color: var(--fg);
            min-height: 100vh;
        }
        .dashboard {
            padding: 90px 2rem 40px;
            max-width: 1300px;
            margin: 0 auto;
        }
        .dash-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 16px;
            margin-bottom: 2rem;
        }
        .dash-header h1 {
            font-family: 'Playfair Display', serif;
            font-size: 1.8rem;
        }
        .dash-header h1 span { color: var(--accent); }
        .stats-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
            margin-bottom: 2rem;
        }
        .stat-card {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            padding: 1.5rem;
            display: flex;
            align-items: center;
            gap: 16px;
            transition: var(--transition);
        }
        .stat-card:hover { border-color: var(--border); transform: translateY(-2px); }
        .stat-icon {
            width: 48px; height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            flex-shrink: 0;
        }
        .stat-icon.gold { background: var(--accent-dim); color: var(--accent); }
        .stat-icon.green { background: rgba(46,204,113,0.15); color: var(--success); }
        .stat-icon.red { background: rgba(231,76,60,0.15); color: var(--danger); }
        .stat-icon.blue { background: rgba(52,152,219,0.15); color: #3498db; }
        .stat-value { font-size: 1.6rem; font-weight: 700; line-height: 1; }
        .stat-label { font-size: 0.8rem; color: var(--fg-muted); margin-top: 2px; }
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
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--fg-muted);
        }
        .search-input-wrap input {
            width: 100%;
            background: var(--bg-input);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 12px 16px 12px 40px;
            color: var(--fg);
            font-size: 0.95rem;
            font-family: inherit;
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
            padding: 12px 16px;
            color: var(--fg);
            font-size: 0.95rem;
            font-family: inherit;
            outline: none;
            cursor: pointer;
        }
        .filter-select:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px var(--accent-dim);
        }
        .table-wrap {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            overflow: hidden;
            margin-bottom: 2rem;
        }
        .table-scroll { overflow-x: auto; }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.88rem;
        }
        thead { background: var(--bg-elevated); }
        th {
            padding: 14px 16px;
            text-align: left;
            font-weight: 600;
            color: var(--fg-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-size: 0.78rem;
            border-bottom: 1px solid var(--border);
        }
        td {
            padding: 12px 16px;
            border-bottom: 1px solid var(--border);
            vertical-align: middle;
        }
        tr:last-child td { border-bottom: none; }
        tr:hover td { background: rgba(201,168,76,0.03); }
        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        .badge-pending { background: rgba(243,156,18,0.15); color: #f39c12; }
        .badge-confirmed { background: rgba(46,204,113,0.15); color: var(--success); }
        .badge-rejected { background: rgba(231,76,60,0.15); color: var(--danger); }
        .action-btns { display: flex; gap: 6px; }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            border-radius: var(--radius);
            font-size: 0.9rem;
            font-weight: 600;
            border: none;
            cursor: pointer;
            transition: var(--transition);
            font-family: inherit;
            text-decoration: none;
        }
        .btn-primary { background: var(--accent); color: var(--bg); }
        .btn-primary:hover { background: #d4b35a; transform: translateY(-2px); }
        .btn-outline {
            background: transparent;
            color: var(--fg);
            border: 1px solid var(--border);
        }
        .btn-outline:hover { border-color: var(--accent); color: var(--accent); }
        .btn-danger { background: var(--danger); color: #fff; }
        .btn-success { background: var(--success); color: #fff; }
        .btn-sm { padding: 8px 16px; font-size: 0.82rem; }
        .btn-icon { width: 36px; height: 36px; padding: 0; justify-content: center; }
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            color: var(--fg-muted);
        }
        .empty-state i { font-size: 2.5rem; margin-bottom: 1rem; opacity: 0.3; }
        .modal-overlay {
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.7);
            backdrop-filter: blur(8px);
            z-index: 2000;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 2rem;
        }
        .modal-overlay.active { display: flex; }
        .modal {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            width: 100%;
            max-width: 600px;
            max-height: 90vh;
            overflow-y: auto;
            padding: 2rem;
        }
        .modal h3 {
            font-family: 'Playfair Display', serif;
            font-size: 1.4rem;
            margin-bottom: 1.5rem;
            display: flex;
            justify-content: space-between;
        }
        .close-modal {
            background: none;
            border: none;
            color: var(--fg-muted);
            font-size: 1.2rem;
            cursor: pointer;
            padding: 4px 8px;
        }
        .close-modal:hover { color: var(--fg); background: var(--accent-dim); border-radius: 6px; }
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }
        .form-group {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        .form-group.full { grid-column: 1 / -1; }
        .form-group label {
            font-size: 0.85rem;
            font-weight: 600;
            color: var(--fg-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .form-group input, .form-group select, .form-group textarea {
            background: var(--bg-input);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 10px 14px;
            color: var(--fg);
            font-size: 0.95rem;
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
            margin-top: 10px;
        }
        .toast-container {
            position: fixed;
            top: 80px; right: 20px;
            z-index: 3000;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .toast {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 12px 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 0.9rem;
            box-shadow: var(--shadow);
            animation: slideIn 0.3s ease, slideOut 0.3s ease 2.7s forwards;
        }
        .toast.success { border-left: 3px solid var(--success); }
        .toast.error { border-left: 3px solid var(--danger); }
        .toast.info { border-left: 3px solid var(--accent); }
        @keyframes slideIn {
            from { opacity: 0; transform: translateX(40px); }
            to { opacity: 1; transform: translateX(0); }
        }
        @keyframes slideOut {
            to { opacity: 0; transform: translateX(40px); }
        }
        @media (max-width: 768px) {
            .dashboard { padding: 80px 1rem 30px; }
            .form-grid { grid-template-columns: 1fr; }
            .stats-row { grid-template-columns: 1fr 1fr; }
            .search-bar { flex-direction: column; }
            .dash-header { flex-direction: column; align-items: flex-start; }
        }
        @media (max-width: 480px) {
            .stats-row { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="toast-container" id="toastContainer"></div>
    <div class="modal-overlay" id="modalOverlay">
        <div class="modal" id="modalContent"></div>
    </div>

    <div class="dashboard">
        <div class="dash-header">
            <div>
                <h1>Admin <span>Dashboard</span></h1>
                <p style="color:var(--fg-muted);">Welcome, <?php echo escHtml($_SESSION['admin_username']); ?>!</p>
            </div>
            <div style="display:flex;gap:8px;">
                <button class="btn btn-primary btn-sm" onclick="openAddStudentModal()"><i class="fas fa-user-plus"></i> Add Student</button>
                <a href="logout.php" class="btn btn-outline btn-sm"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>

        <div class="stats-row">
            <div class="stat-card"><div class="stat-icon gold"><i class="fas fa-users"></i></div><div><div class="stat-value" id="statTotal">0</div><div class="stat-label">Total Students</div></div></div>
            <div class="stat-card"><div class="stat-icon green"><i class="fas fa-check-circle"></i></div><div><div class="stat-value" id="statConfirmed">0</div><div class="stat-label">Confirmed</div></div></div>
            <div class="stat-card"><div class="stat-icon red"><i class="fas fa-clock"></i></div><div><div class="stat-value" id="statPending">0</div><div class="stat-label">Pending</div></div></div>
            <div class="stat-card"><div class="stat-icon blue"><i class="fas fa-ban"></i></div><div><div class="stat-value" id="statRejected">0</div><div class="stat-label">Rejected</div></div></div>
        </div>

        <div class="search-bar">
            <div class="search-input-wrap"><i class="fas fa-search"></i><input type="text" id="searchInput" placeholder="Search by name, email, phone, or parent..." onkeyup="loadStudents()"></div>
            <select class="filter-select" id="filterLevel" onchange="loadStudents()"><option value="">All Levels</option><option value="Level 3">Level 3</option><option value="Level 4">Level 4</option><option value="Level 5">Level 5</option></select>
            <select class="filter-select" id="filterStatus" onchange="loadStudents()"><option value="">All Status</option><option value="Pending">Pending</option><option value="Confirmed">Confirmed</option><option value="Rejected">Rejected</option></select>
        </div>

        <div class="table-wrap">
            <div class="table-scroll">
                <table>
                    <thead><tr><th>ID</th><th>Full Name</th><th>Gender</th><th>Level</th><th>Phone</th><th>Email</th><th>Parent</th><th>Status</th><th>Actions</th></tr></thead>
                    <tbody id="studentsTableBody"></tbody>
                </table>
            </div>
            <div class="empty-state" id="emptyState" style="display:none;"><i class="fas fa-inbox"></i><p>No students found.</p></div>
        </div>

        <div class="table-wrap">
            <div style="padding:1rem 1.5rem; display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid var(--border);">
                <h3 style="font-family:'Playfair Display',serif;">Faculty & <span style="color:var(--accent);">Contacts</span></h3>
                <button class="btn btn-primary btn-sm" onclick="openAddTeacherModal()"><i class="fas fa-user-plus"></i> Add Teacher</button>
            </div>
            <div class="table-scroll">
                <table>
                    <thead><tr><th>Teacher</th><th>Subject</th><th>Level</th><th>Phone</th><th>Email</th><th>Actions</th></tr></thead>
                    <tbody id="teachersTableBody"></tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        function showToast(message, type) {
            const container = document.getElementById('toastContainer');
            const toast = document.createElement('div');
            toast.className = 'toast ' + type;
            const icons = { success: 'fa-check-circle', error: 'fa-exclamation-circle', info: 'fa-info-circle' };
            toast.innerHTML = '<i class="fas ' + (icons[type] || icons.info) + '"></i><span>' + message + '</span>';
            container.appendChild(toast);
            setTimeout(() => toast.remove(), 3000);
        }

        function openModal(html) {
            document.getElementById('modalContent').innerHTML = html;
            document.getElementById('modalOverlay').classList.add('active');
        }

        function closeModal() {
            document.getElementById('modalOverlay').classList.remove('active');
        }

        document.getElementById('modalOverlay').addEventListener('click', function(e) {
            if (e.target === this) closeModal();
        });

        async function apiCall(action, data = {}) {
            data.action = action;
            const formData = new URLSearchParams(data);
            const response = await fetch('dashboard.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
                body: formData
            });
            return await response.json();
        }

        async function loadStats() {
            const result = await apiCall('get_stats');
            if (result.success) {
                document.getElementById('statTotal').textContent = result.stats.total;
                document.getElementById('statConfirmed').textContent = result.stats.confirmed;
                document.getElementById('statPending').textContent = result.stats.pending;
                document.getElementById('statRejected').textContent = result.stats.rejected;
            }
        }

        async function loadStudents() {
            const search = document.getElementById('searchInput').value;
            const level = document.getElementById('filterLevel').value;
            const status = document.getElementById('filterStatus').value;
            
            const response = await fetch(`dashboard.php?action=get_students&search=${encodeURIComponent(search)}&level=${encodeURIComponent(level)}&status=${encodeURIComponent(status)}`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            const result = await response.json();
            
            const tbody = document.getElementById('studentsTableBody');
            const emptyState = document.getElementById('emptyState');
            
            if (result.success && result.students.length > 0) {
                emptyState.style.display = 'none';
                tbody.innerHTML = result.students.map(s => `
                    <tr>
                        <td>${s.id}</td>
                        <td><strong>${escapeHtml(s.name)}</strong></td>
                        <td>${escapeHtml(s.gender)}</td>
                        <td>${escapeHtml(s.level)}</td>
                        <td>${escapeHtml(s.phone)}</td>
                        <td>${escapeHtml(s.email)}</td>
                        <td>${escapeHtml(s.parent_name)}</td>
                        <td><span class="badge badge-${s.status.toLowerCase()}">${s.status}</span></td>
                        <td><div class="action-btns">
                            ${s.status === 'Pending' ? '<button class="btn btn-success btn-sm btn-icon" onclick="confirmStudent(' + s.id + ')"><i class="fas fa-check"></i></button>' : ''}
                            <button class="btn btn-primary btn-sm btn-icon" onclick="editStudent(' + s.id + ')"><i class="fas fa-edit"></i></button>
                            <button class="btn btn-danger btn-sm btn-icon" onclick="deleteStudent(' + s.id + ')"><i class="fas fa-trash"></i></button>
                        </div></td>
                    </tr>
                `).join('');
            } else {
                emptyState.style.display = 'block';
                tbody.innerHTML = '';
            }
        }

        async function loadTeachers() {
            const result = await apiCall('get_teachers');
            if (result.success) {
                const tbody = document.getElementById('teachersTableBody');
                tbody.innerHTML = result.teachers.map(t => `
                    <tr>
                        <td><strong>${escapeHtml(t.name)}</strong></td>
                        <td>${escapeHtml(t.subject)}</td>
                        <td>${escapeHtml(t.level)}</td>
                        <td>${escapeHtml(t.phone)}</td>
                        <td>${escapeHtml(t.email)}</td>
                        <td><div class="action-btns">
                            <button class="btn btn-primary btn-sm btn-icon" onclick="editTeacher(${t.id})"><i class="fas fa-edit"></i></button>
                            <button class="btn btn-danger btn-sm btn-icon" onclick="deleteTeacher(${t.id})"><i class="fas fa-trash"></i></button>
                        </div></td>
                    </tr>
                `).join('');
            }
        }

        async function confirmStudent(id) {
            const result = await apiCall('confirm_student', { id: id });
            if (result.success) {
                showToast(result.message, 'success');
                loadStats();
                loadStudents();
            } else {
                showToast(result.message, 'error');
            }
        }

        async function deleteStudent(id) {
            if (confirm('Are you sure you want to delete this student?')) {
                const result = await apiCall('delete_student', { id: id });
                if (result.success) {
                    showToast(result.message, 'success');
                    loadStats();
                    loadStudents();
                } else {
                    showToast(result.message, 'error');
                }
            }
        }

        function openAddStudentModal() {
            openModal(`
                <h3>Add New Student <button class="close-modal" onclick="closeModal()"><i class="fas fa-times"></i></button></h3>
                <form onsubmit="addStudent(event)">
                    <div class="form-grid">
                        <div class="form-group"><label>Full Name</label><input type="text" id="addName" required></div>
                        <div class="form-group"><label>Date of Birth</label><input type="date" id="addDob" required></div>
                        <div class="form-group"><label>Gender</label><select id="addGender" required><option value="Male">Male</option><option value="Female">Female</option></select></div>
                        <div class="form-group"><label>Phone</label><input type="text" id="addPhone" required></div>
                        <div class="form-group"><label>Email</label><input type="email" id="addEmail" required></div>
                        <div class="form-group"><label>Level</label><select id="addLevel" required><option value="Level 3">Level 3</option><option value="Level 4">Level 4</option><option value="Level 5">Level 5</option></select></div>
                        <div class="form-group full"><label>Address</label><input type="text" id="addAddress" required></div>
                        <div class="form-group"><label>Parent Name</label><input type="text" id="addParentName" required></div>
                        <div class="form-group"><label>Parent Phone</label><input type="text" id="addParentPhone" required></div>
                        <div class="form-group full"><label>Previous School</label><input type="text" id="addPrevSchool" required></div>
                        <div class="form-group full"><label>Status</label><select id="addStatus"><option value="Pending">Pending</option><option value="Confirmed">Confirmed</option><option value="Rejected">Rejected</option></select></div>
                        <div class="form-actions"><button type="submit" class="btn btn-primary btn-sm">Add Student</button><button type="button" class="btn btn-outline btn-sm" onclick="closeModal()">Cancel</button></div>
                    </div>
                </form>
            `);
        }

        async function addStudent(e) {
            e.preventDefault();
            const data = {
                name: document.getElementById('addName').value,
                dob: document.getElementById('addDob').value,
                gender: document.getElementById('addGender').value,
                phone: document.getElementById('addPhone').value,
                email: document.getElementById('addEmail').value,
                level: document.getElementById('addLevel').value,
                address: document.getElementById('addAddress').value,
                parent_name: document.getElementById('addParentName').value,
                parent_phone: document.getElementById('addParentPhone').value,
                prev_school: document.getElementById('addPrevSchool').value,
                status: document.getElementById('addStatus').value
            };
            const result = await apiCall('add_student', data);
            if (result.success) {
                showToast(result.message, 'success');
                closeModal();
                loadStats();
                loadStudents();
            } else {
                showToast(result.message, 'error');
            }
        }

        async function editStudent(id) {
            const response = await fetch(`dashboard.php?action=get_students`, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            const result = await response.json();
            const student = result.students.find(s => s.id == id);
            if (!student) return;
            
            openModal(`
                <h3>Edit Student <button class="close-modal" onclick="closeModal()"><i class="fas fa-times"></i></button></h3>
                <form onsubmit="updateStudent(event, ${id})">
                    <div class="form-grid">
                        <div class="form-group"><label>Full Name</label><input type="text" id="editName" value="${escapeHtml(student.name)}" required></div>
                        <div class="form-group"><label>Date of Birth</label><input type="date" id="editDob" value="${student.dob}" required></div>
                        <div class="form-group"><label>Gender</label><select id="editGender" required><option value="Male" ${student.gender === 'Male' ? 'selected' : ''}>Male</option><option value="Female" ${student.gender === 'Female' ? 'selected' : ''}>Female</option></select></div>
                        <div class="form-group"><label>Phone</label><input type="text" id="editPhone" value="${escapeHtml(student.phone)}" required></div>
                        <div class="form-group"><label>Email</label><input type="email" id="editEmail" value="${escapeHtml(student.email)}" required></div>
                        <div class="form-group"><label>Level</label><select id="editLevel" required><option value="Level 3" ${student.level === 'Level 3' ? 'selected' : ''}>Level 3</option><option value="Level 4" ${student.level === 'Level 4' ? 'selected' : ''}>Level 4</option><option value="Level 5" ${student.level === 'Level 5' ? 'selected' : ''}>Level 5</option></select></div>
                        <div class="form-group full"><label>Address</label><input type="text" id="editAddress" value="${escapeHtml(student.address)}" required></div>
                        <div class="form-group"><label>Parent Name</label><input type="text" id="editParentName" value="${escapeHtml(student.parent_name)}" required></div>
                        <div class="form-group"><label>Parent Phone</label><input type="text" id="editParentPhone" value="${escapeHtml(student.parent_phone)}" required></div>
                        <div class="form-group full"><label>Previous School</label><input type="text" id="editPrevSchool" value="${escapeHtml(student.prev_school)}" required></div>
                        <div class="form-group full"><label>Status</label><select id="editStatus"><option value="Pending" ${student.status === 'Pending' ? 'selected' : ''}>Pending</option><option value="Confirmed" ${student.status === 'Confirmed' ? 'selected' : ''}>Confirmed</option><option value="Rejected" ${student.status === 'Rejected' ? 'selected' : ''}>Rejected</option></select></div>
                        <div class="form-actions"><button type="submit" class="btn btn-primary btn-sm">Save Changes</button><button type="button" class="btn btn-outline btn-sm" onclick="closeModal()">Cancel</button></div>
                    </div>
                </form>
            `);
        }

        async function updateStudent(e, id) {
            e.preventDefault();
            const data = {
                id: id,
                name: document.getElementById('editName').value,
                dob: document.getElementById('editDob').value,
                gender: document.getElementById('editGender').value,
                phone: document.getElementById('editPhone').value,
                email: document.getElementById('editEmail').value,
                level: document.getElementById('editLevel').value,
                address: document.getElementById('editAddress').value,
                parent_name: document.getElementById('editParentName').value,
                parent_phone: document.getElementById('editParentPhone').value,
                prev_school: document.getElementById('editPrevSchool').value,
                status: document.getElementById('editStatus').value
            };
            const result = await apiCall('update_student', data);
            if (result.success) {
                showToast(result.message, 'success');
                closeModal();
                loadStudents();
                loadStats();
            } else {
                showToast(result.message, 'error');
            }
        }

        function openAddTeacherModal() {
            openModal(`
                <h3>Add New Teacher <button class="close-modal" onclick="closeModal()"><i class="fas fa-times"></i></button></h3>
                <form onsubmit="addTeacher(event)">
                    <div class="form-grid">
                        <div class="form-group full"><label>Name</label><input type="text" id="addTeacherName" required></div>
                        <div class="form-group"><label>Subject</label><input type="text" id="addTeacherSubject" required></div>
                        <div class="form-group"><label>Level</label><select id="addTeacherLevel" required><option value="Level 3">Level 3</option><option value="Level 4">Level 4</option><option value="Level 5">Level 5</option><option value="Level 4, 5">Level 4, 5</option><option value="All Levels">All Levels</option></select></div>
                        <div class="form-group"><label>Phone</label><input type="text" id="addTeacherPhone" required></div>
                        <div class="form-group"><label>Email</label><input type="email" id="addTeacherEmail" required></div>
                        <div class="form-actions"><button type="submit" class="btn btn-primary btn-sm">Add Teacher</button><button type="button" class="btn btn-outline btn-sm" onclick="closeModal()">Cancel</button></div>
                    </div>
                </form>
            `);
        }

        async function addTeacher(e) {
            e.preventDefault();
            const data = {
                name: document.getElementById('addTeacherName').value,
                subject: document.getElementById('addTeacherSubject').value,
                level: document.getElementById('addTeacherLevel').value,
                phone: document.getElementById('addTeacherPhone').value,
                email: document.getElementById('addTeacherEmail').value
            };
            const result = await apiCall('add_teacher', data);
            if (result.success) {
                showToast(result.message, 'success');
                closeModal();
                loadTeachers();
            } else {
                showToast(result.message, 'error');
            }
        }

        async function editTeacher(id) {
            const result = await apiCall('get_teachers');
            const teacher = result.teachers.find(t => t.id == id);
            if (!teacher) return;
            
            openModal(`
                <h3>Edit Teacher <button class="close-modal" onclick="closeModal()"><i class="fas fa-times"></i></button></h3>
                <form onsubmit="updateTeacher(event, ${id})">
                    <div class="form-grid">
                        <div class="form-group full"><label>Name</label><input type="text" id="editTeacherName" value="${escapeHtml(teacher.name)}" required></div>
                        <div class="form-group"><label>Subject</label><input type="text" id="editTeacherSubject" value="${escapeHtml(teacher.subject)}" required></div>
                        <div class="form-group"><label>Level</label><select id="editTeacherLevel" required><option value="Level 3" ${teacher.level === 'Level 3' ? 'selected' : ''}>Level 3</option><option value="Level 4" ${teacher.level === 'Level 4' ? 'selected' : ''}>Level 4</option><option value="Level 5" ${teacher.level === 'Level 5' ? 'selected' : ''}>Level 5</option><option value="Level 4, 5" ${teacher.level === 'Level 4, 5' ? 'selected' : ''}>Level 4, 5</option><option value="All Levels" ${teacher.level === 'All Levels' ? 'selected' : ''}>All Levels</option></select></div>
                        <div class="form-group"><label>Phone</label><input type="text" id="editTeacherPhone" value="${escapeHtml(teacher.phone)}" required></div>
                        <div class="form-group"><label>Email</label><input type="email" id="editTeacherEmail" value="${escapeHtml(teacher.email)}" required></div>
                        <div class="form-actions"><button type="submit" class="btn btn-primary btn-sm">Save Changes</button><button type="button" class="btn btn-outline btn-sm" onclick="closeModal()">Cancel</button></div>
                    </div>
                </form>
            `);
        }

        async function updateTeacher(e, id) {
            e.preventDefault();
            const data = {
                id: id,
                name: document.getElementById('editTeacherName').value,
                subject: document.getElementById('editTeacherSubject').value,
                level: document.getElementById('editTeacherLevel').value,
                phone: document.getElementById('editTeacherPhone').value,
                email: document.getElementById('editTeacherEmail').value
            };
            const result = await apiCall('update_teacher', data);
            if (result.success) {
                showToast(result.message, 'success');
                closeModal();
                loadTeachers();
            } else {
                showToast(result.message, 'error');
            }
        }

        async function deleteTeacher(id) {
            if (confirm('Are you sure you want to delete this teacher?')) {
                const result = await apiCall('delete_teacher', { id: id });
                if (result.success) {
                    showToast(result.message, 'success');
                    loadTeachers();
                } else {
                    showToast(result.message, 'error');
                }
            }
        }

        function escapeHtml(str) {
            const div = document.createElement('div');
            div.textContent = str;
            return div.innerHTML;
        }

        // Initial load
        loadStats();
        loadStudents();
        loadTeachers();
        setInterval(() => { loadStats(); }, 30000);
    </script>
</body>
</html>