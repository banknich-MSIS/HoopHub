<?php
header('Content-Type: application/json');

try {
    // Database connection
    $con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
    if (!$con) {
        throw new Exception("Database connection failed: " . mysqli_connect_error());
    }

    // Get and validate event ID
    $eventID = filter_input(INPUT_GET, 'eventID', FILTER_VALIDATE_INT);
    if ($eventID === false || $eventID === null) {
        throw new Exception("Invalid event ID");
    }

    // Prepare and execute query - IMPORTANT: Using Court's coordinates (c.latitude/c.longitude)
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
            e.locationID,
            CONCAT(a.street, ', ', a.city, ', ', a.state, ' ', a.zip) AS fullAddress,
            c.latitude,  -- Using Court's coordinates
            c.longitude, -- Using Court's coordinates
            c.name AS courtName,
            c.courtID,
            a.street,
            a.city,
            a.state,
            a.zip
        FROM 
            Event e
        JOIN 
            Location l ON e.locationID = l.locationID
        JOIN 
            Address a ON l.addressID = a.addressID
        JOIN  -- Changed from LEFT JOIN to ensure we only get events with valid courts
            Court c ON a.addressID = c.addressID
        WHERE 
            e.eventID = ?
    ";

    $stmt = $con->prepare($query);
    if (!$stmt) {
        throw new Exception("Prepare failed: " . $con->error);
    }

    $stmt->bind_param("i", $eventID);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        throw new Exception("Event not found");
    }

    $event = $result->fetch_assoc();

    // Validate coordinates
    if (!is_numeric($event['latitude']) || !is_numeric($event['longitude'])) {
        throw new Exception("Invalid court coordinates");
    }

    // Convert to float to ensure proper JSON encoding
    $event['latitude'] = (float)$event['latitude'];
    $event['longitude'] = (float)$event['longitude'];

    // Ensure maxParticipants is a number (convert NULL to 0)
    $event['maxParticipants'] = $event['maxParticipants'] ?? 0;

    // Return success response
    echo json_encode([
        'success' => true,
        'event' => $event
    ]);
} catch (Exception $e) {
    // Return error response
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
} finally {
    if (isset($con)) {
        $con->close();
    }
}
