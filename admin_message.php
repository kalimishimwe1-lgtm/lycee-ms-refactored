<?php
require_once 'config.php';
requireAdminLogin();

if(isset($_POST['reply'])) {
    $id=(int)$_POST['msg_id'];
    $reply=sanitize($_POST['reply_text']);
    $stmt=$conn->prepare("UPDATE messages SET admin_reply=?, status='replied', replied_at=NOW() WHERE id=?");
    $stmt->bind_param("si",$reply,$id);
    $stmt->execute();
    showToast("Reply sent");
    redirect('admin-messages.php');
}
if(isset($_GET['mark_read'])){$id=(int)$_GET['mark_read'];$conn->query("UPDATE messages SET status='read' WHERE id=$id");redirect('admin-messages.php');}
if(isset($_GET['delete'])){$id=(int)$_GET['delete'];$conn->query("DELETE FROM messages WHERE id=$id");showToast("Deleted");redirect('admin-messages.php');}

$messages=$conn->query("SELECT * FROM messages ORDER BY created_at DESC")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html>
<head><title>Messages - Admin</title><link href="https://fonts.googleapis.com/css2?family=Playfair+Display&family=DM+Sans&display=swap" rel="stylesheet"><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"><style>
*{margin:0;padding:0;box-sizing:border-box}body{font-family:'DM Sans',sans-serif;background:#0a0a0a;color:#f0ece4}
.sidebar{width:280px;background:#161616;border-right:1px solid #2a2a2a;position:fixed;left:0;top:0;bottom:0}.sidebar-header{padding:1.5rem;text-align:center}.sidebar-header h3{font-family:'Playfair Display',serif;color:#c9a84c}
.sidebar-nav a{display:flex;gap:12px;padding:12px 1.5rem;color:#8a8578;text-decoration:none}.sidebar-nav a:hover,.sidebar-nav a.active{background:rgba(201,168,76,0.1);color:#c9a84c}
.main-content{margin-left:280px;padding:1.5rem}.top-bar{display:flex;justify-content:space-between;border-bottom:1px solid #2a2a2a;padding-bottom:1rem;margin-bottom:2rem}
.card{background:#161616;border:1px solid #2a2a2a;border-radius:16px;margin-bottom:1rem;padding:1rem}.msg-unread{background:rgba(201,168,76,0.05);border-left:3px solid #c9a84c}
.btn{display:inline-flex;gap:6px;padding:6px 12px;border-radius:8px;text-decoration:none;font-size:0.75rem}.btn-primary{background:#c9a84c;color:#0a0a0a}.btn-outline{background:transparent;border:1px solid #2a2a2a;color:#f0ece4}.btn-danger{background:#e74c3c;color:#fff}
.reply-form{display:none;margin-top:1rem}textarea{width:100%;padding:10px;background:#1a1a1a;border:1px solid #2a2a2a;color:white;border-radius:10px}
.admin-reply{background:rgba(46,204,113,0.1);padding:10px;border-radius:10px;margin-top:10px}
.toast-container{position:fixed;top:80px;right:20px;z-index:2000}
@media(max-width:768px){.sidebar{display:none}.main-content{margin-left:0}}
</style></head>
<body>
<div class="toast-container"><?= displayToast() ?></div>
<div class="sidebar"><div class="sidebar-header"><h3>Admin Panel</h3></div><div class="sidebar-nav"><a href="admin-dashboard.php">Dashboard</a><a href="admin-students.php">Students</a><a href="admin-messages.php" class="active">Messages</a><a href="admin-logout.php">Logout</a></div></div>
<div class="main-content"><div class="top-bar"><h1>User <span style="color:#c9a84c">Messages</span></h1><a href="admin-dashboard.php" class="btn btn-outline">Back</a></div>
<?php if(!$messages): ?><div class="card">No messages yet.</div><?php else: foreach($messages as $m): ?>
<div class="card <?= ($m['status']=='unread')?'msg-unread':'' ?>">
    <div><strong><?= htmlspecialchars($m['name']) ?></strong> <?= $m['email']?'('.$m['email'].')':'' ?> <span style="float:right"><?= $m['created_at'] ?></span></div>
    <div style="margin-top:10px"><?= nl2br(htmlspecialchars($m['message'])) ?></div>
    <?php if($m['admin_reply']): ?><div class="admin-reply"><strong><i class="fas fa-reply"></i> Your reply:</strong><br><?= nl2br(htmlspecialchars($m['admin_reply'])) ?></div><?php endif; ?>
    <div style="margin-top:10px">
        <?php if($m['status']=='unread'): ?><a href="?mark_read=<?= $m['id'] ?>" class="btn btn-outline">Mark Read</a><?php endif; ?>
        <button onclick="toggleReply(<?= $m['id'] ?>)" class="btn btn-primary">Reply</button>
        <a href="?delete=<?= $m['id'] ?>" class="btn btn-danger" onclick="return confirm('Delete?')">Delete</a>
        <div id="replyForm<?= $m['id'] ?>" class="reply-form"><form method="POST"><input type="hidden" name="msg_id" value="<?= $m['id'] ?>"><textarea name="reply_text" rows="3" placeholder="Type reply..."></textarea><button type="submit" name="reply" class="btn btn-primary">Send Reply</button> <button type="button" onclick="toggleReply(<?= $m['id'] ?>)" class="btn btn-outline">Cancel</button></form></div>
    </div>
</div>
<?php endforeach; endif; ?>
<script>function toggleReply(id){var f=document.getElementById('replyForm'+id);f.style.display=(f.style.display=='none'||f.style.display=='')?'block':'none';}</script>
</body>
</html>