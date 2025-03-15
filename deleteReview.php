<?php
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Set the response header to JSON
header('Content-Type: application/json');

// Debugging: Log the received POST data
error_log("Received POST data: " . print_r($_POST, true));

// Check if the user is logged in
if (!isset($_SESSION['user']['userID'])) {
    echo json_encode(["success" => false, "message" => "You must be logged in to delete a review."]);
    exit();
}

// Check if reviewID is provided in the POST data
if (!isset($_POST['reviewID'])) {
    echo json_encode(["success" => false, "message" => "Invalid request. Missing reviewID."]);
    exit();
}

$reviewID = intval($_POST['reviewID']);

// Debugging: Log the reviewID and userID
error_log("Review ID: " . $reviewID);
error_log("User ID: " . $_SESSION['user']['userID']);

// Database connection
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    echo json_encode(["success" => false, "message" => "Database connection failed."]);
    exit();
}

// Check if the review belongs to the logged-in user and is associated with a court or trainer
$query = "SELECT courtID, trainerID FROM Review WHERE reviewID = ? AND userID = ?";
$stmt = mysqli_prepare($con, $query);
mysqli_stmt_bind_param($stmt, "ii", $reviewID, $_SESSION['user']['userID']);
mysqli_stmt_execute($stmt);
mysqli_stmt_store_result($stmt);

if (mysqli_stmt_num_rows($stmt) === 0) {
    echo json_encode(["success" => false, "message" => "Review not found or you do not have permission to delete it."]);
    exit();
}

mysqli_stmt_bind_result($stmt, $courtID, $trainerID);
mysqli_stmt_fetch($stmt);
mysqli_stmt_close($stmt);

// Debugging: Log the courtID and trainerID
error_log("Court ID: " . $courtID);
error_log("Trainer ID: " . $trainerID);

// Delete the review
$query = "DELETE FROM Review WHERE reviewID = ? AND userID = ?";
$stmt = mysqli_prepare($con, $query);
mysqli_stmt_bind_param($stmt, "ii", $reviewID, $_SESSION['user']['userID']);

if (mysqli_stmt_execute($stmt)) {
    echo json_encode(["success" => true, "message" => "Review deleted successfully!"]);
} else {
    // Debugging: Log the SQL error
    error_log("SQL Error: " . mysqli_error($con));
    echo json_encode(["success" => false, "message" => "Failed to delete review."]);
}

mysqli_stmt_close($stmt);
mysqli_close($con);
