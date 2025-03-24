<?php
session_start();
header('Content-Type: application/json');

$eventID = $_GET['eventID'] ?? null;

if (!$eventID) {
    echo json_encode(["success" => false, "message" => "Event ID is required."]);
    exit;
}

$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    echo json_encode(["success" => false, "message" => "Database connection failed."]);
    exit;
}

// Check if the user is the creator of the event
$query = "SELECT createdByUserID FROM Event WHERE eventID = ?";
$stmt = $con->prepare($query);
$stmt->bind_param("i", $eventID);
$stmt->execute();
$result = $stmt->get_result();
$event = $result->fetch_assoc();

if ($event['createdByUserID'] != $_SESSION['user']['userID']) {
    echo json_encode(["success" => false, "message" => "You are not authorized to delete this event."]);
    exit;
}

// Delete the event
$query = "DELETE FROM Event WHERE eventID = ?";
$stmt = $con->prepare($query);
$stmt->bind_param("i", $eventID);

if ($stmt->execute()) {
    echo json_encode(["success" => true, "message" => "Event deleted successfully."]);
} else {
    echo json_encode(["success" => false, "message" => "Failed to delete event."]);
}

$stmt->close();
$con->close();
?>