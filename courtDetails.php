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

// Fetch current player count
$playerCountQuery = "SELECT COUNT(*) AS playerCount FROM ActivePlayers WHERE courtID = ?";
$stmt = $con->prepare($playerCountQuery);
$stmt->bind_param("i", $courtID);
$stmt->execute();
$playerCountResult = $stmt->get_result();
$playerCountData = $playerCountResult->fetch_assoc();
$playerCount = $playerCountData['playerCount'];

// Check if the user is currently checked in
$isCheckedIn = false;
if (isset($_SESSION['userID'])) {
    $userID = $_SESSION['userID'];
    $checkQuery = "SELECT * FROM ActivePlayers WHERE userID = ? AND courtID = ?";
    $stmt = $con->prepare($checkQuery);
    $stmt->bind_param("ii", $userID, $courtID);
    $stmt->execute();
    $checkResult = $stmt->get_result();
    if ($checkResult->num_rows > 0) {
        $isCheckedIn = true;
    }
}

mysqli_close($con);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hoop Hub - Court Details</title>
    <link rel="icon" type="image/x-icon" href="Images\Icons\hoopHubBallLogo.svg">
    <link href="styles2.css" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>

<body>
    <header>
        <nav>
            <div class="navbar">
                <div class="logo-container">
                    <a href="index.php">
                        <img src="Images/Icons/hoopHubLogo.svg" alt="Hoop Hub Logo">
                    </a>
                </div>
                <div class="nav-links">
                    <ul>
                        <li><a href="index.php">Home</a></li>
                        <li><a href="findCourt.php">Find Courts</a></li>
                        <li><a href="about.php">About</a></li>
                        <li><a href="reviews.php">Reviews</a></li>
                    </ul>
                </div>
                <div class="profile-links">
                    <ul>
                        <li><a href="profile.php">Profile</a></li>
                        <li><a href="logout.php">Log Out</a></li>
                    </ul>
                </div>
            </div>
        </nav>
    </header>

    <main class="main-content">
        <div class="court-details-container">
            <div class="court-details-column-left">
                <div class="court-info">
                    <h1 class="court-name"><?php echo htmlspecialchars($court['name']); ?></h1>
                    <p class="court-address"><?php echo htmlspecialchars($court['full_address']); ?></p>

                    <p class="avgReview">
                        <strong>Average Rating:</strong> <?php echo $avgRating; ?>
                        <?php if ($reviewCount > 0) {
                            echo "({$reviewCount} Reviews)";
                        } ?>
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
                    <p class="player-count"><strong>Players Currently Here:</strong> <?php echo $playerCount; ?></p>

                    <form action="activePlayer.php" method="POST" class="check-in-button-form">
                        <input type="hidden" name="courtID" value="<?php echo $courtID; ?>">

                        <!-- Check-in / Check-out Button -->
                        <button type="submit" name="action" value="<?php echo $isCheckedIn ? 'checkout' : 'checkin'; ?>" class="check-btn">
                            <?php echo $isCheckedIn ? 'Check Out' : 'Check In'; ?>
                        </button>

                        <!-- View Players Button -->
                        <button type="button" class="check-btn view-players-btn" onclick="openPlayerPopup()">View Players</button>
                    </form>

                    <!-- Popup Modal -->
                    <div id="playerPopup" class="popup">
                        <div class="popup-content">
                            <span class="close" onclick="closePlayerPopup()">&times;</span>
                            <h2>Players Currently at Court</h2>
                            <ul id="playerList">
                                <!-- Players will be inserted dynamically -->
                            </ul>
                        </div>
                    </div>
                </div>
                <div id="map"></div>
            </div>

            <div class="court-details-column-right">
                <img src="Images/Courts/standardCourtImage.png" alt="Court Image" class="court-image">
            </div>
        </div>

        <section class="reviews-section">
            <h2>Reviews</h2>
            <?php if (count($reviews) > 0) { ?>
                <ul class="reviews-list">
                    <?php foreach ($reviews as $review) { ?>
                        <li class="review-item">
                            <p><strong><?php echo htmlspecialchars($review['firstName']) . " " . htmlspecialchars($review['lastName']); ?></strong> - <?php echo htmlspecialchars($review['rating']); ?>/5</p>
                            <p><?php echo nl2br(htmlspecialchars($review['description'])); ?></p>
                        </li>
                    <?php } ?>
                </ul>
            <?php } else { ?>
                <p>No reviews yet.</p>
            <?php } ?>
        </section>
    </main>

    <footer>
        <div class="footer-content">
            <p>&copy; 2025 Hoop Hub. All rights reserved.</p>
        </div>
    </footer>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        document.addEventListener("DOMContentLoaded", function() {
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

            var customIcon = L.icon({
                iconUrl: 'Images/Icons/basketballPingIcon.svg',
                iconSize: [32, 32],
                iconAnchor: [16, 32],
                popupAnchor: [0, -32]
            });

            getCoordinates("<?php echo htmlspecialchars($court['full_address']); ?>", function(lat, lon) {
                L.marker([lat, lon], {
                    icon: customIcon
                }).addTo(map);
                map.setView([lat, lon], 16);
            });
        });

        function openPlayerPopup() {
            // Fetch players via AJAX
            fetch(`getPlayers.php?courtID=<?php echo $courtID; ?>`)
                .then(response => response.json())
                .then(data => {
                    const playerList = document.getElementById("playerList");
                    playerList.innerHTML = ""; // Clear previous data

                    if (data.length > 0) {
                        data.forEach(player => {
                            const li = document.createElement("li");
                            li.textContent = player.name; // Assuming 'name' is a field in the response
                            playerList.appendChild(li);
                        });
                    } else {
                        playerList.innerHTML = "<li>No players checked in.</li>";
                    }

                    document.getElementById("playerPopup").style.display = "flex"; // Show popup
                })
                .catch(error => console.error("Error fetching players:", error));
        }

        function closePlayerPopup() {
            document.getElementById("playerPopup").style.display = "none";
        }
    </script>
</body>

</html>