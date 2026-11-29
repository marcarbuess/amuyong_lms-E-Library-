<?php
session_start();
require_once '../config/db_connection.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'Librarian') {
    header("Location: login.php");
    exit();
}

$message = "";
$is_success = false;

// Determine borrower type from URL
$borrower_type = isset($_GET['type']) ? $_GET['type'] : 'student';
$is_teacher = ($borrower_type == 'teacher');

// HANDLE BULK BORROWING
if (isset($_POST['borrow_books'])) {
    $teacher_id = $_POST['teacher_id'];
    $student_name = trim($_POST['student_name'] ?? ''); 
    $book_ids = $_POST['book_ids'] ?? [];
    $borrow_date = date('Y-m-d');
    
    // Due date removed as per consultant request
    $due_date = '0000-00-00'; 

    $teacher_info = $conn->query("SELECT fullname, advisory_grade, advisory_section FROM users WHERE user_id = '$teacher_id'")->fetch_assoc();
    $teacher_display = htmlspecialchars($teacher_info['fullname']) . " (" . $teacher_info['advisory_grade'] . " - " . $teacher_info['advisory_section'] . ")";

    // IF TEACHER: The borrower name is just their fullname
    if ($is_teacher) {
        $student_name = $teacher_info['fullname'];
    } else {
        $student_name = ucwords(strtolower($student_name));
    }

    if (empty($book_ids)) {
        $message = "Please select at least one book.";
    } else {
        $success_count = 0;
        $error_count = 0;
        $error_messages = [];
        $borrowed_titles = [];

        foreach ($book_ids as $book_id) {
            $qty_to_borrow = (int)$_POST['quantities'][$book_id];
            if ($qty_to_borrow <= 0) continue;

            $check = $conn->query("SELECT available_quantity, title, total_quantity FROM books WHERE book_id = '$book_id'");
            $book = $check->fetch_assoc();

            if ($book && $book['available_quantity'] >= $qty_to_borrow) {
                $success = true;
                $assigned_copies = [];

                for ($i = 0; $i < $qty_to_borrow; $i++) {
                    $assigned_copy = null;
                    for ($c = 1; $c <= $book['total_quantity']; $c++) {
                        $check_copy = $conn->query("SELECT borrow_id FROM borrowings WHERE book_id = '$book_id' AND copy_number = '$c' AND status = 'Borrowed'");
                        if ($check_copy->num_rows == 0) {
                            $assigned_copy = $c;
                            break;
                        }
                    }
                    if ($assigned_copy === null) {
                        $assigned_copy = $c;
                    }

                    $stmt = $conn->prepare("INSERT INTO borrowings (user_id, book_id, borrow_date, due_date, student_name, copy_number, borrower_type) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    if ($stmt === false) {
                        $error_messages[] = "Database error: " . $conn->error;
                        $success = false;
                        break;
                    }
                    $stmt->bind_param("iissssi", $teacher_id, $book_id, $borrow_date, $due_date, $student_name, $assigned_copy, $borrower_type);
                    if (!$stmt->execute()) {
                        $success = false;
                        $stmt->close();
                        break;
                    }
                    $stmt->close();
                    $assigned_copies[] = "Copy " . $assigned_copy;
                }

                if ($success) {
                    $conn->query("UPDATE books SET available_quantity = available_quantity - $qty_to_borrow WHERE book_id = '$book_id'");

                    if (!$is_teacher && !empty($student_name)) {
                        $time_in = date('H:i:s');
                        $t_grade = $teacher_info['advisory_grade'];
                        $t_section = $teacher_info['advisory_section'];
                        $log_stmt = $conn->prepare("INSERT INTO advisory_logs (teacher_id, student_name, grade, section, book_id, time_in, log_date) VALUES (?, ?, ?, ?, ?, ?, ?)");
                        if ($log_stmt !== false) {
                            $log_stmt->bind_param("isssiss", $teacher_id, $student_name, $t_grade, $t_section, $book_id, $time_in, $borrow_date);
                            $log_stmt->execute();
                            $log_stmt->close();
                        }
                    }

                    $success_count += $qty_to_borrow;
                    $borrowed_titles[] = $book['title'] . " (" . implode(", ", $assigned_copies) . ")";
                }
            } else {
                $error_count++;
                $error_messages[] = "Not enough stock for '" . htmlspecialchars($book['title']) . "' (Requested: $qty_to_borrow, Available: " . $book['available_quantity'] . ")";
            }
        }

        if ($success_count > 0) {
            $title_list = implode("<br>", $borrowed_titles);
            $type_label = $is_teacher ? "Teacher" : "Student";
            $message = "<strong>Borrowing Successful!</strong><br>
                        Borrower Type: <strong>$type_label</strong><br>
                        Name: <strong>$student_name</strong><br>
                        Advisory: <strong>$teacher_display</strong><br>
                        Books Borrowed:<br> $title_list";
            $is_success = true;
        }
        if ($error_count > 0 || !empty($error_messages)) {
            foreach ($error_messages as $err) {
                $message .= "$err<br>";
            }
        }
    }
}

$teachers_result = $conn->query("SELECT user_id, fullname, advisory_grade, advisory_section FROM users WHERE role = 'Teacher' AND status = 'Active' ORDER BY fullname ASC");
// Added category_name to book query
$books_result = $conn->query("SELECT books.book_id, books.title, books.available_quantity, books.total_quantity, categories.category_name FROM books LEFT JOIN categories ON books.category_id = categories.category_id WHERE books.available_quantity > 0 ORDER BY books.title ASC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Borrow Books - Amuyong E-Library</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* [Keeping all your original CSS exactly as is] */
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
        .form-section { background-color: #ffffff; border-radius: 8px; border: 1px solid #e4e4e7; padding: 30px; box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05); max-width: 800px; margin: 0 auto; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 6px; font-weight: 500; font-size: 13px; color: #09090b; }
        .form-group select, .form-group input[type="text"] { width: 100%; padding: 10px; border: 1px solid #e4e4e7; border-radius: 6px; font-size: 14px; outline: none; transition: border-color 0.2s; }
        .form-group select:focus, .form-group input[type="text"]:focus { border-color: #18181b; }
        .book-list { border: 1px solid #e4e4e7; border-radius: 6px; max-height: 400px; overflow-y: auto; padding: 10px; background: #fafafa; }
        .book-item { display: flex; align-items: center; padding: 10px; border-bottom: 1px solid #e4e4e7; gap: 15px; }
        .book-item:last-child { border-bottom: none; }
        .book-item input[type="checkbox"] { transform: scale(1.2); cursor: pointer; }
        .book-info { flex: 1; display: flex; flex-direction: column; }
        .book-title { font-weight: 600; color: #09090b; font-size: 14px; }
        .stock-info { color: #71717a; font-size: 12px; margin-top: 2px; }
        
        /* Added Category Badge */
        .category-badge { background: #e4e4e7; color: #333; padding: 2px 8px; border-radius: 12px; font-size: 11px; font-weight: 600; display: inline-block; margin-top: 4px; width: fit-content; }

        .qty-input { width: 70px; padding: 8px; border: 1px solid #e4e4e7; border-radius: 6px; text-align: center; font-size: 14px; font-weight: 600; }
        .qty-input:disabled { background-color: #f4f4f5; cursor: not-allowed; }
        .btn { background-color: #155724; color: white; border: none; padding: 12px 20px; border-radius: 6px; cursor: pointer; font-weight: 600; font-size: 14px; width: 100%; transition: background-color 0.2s; margin-top: 10px; }
        .btn:hover { background-color: #333; }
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
            <a href="process_borrow.php?type=teacher" class="sub-link <?php echo $is_teacher ? 'active' : ''; ?>"><i class="fas fa-chalkboard-teacher"></i> Teacher</a>
            <a href="process_borrow.php?type=student" class="sub-link <?php echo !$is_teacher ? 'active' : ''; ?>"><i class="fas fa-user-graduate"></i> Student</a>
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
                <span class="user-role">Librarian</span>
            </div>
            <a href="logout.php" class="logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>

    <div class="main-content">
        <div class="header">
            <h1><?php echo $is_teacher ? 'Borrow Book (Teacher)' : 'Borrow Book (Student)'; ?></h1>
        </div>

        <?php if (!empty($message)): ?>
            <div id="toastNotification" class="toast <?php echo $is_success ? 'success' : 'error'; ?>">
                <span class="close-btn" onclick="closeToast()">&times;</span>
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <div class="form-section">
            <form action="process_borrow.php?type=<?php echo $borrower_type; ?>" method="POST">
                <div class="form-group">
                    <label>Select Teacher</label>
                    <select name="teacher_id" required>
                        <option value="">-- Choose Teacher --</option>
                        <?php
                        while ($teacher = $teachers_result->fetch_assoc()) {
                            echo "<option value='" . $teacher['user_id'] . "'>" . htmlspecialchars($teacher['fullname']) . " (" . $teacher['advisory_grade'] . " - " . $teacher['advisory_section'] . ")</option>";
                        }
                        ?>
                    </select>
                </div>

                <!-- Show this field ONLY for Students -->
                <?php if (!$is_teacher): ?>
                    <div class="form-group">
                        <label>Student Name *</label>
                        <input type="text" name="student_name" placeholder="e.g., Juan Dela Cruz" required>
                    </div>
                <?php endif; ?>

                <div class="form-group">
                    <label>Select Books & Input Quantity</label>
                    <div class="book-list">
                        <?php
                        if ($books_result->num_rows > 0) {
                            while ($book = $books_result->fetch_assoc()) {
                                echo "<div class='book-item'>";
                                echo "<input type='checkbox' name='book_ids[]' value='" . $book['book_id'] . "' id='book_" . $book['book_id'] . "' onchange='toggleQty(\"" . $book['book_id'] . "\")'>";
                                echo "<div class='book-info'>";
                                echo "<span class='book-title'>" . htmlspecialchars($book['title']) . "</span>";
                                if(!empty($book['category_name'])) {
                                    echo "<span class='category-badge'>" . htmlspecialchars($book['category_name']) . "</span>";
                                }
                                echo "<span class='stock-info'>Available: " . $book['available_quantity'] . " / " . $book['total_quantity'] . "</span>";
                                echo "</div>";
                                echo "<input type='number' name='quantities[" . $book['book_id'] . "]' id='qty_" . $book['book_id'] . "' class='qty-input' min='1' max='" . $book['available_quantity'] . "' value='1' disabled>";
                                echo "</div>";
                            }
                        } else {
                            echo "<p style='padding:10px;'>No books available right now.</p>";
                        }
                        ?>
                    </div>
                </div>
                <button type="submit" name="borrow_books" class="btn">Confirm Borrowing</button>
            </form>
        </div>
    </div>

    <script>
        function toggleQty(bookId) {
            var checkbox = document.getElementById('book_' + bookId);
            var qtyInput = document.getElementById('qty_' + bookId);
            if (checkbox.checked) {
                qtyInput.disabled = false;
                qtyInput.focus();
            } else {
                qtyInput.disabled = true;
                qtyInput.value = 1;
            }
        }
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