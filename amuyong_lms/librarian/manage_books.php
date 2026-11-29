<?php
session_start();
require_once '../config/db_connection.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'Librarian') {
    header("Location: login.php");
    exit();
}

$message = "";
$is_success = false;

// --- AUTHOR FORMATTING FUNCTION ---
function format_authors($author_string) {
    $authors = explode(',', $author_string);
    $formatted_authors = [];
    foreach ($authors as $author) {
        $author = trim($author);
        if (empty($author)) continue;
        $author = strtolower($author);
        $author = ucwords($author);
        $author = preg_replace_callback('/\b([a-z])\./', function($matches) {
            return strtoupper($matches[1]) . '.';
        }, $author);
        $author = preg_replace_callback('/\b(De|La|Del|Van|Von)\b/', function($matches) {
            return strtolower($matches[0]);
        }, $author);
        $author = ucfirst($author);
        $formatted_authors[] = $author;
    }
    return implode('<br>', $formatted_authors);
}

// HANDLE EDIT BOOK
if (isset($_POST['update_book'])) {
    $book_id = $_POST['book_id'];
    $title = trim($_POST['title']);
    $author_raw = $_POST['author']; 
    $author_parts = explode(',', $author_raw);
    $cleaned_authors = [];
    foreach ($author_parts as $part) {
        $part = trim($part);
        if (empty($part)) continue;
        $part = strtolower($part);
        $part = ucwords($part);
        $part = preg_replace_callback('/\b([a-z])\./', function($m) { return strtoupper($m[1]) . '.'; }, $part);
        $part = preg_replace_callback('/\b(De|La|Del|Van|Von)\b/', function($m) { return strtolower($m[0]); }, $part);
        $part = ucfirst($part);
        $cleaned_authors[] = $part;
    }
    $author = implode(', ', $cleaned_authors);
    $isbn = trim($_POST['isbn']);
    $category_id = $_POST['category_id'];
    $new_total = (int)$_POST['total_quantity'];
    $status = $_POST['status'];

    if ($status == 'Out of Stock') {
        $new_available = 0;
    } else {
        $new_available = $new_total;
    }

    $stmt = $conn->prepare("UPDATE books SET title=?, author=?, isbn=?, category_id=?, total_quantity=?, available_quantity=? WHERE book_id=?");
    $stmt->bind_param("sssiiii", $title, $author, $isbn, $category_id, $new_total, $new_available, $book_id);

    if ($stmt->execute()) {
        $message = "Book updated successfully!";
        $is_success = true;
    }
    $stmt->close();
}

// HANDLE DELETE BOOK
if (isset($_POST['delete_book'])) {
    $book_id = $_POST['book_id'];
    $check = $conn->query("SELECT * FROM borrowings WHERE book_id = '$book_id' AND status = 'Borrowed'");
    if ($check->num_rows > 0) {
        $message = "Cannot delete book because it is currently borrowed.";
    } else {
        $conn->query("DELETE FROM books WHERE book_id = '$book_id'");
        $message = "Book deleted successfully!";
        $is_success = true;
    }
}

$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$sql = "SELECT books.*, categories.category_name FROM books LEFT JOIN categories ON books.category_id = categories.category_id";
// DEFENSIVE FILTER: hide any teacher-origin books (Unknown author, qty 1, avail 0)
$sql .= " WHERE NOT (books.author = 'Unknown' AND books.total_quantity = 1 AND books.available_quantity = 0)";
if (!empty($search)) {
    $sql .= " AND (books.title LIKE '%$search%' OR books.author LIKE '%$search%' OR books.isbn LIKE '%$search%' OR categories.category_name LIKE '%$search%')";
}
$sql .= " ORDER BY books.title ASC";
$books_result = $conn->query($sql);

$categories_result = $conn->query("SELECT * FROM categories ORDER BY category_name ASC");

$edit_book = null;
if (isset($_GET['edit_id'])) {
    $edit_id = $_GET['edit_id'];
    $edit_book = $conn->query("SELECT * FROM books WHERE book_id = '$edit_id'")->fetch_assoc();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Book Inventory - Amuyong E-Library</title>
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
        .header h1 { color: #09090b; font-size: 24px; font-weight: 700; letter-spacing: 1px; margin-top: 30px; }
        .table-container { background-color: #ffffff; border-radius: 8px; border: 1px solid #e4e4e7; padding: 20px; box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05); overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #e4e4e7; font-size: 14px; }
        th { background-color: #f4f4f5; color: #09090b; font-weight: 600; }
        tr:hover { background-color: #f4f4f5; }
        .stock-badge { padding: 4px 10px; border-radius: 12px; font-size: 12px; font-weight: 600; }
        .in-stock { background-color: #d4edda; color: #155724; }
        .out-stock { background-color: #f8d7da; color: #721c24; }
        .btn-edit { background-color: #18181b; color: white; padding: 5px 10px; border-radius: 4px; text-decoration: none; font-size: 12px; font-weight: 500; transition: 0.2s; }
        .btn-edit:hover { background-color: #333; }
        .btn-delete { background-color: #dc3545; color: white; border: none; padding: 5px 10px; border-radius: 4px; cursor: pointer; font-size: 12px; font-weight: 500; transition: 0.2s; }
        .btn-delete:hover { background-color: #a71d2a; }
        .search-bar { display: flex; gap: 10px; margin-bottom: 20px; }
        .btn { background-color: #155724; color: white; border: none; padding: 10px 20px; border-radius: 6px; cursor: pointer; font-weight: 600; text-decoration: none; display: inline-block; font-size: 14px; }
        .btn:hover { background-color: #333; }
        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0, 0, 0, 0.5); }
        .modal-content { background-color: #fefefe; margin: 5% auto; padding: 20px; border: 1px solid #e4e4e7; border-radius: 8px; width: 80%; max-width: 600px; box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1); }
        .close { color: #aaa; float: right; font-size: 28px; font-weight: bold; cursor: pointer; }
        .close:hover { color: black; }
        .form-row { display: flex; gap: 15px; margin-bottom: 15px; flex-wrap: wrap; }
        .form-group { flex: 1; min-width: 200px; margin-bottom: 10px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: 500; font-size: 13px; color: #09090b; }
        .form-group input, .form-group select { width: 100%; padding: 10px; border: 1px solid #e4e4e7; border-radius: 6px; font-size: 14px; }
        .toast { visibility: hidden; min-width: 350px; background-color: #333; color: #fff; text-align: left; border-radius: 8px; padding: 20px; position: fixed; z-index: 9999; right: 30px; top: 30px; opacity: 0; transition: opacity 0.5s, top 0.5s; }
        .toast.show { visibility: visible; opacity: 1; top: 40px; }
        .toast.success { background-color: #28a745; border-left: 5px solid #155724; }
        .toast.error { background-color: #dc3545; border-left: 5px solid #721c24; }
        .toast .close-btn { position: absolute; top: 10px; right: 15px; color: white; font-weight: bold; cursor: pointer; }
        .author-list { font-size: 12px; color: #52525b; line-height: 1.4; }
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
            <a href="manage_books.php" class="sub-link active"><i class="fas fa-list"></i> Book Inventory</a>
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
                <span class="user-role">Librarian</span>
            </div>
            <a href="logout.php" class="logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>

    <div class="main-content">
        <div class="header"><h1>Book Inventory</h1></div>

        <?php if (!empty($message)): ?>
            <div id="toastNotification" class="toast <?php echo $is_success ? 'success' : 'error'; ?>">
                <span class="close-btn" onclick="closeToast()">&times;</span>
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <?php if ($edit_book): ?>
            <div id="editBookModal" class="modal" style="display: block;">
                <div class="modal-content">
                    <span class="close" onclick="window.location.href='manage_books.php'">&times;</span>
                    <h3 style="margin-bottom: 15px; color: #09090b;">Edit Book: <?php echo htmlspecialchars($edit_book['title']); ?></h3>
                    <form action="manage_books.php" method="POST">
                        <input type="hidden" name="book_id" value="<?php echo $edit_book['book_id']; ?>">
                        <div class="form-row">
                            <div class="form-group">
                                <label>Book Title *</label>
                                <input type="text" name="title" value="<?php echo htmlspecialchars($edit_book['title']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Author(s) *</label>
                                <input type="text" name="author" value="<?php echo htmlspecialchars($edit_book['author']); ?>" placeholder="Separate multiple authors with commas" required>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label>ISBN *</label>
                                <input type="text" name="isbn" value="<?php echo htmlspecialchars($edit_book['isbn']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Category *</label>
                                <select name="category_id" required>
                                    <?php
                                    $categories_result->data_seek(0);
                                    while ($cat = $categories_result->fetch_assoc()) {
                                        $sel = ($cat['category_id'] == $edit_book['category_id']) ? 'selected' : '';
                                        echo "<option value='" . $cat['category_id'] . "' $sel>" . $cat['category_name'] . "</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Total Quantity *</label>
                                <input type="number" name="total_quantity" min="1" value="<?php echo $edit_book['total_quantity']; ?>" required>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label>Availability Status *</label>
                                <select name="status" required>
                                    <option value="Available" <?php echo ($edit_book['available_quantity'] > 0) ? 'selected' : ''; ?>>Available</option>
                                    <option value="Out of Stock" <?php echo ($edit_book['available_quantity'] <= 0) ? 'selected' : ''; ?>>Out of Stock</option>
                                </select>
                            </div>
                        </div>
                        <button type="submit" name="update_book" class="btn" style="width: 100%; margin-top: 10px;">Update Book</button>
                        <a href="manage_books.php" class="btn" style="width: 100%; margin-top: 10px; background:#666; text-align:center;">Cancel</a>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <div class="table-container">
            <form action="manage_books.php" method="GET" class="search-bar">
                <input type="text" name="search" placeholder="Search by title, author, ISBN, or subject..." value="<?php echo htmlspecialchars($search); ?>" style="flex:1; padding:10px; border:1px solid #e4e4e7; border-radius:6px; font-size:14px;">
                <button type="submit" class="btn">Search</button>
                <?php if (!empty($search)): ?>
                    <a href="manage_books.php" class="btn" style="background:#666;">Clear</a>
                <?php endif; ?>
            </form>

            <table>
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Author</th>
                        <th>Category</th>
                        <th>Total Qty</th>
                        <th>Available</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if ($books_result->num_rows > 0) {
                        while ($row = $books_result->fetch_assoc()) {
                            $status_class = ($row['available_quantity'] > 0) ? 'in-stock' : 'out-stock';
                            $status_text = ($row['available_quantity'] > 0) ? 'Available' : 'Out of Stock';

                            echo "<tr>";
                            echo "<td><strong>" . htmlspecialchars($row['title']) . "</strong></td>";
                            echo "<td><div class='author-list'>" . format_authors($row['author']) . "</div></td>";
                            echo "<td>" . htmlspecialchars($row['category_name']) . "</td>";
                            echo "<td>" . $row['total_quantity'] . "</td>";
                            echo "<td>" . $row['available_quantity'] . "</td>";
                            echo "<td><span class='stock-badge $status_class'>$status_text</span></td>";
                            echo "<td>
                                    <a href='manage_books.php?edit_id=" . $row['book_id'] . "' class='btn-edit'>Edit</a>
                                    <form action='manage_books.php' method='POST' style='display:inline;'>
                                        <input type='hidden' name='book_id' value='" . $row['book_id'] . "'> 
                                        <button type='submit' name='delete_book' class='btn-delete' onclick=\"return confirm('Delete this book?');\">Delete</button>
                                    </form>
                                  </td>";
                            echo "</tr>";
                        }
                    } else {
                        echo "<tr><td colspan='7' style='text-align:center;'>No books found.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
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