<?php
// This MUST be the first line
header('Content-Type: application/json');

// Disable HTML errors and enable logging
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', '/home/team44/logs/php_errors.log');

// Start with clean output buffer
ob_start();

$response = [
    'success' => false,
    'message' => 'An error occurred'
];

try {
    // 1. Verify POST method
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Only POST requests allowed');
    }

    // 2. Get and decode input
    $input = file_get_contents('php://input');
    $data = json_decode($input, true) ?: $_POST; // Fallback to regular POST

    // 3. Validate required fields
    if (empty($data['eventID']) || empty($data['userID'])) {
        throw new Exception('Missing eventID or userID');
    }

    // 4. Connect to database
    require_once 'db_connect.php';
    if (!$con) {
        throw new Exception('Database connection failed');
    }

    // 5. Prepare and execute query
    $stmt = $con->prepare("DELETE FROM EventRegistration WHERE eventID = ? AND userID = ?");
    if (!$stmt) {
        throw new Exception('Prepare failed: ' . $con->error);
    }

    $stmt->bind_param("ii", $data['eventID'], $data['userID']);
    if (!$stmt->execute()) {
        throw new Exception('Execute failed: ' . $stmt->error);
    }

    // Success
    $response = [
        'success' => true,
        'message' => 'Registration cancelled',
        'affected_rows' => $stmt->affected_rows
    ];
} catch (Exception $e) {
    http_response_code(500);
    $response['message'] = $e->getMessage();
}

// Clean any accidental output and send JSON
ob_end_clean();
echo json_encode($response);
exit;
