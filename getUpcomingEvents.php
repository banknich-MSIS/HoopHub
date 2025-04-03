<?php
header('Content-Type: application/json');
require_once 'db_connect.php';

// Initialize response with default values
$response = [
    'success' => false,
    'message' => 'An unexpected error occurred',
    'events' => []
];

try {
    // Validate and sanitize userID
    $userID = isset($_GET['userID']) ? (int)$_GET['userID'] : null;
    if (!$userID || $userID < 1) {
        throw new Exception('Invalid user ID. Please log in again.');
    }

    // Establish database connection
    if (!$con || !$con->ping()) {
        throw new Exception('Could not connect to database');
    }

    // Prepare query with 3-week date range and court information
    $query = "
        SELECT 
            e.eventID,
            e.eventName,
            DATE_FORMAT(e.eventDate, '%Y-%m-%d') AS eventDate,
            TIME_FORMAT(e.eventTime, '%H:%i:%s') AS eventTime,
            c.name AS courtName,
            CONCAT(a.street, ', ', a.city, ', ', a.state, ' ', a.zip) AS fullAddress,
            c.latitude,
            c.longitude,
            e.eventType,
            e.maxParticipants,
            (SELECT COUNT(*) FROM EventRegistration WHERE eventID = e.eventID) AS currentParticipants
        FROM Event e
        JOIN Location l ON e.locationID = l.locationID
        JOIN Address a ON l.addressID = a.addressID
        JOIN Court c ON a.addressID = c.addressID
        JOIN EventRegistration er ON e.eventID = er.eventID
        WHERE er.userID = ?
            AND e.eventDate BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 21 DAY)
            AND e.status = 'Active'
        ORDER BY e.eventDate ASC, e.eventTime ASC
        LIMIT 15
    ";

    // Prepare and execute statement
    $stmt = $con->prepare($query);
    if (!$stmt) {
        throw new Exception('Database preparation failed: ' . $con->error);
    }

    if (!$stmt->bind_param('i', $userID) || !$stmt->execute()) {
        throw new Exception('Query execution failed: ' . $stmt->error);
    }

    // Get and format results
    $result = $stmt->get_result();
    $events = [];

    while ($row = $result->fetch_assoc()) {
        // Ensure consistent data types
        $row['latitude'] = $row['latitude'] ? (float)$row['latitude'] : null;
        $row['longitude'] = $row['longitude'] ? (float)$row['longitude'] : null;
        $row['maxParticipants'] = (int)$row['maxParticipants'];
        $row['currentParticipants'] = (int)$row['currentParticipants'];

        $events[] = $row;
    }

    // Successful response
    $response = [
        'success' => true,
        'message' => '',
        'events' => $events,
        'count' => count($events)
    ];
} catch (Exception $e) {
    // Proper error response
    http_response_code(500);
    $response['message'] = 'Error: ' . $e->getMessage();
    error_log('[' . date('Y-m-d H:i:s') . '] getUpcomingEvents Error: ' . $e->getMessage() . "\n", 3, 'error_log.txt');
} finally {
    // Clean up resources
    if (isset($stmt)) $stmt->close();
    if (isset($con)) $con->close();

    // Ensure proper JSON encoding
    echo json_encode($response);
    exit;
}
