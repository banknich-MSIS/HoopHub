<?php
session_start(); // Start the session to store the Google login data
// Include the Google API client library
require_once 'vendor/autoload.php';

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Create a Google client instance
$client = new Google_Client();
$client->setClientId('59582422321-nlhsjstn1eec24m76ktkj80voac1slis.apps.googleusercontent.com');  
$client->setClientSecret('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');  
$client->setRedirectUri('https://cgi.luddy.indiana.edu/~team44/callback.php'); // Your redirect URI
$client->addScope("email");  // Request email scope for user data

// Generate the Google login URL
$loginUrl = $client->createAuthUrl();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Hoop Hub</title>
    <link rel="icon" type="image/x-icon" href="Images/HoopHubLogo.PNG">
    <link href="styles.css" rel="stylesheet">
</head>
<header>
    <h1>Hoop Hub Login</h1>
</header>
<body>
    <!-- Button for Google Login -->
    <a href="<?= htmlspecialchars($loginUrl) ?>"><button>Login with Google</button></a>

    <!-- Regular Login Form -->
    <div class="login-container">
        <form action="login_process.php" method="POST">
            <input type="text" name="username" placeholder="Username" required>
            <input type="password" name="password" placeholder="Password" required>
            <button type="submit">Login</button>
        </form>
        <a href="signUp.php">Don't have an account? Sign Up</a>
    </div>
</body>
<footer> 
    <p>© 2024 Hoop Hub</p>
</footer>
</html>
