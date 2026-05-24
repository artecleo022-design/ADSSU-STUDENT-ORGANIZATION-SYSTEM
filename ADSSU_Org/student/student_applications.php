<?php
session_start();
require '../shared/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Student') {
    header("Location: index.php"); exit;
}

$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT * FROM students WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$student    = $stmt->get_result()->fetch_assoc();
$student_id = $student['id'];

$apps = $conn->query("SELECT a.*, o.name as org_name FROM applications a JOIN organizations o ON a.org_id = o.id WHERE a.student_id = $student_id ORDER BY a.applied_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Applications | ADSSU</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #00ff9d;
            --glass: rgba(255, 255, 255, 0.05);
            --glass-border: rgba(255, 255, 255, 0.08);
            --text: #f1f5f9;
            --text-muted: rgba(255, 255, 255, 0.45);
        }

        body {
            font-family: 'Inter', sans-serif;
            background: radial-gradient(circle at bottom right, rgba(0, 255, 157, 0.05), transparent), #05160f;
            background-attachment: fixed;
            color: var(--text);
            min-height: 100vh;
        }

        .sidebar {
            width: 280px;
            background: rgba(5, 22, 15, 0.85);
            position: fixed;
            height: 100vh;
            z-index: 100;
            backdrop-filter: blur(30px);
            border-right: 1px solid var(--glass-border);
            display: flex;
            flex-direction: column;
        }

        .sidebar-brand { padding: 30px 20px; border-bottom: 1px solid var(--glass-border); text-align: center; }
        .sidebar-brand img { width: 56px; height: 56px; border-radius: 50%; border: 2px solid var(--primary); margin-bottom: 12px; }
        .sidebar-brand .brand-name { font-weight: 800; font-size: 1.1rem; color: #fff; letter-spacing: 3px; text-transform: uppercase; }
        .sidebar-brand .brand-sub { font-size: 0.75rem; color: var(--primary); font-weight: 700; text-transform: uppercase; letter-spacing: 2px; }

        .student-id-card { margin: 20px 16px; background: rgba(255, 255, 255, 0.03); border: 1px solid var(--glass-border); border-radius: 18px; padding: 20px; text-align: center; }
        .student-id-card .avatar { width: 50px; height: 50px; border-radius: 50%; background: rgba(0, 255, 157, 0.1); border: 1px solid rgba(0, 255, 157, 0.2); display: flex; align-items: center; justify-content: center; font-size: 20px; color: var(--primary); margin: 0 auto 10px; }
        .student-id-card .s-name { font-weight: 700; font-size: 0.85rem; color: #fff; }

        .sidebar nav { flex: 1; padding: 15px 10px; }
        .sidebar a { display: flex; align-items: center; gap: 15px; color: var(--text-muted); padding: 12px 20px; text-decoration: none; font-size: 0.9rem; transition: 0.3s; border-radius: 12px; margin-bottom: 5px; }
        .sidebar a i { font-size: 1.1rem; width: 20px; text-align: center; }
        .sidebar a:hover, .sidebar a.active { background: rgba(9, 123, 83, 0.2); color: var(--primary); }
        .sidebar a.active { font-weight: 700; }
        .sidebar-footer { padding: 20px; border-top: 1px solid var(--glass-border); }
        .sidebar-footer a { color: #ff6b6b !important; }

        .main-content { margin-left: 280px; padding: 40px; min-height: 100vh; position: relative; z-index: 1; }
        
        .page-header { margin-bottom: 40px; }
        .page-header h2 { font-size: 1.75rem; font-weight: 800; color: #fff; margin: 0; }

        .glass-panel {
            background: var(--glass);
            border: 1px solid var(--glass-border);
            border-radius: 24px;
            backdrop-filter: blur(20px);
            overflow: hidden;
            margin-bottom: 30px;
        }

        .glass-table { width: 100%; border-collapse: collapse; }
        .glass-table thead tr { border-bottom: 1px solid var(--glass-border); }
        .glass-table th { padding: 20px 25px; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 1px; color: var(--text-muted); font-weight: 700; text-align: left; }
        .glass-table td { padding: 20px 25px; font-size: 0.9rem; vertical-align: middle; }
        .glass-table tbody tr { border-bottom: 1px solid rgba(255,255,255,0.03); transition: 0.3s; }
        .glass-table tbody tr:hover { background: rgba(255, 255, 255, 0.02); }

        .status-badge { padding: 6px 14px; border-radius: 12px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; }
        .status-Approved { background: rgba(0, 255, 157, 0.1); color: var(--primary); }
        .status-Pending { background: rgba(255, 193, 7, 0.1); color: #ffc107; }
        .status-Rejected { background: rgba(255, 107, 107, 0.1); color: #ff6b6b; }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="sidebar-brand">
        <img src="../adssu.png" alt="ADSSU">
        <div class="brand-name">ADSSU</div>
        <div class="brand-sub">Student Portal</div>
    </div>
    <div class="student-id-card">
        <div class="avatar"><i class="fas fa-user-graduate"></i></div>
        <div class="s-name"><?php echo htmlspecialchars($student['first_name'].' '.$student['last_name']); ?></div>
    </div>
    <nav>
        <a href="student_dashboard.php"><i class="fas fa-house"></i> Dashboard</a>
        <a href="student_orgs.php"><i class="fas fa-users"></i> Organizations</a>
        <a href="student_events.php"><i class="fas fa-calendar-days"></i> Events</a>
        <a href="student_applications.php" class="active"><i class="fas fa-file-lines"></i> Applications</a>
    </nav>
    <div class="sidebar-footer">
        <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
</div>

<div class="main-content">
    <div class="page-header">
        <h2>My Applications</h2>
    </div>

    <div class="glass-panel">
        <div class="table-responsive">
            <table class="glass-table">
                <thead>
                    <tr>
                        <th>Organization</th>
                        <th>Important Date</th>
                        <th>Status</th>
                        <th>Note</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($apps->num_rows > 0): ?>
                        <?php while($row = $apps->fetch_assoc()): ?>
                            <tr>
                                <td style="font-weight: 700; color: #fff;"><?php echo htmlspecialchars($row['org_name']); ?></td>
                                <td style="color: var(--text-muted); font-weight: 600;"><i class="fas fa-calendar-day me-2 text-primary"></i><?php echo date('M d, Y', strtotime($row['applied_at'])); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $row['status']; ?>">
                                        <?php echo $row['status']; ?>
                                    </span>
                                </td>
                                <td style="font-size: 0.85rem; color: var(--text-muted); max-width: 300px;"><?php echo htmlspecialchars($row['reason'] ?: 'No note provided'); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="text-align: center; padding: 50px; color: var(--text-muted);">
                                <i class="fas fa-folder-open d-block mb-3" style="font-size: 3rem; opacity: 0.2;"></i>
                                No applications found. Start joining organizations!
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</body>
</html>