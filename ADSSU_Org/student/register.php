<?php
require '../shared/config.php';

// Redirect if already logged in
if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'Student') {
    header("Location: student_dashboard.php");
    exit;
}

$error   = '';
$success = '';

// Handle manual registration POST
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] === 'manual_register') {
    $student_id_num  = trim($_POST['student_id']);
    $first_name      = trim($_POST['first_name']);
    $last_name       = trim($_POST['last_name']);
    $course          = trim($_POST['course']);
    $year_level      = (int)$_POST['year_level'];
    $username        = trim($_POST['username']);
    $email           = trim($_POST['email']);
    $password        = $_POST['password'];
    $confirm_password= $_POST['confirm_password'];

    // Validate email domain: allow @adssu.edu.ph OR @gmail.com
    $is_adssu = preg_match('/@adssu\.edu\.ph$/i', $email);
    $is_gmail = preg_match('/@gmail\.com$/i', $email);

    if (!$is_adssu && !$is_gmail) {
        $error = "Only @adssu.edu.ph institutional emails or Gmail accounts are allowed.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match!";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } else {
        // Check duplicates
        $check = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $check->bind_param("ss", $username, $email);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $error = "Username or Email is already registered!";
        } else {
            $check2 = $conn->prepare("SELECT id FROM students WHERE student_id_number = ?");
            $check2->bind_param("s", $student_id_num);
            $check2->execute();
            if ($check2->get_result()->num_rows > 0) {
                $error = "Student ID Number is already registered!";
            } else {
                $hashed_password = password_hash($password, PASSWORD_BCRYPT);
                $role   = 'Student';
                $status = 'Active';

                $conn->begin_transaction();
                try {
                    $stmt1 = $conn->prepare("INSERT INTO users (username, email, password, role, status) VALUES (?, ?, ?, ?, ?)");
                    $stmt1->bind_param("sssss", $username, $email, $hashed_password, $role, $status);
                    $stmt1->execute();
                    
                    // Link the student profile to the newly created user ID
                    $user_id = $conn->insert_id;
                    $stmt1->close();

                    $stmt2 = $conn->prepare("INSERT INTO students (user_id, student_id_number, first_name, last_name, course, year_level) VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt2->bind_param("issssi", $user_id, $student_id_num, $first_name, $last_name, $course, $year_level);
                    $stmt2->execute();
                    $stmt2->close();

                    $conn->commit();

                    // Auto login after registration
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = $user_id;
                    $_SESSION['role']    = $role;
                    logActivity($conn, $user_id, 'Register', 'New student registered.');
                    header("Location: student_dashboard.php");
                    exit;
                } catch (Exception $e) {
                    $conn->rollback();
                    $error = "Registration failed: " . $e->getMessage();
                }
            }
        }
    }
    // If error, show manual form
    $show_manual = true;
} else {
    $show_manual = false;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Registration | ADSSU</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Inter', 'Segoe UI', sans-serif;
            background: url('../campus_bg.png') no-repeat center center fixed;
            background-size: cover;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            position: relative;
        }

        body::before {
            content: '';
            position: absolute;
            inset: 0;
            background: rgba(4, 80, 55, 0.72);
            backdrop-filter: blur(4px);
            z-index: 0;
        }

        .reg-wrapper {
            position: relative;
            z-index: 2;
            width: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 30px 15px;
        }

        /* ── Card ── */
        .reg-card {
            background: #f5f7f5;
            border-radius: 20px;
            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.35);
            overflow: hidden;
            width: 100%;
            max-width: 500px;
            animation: slideUp 0.6s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }

        @keyframes slideUp {
            from { opacity: 0; transform: translateY(30px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        /* ── Header ── */
        .card-header-green {
            background: linear-gradient(160deg, #097b53 0%, #0d9b67 100%);
            padding: 35px 20px 28px;
            text-align: center;
            color: white;
        }

        .logo-circle {
            width: 88px;
            height: 88px;
            border-radius: 50%;
            border: 3px solid rgba(255, 193, 7, 0.8);
            object-fit: cover;
            margin-bottom: 14px;
            background: #fff;
            padding: 3px;
            box-shadow: 0 6px 20px rgba(0,0,0,0.25);
        }

        .card-header-green h2 {
            color: #ffc107;
            font-size: 1.55rem;
            font-weight: 800;
            letter-spacing: 3px;
            margin: 0 0 4px;
        }

        .card-header-green p {
            font-size: 1rem;
            font-weight: 600;
            color: rgba(255,255,255,0.92);
            margin: 0;
        }

        /* ── Body ── */
        .card-body-custom { padding: 28px 30px; background: #f5f7f5; }

        /* Email notice */
        .email-notice {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            border-radius: 10px;
            padding: 12px 16px;
            font-size: 0.83rem;
            font-weight: 500;
            color: #15803d;
            margin-bottom: 22px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .email-notice strong { color: #097b53; }

        /* ── Selection buttons ── */
        .method-btn {
            background: #fff;
            border: 1.5px solid #e5e7eb;
            border-radius: 14px;
            padding: 16px 18px;
            width: 100%;
            display: flex;
            align-items: center;
            gap: 16px;
            margin-bottom: 14px;
            cursor: pointer;
            transition: all 0.25s;
            text-align: left;
        }

        .method-btn:hover {
            border-color: #097b53;
            box-shadow: 0 4px 16px rgba(9,123,83,0.12);
            transform: translateY(-1px);
        }

        .method-icon {
            width: 48px;
            height: 48px;
            background: #f9fafb;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            border: 1px solid #e5e7eb;
        }

        .method-info { flex: 1; }
        .method-info strong { display: block; font-size: 0.95rem; font-weight: 700; color: #111827; }
        .method-info span { font-size: 0.8rem; color: #6b7280; font-weight: 400; }

        .badge-recommended {
            background: #dcfce7;
            color: #15803d;
            border: 1px solid #bbf7d0;
            border-radius: 20px;
            font-size: 0.72rem;
            font-weight: 700;
            padding: 3px 10px;
            white-space: nowrap;
        }

        .method-arrow { color: #9ca3af; font-size: 0.85rem; }

        /* ── Choose label ── */
        .choose-label {
            text-align: center;
            font-size: 0.88rem;
            font-weight: 600;
            color: #6b7280;
            margin-bottom: 18px;
        }

        /* ── Back to login ── */
        .back-link {
            display: block;
            text-align: center;
            color: #097b53;
            font-weight: 600;
            font-size: 0.88rem;
            margin-top: 20px;
            text-decoration: none;
            transition: color 0.2s;
        }
        .back-link:hover { color: #065c3e; text-decoration: underline; }

        /* ── Manual Form ── */
        .form-section { display: none; }
        .form-section.active { display: block; }

        .section-title {
            font-size: 1.05rem;
            font-weight: 700;
            color: #111827;
            margin-bottom: 18px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .btn-back-method {
            background: none;
            border: none;
            color: #097b53;
            font-weight: 600;
            font-size: 0.85rem;
            cursor: pointer;
            padding: 0;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .btn-back-method:hover { color: #065c3e; }

        .form-label-custom {
            display: block;
            font-weight: 600;
            color: #374151;
            margin-bottom: 6px;
            font-size: 0.82rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .form-control-custom {
            width: 100%;
            padding: 11px 14px;
            border: 1.5px solid #d1d5db;
            border-radius: 10px;
            font-size: 0.9rem;
            font-family: 'Inter', sans-serif;
            background: #fff;
            color: #111827;
            transition: border-color 0.25s, box-shadow 0.25s;
            margin-bottom: 14px;
        }
        .form-control-custom::placeholder { color: #9ca3af; }
        .form-control-custom:focus {
            outline: none;
            border-color: #097b53;
            box-shadow: 0 0 0 3px rgba(9,123,83,0.15);
        }

        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        .form-row-3 { display: grid; grid-template-columns: 2fr 1fr; gap: 12px; }

        .input-pw-wrapper { position: relative; }
        .input-pw-wrapper .form-control-custom { margin-bottom: 0; }
        .toggle-pw {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #9ca3af;
            font-size: 0.9rem;
        }
        .toggle-pw:hover { color: #097b53; }

        .btn-register {
            background: linear-gradient(135deg, #097b53, #0b9462);
            color: white;
            border: none;
            border-radius: 10px;
            padding: 14px;
            font-size: 1rem;
            font-weight: 700;
            width: 100%;
            margin-top: 10px;
            cursor: pointer;
            transition: all 0.3s;
            letter-spacing: 0.5px;
        }
        .btn-register:hover {
            background: linear-gradient(135deg, #075f40, #097b53);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(9,123,83,0.35);
        }

        .alert-error {
            background: #fef2f2;
            border: 1px solid #fca5a5;
            color: #dc2626;
            border-radius: 10px;
            padding: 12px 16px;
            font-size: 0.875rem;
            font-weight: 500;
            margin-bottom: 16px;
            display: flex;
            align-items: flex-start;
            gap: 8px;
        }

        .divider {
            display: flex;
            align-items: center;
            margin: 4px 0 14px;
            color: #9ca3af;
            font-size: 0.78rem;
            font-weight: 600;
            letter-spacing: 1px;
        }
        .divider::before, .divider::after { content: ''; flex: 1; border-bottom: 1px solid #e5e7eb; }
        .divider::before { margin-right: 10px; }
        .divider::after  { margin-left: 10px; }

        .footer-text {
            margin-top: 22px;
            color: rgba(255,255,255,0.6);
            font-size: 0.8rem;
        }

        select.form-control-custom { appearance: auto; }
    </style>
</head>
<body>

<div class="reg-wrapper">
    <div class="reg-card">
        <!-- Header -->
        <div class="card-header-green">
            <img src="../adssu.png" alt="ADSSU Logo" class="logo-circle">
            <h2>ADSSU</h2>
            <p>Student Registration</p>
        </div>

        <!-- Body -->
        <div class="card-body-custom">

            <!-- ─── SELECTION VIEW ─── -->
            <div id="selectionView" class="<?php echo $show_manual ? '' : 'form-section active'; echo $show_manual ? '' : ' active'; ?>" style="<?php echo $show_manual ? 'display:none' : 'display:block'; ?>">

                <div class="email-notice">
                    <i class="fas fa-graduation-cap"></i>
                    Only <strong>@adssu.edu.ph</strong> institutional or <strong>Gmail</strong> accounts are allowed
                </div>

                <div class="choose-label">Choose your registration method:</div>

                <!-- Google -->
                <button class="method-btn" type="button" onclick="alert('Google Sign-In is coming soon!')">
                    <div class="method-icon">
                        <img src="https://upload.wikimedia.org/wikipedia/commons/5/53/Google_%22G%22_Logo.svg" alt="Google" width="26">
                    </div>
                    <div class="method-info">
                        <strong>Connect with Google</strong>
                        <span>Fast &amp; automatic using your school account</span>
                    </div>
                    <span class="badge-recommended">Recommended</span>
                </button>

                <!-- Manual -->
                <button class="method-btn" type="button" id="showManualBtn" onclick="showManualForm()">
                    <div class="method-icon">
                        <i class="fas fa-file-alt" style="font-size:22px; color:#097b53;"></i>
                    </div>
                    <div class="method-info">
                        <strong>Manual Registration</strong>
                        <span>Fill up the form with your details</span>
                    </div>
                    <span class="method-arrow"><i class="fas fa-chevron-right"></i></span>
                </button>

                <a href="index.php" class="back-link">← Back to Login</a>
            </div>

            <!-- ─── MANUAL FORM ─── -->
            <div id="manualView" style="<?php echo $show_manual ? 'display:block' : 'display:none'; ?>">

                <button class="btn-back-method" type="button" onclick="showSelectionView()">
                    <i class="fas fa-arrow-left"></i> Back to options
                </button>

                <div class="section-title">
                    <i class="fas fa-user-edit" style="color:#097b53;"></i>
                    Create Your Account
                </div>

                <?php if ($error): ?>
                <div class="alert-error">
                    <i class="fas fa-exclamation-circle" style="margin-top:2px;"></i>
                    <div><?php echo $error; ?></div>
                </div>
                <?php endif; ?>

                <form method="POST" action="">
                    <input type="hidden" name="action" value="manual_register">

                    <!-- Personal Info -->
                    <div class="form-row">
                        <div>
                            <label class="form-label-custom">First Name *</label>
                            <input type="text" name="first_name" class="form-control-custom" placeholder="Juan" required>
                        </div>
                        <div>
                            <label class="form-label-custom">Last Name *</label>
                            <input type="text" name="last_name" class="form-control-custom" placeholder="Dela Cruz" required>
                        </div>
                    </div>

                    <div class="form-row-3">
                        <div>
                            <label class="form-label-custom">Course *</label>
                            <input type="text" name="course" class="form-control-custom" placeholder="e.g. BSIT" required>
                        </div>
                        <div>
                            <label class="form-label-custom">Year *</label>
                            <select name="year_level" class="form-control-custom" required>
                                <option value="">--</option>
                                <option value="1">1st</option>
                                <option value="2">2nd</option>
                                <option value="3">3rd</option>
                                <option value="4">4th</option>
                                <option value="5">5th</option>
                            </select>
                        </div>
                    </div>

                    <label class="form-label-custom">Student ID Number *</label>
                    <input type="text" name="student_id" class="form-control-custom" placeholder="e.g. 2023-0001" required>

                    <div class="divider">Account Credentials</div>

                    <label class="form-label-custom">Username *</label>
                    <input type="text" name="username" class="form-control-custom" placeholder="Choose a username" required>

                    <label class="form-label-custom">Email Address *</label>
                    <input type="email" name="email" class="form-control-custom" placeholder="juan@adssu.edu.ph or juan@gmail.com" required>

                    <div class="form-row">
                        <div>
                            <label class="form-label-custom">Password *</label>
                            <div class="input-pw-wrapper">
                                <input type="password" name="password" id="pw1" class="form-control-custom" placeholder="Min. 6 characters" required>
                                <span class="toggle-pw" onclick="togglePw('pw1', this)"><i class="fas fa-eye"></i></span>
                            </div>
                        </div>
                        <div>
                            <label class="form-label-custom">Confirm Password *</label>
                            <div class="input-pw-wrapper">
                                <input type="password" name="confirm_password" id="pw2" class="form-control-custom" placeholder="Repeat password" required>
                                <span class="toggle-pw" onclick="togglePw('pw2', this)"><i class="fas fa-eye"></i></span>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn-register">
                        <i class="fas fa-user-plus" style="margin-right:8px;"></i>Register Account
                    </button>
                </form>

                <a href="index.php" class="back-link" style="margin-top:16px;">← Back to Login</a>
            </div>

        </div>
    </div>

    <div class="footer-text">&copy; 2026 Agusan Del Sur State University</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function showManualForm() {
        document.getElementById('selectionView').style.display = 'none';
        document.getElementById('manualView').style.display = 'block';
    }

    function showSelectionView() {
        document.getElementById('manualView').style.display = 'none';
        document.getElementById('selectionView').style.display = 'block';
    }

    function togglePw(fieldId, icon) {
        const field = document.getElementById(fieldId);
        const i = icon.querySelector('i');
        if (field.type === 'password') {
            field.type = 'text';
            i.classList.replace('fa-eye', 'fa-eye-slash');
        } else {
            field.type = 'password';
            i.classList.replace('fa-eye-slash', 'fa-eye');
        }
    }

    // Password match live feedback
    document.addEventListener('DOMContentLoaded', function() {
        const pw1 = document.getElementById('pw1');
        const pw2 = document.getElementById('pw2');
        if (pw2) {
            pw2.addEventListener('input', function() {
                if (pw1.value && pw2.value && pw1.value !== pw2.value) {
                    pw2.style.borderColor = '#ef4444';
                } else {
                    pw2.style.borderColor = '';
                }
            });
        }
    });
</script>
</body>
</html>
