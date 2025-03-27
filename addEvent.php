<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

// Debugging output (remove in production)
// var_dump($_POST);
// exit;

// Check if user is logged in
if (!isset($_SESSION['user']['userID'])) {
    die(json_encode(['success' => false, 'message' => 'You must be logged in to create events']));
}

$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die(json_encode(['success' => false, 'message' => 'Database connection failed']));
}

// Get and sanitize form data
$eventName = isset($_POST['event-name']) ? trim($_POST['event-name']) : '';
$eventDate = isset($_POST['event-date']) ? trim($_POST['event-date']) : '';
$eventTime = isset($_POST['event-time']) ? trim($_POST['event-time']) : '';
$eventType = isset($_POST['event-type']) ? trim($_POST['event-type']) : '';
$eventDescription = isset($_POST['event-description']) ? trim($_POST['event-description']) : '';
$locationID = isset($_POST['location-id']) ? intval($_POST['location-id']) : 0;
$maxParticipants = isset($_POST['max-participants']) ? intval($_POST['max-participants']) : null;
$isPublic = isset($_POST['is-public']) ? 1 : 0;
$registrationDeadline = isset($_POST['registration-deadline']) ? trim($_POST['registration-deadline']) : null;

// Validate required fields
$required = [
    'Event Name' => $eventName,
    'Event Date' => $eventDate,
    'Event Time' => $eventTime,
    'Event Type' => $eventType,
    'Location' => $locationID
];

foreach ($required as $field => $value) {
    if (empty($value)) {
        die(json_encode(['success' => false, 'message' => "$field is required"]));
    }
}

// Validate field lengths and formats
if (strlen($eventName) > 50) {
    die(json_encode(['success' => false, 'message' => 'Event name must be 50 characters or less']));
}

// Validate date format and future date
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $eventDate) || !strtotime($eventDate)) {
    die(json_encode(['success' => false, 'message' => 'Invalid date format (YYYY-MM-DD)']));
}

$today = date('Y-m-d');
if ($eventDate < $today) {
    die(json_encode(['success' => false, 'message' => 'Event date must be today or in the future']));
}

// Validate time format
if (!preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $eventTime) || !strtotime($eventTime)) {
    die(json_encode(['success' => false, 'message' => 'Invalid time format (HH:MM)']));
}

// Validate event type
$allowedTypes = ['Game', 'Practice', 'Tournament'];
if (!in_array($eventType, $allowedTypes)) {
    die(json_encode(['success' => false, 'message' => 'Invalid event type']));
}

// Validate location exists
$locationCheck = mysqli_prepare($con, "SELECT 1 FROM Location WHERE locationID = ?");
mysqli_stmt_bind_param($locationCheck, "i", $locationID);
mysqli_stmt_execute($locationCheck);
if (!mysqli_stmt_fetch($locationCheck)) {
    die(json_encode(['success' => false, 'message' => 'Invalid location selected']));
}
mysqli_stmt_close($locationCheck);

// Validate registration deadline if provided
if ($registrationDeadline) {
    $deadlineDateTime = date('Y-m-d H:i:s', strtotime($registrationDeadline));
    $eventDateTime = date('Y-m-d H:i:s', strtotime("$eventDate $eventTime"));

    if ($deadlineDateTime >= $eventDateTime) {
        die(json_encode(['success' => false, 'message' => 'Registration deadline must be before event time']));
    }
} else {
    $deadlineDateTime = null;
}

// Validate max participants
if ($maxParticipants !== null && $maxParticipants <= 0) {
    die(json_encode(['success' => false, 'message' => 'Max participants must be positive']));
}

// Insert the event
$sql = "INSERT INTO Event (
    eventName, eventDate, eventTime, locationID, eventType, 
    eventDescription, createdByUserID, maxParticipants, 
    isPublic, registrationDeadline, status
) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Upcoming')";

$stmt = mysqli_prepare($con, $sql);
if (!$stmt) {
    die(json_encode(['success' => false, 'message' => 'Database preparation failed']));
}

mysqli_stmt_bind_param(
    $stmt,
    "sssisssiis",
    $eventName,
    $eventDate,
    $eventTime,
    $locationID,
    $eventType,
    $eventDescription,
    $_SESSION['user']['userID'],
    $maxParticipants,
    $isPublic,
    $deadlineDateTime
);

if (mysqli_stmt_execute($stmt)) {
    $eventID = mysqli_insert_id($con);

    // Auto-register the creator
    $registerSql = "INSERT INTO EventRegistration (eventID, userID) VALUES (?, ?)";
    $registerStmt = mysqli_prepare($con, $registerSql);
    mysqli_stmt_bind_param($registerStmt, "ii", $eventID, $_SESSION['user']['userID']);
    mysqli_stmt_execute($registerStmt);
    mysqli_stmt_close($registerStmt);

    // Return success with event ID
    echo json_encode([
        'success' => true,
        'message' => 'Event created successfully',
        'eventID' => $eventID
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . mysqli_error($con)
    ]);
}

mysqli_stmt_close($stmt);
mysqli_close($con);
