<?php
session_start();
include 'databaseConnect.php'; // Create a separate file for database connection

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['register'])) {
    $fname = htmlspecialchars($_POST['firstName']);
    $mInitial = htmlspecialchars($_POST['middleInitial']);
    $lname = htmlspecialchars($_POST['lastName']);
    $email = htmlspecialchars($_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $phone = htmlspecialchars($_POST['phoneNumber']);
    $dob = htmlspecialchars($_POST['dateOfBirth']);
    $bio = htmlspecialchars($_POST['userBio']);

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        die("Invalid email format");
    }

    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        die("Email already exists");
    } else {
        $stmt = $conn->prepare("INSERT INTO users (fname, mInitial, lname, email, password, phone, dob, bio) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssssss", $fname, $mInitial, $lname, $email, $password, $phone, $dob, $bio);
        if ($stmt->execute()) {
            $_SESSION['user'] = $email;
            header("Location: home.php"); // Redirect to dashboard
            exit();
        } else {
            die("Error: Could not complete registration");
        }
    }
}

mysqli_close($conn);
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
        <form action="signUp.php" method="POST">
            <input type="text" name="firstName" placeholder="First Name" required>
            <input type="text" name="middleInitial" placeholder="Middle Initial" required>
            <input type="text" name="lastName" placeholder="Last Name" required>
            <input type="email" name="email" placeholder="Email" required>
            <input type="password" name="password" placeholder="Password" required>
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
