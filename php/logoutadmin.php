<?php
session_start();

// Destroy the student cookie
if (isset($_COOKIE['administration'])) {
    setcookie("administration", "", time() - 3600, "/", "", false, true);
}

// Destroy session (optional)
session_unset();
session_destroy();

// Redirect to login page
header("Location: ../admin/login.php");
exit;
?>
