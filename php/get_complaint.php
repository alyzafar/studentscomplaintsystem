<?php
require_once "config.php";

if (!isset($_GET['id'])) {
    echo json_encode(["status" => "error"]);
    exit;
}

$id = intval($_GET['id']);

// Fetch complaint
$stmt = $conn->prepare("SELECT * FROM complaints WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$complaint = $stmt->get_result()->fetch_assoc();

if (!$complaint) {
    echo json_encode(["status" => "error"]);
    exit;
}

// Fetch replies
$stmt = $conn->prepare("SELECT * FROM replies WHERE complaint_id = ? ORDER BY created_at ASC");
$stmt->bind_param("i", $id);
$stmt->execute();
$replies = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

echo json_encode([
    "status" => "success",
    "complaint" => $complaint,
    "replies" => $replies
]);
exit;
?>
