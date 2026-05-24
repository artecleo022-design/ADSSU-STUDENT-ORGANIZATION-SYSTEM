<?php
session_start();
require '../shared/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Sub Admin') {
    die("Access Denied.");
}

$user_id = $_SESSION['user_id'];
$org_query = $conn->query("SELECT s.org_id, s.first_name, s.last_name, o.org_name FROM subadmins s JOIN organizations o ON s.org_id = o.id WHERE s.user_id = $user_id");
$org_data = $org_query->fetch_assoc();
$org_id = $org_data['org_id'];
$org_name = $org_data['org_name'];

logActivity($conn, $user_id, 'Export Word', "Exported approved member list for $org_name");

header("Content-type: application/vnd.ms-word");
header("Content-Disposition: attachment;Filename=Approved_Members_" . str_replace(' ', '_', $org_name) . ".doc");

$query = $conn->query("
    SELECT s.first_name, s.last_name, s.student_id_number, s.course, s.year_level, a.status, a.applied_at 
    FROM applications a 
    JOIN students s ON a.student_id = s.id 
    WHERE a.org_id = $org_id AND a.status = 'Approved'
    ORDER BY a.applied_at DESC
");
?>
<html xmlns:o='urn:schemas-microsoft-com:office:office' xmlns:w='urn:schemas-microsoft-com:office:word' xmlns='http://www.w3.org/TR/REC-html40'>
<head><meta charset='utf-8'><title>Member List</title></head>
<body>
    <div style="text-align: center; font-family: 'Times New Roman', Times, serif;">
        <p style="margin: 0; font-size: 10pt;">Republic of the Philippines</p>
        <p style="margin: 0; font-weight: bold; font-size: 12pt;">AGUSAN DEL SUR STATE UNIVERSITY</p>
        <p style="margin: 0; font-size: 10pt;">Bunawan, Agusan del Sur</p>
        <div style="border-top: 2px solid black; margin-top: 10px; margin-bottom: 2px;"></div>
        <div style="border-top: 1px solid black; margin-bottom: 20px;"></div>
        <h3 style="margin: 0; font-size: 14pt;">OFFICE OF STUDENT AFFAIRS AND SERVICES</h3>
        <h4 style="margin: 5px 0 20px 0; font-size: 11pt;"><?php echo strtoupper(htmlspecialchars($org_name)); ?></h4>
        <p style="text-decoration: underline; font-weight: bold;">OFFICIAL LIST OF APPROVED MEMBERS</p>
    </div>
    <table border="1" cellspacing="0" cellpadding="5" style="width: 100%; border-collapse: collapse; font-family: Arial, sans-serif; font-size: 10pt;">
        <thead>
            <tr style="background-color: #f2f2f2;">
                <th>Student Name</th>
                <th>Student ID</th>
                <th>Course & Year</th>
                <th>Status</th>
                <th>Date Applied</th>
            </tr>
        </thead>
        <tbody>
            <?php while($row = $query->fetch_assoc()): ?>
            <tr>
                <td><?php echo htmlspecialchars($row['first_name'] . ' ' . $row['last_name']); ?></td>
                <td><?php echo htmlspecialchars($row['student_id_number']); ?></td>
                <td><?php echo htmlspecialchars($row['course'] . ' - ' . $row['year_level']); ?></td>
                <td><?php echo htmlspecialchars($row['status']); ?></td>
                <td><?php echo date('M d, Y', strtotime($row['applied_at'])); ?></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>

    <div style="margin-top: 50px; font-family: Arial, sans-serif; font-size: 11pt;">
        <table border="0" style="width: 100%;">
            <tr>
                <td style="width: 60%;"></td>
                <td>
                    <p style="margin-bottom: 40px;">Certified Correct:</p>
                    <p style="margin: 0; font-weight: bold; text-decoration: underline;"><?php echo strtoupper(htmlspecialchars($org_data['first_name'] . ' ' . $org_data['last_name'])); ?></p>
                    <p style="margin: 0;">Organization Administrator</p>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
<?php exit; ?>