<?php
session_start();
require_once '../config/db_connection.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'Admin') {
    header("Location: login.php");
    exit();
}
$current = 'categories';

$message = "";
$is_success = false;

// Helper: capitalize each word
function capitalizeWords($str) {
    return mb_convert_case(trim($str), MB_CASE_TITLE, "UTF-8");
}

if (isset($_POST['add_category'])) {
    $name = capitalizeWords($_POST['category_name']);
    if (!empty($name)) {
        $check = $conn->prepare("SELECT * FROM categories WHERE category_name = ?");
        $check->bind_param("s", $name);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $message = "Category already exists!";
        } else {
            $stmt = $conn->prepare("INSERT INTO categories (category_name) VALUES (?)");
            $stmt->bind_param("s", $name);
            if ($stmt->execute()) {
                $admin_id = $_SESSION['user_id'];
                $conn->query("INSERT INTO audit_logs (user_id, action) VALUES ('$admin_id', 'Added category: $name')");
                $message = "Category added successfully!";
                $is_success = true;
            }
            $stmt->close();
        }
        $check->close();
    }
}

if (isset($_POST['delete_category'])) {
    $cat_id = intval($_POST['category_id']);
    $check_books = $conn->query("SELECT * FROM books WHERE category_id = '$cat_id'");
    if ($check_books->num_rows > 0) {
        $message = "Cannot delete — books are assigned to this category.";
    } else {
        $cat_name = $conn->query("SELECT category_name FROM categories WHERE category_id = '$cat_id'")->fetch_assoc()['category_name'] ?? '';
        $conn->query("DELETE FROM categories WHERE category_id = '$cat_id'");
        $admin_id = $_SESSION['user_id'];
        $conn->query("INSERT INTO audit_logs (user_id, action) VALUES ('$admin_id', 'Deleted category: $cat_name')");
        $message = "Category deleted!";
        $is_success = true;
    }
}

$categories = $conn->query("SELECT categories.category_id, categories.category_name, COUNT(books.book_id) as book_count
                            FROM categories
                            LEFT JOIN books ON categories.category_id = books.category_id
                            GROUP BY categories.category_id
                            ORDER BY categories.category_name ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Categories - Amuyong E-Library</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', Arial, sans-serif; }
        body { display: flex; background-color: #f4f6f9; height: 100vh; overflow: hidden; }

        .sidebar { width: 260px; background-color: #1b361b; color: white; display: flex; flex-direction: column; height: 100vh; flex-shrink: 0; }
        .sidebar-header { padding: 20px; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar h2 { font-size: 18px; color: #e0e0e0; text-transform: uppercase; letter-spacing: 1px; font-weight: 600;  margin-left: 30px; }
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

        .top-buttons { margin-bottom: 20px; }
        .toggle-btn { background-color: #155724; color: white; border: none; padding: 10px 20px; border-radius: 6px; cursor: pointer; font-weight: 600; font-size: 14px; }
        .toggle-btn:hover { background-color: #2e5c2e; }

        .table-container { background: #fff; border-radius: 8px; border: 1px solid #e4e4e7; padding: 20px; box-shadow: 0 1px 2px 0 rgba(0,0,0,0.05); overflow-x: auto; }
        .table-container h3 { color: #09090b; font-size: 16px; font-weight: 600; margin-bottom: 15px; padding-bottom: 10px; border-bottom: 1px solid #e4e4e7; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #e4e4e7; font-size: 14px; }
        th { background-color: #f4f4f5; color: #09090b; font-weight: 600; font-size: 13px; }
        tr:hover { background-color: #f4f4f5; }
        .btn-delete { background-color: #dc2626; color: white; border: none; padding: 5px 12px; border-radius: 4px; cursor: pointer; font-size: 12px; font-weight: 600; }
        .btn-delete:hover { background-color: #b91c1c; }

        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); }
        .modal-content { background: #fff; margin: 10% auto; padding: 24px; border-radius: 10px; width: 80%; max-width: 420px; box-shadow: 0 4px 8px rgba(0,0,0,0.2); }
        .close { color: #71717a; float: right; font-size: 28px; font-weight: bold; cursor: pointer; line-height: 1; }
        .close:hover { color: #09090b; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 6px; font-weight: 500; font-size: 13px; color: #09090b; }
        .form-group input { width: 100%; padding: 10px; border: 1px solid #e4e4e7; border-radius: 6px; font-size: 14px; outline: none; }
        .form-group input:focus { border-color: #155724; }
        .btn { background-color: #155724; color: white; border: none; padding: 10px 20px; border-radius: 6px; cursor: pointer; font-weight: 600; font-size: 14px; width: 100%; }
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
            <a href="manage_categories.php" class="sub-link active"><i class="fas fa-list"></i> Manage Categories</a>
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
                <h1>Manage Categories</h1>
                <p>Book subjects and classifications</p>
            </div>
        </div>

        <?php if (!empty($message)): ?>
            <div id="toastNotification" class="toast <?php echo $is_success ? 'success' : 'error'; ?>">
                <span class="close-btn" onclick="closeToast()">&times;</span>
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <div class="top-buttons">
            <button type="button" class="toggle-btn" onclick="openModal('categoryModal')"><i class="fas fa-plus"></i> Add New Category</button>
        </div>

        <div id="categoryModal" class="modal">
            <div class="modal-content">
                <span class="close" onclick="closeModal('categoryModal')">&times;</span>
                <h3 style="margin-bottom: 15px; color: #09090b;">Add New Category</h3>
                <form method="POST">
                    <div class="form-group">
                        <label>Category Name *</label>
                        <input type="text" name="category_name" placeholder="e.g., History, Science" required>
                    </div>
                    <button type="submit" name="add_category" class="btn">Save Category</button>
                </form>
            </div>
        </div>

        <div class="table-container">
            <h3>Existing Categories (<?php echo $categories->num_rows; ?>)</h3>
            <table>
                <thead>
                    <tr>
                        <th>Category Name</th>
                        <th>Books Count</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($categories->num_rows > 0): ?>
                        <?php while($row = $categories->fetch_assoc()): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($row['category_name']); ?></strong></td>
                                <td><?php echo $row['book_count']; ?></td>
                                <td>
                                    <form method="POST" style="margin:0;">
                                        <input type="hidden" name="category_id" value="<?php echo $row['category_id']; ?>">
                                        <button type="submit" name="delete_category" class="btn-delete" onclick="return confirm('Delete this category?');">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="3" style="text-align:center; color:#71717a;">No categories yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        function openModal(id) { document.getElementById(id).style.display = 'block'; }
        function closeModal(id) { document.getElementById(id).style.display = 'none'; }
        window.onclick = function(e) { if (e.target.classList.contains('modal')) e.target.style.display = 'none'; }
        function showToast() { const t = document.getElementById("toastNotification"); if (t) { t.classList.add("show"); setTimeout(() => t.classList.remove("show"), 4000); } }
        function closeToast() { const t = document.getElementById("toastNotification"); if (t) t.classList.remove("show"); }
        window.onload = showToast;
    </script>
</body>
</html>