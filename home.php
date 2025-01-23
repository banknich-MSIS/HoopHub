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
        <nav>
            <ul>
                <li><a href="index.php">Find Courts</a></li>
                <li><a href="team.php">Community</a></li>
                <li><a href="project.php">Statistics</a></li>
            </ul>
        </nav>
    </header>

    <!-- Navigation Bar -->
    <nav class="navbar">
        <a class="navbar-brand" href="#">
            <img src="Images\IconOnly_Transparent.png" alt="Logo" style="width: 50px; height: auto; position: absolute; top: 10px; left: 10px;">
        </a>
        <ul class="navbar-nav">
            <li class="nav-item">
                <a class="nav-link" href="#">Find Courts</a>
                <div class="dropdown-menu">
                    <a class="dropdown-item" href="#">Action</a>
                    <a class="dropdown-item" href="#">Another action</a>
                    <a class="dropdown-item" href="#">Something else here</a>
                </div>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="#">Community</a>
                <div class="dropdown-menu">
                    <a class="dropdown-item" href="#">Action</a>
                    <a class="dropdown-item" href="#">Another action</a>
                    <a class="dropdown-item" href="#">Something else here</a>
                </div>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="#">Statistics</a>
                <div class="dropdown-menu">
                    <a class="dropdown-item" href="#">Action</a>
                    <a class="dropdown-item" href="#">Another action</a>
                    <a class="dropdown-item" href="#">Something else here</a>
                </div>
            </li>
            <li class="nav-item">
                <a class="nav-link disabled" href="#" tabindex="-1" aria-disabled="true">Disabled</a>
            </li>
        </ul>
    </nav>

    <!-- Your existing content -->
    <!-- ...existing code... -->
</body>
<footer> 
        <p>© 2024 Hoop Hub</p>
    </footer>
</html>