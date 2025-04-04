<?php
ob_start();
header('Content-Type: application/json');
require_once 'db_connection.php'; // Your DB config

$response = ['success' => false, 'message' => '', 'html' => '', 'count' => 0];

try {
    session_start();
    if (!isset($_SESSION['user']['userID'])) {
        throw new Exception('Authentication required', 401);
    }

    $userID = $_SESSION['user']['userID'];

    $query = "
        SELECT 
            e.eventID, e.eventName, e.eventDate, e.eventTime,
            e.eventType, e.isPublic, e.eventDescription,
            c.name AS courtName, c.latitude, c.longitude,
            CONCAT(a.street, ', ', a.city, ', ', a.state, ' ', a.zip) AS fullAddress,
            (SELECT COUNT(*) FROM EventRegistration WHERE eventID = e.eventID) AS registeredCount,
            e.maxParticipants,
            EXISTS(SELECT 1 FROM EventRegistration WHERE eventID = e.eventID AND userID = ?) AS isRegistered,
            (e.createdByUserID = ?) AS isCreator
        FROM Event e
        JOIN Location l ON e.locationID = l.locationID
        JOIN Court c ON l.addressID = c.addressID
        JOIN Address a ON c.addressID = a.addressID
        JOIN EventRegistration er ON e.eventID = er.eventID
        WHERE er.userID = ?
        AND e.eventDate >= CURDATE()
        ORDER BY e.eventDate ASC
        LIMIT 10";

    $stmt = $con->prepare($query);
    $stmt->bind_param('iii', $userID, $userID, $userID);
    $stmt->execute();
    $events = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    // Generate HTML on server side
    $html = '';
    foreach ($events as $event) {
        $dateTime = date('D, M j g:i A', strtotime($event['eventDate'] . ' ' . $event['eventTime']));
        $spotsLeft = $event['maxParticipants'] > 0
            ? $event['registeredCount'] . '/' . $event['maxParticipants']
            : $event['registeredCount'] . ' going';

        $privateBadge = !$event['isPublic'] ? '<span class="private-badge">Private</span>' : '';
        $deleteButton = $event['isCreator']
            ? '<button class="delete-btn" data-event-id="' . $event['eventID'] . '">Delete</button>'
            : '';

        $html .= '
        <div class="upcoming-event-card" data-event-id="' . $event['eventID'] . '">
            <div class="event-header">
                <h3>' . htmlspecialchars($event['eventName']) . '</h3>
                <span class="event-type ' . htmlspecialchars(strtolower($event['eventType'])) . '">
                    ' . htmlspecialchars($event['eventType']) . '
                </span>
                ' . $privateBadge . '
            </div>
            <div class="event-details">
                <p><i class="far fa-calendar-alt"></i> ' . htmlspecialchars($dateTime) . '</p>
                <p><i class="fas fa-map-marker-alt"></i> ' . htmlspecialchars($event['courtName']) . '</p>
                <p><i class="fas fa-users"></i> ' . htmlspecialchars($spotsLeft) . '</p>
                <button class="details-btn" data-event-id="' . $event['eventID'] . '">
                    View Details
                </button>
                ' . $deleteButton . '
            </div>
        </div>';
    }

    $response = [
        'success' => true,
        'html' => $html ?: '<div class="no-events">No upcoming events</div>',
        'count' => count($events),
        'events' => $events // Raw data for debugging
    ];
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
    http_response_code($e->getCode() ?: 500);
} finally {
    ob_end_clean();
    echo json_encode($response);
    exit;
}
