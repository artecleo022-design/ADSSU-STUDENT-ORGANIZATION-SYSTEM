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
if (isset($_POST['post_ann'])) {
    $content = $conn->real_escape_string($_POST['content']);
    $conn->query("INSERT INTO announcements (org_id, content) VALUES ($org_id, '$content')");
    logActivity($conn, $user_id, 'Announcement', "Posted a new announcement");
    $msg = "<div class='msg-alert msg-success'><i class='fas fa-check-circle'></i> Announcement posted!</div>";
}

if (isset($_GET['delete'])) {
    $ann_id = (int)$_GET['delete'];
    $conn->query("DELETE FROM announcements WHERE id = $ann_id AND org_id = $org_id");
    $msg = "<div class='msg-alert msg-success'><i class='fas fa-trash-alt'></i> Announcement deleted.</div>";
}

$announcements = $conn->query("SELECT * FROM announcements WHERE org_id = $org_id ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Announcements | ADSSU</title>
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
        .admin-info-card .a-role { font-size:0.7rem; color:var(--primary); font-weight:700; letter-spacing:1px; }
        .admin-info-card .a-org  { font-size:0.75rem; color:var(--primary); margin-top:4px; font-weight:500; }
        .sidebar nav { flex:1; padding:8px 0; }
        .sidebar a { display:flex; align-items:center; gap:12px; color:rgba(255,255,255,0.6); padding:13px 22px; text-decoration:none; font-size:0.88rem; font-weight:500; transition:all 0.25s; border-left:3px solid transparent; }
        .sidebar a i { width:18px; text-align:center; }
        .sidebar a:hover, .sidebar a.active { background:rgba(0, 255, 157, 0.1); color:var(--primary); border-left-color:var(--primary); }
        .sidebar-footer { padding:12px 0; border-top:1px solid var(--glass-border); }
        .sidebar-footer a { color:rgba(255,100,100,0.8)!important; }
        .sidebar-footer a:hover { background:rgba(255,100,100,0.1)!important; color:#ff6b6b!important; border-left-color:#ff6b6b!important; }

        .main-content { margin-left:260px; padding:28px 30px; min-height:100vh; position:relative; z-index:1; }
        .page-header { background:var(--glass); border:1px solid var(--glass-border); border-radius:16px; padding:16px 24px; margin-bottom:28px; backdrop-filter:blur(15px); }
        .page-header h4 { font-size:1.2rem; font-weight:700; color:var(--primary); margin:0; }
        .page-header small { color:var(--text-muted); font-size:0.82rem; }

        .glass-panel { background:var(--glass); border:1px solid var(--glass-border); border-radius:16px; backdrop-filter:blur(15px); padding:24px; }
        .glass-header { font-weight:700; color:var(--primary); font-size:0.95rem; margin-bottom:20px; display:flex; align-items:center; gap:10px; }

        .form-input { background:rgba(255,255,255,0.06); border:1px solid var(--glass-border); border-radius:10px; color:#fff; padding:12px 16px; width:100%; font-size:0.9rem; margin-bottom:15px; }
        .form-input:focus { outline:none; border-color:var(--primary); }

        .btn-post { background:rgba(0, 255, 157, 0.15); border:1px solid rgba(0, 255, 157, 0.4); color:var(--primary); border-radius:10px; padding:12px; width:100%; font-weight:700; transition:all 0.2s; }
        .btn-post:hover { background:rgba(0, 255, 157, 0.25); transform:translateY(-1px); }

        .ann-card { background:rgba(255,255,255,0.03); border:1px solid var(--glass-border); border-radius:12px; padding:18px; margin-bottom:15px; position:relative; transition:background 0.2s; }
        .ann-card:hover { background:rgba(255,255,255,0.05); }
        .ann-card h6 { font-weight:700; color:#fff; margin-bottom:5px; }
        .ann-card .ann-meta { font-size:0.75rem; color:var(--text-muted); margin-bottom:10px; }
        .ann-card p { font-size:0.88rem; color:rgba(255,255,255,0.75); line-height:1.6; margin:0; }

        .btn-del { position:absolute; top:15px; right:15px; color:rgba(255,100,100,0.5); font-size:0.9rem; transition:color 0.2s; }
        .btn-del:hover { color:#ff6b6b; }

        .msg-alert { border-radius:12px; padding:13px 18px; font-weight:500; font-size:0.88rem; margin-bottom:20px; display:flex; align-items:center; gap:10px; }
        .msg-success { background:rgba(74,222,128,0.12); border:1px solid rgba(74,222,128,0.3); color:#4ade80; }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="sidebar-brand">
        <img src="../adssu.png" alt="ADSSU">
        <div class="brand-name">ADSSU</div>
        <div class="brand-sub">SUB ADMIN PANEL</div>
    </div>
    <div class="admin-info-card">
        <div class="avatar"><i class="fas fa-user-tie"></i></div>
        <div class="a-name"><?php echo htmlspecialchars($sa['first_name'].' '.$sa['last_name']); ?></div>
        <div class="a-role">Organization Admin</div>
        <div class="a-org"><i class="fas fa-building" style="margin-right:4px;"></i><?php echo htmlspecialchars($sa['org_name']); ?></div>
    </div>
    <nav>
        <a href="subadmin_dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
        <a href="subadmin_students.php"><i class="fas fa-users"></i> Member Approvals</a>
        <a href="subadmin_events.php"><i class="fas fa-calendar-alt"></i> Manage Events</a>
        <a href="subadmin_announcements.php" class="active"><i class="fas fa-bullhorn"></i> Announcements</a>
    </nav>
    <div class="sidebar-footer">
        <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
</div>

<div class="main-content">
    <div class="page-header">
        <h4>Announcements</h4>
        <small>Post updates for your organization members</small>
    </div>

    <?php echo $msg; ?>

    <div class="row">
        <div class="col-lg-5">
            <div class="glass-panel">
                <div class="glass-header"><i class="fas fa-edit"></i> Create Announcement</div>
                <form method="POST">
                    <textarea name="content" class="form-input" rows="6" placeholder="Write your announcement here..." required></textarea>
                    <button type="submit" name="post_ann" class="btn-post">
                        <i class="fas fa-paper-plane me-2"></i>Post to Feed
                    </button>
                </form>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="glass-panel">
                <div class="glass-header"><i class="fas fa-history"></i> Post History</div>
                <?php if ($announcements->num_rows > 0): ?>
                    <?php while($row = $announcements->fetch_assoc()): ?>
                        <div class="ann-card">
                            <div class="ann-meta">
                                <i class="fas fa-clock me-1"></i> Posted on <?php echo date('M d, Y | h:i A', strtotime($row['created_at'])); ?>
                            </div>
                            <p><?php echo nl2br(htmlspecialchars($row['content'])); ?></p>
                            <a href="?delete=<?php echo $row['id']; ?>" class="btn-del" onclick="return confirm('Delete this announcement?')">
                                <i class="fas fa-trash"></i>
                            </a>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="text-center py-5 td-muted">
                        <i class="fas fa-bullhorn d-block mb-3" style="font-size:3rem; opacity:0.2;"></i>
                        No announcements posted yet.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

</body>
</html>