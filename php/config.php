<?php
// config.php
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "studentcomplaintsystem";

// Create connection
$conn = new mysqli($host, $user, $pass, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Always use UTF-8
$conn->set_charset("utf8");
?>
