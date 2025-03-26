<?php
header('Content-Type: application/json');
ini_set('display_errors', 0);
error_reporting(E_ALL);

try {
    session_start();

    // Database connection
    $con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
    if (!$con) {
        throw new Exception("Database connection failed: " . mysqli_connect_error());
    }

    // Get and sanitize inputs
    $searchTerm = isset($_GET['searchInput']) ? mysqli_real_escape_string($con, trim($_GET['searchInput'])) : '';
    $courtType = isset($_GET['court-type']) ? mysqli_real_escape_string($con, $_GET['court-type']) : '';
    $locationSearch = isset($_GET['location-search']) ? mysqli_real_escape_string($con, $_GET['location-search']) : '';
    $page = max(1, isset($_GET['page']) ? (int)$_GET['page'] : 1); // Ensure page is at least 1
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10; // Default to 10 items per page
    $offset = ($page - 1) * $limit;

    // Base query with count of total results
    $countQuery = "SELECT COUNT(DISTINCT c.courtID) as total 
                   FROM Court c
                   JOIN Address a ON c.addressID = a.addressID
                   WHERE a.addressType = 'Court'";

    // Main query
    $query = "SELECT c.courtID, c.name, CONCAT(a.street, ', ', a.city, ', ', a.state, ' ', a.zip) AS full_address, 
                     c.latitude, c.longitude, c.profilePicture, COUNT(ap.userID) AS playerCount, c.courtType
              FROM Court c
              JOIN Address a ON c.addressID = a.addressID
              LEFT JOIN ActivePlayers ap ON c.courtID = ap.courtID
              WHERE a.addressType = 'Court'";

    // Add filters to both queries
    $whereConditions = [];
    if (!empty($searchTerm)) {
        $whereConditions[] = "(c.name LIKE '%$searchTerm%' OR a.city LIKE '%$searchTerm%' OR a.state LIKE '%$searchTerm%')";
    }
    if (!empty($courtType)) {
        $whereConditions[] = "c.courtType = '$courtType'";
    }
    if (!empty($locationSearch)) {
        $whereConditions[] = "a.zip = '$locationSearch'";
    }

    if (!empty($whereConditions)) {
        $whereClause = " AND " . implode(" AND ", $whereConditions);
        $query .= $whereClause;
        $countQuery .= $whereClause;
    }

    // Get total count before pagination
    $countResult = mysqli_query($con, $countQuery);
    if (!$countResult) {
        throw new Exception("Count query failed: " . mysqli_error($con));
    }
    $totalCount = mysqli_fetch_assoc($countResult)['total'];

    // Complete main query
    $query .= " GROUP BY c.courtID, c.name, a.street, a.city, a.state, a.zip, c.latitude, c.longitude, c.profilePicture, c.courtType
                ORDER BY playerCount DESC
                LIMIT $limit OFFSET $offset";

    $result = mysqli_query($con, $query);
    if (!$result) {
        throw new Exception("Query failed: " . mysqli_error($con));
    }

    $courts = [];
    while ($row = mysqli_fetch_assoc($result)) {
        // Ensure default image if empty
        if (empty($row['profilePicture'])) {
            $row['profilePicture'] = 'Images/Courts/basketballBackground.jpg';
        }
        $courts[] = $row;
    }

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
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'trace' => $e->getTrace() // Remove in production
    ]);
}
