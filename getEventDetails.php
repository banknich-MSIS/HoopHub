<?php
session_start();
require_once 'db_connect.php';

$eventID = $_GET['eventID'] ?? null;

if (!$eventID) {
    echo json_encode(['success' => false, 'message' => 'Event ID is required']);
    exit;
}

// Fetch event details
$query = "
    SELECT 
        e.*, 
        CONCAT(a.street, ', ', a.city, ', ', a.state, ' ', a.zip) AS fullAddress,
        a.latitude, 
        a.longitude,
        c.name AS courtName
    FROM 
        Event e
    JOIN 
        Location l ON e.locationID = l.locationID
    JOIN 
        Address a ON l.addressID = a.addressID
    LEFT JOIN
        Court c ON a.addressID = c.addressID
    WHERE 
        e.eventID = ?
";

$stmt = $con->prepare($query);
$stmt->bind_param("i", $eventID);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Event not found']);
    exit;
}

$event = $result->fetch_assoc();

echo json_encode([
    'success' => true,
    'event' => $event
]);
