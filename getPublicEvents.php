<?php
session_start();
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    throw new Exception("Database connection failed: " . mysqli_connect_error());
}

$userID = $_SESSION['user']['userID'] ?? null;
$eventType = $_GET['event-type'] ?? '';

$query = "
    SELECT 
        e.eventID, 
        e.eventName, 
        e.eventDate, 
        e.eventTime, 
        e.eventType, 
        e.eventDescription, 
        e.status,
        c.name AS courtName,
        CONCAT(a.street, ', ', a.city, ', ', a.state, ' ', a.zip) AS fullAddress,
        c.latitude, 
        c.longitude,
        (SELECT COUNT(*) FROM EventRegistration WHERE eventID = e.eventID) AS registeredCount,
        e.maxParticipants
    FROM 
        Event e
    JOIN 
        Court c ON e.courtID = c.courtID
    JOIN 
        Address a ON c.addressID = a.addressID
    WHERE 
        e.eventDate >= CURDATE()
        AND e.isPublic = 1
        AND e.status = 'Upcoming'
        " . (!empty($eventType) ? " AND e.eventType = '" . mysqli_real_escape_string($con, $eventType) . "'" : "") . "
        " . ($userID ? " AND e.eventID NOT IN (SELECT eventID FROM EventRegistration WHERE userID = $userID)" : "") . "
    ORDER BY 
        e.eventDate ASC, 
        e.eventTime ASC
    LIMIT 10";

$result = mysqli_query($con, $query);
$events = mysqli_fetch_all($result, MYSQLI_ASSOC);

header('Content-Type: application/json');
echo json_encode(['success' => true, 'events' => $events]);
