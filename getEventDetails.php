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
    if ($eventID === false || $eventID === null || $eventID < 1) {
        throw new Exception("Invalid event ID");
    }

    // Prepare and execute query - now using courtID directly from Event table
    $query = "
        SELECT e.*, 
               c.name AS courtName,
               CONCAT(a.street, ', ', a.city, ', ', a.state, ' ', a.zip) AS fullAddress,
               c.latitude, c.longitude,
               (SELECT COUNT(*) FROM EventRegistration WHERE eventID = e.eventID) AS registeredCount,
               u.userName AS creatorName
        FROM Event e
        JOIN Court c ON e.courtID = c.courtID
        JOIN Address a ON c.addressID = a.addressID
        JOIN User u ON e.createdByUserID = u.userID
        WHERE e.eventID = ?
    ";

    $stmt = $con->prepare($query);
    if (!$stmt) {
        throw new Exception("Prepare failed: " . $con->error);
    }

    $stmt->bind_param("i", $eventID);
    if (!$stmt->execute()) {
        throw new Exception("Execute failed: " . $stmt->error);
    }

    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        throw new Exception("Event not found");
    }

    $event = $result->fetch_assoc();

    // Validate coordinates
    if (!is_numeric($event['latitude']) || !is_numeric($event['longitude'])) {
        // If coordinates are invalid, try to geocode the address
        $address = $event['fullAddress'];
        $geocode = json_decode(file_get_contents(
            "https://nominatim.openstreetmap.org/search?format=json&q=" . urlencode($address)
        ), true);

        if (!empty($geocode)) {
            $event['latitude'] = (float)$geocode[0]['lat'];
            $event['longitude'] = (float)$geocode[0]['lon'];
        } else {
            // Fallback to default coordinates if geocoding fails
            $event['latitude'] = 39.1653;
            $event['longitude'] = -86.5264;
        }
    } else {
        // Convert to float to ensure proper JSON encoding
        $event['latitude'] = (float)$event['latitude'];
        $event['longitude'] = (float)$event['longitude'];
    }

    // Ensure numeric fields are properly typed
    $event['maxParticipants'] = $event['maxParticipants'] !== null ? (int)$event['maxParticipants'] : null;
    $event['registeredCount'] = (int)$event['registeredCount'];

    // Format date/time fields if needed
    $event['eventDate'] = date('Y-m-d', strtotime($event['eventDate']));
    $event['eventTime'] = date('H:i:s', strtotime($event['eventTime']));

    // Return success response
    echo json_encode([
        'success' => true,
        'event' => $event
    ]);
} catch (Exception $e) {
    // Return error response
    http_response_code(400); // Bad Request
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
} finally {
    if (isset($stmt)) {
        $stmt->close();
    }
    if (isset($con)) {
        $con->close();
    }
}
