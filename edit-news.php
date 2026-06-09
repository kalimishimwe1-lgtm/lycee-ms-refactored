<?php
require_once 'config/database.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

// Handle update
if($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach($_POST['content'] as $section => $content) {
        $title = $_POST['title'][$section] ?? '';
        $stmt = $pdo->prepare("INSERT INTO page_content (page_name, section, title, content, updated_by) VALUES ('news', ?, ?, ?, ?) ON DUPLICATE KEY UPDATE title = ?, content = ?, updated_by = ?");
        $stmt->execute([$section, $title, $content, $_SESSION['admin_username'], $title, $content, $_SESSION['admin_username']]);
    }
    $_SESSION['message'] = "News content updated successfully!";
    redirect('edit-news.php');
}

// Get current news content
$sections = ['internship', 'visiting_day', 'exams', 'science_fair'];
$news_content = [];
foreach($sections as $section) {
    $stmt = $pdo->prepare("SELECT * FROM page_content WHERE page_name = 'news' AND section = ?");
    $stmt->execute([$section]);
    $news_content[$section] = $stmt->fetch();
}

$message = $_SESSION['message'] ?? '';
unset($_SESSION['message']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit News - Lycee de Muhura Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700;900&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        :root { --bg: #0a0a0a; --bg-card: #161616; --fg: #f0ece4; --accent: #c9a84c; --border: #2a2a2a; --radius: 10px; --radius-lg: 16px; }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'DM Sans', sans-serif; background: var(--bg); color: var(--fg); }
        .admin-container { display: flex; min-height: 100vh; }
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
        .sidebar-header { padding: 1.5rem; border-bottom: 1px solid var(--border); text-align: center; }
        .sidebar-header h3 { font-family: 'Playfair Display', serif; color: var(--accent); }
        .sidebar-nav { padding: 1rem 0; }
        .sidebar-nav a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 1.5rem;
            color: #8a8578;
            text-decoration: none;
            transition: all 0.3s;
        }
        .sidebar-nav a:hover, .sidebar-nav a.active {
            background: rgba(201,168,76,0.1);
            color: var(--accent);
            border-left: 3px solid var(--accent);
        }
        .main-content { flex: 1; margin-left: 280px; padding: 1.5rem; }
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
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }
        .card h3 { margin-bottom: 1rem; color: var(--accent); }
        .form-group { margin-bottom: 1rem; }
        .form-group label {
            display: block;
            font-size: 0.7rem;
            font-weight: 600;
            color: #8a8578;
            text-transform: uppercase;
            margin-bottom: 0.3rem;
        }
        .form-group input, .form-group textarea {
            width: 100%;
            background: #1a1a1a;
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 10px;
            color: var(--fg);
            font-family: inherit;
        }
        .form-group textarea { min-height: 120px; }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            border-radius: var(--radius);
            text-decoration: none;
            font-weight: 600;
            cursor: pointer;
            border: none;
        }
        .btn-primary { background: var(--accent); color: var(--bg); }
        .btn-outline { background: transparent; border: 1px solid var(--border); color: var(--fg); }
        .alert-success {
            background: rgba(46,204,113,0.15);
            color: #2ecc71;
            padding: 12px;
            border-radius: var(--radius);
            margin-bottom: 1rem;
            border-left: 3px solid #2ecc71;
        }
        @media (max-width: 768px) {
            .sidebar { display: none; }
            .main-content { margin-left: 0; }
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <div class="sidebar">
            <div class="sidebar-header">
                <svg width="50" height="50" viewBox="0 0 100 100">
                    <path d="M50 5 L90 20 L90 55 Q90 85 50 97 Q10 85 10 55 L10 20 Z" fill="none" stroke="var(--accent)" stroke-width="3"/>
                </svg>
                <h3>Lycee de Muhura</h3>
            </div>
            <div class="sidebar-nav">
                <a href="admin-dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
                <a href="students.php"><i class="fas fa-users"></i> Students</a>
                <a href="teachers.php"><i class="fas fa-chalkboard-user"></i> Teachers</a>
                <a href="messages.php"><i class="fas fa-envelope"></i> Messages</a>
                <a href="edit-news.php" class="active"><i class="fas fa-newspaper"></i> Edit News</a>
                <a href="edit-entertainment.php"><i class="fas fa-futbol"></i> Edit Entertainment</a>
                <a href="edit-about.php"><i class="fas fa-info-circle"></i> Edit About</a>
                <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
        
        <div class="main-content">
            <div class="top-bar">
                <h1>Edit <span>News Content</span></h1>
                <a href="admin-dashboard.php" class="btn-outline btn">← Back to Dashboard</a>
            </div>
            
            <?php if($message): ?>
                <div class="alert-success"><i class="fas fa-check-circle"></i> <?php echo $message; ?></div>
            <?php endif; ?>
            
            <form method="POST">
                <!-- Internship Section -->
                <div class="card">
                    <h3><i class="fas fa-briefcase"></i> Internship Program</h3>
                    <div class="form-group">
                        <label>Title</label>
                        <input type="text" name="title[internship]" value="<?php echo htmlspecialchars($news_content['internship']['title'] ?? '2025 Internship Program Now Open'); ?>">
                    </div>
                    <div class="form-group">
                        <label>Content</label>
                        <textarea name="content[internship]"><?php echo htmlspecialchars($news_content['internship']['content'] ?? 'Level 5 students can now apply for the summer internship program partnering with 15 leading companies. Applications close February 28th. Contact the career office for details.'); ?></textarea>
                    </div>
                </div>
                
                <!-- Visiting Day Section -->
                <div class="card">
                    <h3><i class="fas fa-calendar-day"></i> Visiting Day</h3>
                    <div class="form-group">
                        <label>Title</label>
                        <input type="text" name="title[visiting_day]" value="<?php echo htmlspecialchars($news_content['visiting_day']['title'] ?? 'Visiting Day — May 3, 2026'); ?>">
                    </div>
                    <div class="form-group">
                        <label>Content</label>
                        <textarea name="content[visiting_day]"><?php echo htmlspecialchars($news_content['visiting_day']['content'] ?? 'Parents and guardians are invited to our Term 3 Visiting Day. Meet teachers, review academic progress, and tour our new facilities. The program runs from 9:00 AM to 4:00 PM at the main campus.'); ?></textarea>
                    </div>
                </div>
                
                <!-- Exams Section -->
                <div class="card">
                    <h3><i class="fas fa-pen"></i> Examinations</h3>
                    <div class="form-group">
                        <label>Title</label>
                        <input type="text" name="title[exams]" value="<?php echo htmlspecialchars($news_content['exams']['title'] ?? 'Mid-Term Examinations Schedule'); ?>">
                    </div>
                    <div class="form-group">
                        <label>Content</label>
                        <textarea name="content[exams]"><?php echo htmlspecialchars($news_content['exams']['content'] ?? 'Mid-term exams for all levels will commence on March 10th. Students are advised to collect their exam timetables from the academic office and prepare accordingly.'); ?></textarea>
                    </div>
                </div>
                
                <!-- Science Fair Section -->
                <div class="card">
                    <h3><i class="fas fa-flask"></i> Science Fair</h3>
                    <div class="form-group">
                        <label>Title</label>
                        <input type="text" name="title[science_fair]" value="<?php echo htmlspecialchars($news_content['science_fair']['title'] ?? 'Annual Science Fair Winners Announced'); ?>">
                    </div>
                    <div class="form-group">
                        <label>Content</label>
                        <textarea name="content[science_fair]"><?php echo htmlspecialchars($news_content['science_fair']['content'] ?? 'Three Level 5 students won top honors at the Annual Science Fair with their innovative water purification project, earning a scholarship opportunity.'); ?></textarea>
                    </div>
                </div>
                
                <div style="display: flex; gap: 1rem;">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save All Changes</button>
                    <a href="news.php" target="_blank" class="btn-outline btn"><i class="fas fa-eye"></i> Preview News Page</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>