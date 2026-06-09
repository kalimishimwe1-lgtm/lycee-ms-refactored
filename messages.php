<?php
require_once 'config.php';
requireAdminLogin();

// Handle reply
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reply_message'])) {
    $message_id = (int)$_POST['message_id'];
    $reply = sanitize($_POST['reply_text']);
    
    $stmt = $conn->prepare("UPDATE messages SET admin_reply = ?, status = 'replied', replied_at = NOW() WHERE id = ?");
    $stmt->bind_param("si", $reply, $message_id);
    $stmt->execute();
    
    showToast("Reply sent successfully!", "success");
    redirect('admin-messages.php');
}

// Mark as read
if (isset($_GET['mark_read'])) {
    $message_id = (int)$_GET['mark_read'];
    $stmt = $conn->prepare("UPDATE messages SET status = 'read' WHERE id = ?");
    $stmt->bind_param("i", $message_id);
    $stmt->execute();
    redirect('admin-messages.php');
}

// Delete message
if (isset($_GET['delete_msg'])) {
    $message_id = (int)$_GET['delete_msg'];
    $stmt = $conn->prepare("DELETE FROM messages WHERE id = ?");
    $stmt->bind_param("i", $message_id);
    $stmt->execute();
    showToast("Message deleted!", "success");
    redirect('admin-messages.php');
}

// Get all messages
$messages = $conn->query("SELECT * FROM messages ORDER BY created_at DESC");
$reply_to = isset($_GET['reply']) ? (int)$_GET['reply'] : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages - Admin Panel</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700;800&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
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
            margin-bottom: 1rem;
            overflow: hidden;
        }
        .message-item {
            padding: 1.2rem 1.5rem;
            border-bottom: 1px solid var(--border);
            transition: 0.3s ease;
        }
        .message-item:hover { background: rgba(201,168,76,0.03); }
        .message-unread { background: rgba(201,168,76,0.05); border-left: 3px solid var(--accent); }
        .message-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.5rem;
            flex-wrap: wrap;
            gap: 0.5rem;
        }
        .message-sender { font-weight: 600; color: var(--accent); }
        .message-date { font-size: 0.7rem; color: var(--fg-muted); }
        .message-text { color: var(--fg-muted); margin-bottom: 0.8rem; line-height: 1.5; }
        .message-actions { display: flex; gap: 8px; flex-wrap: wrap; }
        .reply-form { margin-top: 1rem; }
        .reply-form textarea {
            width: 100%;
            background: var(--bg-input);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 12px;
            color: var(--fg);
            font-family: inherit;
            resize: vertical;
        }
        .admin-reply {
            background: rgba(46,204,113,0.1);
            border-radius: var(--radius);
            padding: 1rem;
            margin-top: 1rem;
        }
        .admin-reply strong { color: var(--success); }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            border-radius: var(--radius);
            text-decoration: none;
            font-weight: 600;
            cursor: pointer;
            border: none;
            font-family: inherit;
            transition: 0.3s ease;
        }
        .btn-primary { background: var(--accent); color: var(--bg); }
        .btn-primary:hover { background: #d4b35a; transform: translateY(-2px); }
        .btn-outline { background: transparent; border: 1px solid var(--border); color: var(--fg); }
        .btn-outline:hover { border-color: var(--accent); color: var(--accent); }
        .btn-sm { padding: 6px 12px; font-size: 0.8rem; }
        .btn-danger { background: var(--danger); color: white; }
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: var(--fg-muted);
        }
        .empty-state i { font-size: 3rem; margin-bottom: 1rem; display: block; }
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
            <a href="admin-students.php"><i class="fas fa-users"></i> Students</a>
            <a href="admin-messages.php" class="active"><i class="fas fa-envelope"></i> Messages</a>
            <a href="admin-news.php"><i class="fas fa-newspaper"></i> News</a>
            <a href="admin-logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>
    
    <div class="main-content">
        <div class="top-bar">
            <h1>User <span>Messages</span></h1>
            <a href="admin-dashboard.php" class="btn btn-outline btn-sm"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
        </div>
        
        <div class="card">
            <?php if($messages->num_rows == 0): ?>
                <div class="empty-state">
                    <i class="fas fa-inbox"></i>
                    <h3>No Messages Yet</h3>
                    <p>When users send messages from the website, they will appear here.</p>
                </div>
            <?php else: ?>
                <?php while($msg = $messages->fetch_assoc()): ?>
                <div class="message-item <?php echo $msg['status'] == 'unread' ? 'message-unread' : ''; ?>" id="msg-<?php echo $msg['id']; ?>">
                    <div class="message-header">
                        <div>
                            <span class="message-sender"><i class="fas fa-user"></i> <?php echo htmlspecialchars($msg['sender_name']); ?></span>
                            <?php if($msg['sender_email']): ?>
                                <span style="margin-left: 10px; font-size: 0.8rem;">📧 <?php echo htmlspecialchars($msg['sender_email']); ?></span>
                            <?php endif; ?>
                        </div>
                        <span class="message-date"><i class="far fa-clock"></i> <?php echo date('F d, Y \a\t h:i A', strtotime($msg['created_at'])); ?></span>
                    </div>
                    <div class="message-text">
                        <strong>Message:</strong><br>
                        <?php echo nl2br(htmlspecialchars($msg['message'])); ?>
                    </div>
                    
                    <?php if($msg['admin_reply']): ?>
                        <div class="admin-reply">
                            <strong><i class="fas fa-reply"></i> Your Reply:</strong><br>
                            <?php echo nl2br(htmlspecialchars($msg['admin_reply'])); ?>
                            <div style="font-size: 0.7rem; color: var(--fg-muted); margin-top: 5px;">
                                Replied on: <?php echo date('F d, Y \a\t h:i A', strtotime($msg['replied_at'])); ?>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <div class="message-actions">
                        <?php if($msg['status'] == 'unread'): ?>
                            <a href="?mark_read=<?php echo $msg['id']; ?>" class="btn btn-outline btn-sm"><i class="fas fa-check"></i> Mark as Read</a>
                        <?php endif; ?>
                        <button class="btn btn-primary btn-sm" onclick="toggleReply(<?php echo $msg['id']; ?>)"><i class="fas fa-reply"></i> Reply</button>
                        <a href="?delete_msg=<?php echo $msg['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this message?')"><i class="fas fa-trash"></i> Delete</a>
                    </div>
                    
                    <div id="replyForm<?php echo $msg['id']; ?>" class="reply-form" style="display: <?php echo ($reply_to == $msg['id']) ? 'block' : 'none'; ?>">
                        <form method="POST">
                            <input type="hidden" name="message_id" value="<?php echo $msg['id']; ?>">
                            <textarea name="reply_text" rows="4" placeholder="Type your reply here..."></textarea>
                            <div style="display: flex; gap: 8px;">
                                <button type="submit" name="reply_message" class="btn btn-primary btn-sm">Send Reply</button>
                                <button type="button" class="btn btn-outline btn-sm" onclick="toggleReply(<?php echo $msg['id']; ?>)">Cancel</button>
                            </div>
                        </form>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        function toggleReply(id) {
            const form = document.getElementById('replyForm' + id);
            if (form.style.display === 'none' || form.style.display === '') {
                form.style.display = 'block';
            } else {
                form.style.display = 'none';
            }
        }
    </script>
</body>
</html>