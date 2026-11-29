<?php
session_start();
require_once '../config/db_connection.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'Admin') {
    header("Location: login.php");
    exit();
}

// HANDLE DATABASE BACKUP
if (isset($_POST['backup_db'])) {
    $filename = "amuyong_lms_backup_" . date('Y-m-d_H-i-s') . ".sql";
    header('Content-Type: application/sql');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $command = "C:\\xampp\\mysql\\bin\\mysqldump.exe --user=root --password= --skip-extended-insert amuyong_lms";
    passthru($command);
    exit();
}

// 1. Total Books Owned (exclude teacher-origin books)
$total_books = $conn->query("SELECT SUM(total_quantity) as total FROM books WHERE NOT (author = 'Unknown' AND total_quantity = 1 AND available_quantity = 0)")->fetch_assoc()['total'] ?? 0;
$available_books = $conn->query("SELECT SUM(available_quantity) as total FROM books WHERE NOT (author = 'Unknown' AND total_quantity = 1 AND available_quantity = 0)")->fetch_assoc()['total'] ?? 0;

// 2. Total Users (Librarians & Teachers)
$total_users = $conn->query("SELECT COUNT(*) as total FROM users WHERE role != 'Admin'")->fetch_assoc()['total'] ?? 0;

// 3. Active Borrowings
$active_borrowings = $conn->query("SELECT COUNT(*) as total FROM borrowings WHERE status = 'Borrowed'")->fetch_assoc()['total'] ?? 0;

// 4. Master Data
$total_categories = $conn->query("SELECT COUNT(*) as total FROM categories")->fetch_assoc()['total'] ?? 0;
$total_sections = $conn->query("SELECT COUNT(*) as total FROM sections")->fetch_assoc()['total'] ?? 0;

// 5. Most Borrowed Book
$most_borrowed_query = $conn->query("SELECT books.title, COUNT(borrowings.book_id) as borrow_count 
                                     FROM borrowings 
                                     JOIN books ON borrowings.book_id = books.book_id 
                                     GROUP BY borrowings.book_id 
                                     ORDER BY borrow_count DESC LIMIT 1");
$most_borrowed = $most_borrowed_query->fetch_assoc();
$most_borrowed_title = $most_borrowed ? $most_borrowed['title'] : "None yet";
$most_borrowed_count = $most_borrowed ? $most_borrowed['borrow_count'] : 0;

// 6. Chart Data: Last 7 Days Activity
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
    <title>Admin Dashboard - Amuyong E-Library</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root { --g1:#1b361b; --g2:#142a14; --g3:#0b170b; --mint:#2e7d32; --text:#09090b; --muted:#71717a; --line:#e4e4e7; --card:#ffffff; --amber:#f59e0b; --red:#ef4444; --ok:#10b981; }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', Arial, sans-serif; }
        body { display: flex; height: 100vh; overflow: hidden; color: var(--text); background: #ffffff; }

        /* SIDEBAR */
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

        /* MAIN CONTENT */
        .main-content { flex: 1; padding: 32px 36px 48px; height: 100vh; overflow-y: auto; }
        .header { display: flex; justify-content: space-between; align-items: center; gap: 16px 28px; flex-wrap: wrap; margin-bottom: 24px; }
        .header h1 { color: var(--text); font-size: 26px; font-weight: 700; letter-spacing: -0.5px; }
        .header p { color: var(--muted); font-size: 13px; margin-top: 2px; }

        /* KPI Cards */
        .analytics-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 18px; margin-bottom: 18px; }
        .stat-card { background: #fff; border: 1px solid var(--line); border-radius: 14px; padding: 22px 24px; box-shadow: 0 1px 2px rgba(0,0,0,.05); text-decoration: none; color: inherit; display: block; transition: 0.15s; }
        .stat-card:hover { border-color: var(--mint); box-shadow: 0 4px 14px rgba(0,0,0,.08); }
        .stat-card.glow { background: linear-gradient(135deg, #f0fdf4, #ffffff); border-color: #bbf7d0; }
        .stat-card.static { cursor: default; }
        .stat-card.static:hover { border-color: var(--line); box-shadow: 0 1px 2px rgba(0,0,0,.05); }
        .stat-card h3 { font-size: 11.5px; color: var(--muted); text-transform: uppercase; margin-bottom: 8px; font-weight: 600; letter-spacing: .14em; }
        .stat-card .number { font-size: 38px; font-weight: 700; color: var(--text); line-height: 1.15; }
        .stat-card .number.orange { color: #d97706; }
        .stat-card .number.green { color: #15803d; }
        .stat-card .number.blue { color: #2563eb; }
        .stat-card .cap { color: var(--muted); font-size: 13px; margin-top: 8px; }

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

        .snap { list-style: none; display: grid; gap: 12px; font-size: 14px; }
        .snap li { display: flex; justify-content: space-between; gap: 12px; color: var(--muted); }
        .snap b { color: var(--text); }
        .meter { height: 8px; background: #e4e4e7; border-radius: 99px; overflow: hidden; margin-top: 16px; }
        .meter div { height: 100%; background: var(--mint); border-radius: 99px; }

        .most { display: flex; gap: 18px; align-items: center; }
        .star { width: 54px; height: 54px; border-radius: 50%; background: #e8f3e6; color: #1b361b; display: grid; place-items: center; font-size: 20px; flex: none; }
        .most h3 { font-size: 20px; font-weight: 700; color: #1b361b; line-height: 1.25; }
        .most p { color: var(--muted); font-size: 14px; margin-top: 4px; }
        .most b { color: var(--text); }

        .quick { display: grid; gap: 10px; }
        .quick a { display: flex; align-items: center; gap: 12px; padding: 12px 14px; border: 1px solid var(--line); border-radius: 10px; color: var(--text); text-decoration: none; font-size: 14px; font-weight: 500; transition: .15s; }
        .quick a:hover { background: #f4f4f5; border-color: #2e7d32; }
        .quick i { color: #2e7d32; width: 18px; text-align: center; }

        .btn { background-color: #155724; color: #fff; border: none; padding: 9px 16px; border-radius: 8px; cursor: pointer; font-weight: 600; text-decoration: none; font-size: 14px; transition: 0.2s; display: inline-flex; align-items: center; gap: 6px; }
        .btn:hover { background-color: #2e5c2e; }
        .actions-panel { background: #fff; border-radius: 14px; border: 1px solid var(--line); padding: 22px 24px; box-shadow: 0 1px 2px rgba(0,0,0,.05); margin-top: 20px; }
        .actions-panel h2 { color: var(--text); font-size: 16px; font-weight: 600; margin-bottom: 6px; }
        .actions-panel p { color: var(--muted); font-size: 14px; margin-bottom: 15px; }

        @media (max-width: 1100px) { .row { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    <!-- SIDEBAR -->
    <div class="sidebar">
        <div class="sidebar-header"><h2>Admin Panel</h2></div>
        <div class="menu-items">
            <a href="dashboard.php" class="active"><i class="fas fa-home"></i> Dashboard</a>
            
            <div class="menu-category">User Management</div>
            <a href="manage_users.php" class="sub-link"><i class="fas fa-users-cog"></i> Manage Users</a>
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

    <!-- MAIN CONTENT -->
    <div class="main-content">
        <div class="header">
            <div>
                <h1>Admin Dashboard</h1>
                <p>System overview and analytics</p>
            </div>
        </div>

        <!-- KPI Cards -->
        <div class="analytics-grid">
            <div class="stat-card static">
                 <h3>Total Books Owned</h3>
                <div class="number"><?php echo $total_books; ?></div>
                <div class="cap"><?php echo $available_books; ?> currently available</div>
            </div>
            <a href="manage_users.php" class="stat-card">
                <h3>Total Users</h3>
                <div class="number blue"><?php echo $total_users; ?></div>
                <div class="cap">Librarians & Teachers</div>
            </a>
            <a href="reports.php" class="stat-card glow">
                <h3>Active Borrowings</h3>
                <div class="number orange"><?php echo $active_borrowings; ?></div>
                <div class="cap">Currently out</div>
            </a>
            <a href="manage_sections.php" class="stat-card">
                <h3>Total Sections</h3>
                <div class="number green"><?php echo $total_sections; ?></div>
                <div class="cap">Grade-level sections</div>
            </a>
        </div>

        <div class="row">
            <div class="panel">
                <h2>Last 7 Days <span>&middot; Borrowed books and visitors</span></h2>
                <div class="bars">
                    <?php foreach ($week as $w): ?>
                        <div class="bar-col" title="<?php echo $w['label'] . ': ' . $w['b'] . ' borrowed, ' . $w['v'] . ' visitors'; ?>">
                            <div class="seg t" style="height: <?php echo round($w['b'] / $week_max * 100, 1); ?>%"></div>
                            <div class="seg s" style="height: <?php echo round($w['v'] / $week_max * 100, 1); ?>%"></div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="bar-labels">
                    <?php foreach ($week as $w): ?><span><?php echo $w['label']; ?></span><?php endforeach; ?>
                </div>
                <div class="legend"><span><i style="background:var(--mint)"></i>Borrowed</span><span><i style="background:#f59e0b"></i>Visitors</span></div>
            </div>
            
            <div class="panel">
                <h2>System Snapshot</h2>
                <ul class="snap">
                    <li>Total Categories <b><?php echo $total_categories; ?></b></li>
                    <li>Total Sections <b><?php echo $total_sections; ?></b></li>
                    <li>Active Users <b><?php echo $total_users; ?></b></li>
                </ul>
            </div>
        </div>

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
                <h2>Quick Actions</h2>
                <div class="quick">
                    <a href="manage_users.php"><i class="fas fa-user-plus"></i> Manage Users</a>
                    <a href="manage_categories.php"><i class="fas fa-folder-plus"></i> Manage Categories</a>
                    <a href="reports.php"><i class="fas fa-chart-line"></i> View Reports</a>
                </div>
            </div>
        </div>

        <!-- Database Maintenance -->
        <div class="actions-panel">
            <h2>Database Maintenance</h2>
            <p>Download a full backup of the system database (Risk Assessment R-04).</p>
            <form method="POST">
                <button type="submit" name="backup_db" class="btn"><i class="fas fa-download"></i> Download Backup (.sql)</button>
            </form>
        </div>
    </div>
</body>
</html>