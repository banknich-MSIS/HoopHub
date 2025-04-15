<?php
session_start();
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    throw new Exception("Database connection failed: " . mysqli_connect_error());
}

$userID = $_SESSION['user']['userID'] ?? null;

if ($userID) {
    $query = "
        SELECT 
            e.eventID, 
            e.eventName, 
            e.eventDate, 
            e.eventTime, 
            c.name AS courtName, 
            CONCAT(a.street, ', ', a.city, ', ', a.state, ' ', a.zip) AS fullAddress,
            e.eventType,
            e.isPublic
        FROM EventRegistration er
        JOIN Event e ON er.eventID = e.eventID
        JOIN Court c ON e.courtID = c.courtID
        JOIN Address a ON c.addressID = a.addressID
        WHERE er.userID = $userID 
        AND e.status = 'Upcoming'
        ORDER BY e.eventDate ASC";
} else {
    $query = "
        SELECT 
            e.eventID, 
            e.eventName, 
            e.eventDate, 
            e.eventTime, 
            c.name AS courtName, 
            CONCAT(a.street, ', ', a.city, ', ', a.state, ' ', a.zip) AS fullAddress,
            e.eventType,
            e.isPublic
        FROM Event e
        JOIN Court c ON e.courtID = c.courtID
        JOIN Address a ON c.addressID = a.addressID
        WHERE e.isPublic = 1
        AND e.status = 'Upcoming'
        ORDER BY e.eventDate ASC";
}

$result = mysqli_query($con, $query);
$events = mysqli_fetch_all($result, MYSQLI_ASSOC);

header('Content-Type: application/json');
echo json_encode(['success' => true, 'events' => $events]);
