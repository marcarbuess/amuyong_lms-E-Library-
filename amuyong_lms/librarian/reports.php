<?php
session_start();
require_once '../config/db_connection.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'Librarian') {
    header("Location: login.php");
    exit();
}

// --- AUTHOR FORMATTING FUNCTION ---
function format_authors($author_string) {
    $authors = explode(',', $author_string);
    $formatted_authors = [];
    foreach ($authors as $author) {
        $author = trim($author);
        if (empty($author)) continue;
        $author = strtolower($author);
        $author = ucwords($author);
        $author = preg_replace_callback('/\b([a-z])\./', function($matches) { return strtoupper($matches[1]) . '.'; }, $author);
        $author = preg_replace_callback('/\b(De|La|Del|Van|Von)\b/', function($matches) { return strtolower($matches[0]); }, $author);
        $author = ucfirst($author);
        $formatted_authors[] = $author;
    }
    return implode('<br>', $formatted_authors);
}

$report_view = isset($_GET['report']) ? $_GET['report'] : 'borrowing';

// Filters
$filter_teacher = isset($_GET['filter_teacher']) ? $_GET['filter_teacher'] : '';
$filter_type = isset($_GET['filter_type']) ? $_GET['filter_type'] : '';
$date_filter = isset($_GET['date_filter']) ? $_GET['date_filter'] : '';
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';

// Filters for Analytics Panels
$top_filter_subject = isset($_GET['top_subject']) ? $_GET['top_subject'] : '';
$top_filter_time = isset($_GET['top_time']) ? $_GET['top_time'] : ''; 

$student_filter_subject = isset($_GET['student_subject']) ? $_GET['student_subject'] : '';
$student_filter_time = isset($_GET['student_time']) ? $_GET['student_time'] : '';

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 15;
$offset = ($page - 1) * $limit;
$today = date('Y-m-d');

$teachers = $conn->query("SELECT user_id, fullname FROM users WHERE role = 'Teacher' ORDER BY fullname ASC");
$all_categories = $conn->query("SELECT category_id, category_name FROM categories ORDER BY category_name ASC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Reports - Amuyong E-Library</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root { --g1:#1b361b; --g2:#142a14; --g3:#0b170b; --mint:#2e7d32; --text:#09090b; --muted:#71717a; --line:#e4e4e7; --card:#ffffff; --amber:#f59e0b; --red:#ef4444; --ok:#10b981;
         }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', Arial, sans-serif; }
        body { display: flex; height: 100vh; overflow: hidden; color: var(--text); background: #ffffff; }

        /* SIDEBAR */
        .sidebar { width: 260px; background-color: var(--g1); color: white; display: flex; flex-direction: column; height: 100vh; flex-shrink: 0; border-right: 1px solid var(--line); overflow-y: auto; scroll-behavior: smooth;}
        .sidebar-header { padding: 20px; border-bottom: 1px solid rgba(255, 255, 255, 0.1); }
        .sidebar h2 { font-size: 18px; color: #e0e0e0; text-transform: uppercase; letter-spacing: 1px; font-weight: 600; margin-left: 20px; }
        .menu-items { flex: 1; padding: 15px 0; }
        .sidebar::-webkit-scrollbar { width: 6px; }
        .sidebar::-webkit-scrollbar-thumb { background: #2e5c2e; border-radius: 3px; }
        .menu-category { padding: 10px 20px; font-size: 11px; color: #a0c0a0; text-transform: uppercase; font-weight: 600; margin-top: 15px; letter-spacing: 1px; }
        .sidebar a { color: #d1d1d1; text-decoration: none; padding: 10px 20px; display: flex; align-items: center; font-size: 14px; transition: background-color 0.2s; margin: 2px 10px; border-radius: 6px; font-weight: 500; }
        .sidebar a i { margin-right: 12px; width: 20px; text-align: center; font-size: 15px; }
        .sidebar a:hover, .sidebar a.active { background-color: #2e5c2e; color: white; }
        .sidebar .sub-link { padding: 8px 20px 8px 45px; font-size: 13px; color: #a0c0a0; }
        .sidebar .sub-link:hover, .sidebar .sub-link.active { color: white; background-color: #2e5c2e; }
        .sidebar-footer { padding: 15px 20px; border-top: 1px solid rgba(255, 255, 255, 0.1); background-color: #152b15; margin-top: auto; position: sticky; bottom: 0; z-index: 10;}
        .user-info { margin-bottom: 10px; }
        .user-info .user-name { font-weight: 600; font-size: 14px; color: white; display: block; }
        .user-info .user-role { font-size: 12px; color: #a0c0a0; display: block; margin-top: 2px; }
        .sidebar .logout { color: #ff6b6b; background-color: transparent; margin: 0; padding: 8px 0; }
        .sidebar .logout:hover { background-color: #ff6b6b; color: white; }

        /* MAIN CONTENT */
        .main-content { flex: 1; padding: 32px 36px 48px; height: 100vh; overflow-y: auto; scroll-behavior: smooth; }
        .header { display: flex; justify-content: space-between; align-items: center; gap: 16px 28px; flex-wrap: wrap; margin-bottom: 24px; }
        .title-row { display: flex; align-items: center; gap: 16px; flex-wrap: wrap; }
        .header h1 { color: var(--text); font-size: 26px; font-weight: 700; letter-spacing: -0.5px; }
        .header p { color: var(--muted); font-size: 13px; margin-top: 2px; }

        /* KPI cards */
        .analytics-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 18px; margin-bottom: 18px; }
        .stat-card { background: #fff; border: 1px solid var(--line); border-radius: 14px; padding: 22px 24px; box-shadow: 0 1px 2px rgba(0,0,0,.05); }
        .stat-card.glow { background: linear-gradient(135deg, #fef2f2, #ffffff); }
        .stat-card h3 { font-size: 11.5px; color: var(--muted); text-transform: uppercase; margin-bottom: 8px; font-weight: 600; letter-spacing: .14em; }
        .stat-card .number { font-size: 38px; font-weight: 700; color: var(--text); line-height: 1.15; }
        .stat-card .number.orange { color: #d97706; }
        .stat-card .number.green { color: #15803d; }
        .stat-card .number.red { color: #dc2626; }
        .stat-card .cap { color: var(--muted); font-size: 13px; margin-top: 8px; }
        .delta { display: inline-block; margin-top: 8px; padding: 3px 10px; border-radius: 8px; font-size: 13px; font-weight: 600; }
        .delta.up { background: #d1fae5; color: #065f46; }
        .delta.down { background: #fee2e2; color: #991b1b; }
        .delta.flat { background: #f4f4f5; color: #71717a; }

        /* Panels */
        .row { display: grid; grid-template-columns: 2fr 1fr; gap: 18px; margin-bottom: 18px; }
        .panel { background: #fff; border: 1px solid var(--line); border-radius: 14px; padding: 22px 24px; min-width: 0; box-shadow: 0 1px 2px rgba(0,0,0,.05); }
        .panel h2 { font-size: 15px; font-weight: 600; margin-bottom: 16px; }
        .panel h2 span { color: var(--muted); font-weight: 500; }
        
        /* Panel Filter Header */
        .panel-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; flex-wrap: wrap; gap: 10px; }
        .panel-head h2 { margin-bottom: 0; }
        .panel-filter { display: flex; gap: 8px; align-items: center;}
        .panel-filter select { padding: 6px 10px; border: 1px solid var(--line); border-radius: 6px; font-size: 13px; outline: none; background: #fafafa; color: var(--text); color-scheme: light;}
        .panel-filter select:focus { border-color: var(--mint); }

        .btn-filter-sm { background: #155724; color: white; border: none; padding: 6px 12px; border-radius: 6px; font-weight: 600; font-size: 12px; cursor: pointer; transition: 0.2s; }
        .btn-filter-sm:hover { background: #2e5c2e; }

        .bars { display: flex; align-items: flex-end; gap: 14px; height: 180px; border-bottom: 1px solid var(--line); }
        .bar-col { flex: 1; height: 100%; display: flex; flex-direction: column; justify-content: flex-end; align-items: stretch; gap: 2px; }
        .seg { border-radius: 5px; min-height: 0; }
        .seg.t { background: var(--mint); }
        .seg.s { background: #f59e0b; }
        .bar-labels { display: flex; gap: 14px; margin-top: 8px; color: var(--muted); font-size: 12px; }
        .bar-labels span { flex: 1; text-align: center; }
        .legend { display: flex; gap: 18px; margin-top: 14px; color: var(--muted); font-size: 13px; }
        .legend i { display: inline-block; width: 11px; height: 11px; border-radius: 3px; margin-right: 6px; vertical-align: -1px; }
        .trend { width: 100%; height: 180px; display: block; }
        .trend-axis { display: flex; justify-content: space-between; color: var(--muted); font-size: 12px; margin-top: 8px; }
        .snap { list-style: none; display: grid; gap: 12px; font-size: 14px; }
        .snap li { display: flex; justify-content: space-between; gap: 12px; color: var(--muted); }
        .snap b { color: var(--text); }
        .meter { height: 8px; background: #e4e4e7; border-radius: 99px; overflow: hidden; margin-top: 16px; }
        .meter div { height: 100%; background: var(--mint); border-radius: 99px; }

        /* Filter bar */
        .filter-container { background: #fff; border-radius: 14px; border: 1px solid var(--line); padding: 14px 16px; margin-bottom: 18px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; box-shadow: 0 1px 2px rgba(0,0,0,.05); }
        .filter-form { display: flex; gap: 12px; flex-wrap: wrap; align-items: center; }
        .filter-form select, .filter-form input[type="text"], .filter-form input[type="date"] { padding: 9px 12px; border: 1px solid var(--line); border-radius: 8px; font-size: 14px; outline: none; color: var(--text); background: #fff; color-scheme: light; }
        .filter-form select option { background: #fff; color: #09090b; }
        .filter-form input::placeholder { color: #a1a1aa; }
        .filter-form select:focus, .filter-form input:focus { border-color: var(--mint); }

        .btn { background-color: #155724; color: #fff; border: none; padding: 9px 16px; border-radius: 8px; cursor: pointer; font-weight: 600; text-decoration: none; font-size: 14px; transition: 0.2s; display: inline-flex; align-items: center; gap: 6px; }
        .btn:hover { background-color: #2e5c2e; }
        .btn-outline { background-color: #fff; color: #09090b; border: 1px solid var(--line); }
        .btn-outline:hover { background-color: #f4f4f5; }
        .btn-clear { background-color: #f4f4f5; color: #71717a; }
        .btn-clear:hover { background-color: #e4e4e7; color: #09090b; }

        /* Tables */
        .table-container { background-color: #fff; border-radius: 14px; border: 1px solid var(--line); overflow-x: auto; box-shadow: 0 1px 2px rgba(0,0,0,.05); }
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

        /* UPDATED FOR BOOK HISTORY */
        .author-list { font-size: 12px; color: #52525b; line-height: 1.4; }
        .stock-badge { padding: 4px 10px; border-radius: 12px; font-size: 12px; font-weight: 600; }
        .in-stock { background-color: #d4edda; color: #155724; }
        .out-stock { background-color: #f8d7da; color: #721c24; }
        .btn-edit { background-color: #18181b; color: white; padding: 5px 10px; border-radius: 4px; text-decoration: none; font-size: 12px; font-weight: 500; transition: 0.2s; }
        .btn-edit:hover { background-color: #333; }
        .btn-delete { background-color: #dc3545; color: white; border: none; padding: 5px 10px; border-radius: 4px; cursor: pointer; font-size: 12px; font-weight: 500; transition: 0.2s; }
        .btn-delete:hover { background-color: #a71d2a; }
        .search-bar { display: flex; gap: 10px; margin-bottom: 20px; }

        /* Pagination */
        .pagination { display: flex; justify-content: center; gap: 8px; margin-top: 24px; }
        .pagination a, .pagination span { padding: 7px 14px; border-radius: 10px; font-weight: 500; font-size: 13px; text-decoration: none; border: 1px solid var(--line); }
        .pagination a { background: #fff; color: #09090b; transition: 0.2s; }
        .pagination a:hover { background: #f4f4f5; }
        .pagination .disabled { background: #f4f4f5; color: #a1a1aa; cursor: not-allowed; }
        .pagination .page-info { background: #fff; color: #09090b; }

        @media (max-width: 1100px) { .row { grid-template-columns: 1fr; } }

        /* Print Fix */
        #print-section { display: none; }
        @media print {
            body { background: #fff; color: #000; height: auto; overflow: visible; display: block; }
            .sidebar, .header, .filter-container, .pagination, .table-container > table, .search-bar { display: none !important; }
            .main-content { display: block !important; padding: 0; height: auto; overflow: visible; background: #fff; }
            .table-container { background: none; border: 0; overflow: visible; padding: 0; }
            #print-section { display: block !important; width: 100%; margin: 0; padding: 0; color: #000; }
            .print-header { text-align: center; margin-bottom: 20px; }
            .print-table { width: 100%; border-collapse: collapse; table-layout: fixed; }
            .print-table th, .print-table td { border: 1px solid #000; padding: 8px; text-align: left; font-size: 12px; color: #000; text-transform: none; letter-spacing: 0; }
            .print-table th { background-color: #eee !important; color: black !important; }
        }
            /* Smooth in-page refresh (no reload) */
        #mainContent { transition: opacity .15s; }
        #mainContent.loading { opacity: .55; pointer-events: none; }
    </style>
</head>
<body>
    <div class="sidebar" id="sidebar">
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
            <a href="process_return.php?type=teacher" class="sub-link"><i class="fas fa-undo"></i> Teacher</a>
            <a href="process_return.php?type=student" class="sub-link"><i class="fas fa-undo"></i> Student</a>
            <div class="menu-category">Logs</div>
            <a href="visitor_logs.php"><i class="fas fa-users"></i> Visitor Logs</a>
            <div class="menu-category">Reports</div>
            <a href="reports.php?report=analytics" class="sub-link <?php echo $report_view == 'analytics' ? 'active' : ''; ?>"><i class="fas fa-chart-pie"></i> Analytics</a>
            <a href="reports.php?report=borrowing" class="sub-link <?php echo $report_view == 'borrowing' ? 'active' : ''; ?>"><i class="fas fa-chart-line"></i> Borrowing History</a>
            <a href="reports.php?report=books" class="sub-link <?php echo $report_view == 'books' ? 'active' : ''; ?>"><i class="fas fa-book"></i> Book History</a>
        </div>
        <div class="sidebar-footer">
            <div class="user-info">
                <span class="user-name"><i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($_SESSION['fullname']); ?></span>
                <span class="user-role">Librarian</span>
            </div>
            <a href="logout.php" class="logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>

    <div class="main-content" id="mainContent">
        <div class="header">
            <div class="title-row">
                <div>
                    <h1>
                        <?php
                        if ($report_view == 'analytics') echo 'System Analytics';
                        elseif ($report_view == 'borrowing') echo 'Borrowing History';
                        else echo 'Book Inventory History';
                        ?>
                    </h1>
                    <p>
                        <?php 
                        if ($report_view == 'analytics') echo 'View system performance and statistics';
                        elseif ($report_view == 'borrowing') echo 'View and generate borrowing reports';
                        else echo 'View and generate Book Inventory reports';
                        ?>
                    </p>
                </div>
            </div>
        </div>

        <!-- 1. ANALYTICS VIEW -->
        <?php if ($report_view == 'analytics'): ?>
            <!-- [This section remains entirely untouched from your previous file] -->
            <?php
            $q = function($sql) use ($conn) { return (int)$conn->query($sql)->fetch_assoc()['total']; };
            $total_borrowed = $q("SELECT COUNT(*) as total FROM borrowings");
            $total_active   = $q("SELECT COUNT(*) as total FROM borrowings WHERE status = 'Borrowed'");
            $total_overdue  = $q("SELECT COUNT(*) as total FROM borrowings WHERE status = 'Borrowed' AND due_date < '$today'");
            $total_returned = $q("SELECT COUNT(*) as total FROM borrowings WHERE status = 'Returned'");

            $this_month = $q("SELECT COUNT(*) as total FROM borrowings WHERE borrow_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01')");
            $last_month = $q("SELECT COUNT(*) as total FROM borrowings WHERE borrow_date >= DATE_FORMAT(CURDATE() - INTERVAL 1 MONTH, '%Y-%m-01') AND borrow_date < DATE_FORMAT(CURDATE(), '%Y-%m-01')");
            $delta = $last_month > 0 ? round(($this_month - $last_month) / $last_month * 100, 1) : null;
            $return_rate = $total_borrowed > 0 ? round($total_returned / $total_borrowed * 100) : 0;

            $months = [];
            for ($i = 5; $i >= 0; $i--) {
                $k = date('Y-m', strtotime("first day of -$i month"));
                $months[$k] = ['label' => date('M', strtotime($k . '-01')), 'Teacher' => 0, 'Student' => 0];
            }
            $r = $conn->query("SELECT DATE_FORMAT(borrow_date, '%Y-%m') AS m, COALESCE(NULLIF(borrower_type, ''), 'Student') AS t, COUNT(*) AS c FROM borrowings WHERE borrow_date >= DATE_FORMAT(CURDATE() - INTERVAL 5 MONTH, '%Y-%m-01') GROUP BY m, t");
            while ($x = $r->fetch_assoc()) {
                if (isset($months[$x['m']]) && in_array($x['t'], ['Teacher', 'Student'])) $months[$x['m']][$x['t']] = (int)$x['c'];
            }
            $bar_max = 1;
            foreach ($months as $m) $bar_max = max($bar_max, $m['Teacher'] + $m['Student']);

            $days = [];
            for ($i = 29; $i >= 0; $i--) $days[date('Y-m-d', strtotime("-$i day"))] = 0;
            $r = $conn->query("SELECT borrow_date AS d, COUNT(*) AS c FROM borrowings WHERE borrow_date >= CURDATE() - INTERVAL 29 DAY GROUP BY borrow_date");
            while ($x = $r->fetch_assoc()) { if (isset($days[$x['d']])) $days[$x['d']] = (int)$x['c']; }
            $vals = array_values($days); $mx = max(1, max($vals)); $n = count($vals);
            $pts = [];
            foreach ($vals as $i => $v) $pts[] = round($i / ($n - 1) * 300, 1) . ',' . round(92 - ($v / $mx) * 80, 1);
            $line = implode(' ', $pts);
            $last30 = array_sum($vals);

            $inv = $conn->query("SELECT COUNT(*) AS titles, COALESCE(SUM(total_quantity),0) AS total_qty, COALESCE(SUM(available_quantity),0) AS avail_qty FROM books WHERE NOT (author = 'Unknown' AND total_quantity = 1 AND available_quantity = 0)")->fetch_assoc();
            $on_loan = $inv['total_qty'] - $inv['avail_qty'];
            $avail_pct = $inv['total_qty'] > 0 ? round($inv['avail_qty'] / $inv['total_qty'] * 100) : 0;

            $top_sql = "SELECT books.title, COUNT(*) AS total FROM borrowings JOIN books ON borrowings.book_id = books.book_id";
            $top_where = [];
            if (!empty($top_filter_subject)) $top_where[] = "books.category_id = '$top_filter_subject'";
            if ($top_filter_time == 'month') $top_where[] = "MONTH(borrowings.borrow_date) = MONTH(CURDATE()) AND YEAR(borrowings.borrow_date) = YEAR(CURDATE())";
            if ($top_filter_time == 'week') $top_where[] = "YEARWEEK(borrowings.borrow_date, 1) = YEARWEEK(CURDATE(), 1)";
            if ($top_filter_time == 'year') $top_where[] = "YEAR(borrowings.borrow_date) = YEAR(CURDATE())";
            if (count($top_where) > 0) $top_sql .= " WHERE " . implode(" AND ", $top_where);
            $top_sql .= " GROUP BY books.book_id, books.title ORDER BY total DESC LIMIT 5";
            $top = $conn->query($top_sql);

            $student_sql = "SELECT student_name, COUNT(*) AS total_borrowed FROM borrowings";
            $student_where = ["borrower_type = 'Student'", "student_name IS NOT NULL", "student_name != ''"];
            if (!empty($student_filter_subject)) {
                $student_sql = "SELECT b.student_name, COUNT(*) AS total_borrowed FROM borrowings b JOIN books bk ON b.book_id = bk.book_id";
                $student_where[] = "bk.category_id = '$student_filter_subject'";
            }
            if ($student_filter_time == 'month') $student_where[] = "MONTH(borrow_date) = MONTH(CURDATE()) AND YEAR(borrow_date) = YEAR(CURDATE())";
            if ($student_filter_time == 'week') $student_where[] = "YEARWEEK(borrow_date, 1) = YEARWEEK(CURDATE(), 1)";
            if ($student_filter_time == 'year') $student_where[] = "YEAR(borrow_date) = YEAR(CURDATE())";
            $student_sql .= " WHERE " . implode(" AND ", $student_where);
            $student_sql .= " GROUP BY student_name ORDER BY total_borrowed DESC LIMIT 5";
            $top_students = $conn->query($student_sql);
            ?>
            <div class="analytics-grid">
                <div class="stat-card">
                    <h3>Total Transactions</h3>
                    <div class="number"><?php echo $total_borrowed; ?></div>

                    <div class="cap">All borrow records</div>
                </div>
                <div class="stat-card">
                    <h3>Currently Active</h3>
                    <div class="number orange"><?php echo $total_active; ?></div>
                    <div class="cap">Books still on borrower</div>
                </div>
                <div class="stat-card">
                    <h3>Returned Copies</h3>
                    <div class="number green"><?php echo $total_returned; ?></div>
                    <span class="delta up"><?php echo $return_rate; ?>% return rate</span>
                </div>
                <div class="stat-card glow">
                    <h3>Overdue Books</h3>
                    <div class="number red"><?php echo $total_overdue; ?></div>
                    <div class="cap">Past their due date</div>
                </div>
            </div>

            <div class="row">
                <div class="panel">
                    <h2>Borrowing by Borrower Type <span>&middot; Last 6 months</span></h2>
                    <div class="bars">
                        <?php foreach ($months as $m): ?>
                            <div class="bar-col" title="<?php echo $m['label'] . ': ' . $m['Teacher'] . ' teacher, ' . $m['Student'] . ' student'; ?>">
                                <div class="seg t" style="height: <?php echo round($m['Teacher'] / $bar_max * 100, 1); ?>%"></div>
                                <div class="seg s" style="height: <?php echo round($m['Student'] / $bar_max * 100, 1); ?>%"></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="bar-labels">
                        <?php foreach ($months as $m): ?><span><?php echo $m['label']; ?></span><?php endforeach; ?>
                    </div>
                    <div class="legend"><span><i style="background:var(--mint)"></i>Teacher</span><span><i style="background:#f59e0b"></i>Student</span></div>
                </div>
                <div class="panel">
                    <h2>30-Day Borrowing Trend</h2>
                    <svg class="trend" viewBox="0 0 300 100" preserveAspectRatio="none" aria-label="Borrowings per day, last 30 days">
                        <defs><linearGradient id="fade" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#2e7d32" stop-opacity=".45"/><stop offset="1" stop-color="#2e7d32" stop-opacity="0"/></linearGradient></defs>
                        <polygon points="0,92 <?php echo $line; ?> 300,92" fill="url(#fade)"/>
                        <polyline points="<?php echo $line; ?>" fill="none" stroke="#2e7d32" stroke-width="2" vector-effect="non-scaling-stroke"/>
                    </svg>
                    <div class="trend-axis"><span>30 days ago</span><span>Today</span></div>
                    <p style="margin-top:14px;font-size:14px;color:var(--muted)">Borrowed in last 30 days <b style="color:var(--mint)"><?php echo $last30; ?></b></p>
                </div>
            </div>

            <!-- Most Borrowed Books & Inventory -->
            <div class="row">
                <div class="panel">
                    <div class="panel-head">
                        <h2>Most Borrowed Books</h2>
                        <form method="GET" class="panel-filter">
                            <input type="hidden" name="report" value="analytics">
                            <input type="hidden" name="student_subject" value="<?php echo $student_filter_subject; ?>">
                            <input type="hidden" name="student_time" value="<?php echo $student_filter_time; ?>">
                            <select name="top_subject">
                                <option value="">All Subjects</option>
                                <?php $all_categories->data_seek(0); while($c = $all_categories->fetch_assoc()): ?>
                                    <option value="<?php echo $c['category_id']; ?>" <?php echo $top_filter_subject == $c['category_id'] ? 'selected' : ''; ?>><?php echo $c['category_name']; ?></option>
                                <?php endwhile; ?>
                            </select>
                            <select name="top_time">
                                <option value="">All Time</option>
                                <option value="month" <?php echo $top_filter_time == 'month' ? 'selected' : ''; ?>>This Month</option>
                                <option value="week" <?php echo $top_filter_time == 'week' ? 'selected' : ''; ?>>This Week</option>
                                <option value="year" <?php echo $top_filter_time == 'year' ? 'selected' : ''; ?>>This Year</option>
                            </select>
                            <button type="submit" class="btn-filter-sm"><i class="fas fa-filter"></i> Filter</button>
                        </form>
                    </div>
                    <table>
                        <thead><tr><th>Book</th><th class="num">Times Borrowed</th></tr></thead>
                        <tbody>
                            <?php if ($top && $top->num_rows > 0): while ($b = $top->fetch_assoc()): ?>
                                <tr><td class="book-copy-title"><?php echo htmlspecialchars($b['title']); ?></td><td class="num"><?php echo $b['total']; ?></td></tr>
                            <?php endwhile; else: ?>
                                <tr><td colspan="2" style="text-align:center;color:var(--muted)">No data matches your filters.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <div class="panel">
                    <h2>Inventory Snapshot</h2>
                    <ul class="snap">
                        <li>Book titles <b><?php echo $inv['titles']; ?></b></li>
                        <li>Total copies <b><?php echo $inv['total_qty']; ?></b></li>
                        <li>Available now <b><?php echo $inv['avail_qty']; ?></b></li>
                        <li>On loan <b><?php echo $on_loan; ?></b></li>
                    </ul>
                    <div class="meter"><div style="width: <?php echo $avail_pct; ?>%"></div></div>
                    <p style="margin-top:8px;font-size:13px;color:var(--muted)"><?php echo $avail_pct; ?>% of copies available</p>
                </div>
            </div>

            <!-- Most Active Student Borrowers -->
            <div class="row" style="grid-template-columns: 1fr;">
                <div class="panel">
                    <div class="panel-head">
                        <h2>Most Active Student Borrowers</h2>
                        <form method="GET" class="panel-filter">
                            <input type="hidden" name="report" value="analytics">
                            <input type="hidden" name="top_subject" value="<?php echo $top_filter_subject; ?>">
                            <input type="hidden" name="top_time" value="<?php echo $top_filter_time; ?>">
                            <select name="student_subject">
                                <option value="">All Subjects</option>
                                <?php $all_categories->data_seek(0); while($c = $all_categories->fetch_assoc()): ?>
                                    <option value="<?php echo $c['category_id']; ?>" <?php echo $student_filter_subject == $c['category_id'] ? 'selected' : ''; ?>><?php echo $c['category_name']; ?></option>
                                <?php endwhile; ?>
                            </select>
                            <select name="student_time">
                                <option value="">All Time</option>
                                <option value="month" <?php echo $student_filter_time == 'month' ? 'selected' : ''; ?>>This Month</option>
                                <option value="week" <?php echo $student_filter_time == 'week' ? 'selected' : ''; ?>>This Week</option>
                                <option value="year" <?php echo $student_filter_time == 'year' ? 'selected' : ''; ?>>This Year</option>
                            </select>
                            <button type="submit" class="btn-filter-sm"><i class="fas fa-filter"></i> Filter</button>
                        </form>
                    </div>
                    <table>
                        <thead><tr><th>Student Name</th><th class="num">Total Books Borrowed</th></tr></thead>
                        <tbody>
                            <?php if ($top_students && $top_students->num_rows > 0): ?>
                                <?php while ($s = $top_students->fetch_assoc()): ?>
                                    <tr><td class="book-copy-title"><?php echo htmlspecialchars(ucwords(strtolower($s['student_name']))); ?></td><td class="num"><?php echo $s['total_borrowed']; ?></td></tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="2" style="text-align:center;color:var(--muted)">No student data matches your filters.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <!-- 2. BORROWING HISTORY VIEW -->
        <?php elseif ($report_view == 'borrowing'): ?>
            <!-- [This section remains entirely untouched from your previous file] -->
            <div class="filter-container">
                <form action="reports.php" method="GET" class="filter-form" id="filterFormBorrowing">
                    <input type="hidden" name="report" value="borrowing">
                    <select name="filter_teacher">
                        <option value="">All Teachers</option>
                        <?php $teachers->data_seek(0); while ($t = $teachers->fetch_assoc()) { $selected = ($filter_teacher == $t['user_id']) ? 'selected' : ''; echo "<option value='" . $t['user_id'] . "' $selected>" . $t['fullname'] . "</option>"; } ?>
                    </select>
                    <select name="filter_type">
                        <option value="">All Types</option>
                        <option value="Teacher" <?php echo ($filter_type == 'Teacher') ? 'selected' : ''; ?>>Teacher</option>
                        <option value="Student" <?php echo ($filter_type == 'Student') ? 'selected' : ''; ?>>Student</option>
                    </select>
                    <input type="date" name="date_filter" value="<?php echo htmlspecialchars($date_filter); ?>" title="Filter by Date">
                    <button type="submit" class="btn"><i class="fas fa-filter"></i> Apply Filter</button>
                    <?php if (!empty($filter_teacher) || !empty($filter_type) || !empty($date_filter)): ?>
                        <a href="reports.php?report=borrowing" class="btn btn-clear">Clear</a>
                    <?php endif; ?>
                </form>
                <button class="btn btn-outline" onclick="window.print()"><i class="fas fa-print"></i> Print Report</button>
            </div>

            <div class="table-container">
                <?php
                $base_sql = " FROM borrowings JOIN users ON borrowings.user_id = users.user_id JOIN books ON borrowings.book_id = books.book_id WHERE 1=1 AND NOT (books.author = 'Unknown' AND books.total_quantity = 1 AND books.available_quantity = 0)";                if (!empty($filter_teacher)) { $base_sql .= " AND users.user_id = '$filter_teacher'"; }
                if (!empty($filter_type)) { $base_sql .= " AND borrowings.borrower_type = '$filter_type'"; }
                if (!empty($date_filter)) { $base_sql .= " AND borrowings.borrow_date = '$date_filter'"; }

                $total_result = $conn->query("SELECT COUNT(*) as total $base_sql");
                $total_rows = $total_result->fetch_assoc()['total'];
                $total_pages = ceil($total_rows / $limit);

                $sql = "SELECT borrowings.*, users.fullname as teacher_name, users.advisory_grade, users.advisory_section, books.title $base_sql ORDER BY borrowings.borrow_date DESC LIMIT $limit OFFSET $offset";
                $screen_result = $conn->query($sql);

                $print_sql = "SELECT borrowings.*, users.fullname as teacher_name, users.advisory_grade, users.advisory_section, books.title $base_sql ORDER BY borrowings.borrow_date DESC";
                $print_result = $conn->query($print_sql);
                ?>
                <table>
                    <thead>
                        <tr><th>Book Title</th><th>Borrower Info</th><th>Type</th><th>Borrow Date</th><th>Due Date</th><th>Return Date</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                        <?php
                        if ($screen_result->num_rows > 0) {
                            while ($row = $screen_result->fetch_assoc()) {
                                $return_date = $row['return_date'] ? date('M d, Y', strtotime($row['return_date'])) : '—';
                                $borrow_date = date('M d, Y', strtotime($row['borrow_date']));
                                $due_date = date('M d, Y', strtotime($row['due_date']));
                                $type_display = $row['borrower_type'] ? $row['borrower_type'] : 'Student';
                                
                                $badge_class = ($row['status'] == 'Borrowed') ? 'badge-borrowed' : 'badge-returned';
                                if ($row['status'] == 'Borrowed' && $today > $row['due_date']) {
                                    $badge_class = 'badge-overdue';
                                    $status_text = 'Overdue';
                                } else {
                                    $status_text = $row['status'];
                                }

                                echo "<tr>";
                                echo "<td class='book-copy-title'>" . htmlspecialchars($row['title']) . " <span class='copy-number'>(Copy " . $row['copy_number'] . ")</span></td>";
                                echo "<td><span class='student-info'>" . htmlspecialchars($row['student_name']) . "</span><span class='teacher-info'>" . htmlspecialchars($row['teacher_name']) . " (" . $row['advisory_grade'] . " - " . $row['advisory_section'] . ")</span></td>";
                                echo "<td><span class='badge-type'>" . $type_display . "</span></td>";
                                echo "<td>" . $borrow_date . "</td>";
                                echo "<td>" . $due_date . "</td>";
                                echo "<td>" . $return_date . "</td>";
                                echo "<td><span class='status-badge $badge_class'>" . $status_text . "</span></td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='7' style='text-align:center; color:#71717a;'>No records found.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
                
                <!-- Hidden Print Section -->
                <div id="print-section">
                    <div class="print-header">
                        <h2>Amuyong Elementary School E-Library</h2>
                        <p>Borrowing History Report</p>
                        <p style="margin-top: 5px;">Generated By: <?php echo htmlspecialchars($_SESSION['fullname']); ?> | Date: <?php echo date('F j, Y'); ?></p>
                    </div>
                    <table class="print-table">
                        <thead><tr><th>Book Title</th><th>Borrower</th><th>Type</th><th>Borrow Date</th><th>Due Date</th><th>Return Date</th><th>Status</th></tr></thead>
                        <tbody>
                            <?php while ($p_row = $print_result->fetch_assoc()) { $p_ret = $p_row['return_date'] ? $p_row['return_date'] : '—'; echo "<tr><td>" . htmlspecialchars($p_row['title']) . " (Copy " . $p_row['copy_number'] . ")</td><td>" . htmlspecialchars($p_row['student_name']) . "</td><td>" . $p_row['borrower_type'] . "</td><td>" . $p_row['borrow_date'] . "</td><td>" . $p_row['due_date'] . "</td><td>" . $p_ret . "</td><td>" . $p_row['status'] . "</td></tr>"; } ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <?php $url_params = "&report=borrowing&filter_teacher=$filter_teacher&filter_type=$filter_type&date_filter=$date_filter"; ?>
                    <?php if ($page > 1): ?><a href="reports.php?page=<?php echo $page - 1; ?><?php echo $url_params; ?>">Previous</a><?php else: ?><span class="disabled">Previous</span><?php endif; ?>
                    <span class="page-info">Page <?php echo $page; ?> of <?php echo $total_pages; ?></span>
                    <?php if ($page < $total_pages): ?><a href="reports.php?page=<?php echo $page + 1; ?><?php echo $url_params; ?>">Next</a><?php else: ?><span class="disabled">Next</span><?php endif; ?>
                </div>
            <?php endif; ?>

        <!-- 3. BOOK HISTORY VIEW (UPDATED TO MATCH MANAGE BOOKS) -->
        <?php else: ?>
            <div class="filter-container">
                <form action="reports.php" method="GET" class="search-bar" style="margin-bottom:0; flex: 1; max-width: 600px;">
                    <input type="hidden" name="report" value="books">
                    <input type="text" name="search" placeholder="Search by title, author, ISBN, or subject..." value="<?php echo htmlspecialchars($search); ?>" style="flex:1; padding:10px; border:1px solid #e4e4e7; border-radius:6px; font-size:14px;">
                    <button type="submit" class="btn"><i class="fas fa-search"></i> Search</button>
                    <?php if (!empty($search)): ?>
                        <a href="reports.php?report=books" class="btn btn-clear">Clear</a>
                    <?php endif; ?>
                </form>
                <button class="btn btn-outline" onclick="window.print()"><i class="fas fa-print"></i> Print Report</button>
            </div>

            <div class="table-container">
                <?php
                $base_sql = " FROM books LEFT JOIN categories ON books.category_id = categories.category_id WHERE 1=1";
                // DEFENSIVE FILTER: exclude teacher-origin books from Librarian reports
                $base_sql .= " AND NOT (books.author = 'Unknown' AND books.total_quantity = 1 AND books.available_quantity = 0)";
                if (!empty($search)) {
                    $base_sql .= " AND (books.title LIKE '%$search%' OR books.author LIKE '%$search%' OR books.isbn LIKE '%$search%' OR categories.category_name LIKE '%$search%')";
                }

                $total_result = $conn->query("SELECT COUNT(*) as total $base_sql");
                $total_rows = $total_result->fetch_assoc()['total'];
                $total_pages = ceil($total_rows / $limit);

                $sql = "SELECT books.*, categories.category_name $base_sql ORDER BY books.title ASC LIMIT $limit OFFSET $offset";
                $screen_result = $conn->query($sql);
                ?>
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
                        if ($screen_result->num_rows > 0) {
                            while ($row = $screen_result->fetch_assoc()) {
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
                
                <!-- Hidden Print Section -->
                <div id="print-section">
                    <div class="print-header">
                        <h2>Amuyong Elementary School E-Library</h2>
                        <p>Book Inventory History</p>
                        <p style="margin-top: 5px;">Generated By: <?php echo htmlspecialchars($_SESSION['fullname']); ?> | Date: <?php echo date('F j, Y'); ?></p>
                    </div>
                    <table class="print-table">
                        <thead>
                            <tr><th>Title</th><th>Author</th><th>Category</th><th>Total Qty</th><th>Available</th><th>Status</th></tr>
                        </thead>
                        <tbody>
                            <?php
                            $print_sql = "SELECT books.*, categories.category_name $base_sql ORDER BY books.title ASC";
                            $print_result = $conn->query($print_sql);
                            while ($p_row = $print_result->fetch_assoc()) {
                                $p_status = ($p_row['available_quantity'] > 0) ? 'Available' : 'Out of Stock';
                                echo "<tr>
                                        <td>" . htmlspecialchars($p_row['title']) . "</td>
                                        <td>" . str_replace('<br>', ', ', format_authors($p_row['author'])) . "</td>
                                        <td>" . htmlspecialchars($p_row['category_name']) . "</td>
                                        <td>" . $p_row['total_quantity'] . "</td>
                                        <td>" . $p_row['available_quantity'] . "</td>
                                        <td>" . $p_status . "</td>
                                      </tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <?php $url_params = "&report=books&search=$search"; ?>
                    <?php if ($page > 1): ?><a href="reports.php?page=<?php echo $page - 1; ?><?php echo $url_params; ?>">Previous</a><?php else: ?><span class="disabled">Previous</span><?php endif; ?>
                    <span class="page-info">Page <?php echo $page; ?> of <?php echo $total_pages; ?></span>
                    <?php if ($page < $total_pages): ?><a href="reports.php?page=<?php echo $page + 1; ?><?php echo $url_params; ?>">Next</a><?php else: ?><span class="disabled">Next</span><?php endif; ?>
                </div>
            <?php endif; ?>

        <?php endif; ?>
    </div>

    <script>
        (function () {
            var controller = null;

            /* ---- Fetch a report URL and swap ONLY the main area (no page reload) ---- */
            function load(url, opts) {
                opts = opts || {};
                var main = document.getElementById('mainContent');
                if (!main) { location.href = url; return; }
                if (controller) controller.abort();
                var ctrl = controller = new AbortController();
                var keep = opts.keepScroll ? main.scrollTop : 0;
                main.classList.add('loading');

                fetch(url, { signal: ctrl.signal, credentials: 'same-origin' })
                    .then(function (res) { return res.text().then(function (t) { return { ok: res.ok, text: t }; }); })
                    .then(function (r) {
                        var doc = new DOMParser().parseFromString(r.text, 'text/html');
                        var fresh = doc.getElementById('mainContent');
                        if (!r.ok || !fresh) { location.href = url; return; }   // e.g. session expired -> normal navigation
                        main.innerHTML = fresh.innerHTML;
                        main.scrollTop = keep;
                        document.title = doc.title;
                        if (opts.push !== false && url !== location.href) history.pushState({ ajax: true }, '', url);
                        setActive(url);
                    })
                    .catch(function (err) { if (err.name !== 'AbortError') location.href = url; })
                    .finally(function () { if (controller === ctrl) main.classList.remove('loading'); });
            }

            /* highlight the right sidebar report link */
            function setActive(url) {
                var report = new URL(url, location.href).searchParams.get('report') || 'borrowing';
                document.querySelectorAll('#sidebar a.sub-link').forEach(function (a) {
                    var href = a.getAttribute('href') || '';
                    if (href.indexOf('reports.php') !== 0) return;
                    a.classList.toggle('active', new URL(a.href).searchParams.get('report') === report);
                });
            }

            function urlFromForm(form) {
                var u = new URL(form.getAttribute('action') || location.pathname, location.href);
                u.search = new URLSearchParams(new FormData(form)).toString();
                return u.href;
            }

            /* ---- Filters / search forms (GET) ---- */
            document.addEventListener('submit', function (e) {
                var form = e.target;
                if ((form.method || 'get').toLowerCase() === 'get' && form.closest('#mainContent')) {
                    e.preventDefault();
                    load(urlFromForm(form), { keepScroll: true });
                    return;
                }
                // Real reloads (e.g. POST delete): remember scroll positions
                var m = document.getElementById('mainContent'), s = document.getElementById('sidebar');
                if (m) localStorage.setItem('reportsScrollY', m.scrollTop);
                if (s) localStorage.setItem('sidebarScrollY', s.scrollTop);
            });

            /* ---- Pagination, Clear buttons and the Reports links in the sidebar ---- */
            document.addEventListener('click', function (e) {
                var a = e.target.closest('a[href]');
                if (!a || e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || a.target === '_blank') return;
                if (!a.closest('#mainContent') && !a.closest('#sidebar')) return;
                var u = new URL(a.href, location.href);
                if (u.origin !== location.origin || !/\/reports\.php$/.test(u.pathname)) return;
                e.preventDefault();
                load(u.href, { keepScroll: false });
            });

            /* ---- Browser Back / Forward ---- */
            window.addEventListener('popstate', function () { load(location.href, { push: false }); });

            /* ---- Restore scroll after a real reload (POST actions) ---- */
            document.addEventListener('DOMContentLoaded', function () {
                var m = document.getElementById('mainContent'), s = document.getElementById('sidebar');
                var ms = localStorage.getItem('reportsScrollY'), ss = localStorage.getItem('sidebarScrollY');
                if (ms && m) { m.scrollTo(0, parseInt(ms)); localStorage.removeItem('reportsScrollY'); }
                if (ss && s) { s.scrollTo(0, parseInt(ss)); localStorage.removeItem('sidebarScrollY'); }
            });
            document.querySelectorAll('.sidebar a').forEach(function (link) {
                link.addEventListener('click', function () {
                    var s = document.getElementById('sidebar');
                    if (s) localStorage.setItem('sidebarScrollY', s.scrollTop);
                });
            });
        })();
    </script>
</body>
</html>