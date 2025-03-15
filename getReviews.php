<?php
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Set the response header to JSON
header('Content-Type: application/json');

// Check if either courtID or trainerID is provided
if (!isset($_GET['courtID']) && !isset($_GET['trainerID'])) {
    echo json_encode(["success" => false, "message" => "Invalid request. Missing courtID or trainerID."]);
    exit();
}

// Retrieve courtID or trainerID from the query parameters
$courtID = isset($_GET['courtID']) ? intval($_GET['courtID']) : null;
$trainerID = isset($_GET['trainerID']) ? intval($_GET['trainerID']) : null;

// Database connection
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    echo json_encode(["success" => false, "message" => "Database connection failed."]);
    exit();
}

// Fetch reviews based on courtID or trainerID
if ($courtID) {
    $query = "
        SELECT Review.reviewID, Review.description, Review.rating, Review.time, Review.userID, User.firstName, User.lastName
        FROM Review
        JOIN User ON Review.userID = User.userID
        WHERE Review.courtID = ?
        ORDER BY Review.time DESC
    ";
    $stmt = mysqli_prepare($con, $query);
    mysqli_stmt_bind_param($stmt, "i", $courtID);
} elseif ($trainerID) {
    $query = "
        SELECT Review.reviewID, Review.description, Review.rating, Review.time, Review.userID, User.firstName, User.lastName
        FROM Review
        JOIN User ON Review.userID = User.userID
        WHERE Review.trainerID = ?
        ORDER BY Review.time DESC
    ";
    $stmt = mysqli_prepare($con, $query);
    mysqli_stmt_bind_param($stmt, "i", $trainerID);
}

// Execute the query
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$reviews = [];
while ($row = mysqli_fetch_assoc($result)) {
    $reviews[] = $row;
}

mysqli_stmt_close($stmt);
mysqli_close($con);

// Return the reviews as JSON
echo json_encode(["success" => true, "reviews" => $reviews]);
