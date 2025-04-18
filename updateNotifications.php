<?php
session_start();
header("Content-Type: application/json");

if (!isset($_SESSION['user']['userID'])) {
    echo json_encode(["success" => false, "message" => "Not logged in"]);
    exit;
}

$settings = [
    'emailEventInvites' => isset($_POST['emailEventInvites']),
    'emailFriendRequests' => isset($_POST['emailFriendRequests']),
    'emailGameUpdates' => isset($_POST['emailGameUpdates']),
    'pushMessages' => isset($_POST['pushMessages']),
    'pushEventReminders' => isset($_POST['pushEventReminders'])
];

echo json_encode([
    "success" => true,
    "message" => "Notification settings updated",
    "settings" => $settings
]);
