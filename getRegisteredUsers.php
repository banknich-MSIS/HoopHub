<?php
session_start();
header('Content-Type: application/json');

$eventID = $_GET['eventID'] ?? null;

if (!$eventID) {
    echo json_encode(["success" => false, "message" => "Event ID is required."]);
    exit;
}

$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    echo json_encode(["success" => false, "message" => "Database connection failed."]);
    exit;
}

$query = "
    SELECT u.userID, u.firstName, u.lastName, u.email
    FROM EventRegistration er
    JOIN User u ON er.userID = u.userID
    WHERE er.eventID = ?
";
$stmt = $con->prepare($query);
$stmt->bind_param("i", $eventID);
$stmt->execute();
$result = $stmt->get_result();

$users = [];
while ($row = $result->fetch_assoc()) {
    $users[] = $row;
}

echo json_encode(["success" => true, "users" => $users]);

$stmt->close();
$con->close();
?>