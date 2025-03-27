<?php
// checkRegistration.php
header('Content-Type: application/json');

require_once 'db_connect.php'; // Your database connection file

$eventID = $_GET['eventID'] ?? null;
$userID = $_GET['userID'] ?? null;

if (!$eventID || !$userID) {
    echo json_encode(['success' => false, 'message' => 'Missing parameters']);
    exit;
}

try {
    $stmt = $con->prepare("SELECT 1 FROM EventRegistration WHERE eventID = ? AND userID = ?");
    $stmt->bind_param("ii", $eventID, $userID);
    $stmt->execute();
    $result = $stmt->get_result();

    echo json_encode([
        'success' => true,
        'isRegistered' => $result->num_rows > 0
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
