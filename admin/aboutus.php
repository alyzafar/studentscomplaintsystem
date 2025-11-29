<?php
session_start();
require_once "../php/config.php";

// ============= CHECK ADMIN COOKIE =============

// Cookie not present → redirect to login
if (!isset($_COOKIE['administration'])) {
    header("Location: login.php");
    exit;
}

$cookieValue = $_COOKIE['administration'];

if (strpos($cookieValue, "|") === false) {
    // Invalid cookie format → destroy
    setcookie("administration", "", time() - 3600, "/");
    header("Location: login.php");
    exit;
}

list($adminID, $expireTime) = explode("|", $cookieValue);

// Expired cookie?
if (time() > (int)$expireTime) {
    setcookie("administration", "", time() - 3600, "/");
    header("Location: login.php");
    exit;
}

// Check if admin exists in database
$stmt = $conn->prepare("SELECT adminid, adminName, email FROM admin WHERE adminid = ?");
$stmt->bind_param("i", $adminID);
$stmt->execute();
$result = $stmt->get_result();

// Admin not found → destroy cookie & redirect
if ($result->num_rows === 0) {
    setcookie("administration", "", time() - 3600, "/");
    header("Location: login.php");
    exit;
}

$admin = $result->fetch_assoc();

// Save admin name in variable
$adminName = $admin['adminName'];   

$parts = explode(" ", trim($adminName));

if (count($parts) == 1) {
    // If only one name → take first 2 letters
    $initials = strtoupper(substr($parts[0], 0, 2));
} else {
    // If two+ names → first letter of first two words
    $initials = strtoupper($parts[0][0] . $parts[1][0]);
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Admin Portal | About Us</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
</head>
<body class="page-with-header admin-page">

    <header class="site-header admin-header" role="banner">
        <div class="container">
            <div class="logo">
                <div class="mark admin-mark">AP</div>
                <div class="brand">Admin Portal</div>
            </div>

            <nav class="nav-center" aria-label="Primary">
                <ul class="nav-links" role="menubar">
                    <li role="none"><a role="menuitem" href="dashboard.php">Dashboard</a></li>
                    <li role="none"><a role="menuitem" href="aboutus.php">About Us</a></li>
                    <li role="none"><a role="menuitem" href="../php/logoutadmin.php">Log Out</a></li>
                </ul>
            </nav>

            <div class="profile">
                <div class="avatar admin-avatar" id="adminAvatar"><?php echo strtoupper($initials); ?></div>
                <div class="student-name" id="adminName"><?php echo htmlspecialchars($adminName); ?></div>

                <div class="notif-container">
                    <button class="notif-bell" id="adminNotifBell" aria-label="Notifications" aria-expanded="false" aria-controls="adminNotifDropdown">
                        <span class="material-icons" style="font-size:20px;">notifications</span>
                        <span class="notif-badge" id="adminNotifBadge"></span>
                    </button>
                    <div class="notif-dropdown" id="adminNotifDropdown" aria-hidden="true">
                        <div class="notif-header">Alerts</div>
                        <div class="notif-list" id="adminNotifList">
                            <!-- notifications injected by JS -->
                        </div>
                    </div>
                </div>

                <button class="nav-toggle" aria-expanded="false" aria-controls="adminMobileNav">
                    <span class="material-icons">menu</span>
                </button>
            </div>
        </div>

        <div id="adminMobileNav" class="nav-mobile" aria-hidden="true">
            <a href="dashboard.php">Dashboard</a>
            <a href="aboutus.php">About Us</a>
            <a href="../php/logoutadmin.php">Log Out</a>
        </div>
    </header>

    <main class="container dashboard-main" role="main">
        <section style="max-width:1000px;margin:0 auto;margin-bottom:48px;">
            <div style="background:var(--bg-secondary);border-radius:var(--radius-lg);padding:48px 40px;box-shadow: var(--shadow-sm);border:1px solid var(--border-light);text-align:center;">
                <h1 style="font-size:36px;font-weight:600;color:var(--text-primary);margin-bottom:16px;">About Admin Portal</h1>
                <p style="font-size:16px;color:var(--text-secondary);line-height:1.7;max-width:720px;margin:0 auto;">
                    The Admin Portal empowers administrators to efficiently manage student complaints, track resolution progress, and ensure timely responses. 
                    Our comprehensive management system enables quick status updates, complaint history tracking, and streamlined communication with students to foster institutional accountability.
                </p>
            </div>
        </section>

        <section style="max-width:1000px;margin:0 auto;">
            <h2 style="font-size:32px;font-weight:600;color:var(--text-primary);text-align:center;margin-bottom:12px;">Designed & Developed By</h2>
            <p style="text-align:center;color:var(--text-muted);margin-bottom:40px;font-size:16px;">Meet the talented team behind the Student Complaint System</p>

            <div class="team-grid" id="teamGrida">
            </div>
        </section>
    </main>

    <script src="../assets/js/main.js"></script>
</body>
</html>
