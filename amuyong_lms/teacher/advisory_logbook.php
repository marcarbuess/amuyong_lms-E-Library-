<?php
session_start();
require_once '../config/db_connection.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'Teacher') {
    header("Location: login.php");
    exit();
}

$teacher_id = $_SESSION['user_id'];
$teacher_grade = $_SESSION['advisory_grade'];
$teacher_section = $_SESSION['advisory_section'];

// --- HANDLE BULK DELETE ---
if (isset($_POST['bulk_delete']) && !empty($_POST['delete_ids'])) {
    $ids = implode(',', array_map('intval', $_POST['delete_ids']));
    $conn->query("DELETE FROM advisory_logs WHERE log_id IN ($ids) AND teacher_id = $teacher_id");
    $_SESSION['flash_success'] = "Selected records deleted successfully.";
    header("Location: advisory_logbook.php"); exit();
}

// --- HANDLE EDIT RECORD ---
if (isset($_POST['edit_record'])) {
    $log_id = intval($_POST['log_id']);
    $student_name = trim($_POST['student_name']);
    $book_id = $_POST['book_id'];
    $final_book_id = ($book_id == '0' || $book_id === '') ? NULL : $book_id;
    $custom_title = isset($_POST['custom_book_title']) ? trim($_POST['custom_book_title']) : null;

    $stmt = $conn->prepare("UPDATE advisory_logs SET student_name = ?, book_id = ?, custom_book_title = ? WHERE log_id = ? AND teacher_id = ?");
    $stmt->bind_param("sissi", $student_name, $final_book_id, $custom_title, $log_id, $teacher_id);
    $stmt->execute();
    $_SESSION['flash_success'] = "Record updated successfully.";
    header("Location: advisory_logbook.php"); exit();
}

// --- HANDLE NEW LOGS (MANUAL DATE/TIME) ---
if (isset($_POST['log_students'])) {
    $student_names = $_POST['student_name'] ?? [];
    $book_ids = $_POST['book_id'] ?? [];
    $custom_books = $_POST['custom_book'] ?? [];
    $log_date = $_POST['log_date']; 
    $time_in = $_POST['time_in'] . ':00';
    
    $success_count = 0;
    $stmt = $conn->prepare("INSERT INTO advisory_logs (teacher_id, student_name, grade, section, book_id, custom_book_title, time_in, log_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    for ($i = 0; $i < count($student_names); $i++) {
        $name = trim($student_names[$i]);
        $book_id = $book_ids[$i];
        $custom_book = trim($custom_books[$i]);
        
        if (!empty($name)) {
            $formatted_name = ucwords(strtolower($name));
            $final_book_id = NULL;

            // Check if the student already has a log on this date
            $check = $conn->prepare("SELECT log_id FROM advisory_logs WHERE teacher_id=? AND student_name=? AND log_date=?");
            $check->bind_param("iss", $teacher_id, $formatted_name, $log_date);
            $check->execute();
            if ($check->get_result()->num_rows > 0) { continue; } // Skip duplicates
            $check->close();

            $custom_title = null;
            if ($book_id === 'custom' && !empty($custom_book)) {
                $custom_title = ucwords(strtolower($custom_book));
                $final_book_id = NULL;
            } else if ($book_id != '0' && !empty($book_id)) {
                $final_book_id = $book_id;
            }
            
            $stmt->bind_param("isssisss", $teacher_id, $formatted_name, $teacher_grade, $teacher_section, $final_book_id, $custom_title, $time_in, $log_date);
            if ($stmt->execute()) $success_count++;
        }
    }
    $stmt->close();

    if ($success_count > 0) {
        $_SESSION['flash_success'] = "Successfully logged $success_count student(s) for " . date('M d, Y', strtotime($log_date));
    } else {
        $_SESSION['flash_error'] = "No new records added (duplicates skipped or empty).";
    }
    header("Location: advisory_logbook.php"); exit();
}

// Fetch books
$books_query = $conn->query("SELECT book_id, title FROM books ORDER BY title ASC");
$books = [];
while($row = $books_query->fetch_assoc()) { $books[] = $row; }

// Get available years
$years_query = $conn->query("SELECT DISTINCT YEAR(log_date) as yr FROM advisory_logs WHERE teacher_id = '$teacher_id' ORDER BY yr DESC");
$years = [];
while($row = $years_query->fetch_assoc()) { $years[] = $row['yr']; }
if (!in_array(date('Y'), $years)) { $years[] = date('Y'); rsort($years); }

$flash_success = $_SESSION['flash_success'] ?? null;
$flash_error = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_success'], $_SESSION['flash_error']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Mini Library Borrowers - Amuyong E-Library</title>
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
        .main-content { flex: 1; padding: 40px; height: 100vh; overflow-y: auto; position: relative; }
        .header { display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 25px; }
        .header h1 { color: #09090b; font-size: 28px; font-weight: 700; letter-spacing: -0.5px; }
        .header p { color: #71717a; font-size: 14px; margin-top: 4px; }

        /* FORM */
        .form-section { background: #fff; border-radius: 8px; border: 1px solid #e4e4e7; padding: 24px; box-shadow: 0 1px 2px 0 rgba(0,0,0,0.05); margin-bottom: 40px; max-width: 900px; margin-left: auto; margin-right: auto; }
        .form-section h3 { color: #09090b; font-size: 16px; font-weight: 600; margin-bottom: 15px; padding-bottom: 10px; border-bottom: 1px solid #e4e4e7; display: flex; justify-content: space-between; align-items: center;}
        
        .input-table { width: 100%; border-collapse: collapse; margin-bottom: 15px; }
        .input-table th, .input-table td { padding: 10px; text-align: left; border-bottom: 1px solid #e4e4e7; vertical-align: top;}
        .input-table th { background: #f8f9fa; color: #71717a; font-size: 13px; text-transform: uppercase; }
        .input-table input, .input-table select { width: 100%; padding: 8px 12px; border: 1px solid #e4e4e7; border-radius: 6px; font-size: 14px; outline: none; margin-bottom: 5px;}
        .input-table input:focus, .input-table select:focus { border-color: #155724; }
        .input-table input[readonly] { background-color: #f4f4f5; color: #71717a; cursor: not-allowed; }
        
        .btn-add-row { background: #f4f4f5; border: 1px dashed #a1a1aa; padding: 10px; border-radius: 6px; cursor: pointer; font-weight: 600; color: #71717a; width: 100%; transition: 0.2s; margin-bottom: 15px; display: flex; justify-content: center; align-items: center; gap: 8px; }
        .btn-add-row:hover { background: #e4e4e7; color: #09090b; }
        .btn-remove { background: none; border: none; color: #dc2626; cursor: pointer; font-size: 16px; padding: 5px; transition: 0.2s;}
        .btn-remove:hover { transform: scale(1.1); }

        .btn { background-color: #155724; color: white; border: none; padding: 12px 20px; border-radius: 6px; cursor: pointer; font-weight: 600; font-size: 15px; width: 100%; transition: 0.2s; }
        .btn:hover { background-color: #2e5c2e; }

        /* TOP BAR ACTIONS */
        .action-bar { margin-bottom: 15px; padding: 12px; background: #f0f7f0; border: 1px solid #cfe8cf; border-radius: 6px; display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap; }
        .action-bar-left { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; }
        .btn-clear { background: #dc3545; color: white; border: none; padding: 10px 18px; border-radius: 6px; cursor: pointer; font-weight: 600; transition: 0.2s; }
        .btn-clear:hover { background: #c82333; }

        /* YEAR CONTAINERS GRID */
        .section-title { text-align: center; color: #71717a; font-size: 14px; font-weight: 600; margin-bottom: 15px; text-transform: uppercase; letter-spacing: 1px;}
        .year-grid { display: flex; justify-content: center; gap: 20px; flex-wrap: wrap; }
        .year-card { background: #fff; padding: 20px 40px; border-radius: 8px; border: 1px solid #e4e4e7; box-shadow: 0 1px 2px 0 rgba(0,0,0,0.05); cursor: pointer; transition: 0.2s; text-align: center; }
        .year-card:hover { border-color: #155724; transform: translateY(-3px); box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .year-card h4 { color: #09090b; font-size: 24px; font-weight: 700; margin-bottom: 5px; }
        .year-card p { color: #71717a; font-size: 12px; }

        /* FLOATING PANELS */
        .floating-panel { display: none; position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: #fff; border-radius: 12px; box-shadow: 0 10px 30px rgba(0,0,0,0.2); width: 90%; max-width: 600px; z-index: 100; border: 1px solid #e4e4e7; transition: width 0.3s ease; }
        .floating-panel.large { max-width: 950px; } 
        .panel-header { padding: 15px 20px; border-bottom: 1px solid #e4e4e7; display: flex; justify-content: space-between; align-items: center; background: #f8f9fa; border-radius: 12px 12px 0 0; }
        .panel-header h3 { margin: 0; color: #09090b; font-size: 18px; font-weight: 600; }
        .close-btn { background: none; border: none; font-size: 24px; color: #71717a; cursor: pointer; line-height: 1; }
        .close-btn:hover { color: #dc2626; }
        .panel-body { padding: 20px; max-height: 65vh; overflow-y: auto; }

        /* MONTHS GRID */
        .months-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; }
        .month-btn { background: #f4f4f5; border: 1px solid #e4e4e7; padding: 15px; border-radius: 6px; cursor: pointer; font-weight: 500; color: #09090b; text-align: center; transition: 0.2s; }
        .month-btn:hover { background: #155724; color: white; border-color: #155724; }

        /* CALENDAR GRID */
        .calendar-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; }
        .calendar-grid { display: grid; grid-template-columns: repeat(7, 1fr); gap: 5px; text-align: center; }
        .day-name { font-size: 12px; font-weight: 600; color: #71717a; margin-bottom: 5px; }
        .day-btn { background: #fff; border: 1px solid #e4e4e7; padding: 10px 0; border-radius: 6px; cursor: pointer; font-weight: 500; color: #09090b; transition: 0.2s; }
        .day-btn:hover { background: #155724; color: white; border-color: #155724; }
        .day-empty { padding: 10px 0; }

        /* TABLE RECORDS */
        .records-wrapper { display: none; }
        .table-controls { display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; padding-bottom: 10px; border-bottom: 1px solid #e4e4e7; }
        .btn-print-icon { background: #f4f4f5; border: 1px solid #e4e4e7; padding: 8px 12px; border-radius: 6px; cursor: pointer; color: #09090b; font-size: 16px; transition: 0.2s; display: flex; align-items: center; gap: 8px; font-weight: 600; text-decoration: none; }
        .btn-print-icon:hover { background: #155724; color: white; border-color: #155724; }
        
        .table-responsive { width: 100%; overflow-x: auto; }
        .data-table { width: 100%; border-collapse: collapse; font-size: 14px; }
        .data-table th, .data-table td { padding: 12px; text-align: left; border-bottom: 1px solid #e4e4e7; }
        .data-table th { background: #f4f4f5; color: #09090b; font-weight: 600; }
        .data-table tr:hover { background: #f8f9fa; }

        /* PAGINATION & ACTIONS */
        .pagination { display: flex; justify-content: flex-end; align-items: center; gap: 10px; margin-top: 15px; }
        .pagination button { background: #fff; border: 1px solid #e4e4e7; padding: 6px 12px; border-radius: 4px; cursor: pointer; font-weight: 600; color: #09090b; transition: 0.2s; }
        .pagination button:hover:not(:disabled) { background: #155724; color: white; border-color: #155724; }
        .pagination button:disabled { opacity: 0.5; cursor: not-allowed; }

        .btn-delete-bulk { background: #dc3545; color: white; border: none; padding: 6px 12px; border-radius: 4px; cursor: pointer; font-weight: 600; font-size: 13px; margin-right: auto;}
        .btn-delete-bulk:hover { background: #c82333; }
        .btn-edit { background: #ffc107; color: #000; border: none; padding: 5px 10px; border-radius: 4px; cursor: pointer; font-weight: 600; font-size: 12px; }

        /* TOAST */
        .toast { visibility: hidden; min-width: 320px; background-color: #333; color: #fff; border-radius: 8px; padding: 18px 40px 18px 20px; position: fixed; z-index: 9999; right: 30px; top: 30px; font-size: 14px; box-shadow: 0 4px 12px rgba(0,0,0,0.3); opacity: 0; transition: opacity 0.4s, top 0.4s; }
        .toast.show { visibility: visible; opacity: 1; top: 40px; }
        .toast.success { background-color: #28a745; border-left: 5px solid #155724; }
        .toast.error { background-color: #dc3545; border-left: 5px solid #721c24; }
        .toast .close-btn { position: absolute; top: 8px; right: 14px; color: white; font-weight: bold; font-size: 20px; cursor: pointer; }

        .print-header { display: none; }
        #printFullTableContainer { display: none; }

        @media print {
            .sidebar, .main-content > .header, .form-section, .section-title, .year-grid, .panel-header, .table-controls, .pagination, #viewTable .table-responsive { display: none !important; }
            .main-content { padding: 0; margin: 0; height: auto; position: static; overflow: visible; }
            .floating-panel { display: block !important; position: static !important; transform: none !important; width: 100% !important; max-width: 100% !important; box-shadow: none !important; border: none !important; margin: 0 !important; }
            .panel-body { padding: 0 !important; max-height: none !important; overflow: visible !important; }
            .print-header { display: block !important; text-align: center; margin-bottom: 20px; }
            #printFullTableContainer { display: block !important; width: 100%; }
            .data-table { width: 100% !important; table-layout: fixed; border-collapse: collapse; page-break-inside: auto; }
            .data-table th, .data-table td { border: 1px solid #000 !important; padding: 8px !important; font-size: 13px; color: #000; }
        }
    </style>
</head>
<body>
    <!-- SIDEBAR -->
    <div class="sidebar">
        <div class="sidebar-header"><h2>Teacher Panel</h2></div>
        <div class="menu-items">
            <a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
            <div class="menu-category">Book History</div>
            <a href="book_history.php?filter=general" class="sub-link"><i class="fas fa-book"></i> My Books</a>
            <a href="book_history.php?filter=borrowed" class="sub-link"><i class="fas fa-user-graduate"></i> Students Books</a>
            <div class="menu-category">Mini Library</div>
            <a href="advisory_logbook.php" class="active"><i class="fas fa-users"></i> Mini Library Borrowers</a>
        </div>
        <div class="sidebar-footer">
            <div class="user-info">
                <span class="user-name"><i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($_SESSION['fullname']); ?></span>
                <span class="user-role">Role: Teacher</span>
                <span class="user-advisory">Advisory: <?php echo $teacher_grade . " - " . $teacher_section; ?></span>
            </div>
            <a href="logout.php" class="logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>

    <!-- MAIN CONTENT -->
    <div class="main-content">
        <div class="header">
            <div>
                <h1>Mini Library Borrowers</h1>
            </div>
        </div>

        <?php if ($flash_success): ?>
            <div id="flash-toast" class="toast success show"><span class="close-btn" onclick="this.parentElement.classList.remove('show')">&times;</span><?php echo htmlspecialchars($flash_success); ?></div>
        <?php elseif ($flash_error): ?>
            <div id="flash-toast" class="toast error show"><span class="close-btn" onclick="this.parentElement.classList.remove('show')">&times;</span><?php echo htmlspecialchars($flash_error); ?></div>
        <?php endif; ?>

        <!-- 1. FAST INPUT FORM (TABLE FORMAT) -->
        <div class="form-section">
            <h3>
                <i class="fas fa-user-plus"></i> Add Students to Today's Log
            </h3>

            <div class="action-bar">
                <div class="action-bar-left">
                    <button type="button" onclick="loadAdvisoryClass()" class="btn" style="width:auto; padding:10px 18px; background:#2e5c2e;">
                        <i class="fas fa-users"></i> Load Advisory Class
                    </button>
                    <button type="button" onclick="clearAllRows()" class="btn-clear">
                        <i class="fas fa-eraser"></i> Clear All
                    </button>
                </div>
                <div style="font-size:13px; color:#155724;">
                    <i class="fas fa-info-circle"></i> Duplicates on selected date are skipped.
                </div>
            </div>

            <form method="POST" id="logForm">
                <div style="display:flex; gap:20px; margin-bottom:15px; background:#f8f9fa; padding:10px; border-radius:6px; border:1px solid #e4e4e7;">
                    <div style="flex:1;">
                        <label style="font-size:12px; font-weight:bold; color:#333;">Date:</label>
                        <input type="date" name="log_date" value="<?php echo date('Y-m-d'); ?>" required style="width:100%; padding:8px; border:1px solid #ccc; border-radius:4px;">
                    </div>
                    <div style="flex:1;">
                        <label style="font-size:12px; font-weight:bold; color:#333;">Time:</label>
                        <input type="time" name="time_in" value="<?php echo date('H:i'); ?>" required style="width:100%; padding:8px; border:1px solid #ccc; border-radius:4px;">
                    </div>
                </div>

                <table class="input-table" id="logbookTable">
                    <thead>
                        <tr>
                            <th style="width: 35%;">Student Name</th>
                            <th style="width: 20%;">Grade & Section</th>
                            <th style="width: 40%;">Book Borrowed</th>
                            <th style="width: 5%;"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><input type="text" name="student_name[]" placeholder="Enter student name" required></td>
                            <td><input type="text" value="<?php echo $teacher_grade . ' - ' . $teacher_section; ?>" readonly></td>
                            <td>
                                <select name="book_id[]" onchange="toggleCustomBook(this)">
                                    <option value="0">Choose/Input Book</option>
                                    <?php foreach($books as $b): ?>
                                        <option value="<?php echo $b['book_id']; ?>"><?php echo htmlspecialchars($b['title']); ?></option>
                                    <?php endforeach; ?>
                                    <option value="custom" style="font-weight:bold; color:#155724;">+ Type Custom Book...</option>
                                </select>
                                <input type="text" name="custom_book[]" class="custom-input" placeholder="Type book title here..." style="display:none;">
                            </td>
                            <td style="text-align: center; vertical-align:middle;">
                                <button type="button" class="btn-remove" onclick="removeRow(this)">
                                    <i class="fas fa-times-circle"></i>
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>

                <button type="button" class="btn-add-row" onclick="addRow()">
                    <i class="fas fa-plus-circle"></i> Add Another Student Row
                </button>
                <button type="submit" name="log_students" class="btn">
                    <i class="fas fa-save"></i> Save Log
                </button>
            </form>
        </div>

        <!-- 2. YEAR CONTAINERS -->
        <div class="section-title">Select a Year to View Records</div>
        <div class="year-grid">
            <?php foreach($years as $yr): ?>
                <div class="year-card" onclick="openMonths(<?php echo $yr; ?>)">
                    <h4><?php echo $yr; ?></h4>
                    <p>View Months</p>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- 3. FLOATING PANEL -->
        <div id="floatingPanel" class="floating-panel">
            <div class="panel-header">
                <h3 id="panelTitle">Select Month</h3>
                <button class="close-btn" onclick="closePanel()">&times;</button>
            </div>
            <div class="panel-body">
                
                <div id="viewMonths" class="months-grid">
                    <?php 
                    $months = ['January','February','March','April','May','June','July','August','September','October','November','December'];
                    foreach($months as $index => $m): 
                        $mNum = $index + 1;
                    ?>
                        <div class="month-btn" onclick="openCalendar(YEAR_SELECTED, <?php echo $mNum; ?>, '<?php echo $m; ?>')">
                            <?php echo $m; ?>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div id="viewCalendar" style="display:none;">
                    <div class="calendar-header">
                        <button class="close-btn" style="font-size:14px;" onclick="backToMonths()"><i class="fas fa-arrow-left"></i> Back to Months</button>
                    </div>
                    <div class="calendar-grid" id="calendarGrid"></div>
                </div>

                <div id="viewTable" class="records-wrapper">
                    <div class="table-controls">
                        <button class="close-btn" style="font-size:14px;" onclick="backToCalendar()"><i class="fas fa-arrow-left"></i> Back to Calendar</button>
                        <button class="btn-print-icon" onclick="window.print()"><i class="fas fa-print"></i> Print Report</button>
                    </div>

                    <form method="POST" id="bulkActionForm">
                        <div style="display:flex; align-items:center; margin-bottom:10px;">
                            <button type="submit" name="bulk_delete" class="btn-delete-bulk" onclick="return confirm('Delete selected records?');"><i class="fas fa-trash"></i> Delete Selected</button>
                        </div>

                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th style="width:30px;"><input type="checkbox" onclick="toggleAll(this)"></th>
                                        <th>Student Name</th>
                                        <th>Grade & Section</th>
                                        <th>Book Borrowed</th>
                                        <th>Time In</th>
                                        <th style="width:60px;">Action</th>
                                    </tr>
                                </thead>
                                <tbody id="tableBody"></tbody>
                            </table>
                        </div>
                    </form>
                    
                    <div class="pagination" id="paginationControls">
                        <button id="btnPrev" onclick="changePage(-1)" disabled>Previous</button>
                        <span id="pageInfo">Page 1</span>
                        <button id="btnNext" onclick="changePage(1)" disabled>Next</button>
                    </div>
                </div>

            </div>
        </div>

        <!-- HIDDEN EDIT FORM (Populated via JS) -->
        <form method="POST" id="editForm" style="display:none;">
            <input type="hidden" name="log_id" id="edit_log_id">
            <input type="hidden" name="student_name" id="edit_student_name_hidden">
            <input type="hidden" name="book_id" id="edit_book_id_hidden">
            <input type="hidden" name="custom_book_title" id="edit_custom_book_title_hidden">
            <input type="hidden" name="edit_record" value="1">
        </form>

        <div id="printFullTableContainer">
            <div class="print-header">
                <h2>Amuyong Elementary School - Mini Library Record</h2>
                <p id="printDateLabel"></p>
                <p style="font-size:12px; margin-top:5px;">Teacher: <?php echo htmlspecialchars($_SESSION['fullname']); ?> | Advisory: <?php echo $teacher_grade . ' - ' . $teacher_section; ?></p>
            </div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Student Name</th>
                        <th>Grade & Section</th>
                        <th>Book Borrowed</th>
                        <th>Time In</th>
                    </tr>
                </thead>
                <tbody id="printTableBody"></tbody>
            </table>
        </div>

    </div>

    <script>
        let YEAR_SELECTED = 0;
        let CURRENT_MONTH = 0;
        let CURRENT_MONTH_NAME = '';
        let CURRENT_YEAR = 0;
        let CURRENT_PAGE = 1;
        const ROWS_PER_PAGE = 10;
        let ALL_RECORDS = [];

        // --- CLEAR ALL ROWS ---
        function clearAllRows() {
            const tbody = document.querySelector('#logbookTable tbody');
            tbody.innerHTML = '';
            addRow();
        }

        // --- LOAD ADVISORY CLASS (SKIP DUPLICATES) ---
        function loadAdvisoryClass() {
            const tbody = document.querySelector('#logbookTable tbody');
            const selectedDate = document.querySelector('input[name="log_date"]').value;

            fetch('get_advisory_students.php?date=' + selectedDate)
                .then(res => res.json())
                .then(students => {
                    if (!Array.isArray(students) || students.length === 0) {
                        alert('No new students to load. They may already be logged on this date, or no records exist yet.');
                        return;
                    }

                    const selectOptions = `
                        <option value="0">Choose/Input Book</option>
                        <?php foreach($books as $b): ?>
                            <option value="<?php echo $b['book_id']; ?>"><?php echo htmlspecialchars($b['title']); ?></option>
                        <?php endforeach; ?>
                        <option value="custom" style="font-weight:bold; color:#155724;">+ Type Custom Book...</option>
                    `;

                    students.forEach(name => {
                        const row = document.createElement('tr');
                        row.innerHTML = `
                            <td><input type="text" name="student_name[]" value="${escapeHtml(name)}" required></td>
                            <td><input type="text" value="<?php echo $teacher_grade . ' - ' . $teacher_section; ?>" readonly></td>
                            <td>
                                <select name="book_id[]" onchange="toggleCustomBook(this)">
                                    ${selectOptions}
                                </select>
                                <input type="text" name="custom_book[]" class="custom-input" placeholder="Type book title here..." style="display:none;">
                            </td>
                            <td style="text-align: center; vertical-align:middle;">
                                <button type="button" class="btn-remove" onclick="removeRow(this)">
                                    <i class="fas fa-times-circle"></i>
                                </button>
                            </td>
                        `;
                        tbody.appendChild(row);
                    });
                })
                .catch(err => alert('Could not load class list.'));
        }

        function escapeHtml(str) {
            return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#039;');
        }

        function addRow() {
            const tbody = document.querySelector('#logbookTable tbody');
            const anySelect = document.querySelector('select[name="book_id[]"]');
            let selectOptions = anySelect ? anySelect.innerHTML : '<option value="0">Choose/Input Book</option><option value="custom">+ Type Custom Book...</option>';
            
            const newRow = document.createElement('tr');
            newRow.innerHTML = `
                <td><input type="text" name="student_name[]" placeholder="Enter student name" required></td>
                <td><input type="text" value="<?php echo $teacher_grade . ' - ' . $teacher_section; ?>" readonly></td>
                <td>
                    <select name="book_id[]" onchange="toggleCustomBook(this)">
                        ${selectOptions}
                    </select>
                    <input type="text" name="custom_book[]" class="custom-input" placeholder="Type book title here..." style="display:none;">
                </td>
                <td style="text-align: center; vertical-align:middle;">
                    <button type="button" class="btn-remove" onclick="removeRow(this)"><i class="fas fa-times-circle"></i></button>
                </td>
            `;
            tbody.appendChild(newRow);
        }

        function removeRow(btn) {
            const tbody = document.querySelector('#logbookTable tbody');
            if (tbody.rows.length > 1) btn.closest('tr').remove();
            else {
                const row = btn.closest('tr');
                row.querySelector('input[name="student_name[]"]').value = '';
                row.querySelector('select[name="book_id[]"]').selectedIndex = 0;
                row.querySelector('.custom-input').value = '';
                row.querySelector('.custom-input').style.display = 'none';
            }
        }

        function toggleCustomBook(selectElement) {
            const customInput = selectElement.nextElementSibling;
            if (selectElement.value === 'custom') { customInput.style.display = 'block'; customInput.required = true; customInput.focus(); } 
            else { customInput.style.display = 'none'; customInput.required = false; customInput.value = ''; }
        }

        function toggleAll(source) {
            checkboxes = document.getElementsByName('delete_ids[]');
            for(var i=0, n=checkboxes.length; i<n; i++) { checkboxes[i].checked = source.checked; }
        }

        // --- FLOATING PANEL ---
        function openPanel() { document.getElementById('floatingPanel').style.display = 'block'; }
        function closePanel() { document.getElementById('floatingPanel').style.display = 'none'; document.getElementById('floatingPanel').classList.remove('large'); backToMonths(); }
        function openMonths(year) { YEAR_SELECTED = year; document.getElementById('panelTitle').innerText = "Year " + year + " - Select Month"; document.getElementById('viewMonths').style.display = 'grid'; document.getElementById('viewCalendar').style.display = 'none'; document.getElementById('viewTable').style.display = 'none'; document.getElementById('floatingPanel').classList.remove('large'); openPanel(); }
        function backToMonths() { document.getElementById('panelTitle').innerText = "Year " + YEAR_SELECTED + " - Select Month"; document.getElementById('viewMonths').style.display = 'grid'; document.getElementById('viewCalendar').style.display = 'none'; document.getElementById('viewTable').style.display = 'none'; document.getElementById('floatingPanel').classList.remove('large'); }
        
        function openCalendar(year, month, monthName) {
            CURRENT_YEAR = year; CURRENT_MONTH = month; CURRENT_MONTH_NAME = monthName;
            document.getElementById('panelTitle').innerText = monthName + " " + year;
            document.getElementById('viewMonths').style.display = 'none'; document.getElementById('viewCalendar').style.display = 'block'; document.getElementById('viewTable').style.display = 'none'; document.getElementById('floatingPanel').classList.remove('large');
            const grid = document.getElementById('calendarGrid');
            grid.innerHTML = '<div class="day-name">Sun</div><div class="day-name">Mon</div><div class="day-name">Tue</div><div class="day-name">Wed</div><div class="day-name">Thu</div><div class="day-name">Fri</div><div class="day-name">Sat</div>';
            const daysInMonth = new Date(year, month, 0).getDate();
            const firstDay = new Date(year, month - 1, 1).getDay();
            for(let i = 0; i < firstDay; i++) grid.innerHTML += '<div class="day-empty"></div>';
            for(let d = 1; d <= daysInMonth; d++) {
                let dayStr = d < 10 ? '0'+d : d; let monthStr = month < 10 ? '0'+month : month;
                grid.innerHTML += `<div class="day-btn" onclick="fetchRecords('${year}-${monthStr}-${dayStr}', '${monthName} ${d}, ${year}')">${d}</div>`;
            }
        }

        function backToCalendar() { document.getElementById('panelTitle').innerText = CURRENT_MONTH_NAME + " " + CURRENT_YEAR; document.getElementById('viewMonths').style.display = 'none'; document.getElementById('viewCalendar').style.display = 'block'; document.getElementById('viewTable').style.display = 'none'; document.getElementById('floatingPanel').classList.remove('large'); }

        function fetchRecords(date, displayDate) {
            document.getElementById('panelTitle').innerText = "Records for " + displayDate;
            document.getElementById('printDateLabel').innerText = "Date: " + displayDate;
            document.getElementById('viewMonths').style.display = 'none'; document.getElementById('viewCalendar').style.display = 'none'; document.getElementById('viewTable').style.display = 'block'; document.getElementById('floatingPanel').classList.add('large');
            const tbody = document.getElementById('tableBody');
            tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;">Loading...</td></tr>';
            fetch('fetch_daily_logs.php?date=' + date).then(res => res.json()).then(data => {
                ALL_RECORDS = data; CURRENT_PAGE = 1; renderTable(); renderPrintTable();
            }).catch(err => { tbody.innerHTML = '<tr><td colspan="6" style="text-align:center; color:red;">Error loading data.</td></tr>'; });
        }

        function renderTable() {
            const tbody = document.getElementById('tableBody'); tbody.innerHTML = '';
            if(ALL_RECORDS.length === 0) {
                tbody.innerHTML = '<tr><td colspan="6" style="text-align:center; color:#71717a;">No records found for this date.</td></tr>';
                document.getElementById('paginationControls').style.display = 'none'; return;
            }
            const startIndex = (CURRENT_PAGE - 1) * ROWS_PER_PAGE;
            const endIndex = Math.min(startIndex + ROWS_PER_PAGE, ALL_RECORDS.length);
            
            pageData = ALL_RECORDS.slice(startIndex, endIndex);
            let html = '';
            pageData.forEach(row => {
                let bookName = row.book_title ? row.book_title : (row.custom_book_title ? row.custom_book_title : 'No Book');
                let editBtn = `<button type="button" class="btn-edit" onclick="openEdit('${row.log_id}', '${row.student_name.replace(/'/g, "\\'")}', '${row.book_id || '0'}', '${(row.custom_book_title || '').replace(/'/g, "\\'")}')"><i class="fas fa-edit"></i></button>`;
                html += `<tr>
                    <td><input type="checkbox" name="delete_ids[]" value="${row.log_id}" form="bulkActionForm"></td>
                    <td><strong>${row.student_name}</strong></td>
                    <td>${row.grade} - ${row.section}</td>
                    <td>${bookName}</td>
                    <td>${row.time_in_formatted}</td>
                    <td>${editBtn}</td>
                </tr>`;
            });
            tbody.innerHTML = html;
            const totalPages = Math.ceil(ALL_RECORDS.length / ROWS_PER_PAGE);
            if (totalPages > 1) {
                document.getElementById('paginationControls').style.display = 'flex';
                document.getElementById('pageInfo').innerText = `Page ${CURRENT_PAGE} of ${totalPages}`;
                document.getElementById('btnPrev').disabled = CURRENT_PAGE === 1;
                document.getElementById('btnNext').disabled = CURRENT_PAGE === totalPages;
            } else { document.getElementById('paginationControls').style.display = 'none'; }
        }

        // --- EDIT FUNCTION ---
        function openEdit(log_id, currentName, currentBookId, currentCustomTitle) {
            let newName = prompt("Edit Student Name:", currentName);
            if (newName !== null && newName.trim() !== "") {
                let newBook = prompt("Enter Book ID number (or 0 for none):", currentBookId);
                if (newBook !== null) {
                    let newCustomTitle = '';
                    if (newBook === '0') {
                        newCustomTitle = prompt("Enter custom book title (leave blank if none):", currentCustomTitle);
                        if (newCustomTitle === null) newCustomTitle = '';
                    }
                    document.getElementById('edit_log_id').value = log_id;
                    document.getElementById('edit_student_name_hidden').value = newName.trim();
                    document.getElementById('edit_book_id_hidden').value = newBook;
                    document.getElementById('edit_custom_book_title_hidden').value = newCustomTitle;
                    document.getElementById('editForm').submit();
                }
            }
        }

        function renderPrintTable() {
            const printBody = document.getElementById('printTableBody'); printBody.innerHTML = '';
            if(ALL_RECORDS.length === 0) { printBody.innerHTML = '<tr><td colspan="4" style="text-align:center;">No records found.</td></tr>'; return; }
            let html = '';
            ALL_RECORDS.forEach(row => {
                let bookName = row.book_title ? row.book_title : (row.custom_book_title ? row.custom_book_title : 'No Book');
                html += `<tr><td>${row.student_name}</td><td>${row.grade} - ${row.section}</td><td>${bookName}</td><td>${row.time_in_formatted}</td></tr>`;
            });
            printBody.innerHTML = html;
        }

        function changePage(direction) { CURRENT_PAGE += direction; renderTable(); }
    </script>
</body>
</html>