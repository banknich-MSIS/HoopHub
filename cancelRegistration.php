<?php
header('Content-Type: application/json');

require_once 'db_connect.php'; // Your database connection file

$response = ['success' => false, 'message' => ''];

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method');
    }

    $data = json_decode(file_get_contents('php://input'), true);
    $eventID = $_POST['eventID'] ?? null;
    $userID = $_POST['userID'] ?? null;

    if (!$eventID || !$userID) {
        throw new Exception('Missing required parameters');
    }

    // Delete the registration
    $stmt = $con->prepare("DELETE FROM EventRegistration WHERE eventID = ? AND userID = ?");
    $stmt->bind_param("ii", $eventID, $userID);
    $stmt->execute();

    if ($stmt->affected_rows > 0) {
        $response['success'] = true;
        $response['message'] = 'Registration cancelled successfully';
    } else {
        $response['message'] = 'No registration found to cancel';
    }
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
