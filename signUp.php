<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

include 'databaseConnect.php';

$error = ""; // Store error messages

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['register'])) {
    $firstName = trim(htmlspecialchars($_POST['firstName']));
    $middleInitial = trim(htmlspecialchars($_POST['middleInitial']));
    $lastName = trim(htmlspecialchars($_POST['lastName']));
    $email = trim(htmlspecialchars($_POST['email']));
    $userPassword = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $phoneNumber = trim(htmlspecialchars($_POST['phoneNumber']));
    $dateOfBirth = trim(htmlspecialchars($_POST['dateOfBirth']));
    $userBio = trim(htmlspecialchars($_POST['userBio']));

    // Default values
    $userTypeID = 1; // Default user type, can be changed as per your schema
    $userName = $email; // Assuming username is same as email, can be modified
    $addressID = NULL; // Assuming you don't have address info yet
    $accountCreatedDate = date("Y-m-d"); // Current date for account creation

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } else {
        $stmt = $conn->prepare("SELECT * FROM User WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $error = "Email already exists.";
        } else {
            // Insert user information into the database
            $stmt = $conn->prepare("INSERT INTO User (userTypeID, userName, userPassword, email, firstName, middleInitial, lastName, phoneNumber, addressID, dateOfBirth, userBio, accountCreatedDate) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            
            // Adjust the data types
            $stmt->bind_param("isssssssssss", 
                $userTypeID, 
                $userName, 
                $userPassword, 
                $email, 
                $firstName, 
                $middleInitial, 
                $lastName, 
                $phoneNumber, 
                $addressID, 
                $dateOfBirth, 
                $userBio, 
                $accountCreatedDate
            );
            
            if ($stmt->execute()) {
                $_SESSION['user'] = $email;
                header("Location: home.php"); // Redirect after successful registration
                exit();
            } else {
                $error = "Error: Could not complete registration.";
            }
        }
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up - Hoop Hub</title>
    <link rel="icon" type="image/x-icon" href="Images\Icons\hoopHubBallLogo.svg">
    <link href="styles2.css" rel="stylesheet">
</head>
<body class="signup-page">
    <header>
        <h1>Hoop Hub Sign Up</h1>
    </header>
    <main class="main-content">
    <div class="signup-container">
        <?php if (!empty($error)) echo "<p style='color:red;'>$error</p>"; ?>
        <form action="signUp.php" method="POST">
            <input type="text" name="firstName" placeholder="First Name" required>
            <input type="text" name="middleInitial" placeholder="Middle Initial" required>
            <input type="text" name="lastName" placeholder="Last Name" required>
            <input type="email" name="email" placeholder="Email" required>
            <input type="password" name="password" placeholder="Password" required>
            <input type="text" name="phoneNumber" placeholder="Phone Number" required>
            
            <div class="dob-container">
                <p class="signup-page">Date of Birth</p>
                <input type="date" name="dateOfBirth" required>
            </div>
            
            <textarea name="userBio" placeholder="Bio (Optional)" rows="3"></textarea>
            <button type="submit" name="register">Sign Up</button>
        </form>
        <div class="separator">
            <span>Already have an account?</span>
        </div>
        <a href="login.php">Login</a>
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
