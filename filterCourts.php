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

// Fetch all courts
$filteredCourtsQuery = "
    SELECT c.courtID, c.name, CONCAT(a.street, ', ', a.city, ', ', a.state, ' ', a.zip) AS full_address, 
           c.latitude, c.longitude, c.profilePicture, COUNT(ap.userID) AS playerCount
    FROM Court c
    JOIN Address a ON c.addressID = a.addressID
    LEFT JOIN ActivePlayers ap ON c.courtID = ap.courtID
    WHERE a.addressType = 'Court'
";

// Apply search term filter
if (!empty($searchTerm)) {
    $filteredCourtsQuery .= " AND (c.name LIKE '%$searchTerm%' OR a.city LIKE '%$searchTerm%' OR a.state LIKE '%$searchTerm%')";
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

// Return JSON response
header('Content-Type: application/json');
echo json_encode($filteredCourts);
