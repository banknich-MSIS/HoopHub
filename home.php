<?php
session_start();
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
            <li>
                <img src="Images\HoopHubLogo.PNG" alt="Logo" style="width: 50px; height: auto; position: absolute; top: 15px; left: 15px;">
            </li>
            <li class="dropdown">
                <a href="courtSearch.php">Find Courts <span class="arrow"></span></a>
                <div class="dropdown-content">
                    <!-- Add dropdown items here -->
                </div>
            </li>
            <li class="dropdown">
                <a href="#" class="dropdown-toggle">Community <span class="arrow"></span></a>
                <ul class="dropdown-menu">
                    <li><a href="userSearch.php">User Search</a></li>
                    <li><a href="team.php">About Us</a></li>
                </ul>
            </li>
            <li class="dropdown">
                <a href="project.php">Statistics <span class="arrow"></span></a>
                <div class="dropdown-content">
                    <!-- Add dropdown items here -->
                </div>
            </li>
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
</div>
<footer> 
        <p>© 2024 Hoop Hub</p>
    </footer>
</body>
</html>
