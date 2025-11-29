<?php
require_once "../php/adminlogin.php";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Portal | Login</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="admin-page">
    <div class="login-page">
        <form id="adminLoginForm" class="login-form admin-login-form" novalidate autocomplete="off">
            <h1>Admin Login</h1>

            <div id="adminErrorAlert" class="alert hidden" role="alert" aria-live="assertive"></div>

            <label for="adminEmail">Email Address</label>
            <input type="email" id="adminEmail" name="email" placeholder="admin@university.edu" required>

            <label for="adminPassword">Password</label>
            <input type="password" id="adminPassword" name="password" placeholder="Enter your password" required>

            <button type="submit">Login</button>
        </form>
    </div>

    <script src="../assets/js/main.js"></script>
</body>
</html>