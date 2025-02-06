<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    // If not logged in, redirect to login page
    header("Location: login.php");
    exit(); // Ensure no further code is executed after redirect
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Home</title>
    <link rel="icon" type="image/x-icon" href="Images\HoopHubLogo.PNG">
    <link href="styles.css" rel="stylesheet">
</head>
<body>
   <header>
    <nav>
        <ul>
            <li><a href="home.php"><img src="Images\HoopHubLogo.PNG" alt="Logo" 
            style="width: 50px; height: auto; position: absolute; top: 15px; left: 15px;"></li></a>
            <li><a href="courtSearch.php">Find Courts</a></li>
            <li><a href="community.php">Community</a></li>
            <li><a href="userSearch.php">User Search</a></li>
            <li><a href="team.php">About Us</a></li>
            <li style="float: right;"><a href="login.php">Login</a></li>
        </ul>
    </nav>
    </header>
    <div style="display: flex; align-items: center; padding-top: 150px; padding-left: 150px;">
        <img src="Images\hhlogo.png" alt="logo with text" style="width: 40%; height: auto; margin-right: 20px;">
        <div class="home_text_container">
            <h2 class="home_text" style="width:250px; margin:0;">
                Find local courts, connect with players, and take your basketball experience to the next level!
            </h2>
        </div>
</div>
<footer> 
        <p>© 2024 Hoop Hub</p>
    </footer>
</body>
</html>
