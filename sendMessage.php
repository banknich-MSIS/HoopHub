<?php
session_start();
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die("Error: Could not connect to the database.");
}

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['user'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$sender_id = $_SESSION['user']['userID'];
$recipient_id = (int)$_POST['recipient_id'];
$message = trim($_POST['message']);

// Validate friendship
$stmt = $con->prepare("SELECT 1 FROM Friendship 
                      WHERE ((userID1 = ? AND userID2 = ?) OR (userID1 = ? AND userID2 = ?))
                      AND status = 'accepted'");
$stmt->bind_param("iiii", $sender_id, $recipient_id, $recipient_id, $sender_id);
$stmt->execute();

if ($stmt->get_result()->num_rows === 0) {
    echo json_encode(['status' => 'error', 'message' => 'You can only message friends']);
    exit;
}

// Insert message
$stmt = $con->prepare("INSERT INTO Messages (sender_id, receiver_id, message_text) VALUES (?, ?, ?)");
$stmt->bind_param("iis", $sender_id, $recipient_id, $message);

if ($stmt->execute()) {
    echo json_encode(['status' => 'success']);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Failed to send message']);
}
