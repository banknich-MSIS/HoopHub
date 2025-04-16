<?php
// Start session and enable error reporting
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Database connection
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die("Couldn't connect to database: " . mysqli_connect_error());
}

// Include the fetchCourts function from courtSearch.php
require_once 'courtSearch.php';

// Get parameters from request
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$searchTerm = isset($_GET['searchInput']) ? $_GET['searchInput'] : '';
$courtType = isset($_GET['court-type']) ? $_GET['court-type'] : '';
$locationSearch = isset($_GET['location-search']) ? $_GET['location-search'] : '';
$radius = isset($_GET['radius']) ? $_GET['radius'] : '';

// Prepare filters array
$filters = [
    'searchTerm' => $searchTerm,
    'courtType' => $courtType,
    'locationSearch' => $locationSearch,
    'radius' => $radius
];

// Fetch courts for this page
$courts = fetchCourts($con, $page, 10, $filters);

$defaultImage = 'Images/Courts/basketballBackground.jpg';

// Output the courts as HTML
foreach ($courts as $court) {
    $fullAddress = isset($court['full_address']) ? htmlspecialchars($court['full_address']) : 'Address not available';
    $courtImage = isset($court['profilePicture']) ? htmlspecialchars($court['profilePicture']) : $defaultImage;
    $courtID = isset($court['courtID']) ? $court['courtID'] : null;
?>
    <a href="courtDetails.php?courtID=<?php echo $courtID; ?>" class="court-card-link">
        <div class="court-card">
            <img src="<?php echo $courtImage; ?>" alt="Court Image" class="court-card-image">
            <div class="court-banner">
                <h2><?php echo htmlspecialchars($court['name']); ?></h2>
                <p><?php echo $fullAddress; ?></p>
                <p><strong>Players:</strong> <?php echo $court['playerCount']; ?></p>
            </div>
        </div>
    </a>
<?php
}

// Close database connection
mysqli_close($con);
?>