<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

include 'databaseConnect.php'; // Database connection

$sql = "SELECT c.* FROM Court c
        JOIN CourtOfTheWeek cotw ON c.courtID = cotw.courtID
        WHERE CURDATE() BETWEEN cotw.startDate AND cotw.endDate";
$result = mysqli_query($con, $sql);
$courtOfTheWeek = mysqli_fetch_assoc($result);
$courtID = $courtOfTheWeek['courtID'];

// Fetch court details based on courtID
$sql = "
    SELECT c.name, CONCAT(a.street, ', ', a.city, ', ', a.state, ' ', a.zip) AS full_address,
           c.surfaceType, c.courtType, c.courtCount, c.courtSize, c.lightingAvailable, 
           c.courtCondition, c.profilePicture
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

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Home</title>
    <link rel="icon" type="image/x-icon" href="Images/Icons/hoopHubBallLogo.svg">
    <link rel="apple-touch-icon" href="Images/Icons/hoopHubBallLogo.svg">
    <link href="styles.css" rel="stylesheet">
</head>

<body>
    <div class="overlay" id="overlay"></div>
    <header>
        <nav>
            <!-- Mobile-Specific Elements -->
            <div class="mobile-nav">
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
                <li><a href="events.php">Events</a></li>
                <li><a href="userSearch.php">User Search</a></li>
                <!--<li><a href="gameInvite.php">Games</a></li>-->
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
        <section class="home-intro" id="section1">
            <img src="Images/Icons/hhlogo.png" alt="Logo with text">
            <div class="home-text-container">
                <h2 class="home-text">
                    Find local courts, connect with players, and take your basketball experience to the next level!
                </h2>
            </div>
        </section>

        <section class="taskSuggestions" id="section2">
            <div class="task-item">
                <img src="Images/Icons/pingIcon.svg" class="task-icon">
                <button class="taskSuggBtn" onclick="location.href='courtSearch.php'">Find Courts Near You &rarr;</button>
            </div>
            <div class="task-item">
                <img src="Images/Icons/connectIcon.svg" class="task-icon">
                <button class="taskSuggBtn" onclick="location.href='userSearch.php'">Connect With Others &rarr;</button>
            </div>
            <div class="task-item">
                <img src="Images/Icons/statsIcon.svg" class="task-icon">
                <button class="taskSuggBtn" onclick="location.href='newStat.php'">Record Game Stats &rarr;</button>
            </div>
        </section>
        <h1 class="home-section3-header">Court of the Week</h1>
        <section class="court-of-the-week" id="section3">
            <div class="court-details-container-home">
                <div class="court-details-column-left-home">
                    <div class="court-info">
                        <h1 class="court-name-home"><?php echo htmlspecialchars($courtOfTheWeek['name']); ?></h1>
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
                            $details[] = ($courtOfTheWeek['courtType'] === 'indoor') ? 'Indoors' : 'Outdoors';
                            $courtOfTheWeekSize = ($courtOfTheWeek['courtSize'] === 'full') ? 'Full Court' : (($courtOfTheWeek['courtSize'] === 'half') ? 'Half Court' : $courtOfTheWeek['courtSize']);

                            // Handle surfaceType
                            $surfaceType = '';
                            if ($courtOfTheWeek['surfaceType'] === 'wooden') {
                                $surfaceType = 'Wood Floors';
                            } elseif ($courtOfTheWeek['surfaceType'] === 'blacktop') {
                                $surfaceType = 'Blacktop';
                            } else {
                                $surfaceType = $courtOfTheWeek['surfaceType']; // Fallback for other surface types
                            }

                            $details[] = $courtOfTheWeekSize . " - " . $surfaceType . ", " . $courtOfTheWeek['courtCount'] . " Courts"; // Fixed: Use $courtOfTheWeek['courtCount']
                            if ($courtOfTheWeek['courtType'] === 'outdoor' && !empty($courtOfTheWeek['lightingAvailable'])) {
                                $details[] = "Lighting Available";
                            }
                            echo htmlspecialchars(implode(", ", $details));
                            ?>
                        </p>

                        <form action="courtDetails.php" method="POST">
                            <input type="hidden" name="courtID" value="<?php echo $courtID; ?>">
                            <button type="submit" class="see-court-button">View Court</button>
                        </form>
                    </div>
                </div>

                <div class="court-image-column">
                    <img src="<?php echo htmlspecialchars($court['profilePicture'] ?? 'Images/Courts/basketballBackground.jpg'); ?>"
                        alt="Court Image" class="court-image-home">
                </div>
            </div>
        </section>
        <section class="blank-section" id="section4"></section>
    </main>
    <footer>
        <div class="banner"></div>
        <div class="footer-content">
            <div class="footer-column">
                <h3>Company</h3>
                <ul>
                    <li><a href="aboutUs.php">About Us</a></li>
                    <li><a href="careers.php">Careers</a></li>
                    <li><a href="partnerships.php">Partnerships</a></li>
                </ul>
            </div>
            <div class="footer-column">
                <h3>Social</h3>
                <ul>
                    <li><a href="https://x.com/OfficialHoopHub">Twitter</a></li>
                    <li><a href="https://www.instagram.com/officialhoophub/">Instagram</a></li>
                </ul>
            </div>
            <div class="footer-column">
                <h3>Resources</h3>
                <ul>
                    <li><a href="blog.php">Blog</a></li>
                    <li><a href="FAQ.php">FAQ's</a></li>
                    <li><a href="support.php">Support</a></li>
                </ul>
            </div>
            <div class="footer-column">
                <h3>Legal</h3>
                <ul>
                    <li><a target="_blank" href="termsAndConditions.php">Terms</a></li>
                    <li><a target="_blank" href="privacyPolicy.php">Privacy</a></li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; 2024 Hoop Hub. All rights reserved.</p>
        </div>
    </footer>
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const hamburger = document.querySelector(".hamburger");
            const navLinks = document.getElementById("nav-links");
            const overlay = document.getElementById("overlay");
            const body = document.body;
            const header = document.querySelector("header");

            // Function to open the navigation menu
            function openNav() {
                navLinks.classList.add("active");
                overlay.style.display = "block"; // Show overlay
                body.classList.add("nav-open"); // Prevent scrolling
                setOverlayTop(); // Ensure overlay is positioned correctly
            }

            // Function to close the navigation menu
            function closeNav() {
                navLinks.classList.remove("active");
                overlay.style.display = "none"; // Hide overlay
                body.classList.remove("nav-open"); // Allow scrolling
            }

            // Function to set the overlay's top position
            function setOverlayTop() {
                const headerHeight = header.offsetHeight; // Get the height of the header
                overlay.style.top = `${headerHeight}px`; // Set the overlay's top value
            }

            // Hamburger menu click event
            hamburger.addEventListener("click", function(event) {
                event.stopPropagation(); // Prevent the click from bubbling up to the overlay
                if (navLinks.classList.contains("active")) {
                    closeNav();
                } else {
                    openNav();
                }
            });

            // Overlay click event
            overlay.addEventListener("click", closeNav);

            // Close the nav if clicking outside of it
            document.addEventListener("click", function(event) {
                if (!navLinks.contains(event.target) && !hamburger.contains(event.target)) {
                    closeNav();
                }
            });

            // Set the initial top value for the overlay
            setOverlayTop();

            // Update the top value on window resize (in case the header height changes)
            window.addEventListener("resize", setOverlayTop);
        });
    </script>
</body>

</html>