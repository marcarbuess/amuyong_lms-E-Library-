<?php
session_start();
require_once '../config/db_connection.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'Teacher') {
    echo json_encode([]); exit();
}

$teacher_id = $_SESSION['user_id'];
$date = $_GET['date'] ?? date('Y-m-d');

// Get students who DO NOT have a record on this specific date
$stmt = $conn->prepare("
    SELECT DISTINCT student_name
    FROM advisory_logs
    WHERE teacher_id = ? 
    AND student_name NOT IN (
        SELECT student_name FROM advisory_logs WHERE teacher_id = ? AND log_date = ?
    )
    ORDER BY student_name ASC
");
$stmt->bind_param("iis", $teacher_id, $teacher_id, $date);
$stmt->execute();
$result = $stmt->get_result();

$students = [];
while ($row = $result->fetch_assoc()) { $students[] = $row['student_name']; }
$stmt->close();

echo json_encode($students);