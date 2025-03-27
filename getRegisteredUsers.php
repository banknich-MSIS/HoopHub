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

$query = "
    SELECT 
        u.userID, 
        u.firstName, 
        u.lastName, 
        u.email,
        u.userName,
        e.maxParticipants
    FROM EventRegistration er
    JOIN User u ON er.userID = u.userID
    JOIN Event e ON er.eventID = e.eventID
    WHERE er.eventID = ?
";
$stmt = $con->prepare($query);
$stmt->bind_param("i", $eventID);
$stmt->execute();
$result = $stmt->get_result();

$users = [];
$maxParticipants = 0;

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $users[] = $row;
        // Get maxParticipants from first row (same for all rows)
        $maxParticipants = $row['maxParticipants'] ?? 0;
    }
}

echo json_encode([
    "success" => true,
    "users" => $users,
    "maxParticipants" => $maxParticipants
]);

$stmt->close();
$con->close();
