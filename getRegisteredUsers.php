<?php
// Ensure no output before headers
if (ob_get_level()) ob_clean();

session_start();
header('Content-Type: application/json');

// Validate input
$eventID = filter_input(INPUT_GET, 'eventID', FILTER_VALIDATE_INT);
if (!$eventID) {
    die(json_encode(["success" => false, "message" => "Valid Event ID is required"]));
}

// Connect to database
require_once 'db_connect.php'; // Consider moving connection to separate file
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die(json_encode(["success" => false, "message" => "Database connection failed"]));
}

// Prepare query
$query = "SELECT 
            u.userID, 
            u.firstName, 
            u.lastName, 
            u.userName,
            e.maxParticipants
          FROM EventRegistration er
          JOIN User u ON er.userID = u.userID
          JOIN Event e ON er.eventID = e.eventID
          WHERE er.eventID = ?";

$stmt = $con->prepare($query);
if (!$stmt) {
    die(json_encode(["success" => false, "message" => "Database error"]));
}

$stmt->bind_param("i", $eventID);
$stmt->execute();
$result = $stmt->get_result();

$users = [];
$maxParticipants = null;

while ($row = $result->fetch_assoc()) {
    $users[] = $row;
    $maxParticipants = $row['maxParticipants'] ?? null;
}

// Build clean response
$response = [
    "success" => true,
    "users" => $users,
    "maxParticipants" => $maxParticipants,
    "registeredCount" => count($users)
];

// Ensure clean output
header_remove('X-Powered-By'); // Remove unnecessary headers
echo json_encode($response);

// Close connections
$stmt->close();
$con->close();
exit; // Prevent any additional output
