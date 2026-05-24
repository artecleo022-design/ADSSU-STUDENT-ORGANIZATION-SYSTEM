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
if (isset($_POST['add_event'])) {
    $title = $conn->real_escape_string($_POST['title']);
    $desc  = $conn->real_escape_string($_POST['description']);
    $date  = $_POST['event_date'];
    $loc   = $conn->real_escape_string($_POST['location']);

    $conn->query("INSERT INTO events (org_id, title, description, event_date, location) VALUES ($org_id, '$title', '$desc', '$date', '$loc')");
    logActivity($conn, $user_id, 'Event Created', "Created event: $title");
    $msg = "<div class='msg-alert msg-success'><i class='fas fa-check-circle'></i> Event created successfully!</div>";
}

if (isset($_GET['delete'])) {
    $ev_id = (int)$_GET['delete'];
    $conn->query("DELETE FROM events WHERE id = $ev_id AND org_id = $org_id");
    $msg = "<div class='msg-alert msg-danger'><i class='fas fa-trash-alt'></i> Event deleted.</div>";
}

$events = $conn->query("SELECT * FROM events WHERE org_id = $org_id ORDER BY event_date DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Events Management | ADSSU</title>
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
        .page-header { background:var(--glass); border:1px solid var(--glass-border); border-radius:16px; padding:16px 24px; display:flex; justify-content:space-between; align-items:center; margin-bottom:28px; backdrop-filter:blur(15px); }
        .page-header h4 { font-size:1.2rem; font-weight:700; color:var(--primary); margin:0; }
        .page-header small { color:var(--text-muted); font-size:0.82rem; }

        .btn-new { background:rgba(0, 255, 157, 0.15); border:1px solid rgba(0, 255, 157, 0.4); color:var(--primary); border-radius:10px; padding:8px 20px; font-weight:700; font-size:0.88rem; transition:all 0.2s; }
        .btn-new:hover { background:rgba(0, 255, 157, 0.25); transform:translateY(-1px); }

        .glass-panel { background:var(--glass); border:1px solid var(--glass-border); border-radius:16px; backdrop-filter:blur(15px); overflow:hidden; }
        .glass-table { width:100%; border-collapse:collapse; }
        .glass-table thead tr { border-bottom:1px solid var(--glass-border); }
        .glass-table th { padding:14px 18px; font-size:0.75rem; text-transform:uppercase; letter-spacing:0.8px; color:var(--text-muted); font-weight:600; text-align:left; }
        .glass-table tbody tr { border-bottom:1px solid var(--glass-border); transition:background 0.2s; }
        .glass-table tbody tr:last-child { border-bottom:none; }
        .glass-table tbody tr:hover { background:rgba(255,255,255,0.03); }
        .glass-table td { padding:14px 18px; font-size:0.88rem; vertical-align:middle; }
        .td-title { font-weight:700; color:#fff; }
        .td-muted { color:var(--text-muted); font-size:0.8rem; }

        /* Modal */
        .modal-content { background:#05160f; border:1px solid var(--glass-border); border-radius:16px; color:#e2e8f0; }
        .modal-header  { border-bottom:1px solid var(--glass-border); }
        .modal-header .btn-close { filter:invert(1) opacity(0.6); }
        .modal-footer  { border-top:1px solid var(--glass-border); }
        .modal-input { background:rgba(255,255,255,0.06); border:1px solid var(--glass-border); border-radius:10px; color:#fff; padding:10px 14px; width:100%; font-size:0.88rem; }
        .modal-input:focus { outline:none; border-color:var(--primary); }

        .msg-alert { border-radius:12px; padding:13px 18px; font-weight:500; font-size:0.88rem; margin-bottom:20px; display:flex; align-items:center; gap:10px; }
        .msg-success { background:rgba(74,222,128,0.12); border:1px solid rgba(74,222,128,0.3); color:#4ade80; }
        .msg-danger  { background:rgba(248,113,113,0.12); border:1px solid rgba(248,113,113,0.3); color:#f87171; }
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
        <a href="subadmin_students.php"><i class="fas fa-users"></i> Member Approvals</a>
        <a href="subadmin_events.php" class="active"><i class="fas fa-calendar-star"></i> Events</a>
        <a href="subadmin_announcements.php"><i class="fas fa-bullhorn"></i> Announcements</a>
    </nav>
    <div class="sidebar-footer">
        <a href="logout.php"><i class="fas fa-power-off"></i> Logout</a>
    </div>
</div>

<div class="main-content">
    <div class="page-header">
        <div>
            <h4>Event Management</h4>
            <small>Create and manage organization activities</small>
        </div>
        <button class="btn-new" data-bs-toggle="modal" data-bs-target="#eventModal">
            <i class="fas fa-plus-circle me-2"></i>New Event
        </button>
    </div>

    <?php echo $msg; ?>

    <div class="glass-panel">
        <div class="table-responsive">
            <table class="glass-table">
                <thead>
                    <tr>
                        <th>Event Details</th>
                        <th>Date & Time</th>
                        <th>Location</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($events->num_rows > 0): ?>
                        <?php while($row = $events->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <div class="td-title"><?php echo htmlspecialchars($row['title']); ?></div>
                                    <div class="td-muted"><?php echo htmlspecialchars(substr($row['description'], 0, 60)).'...'; ?></div>
                                </td>
                                <td>
                                    <div class="td-title"><?php echo date('M d, Y', strtotime($row['event_date'])); ?></div>
                                    <div class="td-muted"><?php echo date('h:i A', strtotime($row['event_date'])); ?></div>
                                </td>
                                <td>
                                    <div class="td-title"><i class="fas fa-map-marker-alt me-2" style="color:var(--primary);"></i><?php echo htmlspecialchars($row['location']); ?></div>
                                </td>
                                <td>
                                    <a href="?delete=<?php echo $row['id']; ?>" class="text-danger" onclick="return confirm('Delete this event?')">
                                        <i class="fas fa-trash-alt"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" class="text-center py-5 td-muted">No events created yet.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal -->
<div class="modal fade" id="eventModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Create New Event</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Event Title</label>
                        <input type="text" name="title" class="modal-input" placeholder="e.g. Annual General Meeting" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Description</label>
                        <textarea name="description" class="modal-input" rows="3" placeholder="Tell students about the event..." required></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label small fw-bold">Date & Time</label>
                            <input type="datetime-local" name="event_date" class="modal-input" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label small fw-bold">Location</label>
                            <input type="text" name="location" class="modal-input" placeholder="e.g. University Hall" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_event" class="btn-new" style="border:none;">Publish Event</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>