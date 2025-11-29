<?php
session_start();

// Destroy the student cookie
if (isset($_COOKIE['student'])) {
    setcookie("student", "", time() - 3600, "/", "", false, true);
}

// Destroy session (optional)
session_unset();
session_destroy();

// Redirect to login page
header("Location: ../index.php");
exit;
?>
