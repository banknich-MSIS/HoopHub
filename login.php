<?php
session_start();
// Add this right after session_start()
error_log("Session ID at login start: " . session_id());
error_log("Existing session data: " . print_r($_SESSION, true));

// After setting session variables
error_log("New session data: " . print_r($_SESSION, true));
header("X-Session-ID: " . session_id()); // Add to response headers

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Set the response header to JSON
header('Content-Type: application/json');

// Log the received POST data
error_log("Login attempt - POST data: " . print_r($_POST, true));

// Database connection
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    error_log("Database connection failed: " . mysqli_connect_error());
    echo json_encode(["success" => false, "message" => "Database connection failed."]);
    exit;
}

// Get form data
$email = isset($_POST['email']) ? trim($_POST['email']) : '';
$password = isset($_POST['password']) ? trim($_POST['password']) : '';

error_log("Login attempt - Email: $email");

// Validate inputs
if (empty($email)) {
    error_log("Login failed - Email is empty");
    echo json_encode(["success" => false, "message" => "Email is required."]);
    exit;
}

if (empty($password)) {
    error_log("Login failed - Password is empty");
    echo json_encode(["success" => false, "message" => "Password is required."]);
    exit;
}

// Fetch user from the database
$sql = "SELECT userID, userTypeID, userPassword, firstName, lastName FROM User WHERE email = ?";
$stmt = $con->prepare($sql);
if (!$stmt) {
    error_log("Prepare failed: " . $con->error);
    echo json_encode(["success" => false, "message" => "Database query preparation failed."]);
    exit;
}

$stmt->bind_param("s", $email);
if (!$stmt->execute()) {
    error_log("Execute failed: " . $stmt->error);
    echo json_encode(["success" => false, "message" => "Database query execution failed."]);
    exit;
}

$result = $stmt->get_result();
if ($result->num_rows === 0) {
    error_log("Login failed - No user found with email: $email");
    echo json_encode(["success" => false, "message" => "Invalid email or password."]);
    exit;
}

$user = $result->fetch_assoc();
error_log("User found: " . print_r($user, true));

// Verify password
if (!password_verify($password, $user['userPassword'])) {
    error_log("Login failed - Password verification failed for email: $email");
    echo json_encode(["success" => false, "message" => "Invalid email or password."]);
    exit;
}

// Login successful
$_SESSION['user'] = [
    'userID' => $user['userID'],
    'userTypeID' => $user['userTypeID'],
    'email' => $email,
    'firstName' => $user['firstName'],
    'lastName' => $user['lastName']
];

error_log("Login successful for user ID: " . $user['userID']);

// Debug session after setting
error_log("Session after login: " . print_r($_SESSION, true));

echo json_encode([
    "success" => true,
    "message" => "Login successful!",
    "user" => [
        'userID' => $user['userID'],
        'firstName' => $user['firstName'],
        'lastName' => $user['lastName']
    ]
]);
exit;
