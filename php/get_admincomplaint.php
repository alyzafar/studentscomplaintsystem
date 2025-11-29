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
// 2. Must have complaint ID
// ---------------------------
if (!isset($_GET["id"])) {
    echo json_encode(["status" => "error", "msg" => "Missing complaint ID"]);
    exit;
}

$id = intval($_GET['id']);


// ---------------------------
// 3. Fetch complaint
// ---------------------------
$stmt = $conn->prepare("SELECT * FROM complaints WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$complaint = $stmt->get_result()->fetch_assoc();

if (!$complaint) {
    echo json_encode(["status" => "error", "msg" => "Complaint not found"]);
    exit;
}


// ---------------------------
// 4. Fetch all replies
// ---------------------------
$stmt = $conn->prepare("SELECT * FROM replies WHERE complaint_id = ? ORDER BY created_at ASC");
$stmt->bind_param("i", $id);
$stmt->execute();
$replies = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);


// ---------------------------
// 5. Send response
// ---------------------------
echo json_encode([
    "status" => "success",
    "complaint" => $complaint,
    "replies" => $replies
]);
exit;
?>
