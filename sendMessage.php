<?php
session_start();
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die("Error: Could not connect to the database.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user'])) {
    $sender_id = $_SESSION['user']['userID'];
    $recipient_id = (int)$_POST['recipient_id'];
    $message = trim($_POST['message']);

    if ($message !== '' && $recipient_id > 0) {
        $stmt = $con->prepare("INSERT INTO Messages (sender_id, receiver_id, message_text) VALUES (?, ?, ?)");
        $stmt->bind_param("iis", $sender_id, $recipient_id, $message);
        $stmt->execute();

        // Update "last_message" in a threads table if you have one
    }

    header('Content-Type: application/json');
    echo json_encode(['status' => 'success']);
}
