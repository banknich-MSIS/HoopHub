<?php
header('Content-Type: application/json');
require_once 'db_connect.php';

$response = ['success' => true, 'events' => []]; // Optimistic default

try {
    // Validate user ID
    $userID = filter_input(INPUT_GET, 'userID', FILTER_VALIDATE_INT);
    if (!$userID || $userID < 1) {
        throw new Exception('Invalid user ID', 400);
    }

    // Simple bulletproof query
    $query = "SELECT 
                e.eventID, 
                e.eventName,
                DATE_FORMAT(e.eventDate, '%Y-%m-%d') AS eventDate,
                TIME_FORMAT(e.eventTime, '%H:%i') AS eventTime,
                c.name AS courtName,
                CONCAT(a.street, ', ', a.city) AS shortAddress,
                e.eventType
              FROM EventRegistration er
              JOIN Event e ON er.eventID = e.eventID
              JOIN Location l ON e.locationID = l.locationID
              JOIN Court c ON l.addressID = c.addressID
              JOIN Address a ON c.addressID = a.addressID
              WHERE er.userID = ?
              AND e.eventDate >= CURDATE()
              ORDER BY e.eventDate ASC, e.eventTime ASC
              LIMIT 15";

    $stmt = $con->prepare($query);
    if (!$stmt) {
        throw new Exception('Database preparation failed', 500);
    }

    $stmt->bind_param('i', $userID);
    if (!$stmt->execute()) {
        throw new Exception('Database query failed', 500);
    }

    $result = $stmt->get_result();
    $response['events'] = $result->fetch_all(MYSQLI_ASSOC);
} catch (Exception $e) {
    // Graceful error response
    http_response_code($e->getCode() ?: 500);
    $response = [
        'success' => false,
        'message' => $e->getMessage(),
        'events' => []
    ];
} finally {
    // Ensure JSON output
    header('Content-Type: application/json');
    echo json_encode($response);

    // Clean up
    if (isset($stmt)) $stmt->close();
    if (isset($con)) $con->close();
    exit;
}
