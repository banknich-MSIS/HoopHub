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
    <title>Community</title>
    <link rel="icon" type="image/x-icon" href="Images\Icons\hoopHubBallLogo.svg">
    <link href="styles2.css" rel="stylesheet">
    <script>
      function onSignIn(googleUser) {
        var profile = googleUser.getBasicProfile();
        console.log('ID: ' + profile.getId()); // Do not send to your backend! Use an ID token instead.
        console.log('Name: ' + profile.getName());
        console.log('Image URL: ' + profile.getImageUrl());
        console.log('Email: ' + profile.getEmail()); // This is null if the 'email' scope is not present.
        
        // You can also send the ID token to your server for further processing
        var id_token = googleUser.getAuthResponse().id_token;
        console.log('ID Token: ' + id_token);
      }

      function signOut() {
        var auth2 = gapi.auth2.getAuthInstance();
        auth2.signOut().then(function () {
          console.log('User signed out.');
        });
      }
    </script>
</head>
<body>
    
<header>
    <nav>
        <!-- Mobile-Specific Elements -->
        <div class="mobile-nav">
            <!-- Hamburger Menu Icon -->
            <div class="hamburger" onclick="toggleNav()">☰</div>
            
            <!-- HoopHub Text (Centered) -->
            <div class="hoop-hub-text">
                <a href="home.php"><img src="Images/Icons/hoopHubBallLogo.svg" alt="HoopHub Logo">Hoop Hub</a>
            </div>
            
            <!-- User Icon -->
            <div class="user-icon">
                <a href="myProfile.php"><img src="Images/Icons/profileIcon.svg" alt="User Icon"></a>
            </div>
        </div>
        
        <!-- Navbar Links -->
        <ul id="nav-links">
        <li>
                <a href="home.php" class="hoop-hub-button">
                    <span class="icon"><img src="Images/Icons/hoopHubBallLogo.svg" alt="HoopHub Logo"></span>
                    <span class="text">Home</span>
                </a>
            </li>
            <li><a href="courtSearch.php">Find Courts</a></li>
            <li><a href="home.php">Community</a></li>
            <li><a href="userSearch.php">User Search</a></li>
            <li><a href="aboutUs.php">About Us</a></li>
            <li><a href="gameInvite.php">Game Invite</a></li>
            <li><a href="friendsList.php">Friends List</a></li>
            <li>
                <a href="myProfile.php" class="user-account-button">
                    <span class="icon"><img src="Images/Icons/profileIcon.svg" alt="Profile Icon"></span>
                </a>
            </li>
        </ul>
    </nav>
</header>

   <main class="main-content"> 
    <div>
        <img src="Images\hhlogo.png" alt="logo with text">
        <div class="home_text_container">
            <h2 class="home_text">
                Find local courts, connect with players, and take your basketball experience to the next level!
            </h2>
        </div>
</div>
    </main>
    <footer>
    <div class="banner"></div>
    <div class="footer-content">
        <div class="footer-column">
            <h3>Company</h3>
            <ul>
                <li><a href="aboutUs.php">About Us</a></li>
                <li><a href="#">Careers</a></li>
                <li><a href="#">Partnerships</a></li>
            </ul>
        </div>
        <div class="footer-column">
            <h3>Social</h3>
            <ul>
                <li><a href="#">Twitter</a></li>
                <li><a href="#">Facebook</a></li>
                <li><a href="#">Instagram</a></li>
            </ul>
        </div>
        <div class="footer-column">
            <h3>Resources</h3>
            <ul>
                <li><a href="#">Blog</a></li>
                <li><a href="#">FAQ's</a></li>
                <li><a href="#">Support</a></li>
            </ul>
        </div>
        <div class="footer-column">
            <h3>Legal</h3>
            <ul>
                <li><a href="#">Terms</a></li>
                <li><a href="#">Privacy</a></li>
            </ul>
        </div>
    </div>
    <div class="footer-bottom">
        <p>&copy; 2024 Hoop Hub. All rights reserved.</p>
    </div>
</footer>
</body>
</html>