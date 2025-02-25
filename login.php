<?php
session_start();

include 'databaseConnect.php'; // Database connection

$error = ""; // Store error messages

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['login'])) {
    $email = trim(htmlspecialchars($_POST['email']));
    $userPassword = $_POST['password'];

    $stmt = $conn->prepare("SELECT * FROM User WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        if (password_verify($userPassword, $user['userPassword'])) {  // Ensure correct field name here
            $_SESSION['user'] = $email;
            header("Location: home.php"); // Redirect to home page
            exit();
        } else {
            $error = "Incorrect password.";
        }
    } else {
        $error = "No account found with that email.";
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
    <link rel="icon" type="image/x-icon" href="Images/HoopHubLogo.PNG">
    <link href="styles.css" rel="stylesheet">
    <style>
        /* General Page Styling */
        body {
            font-family: Arial, sans-serif;
            background-color: #FFF0BF;
            margin: 0;
            padding: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            height: 100vh;
        }

        header {
            text-align: center;
            background-color: #F0D57D;
            color: white;
            width: 100%;
            position: absolute;
            top: 0;
            left: 0;
        }
        /* Form Styling */
        form {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
    </style>
</head>
<body>
    <header>
        <h1>Thank You for Choosing Hoop Hub!</h1>
    </header>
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
    <footer>
        <p>© 2024 Hoop Hub</p>
    </footer>
    <script>
function adjustFooter() {
    var docHeight = document.documentElement.offsetHeight;
    var winHeight = window.innerHeight;
    var footer = document.querySelector('footer');
    
    if (docHeight < winHeight) {
        footer.classList.add('sticky');
    } else {
        footer.classList.remove('sticky');
    }
}

window.addEventListener('load', adjustFooter);
window.addEventListener('resize', adjustFooter);
</script>

</body>
</html>
