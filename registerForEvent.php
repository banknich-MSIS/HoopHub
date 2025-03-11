<?php
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die("Couldn't connect to database: " . mysqli_connect_error());
}

// Get the event ID and user ID from the request
$data = json_decode(file_get_contents("php://input"), true);
$eventID = $data['eventID'];
$userID = $data['userID'];

// Check if the user is already registered for the event
$checkQuery = "SELECT * FROM EventRegistration WHERE eventID = ? AND userID = ?";
$stmt = $con->prepare($checkQuery);
$stmt->bind_param("ii", $eventID, $userID);
$stmt->execute();
$checkResult = $stmt->get_result();

if ($checkResult->num_rows > 0) {
    // User is already registered
    echo json_encode(["success" => false, "message" => "You are already registered for this event."]);
} else {
    // Register the user for the event
    $insertQuery = "INSERT INTO EventRegistration (eventID, userID) VALUES (?, ?)";
    $stmt = $con->prepare($insertQuery);
    $stmt->bind_param("ii", $eventID, $userID);

    if ($stmt->execute()) {
        echo json_encode(["success" => true]);
    } else {
        echo json_encode(["success" => false, "message" => "Failed to register for the event."]);
    }
}
