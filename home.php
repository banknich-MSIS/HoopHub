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
            <li>
                <img src="Images\HoopHubLogo.PNG" alt="Logo" style="width: 50px; height: auto; position: absolute; top: 15px; left: 15px;">
            </li>
            <li class="dropdown">
                <a href="courtSearch.php">Find Courts <span class="arrow"></span></a>
            </li>
            <li class="dropdown">
                <a href="#" class="dropdown-toggle">Community <span class="arrow"></span></a>
                <ul class="dropdown-menu">
                    <li><a href="userSearch.php">User Search</a></li>
                    <li><a href="team.php">About Us</a></li>
                    <li><a href="team.php">Programs & Events Near You</a></li>
                </ul>
            </li>
            <li class="dropdown">
                <a href="project.php">Statistics <span class="arrow"></span></a>
                <div class="dropdown-content">
                <li><a href="team.php">My Stats</a></li>
                <li><a href="team.php">Team Stats</a></li>
                <li><a href="team.php">Record New Game</a></li>
                </div>
            </li>
            <!-- Updated login link to trigger Google Sign-In popup -->
            <li style="float: right;"><a href="#" onclick="gapi.auth2.getAuthInstance().signIn();">Login</a></li>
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
