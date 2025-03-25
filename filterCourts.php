<?php
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');
header('Content-Type: application/json');
ini_set('display_errors', 0);
error_reporting(E_ALL);

// Database connection
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die(json_encode(['error' => "Database connection failed"]));
}

// Get parameters with validation
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = isset($_GET['limit']) ? max(1, min(100, intval($_GET['limit']))) : 10;
$offset = ($page - 1) * $limit;
$searchTerm = isset($_GET['searchInput']) ? mysqli_real_escape_string($con, $_GET['searchInput']) : '';
$courtType = isset($_GET['court-type']) ? mysqli_real_escape_string($con, $_GET['court-type']) : '';
$locationSearch = isset($_GET['location-search']) ? preg_replace('/[^0-9]/', '', $_GET['location-search']) : '';
$radius = isset($_GET['radius']) ? max(0, min(100, intval($_GET['radius']))) : 0;

// Benchmarking
$startTime = microtime(true);

// Base query using prepared statements
$query = "SELECT c.courtID, c.name, CONCAT(a.street, ', ', a.city, ', ', a.state, ' ', a.zip) AS full_address, 
          c.latitude, c.longitude, c.profilePicture, COUNT(ap.userID) AS playerCount
          FROM Court c
          JOIN Address a ON c.addressID = a.addressID
          LEFT JOIN ActivePlayers ap ON c.courtID = ap.courtID
          WHERE a.addressType = 'Court'";

$conditions = [];
$params = [];
$types = '';

if (!empty($searchTerm)) {
    $conditions[] = "(c.name LIKE CONCAT('%', ?, '%') OR a.city LIKE CONCAT('%', ?, '%') OR a.state LIKE CONCAT('%', ?, '%'))";
    $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm]);
    $types .= 'sss';
}

if (!empty($courtType) && in_array(strtolower($courtType), ['indoor', 'outdoor'])) {
    $conditions[] = "c.courtType = ?";
    $params[] = $courtType;
    $types .= 's';
}

if (!empty($conditions)) {
    $query .= " AND " . implode(" AND ", $conditions);
}

$query .= " GROUP BY c.courtID, c.name, a.street, a.city, a.state, a.zip, c.latitude, c.longitude, c.profilePicture
            ORDER BY playerCount DESC";

// Execute with prepared statement
$stmt = $con->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

if (!$result) {
    die(json_encode(['error' => "Query failed: " . $con->error]));
}

$courts = [];
while ($row = $result->fetch_assoc()) {
    $row['needs_geocoding'] = !isValidCoordinate($row['latitude'], $row['longitude']);
    $courts[] = $row;
}

// Apply radius filter if valid zip and radius provided
if (!empty($locationSearch) && $radius > 0) {
    $filteredCourts = filterByRadius($courts, $locationSearch, $radius);
    // Apply pagination after radius filtering
    $courts = array_slice($filteredCourts, $offset, $limit);
} else {
    // Apply pagination without radius filtering
    $courts = array_slice($courts, $offset, $limit);
}

// Log performance
error_log("Court filtering completed in " . round((microtime(true) - $startTime) * 1000, 2) . "ms");

echo json_encode($courts);

/**
 * Filters courts by radius from a zip code center point
 */
function filterByRadius($courts, $zip, $radiusMiles)
{
    if (empty($zip) || $radiusMiles <= 0) {
        return $courts;
    }

    $centerCoords = getZipCoordinates($zip);
    if (!$centerCoords) {
        error_log("Geocoding failed for ZIP: $zip");
        return $courts;
    }

    return array_filter($courts, function ($court) use ($centerCoords, $radiusMiles) {
        if (!isValidCoordinate($court['latitude'], $court['longitude'])) {
            return false;
        }

        $distance = haversineDistance(
            $centerCoords['lat'],
            $centerCoords['lon'],
            (float)$court['latitude'],
            (float)$court['longitude']
        );

        return $distance <= $radiusMiles;
    });
}

/**
 * Calculates distance between two coordinates using Haversine formula
 */
function haversineDistance($lat1, $lon1, $lat2, $lon2)
{
    $earthRadius = 3958.8; // miles

    $lat1 = deg2rad($lat1);
    $lon1 = deg2rad($lon1);
    $lat2 = deg2rad($lat2);
    $lon2 = deg2rad($lon2);

    $dLat = $lat2 - $lat1;
    $dLon = $lon2 - $lon1;

    $a = sin($dLat / 2) * sin($dLat / 2) +
        cos($lat1) * cos($lat2) *
        sin($dLon / 2) * sin($dLon / 2);

    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

    return $earthRadius * $c;
}

/**
 * Gets coordinates for a zip code using Nominatim
 */
function getZipCoordinates($zip)
{
    if (empty($zip)) return null;

    // Rate limiting delay (1 second)
    usleep(1000000);

    $url = "https://nominatim.openstreetmap.org/search?format=json&postalcode="
        . urlencode($zip) . "&country=US";

    $options = [
        'http' => [
            'header' => "User-Agent: HoopHub Basketball App\r\n"
        ]
    ];

    $context = stream_context_create($options);
    $response = @file_get_contents($url, false, $context);

    if (!$response) {
        error_log("Geocoding API request failed for ZIP: $zip");
        return null;
    }

    $data = json_decode($response, true);
    if (empty($data)) {
        error_log("No geocoding results for ZIP: $zip");
        return null;
    }

    return [
        'lat' => (float)$data[0]['lat'],
        'lon' => (float)$data[0]['lon']
    ];
}

/**
 * Validates geographic coordinates
 */
function isValidCoordinate($lat, $lon)
{
    return is_numeric($lat) && is_numeric($lon) &&
        $lat >= -90 && $lat <= 90 &&
        $lon >= -180 && $lon <= 180;
}
