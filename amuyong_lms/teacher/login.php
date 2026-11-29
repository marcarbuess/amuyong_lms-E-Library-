<?php
session_start();
require_once '../config/db_connection.php';

// If already logged in, go to dashboard
if (isset($_SESSION['user_id']) && $_SESSION['role'] == 'Teacher') {
    header("Location: dashboard.php");
    exit();
}

$error_message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $password = md5($_POST['password']);

    // Check if the username + password matches a Teacher account
    $sql = "SELECT * FROM users WHERE username = ? AND password = ? AND role = 'Teacher' AND status = 'Active'";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $username, $password);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['fullname'] = $user['fullname'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['advisory_grade'] = $user['advisory_grade'];
        $_SESSION['advisory_section'] = $user['advisory_section'];
        header("Location: dashboard.php");
        exit();
    } else {
        $error_message = "Invalid username or password.";
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Login - Amuyong E-Library</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: Arial, Helvetica, sans-serif; }

        body {
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background: linear-gradient(135deg, #fff 0%, #0f210f 200%);
            padding: 20px;
        }

        .login-container {
            display: flex;
            background-color: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.5);
            width: 100%;
            max-width: 900px;
            height: 550px;
            overflow: hidden;
        }

        .login-left {
            flex: 1;
            padding: 50px 60px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .logo-container { text-align: center; margin-bottom: 20px; }
        .logo-container img { width: 100px; height: auto; object-fit: contain; }

        .login-left h2 { text-align: center; color: #1b361b; font-size: 26px; margin-bottom: 5px; }
        .login-left p.subtitle { text-align: center; color: #666; font-size: 14px; margin-bottom: 30px; }

        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: bold; color: #333; font-size: 14px; }
        .form-group input {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 5px;
            font-size: 15px;
            background-color: #f9f9f9;
            transition: 0.2s;
        }
        .form-group input:focus { border-color: #1b361b; outline: none; background-color: #fff; }

        .btn-submit {
            background-color: #1b361b;
            color: white;
            border: none;
            padding: 14px;
            width: 100%;
            border-radius: 5px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            margin-top: 10px;
            transition: background-color 0.2s;
        }
        .btn-submit:hover { background-color: #2e5c2e; }

        .back-link {
            display: block;
            text-align: center;
            margin-top: 20px;
            color: #888;
            text-decoration: none;
            font-size: 14px;
        }
        .back-link:hover { color: #1b361b; text-decoration: underline; }

        .error {
            color: #721c24;
            background-color: #f8d7da;
            border: 1px solid #f5c6cb;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
            text-align: center;
            font-size: 14px;
        }

        .login-right {
            flex: 1;
            background-image: linear-gradient(rgba(27, 54, 27, 0.7), rgba(27, 54, 27, 0.7)), url('../images/amuyong.jpg');
            background-size: cover;
            background-position: center;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 40px;
            color: white;
            position: relative;
        }
        .login-right h3 { font-size: 32px; margin-bottom: 15px; font-weight: 800; line-height: 1.2; }
        .login-right p { font-size: 16px; line-height: 1.6; margin-bottom: 20px; }
        .login-right .feature-list { list-style: none; margin-top: 20px; }
        .login-right .feature-list li {
            margin-bottom: 15px;
            font-size: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .login-right .feature-list li::before { content: "●"; color: #cfe8cf; font-size: 18px; }

        @media (max-width: 768px) {
            .login-container { flex-direction: column; height: auto; }
            .login-right { display: none; }
            .login-left { padding: 30px; }
        }
    </style>
</head>
<body>

    <div class="login-container">
        
        <div class="login-left">
            <div class="logo-container">
                <img src="../images/AMUYONG_LOGO-removebg-preview.png" alt="Amuyong Logo">
            </div>

            <h2>Teacher Portal</h2>
            <p class="subtitle">Amuyong Elementary School E-Library</p>
            
            <?php if (!empty($error_message)): ?>
                <div class="error"><?php echo $error_message; ?></div>
            <?php endif; ?>

            <form action="login.php" method="POST">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" placeholder="Enter your username" required>
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" placeholder="Enter your password" required>
                </div>
                
                <button type="submit" class="btn-submit">Sign In</button>
            </form>

            <p style="text-align:center; font-size:12px; color:#888; margin-top:12px;">
                Use your <strong>teacher email</strong> (e.g. <em>nenita.sarabia@deped.gov.ph</em>).
            </p>

            <a href="../index.php" class="back-link">← Back to Home</a>
        </div>

        <div class="login-right">
            <h3>Organized Books.<br>Efficient Learning.</h3>
            <p>A centralized library management system designed to support teachers in accessing educational resources seamlessly.</p>
            
            <ul class="feature-list">
                <li>Search and borrow books easily</li>
                <li>Track your advisory class records</li>
            </ul>
        </div>

    </div>

</body>
</html>