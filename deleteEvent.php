<?php
session_start();
header('Content-Type: application/json');

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); // Method Not Allowed
    echo json_encode(["success" => false, "message" => "Only POST method is allowed"]);
    exit;
}

// Check if user is logged in
if (!isset($_SESSION['user'])) {
    http_response_code(401); // Unauthorized
    echo json_encode(["success" => false, "message" => "You must be logged in to delete events"]);
    exit;
}

// Get event ID from POST data
$eventID = $_POST['eventID'] ?? null;

if (!$eventID || !is_numeric($eventID)) {
    http_response_code(400); // Bad Request
    echo json_encode(["success" => false, "message" => "Valid event ID is required"]);
    exit;
}

$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    http_response_code(500); // Internal Server Error
    echo json_encode(["success" => false, "message" => "Database connection failed"]);
    exit;
}

// Begin transaction
mysqli_begin_transaction($con);

try {
    // 1. First delete from EventRegistration to maintain referential integrity
    $query = "DELETE FROM EventRegistration WHERE eventID = ?";
    $stmt = $con->prepare($query);
    $stmt->bind_param("i", $eventID);

    if (!$stmt->execute()) {
        throw new Exception("Failed to delete event registrations");
    }
    $stmt->close();

    // 2. Verify user is the creator before deleting
    $query = "SELECT createdByUserID FROM Event WHERE eventID = ?";
    $stmt = $con->prepare($query);
    $stmt->bind_param("i", $eventID);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        throw new Exception("Event not found");
    }

    $event = $result->fetch_assoc();
    $stmt->close();

    if ($event['createdByUserID'] != $_SESSION['user']['userID']) {
        throw new Exception("You are not authorized to delete this event");
    }

    // 3. Now delete the event
    $query = "DELETE FROM Event WHERE eventID = ?";
    $stmt = $con->prepare($query);
    $stmt->bind_param("i", $eventID);

    if (!$stmt->execute()) {
        throw new Exception("Failed to delete event");
    }

    // Commit if all went well
    mysqli_commit($con);

    echo json_encode(["success" => true, "message" => "Event deleted successfully"]);
} catch (Exception $e) {
    // Rollback on error
    mysqli_rollback($con);
    http_response_code(500);
    echo json_encode(["success" => false, "message" => $e->getMessage()]);
} finally {
    if (isset($stmt)) $stmt->close();
    $con->close();
}
