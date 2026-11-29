<?php
session_start();
require_once '../config/db_connection.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'Teacher') { header("Location: login.php"); exit(); }

// Handle new book input
if (isset($_POST['add_book'])) {
    $title = ucwords(strtolower(trim($_POST['title'])));
    $author = ucwords(strtolower(trim($_POST['author'])));
    $isbn = trim($_POST['isbn']);
    
    $stmt = $conn->prepare("INSERT INTO books (title, author, isbn, total_quantity, available_quantity) VALUES (?, ?, ?, 1, 1)");
    $stmt->bind_param("sss", $title, $author, $isbn);
    $stmt->execute();
    $_SESSION['flash_success'] = "Book added successfully!";
    header("Location: textbooks.php"); exit();
}

$books = $conn->query("SELECT * FROM books ORDER BY title ASC");
$flash = $_SESSION['flash_success'] ?? null; unset($_SESSION['flash_success']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Reading Textbooks - Amuyong E-Library</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', Arial, sans-serif; }
        body { display: flex; background-color: #f4f6f9; height: 100vh; overflow: hidden; }
        /* Sidebar copied exactly from logbook */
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
        
        /* Main Content */
        .main-content { flex: 1; padding: 40px; height: 100vh; overflow-y: auto; }
        .header h1 { color: #09090b; font-size: 28px; font-weight: 700; margin-bottom: 20px; }
        .form-section { background: #fff; border-radius: 8px; border: 1px solid #e4e4e7; padding: 24px; margin-bottom: 30px; max-width: 800px; }
        .form-row { display: flex; gap: 15px; margin-bottom: 15px; }
        .form-group { flex: 1; }
        .form-group label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px; color: #333; }
        .form-group input { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 6px; }
        .btn { background: #155724; color: white; border: none; padding: 12px 20px; border-radius: 6px; cursor: pointer; font-weight: 600; font-size: 15px; }
        .btn:hover { background: #2e5c2e; }
        .data-table { width: 100%; border-collapse: collapse; background: #fff; border-radius: 8px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .data-table th, .data-table td { padding: 15px; text-align: left; border-bottom: 1px solid #e4e4e7; }
        .data-table th { background: #f8f9fa; font-weight: 600; color: #333; }
        .toast { background: #28a745; color: white; padding: 15px; border-radius: 6px; margin-bottom: 20px; font-weight: 600; }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-header"><h2>Teacher Panel</h2></div>
        <div class="menu-items">
            <a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
            <div class="menu-category">Book History</div>
            <a href="book_history.php?filter=general" class="sub-link"><i class="fas fa-book"></i> My Books</a>
            <a href="book_history.php?filter=borrowed" class="sub-link"><i class="fas fa-user-graduate"></i> Students Books</a>
            <div class="menu-category">Mini Library</div>
            <a href="advisory_logbook.php"><i class="fas fa-users"></i> Mini Library Borrowers</a>
            <a href="textbooks.php" class="sub-link active"><i class="fas fa-book-reader"></i> Textbooks / Reading</a>
        </div>
        <div class="sidebar-footer">
            <div class="user-info">
                <span class="user-name"><i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($_SESSION['fullname']); ?></span>
                <span class="user-role">Role: Teacher</span>
                <span class="user-advisory">Advisory: <?php echo $_SESSION['advisory_grade'] . " - " . $_SESSION['advisory_section']; ?></span>
            </div>
            <a href="logout.php" class="logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>

    <div class="main-content">
        <div class="header">
            <h1>Reading Textbooks</h1>
        </div>

        <?php if ($flash): ?><div class="toast"><?php echo $flash; ?></div><?php endif; ?>

        <div class="form-section">
            <h3><i class="fas fa-plus-circle"></i> Add New Book</h3>
            <form method="POST">
                <div class="form-row">
                    <div class="form-group"><label>Title</label><input type="text" name="title" required></div>
                    <div class="form-group"><label>Author</label><input type="text" name="author" required></div>
                    <div class="form-group"><label>ISBN (Optional)</label><input type="text" name="isbn"></div>
                </div>
                <button type="submit" name="add_book" class="btn">Save Book</button>
            </form>
        </div>

        <h3 style="margin-bottom:15px; color:#333;">Book List</h3>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Book ID</th>
                    <th>Title</th>
                    <th>Author</th>
                    <th>ISBN</th>
                </tr>
            </thead>
            <tbody>
                <?php while($b = $books->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $b['book_id']; ?></td>
                    <td><strong><?php echo htmlspecialchars($b['title']); ?></strong></td>
                    <td><?php echo htmlspecialchars($b['author']); ?></td>
                    <td><?php echo htmlspecialchars($b['isbn']); ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</body>
</html>s