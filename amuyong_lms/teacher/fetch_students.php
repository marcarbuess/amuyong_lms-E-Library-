<?php
session_start();
require_once '../config/db_connection.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'Teacher') {
    exit("Unauthorized");
}

$teacher_id = $_SESSION['user_id'];
$date = $_GET['date'] ?? '';
$action = $_GET['action'] ?? '';

// Fetch students for a specific date
if ($action === 'get_daily_logs') {
    $stmt = $conn->prepare("SELECT student_name, grade, section, time_in FROM advisory_logs WHERE teacher_id = ? AND log_date = ? ORDER BY time_in ASC");
    $stmt->bind_param("is", $teacher_id, $date);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $students = [];
    while ($row = $result->fetch_assoc()) {
        // Format the time (e.g., 08:30 AM)
        $row['time_in'] = date('h:i A', strtotime($row['time_in']));
        $students[] = $row;
    }
    
    header('Content-Type: application/json');
    echo json_encode($students);
    exit();
}
?>