<?php
header('Content-Type: application/json');

// Enable error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Include your database connection
require_once 'db_connect.php';

$response = ['success' => false, 'message' => ''];

try {
    // Verify request method
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method. Only POST allowed.');
    }

    // Get input data
    $input = file_get_contents('php://input');
    parse_str($input, $data);

    $eventID = $data['eventID'] ?? null;
    $userID = $data['userID'] ?? null;

    // Validate input
    if (!$eventID || !$userID) {
        throw new Exception('Missing required parameters: eventID and userID are required');
    }

    if (!is_numeric($eventID) || !is_numeric($userID)) {
        throw new Exception('Invalid parameter format: eventID and userID must be numeric');
    }

    // Prepare the delete statement
    $stmt = $con->prepare("DELETE FROM EventRegistration WHERE eventID = ? AND userID = ?");
    if (!$stmt) {
        throw new Exception('Failed to prepare statement: ' . $con->error);
    }

    $stmt->bind_param("ii", $eventID, $userID);
    $executed = $stmt->execute();

    if (!$executed) {
        throw new Exception('Failed to execute statement: ' . $stmt->error);
    }

    $response['success'] = true;
    $response['message'] = 'Registration cancelled successfully';
    $response['affected_rows'] = $stmt->affected_rows;
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
    http_response_code(500); // Set HTTP status code
}

echo json_encode($response);
exit;
