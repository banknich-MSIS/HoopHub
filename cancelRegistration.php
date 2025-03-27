<?php
header('Content-Type: application/json');
ob_start(); // Start output buffering

try {
    // 1. Verify POST method
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Only POST requests allowed');
    }

    // 2. Get input (both JSON and form-data)
    $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;

    // 3. Validate required fields
    if (empty($input['eventID']) || empty($input['userID'])) {
        throw new Exception('Missing eventID or userID');
    }

    // 4. Connect to database
    $con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
    if (!$con) {
        die("Couldn't connect to database: " . mysqli_connect_error());
    }
    if (!isset($con) || !$con instanceof mysqli) {
        throw new Exception('Database connection failed');
    }

    // 5. Execute query
    $stmt = $con->prepare("DELETE FROM EventRegistration WHERE eventID = ? AND userID = ?");
    if (!$stmt) {
        throw new Exception('Prepare failed: ' . $con->error);
    }

    $stmt->bind_param("ii", $input['eventID'], $input['userID']);
    if (!$stmt->execute()) {
        throw new Exception('Execute failed: ' . $stmt->error);
    }

    // Success response
    echo json_encode([
        'success' => true,
        'message' => 'Registration cancelled',
        'affected_rows' => $stmt->affected_rows
    ]);
} catch (Exception $e) {
    // Error response
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

ob_end_flush();
exit;
