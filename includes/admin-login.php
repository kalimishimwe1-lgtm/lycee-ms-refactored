<?php
session_start();
require_once 'config.php';

$error = '';
$success = '';

// Check if already logged in
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header("Location: admin_dashboard.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password'];
    
    // Hardcoded admin credentials: username = lycee, password = 114422
    if ($username === 'lycee' && $password === '114422') {
        $_SESSION['admin_id'] = 1;
        $_SESSION['admin_username'] = 'lycee';
        $_SESSION['admin_name'] = 'System Administrator';
        $_SESSION['admin_role'] = 'super_admin';
        $_SESSION['admin_logged_in'] = true;
        
        // Log activity
        $log_query = "INSERT INTO activity_logs (user_id, action, description, ip_address) 
                      VALUES (1, 'Login', 'Admin logged into system', '" . $_SERVER['REMOTE_ADDR'] . "')";
        mysqli_query($conn, $log_query);
        
        header("Location: admin_dashboard.php");
        exit();
    } else {
        $error = "❌ Username cyangwa password si byo!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - Lycee de Muhura</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700;800;900&family=DM+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'DM Sans', sans-serif;
            background: linear-gradient(135deg, #0f2e2e 0%, #1a4a4a 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            position: relative;
            overflow: hidden;
        }

        /* Animated background */
        body::before {
            content: '';
            position: absolute;
            width: 300px;
            height: 300px;
            background: rgba(201, 168, 76, 0.1);
            border-radius: 50%;
            top: -150px;
            right: -150px;
            animation: float 6s ease-in-out infinite;
        }

        body::after {
            content: '';
            position: absolute;
            width: 200px;
            height: 200px;
            background: rgba(201, 168, 76, 0.08);
            border-radius: 50%;
            bottom: -100px;
            left: -100px;
            animation: float 8s ease-in-out infinite reverse;
        }

        @keyframes float {
            0%, 100% { transform: translate(0, 0); }
            50% { transform: translate(30px, 30px); }
        }

        .login-container {
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(10px);
            padding: 50px 40px;
            border-radius: 28px;
            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.3);
            width: 480px;
            position: relative;
            z-index: 1;
            animation: slideUp 0.6s ease-out;
            border: 1px solid rgba(201, 168, 76, 0.3);
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .logo {
            text-align: center;
            margin-bottom: 30px;
        }

        .logo svg {
            margin-bottom: 15px;
        }

        .logo h2 {
            font-family: 'Playfair Display', serif;
            font-size: 28px;
            background: linear-gradient(135deg, #c9a84c, #b8922e);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-top: 10px;
        }

        .logo p {
            color: #666;
            font-size: 14px;
            margin-top: 5px;
        }

        .input-group {
            margin-bottom: 25px;
            position: relative;
        }

        .input-group i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #c9a84c;
            font-size: 18px;
            z-index: 1;
        }

        .input-group input {
            width: 100%;
            padding: 15px 15px 15px 50px;
            border: 2px solid #e5e7eb;
            border-radius: 14px;
            font-size: 16px;
            transition: all 0.3s ease;
            font-family: 'DM Sans', sans-serif;
            background: #fefcf5;
        }

        .input-group input:focus {
            outline: none;
            border-color: #c9a84c;
            box-shadow: 0 0 0 4px rgba(201, 168, 76, 0.15);
        }

        .input-group label {
            position: absolute;
            left: 50px;
            top: -10px;
            background: white;
            padding: 0 5px;
            font-size: 12px;
            color: #c9a84c;
            font-weight: 600;
        }

        .checkbox-group {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }

        .checkbox-group label {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #666;
            font-size: 14px;
            cursor: pointer;
        }

        .checkbox-group input[type="checkbox"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
            accent-color: #c9a84c;
        }

        .forgot-link {
            color: #c9a84c;
            text-decoration: none;
            font-size: 14px;
            transition: color 0.3s;
        }

        .forgot-link:hover {
            color: #b8922e;
        }

        button {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #c9a84c, #b8922e);
            color: #1e3c3c;
            border: none;
            border-radius: 14px;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: transform 0.3s, box-shadow 0.3s;
            font-family: 'DM Sans', sans-serif;
            margin-bottom: 20px;
        }

        button:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(201, 168, 76, 0.4);
        }

        button:active {
            transform: translateY(0);
        }

        .back-home {
            text-align: center;
            margin-top: 15px;
        }

        .back-home a {
            color: #c9a84c;
            text-decoration: none;
            font-size: 14px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: gap 0.3s;
        }

        .back-home a:hover {
            gap: 12px;
            color: #b8922e;
        }

        .alert {
            padding: 12px;
            border-radius: 12px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: shake 0.5s ease;
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-8px); }
            75% { transform: translateX(8px); }
        }

        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border-left: 4px solid #dc2626;
        }

        .alert-success {
            background: #d1fae5;
            color: #065f46;
            border-left: 4px solid #10b981;
        }

        .alert i {
            font-size: 20px;
        }

        .cred-info {
            background: #fef9e6;
            border-radius: 12px;
            padding: 15px;
            margin-top: 20px;
            text-align: center;
            border: 1px solid rgba(201, 168, 76, 0.3);
        }

        .cred-info p {
            font-size: 12px;
            color: #1e3c3c;
            margin-bottom: 8px;
        }

        .cred-info code {
            background: #1e3c3c;
            color: #c9a84c;
            padding: 5px 12px;
            border-radius: 20px;
            display: inline-block;
            margin: 4px;
            font-family: monospace;
            font-size: 14px;
        }

        @media (max-width: 520px) {
            .login-container {
                width: 90%;
                padding: 35px 25px;
            }
            
            .logo h2 {
                font-size: 24px;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="logo">
            <svg viewBox="0 0 100 100" width="65" height="65">
                <path d="M50 5 L90 20 L90 55 Q90 85 50 97 Q10 85 10 55 L10 20 Z" fill="none" stroke="#c9a84c" stroke-width="2.5"/>
                <path d="M50 38 L30 28 L35 35 L50 42 Z" fill="#c9a84c" opacity="0.9"/>
                <path d="M50 38 L70 28 L65 35 L50 42 Z" fill="#c9a84c" opacity="0.9"/>
                <ellipse cx="50" cy="48" rx="5" ry="8" fill="#c9a84c"/>
                <circle cx="50" cy="36" r="4" fill="#c9a84c"/>
            </svg>
            <h2>Admin Access</h2>
            <p>Enter your credentials to continue</p>
        </div>

        <?php if($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <span><?php echo $error; ?></span>
            </div>
        <?php endif; ?>

        <?php if($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <span><?php echo $success; ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="input-group">
                <i class="fas fa-user-shield"></i>
                <input type="text" name="username" placeholder="Username" required autocomplete="off">
                <label>Username</label>
            </div>

            <div class="input-group">
                <i class="fas fa-key"></i>
                <input type="password" name="password" id="password" placeholder="Password" required>
                <label>Password</label>
            </div>

            <div class="checkbox-group">
                <label>
                    <input type="checkbox" name="remember" id="remember"> Remember me
                </label>
                <a href="#" class="forgot-link" onclick="showHint()">Forgot Password?</a>
            </div>

            <button type="submit">
                <i class="fas fa-sign-in-alt" style="margin-right: 8px;"></i>
                Login to Dashboard
            </button>

            <div class="cred-info">
                <p><i class="fas fa-lock"></i> Authorized Access Only</p>
                <code>Username: lycee</code>
                <code>Password: 114422</code>
            </div>

            <div class="back-home">
                <a href="index.php"><i class="fas fa-arrow-left"></i> Back to Homepage</a>
            </div>
        </form>
    </div>

    <script>
        // Password visibility toggle
        const passwordInput = document.getElementById('password');
        const toggleBtn = document.createElement('button');
        toggleBtn.type = 'button';
        toggleBtn.innerHTML = '<i class="fas fa-eye-slash"></i>';
        toggleBtn.style.position = 'absolute';
        toggleBtn.style.right = '15px';
        toggleBtn.style.top = '50%';
        toggleBtn.style.transform = 'translateY(-50%)';
        toggleBtn.style.background = 'none';
        toggleBtn.style.border = 'none';
        toggleBtn.style.cursor = 'pointer';
        toggleBtn.style.color = '#c9a84c';
        toggleBtn.style.zIndex = '2';
        
        const parentDiv = document.querySelector('.input-group:last-of-type');
        if (parentDiv) {
            parentDiv.style.position = 'relative';
            parentDiv.appendChild(toggleBtn);
            
            toggleBtn.addEventListener('click', function() {
                if (passwordInput.type === 'password') {
                    passwordInput.type = 'text';
                    toggleBtn.innerHTML = '<i class="fas fa-eye"></i>';
                } else {
                    passwordInput.type = 'password';
                    toggleBtn.innerHTML = '<i class="fas fa-eye-slash"></i>';
                }
            });
        }

        // Remember me functionality
        if (localStorage.getItem('admin_remembered')) {
            document.querySelector('input[name="username"]').value = localStorage.getItem('admin_username');
            document.getElementById('remember').checked = true;
        }

        document.querySelector('form').addEventListener('submit', function() {
            if (document.getElementById('remember').checked) {
                localStorage.setItem('admin_username', document.querySelector('input[name="username"]').value);
                localStorage.setItem('admin_remembered', 'true');
            } else {
                localStorage.removeItem('admin_username');
                localStorage.removeItem('admin_remembered');
            }
        });

        function showHint() {
            alert("Contact system administrator to reset your password.\nDefault credentials:\nUsername: lycee\nPassword: 114422");
        }

        // Input animation
        const inputs = document.querySelectorAll('.input-group input');
        inputs.forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.style.transform = 'scale(1.02)';
            });
            input.addEventListener('blur', function() {
                this.parentElement.style.transform = 'scale(1)';
            });
        });
    </script>
</body>
</html>