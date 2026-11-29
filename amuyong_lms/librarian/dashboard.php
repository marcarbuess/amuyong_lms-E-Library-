<?php
session_start();
require_once '../config/db_connection.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'Librarian') {
    header("Location: login.php");
    exit();
}

// 1. Total Books Owned
$total_books = $conn->query("SELECT SUM(total_quantity) as total FROM books")->fetch_assoc()['total'] ?? 0;

// 2. Total Available Books
$available_books = $conn->query("SELECT SUM(available_quantity) as total FROM books")->fetch_assoc()['total'] ?? 0;

// 3. Currently Borrowed Books
$active_borrowings = $conn->query("SELECT COUNT(*) as total FROM borrowings WHERE status = 'Borrowed'")->fetch_assoc()['total'] ?? 0;

// 4. Visitors Today
$today = date('Y-m-d');
$visitors_today = $conn->query("SELECT COUNT(*) as total FROM visitor_logs WHERE log_date = '$today'")->fetch_assoc()['total'] ?? 0;

// 5. Most Borrowed Book
$most_borrowed_query = $conn->query("SELECT books.title, COUNT(borrowings.book_id) as borrow_count 
                                     FROM borrowings 
                                     JOIN books ON borrowings.book_id = books.book_id 
                                     GROUP BY borrowings.book_id 
                                     ORDER BY borrow_count DESC LIMIT 1");

$most_borrowed = $most_borrowed_query->fetch_assoc();
$most_borrowed_title = $most_borrowed ? $most_borrowed['title'] : "None yet";
$most_borrowed_count = $most_borrowed ? $most_borrowed['borrow_count'] : 0;

// 6. Most Active Student Borrowers (Top 3)
$top_students_query = $conn->query("
    SELECT student_name, COUNT(*) AS total_borrowed 
    FROM borrowings 
    WHERE borrower_type = 'Student' AND student_name IS NOT NULL AND student_name != '' 
    GROUP BY student_name 
    ORDER BY total_borrowed DESC 
    LIMIT 3
");

// --- Extra analytics for dashboard ---
$total_books = (int)$total_books; $available_books = (int)$available_books;
$on_loan = max(0, $total_books - $available_books);
$avail_pct = $total_books > 0 ? round($available_books / $total_books * 100) : 0;
$overdue = (int)($conn->query("SELECT COUNT(*) as total FROM borrowings WHERE status = 'Borrowed' AND due_date < '$today'")->fetch_assoc()['total'] ?? 0);
$borrowed_today = (int)($conn->query("SELECT COUNT(*) as total FROM borrowings WHERE borrow_date = '$today'")->fetch_assoc()['total'] ?? 0);
$inside_now = (int)($conn->query("SELECT COUNT(*) as total FROM visitor_logs WHERE log_date = '$today' AND (time_out IS NULL OR time_out = '') AND purpose NOT LIKE '%return book%'")->fetch_assoc()['total'] ?? 0);

$week = [];
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i day"));
    $week[$d] = ['label' => date('D', strtotime($d)), 'b' => 0, 'v' => 0];
}
$r = $conn->query("SELECT borrow_date AS d, COUNT(*) AS c FROM borrowings WHERE borrow_date >= CURDATE() - INTERVAL 6 DAY GROUP BY borrow_date");
if ($r) { while ($x = $r->fetch_assoc()) { if (isset($week[$x['d']])) $week[$x['d']]['b'] = (int)$x['c']; } }
$r = $conn->query("SELECT log_date AS d, COUNT(*) AS c FROM visitor_logs WHERE log_date >= CURDATE() - INTERVAL 6 DAY GROUP BY log_date");
if ($r) { while ($x = $r->fetch_assoc()) { if (isset($week[$x['d']])) $week[$x['d']]['v'] = (int)$x['c']; } }
$week_max = 1;
foreach ($week as $w) $week_max = max($week_max, $w['b'], $w['v']);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Librarian Dashboard - Amuyong E-Library</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>

        :root { --g1:#1b361b; --g2:#142a14; --g3:#0b170b; --mint:#2e7d32; --text:#09090b; --muted:#71717a; --line:#e4e4e7; --card:#ffffff; --amber:#f59e0b; --red:#ef4444; --ok:#10b981;
         }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', Arial, sans-serif; }
        body { display: flex; height: 100vh; overflow: hidden; color: var(--text); background: #ffffff; }

        /* SIDEBAR */
        .sidebar { width: 260px; background-color: var(--g1); color: white; display: flex; flex-direction: column; height: 100vh; flex-shrink: 0; border-right: 1px solid var(--line); }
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

        /* MAIN CONTENT */
        .main-content { flex: 1; padding: 32px 36px 48px; height: 100vh; overflow-y: auto; }
        .header { display: flex; justify-content: space-between; align-items: center; gap: 16px 28px; flex-wrap: wrap; margin-bottom: 24px; }
        .title-row { display: flex; align-items: center; gap: 16px; flex-wrap: wrap; }
        .chip { background: #e8f3e6; color: #1b361b; border: 1px solid #b7d9b7; border-radius: 10px; padding: 8px 14px; font-size: 12px; font-weight: 700; letter-spacing: .12em; text-transform: uppercase; }
        .header h1 { color: var(--text); font-size: 26px; font-weight: 700; letter-spacing: -0.5px; }
        .header p { color: var(--muted); font-size: 13px; margin-top: 2px; }
        .meta { display: flex; gap: 22px; flex-wrap: wrap; color: var(--muted); font-size: 13px; }
        .meta b { color: var(--text); font-weight: 600; }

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
        th, td { padding: 14px 16px; text-align: left; border-bottom: 1px solid var(--line); font-size: 14px; color: var(--text); }
        th { color: #52525b; background: #f4f4f5; font-weight: 600; font-size: 11.5px; text-transform: uppercase; letter-spacing: .1em; }
        tbody tr:last-child td { border-bottom: 0; }
        .table-container tbody tr:hover { background-color: #f4f4f5; }
        td.num, th.num { text-align: right; }

        .book-copy-title { font-weight: 600; color: #1b361b; font-size: 14px; }
        .copy-number { color: var(--muted); font-weight: 500; font-size: 12px; }
        .student-info { font-size: 13px; color: var(--text); font-weight: 600; display: block; }
        .teacher-info { font-size: 12px; color: var(--muted); display: block; margin-top: 2px; }

        .status-badge { padding: 4px 10px; border-radius: 8px; font-size: 12px; font-weight: 600; display: inline-block; }
        .badge-borrowed { background: #fef3c7; color: #92400e; }
        .badge-returned { background: #d1fae5; color: #065f46; }
        .badge-overdue { background: #fee2e2; color: #991b1b; }
        .badge-type { background: #e4e4e7; color: #09090b; font-weight: 600; padding: 3px 8px; border-radius: 6px; font-size: 12px; }

        /* Pagination */
        .pagination { display: flex; justify-content: center; gap: 8px; margin-top: 24px; }
        .pagination a, .pagination span { padding: 7px 14px; border-radius: 10px; font-weight: 500; font-size: 13px; text-decoration: none; border: 1px solid var(--line); }
        .pagination a { background: #fff; color: #09090b; transition: 0.2s; }
        .pagination a:hover { background: #f4f4f5; }
        .pagination .disabled { background: #f4f4f5; color: #a1a1aa; cursor: not-allowed; }
        .pagination .page-info { background: #fff; color: #09090b; }

        @media (max-width: 1100px) { .row { grid-template-columns: 1fr; } }

        a.card-link { text-decoration: none; color: inherit; display: block; transition: border-color .15s, box-shadow .15s; }
        a.card-link:hover { border-color: #2e7d32; box-shadow: 0 4px 14px rgba(0,0,0,.08); }
        .kpi-top { display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px; }
        .kpi-top h3 { margin: 0; }
        .kpi-ico { color: #a1a1aa; font-size: 15px; }
        .panel-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; gap: 12px; }
        .panel-head h2 { margin: 0; }
        .panel-head a { font-size: 13px; color: #155724; font-weight: 600; text-decoration: none; white-space: nowrap; }
        .panel-head a:hover { text-decoration: underline; }
        .pair { height: 100%; display: flex; align-items: flex-end; justify-content: center; gap: 4px; }
        .pair .seg { width: 38%; max-width: 22px; border-radius: 5px 5px 0 0; }
        .most { display: flex; gap: 18px; align-items: center; }
        .star { width: 54px; height: 54px; border-radius: 50%; background: #e8f3e6; color: #1b361b; display: grid; place-items: center; font-size: 20px; flex: none; }
        .most h3 { font-size: 20px; font-weight: 700; color: #1b361b; line-height: 1.25; }
        .most p { color: var(--muted); font-size: 14px; margin-top: 4px; }
        .most b { color: var(--text); }
        .quick { display: grid; gap: 10px; }
        .quick a { display: flex; align-items: center; gap: 12px; padding: 12px 14px; border: 1px solid var(--line); border-radius: 10px; color: var(--text); text-decoration: none; font-size: 14px; font-weight: 500; transition: .15s; }
        .quick a:hover { background: #f4f4f5; border-color: #2e7d32; }
        .quick i { color: #2e7d32; width: 18px; text-align: center; }
    </style>
</head>

<body>
    <!-- SIDEBAR -->
    <div class="sidebar">
        <div class="sidebar-header">
            <h2>Librarian Panel</h2>
        </div>

        <div class="menu-items">
            <a href="dashboard.php" class="active"><i class="fas fa-home"></i> Dashboard</a>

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
            <a href="reports.php?report=analytics" class="sub-link"><i class="fas fa-chart-pie"></i> Analytics</a>
            <a href="reports.php?report=borrowing" class="sub-link"><i class="fas fa-chart-line"></i> Borrowing History</a>
            <a href="reports.php?report=books" class="sub-link"><i class="fas fa-book"></i> Book History</a>
        </div>

        <!-- USER INFO ABOVE LOGOUT -->
        <div class="sidebar-footer">
            <div class="user-info">
                <span class="user-name"><i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($_SESSION['fullname']); ?></span>
                <span class="user-role">Role: Librarian</span>
            </div>
            <a href="logout.php" class="logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>

    <!-- MAIN CONTENT -->
    <div class="main-content">
        <div class="header">
            <div class="title-row">
                
                <div>
                    <h1>Dashboard</h1>
                    <p>Overview of your library operations</p>
                </div>
            </div>

        </div>

        <!-- KPI Cards (each one links to its page) -->
        <div class="analytics-grid">
            <a href="manage_books.php" class="stat-card card-link">
                <div class="kpi-top"><h3>Total Books Owned</h3><i class="fas fa-book kpi-ico"></i></div>
                <div class="number"><?php echo $total_books; ?></div>
                <div class="cap"><?php echo $available_books; ?> currently available</div>
            </a>
            <a href="reports.php?report=borrowing" class="stat-card card-link">
                <div class="kpi-top"><h3>Currently Borrowed</h3><i class="fas fa-hand-holding kpi-ico"></i></div>
                <div class="number orange"><?php echo $active_borrowings; ?></div>
                <div class="cap"><?php echo $borrowed_today; ?> borrowed today</div>
            </a>
            <a href="reports.php?report=borrowing" class="stat-card glow card-link">
                <div class="kpi-top"><h3>Overdue Books</h3><i class="fas fa-triangle-exclamation kpi-ico"></i></div>
                <div class="number red"><?php echo $overdue; ?></div>
                <div class="cap">Past their due date</div>
            </a>
            <a href="visitor_logs.php" class="stat-card card-link">
                <div class="kpi-top"><h3>Visitors Today</h3><i class="fas fa-users kpi-ico"></i></div>
                <div class="number green"><?php echo $visitors_today; ?></div>
                <div class="cap"><?php echo $inside_now; ?> still inside</div>
            </a>
        </div>

        <div class="row">
            <div class="panel">
                <div class="panel-head">
                    <h2>Last 7 Days <span>&middot; Borrowed books and visitors</span></h2>
                    <a href="reports.php?report=analytics">Full analytics &rarr;</a>
                </div>
                <div class="ars">
                    <?php foreach ($week as $w): ?>
                        <div class="bar-col" title="<?php echo $w['label'] . ': ' . $w['b'] . ' borrowed, ' . $w['v'] . ' visitors'; ?>">
                            <div class="pair">
                                <div class="seg t" style="height: <?php echo round($w['b'] / $week_max * 100, 1); ?>%"></div>
                                <div class="seg s" style="height: <?php echo round($w['v'] / $week_max * 100, 1); ?>%"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="bar-labels">
                    <?php foreach ($week as $w): ?><span><?php echo $w['label']; ?></span><?php endforeach; ?>
                </div>
                <div class="legend"><span><i style="background:var(--mint)"></i>Borrowed</span><span><i style="background:#f59e0b"></i>Visitors</span></div>
            </div>
            <div class="panel">
                <h2>Book Availability</h2>
                <ul class="snap">
                    <li>Total copies <b><?php echo $total_books; ?></b></li>
                    <li>Available now <b><?php echo $available_books; ?></b></li>
                    <li>On Borrow <b><?php echo $on_loan; ?></b></li>
                </ul>
                <div class="meter"><div style="width: <?php echo $avail_pct; ?>%"></div></div>
                <p style="margin-top:8px;font-size:13px;color:var(--muted)"><?php echo $avail_pct; ?>% of copies available</p>
            </div>
        </div>

        <!-- NEW ROW: Most Borrowed Book & Top Students -->
        <div class="row">
            <div class="panel">
                <h2>Most Borrowed Book</h2>
                <div class="most">
                    <div class="star"><i class="fas fa-star"></i></div>
                    <div>
                        <h3><?php echo htmlspecialchars($most_borrowed_title); ?></h3>
                        <p>Times borrowed: <b><?php echo $most_borrowed_count; ?></b></p>
                    </div>
                </div>
            </div>
            
            <div class="panel">
                <h2>Top Student Borrowers</h2>
                <?php if ($top_students_query && $top_students_query->num_rows > 0): ?>
                    <ul class="snap" style="margin-top: 0;">
                        <?php $rank = 1; while ($s = $top_students_query->fetch_assoc()): ?>
                            <li style="align-items: center; border-bottom: 1px solid #f4f4f5; padding-bottom: 10px;">
                                <span style="display: flex; align-items: center; gap: 10px;">
                                    <span style="display: inline-block; width: 22px; height: 22px; background: #e8f3e6; color: #1b361b; border-radius: 50%; text-align: center; line-height: 22px; font-size: 12px; font-weight: 700;"><?php echo $rank; ?></span>
                                    <b style="color: #09090b;"><?php echo htmlspecialchars(ucwords(strtolower($s['student_name']))); ?></b>
                                </span>
                                <span class="status-badge badge-borrowed"><?php echo $s['total_borrowed']; ?> books</span>
                            </li>
                        <?php $rank++; endwhile; ?>
                    </ul>
                <?php else: ?>
                    <p style="color:var(--muted); font-size:14px;">No student data yet.</p>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Quick Actions Row -->
        <div class="row">
            <div class="panel" style="grid-column: 1 / -1;">
                <h2>Quick Actions</h2>
                <div class="quick">
                    <a href="process_borrow.php?type=teacher"><i class="fas fa-hand-holding"></i> Borrow a book</a>
                    <a href="process_return.php?type=teacher"><i class="fas fa-undo"></i> Return a book</a>
                    <a href="visitor_logs.php"><i class="fas fa-users"></i> Log a visitor</a>
                </div>
            </div>
        </div>
    </div>
</body>

</html>