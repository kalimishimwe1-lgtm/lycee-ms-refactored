<?php
require_once __DIR__ . '/../config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

$message = '';
$messageType = '';
$selected_date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');

// Save attendance
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_attendance'])) {
    $date = mysqli_real_escape_string($conn, $_POST['date']);
    $attendance_data = $_POST['attendance'];
    
    foreach($attendance_data as $student_id => $status) {
        $remarks = isset($_POST['remarks'][$student_id]) ? $_POST['remarks'][$student_id] : '';
        
        $check = mysqli_query($conn, "SELECT id FROM attendance WHERE student_id = $student_id AND date = '$date'");
        if(mysqli_num_rows($check) > 0) {
            $query = "UPDATE attendance SET status = '$status', remarks = '$remarks' WHERE student_id = $student_id AND date = '$date'";
        } else {
            $query = "INSERT INTO attendance (student_id, date, status, remarks) VALUES ($student_id, '$date', '$status', '$remarks')";
        }
        mysqli_query($conn, $query);
    }
    $message = "Attendance saved successfully!";
    $messageType = "success";
}

// Get students
$students = mysqli_query($conn, "SELECT * FROM students ORDER BY class, name");

// Get existing attendance for selected date
$existing_attendance = [];
$att_query = mysqli_query($conn, "SELECT * FROM attendance WHERE date = '$selected_date'");
while($att = mysqli_fetch_assoc($att_query)) {
    $existing_attendance[$att['student_id']] = $att;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Attendance - Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Poppins', sans-serif; background: #f4f4f4; }
        .sidebar {
            width: 250px;
            background: #2c3e50;
            color: white;
            position: fixed;
            height: 100%;
            padding: 20px;
        }
        .sidebar h3 { margin-bottom: 30px; text-align: center; }
        .sidebar a {
            display: block;
            color: white;
            text-decoration: none;
            padding: 10px;
            margin: 5px 0;
            border-radius: 5px;
        }
        .sidebar a:hover, .sidebar a.active { background: #3498db; }
        .main-content {
            margin-left: 250px;
            padding: 20px;
        }
        .header {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .form-group {
            margin-bottom: 15px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
        }
        .form-group input, .form-group select {
            width: 100%;
            padding: 10px;
            border: 2px solid #ddd;
            border-radius: 8px;
        }
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
        }
        .btn-primary { background: #3498db; color: white; }
        .btn-success { background: #27ae60; color: white; }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        th {
            background: #2c3e50;
            color: white;
        }
        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
        }
        .status-present { background: #d4edda; color: #155724; }
        .status-absent { background: #f8d7da; color: #721c24; }
        .status-late { background: #fff3cd; color: #856404; }
        .alert {
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .alert-success { background: #d4edda; color: #155724; }
        @media (max-width: 768px) {
            .sidebar { width: 100%; position: relative; height: auto; }
            .main-content { margin-left: 0; }
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <h3><i class="fas fa-school"></i> Lycée MS</h3>
        <a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
        <a href="students.php"><i class="fas fa-users"></i> Students</a>
        <a href="teachers.php"><i class="fas fa-chalkboard-teacher"></i> Teachers</a>
        <a href="classes.php"><i class="fas fa-building"></i> Classes</a>
        <a href="subjects.php"><i class="fas fa-book"></i> Subjects</a>
        <a href="attendance.php" class="active"><i class="fas fa-calendar-check"></i> Attendance</a>
        <a href="grades.php"><i class="fas fa-chart-line"></i> Grades</a>
        <a href="reports.php"><i class="fas fa-file-alt"></i> Reports</a>
        <a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
    <div class="main-content">
        <div class="header">
            <h2><i class="fas fa-calendar-check"></i> Manage Attendance</h2>
            <p>Record and track student attendance</p>
        </div>
        
        <?php if($message): ?>
            <div class="alert alert-<?php echo $messageType; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>
        
        <div class="card">
            <form method="GET" action="">
                <div class="form-group">
                    <label>Select Date</label>
                    <input type="date" name="date" value="<?php echo $selected_date; ?>" onchange="this.form.submit()">
                </div>
            </form>
        </div>
        
        <div class="card">
            <form method="POST" action="">
                <input type="hidden" name="date" value="<?php echo $selected_date; ?>">
                <table>
                    <thead>
                        <tr>
                            <th>Student Name</th>
                            <th>Class</th>
                            <th>Status</th>
                            <th>Remarks</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($student = mysqli_fetch_assoc($students)): 
                            $current_status = isset($existing_attendance[$student['id']]) ? $existing_attendance[$student['id']]['status'] : 'present';
                            $current_remarks = isset($existing_attendance[$student['id']]) ? $existing_attendance[$student['id']]['remarks'] : '';
                        ?>
                        <tr>
                            <td><?php echo $student['name']; ?></td>
                            <td><?php echo $student['class']; ?></td>
                            <td>
                                <select name="attendance[<?php echo $student['id']; ?>]" required>
                                    <option value="present" <?php echo $current_status == 'present' ? 'selected' : ''; ?>>Present</option>
                                    <option value="absent" <?php echo $current_status == 'absent' ? 'selected' : ''; ?>>Absent</option>
                                    <option value="late" <?php echo $current_status == 'late' ? 'selected' : ''; ?>>Late</option>
                                    <option value="excused" <?php echo $current_status == 'excused' ? 'selected' : ''; ?>>Excused</option>
                                </select>
                            </td>
                            <td>
                                <input type="text" name="remarks[<?php echo $student['id']; ?>]" value="<?php echo $current_remarks; ?>" placeholder="Optional remarks">
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                <button type="submit" name="save_attendance" class="btn btn-success" style="margin-top: 20px;">
                    <i class="fas fa-save"></i> Save Attendance
                </button>
            </form>
        </div>
    </div>
</body>
</html>