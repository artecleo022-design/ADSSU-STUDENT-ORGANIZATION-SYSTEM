<?php
require '../shared/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Sub Admin') {
    header("Location: login.php"); exit;
}

$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT s.*, o.org_name, o.description FROM subadmins s JOIN organizations o ON s.org_id = o.id WHERE s.user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$subadmin = $stmt->get_result()->fetch_assoc();

if (!$subadmin) { die("<div style='padding:40px; color:#fff; font-family:Inter,sans-serif;'>❌ No organization assigned to your account. Contact Super Admin.</div>"); }
$org_id = $subadmin['org_id'];

$stat_members = $conn->query("SELECT COUNT(*) as c FROM applications WHERE org_id = $org_id AND status = 'Approved'")->fetch_assoc()['c'];
$stat_pending = $conn->query("SELECT COUNT(*) as c FROM applications WHERE org_id = $org_id AND status = 'Pending'")->fetch_assoc()['c'];
$stat_events  = $conn->query("SELECT COUNT(*) as c FROM events WHERE org_id = $org_id AND event_date >= NOW()")->fetch_assoc()['c'];
$stat_ann     = $conn->query("SELECT COUNT(*) as c FROM announcements WHERE org_id = $org_id")->fetch_assoc()['c'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sub Admin Dashboard | ADSSU</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root { --primary:#00ff9d; --accent-green:#097b53; --glass:rgba(255,255,255,0.04); --glass-border:rgba(255,255,255,0.08); --text-muted:rgba(255,255,255,0.5); }
        * { box-sizing:border-box; }
        body { font-family:'Inter',sans-serif; background:url('../dashboard.png') no-repeat center center fixed; background-size:cover; color:#e2e8f0; min-height:100vh; }
        body::before { content:''; position:fixed; inset:0; background:rgba(5, 22, 15, 0.7); backdrop-filter:blur(2px); z-index:0; }

        .sidebar { width:260px; background:rgba(5, 22, 15, 0.85); position:fixed; height:100vh; z-index:100; backdrop-filter:blur(25px); border-right:1px solid var(--glass-border); display:flex; flex-direction:column; }
        .sidebar-brand { padding:24px 20px 20px; border-bottom:1px solid var(--glass-border); text-align:center; }
        .sidebar-brand img { width:52px; height:52px; border-radius:50%; border:2px solid rgba(0, 255, 157, 0.6); object-fit:cover; margin-bottom:8px; }
        .sidebar-brand .brand-name { font-weight:800; font-size:1rem; color:var(--primary); letter-spacing:2px; }
        .sidebar-brand .brand-sub  { font-size:0.72rem; color:rgba(0, 255, 157, 0.8); font-weight:500; }
        .admin-info-card { margin:16px 14px; background:linear-gradient(135deg,rgba(9, 123, 83, 0.35),rgba(0, 255, 157, 0.1)); border:1px solid rgba(9, 123, 83, 0.3); border-radius:14px; padding:16px; text-align:center; }
        .admin-info-card .avatar { width:54px; height:54px; border-radius:50%; background:rgba(9, 123, 83, 0.2); border:2px solid rgba(9, 123, 83, 0.4); display:flex; align-items:center; justify-content:center; font-size:22px; color:var(--primary); margin:0 auto 10px; }
        .admin-info-card .a-name { font-weight:700; font-size:0.88rem; color:#fff; }
        .admin-info-card .a-role { font-size:0.7rem; color:var(--primary); font-weight:700; letter-spacing:1px; text-transform:uppercase; }
        .admin-info-card .a-org  { font-size:0.75rem; color:var(--primary); margin-top:4px; font-weight:500; }
        .sidebar nav { flex:1; padding:8px 0; }
        .sidebar a { display:flex; align-items:center; gap:12px; color:rgba(255,255,255,0.6); padding:13px 22px; text-decoration:none; font-size:0.88rem; font-weight:500; transition:all 0.25s; border-left:3px solid transparent; }
        .sidebar a i { width:18px; text-align:center; }
        .sidebar a:hover, .sidebar a.active { background:rgba(0, 255, 157, 0.1); color:var(--primary); border-left-color:var(--primary); }
        .sidebar-footer { padding:12px 0; border-top:1px solid var(--glass-border); }
        .sidebar-footer a { color:rgba(255,100,100,0.8)!important; }
        .sidebar-footer a:hover { background:rgba(255,100,100,0.1)!important; color:#ff6b6b!important; border-left-color:#ff6b6b!important; }

        .main-content { margin-left:260px; padding:40px; min-height:100vh; position:relative; z-index:1; }
        .top-header { background:var(--glass); border:1px solid var(--glass-border); border-radius:16px; padding:16px 24px; display:flex; justify-content:space-between; align-items:center; margin-bottom:28px; backdrop-filter:blur(15px); }
        .top-header h4 { font-size:1.2rem; font-weight:700; color:var(--primary); margin:0; }
        .top-header small { color:var(--text-muted); font-size:0.82rem; }
        .top-badge { background:rgba(0, 255, 157, 0.15); border:1px solid rgba(0, 255, 157, 0.35); color:var(--primary); border-radius:20px; padding:6px 16px; font-size:0.78rem; font-weight:700; }

        /* Stat Cards */
        .stat-card { background:var(--glass); border:1px solid var(--glass-border); border-radius:16px; padding:22px; display:flex; align-items:center; gap:16px; backdrop-filter:blur(15px); transition:transform 0.25s, box-shadow 0.25s; }
        .stat-card:hover { transform:translateY(-4px); box-shadow:0 12px 30px rgba(0,0,0,0.3); }
        .stat-icon { width:54px; height:54px; border-radius:14px; display:flex; align-items:center; justify-content:center; font-size:22px; flex-shrink:0; }
        .stat-card h3 { font-size:1.9rem; font-weight:800; margin:0; color:#fff; }
        .stat-card p  { margin:0; color:var(--text-muted); font-size:0.74rem; font-weight:600; text-transform:uppercase; letter-spacing:0.8px; }

        /* Quick links */
        .quick-link { background:var(--glass); border:1px solid var(--glass-border); border-radius:14px; padding:18px 20px; display:flex; align-items:center; gap:14px; text-decoration:none; color:#e2e8f0; transition:all 0.25s; backdrop-filter:blur(10px); }
        .quick-link:hover { border-color:rgba(0, 255, 157, 0.4); color:var(--primary); transform:translateY(-2px); box-shadow:0 8px 20px rgba(0,0,0,0.2); }
        .quick-link .ql-icon { width:44px; height:44px; border-radius:12px; display:flex; align-items:center; justify-content:center; font-size:18px; flex-shrink:0; }
        .quick-link strong { display:block; font-weight:700; font-size:0.88rem; }
        .quick-link span    { font-size:0.75rem; color:var(--text-muted); }

        /* Org about panel */
        .glass-panel { background:var(--glass); border:1px solid var(--glass-border); border-radius:16px; backdrop-filter:blur(15px); overflow:hidden; }
        .glass-header { padding:16px 22px; border-bottom:1px solid var(--glass-border); font-weight:700; color:var(--primary); font-size:0.95rem; }
        .glass-body { padding:22px; }

        /* Recent apps */
        .app-row { padding:13px 22px; border-bottom:1px solid var(--glass-border); display:flex; align-items:center; justify-content:space-between; transition:background 0.2s; }
        .app-row:last-child { border-bottom:none; }
        .app-row:hover { background:rgba(255,255,255,0.03); }
        .app-row .s-name  { font-weight:700; font-size:0.88rem; color:#fff; }
        .app-row .s-meta  { font-size:0.75rem; color:var(--text-muted); margin-top:2px; }
        .badge-pending { background:rgba(0, 255, 157, 0.15); color:var(--primary); border:1px solid rgba(0, 255, 157, 0.3); font-size:0.7rem; padding:4px 10px; border-radius:20px; font-weight:700; }

        .empty-state { padding:30px; text-align:center; color:var(--text-muted); }
        .empty-state i { font-size:2rem; margin-bottom:10px; opacity:0.4; display:block; }
        .empty-state p { font-size:0.85rem; margin:0; }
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
        <div class="a-name"><?php echo htmlspecialchars($subadmin['first_name'].' '.$subadmin['last_name']); ?></div>
        <div class="a-role">Organization Admin</div>
        <div class="a-org"><i class="fas fa-building" style="margin-right:4px;"></i><?php echo htmlspecialchars($subadmin['org_name']); ?></div>
    </div>
    <nav>
        <a href="subadmin_dashboard.php" class="active"><i class="fas fa-home"></i> Dashboard</a>
        <a href="subadmin_students.php"><i class="fas fa-users"></i> Member Approvals</a>
        <a href="subadmin_events.php"><i class="fas fa-calendar-alt"></i> Manage Events</a>
        <a href="subadmin_announcements.php"><i class="fas fa-bullhorn"></i> Announcements</a>
    </nav>
    <div class="sidebar-footer">
        <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
</div>

<div class="main-content">
    <div class="top-header">
        <div>
            <h4><i class="fas fa-building" style="margin-right:8px;"></i><?php echo htmlspecialchars($subadmin['org_name']); ?></h4>
            <small>Welcome back, <?php echo htmlspecialchars($subadmin['first_name']); ?>!</small>
        </div>
        <span class="top-badge"><i class="fas fa-shield-alt" style="margin-right:6px;"></i>Sub Admin</span>
    </div>

    <!-- Stats -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="stat-icon" style="background:rgba(74,222,128,0.12); color:#4ade80;"><i class="fas fa-users"></i></div>
                <div><h3><?php echo $stat_members; ?></h3><p>Active Members</p></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="stat-icon" style="background:rgba(251,191,36,0.12); color:#fbbf24;"><i class="fas fa-hourglass-half"></i></div>
                <div><h3><?php echo $stat_pending; ?></h3><p>Pending Apps</p></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="stat-icon" style="background:rgba(59,130,246,0.12); color:#60a5fa;"><i class="fas fa-calendar-check"></i></div>
                <div><h3><?php echo $stat_events; ?></h3><p>Upcoming Events</p></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card">
                <div class="stat-icon" style="background:rgba(167,139,250,0.12); color:#a78bfa;"><i class="fas fa-bullhorn"></i></div>
                <div><h3><?php echo $stat_ann; ?></h3><p>Announcements</p></div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- LEFT: Org info + Quick links -->
        <div class="col-lg-5">
            <div class="glass-panel mb-4">
                <div class="glass-header"><i class="fas fa-info-circle" style="margin-right:8px;"></i>About Your Organization</div>
                <div class="glass-body">
                    <p style="color:rgba(255,255,255,0.75); line-height:1.7; font-size:0.88rem; margin:0;"><?php echo nl2br(htmlspecialchars($subadmin['description'])); ?></p>
                </div>
            </div>

            <div class="glass-panel">
                <div class="glass-header"><i class="fas fa-bolt" style="margin-right:8px;"></i>Quick Actions</div>
                <div class="glass-body" style="display:flex; flex-direction:column; gap:10px;">
                    <a href="subadmin_students.php" class="quick-link">
                        <div class="ql-icon" style="background:rgba(74,222,128,0.12); color:#4ade80;"><i class="fas fa-user-check"></i></div>
                        <div><strong>Review Applications</strong><span><?php echo $stat_pending; ?> pending approvals</span></div>
                        <i class="fas fa-chevron-right" style="margin-left:auto; color:var(--text-muted); font-size:0.8rem;"></i>
                    </a>
                    <a href="subadmin_events.php" class="quick-link">
                        <div class="ql-icon" style="background:rgba(59,130,246,0.12); color:#60a5fa;"><i class="fas fa-calendar-plus"></i></div>
                        <div><strong>Add New Event</strong><span>Schedule an event for members</span></div>
                        <i class="fas fa-chevron-right" style="margin-left:auto; color:var(--text-muted); font-size:0.8rem;"></i>
                    </a>
                    <a href="subadmin_announcements.php" class="quick-link">
                        <div class="ql-icon" style="background:rgba(167,139,250,0.12); color:#a78bfa;"><i class="fas fa-bullhorn"></i></div>
                        <div><strong>Post Announcement</strong><span>Notify your organization members</span></div>
                        <i class="fas fa-chevron-right" style="margin-left:auto; color:var(--text-muted); font-size:0.8rem;"></i>
                    </a>
                </div>
            </div>
        </div>

        <!-- RIGHT: Recent pending applications -->
        <div class="col-lg-7">
            <div class="glass-panel">
                <div class="glass-header" style="display:flex; justify-content:space-between; align-items:center;">
                    <span><i class="fas fa-user-clock" style="margin-right:8px;"></i>Pending Applications</span>
                    <a href="subadmin_students.php" style="font-size:0.78rem; color:var(--text-muted); text-decoration:none; font-weight:500;">View all <i class="fas fa-arrow-right"></i></a>
                </div>
                <?php
                $pending_query = $conn->query("
                    SELECT s.first_name, s.last_name, s.course, s.year_level, a.applied_at, a.id as app_id
                    FROM applications a
                    JOIN students s ON a.student_id = s.id
                    WHERE a.org_id = $org_id AND a.status = 'Pending'
                    ORDER BY a.applied_at DESC LIMIT 6
                ");
                if ($pending_query->num_rows > 0) {
                    while ($row = $pending_query->fetch_assoc()) {
                        echo "<div class='app-row'>";
                        echo "<div>";
                        echo "<div class='s-name'>".htmlspecialchars($row['first_name'].' '.$row['last_name'])."</div>";
                        echo "<div class='s-meta'>".htmlspecialchars($row['course'])." &bull; Year ".$row['year_level']." &bull; Applied ".date('M d', strtotime($row['applied_at']))."</div>";
                        echo "</div>";
                        echo "<div style='display:flex; gap:8px;'>";
                        echo "<a href='subadmin_students.php?action=approve&app_id={$row['app_id']}' class='btn' style='background:rgba(74,222,128,0.15); border:1px solid rgba(74,222,128,0.3); color:#4ade80; border-radius:8px; padding:5px 14px; font-size:0.78rem; font-weight:700;' onclick='return confirm(\"Approve this application?\")'><i class='fas fa-check'></i></a>";
                        echo "<a href='subadmin_students.php?action=reject&app_id={$row['app_id']}' class='btn' style='background:rgba(248,113,113,0.15); border:1px solid rgba(248,113,113,0.3); color:#f87171; border-radius:8px; padding:5px 14px; font-size:0.78rem; font-weight:700;' onclick='return confirm(\"Reject this application?\")'><i class='fas fa-times'></i></a>";
                        echo "</div></div>";
                    }
                } else {
                    echo "<div class='empty-state'><i class='fas fa-check-double'></i><p>No pending applications. All caught up! 🎉</p></div>";
                }
                ?>
            </div>
        </div>
    </div>
    <footer style="margin-top: 50px; padding: 20px 0; border-top: 1px solid var(--glass-border); text-align: center; color: var(--text-muted); font-size: 0.8rem;">
        <p>&copy; 2026 Agusan Del Sur State University - Admin Portal</p>
        <div style="display: flex; justify-content: center; gap: 20px; margin-top: 10px;">
            <a href="#" style="color: #ffc107; text-decoration: none;">Admin Guidelines</a>
            <a href="#" style="color: #ffc107; text-decoration: none;">Export Logs</a>
            <a href="#" style="color: #ffc107; text-decoration: none;">System Support</a>
        </div>
    </footer>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
