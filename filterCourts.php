<?php
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Database connection
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die("Couldn't connect to database: " . mysqli_connect_error());
}

// Get all filter parameters from the request
$searchTerm = isset($_GET['searchInput']) ? $_GET['searchInput'] : '';
$courtType = isset($_GET['court-type']) ? $_GET['court-type'] : '';
$zipCode = isset($_GET['location-search']) ? $_GET['location-search'] : '';
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 10; // Number of courts per page
$offset = ($page - 1) * $limit;

// Base query
$filteredCourtsQuery = "
    SELECT c.courtID, c.name, CONCAT(a.street, ', ', a.city, ', ', a.state, ' ', a.zip) AS full_address, 
           c.latitude, c.longitude, c.profilePicture, COUNT(ap.userID) AS playerCount, c.type
    FROM Court c
    JOIN Address a ON c.addressID = a.addressID
    LEFT JOIN ActivePlayers ap ON c.courtID = ap.courtID
    WHERE a.addressType = 'Court'
";

// Apply search term filter
if (!empty($searchTerm)) {
    $filteredCourtsQuery .= " AND (c.name LIKE '%$searchTerm%' OR a.city LIKE '%$searchTerm%' OR a.state LIKE '%$searchTerm%')";
}

// Apply court type filter
if (!empty($courtType)) {
    $filteredCourtsQuery .= " AND c.type = '$courtType'";
}

// Apply zip code filter if provided
if (!empty($zipCode)) {
    $filteredCourtsQuery .= " AND a.zip = '$zipCode'";
}

// Group and order
$filteredCourtsQuery .= "
    GROUP BY c.courtID, c.name, a.street, a.city, a.state, a.zip, c.latitude, c.longitude, c.profilePicture, c.type
    ORDER BY playerCount DESC
";

// Add pagination only if this is a load more request
if ($page > 1) {
    $filteredCourtsQuery .= " LIMIT $limit OFFSET $offset";
}

$result = mysqli_query($con, $filteredCourtsQuery);
if (!$result) {
    die("Error with SQL query: " . mysqli_error($con));
}

$filteredCourts = [];
while ($row = mysqli_fetch_assoc($result)) {
    $filteredCourts[] = $row;
}

// Return JSON response
header('Content-Type: application/json');
echo json_encode($filteredCourts);
