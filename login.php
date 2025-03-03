<?php
session_start();

include 'databaseConnect.php'; // Database connection

$error = ""; // Store error messages
$success = false; // Indicate success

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
                $_SESSION['user'] = [
                    'userID' => $user['userID'],
                    'userTypeID' => $user['userTypeID']
                ];

                // Debugging: Log session data to check if it's being set
                error_log("Session Data After Login: " . print_r($_SESSION, true));

                // Redirect to the last visited page or home.php
                if (isset($_SESSION['last_page'])) {
                    $redirect_url = $_SESSION['last_page'];
                    unset($_SESSION['last_page']); // Clear the last page after use
                } else {
                    $redirect_url = 'home.php';
                }

                $success = true;

                // If using AJAX, return JSON response
                if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
                    echo json_encode(['success' => $success, 'redirect' => $redirect_url]);
                } else {
                    // If not an AJAX request, redirect directly
                    header("Location: $redirect_url");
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

// Debugging: Log error messages
if (!$success) {
    error_log("Login Error: $error");
}

// Send JSON response for AJAX requests
echo json_encode(['success' => $success, 'error' => $error]);
exit();
