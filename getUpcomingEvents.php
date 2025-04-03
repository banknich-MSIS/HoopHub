<?php
ob_start();
header('Content-Type: application/json');
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die("Couldn't connect to database: " . mysqli_connect_error());
}

// Enable detailed error reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Initialize response
$response = ['success' => false, 'message' => 'Initialization error', 'events' => []];

try {
    // 1. Validate session
    session_start();
    if (!isset($_SESSION['user'])) {
        throw new Exception('User not authenticated', 401);
    }

    // 2. Get and validate userID
    $requestedUserID = filter_input(INPUT_GET, 'userID', FILTER_VALIDATE_INT);
    $loggedInUserID = $_SESSION['user']['userID'];

    if (!$requestedUserID || $requestedUserID != $loggedInUserID) {
        throw new Exception('Unauthorized access', 403);
    }

    // 3. Verify database connection
    if (!$con) {
        throw new Exception('Database connection failed', 500);
    }

    // 4. Prepare query with error handling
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
        a.street, a.city, a.state, a.zip
    FROM Event e
    LEFT JOIN Address a ON e.locationID = a.addressID
    JOIN EventRegistration er ON er.eventID = e.eventID
    WHERE (e.status = 'Upcoming' OR e.status = 'Ongoing')
    AND er.userID = ?  -- Only events the user has signed up for
    AND (e.registrationDeadline IS NULL OR e.registrationDeadline >= NOW())
    ORDER BY e.eventDate, e.eventTime
";




    $stmt = $con->prepare($query);
    if (!$stmt) {
        throw new Exception('Query preparation failed: ' . $con->error, 500);
    }

    // 5. Execute with parameter binding
    if (!$stmt->bind_param('i', $loggedInUserID) || !$stmt->execute()) {
        throw new Exception('Query execution failed: ' . $stmt->error, 500);
    }

    // 6. Process results
    $result = $stmt->get_result();
    $events = $result->fetch_all(MYSQLI_ASSOC);

    $response = [
        'success' => true,
        'events' => $events,
        'count' => count($events)
    ];
} catch (Exception $e) {
    http_response_code($e->getCode() ?: 500);
    $response['message'] = $e->getMessage();
    $response['error_details'] = $e->getTraceAsString(); // ADD THIS FOR DEBUGGING
    error_log("ERROR [getUpcomingEvents]: " . $e->getMessage());
} finally {
    echo json_encode($response); // Ensure this is executed
    exit;
}
