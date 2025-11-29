<?php
require_once "config.php";
session_start();

// ---------------------------
// 1. Validate admin cookie
// ---------------------------
if (!isset($_COOKIE['administration'])) {
    echo json_encode(["status" => "error", "msg" => "Unauthorized"]);
    exit;
}

$cookieValue = $_COOKIE['administration'];

if (strpos($cookieValue, "|") === false) {
    echo json_encode(["status" => "error", "msg" => "Invalid session"]);
    exit;
}

list($adminID, $expireTime) = explode("|", $cookieValue);

// Expired?
if (time() > (int)$expireTime) {
    setcookie("administration", "", time() - 3600, "/");
    echo json_encode(["status" => "error", "msg" => "Session expired"]);
    exit;
}

$adminID = intval($adminID);


// ---------------------------
// 2. Validate required fields
// ---------------------------
if (!isset($_POST['complaint_id']) || !isset($_POST['message'])) {
    echo json_encode(["status" => "error", "msg" => "Missing fields"]);
    exit;
}

$complaint_id = intval($_POST['complaint_id']);
$message      = trim($_POST['message']);

if ($message === "") {
    echo json_encode(["status" => "error", "msg" => "Message cannot be empty"]);
    exit;
}


// ---------------------------
// 3. Insert reply
// ---------------------------
// Verify complaint exists and update status if needed
$cstmt = $conn->prepare("SELECT status FROM complaints WHERE id = ?");
$cstmt->bind_param("i", $complaint_id);
$cstmt->execute();
$cres = $cstmt->get_result();
if ($cres->num_rows === 0) {
    echo json_encode(["status" => "error", "msg" => "Complaint not found"]);
    exit;
}
$complaint = $cres->fetch_assoc();
$currentStatus = trim((string)($complaint['status'] ?? ''));
if (strcasecmp($currentStatus, 'Pending') === 0) {
    $ustmt = $conn->prepare("UPDATE complaints SET status = 'Inprogress' WHERE id = ?");
    $ustmt->bind_param("i", $complaint_id);
    $ustmt->execute();
    // ignore update errors; reply will still be saved
}

$stmt = $conn->prepare("
    INSERT INTO replies (complaint_id, sender, message, created_at)
    VALUES (?, 'admin', ?, NOW())
");
$stmt->bind_param("is", $complaint_id, $message);

if ($stmt->execute()) {
    echo json_encode(["status" => "success"]);
} else {
    echo json_encode(["status" => "error", "msg" => "Database error"]);
}
exit;

?>
