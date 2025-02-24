<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Database connection
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die("Couldn't connect to database: " . mysqli_connect_error());
}

// Get the courtID from the URL
$courtID = isset($_GET['courtID']) ? $_GET['courtID'] : 0;

// Fetch court details based on courtID
$sql = "
    SELECT c.name, CONCAT(a.street, ', ', a.city, ', ', a.state, ' ', a.zip) AS full_address,
           a.street, a.city, a.state, a.zip, 
           c.surfaceType, c.indoorOutdoor, c.rimSize, c.courtSize, c.lightingAvailable, c.courtCondition
    FROM Court c
    JOIN Address a ON c.addressID = a.addressID
    WHERE c.courtID = $courtID;
";
$result = mysqli_query($con, $sql);

if (!$result) {
    die("Error with SQL query: " . mysqli_error($con));
}

$court = mysqli_fetch_assoc($result);

// If court data is not found
if (!$court) {
    die("Court not found.");
}

/* ****************** ADDED: Fetch Average Rating & Review Count ****************** */
$reviewQuery = "
    SELECT AVG(r.rating) AS avgRating, COUNT(r.reviewID) AS reviewCount
    FROM Review r
    WHERE r.courtID = $courtID;
";

$reviewResult = mysqli_query($con, $reviewQuery);
$reviewData = mysqli_fetch_assoc($reviewResult);

$avgRating = $reviewData['avgRating'] ? number_format($reviewData['avgRating'], 1) : "No reviews";
$reviewCount = $reviewData['reviewCount'];
/* ****************************************************************************** */

mysqli_close($con);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hoop Hub - Court Details</title>
    <link rel="icon" type="image/x-icon" href="Images\HoopHubLogo.PNG">
    <link href="styles.css" rel="stylesheet">
    
    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

</head>

<body>

<header>
    <nav>
        <ul>
        <div class="hoopHubBtn">
            <li>
                <a href="home.php">
                    <img src="Images/HoopHubLogo.PNG" alt="HoopHub Logo">
                </a>
            </li>
        </div>
            <li><a href="courtSearch.php">Find Courts</a></li>
            <li><a href="home.php">Community</a></li>
            <li><a href="userSearch.php">User Search</a></li>
            <li><a href="aboutUs.php">About Us</a></li>
            <li><a href="gameInvite.php">Game Invite</a></li>
            <li><a href="friendsList.php">Friends List</a></li>
        <div class="userAccountBtn">
            <li>
                <a href="viewProfile.php">
                    <img src="Images/profileIcon.svg" alt="Profile Icon">
                </a>
            </li>
        </div>
        </ul>
    </nav>
</header>

<main>
<div class="court-details-container">
    <div class="court-details-column-left">
        <div class="court-info">
            <h1 class="court-name"><?php echo htmlspecialchars($court['name']); ?></h1>
            <p class="court-address"><?php echo htmlspecialchars($court['full_address']); ?></p>

            <!-- ************* UPDATED: Display Average Rating & Review Count ************* -->
            <p class="avgReview">
                <strong>Average Rating:</strong> <?php echo $avgRating; ?> 
                <?php if ($reviewCount > 0) { echo "({$reviewCount} Reviews)"; } ?>
            </p>
            <!-- ************************************************************************ -->

            <p><strong>Details:</strong> 
                <?php 
                    $details = [];

                    // Indoor/Outdoor
                    $details[] = ($court['indoorOutdoor'] === 'indoor') ? 'Indoors' : 'Outdoors';

                    // Court Size & Surface Type
                    $courtSize = ($court['courtSize'] === 'full') ? 'Full Court' : (($court['courtSize'] === 'half') ? 'Half Court' : $court['courtSize']);
                    $surfaceType = ($court['surfaceType'] === 'wooden') ? 'Wood Floors' : $court['courtCondition'];
                    $details[] = $courtSize . " - " . $surfaceType;

                    // Lighting Available (only if outdoor)
                    if ($court['indoorOutdoor'] === 'outdoor' && !empty($court['lightingAvailable'])) {
                        $details[] = "Lighting Available";
                    }

                    // Output the details as a comma-separated list
                    echo htmlspecialchars(implode(", ", $details));
                ?>
            </p>
        </div>
        <div id="map"></div> <!-- Map moved inside left column -->
    </div>    

    <div class="court-details-column-right"> <!-- Court Image -->
        <img src="Images/standardCourtImage.png" alt="Court Image" class="court-image">
    </div>
</div>

<section class="reviews-section">
    <div class="review-box">Review 1 Content</div>
    <div class="review-box">Review 2 Content</div>
    <div class="review-box">Review 3 Content</div>
</section>
</main>

<footer>
    <p>© 2024 Hoop Hub</p>
</footer>

<!-- Leaflet JS (Must be after the map container) -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    document.addEventListener("DOMContentLoaded", function () {
    var map = L.map('map').setView([39.1658, -86.5260], 13); // Initial zoom level and center

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
    }).addTo(map);

    function getCoordinates(address, callback) {
        var url = "https://nominatim.openstreetmap.org/search?format=json&q=" + encodeURIComponent(address);

        fetch(url)
            .then(response => response.json())
            .then(data => {
                if (data && data[0]) {
                    var lat = data[0].lat;
                    var lon = data[0].lon;
                    callback(lat, lon);
                } else {
                    console.error("No results found for address: " + address);
                }
            })
            .catch(error => console.error("Error fetching data from Nominatim:", error));
    }

    var customIcon = L.icon({
        iconUrl: 'Images/basketballPingIcon.svg',
        iconSize: [32, 32],
        iconAnchor: [16, 32],
        popupAnchor: [0, -32]
    });

    var address = "<?php echo htmlspecialchars($court['full_address']); ?>";

    getCoordinates(address, function(lat, lon) {
        var marker = L.marker([lat, lon], { icon: customIcon }).addTo(map)
            .bindPopup("<b><?php echo htmlspecialchars($court['name']); ?></b><br>" + address)
            .openPopup();
        
        // Center the map on the marker after it's added
        map.setView([lat, lon], 16); // Adjust the zoom level (16) if necessary
    });
});

</script>

</body>
</html>
