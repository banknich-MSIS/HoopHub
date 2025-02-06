<?php
session_start();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Hoop Hub</title>
    <link rel="icon" type="image/x-icon" href="Images/HoopHubLogo.PNG">
    <link href="styles.css" rel="stylesheet">
    <style>
        
    </style>
</head>
<header>
<h1>Hoop Hub Login</h1>
</header>
<body>
    <div class="login-container">
        <form action="login_process.php" method="POST">
            <input type="text" name="username" placeholder="Username" required>
            <input type="password" name="password" placeholder="Password" required>
            <button type="submit">Login</button>
        </form>
        <a href="signUp.php">Don't have an account? Sign Up</a>
    </div>
</body>
<footer> 
        <p>© 2024 Hoop Hub</p>
    </footer>
</html>