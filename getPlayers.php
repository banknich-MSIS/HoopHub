<?php
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Database connection
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die(json_encode(["success" => false, "message" => "Database connection failed"]));
}

// Get courtID from the request
$courtID = isset($_GET['courtID']) ? intval($_GET['courtID']) : 0;
if ($courtID <= 0) {
    die(json_encode(["success" => false, "message" => "Invalid court ID"]));
}

// Fetch players currently at the court
$query = "
    SELECT u.userID, u.firstName, u.lastName, u.profilePicture, u.userName, u.accountCreatedDate
    FROM ActivePlayers ap
    JOIN User u ON ap.userID = u.userID
    WHERE ap.courtID = ?
";
$stmt = $con->prepare($query);
$stmt->bind_param("i", $courtID);
$stmt->execute();
$result = $stmt->get_result();

$players = [];
while ($row = $result->fetch_assoc()) {
    $players[] = $row;
}

// Return JSON response
echo json_encode(["success" => true, "players" => $players]);

mysqli_close($con);
