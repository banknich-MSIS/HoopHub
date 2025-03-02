<?php
session_start();

include 'databaseConnect.php'; // Database connection

$error = ""; // Store error messages

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['login'])) {
    $email = trim($_POST['email']);
    $userPassword = $_POST['password'];

    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } else {
        // Fetch user from database
        $stmt = $conn->prepare("SELECT userID, userPassword, userTypeID FROM User WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            if (password_verify($userPassword, $user['userPassword'])) {
                // Set session variables
                $_SESSION['user'] = array('userID' => $user['userID'], 'userTypeID' => $user['userTypeID']);

                // Redirect to the last visited page or home.php
                if (isset($_SESSION['last_page'])) {
                    $redirect_url = $_SESSION['last_page'];
                    unset($_SESSION['last_page']); // Clear the last page after use
                    header("Location: $redirect_url");
                } else {
                    header("Location: home.php");
                }
                exit();
            } else {
                $error = "Incorrect password.";
            }
        } else {
            $error = "No account found with that email.";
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
    <title>Login - Hoop Hub</title>
    <link rel="icon" type="image/x-icon" href="Images\Icons\hoopHubBallLogo.svg">
    <link href="styles2.css" rel="stylesheet">
</head>

<body>
    <header>
        <h1>Thank You for Choosing Hoop Hub!</h1>
    </header>
    <main class="main-content">
        <div class=login-welcome-text>
            <h2>Please Login or Sign Up to Continue.</h2>
        </div>
        <div class="login-container">
            <?php if (!empty($error)) echo "<p style='color:red;'>$error</p>"; ?>
            <form action="login.php" method="POST">
                <input type="email" name="email" placeholder="Email" required>
                <input type="password" name="password" placeholder="Password" required>
                <button type="submit" name="login">Login</button>
            </form>
            <div class="separator">
                <span>Don't have an account?</span>
            </div>
            <a href="signUp.php">Sign Up</a>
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