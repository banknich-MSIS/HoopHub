<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1)
include 'databaseConnect.php'; // Use a separate file for database connection

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['login'])) {
    $email = htmlspecialchars($_POST['email']);
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password'])) {
            $_SESSION['user'] = $email;
            header("Location: home.php"); // Redirect to dashboard
            exit();
        } else {
            die("Incorrect password");
        }
    } else {
        die("No account found with that email");
    }
}

mysqli_close($conn);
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
    <!-- Regular Login Form -->
    <div class="login-container">
        <form action="login.php" method="POST">
            <input type="email" name="email" placeholder="Email" required>
            <input type="password" name="password" placeholder="Password" required>
            <button type="submit" name="login">Login</button>
        </form>
        <a href="signUp.php">Don't have an account? Sign Up</a>
    </div>
</body>
<footer> 
    <p>© 2024 Hoop Hub</p>
</footer>
</html>
