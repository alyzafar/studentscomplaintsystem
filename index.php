<?php
require_once "./php/login.php";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Students Complaint System | Login</title>
    <link rel="stylesheet" href="./assets/css/style.css">
</head>
<body>
    <div class="login-page">
        <form id="loginForm" class="login-form" novalidate autocomplete="off">
            <h1>Student Login</h1>

            <div id="errorAlert" class="alert hidden" role="alert" aria-live="assertive"></div>

            <label for="regNo">Registration Number</label>
            <input type="text" id="regNo" name="regNo" placeholder="2022-KIU-BS1234" pattern="\d{4}-KIU-[A-Za-z]{2}\d{4}" required>

            <label for="password">Password</label>
            <input type="password" id="password" name="password" placeholder="Enter your password" required>

            <button type="submit">Login</button>
        </form>
    </div>

    <script src="./assets/js/main.js"></script>
</body>
</html>