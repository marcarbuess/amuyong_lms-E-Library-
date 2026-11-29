<?php
session_start();
require_once '../config/db_connection.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'Admin') {
    header("Location: login.php");
    exit();
}
$current = 'sections';

$message = "";
$is_success = false;

// Helper: capitalize each word
function capitalizeWords($str) {
    return mb_convert_case(trim($str), MB_CASE_TITLE, "UTF-8");
}

// ADD
if (isset($_POST['add_section'])) {
    $grade = $_POST['grade_level'];
    $name = capitalizeWords($_POST['section_name']);
    if (!empty($name)) {
        // Prevent duplicate section in same grade
        $dup = $conn->prepare("SELECT * FROM sections WHERE grade_level = ? AND section_name = ?");
        $dup->bind_param("ss", $grade, $name);
        $dup->execute();
        if ($dup->get_result()->num_rows > 0) {
            $message = "This section already exists in $grade.";
        } else {
            $stmt = $conn->prepare("INSERT INTO sections (grade_level, section_name) VALUES (?, ?)");
            $stmt->bind_param("ss", $grade, $name);
            if ($stmt->execute()) {
                $admin_id = $_SESSION['user_id'];
                $conn->query("INSERT INTO audit_logs (user_id, action) VALUES ('$admin_id', 'Added section: $grade - $name')");
                $message = "Section added successfully!";
                $is_success = true;
            }
            $stmt->close();
        }
        $dup->close();
    }
}

// UPDATE (EDIT)
if (isset($_POST['update_section'])) {
    $id = intval($_POST['section_id']);
    $grade = $_POST['grade_level'];
    $name = capitalizeWords($_POST['section_name']);

    $old = $conn->query("SELECT grade_level, section_name FROM sections WHERE section_id = '$id'")->fetch_assoc();
    if ($old) {
        // Update users' advisory if they are assigned to the old section
        $old_g = $conn->real_escape_string($old['grade_level']);
        $old_s = $conn->real_escape_string($old['section_name']);
        $new_g = $conn->real_escape_string($grade);
        $new_s = $conn->real_escape_string($name);

        $conn->query("UPDATE users SET advisory_grade = '$new_g', advisory_section = '$new_s'
                      WHERE advisory_grade = '$old_g' AND advisory_section = '$old_s'");

        $stmt = $conn->prepare("UPDATE sections SET grade_level = ?, section_name = ? WHERE section_id = ?");
        $stmt->bind_param("ssi", $grade, $name, $id);
        if ($stmt->execute()) {
            $admin_id = $_SESSION['user_id'];
            $conn->query("INSERT INTO audit_logs (user_id, action) VALUES ('$admin_id', 'Updated section: $old[grade_level] - $old[section_name] → $grade - $name')");
            $message = "Section updated successfully!";
            $is_success = true;
        }
        $stmt->close();
    }
}

// DELETE
if (isset($_POST['delete_section'])) {
    $id = intval($_POST['section_id']);
    $sec = $conn->query("SELECT grade_level, section_name FROM sections WHERE section_id = '$id'")->fetch_assoc();
    if ($sec) {
        $g = $conn->real_escape_string($sec['grade_level']);
        $s = $conn->real_escape_string($sec['section_name']);
        $check = $conn->query("SELECT * FROM users WHERE advisory_grade = '$g' AND advisory_section = '$s'");
        if ($check->num_rows > 0) {
            $message = "Cannot delete — a teacher is assigned to this section.";
        } else {
            $conn->query("DELETE FROM sections WHERE section_id = '$id'");
            $admin_id = $_SESSION['user_id'];
            $conn->query("INSERT INTO audit_logs (user_id, action) VALUES ('$admin_id', 'Deleted section: $g - $s')");
            $message = "Section deleted!";
            $is_success = true;
        }
    }
}

// Fetch section to edit
$edit_section = null;
if (isset($_GET['edit_id'])) {
    $eid = intval($_GET['edit_id']);
    $edit_section = $conn->query("SELECT * FROM sections WHERE section_id = '$eid'")->fetch_assoc();
}

$sections = $conn->query("SELECT * FROM sections ORDER BY grade_level ASC, section_name ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Sections - Amuyong E-Library</title>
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

        .form-section { background: #fff; border-radius: 8px; border: 1px solid #e4e4e7; padding: 24px; box-shadow: 0 1px 2px 0 rgba(0,0,0,0.05); margin-bottom: 20px; }
        .form-section h3 { color: #09090b; font-size: 16px; font-weight: 600; margin-bottom: 15px; padding-bottom: 10px; border-bottom: 1px solid #e4e4e7; }
        .form-row { display: flex; gap: 15px; align-items: flex-end; flex-wrap: wrap; }
        .form-group { flex: 1; min-width: 180px; }
        .form-group label { display: block; margin-bottom: 6px; font-weight: 500; font-size: 13px; color: #09090b; }
        .form-group select, .form-group input { width: 100%; padding: 10px; border: 1px solid #e4e4e7; border-radius: 6px; font-size: 14px; outline: none; }
        .form-group select:focus, .form-group input:focus { border-color: #155724; }
        .btn { background-color: #155724; color: white; border: none; padding: 10px 20px; border-radius: 6px; cursor: pointer; font-weight: 600; font-size: 14px; text-decoration: none; display: inline-block; }
        .btn:hover { background-color: #2e5c2e; }
        .btn-edit { background-color: #ffc107; color: #09090b; padding: 5px 12px; border-radius: 4px; text-decoration: none; font-size: 12px; font-weight: 600; display: inline-block; }
        .btn-edit:hover { background-color: #e0a800; }

        .table-container { background: #fff; border-radius: 8px; border: 1px solid #e4e4e7; padding: 20px; box-shadow: 0 1px 2px 0 rgba(0,0,0,0.05); overflow-x: auto; }
        .table-container h3 { color: #09090b; font-size: 16px; font-weight: 600; margin-bottom: 15px; padding-bottom: 10px; border-bottom: 1px solid #e4e4e7; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #e4e4e7; font-size: 14px; }
        th { background-color: #f4f4f5; color: #09090b; font-weight: 600; font-size: 13px; }
        tr:hover { background-color: #f4f4f5; }
        .btn-delete { background-color: #dc2626; color: white; border: none; padding: 5px 12px; border-radius: 4px; cursor: pointer; font-size: 12px; font-weight: 600; }
        .btn-delete:hover { background-color: #b91c1c; }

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
            <a href="manage_sections.php" class="sub-link active"><i class="fas fa-school"></i> Manage Sections</a>
            <a href="manage_categories.php" class="sub-link"><i class="fas fa-list"></i> Manage Categories</a>
            <div class="menu-category">System Logs</div>
            <a href="audit_logs.php"><i class="fas fa-history"></i> Audit Logs</a>
            <div class="menu-category">Reports & Settings</div>
            <a href="reports.php" class="sub-link"><i class="fas fa-chart-line"></i> Reports</a>
            <a href="settings.php" class="sub-link"><i class="fas fa-cogs"></i> System Settings</a>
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
                <h1>Manage Grade Levels & Sections</h1>
                <p>Advisory classes assigned to teachers</p>
            </div>
        </div>

        <?php if (!empty($message)): ?>
            <div id="toastNotification" class="toast <?php echo $is_success ? 'success' : 'error'; ?>">
                <span class="close-btn" onclick="closeToast()">&times;</span>
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <?php if ($edit_section): ?>
        <div class="form-section" style="border: 2px solid #ffc107;">
            <h3><i class="fas fa-pen"></i> Edit Section: <?php echo htmlspecialchars($edit_section['grade_level'] . ' - ' . $edit_section['section_name']); ?></h3>
            <form method="POST" class="form-row">
                <input type="hidden" name="section_id" value="<?php echo $edit_section['section_id']; ?>">
                <div class="form-group">
                    <label>Grade Level</label>
                    <select name="grade_level" required>
                        <?php for ($g = 1; $g <= 6; $g++): $val = "Grade $g"; ?>
                            <option value="<?php echo $val; ?>" <?php echo ($edit_section['grade_level'] == $val) ? 'selected' : ''; ?>><?php echo $val; ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Section Name</label>
                    <input type="text" name="section_name" value="<?php echo htmlspecialchars($edit_section['section_name']); ?>" required>
                </div>
                <button type="submit" name="update_section" class="btn"><i class="fas fa-save"></i> Update Section</button>
                <a href="manage_sections.php" class="btn" style="background:#71717a;">Cancel</a>
            </form>
        </div>
        <?php endif; ?>

        <div class="form-section">
            <h3>Add New Section</h3>
            <form method="POST" class="form-row">
                <div class="form-group">
                    <label>Grade Level</label>
                    <select name="grade_level" required>
                        <option value="Grade 1">Grade 1</option>
                        <option value="Grade 2">Grade 2</option>
                        <option value="Grade 3">Grade 3</option>
                        <option value="Grade 4">Grade 4</option>
                        <option value="Grade 5">Grade 5</option>
                        <option value="Grade 6">Grade 6</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Section Name</label>
                    <input type="text" name="section_name" placeholder="e.g., Sampaguita" required>
                </div>
                <button type="submit" name="add_section" class="btn"><i class="fas fa-plus"></i> Add Section</button>
            </form>
        </div>

        <div class="table-container">
            <h3>Existing Sections (<?php echo $sections->num_rows; ?>)</h3>
            <table>
                <thead>
                    <tr>
                        <th>Grade Level</th>
                        <th>Section Name</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($sections->num_rows > 0): ?>
                        <?php while($row = $sections->fetch_assoc()): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($row['grade_level']); ?></strong></td>
                                <td><?php echo htmlspecialchars($row['section_name']); ?></td>
                                <td>
                                    <a href="manage_sections.php?edit_id=<?php echo $row['section_id']; ?>" class="btn-edit">Edit</a>
                                    <form method="POST" style="display:inline; margin:0;">
                                        <input type="hidden" name="section_id" value="<?php echo $row['section_id']; ?>">
                                        <button type="submit" name="delete_section" class="btn-delete" onclick="return confirm('Delete this section?');">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="3" style="text-align:center; color:#71717a;">No sections yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        function showToast() { const t = document.getElementById("toastNotification"); if (t) { t.classList.add("show"); setTimeout(() => t.classList.remove("show"), 4000); } }
        function closeToast() { const t = document.getElementById("toastNotification"); if (t) t.classList.remove("show"); }
        window.onload = showToast;
    </script>
</body>
</html>