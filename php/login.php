<?php
session_start();
require_once "config.php";

// ------------------------
// 1. CHECK COOKIE
// ------------------------
if (isset($_COOKIE['student'])) {

    // Cookie format: studentID|expireTime
    list($studentID, $expireTime) = explode("|", $_COOKIE['student']);

    // Check expiration
    if (time() > (int)$expireTime) {
        // Expired → destroy cookie
        setcookie("student", "", time() - 3600, "/");
    } else {
        // Check if student exists
        $stmt = $conn->prepare("SELECT studentid FROM students WHERE studentid = ?");
        $stmt->bind_param("i", $studentID);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows === 1) {
            header("Location: ../dashboard.php");
            exit;
        } else {
            // Student not found → destroy cookie
            setcookie("student", "", time() - 3600, "/");
        }
    }
}

// ------------------------
// 2. PROCESS LOGIN FORM
// ------------------------
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $reg = trim($_POST["regNo"]);
    $pwd = trim($_POST["password"]);

    // Registration format validation
    if (!preg_match("/^\d{4}-KIU-[A-Za-z]{2}\d{4}$/", $reg)) {
        echo json_encode(["status" => "error", "msg" => "Invalid registration number format."]);
        exit;
    }

    // Search student
    $stmt = $conn->prepare("SELECT studentid, password FROM students WHERE regNO = ?");
    $stmt->bind_param("s", $reg);
    $stmt->execute();
    $result = $stmt->get_result();

    // Not found
    if ($result->num_rows === 0) {
        echo json_encode(["status" => "error", "msg" => "This registration number does not exist."]);
        exit;
    }

    $row = $result->fetch_assoc();

    // // Password check (assuming hashed)
    // if (!password_verify($pwd, $row['password'])) {
    //     echo json_encode(["status" => "error", "msg" => "Incorrect password."]);
    //     exit;
    // }
if ($pwd !== $row['password']) {
    echo json_encode(["status" => "error", "msg" => "Incorrect password."]);
    exit;
}
    // ------------------------
    // 3. SUCCESS → CREATE COOKIE
    // ------------------------
    $expireTime = time() + (86400); // 1 day
    $cookieValue = $row['studentid'] . "|" . $expireTime;

    setcookie("student", $cookieValue, $expireTime, "/", "", false, true);

    echo json_encode(["status" => "success"]);
    exit;
}
?>
