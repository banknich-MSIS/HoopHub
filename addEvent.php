<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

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
$courtID = isset($_POST['court-id']) ? intval($_POST['court-id']) : 0;
$maxParticipants = isset($_POST['max-participants']) ? intval($_POST['max-participants']) : null;
$isPublic = isset($_POST['event-visibility']) ? (int)$_POST['event-visibility'] : 0;
$registrationDeadline = isset($_POST['registration-deadline']) ? trim($_POST['registration-deadline']) : null;

// Validate required fields
$required = [
    'Event Name' => $eventName,
    'Event Date' => $eventDate,
    'Event Time' => $eventTime,
    'Event Type' => $eventType,
    'Court' => $courtID
];

foreach ($required as $field => $value) {
    if (empty($value)) {
        die(json_encode(['success' => false, 'message' => "$field is required"]));
    }
}

// Validate field lengths
if (strlen($eventName) > 50) {
    die(json_encode(['success' => false, 'message' => 'Event name must be 50 characters or less']));
}

// Validate date
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $eventDate) || !strtotime($eventDate)) {
    die(json_encode(['success' => false, 'message' => 'Invalid date format (YYYY-MM-DD)']));
}

if ($eventDate < date('Y-m-d')) {
    die(json_encode(['success' => false, 'message' => 'Event date must be today or in the future']));
}

// Validate time
if (!preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $eventTime) || !strtotime($eventTime)) {
    die(json_encode(['success' => false, 'message' => 'Invalid time format (HH:MM)']));
}

// Validate event type
$allowedTypes = [];
$typeQuery = mysqli_query($con, "SHOW COLUMNS FROM Event LIKE 'eventType'");
if ($typeRow = mysqli_fetch_assoc($typeQuery)) {
    preg_match("/^enum\(\'(.*)\'\)$/", $typeRow['Type'], $matches);
    $allowedTypes = explode("','", $matches[1]);
}

if (!in_array($eventType, $allowedTypes)) {
    die(json_encode(['success' => false, 'message' => 'Invalid event type']));
}

// Validate court exists and is a basketball court
$courtCheck = mysqli_prepare($con, "
    SELECT 1 
    FROM Court c
    JOIN Address a ON c.addressID = a.addressID
    WHERE c.courtID = ?
    AND a.addressType = 'Court'");

mysqli_stmt_bind_param($courtCheck, "i", $courtID);
mysqli_stmt_execute($courtCheck);
mysqli_stmt_store_result($courtCheck);
if (mysqli_stmt_num_rows($courtCheck) === 0) {
    die(json_encode(['success' => false, 'message' => 'Invalid court selected']));
}

mysqli_stmt_close($courtCheck);

// Handle registration deadline
if ($registrationDeadline) {
    $deadlineDateTime = date('Y-m-d H:i:s', strtotime($registrationDeadline));
    $eventDateTime = date('Y-m-d H:i:s', strtotime("$eventDate $eventTime"));

    if ($deadlineDateTime >= $eventDateTime) {
        die(json_encode(['success' => false, 'message' => 'Registration deadline must be before event time']));
    }
} else {
    // Default to 1 hour before event
    $deadlineDateTime = date('Y-m-d H:i:s', strtotime("$eventDate $eventTime -1 hour"));
}

// Validate max participants
if ($maxParticipants !== null && $maxParticipants <= 0) {
    die(json_encode(['success' => false, 'message' => 'Max participants must be positive']));
}

// Start transaction
mysqli_begin_transaction($con);

try {
    $sql = "INSERT INTO Event (
        eventName, eventDate, eventTime, courtID, eventType, 
        eventDescription, createdByUserID, maxParticipants, 
        isPublic, registrationDeadline, status
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Upcoming')";

    $stmt = mysqli_prepare($con, $sql);
    if (!$stmt) {
        throw new Exception('Database preparation failed');
    }

    mysqli_stmt_bind_param(
        $stmt,
        "sssisssiis",
        $eventName,
        $eventDate,
        $eventTime,
        $courtID,
        $eventType,
        $eventDescription,
        $_SESSION['user']['userID'],
        $maxParticipants,
        $isPublic,
        $deadlineDateTime
    );

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception('Event creation failed: ' . mysqli_error($con));
    }

    $eventID = mysqli_insert_id($con);

    // Auto-register the creator
    $registerSql = "INSERT INTO EventRegistration (eventID, userID) VALUES (?, ?)";
    $registerStmt = mysqli_prepare($con, $registerSql);
    if (!$registerStmt) {
        throw new Exception('Registration preparation failed');
    }

    mysqli_stmt_bind_param($registerStmt, "ii", $eventID, $_SESSION['user']['userID']);
    if (!mysqli_stmt_execute($registerStmt)) {
        throw new Exception('Creator registration failed');
    }

    // Commit transaction
    mysqli_commit($con);

    echo json_encode([
        'success' => true,
        'message' => 'Event created successfully',
        'eventID' => $eventID
    ]);
} catch (Exception $e) {
    mysqli_rollback($con);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
} finally {
    if (isset($stmt)) mysqli_stmt_close($stmt);
    if (isset($registerStmt)) mysqli_stmt_close($registerStmt);
    mysqli_close($con);
}
