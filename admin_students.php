<?php
require_once 'config.php';
requireAdminLogin();

if(isset($_GET['approve'])){$id=(int)$_GET['approve'];$conn->query("UPDATE students SET status='approved' WHERE id=$id");showToast("Student approved");redirect('admin-students.php');}
if(isset($_GET['reject'])){$id=(int)$_GET['reject'];$conn->query("UPDATE students SET status='rejected' WHERE id=$id");showToast("Student rejected");redirect('admin-students.php');}
if(isset($_GET['delete'])){$id=(int)$_GET['delete'];$conn->query("DELETE FROM students WHERE id=$id");showToast("Student deleted");redirect('admin-students.php');}
$students = getAllStudents();
?>
<!DOCTYPE html>
<html>
<head><title>Manage Students</title><link href="https://fonts.googleapis.com/css2?family=Playfair+Display&family=DM+Sans&display=swap" rel="stylesheet"><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"><style>
*{margin:0;padding:0;box-sizing:border-box}body{font-family:'DM Sans',sans-serif;background:#0a0a0a;color:#f0ece4}
.sidebar{width:280px;background:#161616;border-right:1px solid #2a2a2a;position:fixed;left:0;top:0;bottom:0}
.sidebar-header{padding:1.5rem;text-align:center}.sidebar-header h3{font-family:'Playfair Display',serif;color:#c9a84c}
.sidebar-nav a{display:flex;gap:12px;padding:12px 1.5rem;color:#8a8578;text-decoration:none}.sidebar-nav a:hover,.sidebar-nav a.active{background:rgba(201,168,76,0.1);color:#c9a84c}
.main-content{margin-left:280px;padding:1.5rem}.top-bar{display:flex;justify-content:space-between;border-bottom:1px solid #2a2a2a;padding-bottom:1rem;margin-bottom:2rem}
.card{background:#161616;border:1px solid #2a2a2a;border-radius:16px;overflow:hidden}.card-header{padding:1rem 1.5rem;border-bottom:1px solid #2a2a2a}
table{width:100%;border-collapse:collapse}th,td{padding:12px 16px;text-align:left;border-bottom:1px solid #2a2a2a}
.status-badge{padding:4px 12px;border-radius:20px;font-size:0.7rem}.status-approved{background:rgba(46,204,113,0.15);color:#2ecc71}.status-pending{background:rgba(243,156,18,0.15);color:#f39c12}.status-rejected{background:rgba(231,76,60,0.15);color:#e74c3c}
.btn{display:inline-flex;gap:6px;padding:6px 12px;border-radius:8px;text-decoration:none;font-size:0.75rem}.btn-success{background:#2ecc71;color:#fff}.btn-danger{background:#e74c3c;color:#fff}.btn-info{background:#3498db;color:#fff}
.toast-container{position:fixed;top:80px;right:20px;z-index:2000}.toast{background:#161616;border-radius:10px;padding:12px 20px;border-left:3px solid #2ecc71}
@media(max-width:768px){.sidebar{display:none}.main-content{margin-left:0}}
</style></head>
<body>
<div class="toast-container"><?= displayToast() ?></div>
<div class="sidebar"><div class="sidebar-header"><h3>Admin Panel</h3></div><div class="sidebar-nav"><a href="admin-dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a><a href="admin-students.php" class="active"><i class="fas fa-users"></i> Students</a><a href="admin-messages.php"><i class="fas fa-envelope"></i> Messages</a><a href="admin-logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></div></div>
<div class="main-content"><div class="top-bar"><h1>Manage <span style="color:#c9a84c">Students</span></h1><a href="admin-logout.php" class="btn btn-danger">Logout</a></div>
<div class="card"><div class="card-header"><h3>All Students</h3></div><div class="table-wrap"><table><thead><tr><th>ID</th><th>Reg Code</th><th>Name</th><th>Email</th><th>Level</th><th>Parent</th><th>Status</th><th>Actions</th></tr></thead>
<tbody><?php foreach($students as $s): ?><tr><td><?= $s['id'] ?></td><td><?= $s['registration_code'] ?></td><td><?= htmlspecialchars($s['first_name'].' '.$s['last_name']) ?></td><td><?= htmlspecialchars($s['email']) ?></td><td><?= $s['level'] ?></td><td><?= htmlspecialchars($s['parent_name']) ?></td><td><span class="status-badge status-<?= $s['status'] ?>"><?= ucfirst($s['status']) ?></span></td>
<td><?php if($s['status']=='pending'): ?><a href="?approve=<?= $s['id'] ?>" class="btn btn-success" onclick="return confirm('Approve?')"><i class="fas fa-check"></i> Approve</a> <a href="?reject=<?= $s['id'] ?>" class="btn btn-danger" onclick="return confirm('Reject?')"><i class="fas fa-times"></i> Reject</a> <?php endif; ?>
<a href="student-details.php?id=<?= $s['id'] ?>" class="btn btn-info" target="_blank"><i class="fas fa-print"></i> Print</a>
<a href="?delete=<?= $s['id'] ?>" class="btn btn-danger" onclick="return confirm('Delete permanently?')"><i class="fas fa-trash"></i> Delete</a></td></tr><?php endforeach; ?></tbody></table></div></div></div>
</body>
</html>