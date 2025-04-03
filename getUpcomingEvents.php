<?php
header('Content-Type: application/json');
require_once 'db_connect.php';

// Initialize response with default values
$response = [
    'success' => false,
    'message' => '',
    'events' => []
];

try {
    // 1. Validate session and user ID
    session_start();
    if (!isset($_SESSION['user'])) {
        throw new Exception('Authentication required', 401);
    }

    // 2. Get and validate userID
    $requestedUserID = filter_input(INPUT_GET, 'userID', FILTER_VALIDATE_INT);
    $loggedInUserID = $_SESSION['user']['userID'] ?? null;

    // 3. Security check - ensure user can only view their own events
    if (!$requestedUserID || $requestedUserID != $loggedInUserID) {
        throw new Exception('Unauthorized access', 403);
    }

    // 4. Database query with improved date handling
    $query = "SELECT 
                e.eventID, 
                e.eventName,
                DATE_FORMAT(e.eventDate, '%M %e, %Y') AS formattedDate,
                DATE_FORMAT(e.eventTime, '%h:%i %p') AS formattedTime,
                e.eventDate,
                e.eventTime,
                c.name AS courtName,
                CONCAT(a.street, ', ', a.city, ', ', a.state) AS location,
                e.eventType,
                e.eventDescription
              FROM EventRegistration er
              JOIN Event e ON er.eventID = e.eventID
              JOIN Location l ON e.locationID = l.locationID
              JOIN Court c ON l.addressID = c.addressID
              JOIN Address a ON c.addressID = a.addressID
              WHERE er.userID = ?
              AND (e.eventDate > CURDATE() OR 
                  (e.eventDate = CURDATE() AND e.eventTime >= TIME(NOW())))
              ORDER BY e.eventDate ASC, e.eventTime ASC
              LIMIT 15";

    $stmt = $con->prepare($query);
    if (!$stmt) {
        throw new Exception('Database preparation failed: ' . $con->error, 500);
    }

    $stmt->bind_param('i', $loggedInUserID);
    if (!$stmt->execute()) {
        throw new Exception('Database query failed: ' . $stmt->error, 500);
    }

    $result = $stmt->get_result();
    $events = [];

    while ($row = $result->fetch_assoc()) {
        // Format data for frontend
        $row['dateTime'] = $row['formattedDate'] . ' at ' . $row['formattedTime'];
        $events[] = $row;
    }

    $response = [
        'success' => true,
        'events' => $events,
        'count' => count($events)
    ];
} catch (Exception $e) {
    // Detailed error response
    http_response_code($e->getCode() ?: 500);
    $response['message'] = $e->getMessage();
    error_log("getUpcomingEvents Error: " . $e->getMessage());
} finally {
    // Ensure JSON output
    header('Content-Type: application/json');
    echo json_encode($response);

    // Clean up resources
    if (isset($stmt)) $stmt->close();
    if (isset($con)) $con->close();
    exit;
}
