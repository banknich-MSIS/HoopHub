<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php"); // Redirect to login if not logged in
    exit();
}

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
</head>
<body>
    <header>
        <h1>Hoop Hub Login</h1>
    </header>
    <div class="login-container">
        <?php if (!empty($error)) echo "<p style='color:red;'>$error</p>"; ?>
        <form action="login.php" method="POST">
            <input type="email" name="email" placeholder="Email" required>
            <input type="password" name="password" placeholder="Password" required>
            <button type="submit" name="login">Login</button>
        </form>
        <a href="signUp.php">Don't have an account? Sign Up</a>
    </div>
    <footer>
        <p>© 2024 Hoop Hub</p>
    </footer>
</body>
</html>
