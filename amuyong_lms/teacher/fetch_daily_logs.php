<?php
session_start();
require_once '../config/db_connection.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'Teacher') { echo json_encode([]); exit(); }

$teacher_id = $_SESSION['user_id'];
$date = $_GET['date'] ?? '';

if (empty($date)) { echo json_encode([]); exit(); }

$stmt = $conn->prepare("
    SELECT a.log_id, a.student_name, a.grade, a.section, a.book_id, a.custom_book_title, b.title AS book_title, a.time_in 
    FROM advisory_logs a
    LEFT JOIN books b ON a.book_id = b.book_id
    WHERE a.teacher_id = ? AND a.log_date = ?
    ORDER BY a.student_name ASC
");
$stmt->bind_param("is", $teacher_id, $date);
$stmt->execute();
$result = $stmt->get_result();

$data = [];
while ($row = $result->fetch_assoc()) {
    $row['time_in_formatted'] = date('h:i A', strtotime($row['time_in']));
    $data[] = $row;
}
$stmt->close();
echo json_encode($data);