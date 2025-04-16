<?php
// Start session and enable error reporting
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Database connection
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die("Couldn't connect to database: " . mysqli_connect_error());
}

// Get parameters from request
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 10; // Number of courts per page
$offset = ($page - 1) * $limit;

// Get filters from request
$searchTerm = isset($_GET['searchInput']) ? mysqli_real_escape_string($con, $_GET['searchInput']) : '';
$courtType = isset($_GET['court-type']) ? mysqli_real_escape_string($con, $_GET['court-type']) : '';
$locationSearch = isset($_GET['location-search']) ? mysqli_real_escape_string($con, $_GET['location-search']) : '';
$radius = isset($_GET['radius']) ? intval($_GET['radius']) : 0;

// Base query
$query = "
    SELECT c.courtID, c.name, CONCAT(a.street, ', ', a.city, ', ', a.state, ' ', a.zip) AS full_address, 
           c.latitude, c.longitude, c.profilePicture, COUNT(ap.userID) AS playerCount
    FROM Court c
    JOIN Address a ON c.addressID = a.addressID
    LEFT JOIN ActivePlayers ap ON c.courtID = ap.courtID
    WHERE a.addressType = 'Court'
";

// Apply filters
if (!empty($searchTerm)) {
    $query .= " AND (c.name LIKE '%$searchTerm%' OR a.city LIKE '%$searchTerm%' OR a.state LIKE '%$searchTerm%')";
}

if (!empty($courtType)) {
    $query .= " AND c.courtType = '$courtType'";
}

if (!empty($locationSearch)) {
    $query .= " AND a.zip = '$locationSearch'";
}

// Complete query with grouping and pagination
$query .= "
    GROUP BY c.courtID, c.name, a.street, a.city, a.state, a.zip, c.latitude, c.longitude, c.profilePicture
    ORDER BY playerCount DESC
    LIMIT $limit OFFSET $offset
";

$result = mysqli_query($con, $query);
if (!$result) {
    die("Error with SQL query: " . mysqli_error($con));
}

$courts = [];
while ($row = mysqli_fetch_assoc($result)) {
    $row['needs_geocoding'] = (empty($row['latitude']) || empty($row['longitude']));
    $courts[] = $row;
}

$defaultImage = 'Images/Courts/basketballBackground.jpg';

// Output JSON response
header('Content-Type: application/json');
echo json_encode([
    'success' => true,
    'data' => $courts,
    'hasMore' => count($courts) >= $limit
]);
