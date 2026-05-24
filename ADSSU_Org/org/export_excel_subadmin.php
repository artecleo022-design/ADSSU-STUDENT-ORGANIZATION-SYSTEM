<?php
session_start();
require '../shared/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Sub Admin') {
    die("Access Denied.");
}

$user_id = $_SESSION['user_id'];
$org_query = $conn->query("SELECT s.org_id, o.org_name FROM subadmins s JOIN organizations o ON s.org_id = o.id WHERE s.user_id = $user_id");
$org_data = $org_query->fetch_assoc();
$org_id = $org_data['org_id'];
$org_name = $org_data['org_name'];

logActivity($conn, $user_id, 'Export Excel', "Exported approved member list for $org_name");

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=Approved_Members_' . str_replace(' ', '_', $org_name) . '_' . date('Ymd') . '.csv');

$output = fopen('php://output', 'w');
fputcsv($output, array('Student Name', 'Student ID', 'Course', 'Year Level', 'Status', 'Date Applied'));

$query = $conn->query("
    SELECT s.first_name, s.last_name, s.student_id_number, s.course, s.year_level, a.status, a.applied_at 
    FROM applications a 
    JOIN students s ON a.student_id = s.id 
    WHERE a.org_id = $org_id AND a.status = 'Approved'
    ORDER BY a.applied_at DESC
");

while ($row = $query->fetch_assoc()) {
    fputcsv($output, array(
        $row['first_name'] . ' ' . $row['last_name'],
        $row['student_id_number'],
        $row['course'],
        $row['year_level'],
        $row['status'],
        date('M d, Y h:i A', strtotime($row['applied_at']))
    ));
}
fclose($output);
exit;