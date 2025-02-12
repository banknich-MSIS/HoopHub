<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php"); // Redirect to login if not logged in
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Home</title>
    <link rel="icon" type="image/x-icon" href="Images/HoopHubLogo.PNG">
    <link href="styles.css" rel="stylesheet">
    <style>
        #map {
            position: relative;
            height: 600px;
            width: 75%;
            margin-top: 20px;
            margin-left: auto;
            margin-right: auto;
            border-radius: 10px;
            border: 2px solid #AA3509;
        }
        .add-court-btn {
            position: absolute;
            bottom: 20px;
            left: 20px;
            background-color: #AA3509;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            z-index: 1000;
        }
    </style>
</head>
<body>
    <header>
        <nav>
            <ul>
                <li>
                    <a href="home.php">
                        <img src="Images/HoopHubLogo.PNG" alt="HoopHub Logo" style="position: absolute; top: 20px; left: 20px;">
                    </a>
                </li>
                <li><a href="courtSearch.php">Find Courts</a></li>
                <li><a href="community.php">Community</a></li>
                <li><a href="userSearch.php">User Search</a></li>
                <li><a href="aboutUs.php">About Us</a></li>
                <li>
                    <a href="home.php">
                        <img src="Images/profileIcon.svg" alt="Profile Icon" style="position: absolute; top: 23px; right: 20px;">
                    </a>
                </li>
            </ul>
        </nav>
    </header>

    <main>
        <section class="home-intro" style="display: flex; align-items: center; padding-top: 150px; padding-left: 150px;">
            <img src="Images/hhlogo.png" alt="Logo with text" style="width: 40%; height: auto; margin-right: 20px;">
            <div class="home_text_container">
                <h2 class="home_text" style="font-size: 40px; width: 600px; padding-left: 100px;">
                    Find local courts, connect with players, and take your basketball experience to the next level!
                </h2>
            </div>
        </section>

        <!-- Map Container -->
        <div id="map">
            <button class="add-court-btn" onclick="location.href='addCourt.php'">Add a Court</button>
        </div>

        <!-- Additional sections for future pages -->
        <section class="blank-section" id="section1"></section>
        <section class="blank-section" id="section2"></section>
        <section class="blank-section" id="section3"></section>
    </main>

    <footer>
        <p>&copy; 2024 Hoop Hub</p>
    </footer>
</body>
</html>
