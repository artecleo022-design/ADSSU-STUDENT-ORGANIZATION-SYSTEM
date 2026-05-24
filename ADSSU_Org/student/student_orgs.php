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

$msg = '';
if (isset($_POST['apply_org_id'])) {
    $apply_org_id = (int)$_POST['apply_org_id'];
    $check = $conn->query("SELECT id FROM applications WHERE student_id = $student_id AND org_id = $apply_org_id");
    if ($check->num_rows > 0) {
        $msg = "<div class='msg-alert msg-warning'><i class='fas fa-exclamation-triangle'></i> Already applied! Check your applications tab.</div>";
    } else {
        $reason = isset($_POST['reason']) ? $conn->real_escape_string($_POST['reason']) : '';
        $conn->query("INSERT INTO applications (student_id, org_id, status, reason) VALUES ($student_id, $apply_org_id, 'Pending', '$reason')");
        logActivity($conn, $user_id, 'Application', "Applied to Org ID: $apply_org_id");
        $msg = "<div class='msg-alert msg-success'><i class='fas fa-check-circle'></i> Application sent! Good luck!</div>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Organizations | ADSSU</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #00ff9d;
            --primary-green: #00ff9d;
            --accent: #097b53;
            --bg-dark: #05160f;
            --glass: rgba(255, 255, 255, 0.05);
            --glass-border: rgba(255, 255, 255, 0.08);
            --text: #f1f5f9;
            --text-muted: rgba(255, 255, 255, 0.45);
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: radial-gradient(circle at top right, rgba(0, 255, 157, 0.05), transparent),
                        radial-gradient(circle at bottom left, rgba(0, 255, 157, 0.05), transparent),
                        var(--bg-dark);
            background-attachment: fixed;
            color: var(--text);
            min-height: 100vh;
        }

        .decorative-art {
            position: fixed;
            top: -100px;
            right: -100px;
            width: 600px;
            opacity: 0.1;
            z-index: -1;
            pointer-events: none;
            filter: hue-rotate(140deg);
        }

        /* ── Sidebar ── */
        .sidebar {
            width: 280px;
            background: rgba(5, 22, 15, 0.85);
            position: fixed;
            height: 100vh;
            z-index: 100;
            backdrop-filter: blur(40px);
            border-right: 1px solid var(--glass-border);
            display: flex;
            flex-direction: column;
        }

        .sidebar-brand { padding: 30px 20px; text-align: center; }
        .sidebar-brand img { width: 56px; height: 56px; border-radius: 50%; border: 2px solid var(--primary); margin-bottom: 12px; box-shadow: 0 0 15px rgba(0, 255, 157, 0.3); }
        .sidebar-brand .brand-name { font-weight: 800; font-size: 1.2rem; color: #fff; letter-spacing: 4px; text-transform: uppercase; }
        .sidebar-brand .brand-sub { font-size: 0.75rem; color: var(--primary); font-weight: 700; letter-spacing: 2px; text-transform: uppercase; }

        .sidebar nav { flex: 1; padding: 15px 10px; }
        .sidebar a {
            display: flex; align-items: center; gap: 15px; color: var(--text-muted); padding: 14px 20px;
            text-decoration: none; font-size: 0.9rem; font-weight: 500; border-radius: 12px; transition: 0.3s; margin-bottom: 5px;
        }
        .sidebar a:hover, .sidebar a.active { background: rgba(9, 123, 83, 0.2); color: var(--primary); }
        .sidebar a i { font-size: 1.1rem; width: 20px; text-align: center; }

        .main-content { margin-left: 280px; padding: 50px; position: relative; z-index: 1; }

        /* ── Page Header ── */
        .header-section { margin-bottom: 50px; }
        .header-section h2 { font-weight: 800; font-size: 2.2rem; margin: 0; color: #fff; }
        .header-section p { color: var(--text-muted); margin-top: 8px; font-size: 1rem; }

        .search-container { position: relative; width: 100%; max-width: 450px; }
        .search-box {
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid var(--glass-border);
            border-radius: 20px;
            padding: 15px 25px 15px 50px;
            color: #fff;
            width: 100%;
            backdrop-filter: blur(10px);
            transition: 0.3s;
        }
        .search-box:focus { outline: none; border-color: var(--primary); box-shadow: 0 0 20px rgba(0, 255, 157, 0.1); }
        .search-icon { position: absolute; left: 20px; top: 50%; transform: translateY(-50%); color: var(--text-muted); }

        /* ── Org Cards ── */
        .org-card {
            background: linear-gradient(145deg, rgba(255, 255, 255, 0.05), rgba(255, 255, 255, 0.01));
            border: 1px solid var(--glass-border);
            border-radius: 30px;
            padding: 35px;
            height: 100%;
            display: flex;
            flex-direction: column;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            backdrop-filter: blur(10px);
            position: relative;
            overflow: hidden;
        }
        .org-card:hover { transform: translateY(-12px); border-color: var(--primary); box-shadow: 0 20px 40px rgba(0, 0, 0, 0.4); }

        .important-tag {
            position: absolute;
            top: 20px;
            right: -35px;
            background: var(--primary);
            color: #05160f;
            padding: 5px 40px;
            font-size: 0.65rem;
            font-weight: 800;
            text-transform: uppercase;
            transform: rotate(45deg);
            letter-spacing: 1px;
            box-shadow: 0 0 15px rgba(0, 255, 157, 0.3);
        }

        .org-icon-box {
            width: 75px; height: 75px; border-radius: 22px;
            background: rgba(9, 123, 83, 0.15);
            display: flex; align-items: center; justify-content: center;
            font-size: 32px; color: var(--primary); margin-bottom: 25px;
            box-shadow: inset 0 0 15px rgba(0, 255, 157, 0.1);
        }

        .org-card h5 { font-weight: 800; font-size: 1.3rem; margin-bottom: 15px; color: #fff; }
        .org-card p { font-size: 0.9rem; color: var(--text-muted); line-height: 1.7; margin-bottom: 30px; flex: 1; }

        .btn-apply-green {
            background: linear-gradient(135deg, var(--primary), #0d9b67);
            color: #fff;
            border: none;
            border-radius: 18px;
            padding: 14px;
            font-weight: 800;
            width: 100%;
            transition: 0.3s;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-size: 0.85rem;
            cursor: pointer;
        }
        .btn-apply-green:hover { transform: scale(1.03); box-shadow: 0 10px 25px rgba(9, 123, 83, 0.4); }

        .status-container {
            width: 100%; padding: 14px; border-radius: 18px; 
            background: rgba(255, 255, 255, 0.05); border: 1px solid var(--glass-border);
            text-align: center;
        }
        .status-text { font-weight: 800; font-size: 0.8rem; text-transform: uppercase; letter-spacing: 1px; display: block; margin-bottom: 4px; }
        .status-date { font-size: 0.65rem; color: var(--text-muted); font-weight: 600; }
        
        .status-Approved .status-text { color: var(--primary); }
        .status-Pending .status-text { color: #fbbf24; }

        /* ── Modern Modal ── */
        .modal-content { background: #081a14; border: 1px solid var(--glass-border); border-radius: 35px; color: #fff; overflow: hidden; }
        .modal-header { border-bottom: 1px solid var(--glass-border); padding: 30px 40px; }
        .modal-body { padding: 40px; }
        .form-label-custom { font-weight: 700; font-size: 0.75rem; color: var(--light-green); text-transform: uppercase; letter-spacing: 1.5px; margin-bottom: 12px; display: block; }
        .modal-textarea {
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid var(--glass-border);
            border-radius: 20px;
            color: #fff; padding: 20px; width: 100%; transition: 0.3s;
        }
        .modal-textarea:focus { outline: none; border-color: var(--light-green); background: rgba(255, 255, 255, 0.05); }

        .msg-alert { border-radius: 20px; padding: 18px 25px; margin-bottom: 40px; font-weight: 700; display: flex; align-items: center; gap: 15px; border: 1px solid transparent; }
        .msg-success { background: rgba(0, 255, 157, 0.1); color: var(--light-green); border-color: rgba(0, 255, 157, 0.2); }
        .msg-warning { background: rgba(251, 191, 36, 0.1); color: #fbbf24; border-color: rgba(251, 191, 36, 0.2); }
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
    <nav>
        <a href="student_dashboard.php"><i class="fas fa-house"></i> Dashboard</a>
        <a href="student_orgs.php" class="active"><i class="fas fa-users"></i> Organizations</a>
        <a href="student_applications.php"><i class="fas fa-file-lines"></i> My Applications</a>
        <a href="student_events.php"><i class="fas fa-calendar-days"></i> Events</a>
    </nav>
    <div style="padding: 20px; border-top: 1px solid var(--glass-border);">
        <a href="logout.php" style="color: #ff6b6b; text-decoration: none; font-weight: 700; font-size: 0.9rem;"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
    </div>
</div>

<div class="main-content">
    <div class="row align-items-end mb-5">
        <div class="col-lg-7">
            <div class="header-section">
                <h2>Explore Organizations</h2>
                <p>Find your tribe and make your mark at ADSSU.</p>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="search-container mb-5">
                <i class="fas fa-search search-icon"></i>
                <input type="text" class="search-box" id="orgSearch" placeholder="Search for a community..." oninput="filterOrgs()">
            </div>
        </div>
    </div>

    <?php echo $msg; ?>

    <div class="row g-4" id="orgGrid">
        <?php
        $orgs = $conn->query("SELECT * FROM organizations ORDER BY org_name ASC");
        while ($org = $orgs->fetch_assoc()) {
            $oid = $org['id'];
            $sq = $conn->query("SELECT status, applied_at FROM applications WHERE student_id = $student_id AND org_id = $oid");
            $sr = $sq->fetch_assoc();
            $status = $sr ? $sr['status'] : 'Not Applied';
            $applied_at = $sr ? date('M d, Y', strtotime($sr['applied_at'])) : '';
            ?>
            <div class="col-md-6 col-xl-4 org-grid-item" data-name="<?php echo strtolower(htmlspecialchars($org['org_name'])); ?>">
                <div class="org-card">
                    <div class="important-tag">Important</div>
                    <div class="org-icon-box"><i class="fas fa-shield-heart"></i></div>
                    <h5><?php echo htmlspecialchars($org['org_name']); ?></h5>
                    <p><?php echo htmlspecialchars($org['description']); ?></p>
                    
                    <div class="mt-auto">
                        <?php if ($status === 'Not Applied'): ?>
                            <form method="POST" onsubmit="return confirm('Do you want to join <?php echo htmlspecialchars($org['org_name']); ?>?')">
                                <input type="hidden" name="apply_org_id" value="<?php echo $oid; ?>">
                                <input type="hidden" name="reason" value="Simplified Application">
                                <button type="submit" class="btn-apply-green">
                                    Join Organization
                                </button>
                            </form>
                        <?php else: ?>
                            <div class="status-container status-<?php echo $status; ?>">
                                <span class="status-text">
                                    <i class="fas <?php echo $status==='Approved'?'fa-circle-check':($status==='Pending'?'fa-clock-rotate-left':'fa-circle-xmark'); ?> me-2"></i>
                                    <?php echo $status; ?>
                                </span>
                                <span class="status-date">Applied on <?php echo $applied_at; ?></span>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php } ?>
    </div>
</div>

<footer style="margin-left: 280px; padding: 40px; text-align: center; color: var(--text-muted); font-size: 0.85rem; border-top: 1px solid var(--glass-border);">
    <div class="mb-3">
        <img src="../adssu.png" style="width: 30px; opacity: 0.5; filter: grayscale(1);" alt="">
    </div>
    <p>&copy; 2026 Agusan Del Sur State University. All Rights Reserved.</p>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function filterOrgs() {
        const q = document.getElementById('orgSearch').value.toLowerCase();
        document.querySelectorAll('.org-grid-item').forEach(el => {
            el.style.display = el.dataset.name.includes(q) ? '' : 'none';
        });
    }
</script>
</body>
</html>
