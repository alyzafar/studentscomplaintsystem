<?php
// admin/php/mark_solved.php
require_once "config.php";
session_start();

// validate admin cookie
if (!isset($_COOKIE['administration'])) {
    echo json_encode(["status"=>"error","msg"=>"Unauthorized"]);
    exit;
}
$cookieValue = $_COOKIE['administration'];
if (strpos($cookieValue,"|") === false) {
    echo json_encode(["status"=>"error","msg"=>"Invalid session"]);
    exit;
}
list($adminID,$expireTime) = explode("|",$cookieValue);
if (time() > (int)$expireTime) {
    setcookie("administration","",time()-3600,"/");
    echo json_encode(["status"=>"error","msg"=>"Session expired"]);
    exit;
}
$adminID = intval($adminID);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["status"=>"error","msg"=>"Invalid method"]);
    exit;
}
if (!isset($_POST['complaint_id'])) {
    echo json_encode(["status"=>"error","msg"=>"Missing fields"]);
    exit;
}
$complaint_id = intval($_POST['complaint_id']);

// verify complaint belongs to this admin
$stmt = $conn->prepare("SELECT concerned FROM complaints WHERE id = ?");
$stmt->bind_param("i",$complaint_id);
$stmt->execute();
$c = $stmt->get_result()->fetch_assoc();
if (!$c) {
    echo json_encode(["status"=>"error","msg"=>"Complaint not found"]);
    exit;
}
if (intval($c['concerned']) !== $adminID) {
    echo json_encode(["status"=>"error","msg"=>"Permission denied"]);
    exit;
}

// update status
$stmt = $conn->prepare("UPDATE complaints SET status = 'Solved' WHERE id = ?");
$stmt->bind_param("i",$complaint_id);
if ($stmt->execute()) {
    echo json_encode(["status"=>"success"]);
    exit;
} else {
    echo json_encode(["status"=>"error","msg"=>"DB error"]);
    exit;
}
?>
