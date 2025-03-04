<?php
session_start();
include 'databaseConnect.php'; // Database connection

// Debugging: Log the start of the script
error_log("Login script started.");

$error = ""; // Store error messages
$success = false; // Indicate success

// Read JSON data from the request body
$input = json_decode(file_get_contents("php://input"), true);

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($input['email']) && isset($input['password'])) {
    // Debugging: Log that a POST request was received
    error_log("POST request received for login.");

    $email = trim($input['email']);
    $userPassword = $input['password'];

    // Debugging: Log the submitted email and password
    error_log("Submitted email: " . $email);
    error_log("Submitted password: " . $userPassword);

    // Validate input
    if (empty($email) || empty($userPassword)) {
        $error = "Email and password are required.";
        // Debugging: Log validation error
        error_log("Validation error: " . $error);
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
        // Debugging: Log validation error
        error_log("Validation error: " . $error);
    } else {
        // Debugging: Log that input validation passed
        error_log("Input validation passed.");

        // Fetch user from database
        $sql = "SELECT userID, userPassword, userTypeID FROM User WHERE email = ?";
        $stmt = $conn->prepare($sql);

        if (!$stmt) {
            $error = "Database error: " . $conn->error;
            // Debugging: Log database preparation error
            error_log("Database preparation error: " . $error);
        } else {
            // Debugging: Log that the SQL statement was prepared successfully
            error_log("SQL statement prepared successfully: " . $sql);

            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();

            // Debugging: Log the number of rows returned
            error_log("Number of rows returned: " . $result->num_rows);

            if ($result->num_rows > 0) {
                $user = $result->fetch_assoc();

                // Debugging: Log the fetched user data
                error_log("Fetched user data: " . print_r($user, true));

                // Debugging: Log the stored password hash and submitted password
                error_log("Stored password hash: " . $user['userPassword']);
                error_log("Submitted password: " . $userPassword);

                // Check if password is correct
                if (password_verify($userPassword, $user['userPassword'])) {
                    // Debugging: Log that the password is correct
                    error_log("Password verification successful.");

                    // Set session variables
                    $_SESSION['user'] = [
                        'userID' => $user['userID'],
                        'userTypeID' => $user['userTypeID']
                    ];

                    // Debugging: Log that session variables were set
                    error_log("Session variables set: " . print_r($_SESSION['user'], true));

                    $success = true;
                } else {
                    $error = "Incorrect password.";
                    // Debugging: Log password verification failure
                    error_log("Password verification failed: " . $error);
                }
            } else {
                $error = "No account found with that email.";
                // Debugging: Log that no user was found
                error_log("No account found with email: " . $email);
            }

            $stmt->close();
        }
    }
} else {
    // Debugging: Log that no POST request was received
    error_log("No POST request received or missing email/password in JSON.");
}

// Log error to server logs
if (!empty($error)) {
    error_log("Login failed: " . $error);
} else {
    // Debugging: Log that no errors occurred
    error_log("No errors occurred during login.");
}

// Debugging: Log the final success status
error_log("Login success status: " . ($success ? "true" : "false"));

// Return JSON response
header('Content-Type: application/json'); // Ensure the response is JSON
echo json_encode([
    'success' => $success,
    'error' => $error,
    'redirect' => $success ? ($_SESSION['last_page'] ?? 'home.php') : null // Only include redirect URL on success
]);

// Debugging: Log the JSON response being sent
error_log("JSON response sent: " . json_encode([
    'success' => $success,
    'error' => $error,
    'redirect' => $success ? ($_SESSION['last_page'] ?? 'home.php') : null
]));

exit();
