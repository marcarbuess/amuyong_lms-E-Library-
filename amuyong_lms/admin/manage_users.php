<?php
session_start();
require_once '../config/db_connection.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'Admin') {
    header("Location: login.php");
    exit();
}
$current = 'users';

$message = "";
$is_success = false;

// Helper: capitalize each word
function capitalizeWords($str) {
    return mb_convert_case(trim($str), MB_CASE_TITLE, "UTF-8");
}

// Fetch sections ONCE into an array
$sections_arr = [];
$sections_result = $conn->query("SELECT * FROM sections ORDER BY grade_level, section_name");
while ($s = $sections_result->fetch_assoc()) $sections_arr[] = $s;

// ADD USER
if (isset($_POST['add_user'])) {
    $fullname = capitalizeWords($_POST['fullname']);
    $username = trim($_POST['username']);
    $password = md5(trim($_POST['password']));
    $role = $_POST['role'];
    $grade = NULL;
    $section = NULL;

    if ($role == 'Teacher' && !empty($_POST['section_id'])) {
        $sid = intval($_POST['section_id']);
        $sec_info = $conn->query("SELECT grade_level, section_name FROM sections WHERE section_id = '$sid'")->fetch_assoc();
        if ($sec_info) { $grade = $sec_info['grade_level']; $section = $sec_info['section_name']; }
    }

    $stmt = $conn->prepare("INSERT INTO users (fullname, username, password, role, advisory_grade, advisory_section, status) VALUES (?, ?, ?, ?, ?, ?, 'Active')");
    $stmt->bind_param("ssssss", $fullname, $username, $password, $role, $grade, $section);
    if ($stmt->execute()) {
        $admin_id = $_SESSION['user_id'];
        $conn->query("INSERT INTO audit_logs (user_id, action) VALUES ('$admin_id', 'Created new $role: $fullname')");
        $message = "User added successfully!";
        $is_success = true;
    }
    $stmt->close();
}

// EDIT USER
if (isset($_POST['update_user'])) {
    $user_id = intval($_POST['user_id']);
    $fullname = capitalizeWords($_POST['fullname']);
    $username = trim($_POST['username']);
    $password_raw = trim($_POST['password']);
    $role = $_POST['role'];
    $grade = NULL;
    $section = NULL;

    if ($role == 'Teacher' && !empty($_POST['section_id'])) {
        $sid = intval($_POST['section_id']);
        $sec_info = $conn->query("SELECT grade_level, section_name FROM sections WHERE section_id = '$sid'")->fetch_assoc();
        if ($sec_info) { $grade = $sec_info['grade_level']; $section = $sec_info['section_name']; }
    }

    if (!empty($password_raw)) {
        $password = md5($password_raw);
        $stmt = $conn->prepare("UPDATE users SET fullname=?, username=?, password=?, role=?, advisory_grade=?, advisory_section=? WHERE user_id=?");
        $stmt->bind_param("ssssssi", $fullname, $username, $password, $role, $grade, $section, $user_id);
    } else {
        $stmt = $conn->prepare("UPDATE users SET fullname=?, username=?, role=?, advisory_grade=?, advisory_section=? WHERE user_id=?");
        $stmt->bind_param("sssssi", $fullname, $username, $role, $grade, $section, $user_id);
    }

    if ($stmt->execute()) {
        $admin_id = $_SESSION['user_id'];
        $conn->query("INSERT INTO audit_logs (user_id, action) VALUES ('$admin_id', 'Updated user: $fullname')");
        $message = "User updated successfully!";
        $is_success = true;
    }
    $stmt->close();
}

// TOGGLE STATUS
if (isset($_POST['toggle_status'])) {
    $user_id = intval($_POST['user_id']);
    $current_status = $_POST['current_status'];
    $new_status = ($current_status == 'Active') ? 'Inactive' : 'Active';
    $conn->query("UPDATE users SET status = '$new_status' WHERE user_id = '$user_id' AND role != 'Admin'");
    $admin_id = $_SESSION['user_id'];
    $conn->query("INSERT INTO audit_logs (user_id, action) VALUES ('$admin_id', 'Changed user ID $user_id status to $new_status')");
    $message = "User status updated to $new_status.";
    $is_success = true;
}

// DELETE USER
if (isset($_POST['delete_user'])) {
    $user_id = intval($_POST['user_id']);
    // Get user info first
    $u = $conn->query("SELECT fullname, role FROM users WHERE user_id = '$user_id' AND role != 'Admin'")->fetch_assoc();
    if ($u) {
        // Check if user has active borrowings
        $active = $conn->query("SELECT COUNT(*) as c FROM borrowings WHERE user_id = '$user_id' AND status = 'Borrowed'")->fetch_assoc()['c'];
        if ($active > 0) {
            $message = "Cannot delete — user has $active active borrowing(s).";
        } else {
            // Reassign borrowings history to null (or keep — depends on schema)
            $conn->query("DELETE FROM users WHERE user_id = '$user_id' AND role != 'Admin'");
            $admin_id = $_SESSION['user_id'];
            $conn->query("INSERT INTO audit_logs (user_id, action) VALUES ('$admin_id', 'Deleted user: $u[fullname] ($u[role])')");
            $message = "User deleted successfully!";
            $is_success = true;
        }
    } else {
        $message = "User not found or cannot be deleted.";
    }
}

$edit_user = null;
if (isset($_GET['edit_id'])) {
    $edit_id = intval($_GET['edit_id']);
    $edit_user = $conn->query("SELECT * FROM users WHERE user_id = '$edit_id'")->fetch_assoc();
}

$users = $conn->query("SELECT * FROM users WHERE role != 'Admin' ORDER BY role, fullname");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Users - Amuyong E-Library</title>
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
        .form-row { display: flex; gap: 15px; margin-bottom: 15px; flex-wrap: wrap; }
        .form-group { flex: 1; min-width: 160px; }
        .form-group label { display: block; margin-bottom: 6px; font-weight: 500; font-size: 13px; color: #09090b; }
        .form-group input, .form-group select { width: 100%; padding: 10px; border: 1px solid #e4e4e7; border-radius: 6px; font-size: 14px; outline: none; }
        .form-group input:focus, .form-group select:focus { border-color: #155724; }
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
        .badge { padding: 4px 10px; border-radius: 12px; font-size: 11px; font-weight: 700; }
        .active-badge { background-color: #d4edda; color: #155724; }
        .inactive-badge { background-color: #f8d7da; color: #721c24; }
        .role-badge { background: #e4e4e7; color: #09090b; }
        .btn-small { padding: 5px 10px; font-size: 12px; border: none; border-radius: 4px; cursor: pointer; font-weight: 600; }
        .btn-deactivate { background-color: #dc2626; color: white; }
        .btn-activate { background-color: #28a745; color: white; }
        .btn-delete-user { background-color: #7f1d1d; color: white; padding: 5px 10px; font-size: 12px; border: none; border-radius: 4px; cursor: pointer; font-weight: 600; }
        .btn-delete-user:hover { background-color: #991b1b; }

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
            <a href="manage_users.php" class="sub-link active"><i class="fas fa-users-cog"></i> Manage Users</a>
            <a href="manage_sections.php" class="sub-link"><i class="fas fa-school"></i> Manage Sections</a>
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
                <h1>Manage Users</h1>
                <p>Librarians and Teachers</p>
            </div>
        </div>

        <?php if (!empty($message)): ?>
            <div id="toastNotification" class="toast <?php echo $is_success ? 'success' : 'error'; ?>">
                <span class="close-btn" onclick="closeToast()">&times;</span>
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <?php if ($edit_user): ?>
        <div class="form-section" style="border: 2px solid #ffc107;">
            <h3><i class="fas fa-pen"></i> Edit User: <?php echo htmlspecialchars($edit_user['fullname']); ?></h3>
            <form method="POST">
                <input type="hidden" name="user_id" value="<?php echo $edit_user['user_id']; ?>">
                <div class="form-row">
                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" name="fullname" value="<?php echo htmlspecialchars($edit_user['fullname']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Username</label>
                        <input type="text" name="username" value="<?php echo htmlspecialchars($edit_user['username']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Password (leave blank to keep)</label>
                        <input type="text" name="password" placeholder="New password">
                    </div>
                    <div class="form-group">
                        <label>Role</label>
                        <select name="role" id="editRole" onchange="toggleEditSection()">
                            <option value="Librarian" <?php echo $edit_user['role'] == 'Librarian' ? 'selected' : ''; ?>>Librarian</option>
                            <option value="Teacher" <?php echo $edit_user['role'] == 'Teacher' ? 'selected' : ''; ?>>Teacher</option>
                        </select>
                    </div>
                </div>
                <div class="form-row" id="editSectionField" style="<?php echo $edit_user['role'] == 'Teacher' ? '' : 'display:none;'; ?>">
                    <div class="form-group">
                        <label>Assigned Section</label>
                        <select name="section_id">
                            <option value="">-- Select Section --</option>
                            <?php foreach ($sections_arr as $s): 
                                $is_current = ($edit_user['advisory_grade'] == $s['grade_level'] && $edit_user['advisory_section'] == $s['section_name']);
                            ?>
                                <option value="<?php echo $s['section_id']; ?>" <?php echo $is_current ? 'selected' : ''; ?>>
                                    <?php echo $s['grade_level'] . ' - ' . $s['section_name']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <button type="submit" name="update_user" class="btn"><i class="fas fa-save"></i> Update User</button>
                <a href="manage_users.php" class="btn" style="background:#71717a;">Cancel</a>
            </form>
        </div>
        <?php endif; ?>

        <div class="form-section">
            <h3><i class="fas fa-user-plus"></i> Add New User</h3>
            <form method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" name="fullname" required>
                    </div>
                    <div class="form-group">
                        <label>Username</label>
                        <input type="text" name="username" required>
                    </div>
                    <div class="form-group">
                        <label>Password</label>
                        <input type="text" name="password" required>
                    </div>
                    <div class="form-group">
                        <label>Role</label>
                        <select name="role" id="addRole" onchange="toggleAddSection()" required>
                            <option value="">-- Select --</option>
                            <option value="Librarian">Librarian</option>
                            <option value="Teacher">Teacher</option>
                        </select>
                    </div>
                </div>
                <div class="form-row" id="addSectionField" style="display:none;">
                    <div class="form-group">
                        <label>Assigned Section (for Teachers)</label>
                        <select name="section_id">
                            <option value="">-- Select Section --</option>
                            <?php foreach ($sections_arr as $s): ?>
                                <option value="<?php echo $s['section_id']; ?>">
                                    <?php echo $s['grade_level'] . ' - ' . $s['section_name']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <button type="submit" name="add_user" class="btn"><i class="fas fa-plus"></i> Add User</button>
            </form>
        </div>

        <div class="table-container">
            <h3>Existing Users (<?php echo $users->num_rows; ?>)</h3>
            <table>
                <thead>
                    <tr>
                        <th>Full Name</th>
                        <th>Username</th>
                        <th>Role</th>
                        <th>Advisory</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($users->num_rows > 0): ?>
                        <?php while($row = $users->fetch_assoc()):
                            $advisory = ($row['role'] == 'Teacher') ? $row['advisory_grade'] . " - " . $row['advisory_section'] : "—";
                            $status_class = ($row['status'] == 'Active') ? 'active-badge' : 'inactive-badge';
                        ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($row['fullname']); ?></strong></td>
                                <td><?php echo htmlspecialchars($row['username']); ?></td>
                                <td><span class="badge role-badge"><?php echo $row['role']; ?></span></td>
                                <td><?php echo $advisory; ?></td>
                                <td><span class="badge <?php echo $status_class; ?>"><?php echo $row['status']; ?></span></td>
                                <td>
                                    <a href="manage_users.php?edit_id=<?php echo $row['user_id']; ?>" class="btn-edit">Edit</a>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="user_id" value="<?php echo $row['user_id']; ?>">
                                        <input type="hidden" name="current_status" value="<?php echo $row['status']; ?>">
                                        <button type="submit" name="toggle_status" class="btn-small <?php echo ($row['status'] == 'Active' ? 'btn-deactivate' : 'btn-activate'); ?>" onclick="return confirm('Change status?');">
                                            <?php echo ($row['status'] == 'Active' ? 'Deactivate' : 'Activate'); ?>
                                        </button>
                                    </form>
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to permanently delete this user? This cannot be undone.');">
                                        <input type="hidden" name="user_id" value="<?php echo $row['user_id']; ?>">
                                        <button type="submit" name="delete_user" class="btn-delete-user">
                                            <i class="fas fa-trash"></i> Delete
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="6" style="text-align:center; color:#71717a;">No users yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        function toggleAddSection() {
            document.getElementById('addSectionField').style.display = (document.getElementById('addRole').value === 'Teacher') ? 'flex' : 'none';
        }
        function toggleEditSection() {
            document.getElementById('editSectionField').style.display = (document.getElementById('editRole').value === 'Teacher') ? 'flex' : 'none';
        }
        function showToast() { const t = document.getElementById("toastNotification"); if (t) { t.classList.add("show"); setTimeout(() => t.classList.remove("show"), 4000); } }
        function closeToast() { const t = document.getElementById("toastNotification"); if (t) t.classList.remove("show"); }
        window.onload = showToast;
    </script>
</body>
</html>