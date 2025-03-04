<?php
session_start();

// Check if the user is logged in
if (!isset($_SESSION['user']['userID'])) {
    die(json_encode(["exists" => false])); // If not logged in, assume no review exists
}

// Database connection
$conn = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$conn) {
    die(json_encode(["exists" => false])); // If connection fails, assume no review exists
}

// Retrieve courtID and userID from query parameters
$courtID = isset($_GET['courtID']) ? intval($_GET['courtID']) : 0;
$userID = isset($_GET['userID']) ? intval($_GET['userID']) : 0;

// Check if a review already exists
$sql = "SELECT reviewID FROM Review WHERE userID = ? AND courtID = ?";
$stmt = $conn->prepare($sql);
if (!$stmt) {
    die(json_encode(["exists" => false])); // If query preparation fails, assume no review exists
}
$stmt->bind_param("ii", $userID, $courtID);
$stmt->execute();
$result = $stmt->get_result();

// Return JSON response
if ($result->num_rows > 0) {
    echo json_encode(["exists" => true]); // Review exists
} else {
    echo json_encode(["exists" => false]); // Review does not exist
}

$stmt->close();
$conn->close();
