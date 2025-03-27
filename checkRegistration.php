<?php
// checkRegistration.php
header('Content-Type: application/json');

$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die("Couldn't connect to database: " . mysqli_connect_error());
}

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
