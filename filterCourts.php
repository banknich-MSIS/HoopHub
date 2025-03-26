<?php
// Add proper error handling and JSON response
header('Content-Type: application/json');

try {
    session_start();
    ini_set('display_errors', 0); // Turn off display errors for production
    error_reporting(E_ALL);

    // Database connection
    $con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
    if (!$con) {
        throw new Exception("Couldn't connect to database: " . mysqli_connect_error());
    }

    // Get all filter parameters from the request
    $searchTerm = isset($_GET['searchInput']) ? mysqli_real_escape_string($con, $_GET['searchInput']) : '';
    $courtType = isset($_GET['court-type']) ? mysqli_real_escape_string($con, $_GET['court-type']) : '';
    $zipCode = isset($_GET['location-search']) ? mysqli_real_escape_string($con, $_GET['location-search']) : '';
    $page = isset($_GET['page']) ? intval($_GET['page']) : 1;
    $limit = 10;
    $offset = ($page - 1) * $limit;

    // Base query
    $filteredCourtsQuery = "
        SELECT c.courtID, c.name, CONCAT(a.street, ', ', a.city, ', ', a.state, ' ', a.zip) AS full_address, 
               c.latitude, c.longitude, c.profilePicture, COUNT(ap.userID) AS playerCount, c.courtType
        FROM Court c
        JOIN Address a ON c.addressID = a.addressID
        LEFT JOIN ActivePlayers ap ON c.courtID = ap.courtID
        WHERE a.addressType = 'Court'
    ";

    // Apply filters
    $conditions = [];
    if (!empty($searchTerm)) {
        $conditions[] = "(c.name LIKE '%$searchTerm%' OR a.city LIKE '%$searchTerm%' OR a.state LIKE '%$searchTerm%')";
    }
    if (!empty($courtType)) {
        $conditions[] = "c.courtType = '$courtType'";
    }
    if (!empty($zipCode)) {
        $conditions[] = "a.zip = '$zipCode'";
    }

    if (!empty($conditions)) {
        $filteredCourtsQuery .= " AND " . implode(" AND ", $conditions);
    }

    // Group and order
    $filteredCourtsQuery .= "
        GROUP BY c.courtID, c.name, a.street, a.city, a.state, a.zip, c.latitude, c.longitude, c.profilePicture, c.courtType
        ORDER BY playerCount DESC
    ";

    // Add pagination only if this is a load more request
    if ($page > 1) {
        $filteredCourtsQuery .= " LIMIT $limit OFFSET $offset";
    }

    $result = mysqli_query($con, $filteredCourtsQuery);
    if (!$result) {
        throw new Exception("Error with SQL query: " . mysqli_error($con));
    }

    $filteredCourts = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $filteredCourts[] = $row;
    }

    echo json_encode([
        'success' => true,
        'data' => $filteredCourts,
        'count' => count($filteredCourts)
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
