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
    <link rel="icon" type="image/x-icon" href="Images\HoopHubLogo.PNG">
    <link href="styles.css" rel="stylesheet">
    <!-- Google Platform Library -->
    <script src="https://apis.google.com/js/platform.js" async defer></script>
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
    <div style="display: flex; align-items: center; padding-top: 150px; padding-left: 150px;">
        <img src="Images\hhlogo.png" alt="logo with text" style="width: 40%; height: auto; margin-right: 20px;">
        <div class="home_text_container">
            <h2 class="home_text" style="width:250px; margin:0;">
                Find local courts, connect with players, and take your basketball experience to the next level!
            </h2>
        </div>
    </div>
    <!-- Google Sign-In button -->
    <div class="g-signin2" data-onsuccess="onSignIn"></div>
</div>
<footer> 
        <p>© 2024 Hoop Hub</p>
    </footer>
</body>
</html>