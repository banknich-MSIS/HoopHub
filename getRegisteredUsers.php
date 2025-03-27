<?php
session_start();
header('Content-Type: application/json');

$eventID = filter_input(INPUT_GET, 'eventID', FILTER_VALIDATE_INT);

if (!$eventID) {
    echo json_encode(["success" => false, "message" => "Valid Event ID is required"]);
    exit;
}

$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    echo json_encode(["success" => false, "message" => "Database connection failed"]);
    exit;
}

// Get registered users AND event details
$query = "
    SELECT 
        u.userID, 
        u.firstName, 
        u.lastName, 
        u.userName,
        e.maxParticipants
    FROM EventRegistration er
    JOIN User u ON er.userID = u.userID
    JOIN Event e ON er.eventID = e.eventID
    WHERE er.eventID = ?
";

$stmt = $con->prepare($query);
if (!$stmt) {
    echo json_encode(["success" => false, "message" => "Database error"]);
    exit;
}

$stmt->bind_param("i", $eventID);
$stmt->execute();
$result = $stmt->get_result();

$users = [];
$maxParticipants = null;

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $users[] = $row;
        if (isset($row['maxParticipants'])) {
            $maxParticipants = $row['maxParticipants'];
        }
    }
}

// Clean response data
$response = [
    "success" => true,
    "users" => $users,
    "maxParticipants" => $maxParticipants,
    "registeredCount" => count($users)
];

// Ensure no output before this
echo json_encode($response);

$stmt->close();
$con->close();
exit;
