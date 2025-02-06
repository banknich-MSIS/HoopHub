<?php
session_start();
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
<header class="signup-header">
    <h1>Sign Up for Hoop Hub</h1>
</header>
<body class="signup-page">
    <div class="signup-container">
        <form action="signup_process.php" method="POST">
            <input type="text" name="username" placeholder="Username" required>
            <input type="password" name="password" placeholder="Password" required>
            <input type="email" name="email" placeholder="Email" required>
            <input type="text" name="firstName" placeholder="First Name" required>
            <input type="text" name="middleName" placeholder="Middle Name">
            <input type="text" name="lastName" placeholder="Last Name" required>
            <input type="text" name="phoneNumber" placeholder="Phone Number" required>
            <input type="date" name="dateOfBirth" placeholder="Date of Birth" required>
            <textarea name="userBio" placeholder="Bio (Optional)" rows="3"></textarea>
            <input type="text" name="state" placeholder="State" required>
            <input type="text" name="city" placeholder="City" required>
            <input type="text" name="street" placeholder="Street" required>
            <input type="text" name="zip" placeholder="ZIP Code" required>
            <button type="submit">Sign Up</button>
        </form>
        <a href="login.php">Already have an account? Login</a>
    </div>
</body>
<footer class="signup-footer"> 
    <p>© 2024 Hoop Hub</p>
</footer>
</html>
