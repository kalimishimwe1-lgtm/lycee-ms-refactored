<?php
require_once 'config/database.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$stmt = $pdo->prepare("SELECT * FROM students WHERE id = ?");
$stmt->execute([$id]);
$student = $stmt->fetch();

if (!$student) {
    redirect('students.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $pdo->prepare("UPDATE students SET 
        name = ?, dob = ?, gender = ?, phone = ?, email = ?, 
        level = ?, address = ?, parent_name = ?, parent_phone = ?, 
        previous_school = ?, status = ? WHERE id = ?");
    $stmt->execute([
        $_POST['name'], $_POST['dob'], $_POST['gender'], $_POST['phone'],
        $_POST['email'], $_POST['level'], $_POST['address'], $_POST['parent_name'],
        $_POST['parent_phone'], $_POST['previous_school'], $_POST['status'], $id
    ]);
    $_SESSION['message'] = "Student updated successfully";
    redirect('students.php');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Student - <?php echo htmlspecialchars($student['name']); ?></title>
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
                <h1>Edit <span>Student</span></h1>
                <p>Update student information</p>
            </div>
            <a href="students.php" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Back to Students</a>
        </div>

        <div class="form-card">
            <form method="POST">
                <div class="form-grid">
                    <div class="form-group"><label>Full Name *</label><input type="text" name="name" value="<?php echo htmlspecialchars($student['name']); ?>" required></div>
                    <div class="form-group"><label>Date of Birth *</label><input type="date" name="dob" value="<?php echo $student['dob']; ?>" required></div>
                    <div class="form-group"><label>Gender *</label>
                        <select name="gender" required>
                            <option value="Male" <?php echo $student['gender'] == 'Male' ? 'selected' : ''; ?>>Male</option>
                            <option value="Female" <?php echo $student['gender'] == 'Female' ? 'selected' : ''; ?>>Female</option>
                        </select>
                    </div>
                    <div class="form-group"><label>Phone *</label><input type="tel" name="phone" value="<?php echo htmlspecialchars($student['phone']); ?>" required></div>
                    <div class="form-group"><label>Email *</label><input type="email" name="email" value="<?php echo htmlspecialchars($student['email']); ?>" required></div>
                    <div class="form-group"><label>Level *</label>
                        <select name="level" required>
                            <option value="Level 3" <?php echo $student['level'] == 'Level 3' ? 'selected' : ''; ?>>Level 3</option>
                            <option value="Level 4" <?php echo $student['level'] == 'Level 4' ? 'selected' : ''; ?>>Level 4</option>
                            <option value="Level 5" <?php echo $student['level'] == 'Level 5' ? 'selected' : ''; ?>>Level 5</option>
                        </select>
                    </div>
                    <div class="form-group full"><label>Address *</label><input type="text" name="address" value="<?php echo htmlspecialchars($student['address']); ?>" required></div>
                    <div class="form-group"><label>Parent Name *</label><input type="text" name="parent_name" value="<?php echo htmlspecialchars($student['parent_name']); ?>" required></div>
                    <div class="form-group"><label>Parent Phone *</label><input type="tel" name="parent_phone" value="<?php echo htmlspecialchars($student['parent_phone']); ?>" required></div>
                    <div class="form-group full"><label>Previous School *</label><input type="text" name="previous_school" value="<?php echo htmlspecialchars($student['previous_school']); ?>" required></div>
                    <div class="form-group"><label>Status *</label>
                        <select name="status" required>
                            <option value="Pending" <?php echo $student['status'] == 'Pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="Confirmed" <?php echo $student['status'] == 'Confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                            <option value="Rejected" <?php echo $student['status'] == 'Rejected' ? 'selected' : ''; ?>>Rejected</option>
                        </select>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Changes</button>
                        <a href="students.php" class="btn btn-outline">Cancel</a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script src="assets/js/main.js"></script>
</body>
</html>