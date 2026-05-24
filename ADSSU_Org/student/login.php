<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require '../shared/config.php';

if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'Student') {
    header("Location: student_dashboard.php"); exit;
}

$error = '';
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    
    $stmt = $conn->prepare("SELECT id, password, status FROM users WHERE (email = ? OR username = ?) AND role = 'Student'");
    $stmt->bind_param("ss", $email, $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        if ($user['status'] !== 'Active') {
            $error = "Your account is not active.";
        } elseif (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role'] = 'Student';
            header("Location: student_dashboard.php");
            exit;
        } else {
            $error = "Invalid password!";
        }
    } else {
        $error = "Student account not found!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Student Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #05160f; color: white; display: flex; align-items: center; justify-content: center; height: 100vh; }
        .login-card { background: rgba(255,255,255,0.05); padding: 40px; border-radius: 20px; width: 400px; border: 1px solid rgba(255,255,255,0.1); }
        .btn-primary { background: #00ff9d; color: #05160f; border: none; font-weight: bold; }
    </style>
</head>
<body>
    <div class="login-card">
        <h3 class="text-center">Student Login</h3>
        <?php if($error): ?> <div class="alert alert-danger"><?php echo $error; ?></div> <?php endif; ?>
        <form method="POST">
            <div class="mb-3">
                <label>Email or Username</label>
                <input type="text" name="email" class="form-control" required>
            </div>
            <div class="mb-3">
                <label>Password</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-primary w-100">Sign In</button>
        </form>
        <div class="text-center mt-3"><a href="register.php" class="text-white-50">Create Account</a></div>
    </div>
</body>
</html>