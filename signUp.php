<?php
header("Content-Type: application/json");
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    echo json_encode(["success" => false, "message" => "Database connection failed."]);
    exit;
}

// Get all required fields
$firstName = $_POST['firstName'] ?? '';
$lastName = $_POST['lastName'] ?? '';
$userName = $_POST['userName'] ?? '';
$email = $_POST['email'] ?? '';
$password = $_POST['password'] ?? '';
$phoneNumber = $_POST['phoneNumber'] ?? '';
$dateOfBirth = $_POST['dateOfBirth'] ?? '';
$userBio = $_POST['userBio'] ?? null;
$userTypeID = 1; // Automatically set to 1 for player

// Validate required fields
if (empty($firstName) || empty($lastName) || empty($userName) || empty($email) || empty($password)) {
    echo json_encode(["success" => false, "message" => "Please fill in all required fields."]);
    exit();
}

// Check if email already exists
$stmt = $con->prepare("SELECT userID FROM User WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    echo json_encode(["success" => false, "message" => "Email already in use."]);
    exit();
}

// Check if username already exists
$stmt = $con->prepare("SELECT userID FROM User WHERE userName = ?");
$stmt->bind_param("s", $userName);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    echo json_encode(["success" => false, "message" => "Username already taken."]);
    exit();
}

// Hash the password before storing it
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

// Insert user into database with all fields including username and userTypeID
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
    echo json_encode([
        "success" => true,
        "message" => "Sign-up successful! You can now log in."
    ]);
} else {
    echo json_encode([
        "success" => false,
        "message" => "Error during sign-up: " . $stmt->error
    ]);
}

$stmt->close();
$con->close();
