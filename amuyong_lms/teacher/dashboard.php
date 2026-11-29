<?php
session_start();
require_once '../config/db_connection.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'Teacher') {
    header("Location: login.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];
$today = date('Y-m-d');

// --- KPI Queries ---

// 1. Teacher's own active borrows (no student_name)
$my_active = $conn->query("
    SELECT COUNT(*) as total FROM borrowings 
    WHERE user_id = '$teacher_id' 
    AND status = 'Borrowed' 
    AND (student_name IS NULL OR student_name = '')
")->fetch_assoc()['total'] ?? 0;

// 2. Students' active borrows under this teacher
$student_active = $conn->query("
    SELECT COUNT(*) as total FROM borrowings 
    WHERE user_id = '$teacher_id' 
    AND status = 'Borrowed' 
    AND student_name IS NOT NULL AND student_name != ''
")->fetch_assoc()['total'] ?? 0;

// 3. Overdue count
$overdue = $conn->query("
    SELECT COUNT(*) as total FROM borrowings 
    WHERE user_id = '$teacher_id' 
    AND status = 'Borrowed' 
    AND due_date < '$today'
")->fetch_assoc()['total'] ?? 0;

// 4. Advisory students logged (unique names)
$advisory_students = $conn->query("
    SELECT COUNT(DISTINCT student_name) as total FROM advisory_logs 
    WHERE teacher_id = '$teacher_id'
")->fetch_assoc()['total'] ?? 0;

// Grammar logic for KPI Labels
$my_active_label = $my_active == 1 ? 'Book' : 'Books';
$student_active_label = $student_active == 1 ? 'Book' : 'Books';
$advisory_students_label = $advisory_students == 1 ? 'Student' : 'Students';

// --- Chart Data: Borrowings per month (last 6 months) ---
$chart_labels = [];
$chart_data = [];
for ($i = 5; $i >= 0; $i--) {
    $month_start = date('Y-m-01', strtotime("-$i months"));
    $month_end   = date('Y-m-t', strtotime("-$i months"));
    $month_label = date('M Y', strtotime("-$i months"));
    $chart_labels[] = $month_label;

    $count = $conn->query("
        SELECT COUNT(*) as total FROM borrowings 
        WHERE user_id = '$teacher_id' 
        AND borrow_date BETWEEN '$month_start' AND '$month_end'
    ")->fetch_assoc()['total'] ?? 0;
    $chart_data[] = (int)$count;
}

// --- Top 3 Most Borrowed Books Under This Teacher ---
$top_books = $conn->query("
    SELECT bk.title, COUNT(*) as count 
    FROM borrowings b 
    JOIN books bk ON b.book_id = bk.book_id 
    WHERE b.user_id = '$teacher_id' 
    GROUP BY b.book_id 
    ORDER BY count DESC 
    LIMIT 3
");

// --- Recent Activity (last 5) ---
$recent = $conn->query("
    SELECT b.student_name, bk.title, b.copy_number, b.borrow_date, b.due_date, b.status
    FROM borrowings b
    JOIN books bk ON b.book_id = bk.book_id
    WHERE b.user_id = '$teacher_id'
    ORDER BY b.borrow_date DESC, b.borrow_id DESC
    LIMIT 5
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Teacher Dashboard - Amuyong E-Library</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', Arial, sans-serif; }
        body { display: flex; background-color: #f4f6f9; height: 100vh; overflow: hidden; }

        /* SIDEBAR */
        .sidebar { width: 260px; background-color: #1b361b; color: white; display: flex; flex-direction: column; height: 100vh; flex-shrink: 0; }
        .sidebar-header { padding: 20px; border-bottom: 1px solid rgba(255, 255, 255, 0.1); }
        .sidebar h2 { font-size: 18px; color: #e0e0e0; text-transform: uppercase; letter-spacing: 1px; font-weight: 600; }
        .menu-items { flex: 1; overflow-y: auto; padding: 15px 0; }
        .menu-category { padding: 10px 20px; font-size: 11px; color: #a0c0a0; text-transform: uppercase; font-weight: 600; margin-top: 15px; letter-spacing: 1px; }
        .sidebar a { color: #d1d1d1; text-decoration: none; padding: 10px 20px; display: flex; align-items: center; font-size: 14px; margin: 2px 10px; border-radius: 6px; font-weight: 500; transition: background 0.2s; }
        .sidebar a i { margin-right: 12px; width: 20px; text-align: center; font-size: 15px; }
        .sidebar a:hover, .sidebar a.active { background-color: #2e5c2e; color: white; }
        .sidebar .sub-link { padding: 8px 20px 8px 45px; font-size: 13px; color: #a0c0a0; }
        .sidebar .sub-link:hover, .sidebar .sub-link.active { color: white; background-color: #2e5c2e; }
        .sidebar-footer { padding: 15px 20px; border-top: 1px solid rgba(255, 255, 255, 0.1); background-color: #152b15; }
        .user-info .user-name { font-weight: 600; font-size: 14px; color: white; display: block; }
        .user-info .user-role { font-size: 12px; color: #a0c0a0; display: block; margin-top: 2px; }
        .user-info .user-advisory { font-size: 12px; color: #ffc107; display: block; margin-top: 2px; font-weight: 600; }
        .sidebar .logout { color: #ff6b6b; background-color: transparent; margin: 0; padding: 8px 0; }
        .sidebar .logout:hover { background-color: #ff6b6b; color: white; }

        /* MAIN */
        .main-content { flex: 1; padding: 40px; height: 100vh; overflow-y: auto; }
        .header { display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 30px; }
        .header h1 { color: #09090b; font-size: 28px; font-weight: 700; letter-spacing: -0.5px; }
        .header p { color: #71717a; font-size: 14px; margin-top: 4px; }

        /* KPI Cards */
        .cards-container { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .card { background-color: #fff; border-radius: 8px; border: 1px solid #e4e4e7; padding: 24px; box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05); }
        .card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; }
        .card-title { color: #71717a; font-size: 13px; font-weight: 500; text-transform: uppercase; letter-spacing: 0.5px; }
        .card-icon { color: #a1a1aa; font-size: 16px; }
        .card .number { color: #09090b; font-size: 32px; font-weight: 700; }
        .card .number.danger { color: #dc2626; }
        .card .sub-text { color: #71717a; font-size: 12px; margin-top: 4px; }

        /* Sections */
        .section { background: #fff; border-radius: 8px; border: 1px solid #e4e4e7; padding: 24px; box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05); margin-bottom: 20px; }
        .section h2 { color: #09090b; font-size: 16px; font-weight: 600; margin-bottom: 15px; padding-bottom: 10px; border-bottom: 1px solid #e4e4e7; }

        /* Two column layout */
        .row-2 { display: grid; grid-template-columns: 2fr 1fr; gap: 20px; margin-bottom: 20px; }
        @media (max-width: 900px) { .row-2 { grid-template-columns: 1fr; } }

        /* Table */
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 10px; text-align: left; border-bottom: 1px solid #e4e4e7; font-size: 14px; }
        th { background-color: #f4f4f5; color: #09090b; font-weight: 600; font-size: 13px; }
        tr:hover { background-color: #f4f4f5; }
        .status-borrowed { color: orange; font-weight: 600; }
        .status-returned { color: green; font-weight: 600; }
        .status-overdue { color: red; font-weight: 600; }

        /* Top books list */
        .top-book { display: flex; justify-content: space-between; align-items: center; padding: 12px 0; border-bottom: 1px solid #e4e4e7; }
        .top-book:last-child { border-bottom: none; }
        .top-book .rank { background: #155724; color: white; width: 28px; height: 28px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 13px; margin-right: 12px; flex-shrink: 0; }
        .top-book .title { flex: 1; font-size: 14px; font-weight: 500; color: #09090b; }
        .top-book .count { font-size: 12px; color: #71717a; font-weight: 600; }

        .chart-container { position: relative; height: 280px; width: 100%; }
    </style>
</head>

<body>
    <!-- SIDEBAR -->
    <div class="sidebar">
        <div class="sidebar-header">
            <h2>Teacher Panel</h2>
        </div>
        <div class="menu-items">
            <a href="dashboard.php" class="active"><i class="fas fa-home"></i> Dashboard</a>

            <div class="menu-category">Book History</div>
            <a href="book_history.php?filter=general" class="sub-link"><i class="fas fa-book"></i> My Books</a>
            <a href="book_history.php?filter=borrowed" class="sub-link"><i class="fas fa-user-graduate"></i> Students Books</a>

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

    <!-- MAIN CONTENT -->
    <div class="main-content">
        <div class="header">
            <div>
                <h1>Dashboard</h1>
                <p>Analytics of your advisory's library activity</p>
            </div>
        </div>

        <!-- KPI Cards -->
        <div class="cards-container">
            <div class="card">
                <div class="card-header"><span class="card-title">My Active Borrows</span><i class="fas fa-user card-icon"></i></div>
                <div class="number"><?php echo $my_active; ?></div>
                <div class="sub-text"><?php echo $my_active_label; ?> you currently have</div>
            </div>
            <div class="card">
                <div class="card-header"><span class="card-title">Students' Active Borrows</span><i class="fas fa-user-graduate card-icon"></i></div>
                <div class="number"><?php echo $student_active; ?></div>
                <div class="sub-text"><?php echo $student_active_label; ?> borrowed by your advisory</div>
            </div>
            <div class="card">
                <div class="card-header"><span class="card-title">Overdue</span><i class="fas fa-exclamation-triangle card-icon"></i></div>
                <div class="number danger"><?php echo $overdue; ?></div>
                <div class="sub-text">Past due date</div>
            </div>
            <div class="card">
                <div class="card-header"><span class="card-title">Advisory Students Logged</span><i class="fas fa-list card-icon"></i></div>
                <div class="number"><?php echo $advisory_students; ?></div>
                <div class="sub-text">Unique <?php echo strtolower($advisory_students_label); ?> in logbook</div>
            </div>
        </div>

        <!-- Row: Chart + Top Books -->
        <div class="row-2">
            <div class="section">
                <h2>Borrowings Trend (Last 6 Months)</h2>
                <div class="chart-container">
                    <canvas id="borrowChart"></canvas>
                </div>
            </div>

            <div class="section">
                <h2>Top 3 Most Borrowed</h2>
                <?php if ($top_books && $top_books->num_rows > 0): ?>
                    <?php $rank = 1;
                    while ($book = $top_books->fetch_assoc()): ?>
                        <div class="top-book">
                            <div class="rank"><?php echo $rank; ?></div>
                            <div class="title"><?php echo htmlspecialchars($book['title']); ?></div>
                            <div class="count"><?php echo $book['count']; ?>x</div>
                        </div>
                    <?php $rank++;
                    endwhile; ?>
                <?php else: ?>
                    <p style="color:#71717a; font-size:14px;">No borrowings yet.</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Recent Activity -->
        <div class="section">
            <h2>Recent Activity</h2>
            <table>
                <thead>
                    <tr>
                        <th>Book</th>
                        <th>Borrower</th>
                        <th>Borrow Date</th>
                        <th>Due Date</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($recent && $recent->num_rows > 0): ?>
                        <?php while ($row = $recent->fetch_assoc()): 
                            // CONSULTANT FIX: Capitalize borrower name
                            $borrower_name = !empty($row['student_name']) ? ucwords(strtolower($row['student_name'])) : '<em>Me</em>';
                            
                            // CONSULTANT FIX: Date formatting Month DD, YYYY
                            $formatted_borrow_date = date('M d, Y', strtotime($row['borrow_date']));
                            $formatted_due_date = date('M d, Y', strtotime($row['due_date']));
                        ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['title']); ?> <small style="color:#71717a;">(Copy <?php echo $row['copy_number']; ?>)</small></td>
                                <td><?php echo $borrower_name; ?></td>
                                <td><?php echo $formatted_borrow_date; ?></td>
                                <td><?php echo $formatted_due_date; ?></td>
                                <td>
                                    <?php
                                    if ($row['status'] == 'Returned') echo "<span class='status-returned'>Returned</span>";
                                    elseif ($today > $row['due_date']) echo "<span class='status-overdue'>Overdue</span>";
                                    else echo "<span class='status-borrowed'>Borrowed</span>";
                                    ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" style="text-align:center; color:#71717a;">No recent activity</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        const ctx = document.getElementById('borrowChart').getContext('2d');
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($chart_labels); ?>,
                datasets: [{
                    label: 'Borrowings',
                    data: <?php echo json_encode($chart_data); ?>,
                    backgroundColor: '#155724',
                    borderRadius: 6,
                    barThickness: 40
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1,
                            color: '#71717a'
                        },
                        grid: {
                            color: '#e4e4e7'
                        }
                    },
                    x: {
                        ticks: {
                            color: '#71717a'
                        },
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });
    </script>
</body>
</html>