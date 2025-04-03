<?php
header('Content-Type: application/json');
require_once 'db_connect.php';

$response = [
    'success' => false,
    'message' => '',
    'events' => []
];

try {
    // Validate user ID
    $userID = filter_input(INPUT_GET, 'userID', FILTER_VALIDATE_INT);
    if (!$userID || $userID < 1) {
        throw new Exception('Invalid user ID');
    }

    // Prepare query with explicit field selection
    $query = "
        SELECT 
            e.eventID, 
            e.eventName, 
            DATE_FORMAT(e.eventDate, '%Y-%m-%d') AS eventDate,
            TIME_FORMAT(e.eventTime, '%H:%i:%s') AS eventTime,
            CONCAT(a.street, ', ', a.city, ', ', a.state, ' ', a.zip) AS fullAddress,
            c.name AS courtName,
            c.latitude,
            c.longitude
        FROM 
            Event e
        JOIN 
            Location l ON e.locationID = l.locationID
        JOIN 
            Address a ON l.addressID = a.addressID
        JOIN 
            Court c ON a.addressID = c.addressID
        JOIN 
            EventRegistration er ON e.eventID = er.eventID
        WHERE 
            er.userID = ?
            AND e.eventDate BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 21 DAY)
        ORDER BY 
            e.eventDate ASC, e.eventTime ASC
        LIMIT 10
    ";

    // Execute query
    $stmt = $con->prepare($query);
    if (!$stmt) {
        throw new Exception('Failed to prepare query: ' . $con->error);
    }

    $stmt->bind_param("i", $userID);
    if (!$stmt->execute()) {
        throw new Exception('Execution failed: ' . $stmt->error);
    }

    $result = $stmt->get_result();
    if (!$result) {
        throw new Exception('Failed to get results: ' . $stmt->error);
    }

    // Format dates consistently
    $events = [];
    while ($row = $result->fetch_assoc()) {
        // Ensure coordinates are numeric
        $row['latitude'] = isset($row['latitude']) ? (float)$row['latitude'] : null;
        $row['longitude'] = isset($row['longitude']) ? (float)$row['longitude'] : null;
        $events[] = $row;
    }

    $response = [
        'success' => true,
        'events' => $events
    ];
} catch (Exception $e) {
    http_response_code(500);
    $response['message'] = 'Server error: ' . $e->getMessage();
    error_log('getUpcomingEvents error: ' . $e->getMessage());
} finally {
    // Ensure proper JSON encoding
    echo json_encode($response);

    // Clean up
    if (isset($stmt)) $stmt->close();
    if (isset($con)) $con->close();
}
