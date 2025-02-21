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
</head>
<body>
    <header>
        <nav>
            <ul>
            <div class="hoopHubBtn">
                <li>
                    <a href="home.php">
                        <img src="Images/HoopHubLogo.PNG" alt="HoopHub Logo">
                    </a>
                </li>
            </div>
                <li><a href="courtSearch.php">Find Courts</a></li>
                <li><a href="community.php">Community</a></li>
                <li><a href="userSearch.php">User Search</a></li>
                <li><a href="aboutUs.php">About Us</a></li>
                <li><a href="gameInvite.php">Game Invite</a></li>
                <li><a href="friendsList.php">Friends List</a></li>
            <div class="userAccountBtn">
                <li>
                    <a href="viewProfile.php">
                        <img src="Images/profileIcon.svg" alt="Profile Icon" style="position: absolute; top: 20px; right: 20px;">
                    </a>
                </li>
            </div>
            </ul>
        </nav>
    </header>

    <main>
        <section class="home-intro" id="section1" style="display: flex; align-items: center; padding-top: 250px; 
        padding-left: 75px; padding-right:75px; padding-bottom:200px;">
            <img src="Images/hhlogo.png" alt="Logo with text" style="width: 40%; height: auto; margin-right: 20px; padding-left:100px;">
            <div class="home_text_container">
                <h2 class="home_text" style="font-size: 40px; width: 600px; padding-left: 100px;">
                    Find local courts, connect with players, and take your basketball experience to the next level!
                </h2>
            </div>
        </section>

        <!-- Additional sections for future pages -->
        <section class="taskSuggestions" id="section2">
    <div class="task-item">
        <img src="Images/pingIcon.svg" class="task-icon">
        <button class="taskSuggBtn" onclick="location.href='courtSearch.php'">Find Courts Near You &rarr;</button>
    </div>
    <div class="task-item">
        <img src="Images/connectIcon.svg" class="task-icon">
        <button class="taskSuggBtn" onclick="location.href='userSearch.php'">Connect With Others &rarr;</button>
    </div>
    <div class="task-item">
        <img src="Images/statsIcon.svg" class="task-icon">
        <button class="taskSuggBtn" onclick="location.href='newStat.php'">Record Game Stats &rarr;</button>
    </div>
</section>

        <section class="blank-section" id="section3"></section>
        <section class="blank-section" id="section4"></section>
    </main>

    <footer>
        <p>&copy; 2024 Hoop Hub</p>
    </footer>
</body>
</html>
