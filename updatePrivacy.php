<?php
session_start();
header("Content-Type: application/json");

// Simple validation
if (!isset($_SESSION['user']['userID'])) {
    echo json_encode(["success" => false, "message" => "Not logged in"]);
    exit;
}

// In a real app, you would validate and sanitize these inputs
$settings = [
    'profilePublic' => isset($_POST['profilePublic']),
    'activityPublic' => isset($_POST['activityPublic']),
    'allowFriendRequests' => isset($_POST['allowFriendRequests']),
    'messagePrivacy' => $_POST['messagePrivacy'] ?? 'friends'
];

// Here you would normally save to database
// For MVP, we'll just return success

echo json_encode([
    "success" => true,
    "message" => "Privacy settings updated",
    "settings" => $settings
]);
