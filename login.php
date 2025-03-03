<?php
session_start();
include 'databaseConnect.php';

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['email'])) {
    $email = trim($_POST['email']);
    $userPassword = $_POST['password'];

    // Debugging: Log the input data
    error_log("Email: $email, Password: $userPassword");

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } else {
        $stmt = $conn->prepare("SELECT userID, userPassword, userTypeID FROM User WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            if (password_verify($userPassword, $user['userPassword'])) {
                $_SESSION['user'] = array('userID' => $user['userID'], 'userTypeID' => $user['userTypeID']);
                // Debugging: Log the session data
                error_log("Session data: " . print_r($_SESSION, true));
                echo json_encode(["success" => true, "redirect" => $_SESSION['last_page'] ?? "home.php"]);
                exit();
            } else {
                $error = "Incorrect password.";
            }
        } else {
            $error = "No account found with that email.";
        }
    }
}

// Debugging: Log the error
error_log("Login error: $error");
echo json_encode(["success" => false, "error" => $error]);
$conn->close();
