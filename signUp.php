<?php
session_start();

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up - Hoop Hub</title>
    <link rel="icon" type="image/x-icon" href="Images/HoopHubLogo.PNG">
    <link href="styles.css" rel="stylesheet">
</head>
<header>
    <h1>Sign Up for Hoop Hub</h1>
</header>

<body class="signup-page">
    <div class="signup-container">
        <form action="signup_process.php" method="POST">
            <input type="text" name="username" placeholder="Username" required>
            <input type="password" name="password" placeholder="Password" required>
            <input type="email" name="email" placeholder="Email" required>
            <input type="phone" name="phone" placeholder="(111) 222-3333" required>
            <input type="text" name="firstName" placeholder="First Name" required>
            <input type="text" name="middleInitial" placeholder="Middle Initial" required>
            <input type="text" name="lastName" placeholder="Last Name" required>
            <input type="text" name="phoneNumber" placeholder="Phone Number" required>
            <p class="signup-page">Date of Birth</p>
            <input type="date" name="dateOfBirth" placeholder="Date of Birth" required>
            <textarea name="userBio" placeholder="Bio (Optional)" rows="3"></textarea>
            <button type="submit">Sign Up</button>
        </form>
        <a href="login.php">Already have an account? Login</a>
    </div>
</body>
<footer> 
    <p>© 2024 Hoop Hub</p>
</footer>
</html>
