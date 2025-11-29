<?php
require_once "config.php";
session_start();

// ---------------------------
// 1. Validate cookie
// ---------------------------
if (!isset($_COOKIE['student'])) {
    echo json_encode(["status" => "error", "msg" => "Unauthorized"]);
    exit;
}

$cookieValue = $_COOKIE['student'];

if (strpos($cookieValue, "|") === false) {
    echo json_encode(["status" => "error", "msg" => "Invalid session"]);
    exit;
}

list($cookieStudentID, $expireTime) = explode("|", $cookieValue);

// Expired?
if (time() > (int)$expireTime) {
    setcookie("student", "", time() - 3600, "/");
    echo json_encode(["status" => "error", "msg" => "Session expired"]);
    exit;
}

$cookieStudentID = intval($cookieStudentID);

// ---------------------------
// 2. Validate POST fields
// ---------------------------
if (!isset($_POST['complaint_id']) || !isset($_POST['student_id']) || !isset($_POST['message'])) {
    echo json_encode(["status" => "error", "msg" => "Missing fields"]);
    exit;
}

$complaint_id = intval($_POST['complaint_id']);
$student_id   = intval($_POST['student_id']);
$message      = trim($_POST['message']);

if ($message === "") {
    echo json_encode(["status" => "error", "msg" => "Message cannot be empty"]);
    exit;
}

// ---------------------------
// 3. SECURITY CHECK:
// Student ID in POST must match student ID in COOKIE
// ---------------------------
if ($student_id !== $cookieStudentID) {
    echo json_encode(["status" => "error", "msg" => "Unauthorized student attempt"]);
    exit;
}

// ---------------------------
// 4. EXTRA SECURITY:
// Verify complaint really belongs to this student
// ---------------------------
$stmt = $conn->prepare("SELECT student_id FROM complaints WHERE id = ?");
$stmt->bind_param("i", $complaint_id);
$stmt->execute();
$result = $stmt->get_result();
$complaint = $result->fetch_assoc();

if (!$complaint) {
    echo json_encode(["status" => "error", "msg" => "Complaint not found"]);
    exit;
}

if (intval($complaint['student_id']) !== $cookieStudentID) {
    echo json_encode(["status" => "error", "msg" => "Permission denied"]);
    exit;
}

// ---------------------------
// 5. Insert reply (SAFE)
// ---------------------------
$stmt = $conn->prepare("
    INSERT INTO replies (complaint_id, sender, message, created_at) 
    VALUES (?, 'student', ?, NOW())
");
$stmt->bind_param("is", $complaint_id, $message);

if ($stmt->execute()) {
    echo json_encode(["status" => "success"]);
} else {
    echo json_encode(["status" => "error", "msg" => "DB error"]);
}
exit;
?>
