<?php
require_once "config.php";
header("Content-Type: application/json");

// Don't output HTML-formatted PHP errors (breaks JSON responses).
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

// Convert PHP errors/warnings to JSON responses so the front-end can handle them.
set_error_handler(function($errno, $errstr, $errfile, $errline) {
    http_response_code(500);
    error_log("PHP error: $errstr in $errfile:$errline");
    echo json_encode(["status" => "error", "msg" => "Server error: $errstr"]);
    exit;
});

register_shutdown_function(function() {
    $err = error_get_last();
    if ($err) {
        http_response_code(500);
        error_log("Shutdown error: " . print_r($err, true));
        // Attempt to return JSON if possible
        if (!headers_sent()) header('Content-Type: application/json');
        echo json_encode(["status" => "error", "msg" => "Server shutdown: " . ($err['message'] ?? 'unknown')]);
        exit;
    }
});

// Required fields
$required = ['student_id', 'title', 'course', 'concerned', 'description'];
foreach ($required as $r) {
    if (empty($_POST[$r])) {
        echo json_encode(["status" => "error", "msg" => "$r is required."]);
        exit;
    }
}

$student_id = intval($_POST['student_id']);
$title      = trim($_POST['title']);
$course     = trim($_POST['course']);
$concerned  = trim($_POST['concerned']);
$description= trim($_POST['description']);

// Validate student exists and fetch studentName
$check = $conn->prepare("SELECT id, studentName, regNo FROM students WHERE id = ?");
$check->bind_param("i", $student_id);
$check->execute();
$res = $check->get_result();

if ($res->num_rows === 0) {
    echo json_encode(["status" => "error", "msg" => "Student does not exist."]);
    exit;
}

$student = $res->fetch_assoc();
$studentName = trim($student['studentName'] ?? '');

// Handle a single image upload
$imageName = "";

if (!empty($_FILES['image']['name'])) {

    $uploadDir = "../uploads/";

    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $original = $_FILES['image']['name'];
    $tmp      = $_FILES['image']['tmp_name'];

    $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
    $newName = "IMG_" . uniqid() . "." . $ext;

    if (move_uploaded_file($tmp, $uploadDir . $newName)) {
        $imageName = $newName;
    }
}

// Insert complaint (store studentName as well)
$stmt = $conn->prepare("
    INSERT INTO complaints (student_id, studentName, regNo, title, course, concerned, images, description, status, created_at)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Pending', NOW())
");

$stmt->bind_param("isssssss", 
    $student_id,
    $studentName,
    $student['regNo'],
    $title,
    $course,
    $concerned,
    $imageName,
    $description
);

if ($stmt->execute()) {
    echo json_encode(["status" => "success", "msg" => "Complaint submitted successfully"]);
} else {
    echo json_encode(["status" => "error", "msg" => $stmt->error]);
}

exit;
?>
