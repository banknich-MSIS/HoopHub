<?php
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Database connection
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die(json_encode(['success' => false, 'error' => "Couldn't connect to database"]));
}

// Get parameters
$searchTerm = isset($_GET['searchInput']) ? mysqli_real_escape_string($con, $_GET['searchInput']) : '';
$courtType = isset($_GET['court-type']) ? mysqli_real_escape_string($con, $_GET['court-type']) : '';
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Base query - JUST fetches all courts (radius filtering happens in JavaScript)
$query = "
    SELECT c.courtID, c.name, CONCAT(a.street, ', ', a.city, ', ', a.state, ' ', a.zip) AS full_address, 
           c.latitude, c.longitude, c.profilePicture, COUNT(ap.userID) AS playerCount, c.type
    FROM Court c
    JOIN Address a ON c.addressID = a.addressID
    LEFT JOIN ActivePlayers ap ON c.courtID = ap.courtID
    WHERE a.addressType = 'Court'
";

// Apply basic filters
if (!empty($searchTerm)) {
    $query .= " AND (c.name LIKE '%$searchTerm%' OR a.city LIKE '%$searchTerm%' OR a.state LIKE '%$searchTerm%')";
}
if (!empty($courtType)) {
    $query .= " AND c.type = '$courtType'";
}

$query .= "
    GROUP BY c.courtID, c.name, a.street, a.city, a.state, a.zip, c.latitude, c.longitude, c.profilePicture, c.type
    ORDER BY playerCount DESC
";

if ($page > 1) {
    $query .= " LIMIT $limit OFFSET $offset";
}

$result = mysqli_query($con, $query);
if (!$result) {
    die(json_encode(['success' => false, 'error' => mysqli_error($con)]));
}

$courts = [];
while ($row = mysqli_fetch_assoc($result)) {
    $courts[] = $row;
}

echo json_encode(['success' => true, 'data' => $courts]);
