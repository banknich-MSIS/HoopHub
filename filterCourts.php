<?php
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');
header('Content-Type: application/json');
ini_set('display_errors', 0); // Turn off error display to prevent HTML in JSON
error_reporting(E_ALL);

// Database connection
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die(json_encode(['error' => "Database connection failed"]));
}

// Get parameters
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = isset($_GET['limit']) ? intval($_GET['limit']) : 10;
$offset = ($page - 1) * $limit;
$searchTerm = isset($_GET['searchInput']) ? mysqli_real_escape_string($con, $_GET['searchInput']) : '';
$courtType = isset($_GET['court-type']) ? mysqli_real_escape_string($con, $_GET['court-type']) : '';
$locationSearch = isset($_GET['location-search']) ? mysqli_real_escape_string($con, $_GET['location-search']) : '';
$radius = isset($_GET['radius']) ? intval($_GET['radius']) : 0;

// Build query
$query = "SELECT c.courtID, c.name, CONCAT(a.street, ', ', a.city, ', ', a.state, ' ', a.zip) AS full_address, 
          c.latitude, c.longitude, c.profilePicture, COUNT(ap.userID) AS playerCount
          FROM Court c
          JOIN Address a ON c.addressID = a.addressID
          LEFT JOIN ActivePlayers ap ON c.courtID = ap.courtID
          WHERE a.addressType = 'Court'";

if (!empty($searchTerm)) {
    $query .= " AND (c.name LIKE '%$searchTerm%' OR a.city LIKE '%$searchTerm%' OR a.state LIKE '%$searchTerm%')";
}

if (!empty($courtType) && in_array(strtolower($courtType), ['indoor', 'outdoor'])) {
    $query .= " AND LOWER(c.courtType) = LOWER('$courtType')";
}

if (!empty($locationSearch)) {
    $query .= " AND a.zip = '$locationSearch'";
}

$query .= " GROUP BY c.courtID, c.name, a.street, a.city, a.state, a.zip, c.latitude, c.longitude, c.profilePicture
            ORDER BY playerCount DESC
            LIMIT $limit OFFSET $offset";

$result = mysqli_query($con, $query);
if (!$result) {
    die(json_encode(['error' => "Query failed: " . mysqli_error($con)]));
}

$courts = [];
while ($row = mysqli_fetch_assoc($result)) {
    $row['needs_geocoding'] = (empty($row['latitude']) || empty($row['longitude']));
    $courts[] = $row;
}

// Apply radius filter if needed
if ($radius > 0 && !empty($locationSearch)) {
    $courts = filterByRadius($courts, $locationSearch, $radius);
}

echo json_encode($courts);

function filterByRadius($courts, $zip, $radiusMiles)
{
    // Get coordinates for zip code
    $coords = getZipCoordinates($zip);
    if (!$coords) return $courts;

    return array_filter($courts, function ($court) use ($coords, $radiusMiles) {
        if (empty($court['latitude']) || empty($court['longitude'])) return false;

        $distance = haversineDistance(
            $coords['lat'],
            $coords['lon'],
            $court['latitude'],
            $court['longitude']
        );
        return $distance <= $radiusMiles;
    });
}

function getZipCoordinates($zip)
{
    $url = "https://nominatim.openstreetmap.org/search?format=json&postalcode=" . urlencode($zip) . "&country=US";
    $response = @file_get_contents($url);
    if (!$response) return null;

    $data = json_decode($response, true);
    return (!empty($data)) ? ['lat' => $data[0]['lat'], 'lon' => $data[0]['lon']] : null;
}

function haversineDistance($lat1, $lon1, $lat2, $lon2)
{
    $earthRadius = 3959; // miles
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    $a = sin($dLat / 2) * sin($dLat / 2) + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) * sin($dLon / 2);
    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
    return $earthRadius * $c;
}
