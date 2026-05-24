<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ADSSU Organization Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #00ff9d;
            --accent: #097b53;
            --glass: rgba(255, 255, 255, 0.05);
            --glass-border: rgba(255, 255, 255, 0.1);
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, rgba(5, 22, 15, 0.95), rgba(5, 22, 15, 0.9)), url('dashboard.png') no-repeat center center fixed;
            background-size: cover;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            overflow: hidden;
        }

        .welcome-container {
            text-align: center;
            max-width: 800px;
            padding: 20px;
            z-index: 2;
        }

        .logo-main {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            border: 4px solid var(--primary);
            padding: 8px;
            background: rgba(255,255,255,0.05);
            margin-bottom: 30px;
            box-shadow: 0 0 40px rgba(0, 255, 157, 0.3);
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% { transform: scale(1); box-shadow: 0 0 20px rgba(0, 255, 157, 0.3); }
            50% { transform: scale(1.05); box-shadow: 0 0 50px rgba(0, 255, 157, 0.5); }
            100% { transform: scale(1); box-shadow: 0 0 20px rgba(0, 255, 157, 0.3); }
        }

        h1 { font-weight: 800; letter-spacing: 2px; font-size: 2.8rem; margin-bottom: 10px; text-transform: uppercase; }
        p.lead { color: var(--primary); font-weight: 600; letter-spacing: 4px; text-transform: uppercase; font-size: 1rem; margin-bottom: 50px; }

        .choice-card {
            background: rgba(8, 26, 20, 0.5);
            backdrop-filter: blur(20px);
            border: 1px solid var(--glass-border);
            border-radius: 24px;
            padding: 40px;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            cursor: pointer;
            text-decoration: none;
            color: #fff;
            display: block;
            height: 100%;
        }

        .choice-card:hover {
            transform: translateY(-15px);
            background: rgba(8, 26, 20, 0.8);
            border-color: var(--primary);
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.5);
        }

        .choice-card i {
            font-size: 3.5rem;
            margin-bottom: 25px;
            display: block;
            background: linear-gradient(135deg, var(--primary), #0d9b67);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .choice-card h3 { font-weight: 700; margin-bottom: 15px; }
        .choice-card p { font-size: 0.9rem; color: rgba(255,255,255,0.5); line-height: 1.6; }

        .bg-circles { position: fixed; inset: 0; z-index: 1; pointer-events: none; }
        .circle { position: absolute; border-radius: 50%; filter: blur(80px); }
        .circle-1 { width: 400px; height: 400px; background: rgba(0, 255, 157, 0.1); top: -100px; right: -100px; }
        .circle-2 { width: 500px; height: 500px; background: rgba(0, 255, 157, 0.05); bottom: -200px; left: -200px; }
    </style>
</head>
<body>

<div class="bg-circles">
    <div class="circle circle-1"></div>
    <div class="circle circle-2"></div>
</div>

<div class="welcome-container">
    <img src="adssu.png" alt="ADSSU" class="logo-main">
    <h1>ADSSU</h1>
    <p class="lead">Organization Management System</p>

    <div class="row g-4 justify-content-center">
        <div class="col-md-5">
            <a href="student/login.php" class="choice-card">
                <i class="fas fa-user-graduate"></i>
                <h3>Student Portal</h3>
                <p>Join organizations, track your applications, and stay updated with campus events.</p>
            </a>
        </div>
        <div class="col-md-5">
            <a href="org/login.php" class="choice-card">
                <i class="fas fa-shield-halved"></i>
                <h3>Sub-Admin Portal</h3>
                <p>Manage your organization members, approve applications, and post announcements.</p>
            </a>
        </div>
    </div>
    
    <div class="mt-5 text-muted small">
        &copy; 2026 Agusan Del Sur State University. All Rights Reserved.
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
