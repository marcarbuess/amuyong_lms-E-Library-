<?php
session_start();
require_once '../config/db_connection.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'Librarian') {
    header("Location: login.php");
    exit();
}

$message = "";
$is_success = false;

// LOG NEW VISITOR
if (isset($_POST['log_visitor'])) {
    $visitor_name = trim($_POST['visitor_name']);
    $purpose = trim($_POST['purpose']);
    $time_in = date('H:i:s');
    $log_date = date('Y-m-d');

    if (!empty($visitor_name) && !empty($purpose)) {
        // CONSULTANT FIX: Auto-capitalize the name
        $formatted_name = ucwords(strtolower($visitor_name));
        
        $stmt = $conn->prepare("INSERT INTO visitor_logs (visitor_name, purpose, time_in, log_date) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $formatted_name, $purpose, $time_in, $log_date);
        if ($stmt->execute()) {
            $message = "Visitor logged in successfully!";
            $is_success = true;
        } else {
            $message = "Error logging visitor.";
        }
        $stmt->close();
    } else {
        $message = "Please fill in all fields.";
    }
}

// HANDLE TIME OUT
if (isset($_POST['time_out'])) {
    $visit_id = $_POST['visit_id'];
    $time_out = date('H:i:s');
    $stmt = $conn->prepare("UPDATE visitor_logs SET time_out = ? WHERE visit_id = ?");
    $stmt->bind_param("si", $time_out, $visit_id);
    if ($stmt->execute()) {
        $message = "Visitor checked out successfully!";
        $is_success = true;
    } else {
        $message = "Error processing checkout.";
    }
    $stmt->close();
}

// FETCH LOGS WITH DATE FILTER
$filter_date = isset($_GET['filter_date']) ? $_GET['filter_date'] : date('Y-m-d');
$is_today = ($filter_date == date('Y-m-d'));

$sql = "SELECT * FROM visitor_logs WHERE log_date = '$filter_date' ORDER BY time_in DESC";
$logs_result = $conn->query($sql);

// Separate logs into two arrays
$general_logs = [];
$return_logs = [];

while ($row = $logs_result->fetch_assoc()) {
    // Check if purpose is "Return Book" (case-insensitive, allowing for "Return books" etc)
    if (stripos($row['purpose'], 'return book') !== false) {
        $return_logs[] = $row;
    } else {
        $general_logs[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Visitor Logs - Amuyong E-Library</title>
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
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; }
        .header h1 { color: #09090b; font-size: 28px; font-weight: 700; letter-spacing: -0.5px; }
        
        /* Date Filter Styles */
        .filter-section { background: #fff; padding: 15px 20px; border-radius: 8px; border: 1px solid #e4e4e7; box-shadow: 0 1px 2px 0 rgba(0,0,0,0.05); margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; }
        .filter-form { display: flex; gap: 10px; align-items: center; }
        .filter-form label { font-weight: 600; font-size: 14px; color: #09090b; }
        .filter-form input[type="date"] { padding: 8px 12px; border: 1px solid #e4e4e7; border-radius: 6px; font-size: 14px; outline: none; }
        .btn-filter { background: #155724; color: white; border: none; padding: 8px 16px; border-radius: 6px; cursor: pointer; font-weight: 600; font-size: 14px; }
        .btn-reset { background: #71717a; color: white; border: none; padding: 8px 16px; border-radius: 6px; cursor: pointer; font-weight: 600; font-size: 14px; text-decoration: none; display: inline-block; }

        .form-section { background-color: #ffffff; border-radius: 8px; border: 1px solid #e4e4e7; padding: 20px; box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05); margin-bottom: 30px; max-width: 1000px; margin-left: auto; margin-right: auto; }
        .form-section h3 { color: #09090b; font-size: 16px; font-weight: 600; margin-bottom: 15px; border-bottom: 1px solid #e4e4e7; padding-bottom: 10px; }
        .form-row { display: flex; gap: 15px; margin-bottom: 15px; flex-wrap: wrap; align-items: flex-end; }
        .form-group { flex: 1; min-width: 200px; }
        .form-group label { display: block; margin-bottom: 6px; font-weight: 500; font-size: 13px; color: #09090b; }
        .form-group input { width: 100%; padding: 10px; border: 1px solid #e4e4e7; border-radius: 6px; font-size: 14px; outline: none; transition: border-color 0.2s; }
        .form-group input:focus { border-color: #18181b; }
        .btn { background-color: #155724; color: white; border: none; padding: 10px 20px; border-radius: 6px; cursor: pointer; font-weight: 600; font-size: 14px; transition: background-color 0.2s; }
        .btn:hover { background-color: #333; }

        .table-container { background-color: #ffffff; border-radius: 8px; border: 1px solid #e4e4e7; padding: 20px; box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05); overflow-x: auto; max-width: 1000px; margin: 0 auto 30px auto; }
        .table-container h3 { color: #09090b; font-size: 16px; font-weight: 600; margin-bottom: 15px; }
        
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #e4e4e7; font-size: 14px; }
        th { background-color: #f4f4f5; color: #09090b; font-weight: 600; }
        tr:hover { background-color: #f4f4f5; }

        .btn-out { background-color: #f59e0b; color: white; border: none; padding: 6px 12px; border-radius: 4px; cursor: pointer; font-weight: 600; font-size: 12px; transition: 0.2s; }
        .btn-out:hover { background-color: #d97706; }
        .still-inside { color: #15803d; font-weight: 600; font-size: 13px; }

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
            <a href="process_return.php?type=teacher" class="sub-link"><i class="fas fa-undo"></i> Teacher</a>
            <a href="process_return.php?type=student" class="sub-link"><i class="fas fa-undo"></i> Student</a>
            <div class="menu-category">Logs</div>
            <a href="visitor_logs.php" class="active"><i class="fas fa-users"></i> Visitor Logs</a>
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
            <h1>Library Visitor Logs</h1>
        </div>

        <?php if (!empty($message)): ?>
            <div id="toastNotification" class="toast <?php echo $is_success ? 'success' : 'error'; ?>">
                <span class="close-btn" onclick="closeToast()">&times;</span>
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <!-- DATE FILTER -->
        <div class="filter-section">
            <form action="visitor_logs.php" method="GET" class="filter-form">
                <label>Filter by Date:</label>
                <input type="date" name="filter_date" value="<?php echo $filter_date; ?>">
                <button type="submit" class="btn-filter">View Logs</button>
                <?php if (!$is_today): ?>
                    <a href="visitor_logs.php" class="btn-reset">View Today</a>
                <?php endif; ?>
            </form>
            <div style="font-weight: 600; color: #09090b;">
                Showing Logs for: <?php echo date('F j, Y', strtotime($filter_date)); ?>
            </div>
        </div>

        <!-- LOG NEW VISITOR -->
        <div class="form-section">
            <h3>Log New Visitor (Time In)</h3>
            <form action="visitor_logs.php" method="POST" class="form-row">
                <input type="hidden" name="filter_date" value="<?php echo $filter_date; ?>">
                <div class="form-group">
                    <label>Visitor Name</label>
                    <input type="text" name="visitor_name" placeholder="e.g., Teacher Maria" required>
                </div>
                <div class="form-group">
                    <label>Purpose of Visit</label>
                    <input type="text" name="purpose" placeholder="e.g., Borrow book, Return book, Study" required>
                </div>
                <div>
                    <button type="submit" name="log_visitor" class="btn">Log Time In</button>
                </div>
            </form>
        </div>

        <!-- TABLE 1: GENERAL VISITS (Has Time In/Out) -->
        <div class="table-container">
            <h3>General Visits (Borrow, Study, etc.)</h3>
            <table>
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Purpose</th>
                        <th>Time In</th>
                        <th>Time Out</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if (count($general_logs) > 0) {
                        foreach ($general_logs as $row) {
                            $time_in_formatted = date("h:i A", strtotime($row['time_in']));
                            echo "<tr>";
                            echo "<td><strong>" . htmlspecialchars($row['visitor_name']) . "</strong></td>";
                            echo "<td>" . htmlspecialchars($row['purpose']) . "</td>";
                            echo "<td>" . $time_in_formatted . "</td>";
                            if (empty($row['time_out'])) {
                                echo "<td class='still-inside'>Still inside</td>";
                                echo "<td>
                                        <form action='visitor_logs.php' method='POST' style='margin:0;'>
                                            <input type='hidden' name='filter_date' value='" . $filter_date . "'>
                                            <input type='hidden' name='visit_id' value='" . $row['visit_id'] . "'>
                                            <button type='submit' name='time_out' class='btn-out'>Time Out</button>
                                        </form>
                                      </td>";
                            } else {
                                $time_out_formatted = date("h:i A", strtotime($row['time_out']));
                                echo "<td>" . $time_out_formatted . "</td>";
                                echo "<td>—</td>";
                            }
                            echo "</tr>";
                        }
                    } else {
                        echo "<tr><td colspan='5' style='text-align:center;'>No general visitors logged for this date.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>

        <!-- TABLE 2: RETURN BOOK VISITS (No Time Out) -->
        <div class="table-container">
            <h3>Return Book Visits</h3>
            <table>
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Purpose</th>
                        <th>Time Logged</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if (count($return_logs) > 0) {
                        foreach ($return_logs as $row) {
                            $time_in_formatted = date("h:i A", strtotime($row['time_in']));
                            echo "<tr>";
                            echo "<td><strong>" . htmlspecialchars($row['visitor_name']) . "</strong></td>";
                            echo "<td>" . htmlspecialchars($row['purpose']) . "</td>";
                            echo "<td>" . $time_in_formatted . "</td>";
                            echo "</tr>";
                        }
                    } else {
                        echo "<tr><td colspan='3' style='text-align:center;'>No book returns logged for this date.</td></tr>";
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