<?php
session_start();
require_once '../config/db_connection.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'Librarian') {
    header("Location: login.php");
    exit();
}

$message = "";
$is_success = false;

// HANDLE RETURN
if (isset($_POST['return_book'])) {
    $borrow_id = $_POST['borrow_id'];
    $book_id = $_POST['book_id'];
    $return_date = date('Y-m-d');

    // Update the borrowing record
    $stmt = $conn->prepare("UPDATE borrowings SET status = 'Returned', return_date = ? WHERE borrow_id = ?");
    $stmt->bind_param("si", $return_date, $borrow_id);

    if ($stmt->execute()) {
        // Add the book back to available stock
        $conn->query("UPDATE books SET available_quantity = available_quantity + 1 WHERE book_id = '$book_id'");
        $message = "Book copy returned successfully!";
        $is_success = true;
    } else {
        $message = "Error processing return.";
    }
    $stmt->close();
}

// Determine borrower type from URL
$borrower_type = isset($_GET['type']) ? $_GET['type'] : 'student';
$is_teacher = ($borrower_type == 'teacher');

// SETUP PAGINATION
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;
$today = date('Y-m-d');

// Build the SQL based on the borrower type
if ($is_teacher) {
    $base_sql = " FROM borrowings 
                  JOIN users ON borrowings.user_id = users.user_id 
                  JOIN books ON borrowings.book_id = books.book_id 
                  LEFT JOIN categories ON books.category_id = categories.category_id
                  WHERE borrowings.borrower_type = 'Teacher'";
} else {
    $base_sql = " FROM borrowings 
                  JOIN users ON borrowings.user_id = users.user_id 
                  JOIN books ON borrowings.book_id = books.book_id 
                  LEFT JOIN categories ON books.category_id = categories.category_id
                  WHERE borrowings.borrower_type = 'Student'";
}

// Show both active and recently returned books (so they can see "Returned Overdue")
$sql = "SELECT borrowings.borrow_id, borrowings.user_id, users.fullname as teacher_name, 
        users.advisory_grade, users.advisory_section, borrowings.student_name, 
        borrowings.book_id, borrowings.copy_number, books.title, categories.category_name, 
        borrowings.borrow_date, borrowings.due_date, borrowings.return_date, borrowings.status 
        $base_sql 
        ORDER BY borrowings.status ASC, books.title ASC, borrowings.copy_number ASC 
        LIMIT $limit OFFSET $offset";

$result = $conn->query($sql);

// Pagination calculation (removed count limit for simplicity since we show all, but keeping structure)
$count_sql = "SELECT COUNT(*) as total $base_sql";
$total_rows = $conn->query($count_sql)->fetch_assoc()['total'];
$total_pages = ceil($total_rows / $limit);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Return Book - Amuyong E-Library</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', Arial, sans-serif; }
        body { display: flex; background-color: #f4f6f9; height: 100vh; overflow: hidden; }
        .sidebar { width: 260px; background-color: #1b361b; color: white; display: flex; flex-direction: column; height: 100vh; flex-shrink: 0; }
        .sidebar-header { padding: 20px; border-bottom: 1px solid rgba(255, 255, 255, 0.1); }
        .sidebar h2 { font-size: 18px; color: #e0e0e0; text-transform: uppercase; letter-spacing: 1px; font-weight: 600; margin-left: 20px; }
        .menu-items { flex: 1; overflow-y: auto; padding: 15px 0; }
        .menu-items::-webkit-scrollbar { width: 6px; }
        .menu-items::-webkit-scrollbar-thumb { background: #2e5c2e; border-radius: 3px; }
        .menu-category { padding: 10px 20px; font-size: 11px; color: #a0c0a0; text-transform: uppercase; font-weight: 600; margin-top: 15px; letter-spacing: 1px; }
        .sidebar a { color: #d1d1d1; text-decoration: none; padding: 10px 20px; display: flex; align-items: center; font-size: 14px; transition: background-color 0.2s; margin: 2px 10px; border-radius: 6px; font-weight: 500; }
        .sidebar a i { margin-right: 12px; width: 20px; text-align: center; font-size: 15px; }
        .sidebar a:hover, .sidebar a.active { background-color: #2e5c2e; color: white; }
        .sidebar .sub-link { padding: 8px 20px 8px 45px; font-size: 13px; color: #a0c0a0; }
        .sidebar .sub-link:hover, .sidebar .sub-link.active { color: white; background-color: #2e5c2e; }
        .sidebar-footer { padding: 15px 20px; border-top: 1px solid rgba(255, 255, 255, 0.1); background-color: #152b15; }
        .user-info { margin-bottom: 10px; }
        .user-info .user-name { font-weight: 600; font-size: 14px; color: white; display: block; }
        .user-info .user-role { font-size: 12px; color: #a0c0a0; display: block; margin-top: 2px; }
        .sidebar .logout { color: #ff6b6b; background-color: transparent; margin: 0; padding: 8px 0; }
        .sidebar .logout:hover { background-color: #ff6b6b; color: white; }
        .main-content { flex: 1; padding: 40px; height: 100vh; overflow-y: auto; }
        .header { display: flex; justify-content: center; align-items: center; margin-bottom: 30px; }
        .header h1 { color: #09090b; font-size: 24px; font-weight: 700; letter-spacing: -0.5px; }
        .table-container { background-color: #ffffff; border-radius: 8px; border: 1px solid #e4e4e7; padding: 20px; box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05); overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #e4e4e7; font-size: 14px; vertical-align: top; }
        th { background-color: #f4f4f5; color: #09090b; font-weight: 600; }
        tr:hover { background-color: #f4f4f5; }
        .btn-return { background-color: #ff9800; color: white; border: none; padding: 6px 12px; border-radius: 4px; cursor: pointer; font-weight: 600; font-size: 12px; transition: 0.2s; }
        .btn-return:hover { background-color: #e68a00; }
        
        /* Status Colors */
        .status-borrowed { color: orange; font-weight: 600; }
        .status-overdue { color: red; font-weight: 600; }
        .status-returned { color: green; font-weight: 600; }
        .status-returned-overdue { color: #b91c1c; font-weight: 600; } /* Dark red for returned overdue */
        
        .teacher-info { font-size: 12px; color: #71717a; display: block; margin-top: 2px; }
        .student-info { font-size: 13px; color: #09090b; font-weight: 600; display: block; }
        .book-copy-title { font-weight: 600; color: #09090b; font-size: 14px; }
        .copy-number { color: #71717a; font-weight: 500; font-size: 12px; }
        
        .category-badge { background: #e4e4e7; color: #333; padding: 2px 8px; border-radius: 12px; font-size: 11px; font-weight: 600; display: inline-block; margin-top: 4px; }

        .pagination { display: flex; justify-content: center; gap: 10px; margin-top: 20px; }
        .pagination a { padding: 6px 12px; background: #09090b; color: white; text-decoration: none; border-radius: 4px; font-weight: 500; font-size: 13px; }
        .pagination a:hover { background: #333; }
        .pagination .disabled { background: #e4e4e7; color: #71717a; cursor: not-allowed; }
        .toast { visibility: hidden; min-width: 350px; background-color: #333; color: #fff; text-align: left; border-radius: 8px; padding: 20px; position: fixed; z-index: 9999; right: 30px; top: 30px; opacity: 0; transition: opacity 0.5s, top 0.5s; }
        .toast.show { visibility: visible; opacity: 1; top: 40px; }
        .toast.success { background-color: #28a745; border-left: 5px solid #155724; }
        .toast.error { background-color: #dc3545; border-left: 5px solid #721c24; }
        .toast .close-btn { position: absolute; top: 10px; right: 15px; color: white; font-weight: bold; cursor: pointer; }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-header"><h2>Librarian Panel</h2></div>
        <div class="menu-items">
            <a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
            <div class="menu-category">Manage Books</div>
            <a href="add_book.php" class="sub-link"><i class="fas fa-plus-circle"></i> Add Book</a>
            <a href="add_category.php" class="sub-link"><i class="fas fa-folder-plus"></i> Add Category</a>
            <a href="manage_books.php" class="sub-link"><i class="fas fa-list"></i> Book Inventory</a>
            <div class="menu-category">Borrow Books</div>
            <a href="process_borrow.php?type=teacher" class="sub-link"><i class="fas fa-chalkboard-teacher"></i> Teacher</a>
            <a href="process_borrow.php?type=student" class="sub-link"><i class="fas fa-user-graduate"></i> Student</a>
            <div class="menu-category">Return Books</div>
            <a href="process_return.php?type=teacher" class="sub-link <?php echo $is_teacher ? 'active' : ''; ?>"><i class="fas fa-undo"></i> Teacher</a>
            <a href="process_return.php?type=student" class="sub-link <?php echo !$is_teacher ? 'active' : ''; ?>"><i class="fas fa-undo"></i> Student</a>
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
                <span class="user-role">Librarian</span>
            </div>
            <a href="logout.php" class="logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>

    <div class="main-content">
        <div class="header">
            <h1><?php echo $is_teacher ? 'Return Book (Teacher)' : 'Return Book (Student)'; ?></h1>
        </div>

        <?php if (!empty($message)): ?>
            <div id="toastNotification" class="toast <?php echo $is_success ? 'success' : 'error'; ?>">
                <span class="close-btn" onclick="closeToast()">&times;</span>
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Book Details</th>
                        <th>Borrower</th>
                        <th>Due Date</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if ($result->num_rows > 0) {
                        while ($row = $result->fetch_assoc()) {
                            
                            // FORMAT DATES
                            $formatted_due = date('M d, Y', strtotime($row['due_date']));
                            
                            // DETERMINE STATUS AND COLORS
                            if ($row['status'] == 'Borrowed') {
                                // Active Borrowed Items
                                if ($today > $row['due_date']) {
                                    $status_display = "<span class='status-overdue'>Overdue</span>";
                                    $due_date_color = "red";
                                } else {
                                    $status_display = "<span class='status-borrowed'>Borrowed</span>";
                                    $due_date_color = "#333";
                                }
                                $action_button = "
                                    <form action='process_return.php?type=$borrower_type' method='POST' style='margin:0;'>
                                        <input type='hidden' name='borrow_id' value='" . $row['borrow_id'] . "'>
                                        <input type='hidden' name='book_id' value='" . $row['book_id'] . "'>
                                        <button type='submit' name='return_book' class='btn-return'>Return Copy</button>
                                    </form>";
                            } else {
                                // Returned Items
                                if ($row['return_date'] > $row['due_date']) {
                                    $status_display = "<span class='status-returned-overdue'>Returned Overdue</span>";
                                } else {
                                    $status_display = "<span class='status-returned'>Returned</span>";
                                }
                                $due_date_color = "#71717a"; // Gray out due date for returned items
                                $action_button = "<span style='color:#71717a; font-size:12px; font-style:italic;'>Completed</span>";
                            }

                            echo "<tr>";
                            echo "<td>
                                    <div class='book-copy-title'>" . htmlspecialchars($row['title']) . " <span class='copy-number'>(Copy " . $row['copy_number'] . ")</span></div>";
                            if(!empty($row['category_name'])) {
                                echo "<span class='category-badge'>" . htmlspecialchars($row['category_name']) . "</span>";
                            }
                            echo "</td>";
                            
                            echo "<td>
                                    <span class='student-info'>" . htmlspecialchars($row['student_name']) . "</span>
                                    <span class='teacher-info'>Advisory: " . htmlspecialchars($row['teacher_name']) . "</span>
                                  </td>";
                            
                            echo "<td style='color:" . $due_date_color . "; font-weight:600;'>" . $formatted_due . "</td>";
                            echo "<td>" . $status_display . "</td>";
                            echo "<td>" . $action_button . "</td>";
                            echo "</tr>";
                        }
                    } else {
                        $empty_message = $is_teacher ? "No borrowings found for teachers." : "No borrowings found for students.";
                        echo "<tr><td colspan='5' style='text-align:center;'>" . $empty_message . "</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>

        <?php if ($total_pages > 1): ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="process_return.php?type=<?php echo $borrower_type; ?>&page=<?php echo $page - 1; ?>">Previous</a>
                <?php else: ?>
                    <span class="disabled">Previous</span>
                <?php endif; ?>

                <span style="padding: 6px 12px; font-weight: 600; color: #09090b; font-size: 13px;">Page <?php echo $page; ?> of <?php echo $total_pages; ?></span>

                <?php if ($page < $total_pages): ?>
                    <a href="process_return.php?type=<?php echo $borrower_type; ?>&page=<?php echo $page + 1; ?>">Next</a>
                <?php else: ?>
                    <span class="disabled">Next</span>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <script>
        function showToast() {
            var toast = document.getElementById("toastNotification");
            if (toast) {
                toast.classList.add("show");
                setTimeout(function() { toast.classList.remove("show"); }, 4000);
            }
        }
        function closeToast() {
            var toast = document.getElementById("toastNotification");
            if (toast) { toast.classList.remove("show"); }
        }
        window.onload = function() { showToast(); };
    </script>
</body>
</html>