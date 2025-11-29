<?php
session_start();
require_once "./php/config.php";

// ============= CHECK STUDENT COOKIE =============

// Cookie not present → redirect to login
if (!isset($_COOKIE['student'])) {
    header("Location: index.php");
    exit;
}

$cookieValue = $_COOKIE['student'];

if (strpos($cookieValue, "|") === false) {
    // Invalid cookie format → destroy
    setcookie("student", "", time() - 3600, "/");
    header("Location: index.php");
    exit;
}

list($studentID, $expireTime) = explode("|", $cookieValue);

// Expired cookie?
if (time() > (int)$expireTime) {
    setcookie("student", "", time() - 3600, "/");
    header("Location: index.php");
    exit;
}

// Check if student exists in database
$stmt = $conn->prepare("SELECT studentid, studentName, regNo FROM students WHERE studentid = ?");
$stmt->bind_param("i", $studentID);
$stmt->execute();
$result = $stmt->get_result();

// Student not found → destroy cookie & redirect
if ($result->num_rows === 0) {
    setcookie("student", "", time() - 3600, "/");
    header("Location: index.php");
    exit;
}

$student = $result->fetch_assoc();

// Save student name in variable
$studentName = $student['studentName'];   

$parts = explode(" ", trim($studentName));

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
    <title>Student Portal | About Us</title>
    <link rel="stylesheet" href="./assets/css/style.css">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
</head>
<body class="page-with-header">

   <header class="site-header" role="banner">
        <div class="container">
            <div class="logo">
                <div class="mark">SP</div>
                <div class="brand">Student Portal</div>
            </div>

            <nav class="nav-center" aria-label="Primary">
                <ul class="nav-links" role="menubar">
                    <li role="none"><a role="menuitem" href="dashboard.php">Dashboard</a></li>
                    <li role="none"><a role="menuitem" href="newcomplaint.php">New Complaint</a></li>
                    <li role="none"><a role="menuitem" href="aboutus.php">About Us</a></li>
                    <li role="none"><a role="menuitem" href="./php/logout.php">Log Out</a></li>
                </ul>
            </nav>

            <div class="profile">
                <div class="avatar" id="avatar"><?php echo $initials; ?></div>
                <div class="student-name" id="studentName"><?php echo htmlspecialchars($studentName); ?></div>

                <div class="notif-container">
                    <button class="notif-bell" id="notifBell" aria-label="Notifications" aria-expanded="false" aria-controls="notifDropdown">
                        <span class="material-icons" style="font-size:20px;">notifications</span>
                        <span class="notif-badge" id="notifBadge"></span>
                    </button>
                    <div class="notif-dropdown" id="notifDropdown" aria-hidden="true">
                        <div class="notif-header">Notifications</div>
                        <div class="notif-list" id="notifList">
                        </div>
                    </div>
                </div>

                <button class="nav-toggle" aria-expanded="false" aria-controls="mobileNav">
                    <span class="material-icons">menu</span>
                </button>
            </div>
        </div>

        <div id="mobileNav" class="nav-mobile" aria-hidden="true">
            <a href="dashboard.php">Dashboard</a>
            <a href="newcomplaint.php">New Complaint</a>
            <a href="aboutus.php">About Us</a>
            <a href="./php/logout.php">Log Out</a>
        </div>
    </header>

    <main class="container dashboard-main" role="main">
        <section style="max-width:1000px;margin:0 auto;margin-bottom:48px;">
            <div style="background:var(--bg-secondary);border-radius:var(--radius-lg);padding:48px 40px;box-shadow: var(--shadow-sm);border:1px solid var(--border-light);text-align:center;">
                <h1 style="font-size:36px;font-weight:600;color:var(--text-primary);margin-bottom:16px;">About Student Portal</h1>
                <p style="font-size:16px;color:var(--text-secondary);line-height:1.7;max-width:720px;margin:0 auto;">
                    The Student Complaint System is designed to provide students with a streamlined platform to file, track, and manage their complaints. 
                    Our system ensures transparent communication between students and the administration, fostering a better educational environment.
                </p>
            </div>
        </section>

        <section style="max-width:1000px;margin:0 auto;">
            <h2 style="font-size:32px;font-weight:600;color:var(--text-primary);text-align:center;margin-bottom:12px;">Designed & Developed By</h2>
            <p style="text-align:center;color:var(--text-muted);margin-bottom:40px;font-size:16px;">Meet the talented team behind the Student Portal</p>

            <div class="team-grid" id="teamGrid">
            </div>
        </section>
    </main>

    <script src="./assets/js/main.js"></script>
</body>
</html>