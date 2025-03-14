<?php
// filterCourts.php
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Database connection
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die("Couldn't connect to database: " . mysqli_connect_error());
}

// Get search term and filters from the request
$searchTerm = isset($_GET['searchInput']) ? $_GET['searchInput'] : '';
$courtType = isset($_GET['court-type']) ? $_GET['court-type'] : '';
$locationSearch = isset($_GET['location-search']) ? $_GET['location-search'] : '';
$radius = isset($_GET['radius']) ? $_GET['radius'] : '';

// Fetch filtered courts
$filteredCourtsQuery = "
    SELECT c.courtID, c.name, CONCAT(a.street, ', ', a.city, ', ', a.state, ' ', a.zip) AS full_address, 
           c.latitude, c.longitude, c.profilePicture, COUNT(ap.userID) AS playerCount
    FROM Court c
    JOIN Address a ON c.addressID = a.addressID
    LEFT JOIN ActivePlayers ap ON c.courtID = ap.courtID
    WHERE a.addressType = 'Court'
";

// Apply filters
if (!empty($searchTerm)) {
    $filteredCourtsQuery .= " AND (c.name LIKE '%$searchTerm%' OR a.city LIKE '%$searchTerm%' OR a.state LIKE '%$searchTerm%')";
}

if (!empty($courtType)) {
    $filteredCourtsQuery .= " AND c.type = '$courtType'";
}

if (!empty($locationSearch)) {
    $filteredCourtsQuery .= " AND a.zip = '$locationSearch'";
}

// Group and order
$filteredCourtsQuery .= "
    GROUP BY c.courtID, c.name, a.street, a.city, a.state, a.zip, c.latitude, c.longitude, c.profilePicture
    ORDER BY playerCount DESC
";

$result = mysqli_query($con, $filteredCourtsQuery);
if (!$result) {
    die("Error with SQL query: " . mysqli_error($con));
}

$filteredCourts = [];
while ($row = mysqli_fetch_assoc($result)) {
    $filteredCourts[] = $row;
}

// Debugging: Log the fetched data
error_log("Fetched courts: " . print_r($filteredCourts, true));

// Return JSON response
header('Content-Type: application/json');
echo json_encode($filteredCourts);
