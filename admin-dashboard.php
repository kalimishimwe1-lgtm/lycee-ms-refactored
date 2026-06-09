<?php
require_once 'config.php';
requireAdminLogin();

$admin_name = $_SESSION['admin_name'] ?? $_SESSION['admin_username'];
$total = getTotalStudents();
$pending = getPendingStudents();
$approved = getApprovedStudents();
$unread = getUnreadMessages();

$recent = $conn->query("SELECT * FROM students ORDER BY created_at DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard - Lycee de Muhura</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=DM+Sans&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        *{margin:0;padding:0;box-sizing:border-box}body{font-family:'DM Sans',sans-serif;background:#0a0a0a;color:#f0ece4}
        .sidebar{width:280px;background:#161616;border-right:1px solid #2a2a2a;position:fixed;left:0;top:0;bottom:0}
        .sidebar-header{padding:1.5rem;text-align:center;border-bottom:1px solid #2a2a2a}.sidebar-header h3{font-family:'Playfair Display',serif;color:#c9a84c}
        .sidebar-nav a{display:flex;gap:12px;padding:12px 1.5rem;color:#8a8578;text-decoration:none}.sidebar-nav a:hover,.sidebar-nav a.active{background:rgba(201,168,76,0.1);color:#c9a84c}
        .main-content{margin-left:280px;padding:1.5rem}.top-bar{display:flex;justify-content:space-between;border-bottom:1px solid #2a2a2a;padding-bottom:1rem;margin-bottom:2rem}
        .stats-row{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:1rem;margin-bottom:2rem}
        .stat-card{background:#161616;border:1px solid #2a2a2a;border-radius:16px;padding:1.2rem;display:flex;gap:1rem}
        .stat-icon{width:50px;height:50px;background:rgba(201,168,76,0.15);border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:1.3rem;color:#c9a84c}
        .stat-value{font-size:1.8rem;font-weight:700}.stat-label{font-size:0.75rem;color:#8a8578}
        .card{background:#161616;border:1px solid #2a2a2a;border-radius:16px;overflow:hidden}
        .card-header{padding:1rem 1.5rem;border-bottom:1px solid #2a2a2a;display:flex;justify-content:space-between}
        table{width:100%;border-collapse:collapse}th,td{padding:12px 16px;text-align:left;border-bottom:1px solid #2a2a2a}
        .status-badge{display:inline-block;padding:4px 12px;border-radius:20px;font-size:0.7rem}.status-approved{background:rgba(46,204,113,0.15);color:#2ecc71}.status-pending{background:rgba(243,156,18,0.15);color:#f39c12}
        .btn{display:inline-flex;gap:8px;padding:6px 12px;border-radius:8px;text-decoration:none;font-size:0.75rem}.btn-outline{background:transparent;border:1px solid #2a2a2a;color:#f0ece4}.logout-btn{background:rgba(231,76,60,0.15);color:#e74c3c;padding:8px 16px;border-radius:10px}
        .toast-container{position:fixed;top:80px;right:20px;z-index:2000}.toast{background:#161616;border-radius:10px;padding:12px 20px;border-left:3px solid #2ecc71;margin-bottom:10px}
        @media(max-width:768px){.sidebar{display:none}.main-content{margin-left:0}}
    </style>
</head>
<body>
<div class="toast-container"><?= displayToast() ?></div>
<div class="sidebar">
    <div class="sidebar-header"><svg width="50" height="50" viewBox="0 0 100 100"><path d="M50 5 L90 20 L90 55 Q90 85 50 97 Q10 85 10 55 L10 20 Z" fill="none" stroke="#c9a84c" stroke-width="3"/></svg><h3>Lycee Admin</h3></div>
    <div class="sidebar-nav">
        <a href="admin-dashboard.php" class="active"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
        <a href="admin-students.php"><i class="fas fa-users"></i> Students</a>
        <a href="admin-messages.php"><i class="fas fa-envelope"></i> Messages <?php if($unread>0): ?><span style="background:#e74c3c;color:white;padding:2px 8px;border-radius:20px"><?= $unread ?></span><?php endif; ?></a>
        <a href="admin-logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
</div>
<div class="main-content">
    <div class="top-bar"><h1>Admin <span style="color:#c9a84c">Dashboard</span></h1><a href="admin-logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a></div>
    <div class="stats-row">
        <div class="stat-card"><div class="stat-icon"><i class="fas fa-users"></i></div><div><div class="stat-value"><?= $total ?></div><div class="stat-label">Total Students</div></div></div>
        <div class="stat-card"><div class="stat-icon"><i class="fas fa-check-circle"></i></div><div><div class="stat-value"><?= $approved ?></div><div class="stat-label">Approved</div></div></div>
        <div class="stat-card"><div class="stat-icon"><i class="fas fa-clock"></i></div><div><div class="stat-value"><?= $pending ?></div><div class="stat-label">Pending</div></div></div>
        <div class="stat-card"><div class="stat-icon"><i class="fas fa-envelope"></i></div><div><div class="stat-value"><?= $unread ?></div><div class="stat-label">Unread Msg</div></div></div>
    </div>
    <div class="card"><div class="card-header"><h3><i class="fas fa-user-plus"></i> Recent Registrations</h3><a href="admin-students.php" class="btn btn-outline">View all</a></div>
    <div class="table-wrap"><table><thead><tr><th>Name</th><th>Email</th><th>Level</th><th>Status</th><th>Date</th></tr></thead>
    <tbody><?php foreach($recent as $s): ?><tr><td><?= htmlspecialchars($s['first_name'].' '.$s['last_name']) ?></td><td><?= htmlspecialchars($s['email']) ?></td><td><?= $s['level'] ?></td><td><span class="status-badge status-<?= $s['status'] ?>"><?= ucfirst($s['status']) ?></span></td><td><?= date('M d, Y',strtotime($s['created_at'])) ?></td></tr><?php endforeach; ?></tbody></table></div></div>
</div>
</body>
</html>