<?php
ob_start();
header('Content-Type: application/json');
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die(json_encode(['success' => false, 'message' => "Database connection failed: " . mysqli_connect_error()]));
}

// Initialize response
$response = ['success' => false, 'message' => '', 'events' => []];

try {
    session_start();
    if (!isset($_SESSION['user'])) {
        throw new Exception('User not authenticated', 401);
    }

    $requestedUserID = filter_input(INPUT_GET, 'userID', FILTER_VALIDATE_INT);
    $loggedInUserID = $_SESSION['user']['userID'];

    if (!$requestedUserID) {
        throw new Exception('Invalid user ID', 400);
    }

    if ($requestedUserID != $loggedInUserID) {
        throw new Exception('Unauthorized access', 403);
    }

    $query = "
    SELECT
        e.eventID,
        e.eventName,
        e.eventDate,
        e.eventTime,
        e.eventType,
        e.eventDescription,
        e.createdByUserID,
        e.maxParticipants,
        e.status,
        e.isPublic,
        e.registrationDeadline,
        c.latitude,
        c.longitude,
        c.name AS courtName,
        CONCAT(a.street, ', ', a.city, ', ', a.state, ' ', a.zip) AS fullAddress,
        (SELECT COUNT(*) FROM EventRegistration WHERE eventID = e.eventID) AS registeredCount
    FROM Event e
    JOIN Court c ON e.courtID = c.courtID
    JOIN Address a ON c.addressID = a.addressID
    LEFT JOIN EventRegistration er ON er.eventID = e.eventID AND er.userID = ?
    WHERE (e.status = 'Upcoming' OR e.status = 'Ongoing')
    AND (e.createdByUserID = ? OR er.eventID IS NOT NULL)
    GROUP BY e.eventID
    ORDER BY e.eventDate, e.eventTime
    LIMIT 10
    ";

    $stmt = $con->prepare($query);
    if (!$stmt) {
        throw new Exception('Query preparation failed: ' . $con->error, 500);
    }

    $stmt->bind_param('ii', $loggedInUserID, $loggedInUserID);
    if (!$stmt->execute()) {
        throw new Exception('Query execution failed: ' . $stmt->error, 500);
    }

    $result = $stmt->get_result();
    $events = $result->fetch_all(MYSQLI_ASSOC);

    // Convert numeric fields to proper types
    foreach ($events as &$event) {
        $event['latitude'] = isset($event['latitude']) ? (float)$event['latitude'] : null;
        $event['longitude'] = isset($event['longitude']) ? (float)$event['longitude'] : null;
        $event['maxParticipants'] = isset($event['maxParticipants']) ? (int)$event['maxParticipants'] : 0;
        $event['registeredCount'] = isset($event['registeredCount']) ? (int)$event['registeredCount'] : 0;
    }

    $response = [
        'success' => true,
        'message' => 'Events retrieved successfully',
        'events' => $events,
        'count' => count($events)
    ];
} catch (Exception $e) {
    http_response_code($e->getCode() ?: 500);
    $response['message'] = $e->getMessage();
    error_log("ERROR [getUpcomingEvents]: " . $e->getMessage() . "\nQuery: " . $query);
} finally {
    echo json_encode($response);
    ob_end_flush();
    exit;
}
