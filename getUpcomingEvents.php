<?php
ob_start();
header('Content-Type: application/json');
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die(json_encode(['success' => false, 'message' => "Database connection failed"]));
}

// Initialize response
$response = ['success' => false, 'message' => 'Initialization error', 'events' => []];

try {
    session_start();
    if (!isset($_SESSION['user'])) {
        throw new Exception('User not authenticated', 401);
    }

    $requestedUserID = filter_input(INPUT_GET, 'userID', FILTER_VALIDATE_INT);
    $loggedInUserID = $_SESSION['user']['userID'];

    if (!$requestedUserID || $requestedUserID != $loggedInUserID) {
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
        (SELECT COUNT(*) FROM EventRegistration er WHERE er.eventID = e.eventID) AS registeredCount
    FROM Event e
    JOIN Location l ON e.locationID = l.locationID
    JOIN Court c ON l.addressID = c.addressID
    JOIN Address a ON c.addressID = a.addressID
    LEFT JOIN EventRegistration er ON er.eventID = e.eventID AND er.userID = ?  -- User registration check (LEFT JOIN to keep events without registration)
    WHERE (e.status = 'Upcoming' OR e.status = 'Ongoing')
    AND (e.createdByUserID = ? OR er.userID = ?)  -- Show events the user created or registered for
    AND (e.registrationDeadline IS NULL OR e.registrationDeadline >= NOW())
    GROUP BY e.eventID
    ORDER BY e.eventDate, e.eventTime
";


    $stmt = $con->prepare($query);
    if (!$stmt) {
        throw new Exception('Query preparation failed: ' . $con->error, 500);
    }

    $stmt->bind_param('iii', $loggedInUserID, $loggedInUserID, $loggedInUserID);
    if (!$stmt->execute()) {
        throw new Exception('Query execution failed: ' . $stmt->error, 500);
    }

    $result = $stmt->get_result();
    $events = $result->fetch_all(MYSQLI_ASSOC);

    // Convert numeric fields to proper types
    foreach ($events as &$event) {
        $event['latitude'] = (float)$event['latitude'];
        $event['longitude'] = (float)$event['longitude'];
        $event['maxParticipants'] = $event['maxParticipants'] ?? 0;
        $event['registeredCount'] = (int)$event['registeredCount'];
    }

    $response = [
        'success' => true,
        'events' => $events,
        'count' => count($events)
    ];
} catch (Exception $e) {
    http_response_code($e->getCode() ?: 500);
    $response['message'] = $e->getMessage();
    error_log("ERROR [getUpcomingEvents]: " . $e->getMessage());
} finally {
    echo json_encode($response);
    exit;
}
