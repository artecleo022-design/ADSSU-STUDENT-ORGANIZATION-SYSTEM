<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require '../shared/config.php';

$error = '';
if (isset($db_error) && $db_error) {
    $error = $db_error;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $remember = isset($_POST['remember']);

    $stmt = $conn->prepare("SELECT id, password, role, status FROM users WHERE (email = ? OR username = ?) AND role = 'Sub Admin'");
    $stmt->bind_param("ss", $email, $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();

        if ($user['role'] !== 'Sub Admin') {
            $error = "Unauthorized role. This portal is for Sub Admins only!";
        } elseif ($user['status'] !== 'Active') {
            $error = "Your account is disabled. Contact the Super Admin.";
        } elseif (password_verify($password, $user['password'])) { // Only use password_verify
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role'] = $user['role'];

            if ($remember) {
                setcookie("remember_subadmin_email", $email, time() + (86400 * 30), "/");
            } else {
                setcookie("remember_subadmin_email", "", time() - 3600, "/");
            }

            logActivity($conn, $user['id'], 'Login', 'Sub Admin logged into the system.');
            header("Location: subadmin_dashboard.php");
            exit;
        } else {
            $error = "Invalid password!";
        }
    } else {
        $error = "User not found!";
    }
}

$remembered_email = isset($_COOKIE['remember_subadmin_email']) ? $_COOKIE['remember_subadmin_email'] : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sub Admin Login | ADSSU</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Inter', 'Segoe UI', sans-serif;
            background: url('../dashboard.png') no-repeat center center fixed;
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
            background: rgba(5, 22, 15, 0.82);
            backdrop-filter: blur(4px);
            z-index: 0;
        }

        .login-wrapper {
            position: relative;
            z-index: 2;
            width: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 30px 15px;
        }

        .login-card {
            background: #ffffff;
            border-radius: 20px;
            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.35);
            overflow: hidden;
            width: 100%;
            max-width: 430px;
            animation: slideUp 0.6s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }

        @keyframes slideUp {
            from { opacity: 0; transform: translateY(30px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        /* ── Header ── */
        .card-header-green {
            background: linear-gradient(160deg, #05160f 0%, #097b53 100%);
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
        .card-body-custom {
            padding: 30px 32px;
            background: #f5f7f5;
        }

        .form-group-custom { margin-bottom: 18px; }

        .form-group-custom label {
            display: block;
            font-weight: 600;
            color: #374151;
            margin-bottom: 7px;
            font-size: 0.875rem;
        }

        .input-wrapper { position: relative; }

        .form-control-custom {
            width: 100%;
            padding: 13px 16px;
            border: 1.5px solid #d1d5db;
            border-radius: 10px;
            font-size: 0.95rem;
            font-family: 'Inter', sans-serif;
            background: #fff;
            color: #111827;
            transition: border-color 0.25s, box-shadow 0.25s;
        }
        .form-control-custom::placeholder { color: #9ca3af; }
        .form-control-custom:focus {
            outline: none;
            border-color: #097b53;
            box-shadow: 0 0 0 3.5px rgba(9, 123, 83, 0.18);
        }

        .toggle-pw {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #9ca3af;
            font-size: 0.95rem;
            transition: color 0.2s;
        }
        .toggle-pw:hover { color: #097b53; }

        .btn-signin {
            background: linear-gradient(135deg, #097b53, #0b9462);
            color: white;
            border: none;
            border-radius: 10px;
            padding: 14px;
            font-size: 1rem;
            font-weight: 700;
            width: 100%;
            margin-top: 8px;
            transition: all 0.3s;
            letter-spacing: 0.5px;
            cursor: pointer;
        }
        .btn-signin:hover {
            background: linear-gradient(135deg, #075f40, #097b53);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(9, 123, 83, 0.35);
        }
        .btn-signin:active { transform: translateY(0); }

        .forgot-link {
            display: block;
            text-align: center;
            color: #6b7280;
            margin-top: 14px;
            text-decoration: none;
            font-weight: 500;
            font-size: 0.88rem;
            transition: color 0.2s;
        }
        .forgot-link:hover { color: #097b53; text-decoration: underline; }

        .alert-error {
            background: #fef2f2;
            border: 1px solid #fca5a5;
            color: #dc2626;
            border-radius: 10px;
            padding: 12px 16px;
            font-size: 0.875rem;
            font-weight: 500;
            margin-bottom: 18px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .footer-text {
            margin-top: 22px;
            color: rgba(255, 255, 255, 0.65);
            font-size: 0.82rem;
            font-weight: 500;
            letter-spacing: 0.3px;
        }

        .remember-row {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 4px;
        }
        .remember-row input[type="checkbox"] {
            width: 16px;
            height: 16px;
            accent-color: #097b53;
            cursor: pointer;
        }
        .remember-row label {
            color: #6b7280;
            font-size: 0.85rem;
            font-weight: 500;
            cursor: pointer;
            margin: 0;
        }

        .info-badge {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            color: #166534;
            border-radius: 8px;
            padding: 10px 14px;
            font-size: 0.82rem;
            font-weight: 500;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
    </style>
</head>
<body>

<div class="login-wrapper">
    <div class="login-card">
        <!-- Header -->
        <div class="card-header-green">
            <img src="../adssu.png" alt="ADSSU Logo" class="logo-circle">
            <h2>ADSSU</h2>
            <p>Sub Admin Login</p>
        </div>

        <!-- Body -->
        <div class="card-body-custom">
            <div class="info-badge">
                <i class="fas fa-shield-alt"></i>
                Authorized Organization Administrators Only
            </div>

            <?php if ($error): ?>
                <div class="alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" autocomplete="off">
                <div class="form-group-custom">
                    <label for="emailInput"><i class="fas fa-user" style="color:#097b53; margin-right:5px;"></i>Username or Email</label>
                    <div class="input-wrapper">
                        <input type="text" name="email" id="emailInput" class="form-control-custom"
                               placeholder="Enter your username or email"
                               value="<?php echo htmlspecialchars($remembered_email); ?>" required>
                    </div>
                </div>

                <div class="form-group-custom">
                    <label for="passwordInput"><i class="fas fa-lock" style="color:#097b53; margin-right:5px;"></i>Password</label>
                    <div class="input-wrapper">
                        <input type="password" name="password" id="passwordInput" class="form-control-custom"
                               placeholder="Enter your password" required>
                        <span class="toggle-pw" onclick="togglePw('passwordInput', this)">
                            <i class="fas fa-eye"></i>
                        </span>
                    </div>
                </div>

                <div class="remember-row">
                    <input type="checkbox" name="remember" id="rememberMe" <?php if($remembered_email) echo 'checked'; ?>>
                    <label for="rememberMe">Remember me</label>
                </div>

                <button type="submit" class="btn-signin" id="signInBtn">
                    <i class="fas fa-sign-in-alt" style="margin-right:8px;"></i>Sign In
                </button>
            </form>

            <a href="#" class="forgot-link">Forgot password?</a>
        </div>
    </div>

    <div class="footer-text">&copy; 2026 Agusan Del Sur State University</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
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
</script>
</body>
</html>
