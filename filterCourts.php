<?php
header('Content-Type: application/json');
ini_set('display_errors', 0);
error_reporting(E_ALL);

try {
    session_start();

    $con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
    if (!$con) {
        throw new Exception("Database connection failed");
    }

    // Get and sanitize inputs (EXACTLY AS YOU HAD THEM)
    $searchTerm = isset($_GET['searchInput']) ? mysqli_real_escape_string($con, $_GET['searchInput']) : '';
    $courtType = isset($_GET['court-type']) ? mysqli_real_escape_string($con, $_GET['court-type']) : '';
    $locationSearch = isset($_GET['location-search']) ? mysqli_real_escape_string($con, $_GET['location-search']) : '';
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = 10; // Hardcoded to match your client-side expectation
    $offset = ($page - 1) * $limit;

    // Build base query (EXACTLY AS YOU HAD IT)
    $query = "SELECT c.courtID, c.name, CONCAT(a.street, ', ', a.city, ', ', a.state, ' ', a.zip) AS full_address, 
                     c.latitude, c.longitude, c.profilePicture, COUNT(ap.userID) AS playerCount, c.courtType
              FROM Court c
              JOIN Address a ON c.addressID = a.addressID
              LEFT JOIN ActivePlayers ap ON c.courtID = ap.courtID
              WHERE a.addressType = 'Court'";

    // Add filters (EXACTLY AS YOU HAD THEM)
    if (!empty($searchTerm)) {
        $query .= " AND (c.name LIKE '%$searchTerm%' OR a.city LIKE '%$searchTerm%' OR a.state LIKE '%$searchTerm%')";
    }
    if (!empty($courtType)) {
        $query .= " AND c.courtType = '$courtType'";
    }
    if (!empty($locationSearch)) {
        $query .= " AND a.zip = '$locationSearch'";
    }

    // Get total count (ONLY ADDITION FOR PAGINATION)
    $countQuery = "SELECT COUNT(*) as total FROM ($query GROUP BY c.courtID) as subquery";
    $countResult = mysqli_query($con, $countQuery);
    $totalCount = mysqli_fetch_assoc($countResult)['total'];

    // Complete main query (EXACTLY AS YOU HAD IT)
    $query .= " GROUP BY c.courtID, c.name, a.street, a.city, a.state, a.zip, c.latitude, c.longitude, c.profilePicture, c.courtType
                ORDER BY playerCount DESC
                LIMIT $limit OFFSET $offset";

    $result = mysqli_query($con, $query);
    if (!$result) {
        throw new Exception("Query failed: " . mysqli_error($con));
    }

    $courts = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $courts[] = $row;
    }

    // Return response with pagination info (ONLY CHANGE TO OUTPUT)
    echo json_encode([
        'success' => true,
        'data' => $courts,
        'pagination' => [
            'current_page' => $page,
            'per_page' => $limit,
            'total' => (int)$totalCount,
            'total_pages' => ceil($totalCount / $limit)
        ]
    ]);
} catch (Exception $e) {
    // Return errors as JSON (EXACTLY AS YOU HAD IT)
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
