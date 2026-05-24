<?php
// config.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = "localhost";
$username = "root";
$password = ""; // Default XAMPP password is empty
$database = "adssu_db";

$db_error = null;

// Enable mysqli exception reporting for cleaner error handling in try-catch blocks
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn = new mysqli($host, $username, $password, $database);

if ($conn->connect_error) {
    $db_error = "Database connection failed: " . $conn->connect_error;
}

// Function to log activities
function logActivity($conn, $user_id, $action, $details) {
    $stmt = $conn->prepare("INSERT INTO activity_logs (user_id, action, details) VALUES (?, ?, ?)");
    $stmt->bind_param("iss", $user_id, $action, $details);
    $stmt->execute();
    $stmt->close();
}

// Ensure proper timezone
date_default_timezone_set('Asia/Manila');
?>
