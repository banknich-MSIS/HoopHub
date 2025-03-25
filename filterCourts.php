<?php
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');
header('Content-Type: application/json');
ini_set('display_errors', 0);
error_reporting(E_ALL);

// 1. Database connection
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die(json_encode(['error' => "Database connection failed"]));
}

// 2. Get and validate all input parameters
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = isset($_GET['limit']) ? max(1, min(100, intval($_GET['limit']))) : 10;
$offset = ($page - 1) * $limit;
$searchTerm = isset($_GET['searchInput']) ? mysqli_real_escape_string($con, $_GET['searchInput']) : '';
$courtType = isset($_GET['court-type']) ? mysqli_real_escape_string($con, $_GET['court-type']) : '';
$locationSearch = isset($_GET['location-search']) ? preg_replace('/[^0-9]/', '', $_GET['location-search']) : '';
$radius = isset($_GET['radius']) ? max(0, min(100, intval($_GET['radius']))) : 0;

// 3. Build base SQL query without zip filtering
$query = "SELECT c.courtID, c.name, c.latitude, c.longitude, 
          CONCAT(a.street, ', ', a.city, ', ', a.state, ' ', a.zip) AS full_address,
          c.profilePicture, COUNT(ap.userID) AS playerCount
          FROM Court c
          JOIN Address a ON c.addressID = a.addressID
          LEFT JOIN ActivePlayers ap ON c.courtID = ap.courtID
          WHERE a.addressType = 'Court'";

$conditions = [];
$params = [];
$types = '';

// 4. Add search term conditions
if (!empty($searchTerm)) {
    $conditions[] = "(c.name LIKE CONCAT('%', ?, '%') OR a.city LIKE CONCAT('%', ?, '%'))";
    $params = array_merge($params, [$searchTerm, $searchTerm]);
    $types .= 'ss';
}

// 5. Add court type condition
if (!empty($courtType) && in_array(strtolower($courtType), ['indoor', 'outdoor'])) {
    $conditions[] = "c.courtType = ?";
    $params[] = $courtType;
    $types .= 's';
}

// 6. Complete query construction
if (!empty($conditions)) {
    $query .= " AND " . implode(" AND ", $conditions);
}

$query .= " GROUP BY c.courtID, c.name, a.street, a.city, a.state, a.zip, c.latitude, c.longitude, c.profilePicture";

// 7. Execute initial query
$stmt = $con->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

// 8. Get all potential courts
$allCourts = [];
while ($row = $result->fetch_assoc()) {
    if (isValidCoordinate($row['latitude'], $row['longitude'])) {
        $allCourts[] = $row;
    }
}

// 9. Handle zip code radius filtering
$filteredCourts = [];
if (!empty($locationSearch) && $radius > 0) {
    $center = getZipCoordinates($locationSearch);
    if ($center) {
        foreach ($allCourts as $court) {
            $distance = haversineDistance(
                $center['lat'],
                $center['lon'],
                (float)$court['latitude'],
                (float)$court['longitude']
            );
            if ($distance <= $radius) {
                $court['distance'] = round($distance, 2);
                $filteredCourts[] = $court;
            }
        }

        // Sort by distance when filtering by location
        usort($filteredCourts, function ($a, $b) {
            return $a['distance'] <=> $b['distance'];
        });
    } else {
        // If geocoding failed but zip was provided, return empty
        $filteredCourts = [];
    }
} else {
    // No zip filtering - use all courts sorted by player count
    usort($allCourts, function ($a, $b) {
        return $b['playerCount'] <=> $a['playerCount'];
    });
    $filteredCourts = $allCourts;
}

// 10. Apply pagination
$paginatedCourts = array_slice($filteredCourts, $offset, $limit);

// 11. Return JSON response
echo json_encode($paginatedCourts);

// 12. Helper function to geocode zip codes
function getZipCoordinates($zip)
{
    if (empty($zip) || strlen($zip) !== 5) return null;

    try {
        $url = "https://nominatim.openstreetmap.org/search?format=json&postalcode=" .
            urlencode($zip) . "&country=US";

        $options = [
            'http' => [
                'header' => "User-Agent: HoopHub Basketball App\r\n",
                'timeout' => 5
            ]
        ];

        $context = stream_context_create($options);
        $response = file_get_contents($url, false, $context);

        if (!$response) return null;

        $data = json_decode($response, true);
        if (empty($data)) return null;

        return [
            'lat' => (float)$data[0]['lat'],
            'lon' => (float)$data[0]['lon']
        ];
    } catch (Exception $e) {
        error_log("Geocoding error: " . $e->getMessage());
        return null;
    }
}

// 13. Haversine distance calculation
function haversineDistance($lat1, $lon1, $lat2, $lon2)
{
    $earthRadius = 3958.8; // miles

    $lat1 = deg2rad((float)$lat1);
    $lon1 = deg2rad((float)$lon1);
    $lat2 = deg2rad((float)$lat2);
    $lon2 = deg2rad((float)$lon2);

    $dLat = $lat2 - $lat1;
    $dLon = $lon2 - $lon1;

    $a = sin($dLat / 2) * sin($dLat / 2) +
        cos($lat1) * cos($lat2) *
        sin($dLon / 2) * sin($dLon / 2);

    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

    return $earthRadius * $c;
}

// 14. Coordinate validation
function isValidCoordinate($lat, $lon)
{
    return is_numeric($lat) && is_numeric($lon) &&
        $lat >= -90 && $lat <= 90 &&
        $lon >= -180 && $lon <= 180;
}
