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

                // Redirect to the last visited page or home.php
                $redirect_url = $_SESSION['last_page'] ?? 'home.php';
                unset($_SESSION['last_page']);

                $success = true;
                echo json_encode(['success' => $success, 'redirect' => $redirect_url]);
                exit();
            } else {
                $error = "Incorrect password.";
            }
        } else {
            $error = "No account found with that email.";
        }
    }
}

// Log error to browser console & server logs
error_log("Login failed: " . $error);
echo json_encode(['success' => $success, 'error' => $error]);
exit();
