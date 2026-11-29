<?php
session_start();
require_once '../config/db_connection.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'Admin') {
    header("Location: login.php");
    exit();
}
$current = 'reports';

$report_type = isset($_GET['report_type']) ? $_GET['report_type'] : 'borrowing';
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit = 10;
$offset = ($page - 1) * $limit;
$today = date('Y-m-d');

// Date range filters (for borrowing & visitors)
$date_from = isset($_GET['date_from']) && $_GET['date_from'] !== '' ? $_GET['date_from'] : '';
$date_to   = isset($_GET['date_to'])   && $_GET['date_to']   !== '' ? $_GET['date_to']   : '';

$sql_screen = "";
$total_rows = 0;
$summary = [];

// Build WHERE clause for borrowing
$borrow_where = "";
if ($date_from !== '' && $date_to !== '') {
    $df = $conn->real_escape_string($date_from);
    $dt = $conn->real_escape_string($date_to);
    $borrow_where = " WHERE borrowings.borrow_date BETWEEN '$df' AND '$dt'";
} elseif ($date_from !== '') {
    $df = $conn->real_escape_string($date_from);
    $borrow_where = " WHERE borrowings.borrow_date >= '$df'";
} elseif ($date_to !== '') {
    $dt = $conn->real_escape_string($date_to);
    $borrow_where = " WHERE borrowings.borrow_date <= '$dt'";
}

// BOOK FILTER: exclude teacher-origin books (author Unknown, qty 1, avail 0)
$book_filter = "NOT (books.author = 'Unknown' AND books.total_quantity = 1 AND books.available_quantity = 0)";

if ($report_type == 'borrowing') {
    $base_sql = " FROM borrowings JOIN users ON borrowings.user_id = users.user_id JOIN books ON borrowings.book_id = books.book_id" . $borrow_where;
    // apply book filter: if borrow_where already uses WHERE, append AND
    if ($borrow_where === '') {
        $base_sql .= " WHERE $book_filter";
    } else {
        $base_sql .= " AND $book_filter";
    }
    $total_rows = $conn->query("SELECT COUNT(*) as total $base_sql")->fetch_assoc()['total'];
    $sql_screen = "SELECT borrowings.*, users.fullname as teacher_name, users.advisory_grade, users.advisory_section, books.title $base_sql ORDER BY borrowings.borrow_date DESC LIMIT $limit OFFSET $offset";

    $sum = $conn->query("SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN borrowings.status='Borrowed' THEN 1 ELSE 0 END) AS active,
        SUM(CASE WHEN borrowings.status='Returned' THEN 1 ELSE 0 END) AS returned,
        SUM(CASE WHEN borrowings.status='Borrowed' AND borrowings.due_date < '$today' THEN 1 ELSE 0 END) AS overdue
        $base_sql")->fetch_assoc();
    $summary = $sum;

} elseif ($report_type == 'inventory') {
    $base_sql = " FROM books LEFT JOIN categories ON books.category_id = categories.category_id WHERE $book_filter";
    $total_rows = $conn->query("SELECT COUNT(*) as total $base_sql")->fetch_assoc()['total'];
    $sql_screen = "SELECT books.*, categories.category_name $base_sql ORDER BY books.title ASC LIMIT $limit OFFSET $offset";

    $sum = $conn->query("SELECT
        COUNT(*) AS titles,
        COALESCE(SUM(total_quantity),0) AS total_copies,
        COALESCE(SUM(available_quantity),0) AS available_copies,
        COALESCE(SUM(total_quantity - available_quantity),0) AS borrowed_copies,
        SUM(CASE WHEN available_quantity = 0 THEN 1 ELSE 0 END) AS out_of_stock
        $base_sql")->fetch_assoc();
    $summary = $sum;

} elseif ($report_type == 'users') {
    $base_sql = " FROM users WHERE role != 'Admin'";
    $total_rows = $conn->query("SELECT COUNT(*) as total $base_sql")->fetch_assoc()['total'];
    $sql_screen = "SELECT * $base_sql ORDER BY role, fullname LIMIT $limit OFFSET $offset";

    $sum = $conn->query("SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN role='Librarian' THEN 1 ELSE 0 END) AS librarians,
        SUM(CASE WHEN role='Teacher' THEN 1 ELSE 0 END) AS teachers,
        SUM(CASE WHEN status='Active' THEN 1 ELSE 0 END) AS active,
        SUM(CASE WHEN status='Inactive' THEN 1 ELSE 0 END) AS inactive
        $base_sql")->fetch_assoc();
    $summary = $sum;

} else { // visitors
    $visit_date = isset($_GET['visit_date']) && $_GET['visit_date'] !== '' ? $_GET['visit_date'] : $today;
    $vd = $conn->real_escape_string($visit_date);
    $base_sql = " FROM visitor_logs WHERE log_date = '$vd'";
    $total_rows = $conn->query("SELECT COUNT(*) as total $base_sql")->fetch_assoc()['total'];
    $sql_screen = "SELECT * $base_sql ORDER BY time_in DESC LIMIT $limit OFFSET $offset";

    $sum = $conn->query("SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN time_out IS NULL THEN 1 ELSE 0 END) AS still_inside,
        SUM(CASE WHEN time_out IS NOT NULL THEN 1 ELSE 0 END) AS completed
        $base_sql")->fetch_assoc();
    $summary = $sum;
}

$total_pages = $total_rows > 0 ? ceil($total_rows / $limit) : 1;
$screen_result = $conn->query($sql_screen);

// Full print table (ALL rows, no pagination)
function generateFullTable($conn, $report_type, $today, $borrow_where, $date_from, $date_to, $book_filter) {
    if ($report_type == 'borrowing') {
        $sql = "SELECT borrowings.*, users.fullname as teacher_name, users.advisory_grade, users.advisory_section, books.title FROM borrowings JOIN users ON borrowings.user_id = users.user_id JOIN books ON borrowings.book_id = books.book_id $borrow_where";
        if ($borrow_where === '') { $sql .= " WHERE $book_filter"; } else { $sql .= " AND $book_filter"; }
        $sql .= " ORDER BY borrowings.borrow_date DESC";
        $result = $conn->query($sql);
        $html = "<table class='print-table'><thead><tr><th style='width:22%'>Book Title</th><th style='width:28%'>Borrower</th><th style='width:12%'>Borrow Date</th><th style='width:12%'>Due Date</th><th style='width:12%'>Return Date</th><th style='width:14%'>Status</th></tr></thead><tbody>";
        while($row = $result->fetch_assoc()) {
            $return_date = $row['return_date'] ? $row['return_date'] : '—';
            $status = $row['status'];
            if ($status == 'Borrowed' && $today > $row['due_date']) $status = 'Overdue';
            $html .= "<tr><td>" . htmlspecialchars($row['title']) . " (Copy " . $row['copy_number'] . ")</td><td>Student: " . htmlspecialchars($row['student_name']) . "<br><small>Teacher: " . htmlspecialchars($row['teacher_name']) . " (" . $row['advisory_grade'] . " - " . $row['advisory_section'] . ")</small></td><td>" . $row['borrow_date'] . "</td><td>" . $row['due_date'] . "</td><td>" . $return_date . "</td><td>" . $status . "</td></tr>";
        }
        return $html . "</tbody></table>";
    } elseif ($report_type == 'inventory') {
        $result = $conn->query("SELECT books.*, categories.category_name FROM books LEFT JOIN categories ON books.category_id = categories.category_id WHERE $book_filter ORDER BY books.title ASC");
        $html = "<table class='print-table'><thead><tr><th style='width:28%'>Title</th><th style='width:20%'>Author</th><th style='width:16%'>Category</th><th style='width:12%'>Total Qty</th><th style='width:12%'>Available</th><th style='width:12%'>Borrowed</th></tr></thead><tbody>";
        while($row = $result->fetch_assoc()) {
            $borrowed_qty = $row['total_quantity'] - $row['available_quantity'];
            $html .= "<tr><td>" . htmlspecialchars($row['title']) . "</td><td>" . htmlspecialchars($row['author']) . "</td><td>" . htmlspecialchars($row['category_name']) . "</td><td>" . $row['total_quantity'] . "</td><td>" . $row['available_quantity'] . "</td><td>" . $borrowed_qty . "</td></tr>";
        }
        return $html . "</tbody></table>";
    } elseif ($report_type == 'users') {
        $res = $conn->query("SELECT * FROM users WHERE role != 'Admin' ORDER BY role, fullname");
        $html = "<table class='print-table'><thead><tr><th style='width:28%'>Full Name</th><th style='width:20%'>Username</th><th style='width:14%'>Role</th><th style='width:24%'>Advisory</th><th style='width:14%'>Status</th></tr></thead><tbody>";
        while($row = $res->fetch_assoc()) {
            $adv = ($row['role'] == 'Teacher') ? $row['advisory_grade'] . ' - ' . $row['advisory_section'] : '—';
            $html .= "<tr><td>" . htmlspecialchars($row['fullname']) . "</td><td>" . htmlspecialchars($row['username']) . "</td><td>" . $row['role'] . "</td><td>" . $adv . "</td><td>" . $row['status'] . "</td></tr>";
        }
        return $html . "</tbody></table>";
    } else {
        $visit_date = isset($_GET['visit_date']) && $_GET['visit_date'] !== '' ? $_GET['visit_date'] : $today;
        $vd = $conn->real_escape_string($visit_date);
        $res = $conn->query("SELECT * FROM visitor_logs WHERE log_date = '$vd' ORDER BY time_in DESC");
        $html = "<table class='print-table'><thead><tr><th style='width:30%'>Visitor Name</th><th style='width:30%'>Purpose</th><th style='width:20%'>Time In</th><th style='width:20%'>Time Out</th></tr></thead><tbody>";
        while($row = $res->fetch_assoc()) {
            $tin = date("h:i A", strtotime($row['time_in']));
            $tout = $row['time_out'] ? date("h:i A", strtotime($row['time_out'])) : 'Still inside';
            $html .= "<tr><td>" . htmlspecialchars($row['visitor_name']) . "</td><td>" . htmlspecialchars($row['purpose']) . "</td><td>" . $tin . "</td><td>" . $tout . "</td></tr>";
        }
        return $html . "</tbody></table>";
    }
}

$full_print_table = generateFullTable($conn, $report_type, $today, $borrow_where, $date_from, $date_to, $book_filter);

// Print filter label
$filter_label = "";
if ($report_type == 'borrowing' && ($date_from || $date_to)) {
    $filter_label = " (";
    $filter_label .= $date_from ? "From: $date_from" : "";
    $filter_label .= ($date_from && $date_to) ? " — " : "";
    $filter_label .= $date_to ? "To: $date_to" : "";
    $filter_label .= ")";
}
if ($report_type == 'visitors') {
    $vd = isset($_GET['visit_date']) && $_GET['visit_date'] !== '' ? $_GET['visit_date'] : $today;
    $filter_label = " (" . date('F j, Y', strtotime($vd)) . ")";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Reports - Amuyong E-Library</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root { --g1:#1b361b; --g2:#142a14; --g3:#0b170b; --mint:#2e7d32; --text:#09090b; --muted:#71717a; --line:#e4e4e7; --card:#ffffff; --amber:#f59e0b; --red:#ef4444; --ok:#10b981; }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', Arial, sans-serif; }
        body { display: flex; height: 100vh; overflow: hidden; color: var(--text); background: #ffffff; }

        /* SIDEBAR (admin) */
        .sidebar { width: 260px; background-color: var(--g1); color: white; display: flex; flex-direction: column; height: 100vh; flex-shrink: 0; border-right: 1px solid var(--line); }
        .sidebar-header { padding: 20px; border-bottom: 1px solid rgba(255, 255, 255, 0.1); }
        .sidebar h2 { font-size: 18px; color: #e0e0e0; text-transform: uppercase; letter-spacing: 1px; font-weight: 600; margin-left: 30px; }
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

        /* MAIN */
        .main-content { flex: 1; padding: 32px 36px 48px; height: 100vh; overflow-y: auto; scroll-behavior: smooth; }
        .header { display: flex; justify-content: space-between; align-items: center; gap: 16px 28px; flex-wrap: wrap; margin-bottom: 24px; }
        .header h1 { color: var(--text); font-size: 26px; font-weight: 700; letter-spacing: -0.5px; }
        .header p { color: var(--muted); font-size: 13px; margin-top: 2px; }

        /* KPI cards (Librarian style) */
        .analytics-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 18px; margin-bottom: 18px; }
        .stat-card { background: #fff; border: 1px solid var(--line); border-radius: 14px; padding: 22px 24px; box-shadow: 0 1px 2px rgba(0,0,0,.05); }
        .stat-card.glow { background: linear-gradient(135deg, #fef2f2, #ffffff); }
        .stat-card h3 { font-size: 11.5px; color: var(--muted); text-transform: uppercase; margin-bottom: 8px; font-weight: 600; letter-spacing: .14em; }
        .stat-card .number { font-size: 34px; font-weight: 700; color: var(--text); line-height: 1.15; }
        .stat-card .number.orange { color: #d97706; }
        .stat-card .number.green { color: #15803d; }
        .stat-card .number.red { color: #dc2626; }
        .stat-card .number.blue { color: #2563eb; }
        .stat-card .cap { color: var(--muted); font-size: 13px; margin-top: 8px; }

        /* Filter card */
        .filter-container { background: #fff; border-radius: 14px; border: 1px solid var(--line); padding: 16px 18px; margin-bottom: 18px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; box-shadow: 0 1px 2px rgba(0,0,0,.05); }
        .filter-form { display: flex; gap: 12px; flex-wrap: wrap; align-items: center; }
        .filter-form select, .filter-form input[type="date"] { padding: 9px 12px; border: 1px solid var(--line); border-radius: 8px; font-size: 14px; outline: none; color: var(--text); background: #fff; color-scheme: light; }
        .filter-form select:focus, .filter-form input:focus { border-color: var(--mint); }

        .btn { background-color: #155724; color: #fff; border: none; padding: 9px 16px; border-radius: 8px; cursor: pointer; font-weight: 600; text-decoration: none; font-size: 14px; transition: 0.2s; display: inline-flex; align-items: center; gap: 6px; }
        .btn:hover { background-color: #2e5c2e; }
        .btn-outline { background-color: #fff; color: #09090b; border: 1px solid var(--line); }
        .btn-outline:hover { background-color: #f4f4f5; }
        .btn-clear { background-color: #f4f4f5; color: #71717a; }
        .btn-clear:hover { background-color: #e4e4e7; color: #09090b; }

        /* Tables */
        .table-container { background-color: #fff; border-radius: 14px; border: 1px solid var(--line); overflow-x: auto; box-shadow: 0 1px 2px rgba(0,0,0,.05); margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 14px 16px; text-align: left; border-bottom: 1px solid var(--line); font-size: 14px; color: var(--text); vertical-align: top; }
        th { color: #52525b; background: #f4f4f5; font-weight: 600; font-size: 11.5px; text-transform: uppercase; letter-spacing: .1em; }
        tbody tr:last-child td { border-bottom: 0; }
        .table-container tbody tr:hover { background-color: #f4f4f5; }
        td.num, th.num { text-align: right; }

        .book-copy-title { font-weight: 600; color: #1b361b; font-size: 14px; }
        .copy-number { color: var(--muted); font-weight: 500; font-size: 12px; }
        .student-info { font-size: 13px; color: var(--text); font-weight: 600; display: block; }
        .teacher-info { font-size: 12px; color: var(--muted); display: block; margin-top: 2px; }

        /* Pagination */
        .pagination { display: flex; justify-content: center; gap: 8px; margin-top: 24px; }
        .pagination a, .pagination span { padding: 7px 14px; border-radius: 10px; font-weight: 500; font-size: 13px; text-decoration: none; border: 1px solid var(--line); }
        .pagination a { background: #fff; color: #09090b; transition: 0.2s; }
        .pagination a:hover { background: #f4f4f5; }
        .pagination .disabled { background: #f4f4f5; color: #a1a1aa; cursor: not-allowed; }
        .pagination .page-info { background: #fff; color: #09090b; }

        /* Print */
        #print-section { display: none; }
        @media print {
            @page { size: A4 landscape; margin: 12mm; }
            body { background: #fff; color: #000; height: auto; overflow: visible; display: block; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .sidebar, .main-content { display: none !important; }
            #print-section { display: block !important; width: 100%; margin: 0; padding: 0; color: #000; }
            .print-header { text-align: center; margin-bottom: 15px; }
            .print-header h2 { margin-bottom: 4px; font-size: 18px; }
            .print-header p { font-size: 12px; color: #333; }
            .print-table { width: 100%; border-collapse: collapse; table-layout: fixed; }
            .print-table th, .print-table td { border: 1px solid #000; padding: 6px; text-align: left; word-wrap: break-word; font-size: 11px; vertical-align: top; }
            .print-table thead { display: table-header-group; }
            .print-table th { background-color: #eee !important; color: black !important; font-weight: bold; }
            .print-table tr { page-break-inside: avoid; page-break-after: auto; }
            .print-summary { display: flex; gap: 20px; justify-content: center; margin: 8px 0 12px; font-size: 12px; }
            .print-summary span { border: 1px solid #000; padding: 4px 10px; }
        }
    </style>
</head>
<body>
    <!-- SIDEBAR -->
    <div class="sidebar" id="sidebar">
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
            <a href="reports.php" class="sub-link active"><i class="fas fa-chart-line"></i> Reports</a>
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

    <div class="main-content" id="mainContent">
        <div class="header">
            <div>
                <h1>System Reports</h1>
                <p>Generate and print official library reports</p>
            </div>
        </div>

        <!-- Filter card -->
        <div class="filter-container">
            <form method="GET" class="filter-form">
                <div>
                    <select name="report_type" onchange="this.form.submit()">
                        <option value="borrowing" <?php echo ($report_type == 'borrowing') ? 'selected' : ''; ?>>Borrowing History (All Users)</option>
                        <option value="inventory" <?php echo ($report_type == 'inventory') ? 'selected' : ''; ?>>Book Inventory Status</option>
                        <option value="users" <?php echo ($report_type == 'users') ? 'selected' : ''; ?>>User Accounts List</option>
                        <option value="visitors" <?php echo ($report_type == 'visitors') ? 'selected' : ''; ?>>Visitor Logs</option>
                    </select>
                </div>

                <?php if ($report_type == 'borrowing'): ?>
                    <div>
                        <input type="date" name="date_from" value="<?php echo htmlspecialchars($date_from); ?>" title="From date">
                    </div>
                    <div>
                        <input type="date" name="date_to" value="<?php echo htmlspecialchars($date_to); ?>" title="To date">
                    </div>
                    <button type="submit" class="btn"><i class="fas fa-filter"></i> Filter</button>
                    <?php if ($date_from || $date_to): ?>
                        <a href="reports.php?report_type=borrowing" class="btn btn-clear">Clear</a>
                    <?php endif; ?>
                <?php elseif ($report_type == 'visitors'): 
                    $visit_date = isset($_GET['visit_date']) && $_GET['visit_date'] !== '' ? $_GET['visit_date'] : $today;
                ?>
                    <div>
                        <input type="date" name="visit_date" value="<?php echo htmlspecialchars($visit_date); ?>" title="Visit date">
                    </div>
                    <button type="submit" class="btn"><i class="fas fa-filter"></i> Filter</button>
                <?php endif; ?>

                <input type="hidden" name="page" value="1">
            </form>
            <button class="btn btn-outline" onclick="window.print()"><i class="fas fa-print"></i> Print Report</button>
        </div>

        <!-- KPI cards -->
        <?php if ($report_type == 'borrowing'): ?>
            <div class="analytics-grid">
                <div class="stat-card"><h3>Total Records</h3><div class="number"><?php echo (int)($summary['total'] ?? 0); ?></div><div class="cap">All borrow records</div></div>
                <div class="stat-card"><h3>Currently Borrowed</h3><div class="number orange"><?php echo (int)($summary['active'] ?? 0); ?></div><div class="cap">Books still out</div></div>
                <div class="stat-card glow"><h3>Overdue</h3><div class="number red"><?php echo (int)($summary['overdue'] ?? 0); ?></div><div class="cap">Past due date</div></div>
                <div class="stat-card"><h3>Returned</h3><div class="number green"><?php echo (int)($summary['returned'] ?? 0); ?></div><div class="cap">Completed returns</div></div>
            </div>
        <?php elseif ($report_type == 'inventory'): ?>
            <div class="analytics-grid">
                <div class="stat-card"><h3>Book Titles</h3><div class="number"><?php echo (int)($summary['titles'] ?? 0); ?></div><div class="cap">Distinct titles</div></div>
                <div class="stat-card"><h3>Total Copies</h3><div class="number blue"><?php echo (int)($summary['total_copies'] ?? 0); ?></div><div class="cap">All copies owned</div></div>
                <div class="stat-card"><h3>Available Copies</h3><div class="number green"><?php echo (int)($summary['available_copies'] ?? 0); ?></div><div class="cap">Ready to borrow</div></div>
                <div class="stat-card"><h3>Borrowed Copies</h3><div class="number orange"><?php echo (int)($summary['borrowed_copies'] ?? 0); ?></div><div class="cap">Currently on loan</div></div>
                <div class="stat-card glow"><h3>Out of Stock</h3><div class="number red"><?php echo (int)($summary['out_of_stock'] ?? 0); ?></div><div class="cap">Titles with 0 available</div></div>
            </div>
        <?php elseif ($report_type == 'users'): ?>
            <div class="analytics-grid">
                <div class="stat-card"><h3>Total Users</h3><div class="number"><?php echo (int)($summary['total'] ?? 0); ?></div><div class="cap">Excluding admins</div></div>
                <div class="stat-card"><h3>Librarians</h3><div class="number blue"><?php echo (int)($summary['librarians'] ?? 0); ?></div><div class="cap">Library staff</div></div>
                <div class="stat-card"><h3>Teachers</h3><div class="number blue"><?php echo (int)($summary['teachers'] ?? 0); ?></div><div class="cap">Faculty accounts</div></div>
                <div class="stat-card"><h3>Active</h3><div class="number green"><?php echo (int)($summary['active'] ?? 0); ?></div><div class="cap">Enabled accounts</div></div>
                <div class="stat-card glow"><h3>Inactive</h3><div class="number red"><?php echo (int)($summary['inactive'] ?? 0); ?></div><div class="cap">Disabled accounts</div></div>
            </div>
        <?php else: ?>
            <div class="analytics-grid">
                <div class="stat-card"><h3>Total Visitors</h3><div class="number"><?php echo (int)($summary['total'] ?? 0); ?></div><div class="cap">On selected date</div></div>
                <div class="stat-card"><h3>Completed</h3><div class="number green"><?php echo (int)($summary['completed'] ?? 0); ?></div><div class="cap">Timed out</div></div>
                <div class="stat-card glow"><h3>Still Inside</h3><div class="number orange"><?php echo (int)($summary['still_inside'] ?? 0); ?></div><div class="cap">Not yet timed out</div></div>
            </div>
        <?php endif; ?>

        <!-- Table -->
        <div class="table-container">
            <?php if ($report_type == 'borrowing'): ?>
                <table>
                    <thead>
                        <tr><th>Book Title</th><th>Borrower</th><th>Borrow Date</th><th>Due Date</th><th>Return Date</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                        <?php if ($screen_result->num_rows > 0): ?>
                            <?php while($row = $screen_result->fetch_assoc()):
                                $return_date = $row['return_date'] ? $row['return_date'] : '—';
                                $display_status = $row['status'];
                                $status_color = '#15803d';
                                if ($display_status == 'Borrowed') {
                                    if ($today > $row['due_date']) { $display_status = 'Overdue'; $status_color = '#dc2626'; }
                                    else { $status_color = '#d97706'; }
                                }
                            ?>
                                <tr>
                                    <td class="book-copy-title"><?php echo htmlspecialchars($row['title']); ?> <span class="copy-number">(Copy <?php echo $row['copy_number']; ?>)</span></td>
                                    <td>
                                        <span class="student-info">Student: <?php echo htmlspecialchars($row['student_name']); ?></span>
                                        <span class="teacher-info">Teacher: <?php echo htmlspecialchars($row['teacher_name']); ?> (<?php echo $row['advisory_grade'] . ' - ' . $row['advisory_section']; ?>)</span>
                                    </td>
                                    <td><?php echo $row['borrow_date']; ?></td>
                                    <td><?php echo $row['due_date']; ?></td>
                                    <td><?php echo $return_date; ?></td>
                                    <td style="color:<?php echo $status_color; ?>; font-weight:600;"><?php echo $display_status; ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="6" style="text-align:center; color:var(--muted);">No records found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>

            <?php elseif ($report_type == 'inventory'): ?>
                <table>
                    <thead><tr><th>Title</th><th>Author</th><th>Category</th><th class="num">Total Qty</th><th class="num">Available</th><th class="num">Borrowed</th></tr></thead>
                    <tbody>
                        <?php if ($screen_result->num_rows > 0): ?>
                            <?php while($row = $screen_result->fetch_assoc()): 
                                $borrowed_qty = $row['total_quantity'] - $row['available_quantity'];
                            ?>
                                <tr>
                                    <td class="book-copy-title"><?php echo htmlspecialchars($row['title']); ?></td>
                                    <td><?php echo htmlspecialchars($row['author']); ?></td>
                                    <td><?php echo htmlspecialchars($row['category_name']); ?></td>
                                    <td class="num"><?php echo $row['total_quantity']; ?></td>
                                    <td class="num"><?php echo $row['available_quantity']; ?></td>
                                    <td class="num"><?php echo $borrowed_qty; ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="6" style="text-align:center; color:var(--muted);">No books in inventory.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>

            <?php elseif ($report_type == 'users'): ?>
                <table>
                    <thead><tr><th>Full Name</th><th>Username</th><th>Role</th><th>Advisory</th><th>Status</th></tr></thead>
                    <tbody>
                        <?php if ($screen_result->num_rows > 0): ?>
                            <?php while($row = $screen_result->fetch_assoc()):
                                $adv = ($row['role'] == 'Teacher') ? $row['advisory_grade'] . ' - ' . $row['advisory_section'] : '—';
                            ?>
                                <tr>
                                    <td class="book-copy-title"><?php echo htmlspecialchars($row['fullname']); ?></td>
                                    <td><?php echo htmlspecialchars($row['username']); ?></td>
                                    <td><?php echo $row['role']; ?></td>
                                    <td><?php echo $adv; ?></td>
                                    <td><?php echo $row['status']; ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="5" style="text-align:center; color:var(--muted);">No users.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>

            <?php else: 
                $visit_date = isset($_GET['visit_date']) && $_GET['visit_date'] !== '' ? $_GET['visit_date'] : $today;
            ?>
                <table>
                    <thead><tr><th>Visitor Name</th><th>Purpose</th><th>Time In</th><th>Time Out</th></tr></thead>
                    <tbody>
                        <?php if ($screen_result->num_rows > 0): ?>
                            <?php while($row = $screen_result->fetch_assoc()):
                                $tin = date("h:i A", strtotime($row['time_in']));
                                $tout = $row['time_out'] ? date("h:i A", strtotime($row['time_out'])) : 'Still inside';
                            ?>
                                <tr>
                                    <td class="book-copy-title"><?php echo htmlspecialchars($row['visitor_name']); ?></td>
                                    <td><?php echo htmlspecialchars($row['purpose']); ?></td>
                                    <td><?php echo $tin; ?></td>
                                    <td><?php echo $tout; ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="4" style="text-align:center; color:var(--muted);">No visitors logged on this date.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <?php if ($total_pages > 1): ?>
            <div class="pagination">
                <?php
                $qs_base = "report_type=" . urlencode($report_type);
                if ($report_type == 'borrowing') {
                    if ($date_from) $qs_base .= "&date_from=" . urlencode($date_from);
                    if ($date_to) $qs_base .= "&date_to=" . urlencode($date_to);
                }
                if ($report_type == 'visitors') {
                    $vdq = isset($_GET['visit_date']) && $_GET['visit_date'] !== '' ? $_GET['visit_date'] : $today;
                    $qs_base .= "&visit_date=" . urlencode($vdq);
                }
                ?>
                <?php if ($page > 1): ?>
                    <a href="reports.php?<?php echo $qs_base; ?>&page=<?php echo $page - 1; ?>">Previous</a>
                <?php else: ?>
                    <span class="disabled">Previous</span>
                <?php endif; ?>
                <span class="page-info">Page <?php echo $page; ?> of <?php echo $total_pages; ?></span>
                <?php if ($page < $total_pages): ?>
                    <a href="reports.php?<?php echo $qs_base; ?>&page=<?php echo $page + 1; ?>">Next</a>
                <?php else: ?>
                    <span class="disabled">Next</span>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- PRINT SECTION -->
    <div id="print-section">
        <div class="print-header">
            <h2>Amuyong Elementary School E-Library</h2>
            <p>
                <?php 
                    if($report_type == 'borrowing') echo 'Borrowing History Report' . $filter_label;
                    elseif($report_type == 'inventory') echo 'Book Inventory Status Report';
                    elseif($report_type == 'users') echo 'User Accounts List';
                    else echo 'Visitor Logs' . $filter_label;
                ?>
            </p>
            <p style="margin-top: 4px;">Generated By: <?php echo htmlspecialchars($_SESSION['fullname']); ?> | Date Printed: <?php echo date('F j, Y g:i A'); ?></p>
            <?php if ($report_type == 'borrowing'): ?>
                <div class="print-summary">
                    <span>Total: <?php echo (int)($summary['total'] ?? 0); ?></span>
                    <span>Borrowed: <?php echo (int)($summary['active'] ?? 0); ?></span>
                    <span>Overdue: <?php echo (int)($summary['overdue'] ?? 0); ?></span>
                    <span>Returned: <?php echo (int)($summary['returned'] ?? 0); ?></span>
                </div>
            <?php elseif ($report_type == 'inventory'): ?>
                <div class="print-summary">
                    <span>Titles: <?php echo (int)($summary['titles'] ?? 0); ?></span>
                    <span>Total Copies: <?php echo (int)($summary['total_copies'] ?? 0); ?></span>
                    <span>Available: <?php echo (int)($summary['available_copies'] ?? 0); ?></span>
                    <span>Borrowed: <?php echo (int)($summary['borrowed_copies'] ?? 0); ?></span>
                </div>
            <?php elseif ($report_type == 'users'): ?>
                <div class="print-summary">
                    <span>Total: <?php echo (int)($summary['total'] ?? 0); ?></span>
                    <span>Librarians: <?php echo (int)($summary['librarians'] ?? 0); ?></span>
                    <span>Teachers: <?php echo (int)($summary['teachers'] ?? 0); ?></span>
                    <span>Active: <?php echo (int)($summary['active'] ?? 0); ?></span>
                </div>
            <?php else: ?>
                <div class="print-summary">
                    <span>Total: <?php echo (int)($summary['total'] ?? 0); ?></span>
                    <span>Completed: <?php echo (int)($summary['completed'] ?? 0); ?></span>
                    <span>Still Inside: <?php echo (int)($summary['still_inside'] ?? 0); ?></span>
                </div>
            <?php endif; ?>
        </div>
        <div id="print-table-container">
            <?php echo $full_print_table; ?>
        </div>
    </div>
</body>
</html>