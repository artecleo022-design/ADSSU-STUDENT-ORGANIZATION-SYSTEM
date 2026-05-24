<?php
session_start();
require '../shared/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Student') {
    header("Location: index.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Get Student Data
$stmt = $conn->prepare("SELECT * FROM students WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$student = $result->fetch_assoc();

if (!$student) {
    // Kapag walang student profile, i-redirect sa login o ipakita ang error
    die("Error: Student profile not found. Please contact the administrator.");
}

$student_id = $student['id'];

function getSafeCount($conn, $sql) {
    $res = $conn->query($sql);
    if ($res && $row = $res->fetch_assoc()) {
        return $row['c'];
    }
    return 0;
}

// Stats
$stat_total_orgs  = getSafeCount($conn, "SELECT COUNT(*) as c FROM organizations");
$stat_my_orgs     = getSafeCount($conn, "SELECT COUNT(*) as c FROM applications WHERE student_id = $student_id AND status = 'Approved'");
$stat_pending     = getSafeCount($conn, "SELECT COUNT(*) as c FROM applications WHERE student_id = $student_id AND status = 'Pending'");
$stat_events      = getSafeCount($conn, "SELECT COUNT(*) as c FROM events e JOIN applications a ON e.org_id = a.org_id WHERE a.student_id = $student_id AND a.status = 'Approved' AND e.event_date >= NOW()");

// Get user email
$user_email_query = $conn->query("SELECT email FROM users WHERE id = $user_id");
$user_email = ($user_email_query && $u = $user_email_query->fetch_assoc()) ? $u['email'] : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard | ADSSU</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #00ff9d;
            --primary-green: #00ff9d;
            --accent: #097b53;
            --bg-dark: #05160f;
            --glass: rgba(255, 255, 255, 0.03);
            --glass-border: rgba(255, 255, 255, 0.08);
            --text: #f1f5f9;
            --text-muted: rgba(255, 255, 255, 0.45);
        }

        * { box-sizing: border-box; }

        body {
            font-family: 'Inter', sans-serif;
            background: radial-gradient(circle at top right, rgba(0, 255, 157, 0.05), transparent),
                        radial-gradient(circle at bottom left, rgba(0, 255, 157, 0.05), transparent),
                        var(--bg-dark);
            background-attachment: fixed;
            overflow-x: hidden;
            color: var(--text);
            min-height: 100vh;
        }

        /* Decorative Art */
        .decorative-art {
            position: fixed;
            bottom: -50px;
            right: -50px;
            width: 500px;
            opacity: 0.1;
            z-index: -1;
            pointer-events: none;
            filter: brightness(1.2);
        }

        /* ── Sidebar ── */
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
            transition: all 0.3s;
        }

        .sidebar-brand {
            padding: 30px 20px;
            border-bottom: 1px solid var(--glass-border);
            text-align: center;
        }

        .sidebar-brand img {
            width: 56px;
            height: 56px;
            border-radius: 50%;
            border: 2px solid var(--primary);
            object-fit: cover;
            margin-bottom: 12px;
            box-shadow: 0 0 15px rgba(0, 255, 157, 0.3);
        }

        .sidebar-brand .brand-name {
            font-weight: 800;
            font-size: 1.2rem;
            color: #fff;
            letter-spacing: 4px;
            text-transform: uppercase;
        }

        .sidebar-brand .brand-sub {
            font-size: 0.75rem;
            color: var(--primary);
            font-weight: 700;
            letter-spacing: 2px;
            text-transform: uppercase;
        }

        .student-id-card {
            margin: 20px 16px;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.05), rgba(255, 255, 255, 0.01));
            border: 1px solid var(--glass-border);
            border-radius: 18px;
            padding: 20px;
            text-align: center;
        }

        .student-id-card .avatar {
            width: 58px;
            height: 58px;
            border-radius: 50%;
            background: rgba(0, 255, 157, 0.1);
            border: 1px solid rgba(0, 255, 157, 0.3);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: var(--primary);
            margin: 0 auto 12px;
        }

        .student-id-card .s-name {
            font-weight: 700;
            font-size: 0.9rem;
            color: #fff;
            margin-bottom: 3px;
        }

        .student-id-card .s-id {
            font-size: 0.7rem;
            color: var(--text-muted);
            letter-spacing: 1px;
        }

        .sidebar nav { flex: 1; padding: 15px 10px; }

        .sidebar a {
            display: flex;
            align-items: center;
            gap: 15px;
            color: var(--text-muted);
            padding: 14px 20px;
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 500;
            transition: all 0.3s;
            border-radius: 12px;
            margin-bottom: 5px;
        }

        .sidebar a i { font-size: 1.1rem; width: 20px; text-align: center; }

        .sidebar a:hover, .sidebar a.active {
            background: rgba(9, 123, 83, 0.2);
            color: var(--primary);
        }

        .sidebar a.active {
            font-weight: 700;
            box-shadow: 0 4px 15px rgba(0, 255, 157, 0.05);
        }

        .sidebar-footer {
            padding: 20px;
            border-top: 1px solid var(--glass-border);
        }

        .sidebar-footer a {
            color: #ff6b6b !important;
            background: rgba(255, 107, 107, 0.05) !important;
        }
        .sidebar-footer a:hover {
            background: rgba(255, 107, 107, 0.15) !important;
        }

        /* ── Main Content ── */
        .main-content {
            margin-left: 280px;
            padding: 40px;
            min-height: 100vh;
            position: relative;
            z-index: 1;
        }

        /* ── Header ── */
        .top-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 40px;
        }

        .top-header h2 { font-size: 1.75rem; font-weight: 800; color: #fff; margin: 0; }
        .top-header p { color: var(--text-muted); margin: 5px 0 0; font-size: 0.95rem; }

        /* ── Stats ── */
        .stat-card {
            background: var(--glass);
            border: 1px solid var(--glass-border);
            border-radius: 20px;
            padding: 25px;
            display: flex;
            align-items: center;
            gap: 20px;
            backdrop-filter: blur(10px);
            transition: all 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            background: rgba(255, 255, 255, 0.06);
            border-color: rgba(0, 255, 157, 0.2);
        }

        .stat-icon {
            width: 56px;
            height: 56px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.2);
        }

        .stat-card h3 { font-size: 2rem; font-weight: 800; margin: 0; color: #fff; }
        .stat-card p { margin: 0; color: var(--text-muted); font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; }

        /* ── Panels ── */
        .glass-panel {
            background: var(--glass);
            border: 1px solid var(--glass-border);
            border-radius: 24px;
            backdrop-filter: blur(20px);
            overflow: hidden;
            margin-bottom: 30px;
        }

        .glass-header {
            padding: 22px 28px;
            border-bottom: 1px solid var(--glass-border);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .glass-header h5 { font-size: 1.1rem; font-weight: 700; color: #fff; margin: 0; }
        .glass-header a { font-size: 0.85rem; color: var(--primary); text-decoration: none; font-weight: 600; }

        .ann-item {
            padding: 25px 28px;
            border-bottom: 1px solid var(--glass-border);
            transition: background 0.3s;
        }
        .ann-item:last-child { border-bottom: none; }
        .ann-item:hover { background: rgba(255, 255, 255, 0.02); }

        .ann-item h6 { font-weight: 700; color: var(--primary); margin-bottom: 8px; font-size: 1rem; }
        .ann-item p { color: rgba(255, 255, 255, 0.7); font-size: 0.9rem; line-height: 1.6; margin-bottom: 15px; }
        .ann-item .ann-meta { display: flex; align-items: center; gap: 15px; font-size: 0.75rem; color: var(--text-muted); }

        .event-item {
            padding: 20px 28px;
            border-bottom: 1px solid var(--glass-border);
            display: flex;
            align-items: center;
            gap: 20px;
            transition: 0.3s;
        }
        .event-item:hover { background: rgba(255, 255, 255, 0.02); }

        .event-date-box {
            background: rgba(0, 255, 157, 0.1);
            border: 1px solid rgba(0, 255, 157, 0.2);
            border-radius: 15px;
            padding: 10px;
            text-align: center;
            min-width: 65px;
        }
        .event-date-box .ev-month { font-size: 0.7rem; font-weight: 800; color: var(--primary); text-transform: uppercase; }
        .event-date-box .ev-day { font-size: 1.5rem; font-weight: 800; color: #fff; line-height: 1; }

        .event-info h6 { font-weight: 700; color: #fff; margin-bottom: 4px; }
        .event-info .ev-org { color: var(--primary-green); font-size: 0.8rem; font-weight: 600; }

        .org-item {
            padding: 18px 28px;
            border-bottom: 1px solid var(--glass-border);
            display: flex;
            align-items: center;
            gap: 15px;
        }
        .org-item:last-child { border-bottom: none; }
        .org-icon {
            width: 44px; height: 44px; border-radius: 12px;
            background: rgba(255,255,255,0.05);
            display: flex; align-items: center; justify-content: center;
            color: var(--primary); font-size: 1.2rem;
        }

        .badge-status {
            font-size: 0.7rem;
            font-weight: 700;
            padding: 5px 12px;
            border-radius: 10px;
            text-transform: uppercase;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .status-Approved { background: rgba(0, 255, 157, 0.1); color: var(--primary-green); }
        .status-Pending { background: rgba(255, 193, 7, 0.1); color: #ffc107; }

        .pulse-dot {
            width: 6px;
            height: 6px;
            background-color: var(--primary);
            border-radius: 50%;
            display: inline-block;
            animation: pulse-green 2s infinite;
        }

        @keyframes pulse-green {
            0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(0, 255, 157, 0.7); }
            70% { transform: scale(1); box-shadow: 0 0 0 6px rgba(0, 255, 157, 0); }
            100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(0, 255, 157, 0); }
        }

        /* Featured Org Card */
        .featured-org-card {
            background: linear-gradient(135deg, rgba(0, 255, 157, 0.15), rgba(0, 255, 157, 0.05));
            border: 1px solid rgba(0, 255, 157, 0.2);
            border-radius: 24px;
            padding: 30px;
            margin-bottom: 40px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 25px;
        }
        .featured-content h4 { font-weight: 800; color: #fff; margin-bottom: 10px; }
        .featured-content p { color: var(--text-muted); font-size: 0.95rem; margin-bottom: 20px; }
        .btn-featured {
            background: var(--primary); color: #05160f; border: none; border-radius: 14px;
            padding: 12px 25px; font-weight: 800; text-transform: uppercase; letter-spacing: 1px;
            font-size: 0.85rem; text-decoration: none; display: inline-block;
        }

        .empty-state { padding: 40px; text-align: center; color: var(--text-muted); }
        .empty-state i { font-size: 2.5rem; margin-bottom: 15px; opacity: 0.3; display: block; }
    </style>
</head>
<body>

<img src="../art.png" class="decorative-art" alt="">

<div class="sidebar">
    <div class="sidebar-brand">
        <img src="../adssu.png" alt="ADSSU">
        <div class="brand-name">ADSSU</div>
        <div class="brand-sub">Student Portal</div>
    </div>

    <div class="student-id-card">
        <div class="avatar"><i class="fas fa-user-graduate"></i></div>
        <div class="s-name"><?php echo htmlspecialchars($student['first_name'].' '.$student['last_name']); ?></div>
        <div class="s-id"><?php echo htmlspecialchars($student['student_id_number']); ?></div>
    </div>

    <nav>
        <a href="student_dashboard.php" class="active"><i class="fas fa-house"></i> Dashboard</a>
        <a href="student_orgs.php"><i class="fas fa-users"></i> Organizations</a>
        <a href="student_applications.php"><i class="fas fa-file-lines"></i> My Applications</a>
        <a href="student_events.php"><i class="fas fa-calendar-days"></i> Events</a>
    </nav>

    <div class="sidebar-footer">
        <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
</div>

<div class="main-content">
    <div class="top-header">
        <div>
            <h2>Welcome, <?php echo htmlspecialchars($student['first_name']); ?>!</h2>
            <p>Ready to join more important organizations?</p>
        </div>
        <div class="d-none d-md-block">
            <span class="badge-status status-Approved"><span class="pulse-dot"></span> Online</span>
        </div>
    </div>

    <div class="featured-org-card">
        <div class="featured-content">
            <h4><i class="fas fa-crown text-warning me-2"></i> Join Important Communities</h4>
            <p>Our organizations are the heart of campus life. Discover your next big opportunity and start your legacy at ADSSU today.</p>
            <div class="d-flex gap-3">
                <a href="student_orgs.php" class="btn-featured">Explore All Orgs</a>
                <a href="student_applications.php" class="btn btn-outline-light border-0 fw-bold small" style="border-radius:14px; padding:12px 20px; background:rgba(255,255,255,0.05);">My Applications <i class="fas fa-arrow-right ms-2"></i></a>
            </div>
        </div>
        <div class="d-none d-lg-block">
            <i class="fas fa-shield-heart" style="font-size: 6rem; color: var(--primary); opacity: 0.25;"></i>
        </div>
    </div>

    <div class="row g-4 mb-5">
        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-icon" style="background: rgba(0, 255, 157, 0.1); color: var(--primary);"><i class="fas fa-building-columns"></i></div>
                <div><h3><?php echo $stat_total_orgs; ?></h3><p>Total Orgs</p></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-icon" style="background: rgba(0, 255, 157, 0.1); color: var(--primary-green);"><i class="fas fa-check-double"></i></div>
                <div><h3><?php echo $stat_my_orgs; ?></h3><p>Joined</p></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-icon" style="background: rgba(255, 193, 7, 0.1); color: #ffc107;"><i class="fas fa-hourglass-half"></i></div>
                <div><h3><?php echo $stat_pending; ?></h3><p>Pending</p></div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-icon" style="background: rgba(167, 139, 250, 0.1); color: #a78bfa;"><i class="fas fa-calendar-check"></i></div>
                <div><h3><?php echo $stat_events; ?></h3><p>Events</p></div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="glass-panel">
                <div class="glass-header">
                    <h5><i class="fas fa-bullhorn me-2 text-primary"></i> Announcements</h5>
                </div>
                <?php
                $ann_query = $conn->query("
                    SELECT a.*, o.org_name 
                    FROM announcements a 
                    LEFT JOIN organizations o ON a.org_id = o.id 
                    WHERE a.org_id IS NULL
                       OR a.org_id IN (SELECT org_id FROM applications WHERE student_id = $student_id AND status = 'Approved')
                    ORDER BY a.created_at DESC LIMIT 3
                ");
                if ($ann_query->num_rows > 0) {
                    while ($ann = $ann_query->fetch_assoc()) {
                        $org_label = $ann['org_id'] ? htmlspecialchars($ann['org_name']) : 'University Wide';
                        echo "<div class='ann-item'>";
                        echo "<h6>".htmlspecialchars($ann['title'])."</h6>";
                        echo "<p>".nl2br(htmlspecialchars(substr($ann['content'], 0, 180))).(strlen($ann['content']) > 180 ? '...' : '')."</p>";
                        echo "<div class='ann-meta'><span><i class='fas fa-university me-1'></i> {$org_label}</span><span><i class='fas fa-clock me-1'></i> ".date('M d, Y', strtotime($ann['created_at']))."</span></div>";
                        echo "</div>";
                    }
                } else {
                    echo "<div class='empty-state'><i class='fas fa-comment-slash'></i><p>No announcements yet.</p></div>";
                }
                ?>
            </div>

            <div class="glass-panel">
                <div class="glass-header">
                    <h5><i class="fas fa-calendar-day me-2 text-primary"></i> Upcoming Events</h5>
                    <a href="student_events.php">View All</a>
                </div>
                <?php
                $ev_query = $conn->query("
                    SELECT e.*, o.org_name 
                    FROM events e
                    JOIN organizations o ON e.org_id = o.id
                    JOIN applications a ON o.id = a.org_id
                    WHERE a.student_id = $student_id AND a.status = 'Approved' AND e.event_date >= NOW()
                    ORDER BY e.event_date ASC LIMIT 3
                ");
                if ($ev_query->num_rows > 0) {
                    while ($ev = $ev_query->fetch_assoc()) {
                        echo "<div class='event-item'>";
                        echo "<div class='event-date-box'><div class='ev-month'>".date('M', strtotime($ev['event_date']))."</div><div class='ev-day'>".date('d', strtotime($ev['event_date']))."</div></div>";
                        echo "<div class='event-info'><h6>".htmlspecialchars($ev['title'])."</h6><div class='ev-org'>".htmlspecialchars($ev['org_name'])."</div></div>";
                        echo "</div>";
                    }
                } else {
                    echo "<div class='empty-state'><i class='fas fa-calendar-check'></i><p>No upcoming events.</p></div>";
                }
                ?>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="glass-panel">
                <div class="glass-header">
                    <h5>My Organizations</h5>
                </div>
                <?php
                $orgs_query = $conn->query("
                    SELECT o.org_name, o.description
                    FROM applications a
                    JOIN organizations o ON a.org_id = o.id
                    WHERE a.student_id = $student_id AND a.status = 'Approved'
                    LIMIT 5
                ");
                if ($orgs_query->num_rows > 0) {
                    while ($org = $orgs_query->fetch_assoc()) {
                        echo "<div class='org-item'><div class='org-icon'><i class='fas fa-shield-heart'></i></div><div><div class='fw-bold' style='font-size:0.9rem;'>".htmlspecialchars($org['org_name'])."</div><div class='text-muted small'>Active Member</div></div></div>";
                    }
                } else {
                    echo "<div class='empty-state'><p>No organizations joined yet.</p><a href='student_orgs.php' class='btn btn-sm btn-outline-primary mt-2'>Explore</a></div>";
                }
                ?>
            </div>
            
            <div class="glass-panel">
                <div class="glass-header">
                    <h5>Recent Applications</h5>
                </div>
                <?php
                $app_query = $conn->query("
                    SELECT a.status, o.org_name, a.applied_at
                    FROM applications a
                    JOIN organizations o ON a.org_id = o.id
                    WHERE a.student_id = $student_id
                    ORDER BY a.applied_at DESC LIMIT 4
                ");
                if ($app_query->num_rows > 0) {
                    while ($app = $app_query->fetch_assoc()) {
                        $app_date = date('M d', strtotime($app['applied_at']));
                        echo "<div class='p-3 border-bottom border-white-5 d-flex justify-content-between align-items-center' style='border-color: var(--glass-border) !important;'><div class='fw-bold small'>".htmlspecialchars($app['org_name'])."<br><span class='text-muted' style='font-size:0.65rem;'>Applied {$app_date}</span></div><span class='badge-status status-".$app['status']."'>".$app['status']."</span></div>";
                    }
                } else {
                    echo "<div class='empty-state small'>No applications yet.</div>";
                }
                ?>
            </div>
        </div>
    </div>
    <footer style="margin-top: 50px; padding: 20px 0; border-top: 1px solid var(--glass-border); text-align: center; color: var(--text-muted); font-size: 0.8rem;">
        <p>&copy; 2026 Agusan Del Sur State University - Organization Management System</p>
    </footer>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
