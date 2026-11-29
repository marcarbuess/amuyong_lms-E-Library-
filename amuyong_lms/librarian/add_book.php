<?php
session_start();
require_once '../config/db_connection.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'Librarian') {
    header("Location: login.php");
    exit();
}

$message = "";
$is_success = false;
$categories_result = $conn->query("SELECT * FROM categories ORDER BY category_name ASC");

if (isset($_POST['add_book'])) {
    $title = trim($_POST['title']);
    $author = trim($_POST['author']);
    $isbn = trim($_POST['isbn']);
    $category_id = $_POST['category_id'];
    $quantity = (int)$_POST['quantity'];

    $isbn_check = $conn->query("SELECT * FROM books WHERE isbn = '$isbn'");
    if ($isbn_check->num_rows > 0) {
        $message = "A book with this ISBN already exists!";
    } elseif (!empty($title) && !empty($author) && !empty($isbn) && !empty($category_id) && $quantity > 0) {
        $stmt = $conn->prepare("INSERT INTO books (title, author, isbn, category_id, total_quantity, available_quantity) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssiii", $title, $author, $isbn, $category_id, $quantity, $quantity);
        if ($stmt->execute()) {
            $message = "Book added successfully!";
            $is_success = true;
        } else {
            $message = "Error adding book.";
        }
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Add Book - Amuyong E-Library</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', Arial, sans-serif;
        }

        body {
            display: flex;
            background-color: #f4f6f9;
            height: 100vh;
            overflow: hidden;
        }

        /* SIDEBAR */
        .sidebar {
            width: 260px;
            background-color: #1b361b;
            color: white;
            display: flex;
            flex-direction: column;
            height: 100vh;
            flex-shrink: 0;
        }

        .sidebar-header {
            padding: 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .sidebar h2 {
            font-size: 18px;
            color: #e0e0e0;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 600;
            margin-left: 20px;
        }

        .menu-items {
            flex: 1;
            overflow-y: auto;
            padding: 15px 0;
        }

        .menu-items::-webkit-scrollbar {
            width: 6px;
        }

        .menu-items::-webkit-scrollbar-thumb {
            background: #2e5c2e;
            border-radius: 3px;
        }

        .menu-category {
            padding: 10px 20px;
            font-size: 11px;
            color: #a0c0a0;
            text-transform: uppercase;
            font-weight: 600;
            margin-top: 15px;
            letter-spacing: 1px;
        }

        .sidebar a {
            color: #d1d1d1;
            text-decoration: none;
            padding: 10px 20px;
            display: flex;
            align-items: center;
            font-size: 14px;
            transition: background-color 0.2s;
            margin: 2px 10px;
            border-radius: 6px;
            font-weight: 500;
        }

        .sidebar a i {
            margin-right: 12px;
            width: 20px;
            text-align: center;
            font-size: 15px;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background-color: #2e5c2e;
            color: white;
        }

        .sidebar .sub-link {
            padding: 8px 20px 8px 45px;
            font-size: 13px;
            color: #a0c0a0;
        }

        .sidebar .sub-link:hover,
        .sidebar .sub-link.active {
            color: white;
            background-color: #2e5c2e;
        }

        /* Sidebar Footer */
        .sidebar-footer {
            padding: 15px 20px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            background-color: #152b15;
        }

        .user-info {
            margin-bottom: 10px;
        }

        .user-info .user-name {
            font-weight: 600;
            font-size: 14px;
            color: white;
            display: block;
        }

        .user-info .user-role {
            font-size: 12px;
            color: #a0c0a0;
            display: block;
            margin-top: 2px;
        }

        .sidebar .logout {
            color: #ff6b6b;
            background-color: transparent;
            margin: 0;
            padding: 8px 0;
        }

        .sidebar .logout:hover {
            background-color: #ff6b6b;
            color: white;
        }

        /* MAIN CONTENT (Shadcn Style) */
        .main-content {
            flex: 1;
            padding: 40px;
            height: 100vh;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .header {
            display: flex;
            justify-content: center;
            align-items: center;
            margin-bottom: 30px;
            width: 100%;
            max-width: 600px;
        }

        .header h1 {
            color: #09090b;
            font-size: 30px;
            font-weight: 900;
            letter-spacing: 1px;
            margin-top: 50px;
        }

        .form-section {
            background-color: #ffffff;
            border-radius: 8px;
            border: 1px solid #e4e4e7;
            padding: 30px;
            box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            width: 100%;
            max-width: 600px;
        }

        .form-row {
            display: flex;
            gap: 15px;
            margin-bottom: 15px;
            flex-wrap: wrap;
        }

        .form-group {
            flex: 1;
            min-width: 200px;
            margin-bottom: 10px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            font-size: 13px;
            color: #09090b;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #e4e4e7;
            border-radius: 6px;
            font-size: 14px;
            outline: none;
            transition: border-color 0.2s;
        }

        .form-group input:focus,
        .form-group select:focus {
            border-color: #18181b;
        }

        .btn {
            background-color: #155724;
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            width: 100%;
            font-size: 14px;
            transition: background-color 0.2s;
            margin-top: 10px;
        }

        .btn:hover {
            background-color: #333;
        }

        .toast {
            visibility: hidden;
            min-width: 350px;
            background-color: #333;
            color: #fff;
            text-align: left;
            border-radius: 8px;
            padding: 20px;
            position: fixed;
            z-index: 9999;
            right: 30px;
            top: 30px;
            opacity: 0;
            transition: opacity 0.5s, top 0.5s;
        }

        .toast.show {
            visibility: visible;
            opacity: 1;
            top: 40px;
        }

        .toast.success {
            background-color: #28a745;
            border-left: 5px solid #155724;
        }

        .toast.error {
            background-color: #dc3545;
            border-left: 5px solid #721c24;
        }

        .toast .close-btn {
            position: absolute;
            top: 10px;
            right: 15px;
            color: white;
            font-weight: bold;
            cursor: pointer;
        }
    </style>
</head>

<body>
    <div class="sidebar">
        <div class="sidebar-header">
            <h2>Librarian Panel</h2>
        </div>
        <div class="menu-items">
            <a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
            <div class="menu-category">Manage Books</div>
            <a href="add_book.php" class="sub-link active"><i class="fas fa-plus-circle"></i> Add Book</a>
            <a href="add_category.php" class="sub-link"><i class="fas fa-folder-plus"></i> Add Category</a>
            <a href="manage_books.php" class="sub-link"><i class="fas fa-list"></i> Book Inventory</a>
            <div class="menu-category">Borrow Books</div>
            <a href="process_borrow.php?type=teacher" class="sub-link"><i class="fas fa-chalkboard-teacher"></i> Teacher</a>
            <a href="process_borrow.php?type=student" class="sub-link"><i class="fas fa-user-graduate"></i> Student</a>
            <div class="menu-category">Return Books</div>
            <a href="process_return.php?type=teacher" class="sub-link"><i class="fas fa-undo"></i> Teacher</a>
            <a href="process_return.php?type=student" class="sub-link"><i class="fas fa-undo"></i> Student</a>
            <div class="menu-category">Logs</div>
            <a href="visitor_logs.php"><i class="fas fa-users"></i> Visitor Logs</a>
            <div class="menu-category">Reports</div>
            <a href="reports.php?report=analytics" class="sub-link"><i class="fas fa-chart-pie"></i> Analytics</a>
            <a href="reports.php?report=borrowing" class="sub-link"><i class="fas fa-chart-line"></i> Borrowing History</a>
            <a href="reports.php?report=books" class="sub-link"><i class="fas fa-book"></i> Book History</a>
        </div>
        <div class="sidebar-footer">
            <div class="user-info">
                <span class="user-name"><i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($_SESSION['fullname']); ?></span>
                <span class="user-role">Role: Librarian</span>
            </div>
            <a href="logout.php" class="logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>

    <div class="main-content">
        <div class="header">
            <h1>Add New Book</h1>
        </div>

        <?php if (!empty($message)): ?>
            <div id="toastNotification" class="toast <?php echo $is_success ? 'success' : 'error'; ?>">
                <span class="close-btn" onclick="closeToast()">&times;</span>
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <div class="form-section">
            <form action="add_book.php" method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label>Book Title *</label>
                        <input type="text" name="title" required>
                    </div>
                    <div class="form-group">
                        <label>Author *</label>
                        <input type="text" name="author" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>ISBN *</label>
                        <input type="text" name="isbn" required>
                    </div>
                    <div class="form-group">
                        <label>Category *</label>
                        <select name="category_id" required>
                            <option value="">-- Select --</option>
                            <?php while ($cat = $categories_result->fetch_assoc()) {
                                echo "<option value='" . $cat['category_id'] . "'>" . $cat['category_name'] . "</option>";
                            } ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Quantity *</label>
                        <input type="number" name="quantity" min="1" required>
                    </div>
                </div>
                <button type="submit" name="add_book" class="btn">Save Book</button>
            </form>
        </div>
    </div>

    <script>
        function showToast() {
            var toast = document.getElementById("toastNotification");
            if (toast) {
                toast.classList.add("show");
                setTimeout(function() {
                    toast.classList.remove("show");
                }, 4000);
            }
        }

        function closeToast() {
            var toast = document.getElementById("toastNotification");
            if (toast) {
                toast.classList.remove("show");
            }
        }
        window.onload = function() {
            showToast();
        };
    </script>
</body>

</html>