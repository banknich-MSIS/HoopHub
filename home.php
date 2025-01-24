<?php
session_start();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Home</title>
    <link href="styles.css" rel="stylesheet">
    <style>

        </style>
</head>
<body>
    <header>
        <nav>
            <ul>
            <li>
            <img src="Images\HoopHubLogo.PNG" alt="Logo" style="width: 50px; height: auto; position: absolute; top: 15px; left: 15px;">
                </li>
                <li><a href="index.php">Find Courts</a></li>
                <li><a href="team.php">Community</a></li>
                <li><a href="project.php">Statistics</a></li>
                <li style="float: right;"><a href="login.php">Login</a></li>
            </ul>
        </nav>
    </header>
    <img src="hhlogo.png" alt="logo with text" style="width: 100%; height: auto;">
<h2 class="home_text">
    Find local courts, connect with players, and take your basketball experience to the next level!
<style>
    .dropdown {
        position: relative;
        display: inline-block;
    }

    .dropdown-content {
        display: none;
        position: absolute;
        background-color: #f9f9f9;
        min-width: 160px;
        box-shadow: 0px 8px 16px 0px rgba(0,0,0,0.2);
        z-index: 1;
    }

    .dropdown:hover .dropdown-content {
        display: block;
    }

    .dropdown:hover .arrow {
        transform: rotate(180deg);
    }

    .arrow {
        display: inline-block;
        margin-left: 5px;
        transition: transform 0.3s;
    }
</style>

<header>
    <nav>
        <ul>
            <li>
                <img src="Images\HoopHubLogo.PNG" alt="Logo" style="width: 50px; height: auto; position: absolute; top: 15px; left: 15px;">
            </li>
            <li class="dropdown">
                <a href="index.php">Find Courts <span class="arrow">▼</span></a>
                <div class="dropdown-content">
                    <!-- Add dropdown items here -->
                </div>
            </li>
            <li class="dropdown">
                <a href="team.php">Community <span class="arrow">▼</span></a>
                <div class="dropdown-content">
                    <!-- Add dropdown items here -->
                </div>
            </li>
            <li class="dropdown">
                <a href="project.php">Statistics <span class="arrow">▼</span></a>
                <div class="dropdown-content">
                    <!-- Add dropdown items here -->
                </div>
            </li>
            <li style="float: right;"><a href="login.php">Login</a></li>
        </ul>
    </nav>
</header>
</h2>
</body>
<footer> 
        <p>© 2024 Hoop Hub</p>
    </footer>
</html>