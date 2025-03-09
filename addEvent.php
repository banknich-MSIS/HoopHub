<?php
var_dump($_POST);
exit;

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die("Couldn't connect to database: " . mysqli_connect_error());
}

// Get form data
$eventName = isset($_POST['event-name']) ? trim($_POST['event-name']) : '';
$eventDate = isset($_POST['event-date']) ? trim($_POST['event-date']) : '';
$eventTime = isset($_POST['event-time']) ? trim($_POST['event-time']) : '';
$eventType = isset($_POST['event-type']) ? trim($_POST['event-type']) : '';
$eventDescription = isset($_POST['event-description']) ? trim($_POST['event-description']) : '';
$locationID = isset($_POST['location-id']) ? intval($_POST['location-id']) : 0;

// Validate required fields
if (empty($eventName) || empty($eventDate) || empty($eventTime) || empty($eventType) || $locationID <= 0) {
    echo "Debugging Info:<br>";
    echo "Event Name: " . htmlspecialchars($eventName) . "<br>";
    echo "Event Date: " . htmlspecialchars($eventDate) . "<br>";
    echo "Event Time: " . htmlspecialchars($eventTime) . "<br>";
    echo "Event Type: " . htmlspecialchars($eventType) . "<br>";
    echo "Location ID: " . htmlspecialchars($locationID) . "<br>";

    die("Error: All fields are required.");
}


// Validate date format (YYYY-MM-DD) and ensure the event date is in the future
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $eventDate) || !strtotime($eventDate)) {
    die("Error: Invalid date format.");
}

$today = date('Y-m-d');
if ($eventDate <= $today) {
    die("Error: Events cannot be created for today or a past date.");
}

// Validate time format (HH:MM or HH:MM:SS)
if (!preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $eventTime) || !strtotime($eventTime)) {
    die("Error: Invalid time format.");
}

// Validate event type
$allowedTypes = ['Game', 'Practice', 'Tournament'];
if (!in_array($eventType, $allowedTypes)) {
    die("Error: Invalid event type.");
}

// Insert the event into the database
$sql = "
    INSERT INTO Event (eventName, eventDate, eventTime, locationID, eventType, eventDescription)
    VALUES (?, ?, ?, ?, ?, ?)
";

$stmt = mysqli_prepare($con, $sql);
mysqli_stmt_bind_param($stmt, "sssiss", $eventName, $eventDate, $eventTime, $locationID, $eventType, $eventDescription);

if (mysqli_stmt_execute($stmt)) {
    // Event created successfully
    header("Location: events.php"); // Redirect to the events page
    exit();
} else {
    // Handle database error
    die("Error: " . mysqli_error($con));
}

mysqli_stmt_close($stmt);
mysqli_close($con);
