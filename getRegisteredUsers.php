<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
header('Content-Type: application/json');
header('X-Content-Type-Options: nosniff');

// Validate input
$eventID = isset($_GET['eventID']) ? (int)$_GET['eventID'] : 0;
if ($eventID <= 0) {
    die(json_encode(['success' => false, 'message' => 'Invalid Event ID']));
}

// Database connection
$con = new mysqli("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if ($con->connect_error) {
    die(json_encode(['success' => false, 'message' => 'Database connection failed']));
}

// Prepared statement
$query = "SELECT u.userID, u.firstName, u.lastName, u.userName, e.maxParticipants
          FROM EventRegistration er
          JOIN User u ON er.userID = u.userID
          JOIN Event e ON er.eventID = e.eventID
          WHERE er.eventID = ?";

$stmt = $con->prepare($query);
if (!$stmt) {
    $con->close();
    die(json_encode(['success' => false, 'message' => 'Database error']));
}

$stmt->bind_param("i", $eventID);
$stmt->execute();
$result = $stmt->get_result();
$users = [];
$maxParticipants = 0;

while ($row = $result->fetch_assoc()) {
    $users[] = [
        'userID' => $row['userID'],
        'firstName' => $row['firstName'],
        'lastName' => $row['lastName'],
        'userName' => $row['userName']
    ];
    $maxParticipants = (int)$row['maxParticipants'];
}

$response = [
    'success' => true,
    'users' => $users,
    'maxParticipants' => $maxParticipants > 0 ? $maxParticipants : null,
    'registeredCount' => count($users)
];

// Directly output JSON
echo json_encode($response, JSON_UNESCAPED_UNICODE);
exit;
