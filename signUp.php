<?php
header("Content-Type: application/json");
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    echo json_encode(["success" => false, "message" => "Database connection failed."]);
    exit;
}

$firstName = $_POST['firstName'] ?? '';
$middleInitial = $_POST['middleInitial'] ?? '';
$lastName = $_POST['lastName'] ?? '';
$email = $_POST['email'] ?? '';
$password = $_POST['password'] ?? '';
$phoneNumber = $_POST['phoneNumber'] ?? '';
$dateOfBirth = $_POST['dateOfBirth'] ?? '';
$userBio = $_POST['userBio'] ?? null;  // Default to null if userBio is not provided

// Validate required fields
if (empty($firstName) || empty($lastName) || empty($email) || empty($password)) {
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

// Hash the password before storing it
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

// Insert user into database
$stmt = $con->prepare("INSERT INTO User (firstName, middleInitial, lastName, email, userPassword, phoneNumber, dateOfBirth, userBio, accountCreatedDate) VALUES (?, ?, ?, ?, ?, ?, ?, ?, CURDATE())");
$stmt->bind_param("ssssssss", $firstName, $middleInitial, $lastName, $email, $hashedPassword, $phoneNumber, $dateOfBirth, $userBio);

if ($stmt->execute()) {
    echo json_encode(["success" => true, "message" => "Sign-up successful! You can now log in."]);
} else {
    echo json_encode(["success" => false, "message" => "Error during sign-up."]);
}
