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
           c.surfaceType, c.indoorOutdoor, c.rimSize, c.courtSize, c.lightingAvailable, c.courtCondition
    FROM Court c
    JOIN Address a ON c.addressID = a.addressID
    WHERE c.courtID = $courtID;
";
$result = mysqli_query($con, $sql);
$court = mysqli_fetch_assoc($result);
if (!$court) {
    die("Court not found.");
}

// Fetch all reviews for this court
$reviewQuery = "
    SELECT u.firstName, u.lastName, r.rating, r.description
    FROM Review r
    JOIN User u ON r.userID = u.userID
    WHERE r.courtID = $courtID
    ORDER BY r.rating DESC;
";
$reviewResult = mysqli_query($con, $reviewQuery);
$reviews = [];
while ($review = mysqli_fetch_assoc($reviewResult)) {
    $reviews[] = $review;
}

// Fetch average rating and review count
$avgReviewQuery = "
    SELECT AVG(r.rating) AS avgRating, COUNT(r.reviewID) AS reviewCount
    FROM Review r
    WHERE r.courtID = $courtID;
";
$avgReviewResult = mysqli_query($con, $avgReviewQuery);
$avgReviewData = mysqli_fetch_assoc($avgReviewResult);

$avgRating = $avgReviewData['avgRating'] ? number_format($avgReviewData['avgRating'], 1) : "No reviews";
$reviewCount = $avgReviewData['reviewCount'];

mysqli_close($con);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hoop Hub - Court Details</title>
    <link rel="icon" type="image/x-icon" href="Images/HoopHubLogo.PNG">
    <link href="styles.css" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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

            <p class="avgReview">
                <strong>Average Rating:</strong> <?php echo $avgRating; ?> 
                <?php if ($reviewCount > 0) { echo "({$reviewCount} Reviews)"; } ?>
            </p>

            <p><strong>Details:</strong> 
                <?php 
                    $details = [];
                    $details[] = ($court['indoorOutdoor'] === 'indoor') ? 'Indoors' : 'Outdoors';
                    $courtSize = ($court['courtSize'] === 'full') ? 'Full Court' : (($court['courtSize'] === 'half') ? 'Half Court' : $court['courtSize']);
                    $surfaceType = ($court['surfaceType'] === 'wooden') ? 'Wood Floors' : $court['courtCondition'];
                    $details[] = $courtSize . " - " . $surfaceType;
                    if ($court['indoorOutdoor'] === 'outdoor' && !empty($court['lightingAvailable'])) {
                        $details[] = "Lighting Available";
                    }
                    echo htmlspecialchars(implode(", ", $details));
                ?>
            </p>
        </div>
        <div id="map"></div>
    </div>    

    <div class="court-details-column-right"> 
        <img src="Images/standardCourtImage.png" alt="Court Image" class="court-image">
    </div>
</div>

<!-- Reviews Section -->
<section class="reviews-section">
    <!-- Buttons for adding a review and viewing all reviews -->
    <div class="review-buttons">
        <a href="leaveReview.php?courtID=<?php echo $courtID; ?>" class="review-btn">
            <i class="fas fa-plus"></i> Add a Review
        </a>
        <a href="allReviews.php?courtID=<?php echo $courtID; ?>" class="review-btn">View All Reviews</a>
    </div>

    <div id="reviews-container">
        <?php if (count($reviews) > 0): ?>
            <?php foreach (array_slice($reviews, 0, 3) as $review): ?>
                <div class="review-box">
                    <p><strong><?php echo htmlspecialchars($review['firstName']) . ' ' . htmlspecialchars($review['lastName']); ?></strong> - 
                       <?php echo htmlspecialchars($review['rating']); ?>/5</p>
                    <p class="review-text"><?php echo nl2br(htmlspecialchars($review['description'])); ?></p>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <h2 class="no-reviews">No reviews currently</h2>
        <?php endif; ?>
    </div>
</section>

</main>

<footer>
    <p>© 2024 Hoop Hub</p>
</footer>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
document.addEventListener("DOMContentLoaded", function () {
    var map = L.map('map');

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
    }).addTo(map);

    function getCoordinates(address, callback) {
        var url = "https://nominatim.openstreetmap.org/search?format=json&q=" + encodeURIComponent(address);
        fetch(url)
            .then(response => response.json())
            .then(data => {
                if (data && data[0]) {
                    callback(data[0].lat, data[0].lon);
                }
            });
    }

    getCoordinates("<?php echo htmlspecialchars($court['full_address']); ?>", function(lat, lon) {
        L.marker([lat, lon]).addTo(map).bindPopup("<b><?php echo htmlspecialchars($court['name']); ?></b>").openPopup();
        map.setView([lat, lon], 16);
    });
});
</script>

</body>
</html><?php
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
           c.surfaceType, c.indoorOutdoor, c.rimSize, c.courtSize, c.lightingAvailable, c.courtCondition
    FROM Court c
    JOIN Address a ON c.addressID = a.addressID
    WHERE c.courtID = $courtID;
";
$result = mysqli_query($con, $sql);
$court = mysqli_fetch_assoc($result);
if (!$court) {
    die("Court not found.");
}

// Fetch all reviews for this court
$reviewQuery = "
    SELECT u.firstName, u.lastName, r.rating, r.description
    FROM Review r
    JOIN User u ON r.userID = u.userID
    WHERE r.courtID = $courtID
    ORDER BY r.rating DESC;
";
$reviewResult = mysqli_query($con, $reviewQuery);
$reviews = [];
while ($review = mysqli_fetch_assoc($reviewResult)) {
    $reviews[] = $review;
}

// Fetch average rating and review count
$avgReviewQuery = "
    SELECT AVG(r.rating) AS avgRating, COUNT(r.reviewID) AS reviewCount
    FROM Review r
    WHERE r.courtID = $courtID;
";
$avgReviewResult = mysqli_query($con, $avgReviewQuery);
$avgReviewData = mysqli_fetch_assoc($avgReviewResult);

$avgRating = $avgReviewData['avgRating'] ? number_format($avgReviewData['avgRating'], 1) : "No reviews";
$reviewCount = $avgReviewData['reviewCount'];

mysqli_close($con);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hoop Hub - Court Details</title>
    <link rel="icon" type="image/x-icon" href="Images/HoopHubLogo.PNG">
    <link href="styles.css" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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

            <p class="avgReview">
                <strong>Average Rating:</strong> <?php echo $avgRating; ?> 
                <?php if ($reviewCount > 0) { echo "({$reviewCount} Reviews)"; } ?>
            </p>

            <p><strong>Details:</strong> 
                <?php 
                    $details = [];
                    $details[] = ($court['indoorOutdoor'] === 'indoor') ? 'Indoors' : 'Outdoors';
                    $courtSize = ($court['courtSize'] === 'full') ? 'Full Court' : (($court['courtSize'] === 'half') ? 'Half Court' : $court['courtSize']);
                    $surfaceType = ($court['surfaceType'] === 'wooden') ? 'Wood Floors' : $court['courtCondition'];
                    $details[] = $courtSize . " - " . $surfaceType;
                    if ($court['indoorOutdoor'] === 'outdoor' && !empty($court['lightingAvailable'])) {
                        $details[] = "Lighting Available";
                    }
                    echo htmlspecialchars(implode(", ", $details));
                ?>
            </p>
        </div>
        <div id="map"></div>
    </div>    

    <div class="court-details-column-right"> 
        <img src="Images/standardCourtImage.png" alt="Court Image" class="court-image">
    </div>
</div>

<!-- Reviews Section -->
<section class="reviews-section">
    <!-- Buttons for adding a review and viewing all reviews -->
    <div class="review-buttons">
        <a href="leaveReview.php?courtID=<?php echo $courtID; ?>" class="review-btn">
            <i class="fas fa-plus"></i> Add a Review
        </a>
        <a href="allReviews.php?courtID=<?php echo $courtID; ?>" class="review-btn">View All Reviews</a>
    </div>

    <div id="reviews-container">
        <?php if (count($reviews) > 0): ?>
            <?php foreach (array_slice($reviews, 0, 3) as $review): ?>
                <div class="review-box">
                    <p><strong><?php echo htmlspecialchars($review['firstName']) . ' ' . htmlspecialchars($review['lastName']); ?></strong> - 
                       <?php echo htmlspecialchars($review['rating']); ?>/5</p>
                    <p class="review-text"><?php echo nl2br(htmlspecialchars($review['description'])); ?></p>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <h2 class="no-reviews">No reviews currently</h2>
        <?php endif; ?>
    </div>
</section>

</main>

<footer>
    <p>© 2024 Hoop Hub</p>
</footer>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
document.addEventListener("DOMContentLoaded", function () {
    var map = L.map('map');

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
    }).addTo(map);

    function getCoordinates(address, callback) {
        var url = "https://nominatim.openstreetmap.org/search?format=json&q=" + encodeURIComponent(address);
        fetch(url)
            .then(response => response.json())
            .then(data => {
                if (data && data[0]) {
                    callback(data[0].lat, data[0].lon);
                }
            });
    }

    getCoordinates("<?php echo htmlspecialchars($court['full_address']); ?>", function(lat, lon) {
        L.marker([lat, lon]).addTo(map).bindPopup("<b><?php echo htmlspecialchars($court['name']); ?></b>").openPopup();
        map.setView([lat, lon], 16);
    });
});
</script>

</body>
</html>