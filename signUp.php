<?php
header("Content-Type: application/json");

// Database connection
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    echo json_encode([
        "success" => false,
        "message" => "Database connection failed.",
        "error" => mysqli_connect_error()
    ]);
    exit;
}

// Get all form fields (no change needed here - we're still using the original names)
$firstName = $_POST['firstName'] ?? '';
$lastName = $_POST['lastName'] ?? '';
$userName = $_POST['userName'] ?? '';
$email = $_POST['email'] ?? '';
$password = $_POST['password'] ?? '';
$phoneNumber = $_POST['phoneNumber'] ?? '';
$dateOfBirth = $_POST['dateOfBirth'] ?? '';
$userBio = $_POST['userBio'] ?? null;
$userTypeID = 1; // Automatically set to 1 for player

// Enhanced validation
$errors = [];
if (empty($firstName)) $errors[] = "First name is required";
if (empty($lastName)) $errors[] = "Last name is required";
if (empty($userName)) $errors[] = "Username is required";
if (empty($email)) $errors[] = "Email is required";
if (empty($password)) $errors[] = "Password is required";

if (!empty($errors)) {
    echo json_encode([
        "success" => false,
        "message" => "Please fix the following errors:",
        "errors" => $errors
    ]);
    exit();
}

// Validate email format
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode([
        "success" => false,
        "message" => "Invalid email format"
    ]);
    exit();
}

// Validate username format (letters, numbers, underscores only)
if (!preg_match('/^[a-zA-Z0-9_]+$/', $userName)) {
    echo json_encode([
        "success" => false,
        "message" => "Username can only contain letters, numbers and underscores"
    ]);
    exit();
}

// Check if email exists
$stmt = $con->prepare("SELECT userID FROM User WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    echo json_encode([
        "success" => false,
        "message" => "Email already in use"
    ]);
    exit();
}

// Check if username exists
$stmt = $con->prepare("SELECT userID FROM User WHERE userName = ?");
$stmt->bind_param("s", $userName);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    echo json_encode([
        "success" => false,
        "message" => "Username already taken"
    ]);
    exit();
}

// Hash password
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

// Insert user
$stmt = $con->prepare("INSERT INTO User 
    (firstName, lastName, userName, email, userPassword, phoneNumber, 
     dateOfBirth, userBio, userTypeID, accountCreatedDate) 
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, CURDATE())");

$stmt->bind_param(
    "ssssssssi",
    $firstName,
    $lastName,
    $userName,
    $email,
    $hashedPassword,
    $phoneNumber,
    $dateOfBirth,
    $userBio,
    $userTypeID
);

if ($stmt->execute()) {
    // Get the new user's ID
    $newUserId = $stmt->insert_id;

    echo json_encode([
        "success" => true,
        "message" => "Sign-up successful! You can now log in.",
        "userId" => $newUserId
    ]);
} else {
    echo json_encode([
        "success" => false,
        "message" => "Error during sign-up",
        "error" => $stmt->error
    ]);
}

$stmt->close();
$con->close();
