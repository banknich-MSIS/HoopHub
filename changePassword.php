<?php
session_start();

// Check if the user is logged in
if (!isset($_SESSION['user']['userID'])) {
    die(json_encode(["success" => false, "message" => "You must be logged in to change your password."]));
}

$loggedInUserID = $_SESSION['user']['userID'];

// Connect to the database
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die(json_encode(["success" => false, "message" => "Database connection failed."]));
}

// Collect form data
$currentPassword = $_POST['currentPassword'] ?? '';
$newPassword = $_POST['newPassword'] ?? '';

// Verify current password
$sql = "SELECT userPassword FROM User WHERE userID = ?";
$stmt = mysqli_prepare($con, $sql);
mysqli_stmt_bind_param($stmt, "i", $loggedInUserID);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);

if (!password_verify($currentPassword, $user['userPassword'])) {
    die(json_encode(["success" => false, "message" => "Current password is incorrect."]));
}

// Update password
$hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
$sql = "UPDATE User SET userPassword = ? WHERE userID = ?";
$stmt = mysqli_prepare($con, $sql);
mysqli_stmt_bind_param($stmt, "si", $hashedPassword, $loggedInUserID);
mysqli_stmt_execute($stmt);

// Return success response
echo json_encode(["success" => true, "message" => "Password changed successfully."]);

mysqli_close($con);
