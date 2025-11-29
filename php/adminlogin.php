<?php
session_start();
require_once "config.php";


// ------------------------
// 1. CHECK ADMIN COOKIE
// ------------------------
if (isset($_COOKIE['administration'])) {

    // Cookie format: adminID|expireTime
    list($adminID, $expireTime) = explode("|", $_COOKIE['administration']);

    // Check expiration
    if (time() > (int)$expireTime) {
        // Expired → destroy cookie
        setcookie("administration", "", time() - 3600, "/");
    } else {
        // Verify admin exists
        $stmt = $conn->prepare("SELECT adminid FROM admin WHERE adminid = ?");
        $stmt->bind_param("i", $adminID);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows === 1) {
            header("Location: ./dashboard.php");
            exit;
        } else {
            // Invalid admin → destroy cookie
            setcookie("administration", "", time() - 3600, "/");
        }
    }
}


// ------------------------
// 2. PROCESS LOGIN FORM
// ------------------------
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST["email"]);
    $pwd   = trim($_POST["password"]);

    // Validate email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(["status" => "error", "msg" => "Invalid email format."]);
        exit;
    }

    // Search admin record
    $stmt = $conn->prepare("SELECT adminid, password FROM admin WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    // Admin not found
    if ($result->num_rows === 0) {
        echo json_encode(["status" => "error", "msg" => "This email is not registered."]);
        exit;
    }

    $row = $result->fetch_assoc();

    // Password validation (plain password for now)
    if ($pwd !== $row['password']) {
        echo json_encode(["status" => "error", "msg" => "Incorrect password."]);
        exit;
    }

    // ------------------------
    // 3. SUCCESS → CREATE COOKIE
    // ------------------------
    $expireTime = time() + (86400); // 24 hours
    $cookieValue = $row['adminid'] . "|" . $expireTime;

    setcookie("administration", $cookieValue, $expireTime, "/", "", false, true);

    echo json_encode(["status" => "success"]);
    exit;
}
?>
