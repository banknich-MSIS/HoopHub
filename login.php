<?php
session_start();
include 'databaseConnect.php'; // Database connection

$error = ""; // Store error messages
$success = false; // Indicate success
$redirect_url = $_SESSION['last_page'] ?? 'home.php'; // Default redirect URL

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['login'])) {
    $email = trim($_POST['email']);
    $userPassword = $_POST['password'];

    // Validate input
    if (empty($email) || empty($userPassword)) {
        $error = "Email and password are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } else {
        // Fetch user from database
        $stmt = $conn->prepare("SELECT userID, userPassword, userTypeID FROM User WHERE email = ?");
        if (!$stmt) {
            $error = "Database error: " . $conn->error;
        } else {
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                $user = $result->fetch_assoc();

                // Debugging output: Display the hashed password and the submitted password
                error_log("Stored password hash: " . $user['userPassword']); // Log the stored password hash
                error_log("Submitted password: " . $userPassword); // Log the submitted password

                // Check if password is correct
                if (password_verify($userPassword, $user['userPassword'])) {
                    // Set session variables
                    $_SESSION['user'] = [
                        'userID' => $user['userID'],
                        'userTypeID' => $user['userTypeID']
                    ];

                    $success = true;
                } else {
                    $error = "Incorrect password.";
                }
            } else {
                $error = "No account found with that email.";
            }

            $stmt->close();
        }
    }
}

// Log error to server logs
if (!empty($error)) {
    error_log("Login failed: " . $error);
}

// Return JSON response
header('Content-Type: application/json'); // Ensure the response is JSON
echo json_encode([
    'success' => $success,
    'error' => $error,
    'redirect' => $success ? $redirect_url : null // Only include redirect URL on success
]);
exit();
