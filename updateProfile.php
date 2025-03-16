<?php
session_start();

// Check if the user is logged in
if (!isset($_SESSION['user']['userID'])) {
    die(json_encode(["success" => false, "message" => "You must be logged in to update your profile."]));
}

$loggedInUserID = $_SESSION['user']['userID'];

// Connect to the database
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die(json_encode(["success" => false, "message" => "Database connection failed."]));
}

// Collect form data
$userName = $_POST['userName'] ?? '';
$firstName = $_POST['firstName'] ?? '';
$lastName = $_POST['lastName'] ?? '';
$email = $_POST['email'] ?? '';
$phoneNumber = $_POST['phoneNumber'] ?? '';
$dateOfBirth = $_POST['dateOfBirth'] ?? '';
$userBio = $_POST['userBio'] ?? '';
$profilePicture = $_POST['profilePicture'] ?? '';
$newPassword = $_POST['newPassword'] ?? '';

// Update user information
$sql = "UPDATE User 
        SET userName = ?, firstName = ?, lastName = ?, email = ?, phoneNumber = ?, dateOfBirth = ?, userBio = ?, profilePicture = ?
        WHERE userID = ?";
$stmt = mysqli_prepare($con, $sql);
mysqli_stmt_bind_param($stmt, "ssssssssi", $userName, $firstName, $lastName, $email, $phoneNumber, $dateOfBirth, $userBio, $profilePicture, $loggedInUserID);
mysqli_stmt_execute($stmt);

// Update password if provided
if (!empty($newPassword)) {
    $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
    $sql = "UPDATE User SET userPassword = ? WHERE userID = ?";
    $stmt = mysqli_prepare($con, $sql);
    mysqli_stmt_bind_param($stmt, "si", $hashedPassword, $loggedInUserID);
    mysqli_stmt_execute($stmt);
}

// Return success response
echo json_encode(["success" => true, "message" => "Profile updated successfully."]);

mysqli_close($con);
