<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die("Couldn't connect to database: " . mysqli_connect_error());
}

// Get parameters from POST data
$page = isset($_POST['page']) ? intval($_POST['page']) : 1;
$searchTerm = isset($_POST['searchInput']) ? mysqli_real_escape_string($con, $_POST['searchInput']) : '';
$courtType = isset($_POST['court-type']) ? mysqli_real_escape_string($con, $_POST['court-type']) : '';
$locationSearch = isset($_POST['location-search']) ? mysqli_real_escape_string($con, $_POST['location-search']) : '';
$radius = isset($_POST['radius']) ? intval($_POST['radius']) : 0;

$limit = 10; // Number of courts per page
$offset = ($page - 1) * $limit; // Calculate the offset

// Build the base query
$query = "
    SELECT 
        c.courtID,
        c.name AS courtName,
        c.profilePicture,
        c.latitude,
        c.longitude,
        CONCAT(a.street, ', ', a.city, ', ', a.state, ' ', a.zip) AS full_address,
        COUNT(ap.userID) AS playerCount
    FROM 
        Court c
    JOIN 
        Address a ON c.addressID = a.addressID
    LEFT JOIN 
        ActivePlayers ap ON c.courtID = ap.courtID
    WHERE 
        a.addressType = 'Court'
";

// Add search filters
if (!empty($searchTerm)) {
    $query .= " AND (c.name LIKE '%$searchTerm%' OR a.city LIKE '%$searchTerm%' OR a.state LIKE '%$searchTerm%')";
}

if (!empty($courtType)) {
    $query .= " AND c.courtType = '$courtType'";
}

if (!empty($locationSearch)) {
    $query .= " AND a.zip = '$locationSearch'";
}

// Complete the query
$query .= "
    GROUP BY 
        c.courtID, c.name, c.profilePicture, a.street, a.city, a.state, a.zip, c.latitude, c.longitude
    ORDER BY 
        playerCount DESC
    LIMIT $limit OFFSET $offset
";

$result = mysqli_query($con, $query);
if (!$result) {
    die("Database query failed: " . mysqli_error($con));
}

$courts = mysqli_fetch_all($result, MYSQLI_ASSOC);

$defaultImage = 'Images/Courts/basketballBackground.jpg';

// Output the courts
foreach ($courts as $court):
    $fullAddress = isset($court['full_address']) ? htmlspecialchars($court['full_address']) : 'Address not available';
    $courtImage = isset($court['profilePicture']) ? htmlspecialchars($court['profilePicture']) : $defaultImage;
    $courtID = isset($court['courtID']) ? $court['courtID'] : null;
?>
    <a href="courtDetails.php?courtID=<?php echo $courtID; ?>" class="court-card-link">
        <div class="court-card">
            <img src="<?php echo $courtImage; ?>" alt="Court Image" class="court-card-image">
            <div class="court-banner">
                <h2><?php echo htmlspecialchars($court['courtName']); ?></h2>
                <p><?php echo $fullAddress; ?></p>
                <p><strong>Players:</strong> <?php echo $court['playerCount']; ?></p>
            </div>
        </div>
    </a>
<?php endforeach; ?>