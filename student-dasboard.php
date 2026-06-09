<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['student_logged_in']) || $_SESSION['student_logged_in'] !== true) {
    header("Location: student_login.php");
    exit();
}

$student_id = $_SESSION['student_id'];
$student_level = $_SESSION['student_level'];

// Get enrolled courses
$courses = mysqli_query($conn, "SELECT c.*, sc.progress, sc.completed_at 
                                FROM courses c 
                                LEFT JOIN student_courses sc ON c.id = sc.course_id AND sc.student_id = $student_id
                                WHERE c.level = '$student_level'");

// Get quiz results
$quiz_results = mysqli_query($conn, "SELECT qr.*, q.title as quiz_title, c.title as course_title
                                      FROM quiz_results qr
                                      JOIN quizzes q ON qr.quiz_id = q.id
                                      JOIN courses c ON q.course_id = c.id
                                      WHERE qr.student_id = $student_id
                                      ORDER BY qr.completed_at DESC");

// Get certificates
$certificates = mysqli_query($conn, "SELECT cert.*, q.title as quiz_title, c.title as course_title
                                      FROM certificates cert
                                      JOIN quiz_results qr ON cert.quiz_id = qr.quiz_id AND cert.student_id = qr.student_id
                                      JOIN quizzes q ON cert.quiz_id = q.id
                                      JOIN courses c ON q.course_id = c.id
                                      WHERE cert.student_id = $student_id
                                      ORDER BY cert.issue_date DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - Lycee de Muhura</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'DM Sans', sans-serif;
            background: #f0f2f5;
        }
        .navbar {
            background: #0f2e2e;
            color: white;
            padding: 1rem 5%;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .navbar h2 { font-family: 'Playfair Display', serif; }
        .nav-links a {
            color: white;
            text-decoration: none;
            margin-left: 20px;
            padding: 8px 16px;
            background: #c9a84c;
            border-radius: 8px;
            color: #1e3c3c;
        }
        .container { padding: 30px 5%; max-width: 1400px; margin: 0 auto; }
        .welcome-card {
            background: linear-gradient(135deg, #1e3c3c, #0f2e2e);
            color: white;
            padding: 30px;
            border-radius: 20px;
            margin-bottom: 30px;
        }
        .section-title {
            font-size: 1.5rem;
            margin-bottom: 20px;
            color: #1e3c3c;
            border-left: 4px solid #c9a84c;
            padding-left: 15px;
        }
        .courses-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }
        .course-card {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            transition: transform 0.3s;
        }
        .course-card:hover { transform: translateY(-5px); }
        .course-header {
            background: linear-gradient(135deg, #c9a84c, #b8922e);
            padding: 20px;
            color: #1e3c3c;
        }
        .course-body { padding: 20px; }
        .progress-bar {
            background: #e5e7eb;
            border-radius: 10px;
            height: 10px;
            margin: 15px 0;
        }
        .progress-fill {
            background: #c9a84c;
            border-radius: 10px;
            height: 100%;
            width: 0%;
        }
        .btn-start, .btn-continue {
            display: inline-block;
            padding: 10px 20px;
            background: #c9a84c;
            color: #1e3c3c;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            margin-top: 10px;
        }
        .results-table, .certificates-table {
            width: 100%;
            background: white;
            border-radius: 20px;
            overflow: hidden;
            margin-bottom: 30px;
        }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #eee; }
        th { background: #fef9e6; }
        .badge-pass { background: #10b981; color: white; padding: 4px 10px; border-radius: 20px; font-size: 0.7rem; }
        .badge-fail { background: #ef4444; color: white; padding: 4px 10px; border-radius: 20px; font-size: 0.7rem; }
        .btn-cert {
            background: #c9a84c;
            color: #1e3c3c;
            padding: 5px 12px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 0.8rem;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <h2><i class="fas fa-graduation-cap"></i> Lycee de Muhura</h2>
        <div class="nav-links">
            <span>Welcome, <?php echo $_SESSION['student_name']; ?></span>
            <a href="student_logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </nav>

    <div class="container">
        <div class="welcome-card">
            <h1><i class="fas fa-chalkboard-user"></i> Welcome, <?php echo $_SESSION['student_name']; ?>!</h1>
            <p>Your registration code: <strong><?php echo $_SESSION['student_code']; ?></strong> | Level: <strong><?php echo $_SESSION['student_level']; ?></strong></p>
            <p>Continue your software development journey. Complete courses and earn certificates!</p>
        </div>

        <h2 class="section-title"><i class="fas fa-book"></i> Your Courses</h2>
        <div class="courses-grid">
            <?php while($course = mysqli_fetch_assoc($courses)): ?>
            <div class="course-card">
                <div class="course-header">
                    <h3><?php echo $course['title']; ?></h3>
                    <p><?php echo $course['duration']; ?></p>
                </div>
                <div class="course-body">
                    <p><?php echo substr($course['description'], 0, 100) . '...'; ?></p>
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: <?php echo $course['progress'] ?? 0; ?>%"></div>
                    </div>
                    <p>Progress: <?php echo $course['progress'] ?? 0; ?>%</p>
                    <?php if($course['completed_at']): ?>
                        <span class="badge-pass"><i class="fas fa-check"></i> Completed</span>
                    <?php else: ?>
                        <a href="take_quiz.php?course_id=<?php echo $course['id']; ?>" class="btn-start"><i class="fas fa-play"></i> Take Quiz</a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endwhile; ?>
        </div>

        <h2 class="section-title"><i class="fas fa-chart-line"></i> Your Quiz Results</h2>
        <div class="results-table">
            <table>
                <thead>
                    <tr><th>Course</th><th>Quiz Title</th><th>Score</th><th>Percentage</th><th>Status</th><th>Date</th></tr>
                </thead>
                <tbody>
                    <?php if(mysqli_num_rows($quiz_results) == 0): ?>
                        <tr><td colspan="6" style="text-align:center">No quiz attempts yet</td></tr>
                    <?php else: ?>
                        <?php while($result = mysqli_fetch_assoc($quiz_results)): ?>
                        <tr>
                            <td><?php echo $result['course_title']; ?></td>
                            <td><?php echo $result['quiz_title']; ?></td>
                            <td><?php echo $result['score'] . '/' . $result['total_points']; ?></td>
                            <td><?php echo $result['percentage']; ?>%</td>
                            <td><span class="<?php echo $result['passed'] ? 'badge-pass' : 'badge-fail'; ?>"><?php echo $result['passed'] ? 'Passed' : 'Failed'; ?></span></td>
                            <td><?php echo date('M d, Y', strtotime($result['completed_at'])); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <h2 class="section-title"><i class="fas fa-certificate"></i> Your Certificates</h2>
        <div class="certificates-table">
            <table>
                <thead>
                    <tr><th>Course</th><th>Certificate Code</th><th>Issue Date</th><th>Action</th></tr>
                </thead>
                <tbody>
                    <?php if(mysqli_num_rows($certificates) == 0): ?>
                        <tr><td colspan="4" style="text-align:center">No certificates yet. Complete quizzes with 70% or more to earn certificates!</td></tr>
                    <?php else: ?>
                        <?php while($cert = mysqli_fetch_assoc($certificates)): ?>
                        <tr>
                            <td><?php echo $cert['course_title']; ?></td>
                            <td><?php echo $cert['certificate_code']; ?></td>
                            <td><?php echo date('M d, Y', strtotime($cert['issue_date'])); ?></td>
                            <td><a href="download_certificate.php?id=<?php echo $cert['id']; ?>" class="btn-cert"><i class="fas fa-download"></i> Download PDF</a></td>
                        </tr>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>