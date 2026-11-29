<?php
session_start();
require_once '../config/db_connection.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'Admin') {
    header("Location: login.php");
    exit();
}
$current = 'settings';

$message = "";
$is_success = false;

if (isset($_POST['update_settings'])) {
    $max_borrow = (int)$_POST['max_borrow_limit'];
    $school_name = trim($_POST['school_name']);

    $stmt = $conn->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = 'max_borrow_limit'");
    $stmt->bind_param("s", $max_borrow);
    $stmt->execute();
    $stmt->close();

    $stmt = $conn->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = 'school_name'");
    $stmt->bind_param("s", $school_name);
    $stmt->execute();
    $stmt->close();

    $admin_id = $_SESSION['user_id'];
    $conn->query("INSERT INTO audit_logs (user_id, action) VALUES ('$admin_id', 'Updated system settings')");

    $message = "Settings updated successfully!";
    $is_success = true;
}

$settings = [];
$settings_query = $conn->query("SELECT * FROM settings");
while($row = $settings_query->fetch_assoc()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>System Settings - Amuyong E-Library</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', Arial, sans-serif; }
        body { display: flex; background-color: #f4f6f9; height: 100vh; overflow: hidden; }

        .sidebar { width: 260px; background-color: #1b361b; color: white; display: flex; flex-direction: column; height: 100vh; flex-shrink: 0; }
        .sidebar-header { padding: 20px; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar h2 { font-size: 18px; color: #e0e0e0; text-transform: uppercase; letter-spacing: 1px; font-weight: 600; margin-left: 30px; }
        .menu-items { flex: 1; overflow-y: auto; padding: 15px 0; }
        .menu-category { padding: 10px 20px; font-size: 11px; color: #a0c0a0; text-transform: uppercase; font-weight: 600; margin-top: 15px; letter-spacing: 1px; }
        .sidebar a { color: #d1d1d1; text-decoration: none; padding: 10px 20px; display: flex; align-items: center; font-size: 14px; margin: 2px 10px; border-radius: 6px; font-weight: 500; transition: background 0.2s; }
        .sidebar a i { margin-right: 12px; width: 20px; text-align: center; font-size: 15px; }
        .sidebar a:hover, .sidebar a.active { background-color: #2e5c2e; color: white; }
        .sidebar .sub-link { padding: 8px 20px 8px 45px; font-size: 13px; color: #a0c0a0; }
        .sidebar .sub-link:hover, .sidebar .sub-link.active { color: white; background-color: #2e5c2e; }
        .sidebar-footer { padding: 15px 20px; border-top: 1px solid rgba(255,255,255,0.1); background-color: #152b15; }
        .user-info .user-name { font-weight: 600; font-size: 14px; color: white; display: block; }
        .user-info .user-role { font-size: 12px; color: #a0c0a0; display: block; margin-top: 2px; }
        .sidebar .logout { color: #ff6b6b; background-color: transparent; margin: 0; padding: 8px 0; }
        .sidebar .logout:hover { background-color: #ff6b6b; color: white; }

        .main-content { flex: 1; padding: 40px; height: 100vh; overflow-y: auto; }
        .header { display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 25px; }
        .header h1 { color: #09090b; font-size: 28px; font-weight: 700; letter-spacing: -0.5px; }
        .header p { color: #71717a; font-size: 14px; margin-top: 4px; }

        .form-section { background: #fff; border-radius: 8px; border: 1px solid #e4e4e7; padding: 30px; box-shadow: 0 1px 2px 0 rgba(0,0,0,0.05); max-width: 600px; }
        .form-section h3 { color: #09090b; font-size: 16px; font-weight: 600; margin-bottom: 20px; padding-bottom: 10px; border-bottom: 1px solid #e4e4e7; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 500; font-size: 13px; color: #09090b; }
        .form-group input { width: 100%; padding: 12px; border: 1px solid #e4e4e7; border-radius: 6px; font-size: 15px; outline: none; }
        .form-group input:focus { border-color: #155724; }
        .form-hint { font-size: 12px; color: #71717a; margin-top: 5px; }
        .btn { background-color: #155724; color: white; border: none; padding: 12px 24px; border-radius: 6px; cursor: pointer; font-weight: 600; font-size: 15px; }
        .btn:hover { background-color: #2e5c2e; }

        .toast { visibility: hidden; min-width: 320px; max-width: 480px; background-color: #333; color: black; text-align: left; border-radius: 8px; padding: 18px 40px 18px 20px; position: fixed; z-index: 9999; right: 30px; top: 30px; font-size: 14px; line-height: 1.5; box-shadow: 0 4px 12px rgba(0,0,0,0.3); opacity: 0; transition: opacity 0.4s, top 0.4s; }
        .toast.show { visibility: visible; opacity: 1; top: 40px; }
        .toast.success { background-color: #FFFFFF; border-left: 5px solid #155724; }
        .toast.error { background-color: #dc3545; border-left: 5px solid #721c24; }
        .toast .close-btn { position: absolute; top: 8px; right: 14px; color: white; font-weight: bold; font-size: 20px; cursor: pointer; }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-header"><h2>Admin Panel</h2></div>
        <div class="menu-items">
            <a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
            <div class="menu-category">User Management</div>
            <a href="manage_users.php" class="sub-link"><i class="fas fa-users-cog"></i> Manage Users</a>
            <a href="manage_sections.php" class="sub-link"><i class="fas fa-school"></i> Manage Sections</a>
            <a href="manage_categories.php" class="sub-link"><i class="fas fa-list"></i> Manage Categories</a>
            <div class="menu-category">System Logs</div>
            <a href="audit_logs.php"><i class="fas fa-history"></i> Audit Logs</a>
            <div class="menu-category">Reports & Settings</div>
            <a href="reports.php" class="sub-link"><i class="fas fa-chart-line"></i> Reports</a>
            <a href="settings.php" class="sub-link active"><i class="fas fa-cogs"></i> System Settings</a>
        </div>
        <div class="sidebar-footer">
            <div class="user-info">
                <span class="user-name"><i class="fas fa-user-shield"></i> <?php echo htmlspecialchars($_SESSION['fullname']); ?></span>
                <span class="user-role">Role: Administrator</span>
            </div>
            <a href="logout.php" class="logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>

    <div class="main-content">
        <div class="header">
            <div>
                <h1>System Settings</h1>
                <p>Global configuration for the library system</p>
            </div>
        </div>

        <?php if (!empty($message)): ?>
            <div id="toastNotification" class="toast <?php echo $is_success ? 'success' : 'error'; ?>">
                <span class="close-btn" onclick="closeToast()">&times;</span>
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <div class="form-section">
            <h3><i class="fas fa-sliders-h"></i> General Settings</h3>
            <form method="POST">
                <div class="form-group">
                    <label>School Name</label>
                    <input type="text" name="school_name" value="<?php echo htmlspecialchars($settings['school_name'] ?? 'Amuyong Elementary School'); ?>" required>
                </div>
                <div class="form-group">
                    <label>Maximum Books a Teacher Can Borrow (at once)</label>
                    <input type="number" name="max_borrow_limit" min="1" value="<?php echo htmlspecialchars($settings['max_borrow_limit'] ?? '5'); ?>" required>
                    <p class="form-hint">Used to prevent one borrower from taking too many books at once.</p>
                </div>
                <button type="submit" name="update_settings" class="btn"><i class="fas fa-save"></i> Save Settings</button>
            </form>
        </div>
    </div>

    <script>
        function showToast() { const t = document.getElementById("toastNotification"); if (t) { t.classList.add("show"); setTimeout(() => t.classList.remove("show"), 4000); } }
        function closeToast() { const t = document.getElementById("toastNotification"); if (t) t.classList.remove("show"); }
        window.onload = showToast;
    </script>
</body>
</html>