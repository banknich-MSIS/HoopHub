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
            <!-- Mobile-Specific Elements -->
            <div class="mobile-nav">
                <div class="overlay" id="overlay"></div>
                <!-- Hamburger Menu Icon -->
                <div class="hamburger">☰</div>

                <!-- HoopHub Text (Centered) -->
                <div class="hoop-hub-text">
                    <a href="home.php"><img src="Images/Icons/hoopHubBallLogo.svg" alt="HoopHub Logo">Hoop Hub</a>
                </div>

                <!-- User Icon -->
                <div class="user-icon">
                    <a href="myProfile.php"><img src="Images/Icons/profileIcon.svg" alt="User Icon"></a>
                </div>
            </div>

            <!-- Navbar Links -->
            <ul id="nav-links">
                <li>
                    <a href="home.php" class="hoop-hub-button">
                        <span class="icon"><img src="Images/Icons/hoopHubBallLogo.svg" alt="HoopHub Logo"></span>
                        <span class="text">Home</span>
                    </a>
                </li>
                <li><a href="courtSearch.php">Find Courts</a></li>
                <li><a href="community.php">Community</a></li>
                <li><a href="userSearch.php">User Search</a></li>
                <li><a href="gameInvite.php">Game Invite</a></li>
                <li><a href="friendsList.php">Friends List</a></li>
                <li>
                    <a href="myProfile.php" class="user-account-button">
                        <span class="icon"><img src="Images/Icons/profileIcon.svg" alt="Profile Icon"></span>
                    </a>
                </li>
            </ul>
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

                    <!-- Check-in / Check-out Button -->
                    <form action="activePlayer.php" method="POST">
                        <input type="hidden" name="courtID" value="<?php echo $courtID; ?>">
                        <button type="submit" name="action" value="<?php echo $isCheckedIn ? 'checkout' : 'checkin'; ?>" class="check-btn">
                            <?php echo $isCheckedIn ? 'Check Out' : 'Check In'; ?>
                        </button>
                    </form>

                </div>
                <div id="map"></div>
            </div>

            <div class="court-details-column-right">
                <img src="Images/Courts/standardCourtImage.png" alt="Court Image" class="court-image">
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

            <div class="reviews-container">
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
        <div class="banner"></div>
        <div class="footer-content">
            <div class="footer-column">
                <h3>Company</h3>
                <ul>
                    <li><a href="aboutUs.php">About Us</a></li>
                    <li><a href="#">Careers</a></li>
                    <li><a href="#">Partnerships</a></li>
                </ul>
            </div>
            <div class="footer-column">
                <h3>Social</h3>
                <ul>
                    <li><a href="#">Twitter</a></li>
                    <li><a href="#">Facebook</a></li>
                    <li><a href="#">Instagram</a></li>
                </ul>
            </div>
            <div class="footer-column">
                <h3>Resources</h3>
                <ul>
                    <li><a href="#">Blog</a></li>
                    <li><a href="#">FAQ's</a></li>
                    <li><a href="#">Support</a></li>
                </ul>
            </div>
            <div class="footer-column">
                <h3>Legal</h3>
                <ul>
                    <li><a href="#">Terms</a></li>
                    <li><a href="#">Privacy</a></li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; 2024 Hoop Hub. All rights reserved.</p>
        </div>
    </footer>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            /*** Initialize Map ***/
            var map = L.map("map").setView([39.1658, -86.5260], 13);

            L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
            }).addTo(map);

            /*** Geocoding & Database Functions ***/
            function getCoordinates(address, callback) {
                var url = `https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(address)}`;

                fetch(url)
                    .then(response => response.json())
                    .then(data => {
                        if (data && data[0]) {
                            callback(data[0].lat, data[0].lon);
                        } else {
                            console.error(`No results found for address: ${address}`);
                        }
                    })
                    .catch(error => console.error("Error fetching data from Nominatim:", error));
            }

            function saveCoordinates(courtID, lat, lon) {
                fetch("save_coordinates.php", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/x-www-form-urlencoded"
                    },
                    body: `courtID=${courtID}&latitude=${lat}&longitude=${lon}`
                });
            }

            /*** Custom Map Marker ***/
            var customIcon = L.icon({
                iconUrl: "Images/Icons/basketballPingIcon.svg",
                iconSize: [32, 32],
                iconAnchor: [16, 32],
                popupAnchor: [0, -32]
            });

            /*** Load Court Data & Add Markers ***/
            var courts = <?php echo json_encode($courts); ?>;

            courts.forEach(function(court) {
                function addMarker(lat, lon) {
                    L.marker([lat, lon], {
                            icon: customIcon
                        })
                        .addTo(map)
                        .bindPopup(
                            `<b>${court.name}</b><br>${court.full_address}<br>
                    <a href="courtDetails.php?courtID=${court.courtID}">View Details</a>`, {
                                className: "custom-popup"
                            }
                        );
                }

                if (court.needs_geocoding) {
                    getCoordinates(court.full_address, function(lat, lon) {
                        saveCoordinates(court.courtID, lat, lon);
                        addMarker(lat, lon);
                    });
                } else {
                    addMarker(court.latitude, court.longitude);
                }
            });

            /*** Navigation Menu ***/
            const hamburger = document.querySelector(".hamburger");
            const navLinks = document.getElementById("nav-links");
            const overlay = document.getElementById("overlay");
            const body = document.body;
            const header = document.querySelector("header");

            function openNav() {
                navLinks.classList.add("active");
                overlay.style.display = "block";
                body.classList.add("nav-open");
                setOverlayTop();
            }

            function closeNav() {
                navLinks.classList.remove("active");
                overlay.style.display = "none";
                body.classList.remove("nav-open");
            }

            function setOverlayTop() {
                overlay.style.top = `${header.offsetHeight}px`;
            }

            /*** Event Listeners ***/
            hamburger.addEventListener("click", function(event) {
                event.stopPropagation();
                navLinks.classList.contains("active") ? closeNav() : openNav();
            });

            overlay.addEventListener("click", closeNav);

            document.addEventListener("click", function(event) {
                if (!navLinks.contains(event.target) && !hamburger.contains(event.target)) {
                    closeNav();
                }
            });

            window.addEventListener("resize", setOverlayTop);
            setOverlayTop(); // Initial overlay positioning
        });
    </script>


</body>

</html>