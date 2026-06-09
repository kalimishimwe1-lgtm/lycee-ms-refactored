<?php
require_once 'config/database.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$stmt = $pdo->prepare("SELECT * FROM teachers WHERE id = ?");
$stmt->execute([$id]);
$teacher = $stmt->fetch();

if (!$teacher) {
    redirect('teachers.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $pdo->prepare("UPDATE teachers SET name = ?, subject = ?, level = ?, phone = ?, email = ? WHERE id = ?");
    $stmt->execute([$_POST['name'], $_POST['subject'], $_POST['level'], $_POST['phone'], $_POST['email'], $id]);
    $_SESSION['message'] = "Teacher updated successfully";
    redirect('teachers.php');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Teacher - <?php echo htmlspecialchars($teacher['name']); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700;900&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <nav class="navbar">
        <a class="nav-brand" href="dashboard.php">
            <svg width="40" height="40" viewBox="0 0 100 100">
                <path d="M50 5 L90 20 L90 55 Q90 85 50 97 Q10 85 10 55 L10 20 Z" fill="none" stroke="#c9a84c" stroke-width="3"/>
            </svg>
            <div class="nav-brand-text">Admin<br><span>Dashboard</span></div>
        </a>
        <ul class="nav-links">
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="students.php">Students</a></li>
            <li><a href="teachers.php">Teachers</a></li>
            <li><a href="logout.php">Logout</a></li>
        </ul>
    </nav>

    <div class="form-section">
        <div class="dash-header">
            <div>
                <h1>Edit <span>Teacher</span></h1>
                <p>Update teacher information</p>
            </div>
            <a href="teachers.php" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Back to Teachers</a>
        </div>

        <div class="form-card">
            <form method="POST">
                <div class="form-grid">
                    <div class="form-group full"><label>Full Name *</label><input type="text" name="name" value="<?php echo htmlspecialchars($teacher['name']); ?>" required></div>
                    <div class="form-group"><label>Subject *</label><input type="text" name="subject" value="<?php echo htmlspecialchars($teacher['subject']); ?>" required></div>
                    <div class="form-group"><label>Level Assigned *</label>
                        <select name="level" required>
                            <option value="Level 3" <?php echo $teacher['level'] == 'Level 3' ? 'selected' : ''; ?>>Level 3</option>
                            <option value="Level 4" <?php echo $teacher['level'] == 'Level 4' ? 'selected' : ''; ?>>Level 4</option>
                            <option value="Level 5" <?php echo $teacher['level'] == 'Level 5' ? 'selected' : ''; ?>>Level 5</option>
                            <option value="Level 3, 4" <?php echo $teacher['level'] == 'Level 3, 4' ? 'selected' : ''; ?>>Level 3 & 4</option>
                            <option value="Level 4, 5" <?php echo $teacher['level'] == 'Level 4, 5' ? 'selected' : ''; ?>>Level 4 & 5</option>
                            <option value="All Levels" <?php echo $teacher['level'] == 'All Levels' ? 'selected' : ''; ?>>All Levels</option>
                        </select>
                    </div>
                    <div class="form-group"><label>Phone *</label><input type="tel" name="phone" value="<?php echo htmlspecialchars($teacher['phone']); ?>" required></div>
                    <div class="form-group"><label>Email *</label><input type="email" name="email" value="<?php echo htmlspecialchars($teacher['email']); ?>" required></div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Changes</button>
                        <a href="teachers.php" class="btn btn-outline">Cancel</a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script src="assets/js/main.js"></script>
</body>
</html>