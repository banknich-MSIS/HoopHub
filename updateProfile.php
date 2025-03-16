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
$userBio = $_POST['userBio'] ?? '';
$profilePicture = $_POST['profilePicture'] ?? '';
$parentID = $_POST['parentID'] ?? null;

// Update user information
$sql = "UPDATE User 
        SET userName = ?, firstName = ?, lastName = ?, email = ?, phoneNumber = ?, userBio = ?, profilePicture = ?, parentID = ?
        WHERE userID = ?";
$stmt = mysqli_prepare($con, $sql);
mysqli_stmt_bind_param($stmt, "sssssssii", $userName, $firstName, $lastName, $email, $phoneNumber, $userBio, $profilePicture, $parentID, $loggedInUserID);
mysqli_stmt_execute($stmt);

// Return success response
echo json_encode(["success" => true, "message" => "Profile updated successfully."]);

mysqli_close($con);
