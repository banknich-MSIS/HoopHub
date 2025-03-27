<?php
// Set headers FIRST to ensure proper content type
header('Content-Type: application/json');

// Enable proper error handling
ini_set('display_errors', 0); // Don't show errors to users
ini_set('log_errors', 1); // Log errors instead
ini_set('error_log', '/home/team44/logs/php_errors.log'); // Set error log path

require_once 'db_connect.php';

$response = ['success' => false, 'message' => ''];

try {
    // Verify request method
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method');
    }

    // Get input data
    $input = json_decode(file_get_contents('php://input'), true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        parse_str(file_get_contents('php://input'), $input);
    }

    $eventID = $input['eventID'] ?? null;
    $userID = $input['userID'] ?? null;

    // Validate input
    if (empty($eventID) || empty($userID)) {
        throw new Exception('Missing required parameters');
    }

    // Prepare and execute query
    $stmt = $con->prepare("DELETE FROM EventRegistration WHERE eventID = ? AND userID = ?");
    if (!$stmt) {
        throw new Exception('Database prepare failed: ' . $con->error);
    }

    $stmt->bind_param("ii", $eventID, $userID);

    if (!$stmt->execute()) {
        throw new Exception('Execution failed: ' . $stmt->error);
    }

    $response['success'] = true;
    $response['message'] = 'Registration cancelled successfully';
    $response['affected_rows'] = $stmt->affected_rows;
} catch (Exception $e) {
    http_response_code(500);
    $response['message'] = $e->getMessage();
}

// Ensure only JSON is output
echo json_encode($response);
exit;
