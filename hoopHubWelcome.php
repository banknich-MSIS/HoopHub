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
    <title>Project Landing Page</title>
    <link rel="icon" type="image/x-icon" href="Images\HoopHubLogo.PNG">
    <link rel="stylesheet" href="styles.css">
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
                <li><a href="aboutUs.php">About Us</a></li>
                <li><a href="projectInfo.php">About The Project</a></li>
                <li><a href="home.php">Hoop Hub Home</a></li>
                <li>
                    <a href="viewProfile.php">
                        <img src="Images/profileIcon.svg" alt="Profile Icon" style="position: absolute; top: 20px; right: 20px;">
                    </a>
                </li>
            </ul>
        </nav>
    </header>

    <h1>Welcome to Our Project!</h1>
    
    <main>
        <section>
            <h2>Welcome to Hoop Hub!</h2>
            <p>Our project aims to solve the challenge of finding a suitable basketball court to play on with others. 
                Hoop Hub connects basketball players with the resources they need to play the game they love. 
                From discovering nearby courts to organizing pick-up games and building connections with other players, 
                our platform makes it easier to enjoy basketball and strengthen community bonds. 
                Whether you're a casual player or a seasoned athlete, Hoop Hub ensures everyone has a place to play and belong.</p>
        </section>
        
        <section class="cta">
            <h2>Join the Hoop Hub Community Today!</h2>
            <p>Basketball is more than just a game—it's a way to connect, build relationships, and stay active. But finding the right court, meeting other players, and organizing games shouldn’t be a challenge. That’s where Hoop Hub comes in.</p>
            <p>Whether you're looking for a casual pick-up game, a competitive match, or a coach to help you improve your skills, Hoop Hub connects you with the resources you need. From discovering nearby courts to organizing games, we’re making basketball more accessible and helping players like you connect.</p>
        </section>
    </main>
    <footer> 
        <p>© 2024 Hoop Hub</p>
    </footer>
</body>
</html>
