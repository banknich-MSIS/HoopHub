<?php
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Set the response header to JSON
header('Content-Type: application/json');

// Check if the user is logged in
if (!isset($_SESSION['user']['userID'])) {
    echo json_encode(["success" => false, "message" => "You must be logged in to submit a review."]);
    exit();
}

// Retrieve the courtID or trainerID from the POST data
if (isset($_POST['courtID'])) {
    $type = 'court';
    $entityID = intval($_POST['courtID']);
} elseif (isset($_POST['trainerID'])) {
    $type = 'trainer';
    $entityID = intval($_POST['trainerID']);
} else {
    echo json_encode(["success" => false, "message" => "Invalid request. Missing courtID or trainerID."]);
    exit();
}

// Database connection
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    echo json_encode(["success" => false, "message" => "Database connection failed."]);
    exit();
}

// Get form data
$userID = $_SESSION['user']['userID'];
$description = mysqli_real_escape_string($con, $_POST['description']);
$rating = floatval($_POST['rating']);

// Validate rating
if ($rating < 1.0 || $rating > 5.0) {
    echo json_encode(["success" => false, "message" => "Rating must be between 1.0 and 5.0."]);
    exit();
}

// Insert the review into the database
if ($type === 'court') {
    $query = "INSERT INTO Review (userID, courtID, description, rating) VALUES (?, ?, ?, ?)";
} else {
    $query = "INSERT INTO Review (userID, trainerID, description, rating) VALUES (?, ?, ?, ?)";
}

$stmt = mysqli_prepare($con, $query);
mysqli_stmt_bind_param($stmt, "iisd", $userID, $entityID, $description, $rating);

if (mysqli_stmt_execute($stmt)) {
    echo json_encode(["success" => true, "message" => "Review submitted successfully!"]);
} else {
    echo json_encode(["success" => false, "message" => "Failed to submit review."]);
}

mysqli_stmt_close($stmt);
mysqli_close($con);
