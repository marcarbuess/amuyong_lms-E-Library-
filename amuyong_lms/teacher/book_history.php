<?php
session_start();
require_once '../config/db_connection.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'Teacher') {
    header("Location: login.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];
$today = date('Y-m-d');

// Determine which view we are in
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'general'; // 'general' = My Books, 'borrowed' = Students Books
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$search_date = isset($_GET['search_date']) ? $_GET['search_date'] : ''; // Date filter
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

$search_safe = $conn->real_escape_string($search);

// Base SQL
$base_sql = " FROM borrowings 
              JOIN books ON borrowings.book_id = books.book_id 
              LEFT JOIN categories ON books.category_id = categories.category_id
              WHERE borrowings.user_id = '$teacher_id'";

// Filter by Type (My Books vs Students Books)
if ($filter == 'general') {
    // My Books: No student name attached
    $base_sql .= " AND (borrowings.student_name IS NULL OR borrowings.student_name = '')";
} else {
    // Students Books: Has a student name attached
    $base_sql .= " AND borrowings.student_name IS NOT NULL AND borrowings.student_name != ''";
}

// Filter by Search (Student Name, Book Title, or Category/Subject)
if (!empty($search)) {
    $base_sql .= " AND (borrowings.student_name LIKE '%$search_safe%' 
                    OR books.title LIKE '%$search_safe%' 
                    OR categories.category_name LIKE '%$search_safe%')";
}

// Filter by Specific Date (Checks both borrow date and return date)
if (!empty($search_date)) {
    $base_sql .= " AND (borrowings.borrow_date = '$search_date' OR borrowings.return_date = '$search_date')";
}

$total_result = $conn->query("SELECT COUNT(*) as total $base_sql");
$total_rows = $total_result->fetch_assoc()['total'];
$total_pages = ceil($total_rows / $limit);

$sql = "SELECT borrowings.student_name, books.title, categories.category_name, borrowings.copy_number, 
        borrowings.borrow_date, borrowings.due_date,
        IF(borrowings.status = 'Returned', borrowings.return_date, borrowings.borrow_date) as log_date,
        borrowings.status
        $base_sql
        ORDER BY log_date DESC LIMIT $limit OFFSET $offset";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Book History - Amuyong E-Library</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', Arial, sans-serif; }
        body { display: flex; background-color: #f4f6f9; height: 100vh; overflow: hidden; }

        /* SIDEBAR */
        .sidebar { width: 260px; background-color: #1b361b; color: white; display: flex; flex-direction: column; height: 100vh; flex-shrink: 0; }
        .sidebar-header { padding: 20px; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar h2 { font-size: 18px; color: #e0e0e0; text-transform: uppercase; letter-spacing: 1px; font-weight: 600; }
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
        .user-info .user-advisory { font-size: 12px; color: #ffc107; display: block; margin-top: 2px; font-weight: 600; }
        .sidebar .logout { color: #ff6b6b; background-color: transparent; margin: 0; padding: 8px 0; }
        .sidebar .logout:hover { background-color: #ff6b6b; color: white; }

        /* MAIN */
        .main-content { flex: 1; padding: 40px; height: 100vh; overflow-y: auto; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; }
        .header h1 { color: #09090b; font-size: 28px; font-weight: 700; letter-spacing: -0.5px; }
        .read-only-badge { background-color: #ffc107; color: #333; padding: 4px 10px; border-radius: 10px; font-size: 12px; font-weight: 700; }

        /* Controls / Filters */
        .controls { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 15px; background: white; padding: 15px; border-radius: 8px; border: 1px solid #e4e4e7; }
        
        .search-bar { display: flex; gap: 8px; flex-wrap: wrap; align-items: center;}
        .search-bar input[type="text"] { padding: 9px 12px; border: 1px solid #e4e4e7; border-radius: 6px; width: 250px; font-size: 13px; outline: none; }
        .search-bar input[type="date"] { padding: 8px 12px; border: 1px solid #e4e4e7; border-radius: 6px; font-size: 13px; outline: none; color: #09090b; }
        .search-bar input:focus { border-color: #155724; }
        
        .btn-search { background-color: #155724; color: white; border: none; padding: 9px 18px; border-radius: 6px; cursor: pointer; font-weight: 600; font-size: 13px; display: flex; align-items: center; gap: 6px;}
        .btn-search:hover { background: #2e5c2e; }
        .btn-clear { background-color: #71717a; color: white; border: none; padding: 9px 14px; border-radius: 6px; cursor: pointer; font-weight: 600; font-size: 13px; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; }
        .btn-clear:hover { background: #52525b; }

        .table-container { background: white; padding: 20px; border-radius: 8px; border: 1px solid #e4e4e7; box-shadow: 0 1px 2px 0 rgba(0,0,0,0.05); overflow-x: auto; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #e4e4e7; font-size: 14px; }
        th { background-color: #f4f4f5; color: #09090b; font-weight: 600; font-size: 13px; }
        tr:hover { background-color: #f4f4f5; }

        .book-copy-title { font-weight: 600; color: #09090b; font-size: 14px; }
        .category-badge { background: #e4e4e7; color: #333; padding: 2px 8px; border-radius: 12px; font-size: 11px; font-weight: 600; margin-left: 5px;}
        .copy-number { color: #71717a; font-weight: 500; font-size: 12px; }
        .status-borrowed { color: orange; font-weight: 600; }
        .status-returned { color: green; font-weight: 600; }
        .status-overdue { color: red; font-weight: 600; }

        .pagination { display: flex; justify-content: center; gap: 10px; margin-top: 20px; }
        .pagination a, .pagination span { padding: 6px 12px; border-radius: 4px; font-weight: 500; font-size: 13px; text-decoration: none; }
        .pagination a { background: #09090b; color: white; }
        .pagination a:hover { background: #333; }
        .pagination .disabled { background: #e4e4e7; color: #71717a; cursor: not-allowed; }
        .pagination .page-info { background: white; color: #09090b; border: 1px solid #e4e4e7; }
    </style>
</head>
<body>
    <!-- SIDEBAR -->
    <div class="sidebar">
        <div class="sidebar-header"><h2>Teacher Panel</h2></div>
        <div class="menu-items">
            <a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a>

            <div class="menu-category">Book History</div>
            <a href="book_history.php?filter=general" class="sub-link <?php echo $filter == 'general' ? 'active' : ''; ?>"><i class="fas fa-book"></i> My Books</a>
            <a href="book_history.php?filter=borrowed" class="sub-link <?php echo $filter == 'borrowed' ? 'active' : ''; ?>"><i class="fas fa-user-graduate"></i> Students Books</a>

            <div class="menu-category">Mini Library</div>
            <a href="advisory_logbook.php"><i class="fas fa-users"></i> Mini Library Borrowers</a>
        </div>
        <div class="sidebar-footer">
            <div class="user-info">
                <span class="user-name"><i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($_SESSION['fullname']); ?></span>
                <span class="user-role">Role: Teacher</span>
                <span class="user-advisory">Advisory: <?php echo htmlspecialchars($_SESSION['advisory_grade'] . " - " . $_SESSION['advisory_section']); ?></span>
            </div>
            <a href="logout.php" class="logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>

    <!-- MAIN -->
    <div class="main-content">
        <div class="header">
            <h1><?php echo $filter == 'general' ? 'My Book History' : 'Students Book History'; ?></h1>
            <span class="read-only-badge">View Only</span>
        </div>

        <div class="controls">
            <!-- Search Form -->
            <form action="book_history.php" method="GET" class="search-bar">
                <!-- Keep current filter -->
                <input type="hidden" name="filter" value="<?php echo htmlspecialchars($filter); ?>">
                
                <!-- Search Text (Student, Book, or Subject) -->
                <input type="text" name="search" placeholder="Search student, book, or subject..." value="<?php echo htmlspecialchars($search); ?>">
                
                <!-- Search Date -->
                <input type="date" name="search_date" value="<?php echo htmlspecialchars($search_date); ?>" title="Filter by specific date">
                
                <button type="submit" class="btn-search"><i class="fas fa-search"></i> Filter</button>
                
                <?php if (!empty($search) || !empty($search_date)): ?>
                    <a href="book_history.php?filter=<?php echo urlencode($filter); ?>" class="btn-clear"><i class="fas fa-times"></i> Clear</a>
                <?php endif; ?>
            </form>
        </div>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Borrower</th>
                        <th>Book Details</th>
                        <th>Borrow Date</th>
                        <th>Due Date</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result && $result->num_rows > 0): ?>
                        <?php while ($row = $result->fetch_assoc()):
                            // Consultant Fix: Capitalize Name. If empty, show "Me"
                            $student_display = !empty($row['student_name']) ? ucwords(strtolower($row['student_name'])) : "<em style='color:#155724; font-weight:600;'>Me</em>";

                            // Consultant Fix: Date Formatting Month DD, YYYY
                            $formatted_borrow = date('M d, Y', strtotime($row['borrow_date']));
                            $formatted_due = date('M d, Y', strtotime($row['due_date']));

                            // Status Logic
                            if ($row['status'] == 'Borrowed') {
                                if ($today > $row['due_date']) {
                                    $status_display = "<span class='status-overdue'>Overdue</span>";
                                } else {
                                    $status_display = "<span class='status-borrowed'>Borrowed</span>";
                                }
                            } else {
                                if ($row['log_date'] > $row['due_date']) {
                                    $status_display = "<span class='status-overdue'>Returned Late</span>";
                                } else {
                                    $status_display = "<span class='status-returned'>Returned</span>";
                                }
                            }
                        ?>
                            <tr>
                                <td><strong><?php echo $student_display; ?></strong></td>
                                <td>
                                    <div class="book-copy-title">
                                        <?php echo htmlspecialchars($row['title']); ?> 
                                        <span class="copy-number">(Copy <?php echo $row['copy_number']; ?>)</span>
                                    </div>
                                    <?php if(!empty($row['category_name'])): ?>
                                        <span class="category-badge"><?php echo htmlspecialchars($row['category_name']); ?></span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo $formatted_borrow; ?></td>
                                <td><?php echo $formatted_due; ?></td>
                                <td><?php echo $status_display; ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5" style="text-align:center; color:#71717a;">No records found matching your filters.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($total_pages > 1): ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="book_history.php?filter=<?php echo urlencode($filter); ?>&search=<?php echo urlencode($search); ?>&search_date=<?php echo urlencode($search_date); ?>&page=<?php echo $page - 1; ?>">Previous</a>
                <?php else: ?>
                    <span class="disabled">Previous</span>
                <?php endif; ?>
                <span class="page-info">Page <?php echo $page; ?> of <?php echo $total_pages; ?></span>
                <?php if ($page < $total_pages): ?>
                    <a href="book_history.php?filter=<?php echo urlencode($filter); ?>&search=<?php echo urlencode($search); ?>&search_date=<?php echo urlencode($search_date); ?>&page=<?php echo $page + 1; ?>">Next</a>
                <?php else: ?>
                    <span class="disabled">Next</span>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>