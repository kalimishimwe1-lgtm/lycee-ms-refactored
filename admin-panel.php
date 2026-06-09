<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: login.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "lycee_admin_db");
if ($conn->connect_error) die("DB error");

// Reply to chat
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reply_msg'])) {
    $reply = htmlspecialchars($_POST['reply_text']);
    $msg_id = intval($_POST['msg_id']);
    $conn->query("INSERT INTO chat_messages (sender_name, message, sent_at, is_from_admin) VALUES ('Admin', '$reply', NOW(), 1)");
    header("Location: admin_panel.php");
    exit();
}

// Delete comment
if (isset($_GET['del_comment'])) {
    $conn->query("DELETE FROM site_comments WHERE id = " . intval($_GET['del_comment']));
    header("Location: admin_panel.php");
    exit();
}

// Delete chat
if (isset($_GET['del_chat'])) {
    $conn->query("DELETE FROM chat_messages WHERE id = " . intval($_GET['del_chat']));
    header("Location: admin_panel.php");
    exit();
}

$comments = $conn->query("SELECT * FROM site_comments ORDER BY date_posted DESC");
$chats = $conn->query("SELECT * FROM chat_messages ORDER BY sent_at DESC");
$totalComments = $conn->query("SELECT COUNT(*) as c FROM site_comments")->fetch_assoc()['c'];
$totalChats = $conn->query("SELECT COUNT(*) as c FROM chat_messages")->fetch_assoc()['c'];
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Admin Panel - Lycee de Muhura</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { font-family: 'DM Sans', sans-serif; background: #f3f4f6; }
    .sidebar {
        width: 270px;
        background: #0f2e2e;
        position: fixed;
        height: 100%;
        padding: 30px 20px;
        color: white;
    }
    .sidebar h2 { font-family: 'Playfair Display', serif; margin: 15px 0 30px; text-align: center; }
    .sidebar a {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 12px 15px;
        color: #d1d5db;
        text-decoration: none;
        border-radius: 12px;
        margin-bottom: 8px;
        transition: 0.3s;
    }
    .sidebar a:hover { background: rgba(201,168,76,0.2); color: #c9a84c; }
    .logout-link {
        position: absolute;
        bottom: 30px;
        left: 20px;
        right: 20px;
        background: rgba(201,168,76,0.15);
        text-align: center;
    }
    .main {
        margin-left: 270px;
        padding: 30px;
    }
    .header {
        background: white;
        padding: 20px 25px;
        border-radius: 20px;
        display: flex;
        justify-content: space-between;
        margin-bottom: 30px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.05);
    }
    .stats {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px,1fr));
        gap: 20px;
        margin-bottom: 30px;
    }
    .stat {
        background: white;
        padding: 20px;
        border-radius: 20px;
        display: flex;
        align-items: center;
        gap: 15px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.05);
    }
    .stat-icon {
        width: 50px;
        height: 50px;
        background: rgba(201,168,76,0.1);
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
        color: #c9a84c;
    }
    .stat-num { font-size: 1.8rem; font-weight: 700; color: #1f2937; }
    .card {
        background: white;
        border-radius: 20px;
        padding: 25px;
        margin-bottom: 30px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.05);
    }
    .card h3 {
        border-left: 4px solid #c9a84c;
        padding-left: 15px;
        margin-bottom: 20px;
    }
    table { width: 100%; border-collapse: collapse; }
    th, td { padding: 12px; text-align: left; border-bottom: 1px solid #e5e7eb; }
    th { background: #fef9e6; }
    .btn-del {
        background: #dc2626;
        color: white;
        border: none;
        padding: 5px 12px;
        border-radius: 8px;
        cursor: pointer;
        text-decoration: none;
        display: inline-block;
        font-size: 0.75rem;
    }
    .reply-box {
        display: flex;
        gap: 6px;
    }
    .reply-box input {
        padding: 5px 10px;
        border: 1px solid #d1d5db;
        border-radius: 8px;
    }
    .reply-box button {
        background: #10b981;
        color: white;
        border: none;
        padding: 5px 12px;
        border-radius: 8px;
        cursor: pointer;
    }
    .badge {
        padding: 3px 8px;
        border-radius: 30px;
        font-size: 0.7rem;
    }
    .badge-admin { background: #c9a84c; color: #0f2e2e; }
    .badge-user { background: #6b7280; color: white; }
</style>
</head>
<body>
<div class="sidebar">
    <div style="text-align:center">
        <svg viewBox="0 0 100 100" width="45" height="45">
            <path d="M50 5 L90 20 L90 55 Q90 85 50 97 Q10 85 10 55 L10 20 Z" fill="none" stroke="#c9a84c" stroke-width="2"/>
            <path d="M50 38 L30 28 L35 35 L50 42 Z" fill="#c9a84c" opacity="0.9"/>
            <path d="M50 38 L70 28 L65 35 L50 42 Z" fill="#c9a84c" opacity="0.9"/>
            <ellipse cx="50" cy="48" rx="5" ry="8" fill="#c9a84c"/>
            <circle cx="50" cy="36" r="4" fill="#c9a84c"/>
        </svg>
        <h2>Admin Panel</h2>
    </div>
    <a href="#"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
    <a href="#comments"><i class="fas fa-comments"></i> Comments</a>
    <a href="#chat"><i class="fas fa-comment-dots"></i> Chat</a>
    <a href="logout.php" class="logout-link"><i class="fas fa-sign-out-alt"></i> Logout</a>
</div>

<div class="main">
    <div class="header">
        <h1><i class="fas fa-tachometer-alt"></i> Dashboard</h1>
        <div><i class="fas fa-user-circle"></i> <?php echo $_SESSION['admin_user']; ?></div>
    </div>

    <div class="stats">
        <div class="stat"><div class="stat-icon"><i class="fas fa-comments"></i></div><div><div class="stat-num"><?php echo $totalComments; ?></div><div>Total Comments</div></div></div>
        <div class="stat"><div class="stat-icon"><i class="fas fa-comment-dots"></i></div><div><div class="stat-num"><?php echo $totalChats; ?></div><div>Chat Messages</div></div></div>
    </div>

    <div class="card" id="comments">
        <h3><i class="fas fa-comments"></i> All Comments</h3>
        <div style="overflow-x:auto">
            <table>
                <thead><tr><th>ID</th><th>Name</th><th>Comment</th><th>Date</th><th></th></tr></thead>
                <tbody>
                    <?php while($c = $comments->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $c['id']; ?></td>
                        <td><?php echo htmlspecialchars($c['name']); ?></td>
                        <td><?php echo htmlspecialchars(substr($c['comment'],0,100)); ?></td>
                        <td><?php echo $c['date_posted']; ?></td>
                        <td><a href="?del_comment=<?php echo $c['id']; ?>" class="btn-del" onclick="return confirm('Delete comment?')"><i class="fas fa-trash"></i> Delete</a></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card" id="chat">
        <h3><i class="fas fa-comment-dots"></i> Chat Messages</h3>
        <div style="overflow-x:auto">
            <table>
                <thead><tr><th>ID</th><th>Sender</th><th>Message</th><th>Type</th><th>Date</th><th>Reply</th><th></th></tr></thead>
                <tbody>
                    <?php while($msg = $chats->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $msg['id']; ?></td>
                        <td><?php echo htmlspecialchars($msg['sender_name']); ?></td>
                        <td><?php echo htmlspecialchars(substr($msg['message'],0,80)); ?></td>
                        <td><span class="badge <?php echo $msg['is_from_admin'] ? 'badge-admin' : 'badge-user'; ?>"><?php echo $msg['is_from_admin'] ? 'Admin' : 'User'; ?></span></td>
                        <td><?php echo $msg['sent_at']; ?></td>
                        <td>
                            <?php if(!$msg['is_from_admin']): ?>
                            <form method="POST" class="reply-box">
                                <input type="hidden" name="msg_id" value="<?php echo $msg['id']; ?>">
                                <input type="text" name="reply_text" placeholder="Reply..." required>
                                <button type="submit" name="reply_msg"><i class="fas fa-reply"></i></button>
                            </form>
                            <?php else: ?>—<?php endif; ?>
                        </td>
                        <td><a href="?del_chat=<?php echo $msg['id']; ?>" class="btn-del" onclick="return confirm('Delete message?')"><i class="fas fa-trash"></i></a></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>