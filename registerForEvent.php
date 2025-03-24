<?php
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Set the response header to JSON
header('Content-Type: application/json');

// Check if the user is logged in
if (!isset($_SESSION['user']['userID'])) {
    echo json_encode(["success" => false, "message" => "User not logged in."]);
    exit;
}

// Connect to the database
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    echo json_encode(["success" => false, "message" => "Database connection failed: " . mysqli_connect_error()]);
    exit;
}

// Get the event ID from the request
$data = json_decode(file_get_contents("php://input"), true);

// Validate the input data
if (empty($data) || !isset($data['eventID'])) {
    echo json_encode(["success" => false, "message" => "Invalid input data."]);
    exit;
}

$eventID = intval($data['eventID']); // Ensure eventID is an integer
$userID = $_SESSION['user']['userID']; // Access userID from session

// Validate eventID
if ($eventID <= 0) {
    echo json_encode(["success" => false, "message" => "Invalid event ID."]);
    exit;
}

// Check if the user is already registered for the event
$checkQuery = "SELECT * FROM EventRegistration WHERE eventID = ? AND userID = ?";
$stmt = $con->prepare($checkQuery);

if (!$stmt) {
    echo json_encode(["success" => false, "message" => "Failed to prepare the check query: " . $con->error]);
    exit;
}

$stmt->bind_param("ii", $eventID, $userID);
$stmt->execute();
$checkResult = $stmt->get_result();

if ($checkResult->num_rows > 0) {
    // User is already registered
    echo json_encode(["success" => false, "message" => "You are already registered for this event."]);
    $stmt->close();
    $con->close();
    exit;
}

// Register the user for the event
$insertQuery = "INSERT INTO EventRegistration (eventID, userID) VALUES (?, ?)";
$stmt = $con->prepare($insertQuery);

if (!$stmt) {
    echo json_encode(["success" => false, "message" => "Failed to prepare the insert query: " . $con->error]);
    exit;
}

$stmt->bind_param("ii", $eventID, $userID);

if ($stmt->execute()) {
    // Registration successful
    echo json_encode(["success" => true, "message" => "You have successfully RSVP'd for this event!"]);
} else {
    // Registration failed
    echo json_encode(["success" => false, "message" => "Failed to register for the event: " . $stmt->error]);
}

// Close the statement and database connection
$stmt->close();
$con->close();
?>