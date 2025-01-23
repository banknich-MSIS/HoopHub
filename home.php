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
        /* Basic styling for the navbar */
        .navbar {
            display: flex;
            background-color: #f8f9fa;
            padding: 10px;
        }
        .navbar-brand img {
            width: 30px;
            height: 30px;
        }
        .navbar-nav {
            display: flex;
            list-style: none;
            padding: 0;
            margin: 0;
        }
        .nav-item {
            position: relative;
            margin-right: 20px;
        }
        .nav-link {
            text-decoration: none;
            color: #000;
            padding: 5px 10px;
        }
        .nav-link:hover {
            background-color: #e2e6ea;
        }
        .dropdown-menu {
            display: none;
            position: absolute;
            top: 100%;
            left: 0;
            background-color: #fff;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            z-index: 1000;
        }
        .dropdown-item {
            padding: 10px;
            text-decoration: none;
            color: #000;
            display: block;
        }
        .dropdown-item:hover {
            background-color: #e2e6ea;
        }
        .nav-item:hover .dropdown-menu {
            display: block;
        }
    </style>
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="navbar">
        <a class="navbar-brand" href="#">
            <img src="path/to/your/logo.png" alt="Logo">
            Navbar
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
</html>