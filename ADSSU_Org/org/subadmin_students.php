<?php
session_start();
require '../shared/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Sub Admin') {
    header("Location: login.php"); exit;
}

$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT s.*, o.org_name FROM subadmins s JOIN organizations o ON s.org_id = o.id WHERE s.user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$sa = $stmt->get_result()->fetch_assoc();
$org_id = $sa['org_id'];

$msg = '';
if (isset($_GET['action']) && isset($_GET['app_id'])) {
    $app_id = (int)$_GET['app_id'];
    $action = $_GET['action'];
    if ($action === 'approve') {
        $conn->query("UPDATE applications SET status = 'Approved' WHERE id = $app_id AND org_id = $org_id");
        logActivity($conn, $user_id, 'Approve Student', "Approved application ID: $app_id");
        $msg = "<div class='msg-alert msg-success'><i class='fas fa-check-circle'></i> Student application approved!</div>";
    } elseif ($action === 'reject') {
        $conn->query("UPDATE applications SET status = 'Rejected' WHERE id = $app_id AND org_id = $org_id");
        logActivity($conn, $user_id, 'Reject Student', "Rejected application ID: $app_id");
        $msg = "<div class='msg-alert msg-danger'><i class='fas fa-times-circle'></i> Application rejected.</div>";
    } elseif ($action === 'delete') {
        $conn->query("DELETE FROM applications WHERE id = $app_id AND org_id = $org_id");
        logActivity($conn, $user_id, 'Remove Member', "Removed application ID: $app_id");
        $msg = "<div class='msg-alert msg-danger'><i class='fas fa-trash'></i> Member removed from organization.</div>";
    }
}

// Filter
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'All';
$where  = "WHERE a.org_id = $org_id";
if ($filter === 'Pending')  $where .= " AND a.status = 'Pending'";
if ($filter === 'Approved') $where .= " AND a.status = 'Approved'";
if ($filter === 'Rejected') $where .= " AND a.status = 'Rejected'";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Member Approvals | ADSSU</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root { --primary:#00e5ff; --glass:rgba(255,255,255,0.04); --glass-border:rgba(255,255,255,0.08); --text-muted:rgba(255,255,255,0.5); }
        * { box-sizing:border-box; }
        body { font-family:'Inter',sans-serif; background:url('../campus_bg_night.png') no-repeat center center fixed; background-size:cover; color:#e2e8f0; min-height:100vh; }
        body::before { content:''; position:fixed; inset:0; background:rgba(3,8,25,0.60); backdrop-filter:blur(2px); z-index:0; }

        .sidebar { width:260px; background:rgba(3,8,25,0.80); position:fixed; height:100vh; z-index:100; backdrop-filter:blur(25px); border-right:1px solid var(--glass-border); display:flex; flex-direction:column; }
        .sidebar-brand { padding:24px 20px 20px; border-bottom:1px solid var(--glass-border); text-align:center; }
        .sidebar-brand img { width:52px; height:52px; border-radius:50%; border:2px solid rgba(255,193,7,0.6); object-fit:cover; margin-bottom:8px; }
        .sidebar-brand .brand-name { font-weight:800; font-size:1rem; color:#ffc107; letter-spacing:2px; }
        .sidebar-brand .brand-sub  { font-size:0.72rem; color:#f59e0b; font-weight:500; }
        .admin-info-card { margin:16px 14px; background:linear-gradient(135deg,rgba(59,130,246,0.35),rgba(0,229,255,0.1)); border:1px solid rgba(59,130,246,0.3); border-radius:14px; padding:16px; text-align:center; }
        .admin-info-card .avatar { width:54px; height:54px; border-radius:50%; background:rgba(59,130,246,0.2); border:2px solid rgba(59,130,246,0.4); display:flex; align-items:center; justify-content:center; font-size:22px; color:#3b82f6; margin:0 auto 10px; }
        .admin-info-card .a-name { font-weight:700; font-size:0.88rem; color:#fff; }
        .admin-info-card .a-role { font-size:0.7rem; color:#f59e0b; font-weight:700; letter-spacing:1px; }
        .admin-info-card .a-org  { font-size:0.75rem; color:var(--primary); margin-top:4px; font-weight:500; }
        .sidebar nav { flex:1; padding:8px 0; }
        .sidebar a { display:flex; align-items:center; gap:12px; color:rgba(255,255,255,0.6); padding:13px 22px; text-decoration:none; font-size:0.88rem; font-weight:500; transition:all 0.25s; border-left:3px solid transparent; }
        .sidebar a i { width:18px; text-align:center; }
        .sidebar a:hover, .sidebar a.active { background:rgba(255,193,7,0.1); color:#ffc107; border-left-color:#ffc107; }
        .sidebar-footer { padding:12px 0; border-top:1px solid var(--glass-border); }
        .sidebar-footer a { color:rgba(255,100,100,0.8)!important; }
        .sidebar-footer a:hover { background:rgba(255,100,100,0.1)!important; color:#ff6b6b!important; border-left-color:#ff6b6b!important; }

        .main-content { margin-left:260px; padding:28px 30px; min-height:100vh; position:relative; z-index:1; }
        .page-header { background:var(--glass); border:1px solid var(--glass-border); border-radius:16px; padding:16px 24px; display:flex; justify-content:space-between; align-items:center; margin-bottom:28px; backdrop-filter:blur(15px); flex-wrap:wrap; gap:12px; }
        .page-header h4 { font-size:1.2rem; font-weight:700; color:#ffc107; margin:0; }
        .page-header small { color:var(--text-muted); font-size:0.82rem; }

        .btn-export { background:var(--glass); border:1px solid var(--glass-border); color:rgba(255,255,255,0.7); border-radius:10px; padding:8px 16px; font-size:0.8rem; font-weight:600; text-decoration:none; transition:all 0.2s; display:inline-flex; align-items:center; gap:6px; }
        .btn-export:hover { color:#fff; border-color:rgba(255,255,255,0.3); }
        .btn-export-green { border-color:rgba(74,222,128,0.4); color:#4ade80; }
        .btn-export-green:hover { background:rgba(74,222,128,0.1); color:#4ade80; }
        .btn-export-blue  { border-color:rgba(96,165,250,0.4); color:#60a5fa; }
        .btn-export-blue:hover  { background:rgba(96,165,250,0.1); color:#60a5fa; }

        .filter-tabs { display:flex; gap:8px; margin-bottom:20px; flex-wrap:wrap; }
        .filter-tab { background:var(--glass); border:1px solid var(--glass-border); color:var(--text-muted); border-radius:20px; padding:6px 16px; font-size:0.8rem; font-weight:600; text-decoration:none; transition:all 0.2s; }
        .filter-tab:hover, .filter-tab.active { background:rgba(255,193,7,0.15); border-color:rgba(255,193,7,0.4); color:#ffc107; }

        .glass-panel { background:var(--glass); border:1px solid var(--glass-border); border-radius:16px; backdrop-filter:blur(15px); overflow:hidden; }
        .glass-table { width:100%; border-collapse:collapse; }
        .glass-table thead tr { border-bottom:1px solid var(--glass-border); }
        .glass-table th { padding:13px 16px; font-size:0.72rem; text-transform:uppercase; letter-spacing:0.8px; color:var(--text-muted); font-weight:600; text-align:left; }
        .glass-table tbody tr { border-bottom:1px solid var(--glass-border); transition:background 0.2s; }
        .glass-table tbody tr:last-child { border-bottom:none; }
        .glass-table tbody tr:hover { background:rgba(255,255,255,0.03); }
        .glass-table td { padding:13px 16px; font-size:0.85rem; vertical-align:middle; }
        .td-name   { font-weight:700; color:#fff; }
        .td-meta   { font-size:0.75rem; color:var(--text-muted); margin-top:2px; }
        .td-muted  { color:var(--text-muted); font-size:0.8rem; }

        .badge-approved { background:rgba(74,222,128,0.15); color:#4ade80; border:1px solid rgba(74,222,128,0.3); font-size:0.7rem; padding:4px 10px; border-radius:20px; font-weight:700; }
        .badge-pending  { background:rgba(251,191,36,0.15); color:#fbbf24; border:1px solid rgba(251,191,36,0.3); font-size:0.7rem; padding:4px 10px; border-radius:20px; font-weight:700; }
        .badge-rejected { background:rgba(248,113,113,0.15); color:#f87171; border:1px solid rgba(248,113,113,0.3); font-size:0.7rem; padding:4px 10px; border-radius:20px; font-weight:700; }

        .btn-act { border:none; border-radius:8px; padding:5px 12px; font-size:0.75rem; font-weight:700; cursor:pointer; text-decoration:none; display:inline-flex; align-items:center; gap:4px; transition:all 0.2s; }
        .btn-approve { background:rgba(74,222,128,0.15); border:1px solid rgba(74,222,128,0.3); color:#4ade80; }
        .btn-approve:hover { background:rgba(74,222,128,0.25); color:#4ade80; }
        .btn-reject  { background:rgba(248,113,113,0.15); border:1px solid rgba(248,113,113,0.3); color:#f87171; }
        .btn-reject:hover  { background:rgba(248,113,113,0.25); color:#f87171; }
        .btn-remove  { background:rgba(255,255,255,0.06); border:1px solid var(--glass-border); color:var(--text-muted); }
        .btn-remove:hover  { border-color:rgba(248,113,113,0.4); color:#f87171; }

        .msg-alert { border-radius:12px; padding:13px 18px; font-weight:500; font-size:0.88rem; margin-bottom:20px; display:flex; align-items:center; gap:10px; }
        .msg-success { background:rgba(74,222,128,0.12); border:1px solid rgba(74,222,128,0.3); color:#4ade80; }
        .msg-danger  { background:rgba(248,113,113,0.12); border:1px solid rgba(248,113,113,0.3); color:#f87171; }

        .empty-state { padding:50px 20px; text-align:center; color:var(--text-muted); }
        .empty-state i { font-size:2.5rem; margin-bottom:14px; opacity:0.4; display:block; }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="sidebar-brand">
        <img src="../adssu.png" alt="ADSSU">
        <div class="brand-name">ADSSU</div>
        <div class="brand-sub">SUB ADMIN PORTAL</div>
    </div>
    <div class="admin-info-card">
        <div class="avatar"><i class="fas fa-user-tie"></i></div>
        <div class="a-name"><?php echo htmlspecialchars($sa['first_name'].' '.$sa['last_name']); ?></div>
        <div class="a-role">Organization Admin</div>
        <div class="a-org"><i class="fas fa-building" style="margin-right:4px;"></i><?php echo htmlspecialchars($sa['org_name']); ?></div>
    </div>
    <nav>
        <a href="subadmin_dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
        <a href="subadmin_students.php" class="active"><i class="fas fa-users"></i> Member Approvals</a>
        <a href="subadmin_events.php"><i class="fas fa-calendar-alt"></i> Manage Events</a>
        <a href="subadmin_announcements.php"><i class="fas fa-bullhorn"></i> Announcements</a>
    </nav>
    <div class="sidebar-footer">
        <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
</div>

<div class="main-content">
    <div class="page-header">
        <div>
            <h4><i class="fas fa-user-check" style="margin-right:8px;"></i>Member Applications</h4>
            <small>Review and manage membership applications for <?php echo htmlspecialchars($sa['org_name']); ?></small>
        </div>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <a href="export_excel_subadmin.php" class="btn-export btn-export-green"><i class="fas fa-file-excel"></i> Excel</a>
            <a href="export_word_subadmin.php"  class="btn-export btn-export-blue"><i class="fas fa-file-word"></i> Word</a>
            <button class="btn-export" onclick="window.print()"><i class="fas fa-print"></i> Print</button>
        </div>
    </div>

    <?php echo $msg; ?>

    <div class="filter-tabs">
        <a href="?filter=All"      class="filter-tab <?php echo $filter==='All'      ? 'active':''; ?>">All</a>
        <a href="?filter=Pending"  class="filter-tab <?php echo $filter==='Pending'  ? 'active':''; ?>">⏳ Pending</a>
        <a href="?filter=Approved" class="filter-tab <?php echo $filter==='Approved' ? 'active':''; ?>">✅ Approved</a>
        <a href="?filter=Rejected" class="filter-tab <?php echo $filter==='Rejected' ? 'active':''; ?>">❌ Rejected</a>
    </div>

    <div class="glass-panel">
        <table class="glass-table">
            <thead>
                <tr>
                    <th>Student</th>
                    <th>ID Number</th>
                    <th>Course &amp; Year</th>
                    <th>Date Applied</th>
                    <th>Status</th>
                    <th style="text-align:right; padding-right:20px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $query = $conn->query("
                    SELECT a.id as app_id, a.status, a.applied_at, s.first_name, s.last_name, s.student_id_number, s.course, s.year_level
                    FROM applications a
                    JOIN students s ON a.student_id = s.id
                    $where
                    ORDER BY a.applied_at DESC
                ");
                if ($query->num_rows > 0) {
                    while ($row = $query->fetch_assoc()) {
                        $badge = 'badge-pending';
                        if ($row['status'] === 'Approved') $badge = 'badge-approved';
                        if ($row['status'] === 'Rejected') $badge = 'badge-rejected';
                        echo "<tr>";
                        echo "<td><div class='td-name'>".htmlspecialchars($row['first_name'].' '.$row['last_name'])."</div></td>";
                        echo "<td class='td-muted'>".htmlspecialchars($row['student_id_number'])."</td>";
                        echo "<td class='td-muted'>".htmlspecialchars($row['course'])." &bull; Year ".$row['year_level']."</td>";
                        echo "<td class='td-muted'>".date('M d, Y', strtotime($row['applied_at']))."</td>";
                        echo "<td><span class='{$badge}'>{$row['status']}</span></td>";
                        echo "<td style='text-align:right;'>";
                        if ($row['status'] === 'Pending') {
                            echo "<a href='?action=approve&app_id={$row['app_id']}&filter={$filter}' class='btn-act btn-approve' onclick=\"return confirm('Approve this student?')\"><i class='fas fa-check'></i> Approve</a> ";
                            echo "<a href='?action=reject&app_id={$row['app_id']}&filter={$filter}'  class='btn-act btn-reject'  onclick=\"return confirm('Reject this application?')\"><i class='fas fa-times'></i> Reject</a>";
                        } else {
                            echo "<a href='?action=delete&app_id={$row['app_id']}&filter={$filter}'  class='btn-act btn-remove'  onclick=\"return confirm('Remove this member from the organization?')\"><i class='fas fa-trash'></i> Remove</a>";
                        }
                        echo "</td></tr>";
                    }
                } else {
                    echo "<tr><td colspan='6'><div class='empty-state'><i class='fas fa-users-slash'></i><p>No applications found.</p></div></td></tr>";
                }
                ?>
            </tbody>
        </table>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
