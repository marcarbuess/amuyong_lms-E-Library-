<?php
$servername = "localhost";
$username = "root";
$password = ""; // Empty, because fresh XAMPP has no root password
$dbname = "amuyong_lms";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>