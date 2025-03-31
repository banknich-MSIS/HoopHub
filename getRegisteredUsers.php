<?php
// Enable output buffering and clean any existing buffers
while (ob_get_level()) ob_end_clean();
ob_start();

// Disable all error output
ini_set('display_errors', 0);
error_reporting(0);

// Start session if needed (must be after output buffering)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Set strict JSON headers IMMEDIATELY
header('Content-Type: application/json');
header('X-Content-Type-Options: nosniff');

// Validate input
$eventID = isset($_GET['eventID']) ? (int)$_GET['eventID'] : 0;
if ($eventID <= 0) {
    exit(json_encode(['success' => false, 'message' => 'Invalid Event ID']));
}

// Database connection with error suppression
$con = @new mysqli("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if ($con->connect_error) {
    exit(json_encode(['success' => false, 'message' => 'Database connection failed']));
}

// Prepared statement
$query = "SELECT 
            u.userID,
            u.firstName,
            u.lastName,
            u.userName,
            u.profilePicture AS photoURL,
            e.createdByUserID,
            CASE WHEN e.createdByUserID = u.userID THEN 1 ELSE 0 END AS is_creator,
            e.maxParticipants
          FROM EventRegistration er
          JOIN User u ON er.userID = u.userID
          JOIN Event e ON er.eventID = e.eventID
          WHERE er.eventID = ?
          ORDER BY is_creator DESC, er.registrationDate ASC";

$stmt = $con->prepare($query);
if (!$stmt) {
    $con->close();
    exit(json_encode(['success' => false, 'message' => 'Database error']));
}

$stmt->bind_param("i", $eventID);
if (!$stmt->execute()) {
    $stmt->close();
    $con->close();
    exit(json_encode(['success' => false, 'message' => 'Query failed']));
}

// Process results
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

// Build response
$response = [
    'success' => true,
    'users' => $users,
    'maxParticipants' => $maxParticipants > 0 ? $maxParticipants : null, // null = unlimited
    'registeredCount' => count($users)
];

// Final cleanup and output
while (ob_get_level()) ob_end_clean();
echo json_encode($response, JSON_UNESCAPED_UNICODE);
exit;

// NO CLOSING TAG - this prevents whitespace issues
