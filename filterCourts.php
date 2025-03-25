<?php
header('Content-Type: application/json');
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Database connection
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die("Couldn't connect to database: " . mysqli_connect_error());
}

$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = isset($_GET['limit']) ? intval($_GET['limit']) : 10;
$offset = ($page - 1) * $limit;

// Get all filter parameters from the request
$searchTerm = isset($_GET['searchInput']) ? mysqli_real_escape_string($con, $_GET['searchInput']) : '';
$courtType = isset($_GET['court-type']) ? mysqli_real_escape_string($con, $_GET['court-type']) : '';
$locationSearch = isset($_GET['location-search']) ? mysqli_real_escape_string($con, $_GET['location-search']) : '';
$radius = isset($_GET['radius']) ? intval($_GET['radius']) : 0;

// Debug output
error_log("Filter Parameters:");
error_log("Search Term: " . $searchTerm);
error_log("Court Type: " . $courtType);
error_log("Location: " . $locationSearch);
error_log("Radius: " . $radius);

// Base query
$filteredCourtsQuery = "
    SELECT c.courtID, c.name, CONCAT(a.street, ', ', a.city, ', ', a.state, ' ', a.zip) AS full_address, 
           c.latitude, c.longitude, c.profilePicture, COUNT(ap.userID) AS playerCount,
           a.city, a.state, a.zip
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
    $filteredCourtsQuery .= " AND c.courtType = '$courtType'";
}

// Apply location search (zip code)
if (!empty($locationSearch)) {
    $filteredCourtsQuery .= " AND a.zip = '$locationSearch'";
}

// Group and order
$filteredCourtsQuery .= "
    GROUP BY c.courtID, c.name, a.street, a.city, a.state, a.zip, c.latitude, c.longitude, c.profilePicture
    ORDER BY playerCount DESC
    LIMIT $limit OFFSET $offset
";

error_log("Executing query: " . $filteredCourtsQuery);

$result = mysqli_query($con, $filteredCourtsQuery);
if (!$result) {
    die("Error with SQL query: " . mysqli_error($con) . "\nFull Query: " . $filteredCourtsQuery);
}

$filteredCourts = [];
while ($row = mysqli_fetch_assoc($result)) {
    // Add needs_geocoding flag if coordinates are missing
    $row['needs_geocoding'] = (empty($row['latitude']) || empty($row['longitude']));
    $filteredCourts[] = $row;
}

// If radius filter is applied, we'll need to do post-processing
if ($radius > 0 && !empty($locationSearch)) {
    // First get the coordinates for the zip code
    $zipCoords = getZipCoordinates($locationSearch);
    if ($zipCoords) {
        $filteredCourts = filterByRadius($filteredCourts, $zipCoords['lat'], $zipCoords['lon'], $radius);
    }
}

// Return JSON response
header('Content-Type: application/json');
echo json_encode($filteredCourts);

// Helper function to get coordinates for a zip code
function getZipCoordinates($zip)
{
    $url = "https://nominatim.openstreetmap.org/search?format=json&postalcode=" . urlencode($zip) . "&country=US";
    $response = file_get_contents($url);
    $data = json_decode($response, true);

    if (!empty($data)) {
        return [
            'lat' => $data[0]['lat'],
            'lon' => $data[0]['lon']
        ];
    }
    return null;
}


// Helper function to filter courts by radius
function filterByRadius($courts, $centerLat, $centerLon, $radiusMiles)
{
    $filtered = [];
    foreach ($courts as $court) {
        if (!empty($court['latitude']) && !empty($court['longitude'])) {
            $distance = haversineDistance($centerLat, $centerLon, $court['latitude'], $court['longitude']);
            if ($distance <= $radiusMiles) {
                $court['distance'] = $distance;
                $filtered[] = $court;
            }
        }
    }
    return $filtered;
}

// Haversine formula to calculate distance between two points
function haversineDistance($lat1, $lon1, $lat2, $lon2)
{
    $earthRadius = 3959; // miles

    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);

    $a = sin($dLat / 2) * sin($dLat / 2) +
        cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
        sin($dLon / 2) * sin($dLon / 2);

    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

    return $earthRadius * $c;
}
