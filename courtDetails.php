<?php

session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Store the current page URL
$_SESSION['last_page'] = $_SERVER['REQUEST_URI'];

// Database connection
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die("Couldn't connect to database: " . mysqli_connect_error());
}

// Get the courtID from POST or GET
$courtID = isset($_POST['courtID']) ? intval($_POST['courtID']) : (isset($_GET['courtID']) ? intval($_GET['courtID']) : 0);

if ($courtID <= 0) {
    die("Error: Invalid or missing court ID.");
}

// Fetch court details based on courtID
$sql = "
    SELECT c.name, CONCAT(a.street, ', ', a.city, ', ', a.state, ' ', a.zip) AS full_address,
           c.surfaceType, c.courtType, c.courtCount, c.courtSize, c.lightingAvailable, c.courtCondition,
           c.profilePicture, c.latitude, c.longitude
    FROM Court c
    JOIN Address a ON c.addressID = a.addressID
    WHERE c.courtID = $courtID;
";
$result = mysqli_query($con, $sql);
$court = mysqli_fetch_assoc($result);
if (!$court) {
    die("Court not found.");
}

// Fetch active players at this court
// Fetch active players at this court
$playersQuery = "
    SELECT DISTINCT U.userID, U.userName, U.profilePicture, U.userTypeID, U.firstName, U.lastName, 
           U.accountCreatedDate, T.specialty
    FROM ActivePlayers AP
    JOIN User U ON AP.userID = U.userID
    LEFT JOIN Trainer T ON U.userID = T.userID
    WHERE AP.courtID = ?
    ORDER BY U.userName ASC
";
$stmt = $con->prepare($playersQuery);
$stmt->bind_param("i", $courtID);
$stmt->execute();
$playersResult = $stmt->get_result();
$players = [];
while ($player = $playersResult->fetch_assoc()) {
    $players[] = $player;
}

// After fetching players, let's add debug output to verify the data
error_log("Fetched players: " . print_r($players, true));

// Make sure we're not modifying the array reference incorrectly
$players = array_values($players); // Re-index the array

// Consolidated user session check
$isLoggedIn = isset($_SESSION['user']['userID']);
$loggedInUserID = $isLoggedIn ? $_SESSION['user']['userID'] : null;
$userTypeID = $isLoggedIn ? ($_SESSION['user']['userTypeID'] ?? null) : null;

// Add friendship status if user is logged in
if ($isLoggedIn) {
    foreach ($players as &$player) {
        $friendID = $player['userID'];

        $friendshipQuery = "SELECT status, userID1 FROM Friendship 
                           WHERE (userID1 = ? AND userID2 = ?) OR (userID1 = ? AND userID2 = ?)";
        $stmt = $con->prepare($friendshipQuery);
        $stmt->bind_param("iiii", $loggedInUserID, $friendID, $friendID, $loggedInUserID);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $stmt->bind_result($status, $requestSender);
            $stmt->fetch();
            $player['friendshipStatus'] = $status;
            $player['requestSender'] = $requestSender;
        } else {
            $player['friendshipStatus'] = "none";
            $player['requestSender'] = null;
        }
    }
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
if ($isLoggedIn) {
    $checkQuery = "SELECT * FROM ActivePlayers WHERE userID = ? AND courtID = ?";
    $stmt = $con->prepare($checkQuery);
    $stmt->bind_param("ii", $loggedInUserID, $courtID);
    $stmt->execute();
    $checkResult = $stmt->get_result();
    $isCheckedIn = $checkResult->num_rows > 0;
}

$defaultImage = 'Images/Courts/basketballBackground.jpg';
$courtImage = isset($court['profilePicture']) ? $court['profilePicture'] : $defaultImage;

mysqli_close($con);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hoop Hub - Court Details</title>
    <link rel="icon" type="image/x-icon" href="Images\Icons\hoopHubBallLogo.svg">
    <link href="styles.css" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/browser-image-compression/dist/browser-image-compression.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>

<body>

    <!-- //////////////////////////////////// MOBILE NAVIGATION CODE /////////////////////////////// -->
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
    <!-- //////////////////////////////////////////////////////////////////////////////////// -->

    <main class="main-content">

        <!-- ////////////////////////////// LOGIN AND SIGN UP CODE ///////////////////////////////// -->
        <!-- Login Popup -->
        <div id="loginPopup" class="popup">
            <div class="popup-content">
                <span class="close">&times;</span>
                <h2 class="popup-header">Login Required</h2>
                <form id="loginForm">
                    <label for="email" class="popup-label">Email:</label>
                    <input type="email" id="email" name="email" required class="popup-input">

                    <label for="password" class="popup-label">Password:</label>
                    <input type="password" id="password" name="password" required class="popup-input">

                    <button type="submit" class="popup-button" style="margin-top: 45px;">Login</button>
                </form>

                <div class="separator">
                    <span>Don't have an account?</span>
                </div>
                <!-- New Section: Sign Up Prompt -->
                <div class="signup-prompt">
                    <button id="signupButton" class="popup-button">Sign Up</button>
                </div>
            </div>
        </div>

        <!-- Signup Popup -->
        <div id="signupPopup" class="popup">
            <div class="popup-content">
                <span class="close">&times;</span>
                <h2 class="popup-header">Sign Up</h2>
                <form id="signupForm">
                    <label for="firstName" class="popup-label">First Name:</label>
                    <input type="text" id="firstName" name="firstName" required class="popup-input">

                    <label for="lastName" class="popup-label">Last Name:</label>
                    <input type="text" id="lastName" name="lastName" required class="popup-input">

                    <label for="email" class="popup-label">Email:</label>
                    <input type="email" id="email" name="email" required class="popup-input">

                    <label for="password" class="popup-label">Password:</label>
                    <input type="password" id="password" name="password" required class="popup-input">



                    <label for="dateOfBirth" class="popup-label">Date of Birth:</label>
                    <input type="date" id="dateOfBirth" name="dateOfBirth" class="popup-input">

                    <button type="submit" class="popup-button">Sign Up</button>
                </form>

                <div class="separator">
                    <span>Already have an account?</span>
                </div>
                <div class="login-prompt">
                    <button id="loginButton" class="popup-button">Login</button>
                </div>
            </div>
        </div>


        <!-- View Players Popup -->
        <div id="playerPopup-<?php echo $courtID; ?>" class="popup popup-view-players">
            <div class="popup-content popup-content-view-players">
                <span class="close">&times;</span>
                <h2 class="review-popup-h2">Players Currently at Court</h2>
                <div class="player-list">
                    <?php if (!empty($players)): ?>
                        <?php foreach ($players as $player): ?>
                            <?php
                            $friendshipStatus = $player['friendshipStatus'] ?? "none";
                            $requestSender = $player['requestSender'] ?? null;
                            $isLoggedInUser = isset($_SESSION["user"]["userID"]) && $_SESSION["user"]["userID"] == $player['userID'];

                            // Determine button state
                            $buttonText = "Add Friend";
                            $disabled = false;
                            $action = "send";
                            $buttonClass = "btn-primary";

                            if ($friendshipStatus == "pending") {
                                if ($requestSender == ($_SESSION["user"]["userID"] ?? null)) {
                                    $buttonText = "Request Sent";
                                    $action = "cancel";
                                    $buttonClass = "btn-secondary";
                                } else {
                                    $buttonText = "Accept Request";
                                    $action = "accept";
                                    $buttonClass = "btn-success";
                                }
                            } elseif ($friendshipStatus == "accepted") {
                                $buttonText = "Friends";
                                $disabled = true;
                                $action = "";
                                $buttonClass = "btn-disabled";
                            }
                            ?>
                            <div class="user-card">
                                <!-- Left Section - Profile Picture -->
                                <div class="user-card-left">
                                    <a href="viewProfile.php?userID=<?php echo $player['userID']; ?>">
                                        <img src="<?php echo !empty($player['profilePicture']) ? htmlspecialchars($player['profilePicture']) : 'Images/Icons/blackpfp.svg'; ?>"
                                            alt="Profile"
                                            class="profile-pic-user-search">
                                    </a>
                                </div>

                                <!-- Right Section - All Other Content -->
                                <div class="user-card-right">
                                    <a href="viewProfile.php?userID=<?php echo $player['userID']; ?>" class="user-card-link">
                                        <div class="username-search-wrapper">
                                            <div class="username-search"><?php echo htmlspecialchars($player['userName'] ?? ''); ?></div>
                                        </div>

                                        <div class="user-info-search">
                                            <h4 class="user-type-search">
                                                <?php
                                                if ($player['userTypeID'] == 1) {
                                                    echo htmlspecialchars(($player['firstName'] ?? '') . ' ' . ($player['lastName'] ?? ''));
                                                    if (!empty($player['accountCreatedDate'])) {
                                                        $accountCreatedYear = date("Y", strtotime($player['accountCreatedDate']));
                                                        echo "<span class='member-since'>Member since " . $accountCreatedYear . "</span>";
                                                    }
                                                } elseif ($player['userTypeID'] == 2) {
                                                    echo !empty($player["specialty"]) ? "<span class='specialty-search'>" . htmlspecialchars($player["specialty"] ?? '') . "</span>" : "<span class='specialty-search'>No Specialty Listed</span>";
                                                }
                                                ?>
                                            </h4>
                                        </div>
                                    </a>
                                </div>

                                <!-- Friend Request Button - Only show for non-coaches and not the logged-in user -->
                                <?php if (!$isLoggedInUser && $player['userTypeID'] != 2): ?>
                                    <form class="user-search-request" method="POST" onsubmit="handleFriendRequest(event, <?php echo $player['userID']; ?>)">
                                        <input type="hidden" name="friendID" value="<?php echo $player['userID']; ?>">
                                        <input type="hidden" name="action" value="<?php echo $action; ?>">
                                        <button type="submit" <?php echo ($disabled ? 'disabled' : ''); ?> class="<?php echo $buttonClass; ?>">
                                            <?php echo $buttonText; ?>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p>No players currently at this court.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Edit Photo Popup -->
        <div id="editPhotoPopup" class="popup">
            <div class="popup-content">
                <span class="close">&times;</span>
                <h2 class="review-popup-h2">Edit Court Photo</h2>
                <form id="editPhotoForm" method="POST" enctype="multipart/form-data" action="addCourtPhoto.php">
                    <input type="hidden" name="courtID" value="<?php echo $courtID; ?>">
                    <label for="courtPhoto">Upload New Photo:</label>
                    <input type="file" id="courtPhoto" name="courtPhoto" accept="image/*" required>
                    <span id="fileError" style="color: red;"></span>
                    <button type="submit" class="upload-button-court-details">Upload</button>
                    <button type="button" class="cancel-button-court-details" onclick="toggleEditPhotoForm()">Cancel</button>
                </form>
            </div>
        </div>

        <!-- ///////////////////////////////////////////////////////////////////////////////////// -->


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
                        $details[] = ($court['courtType'] === 'indoor') ? 'Indoors' : 'Outdoors';
                        $courtSize = ($court['courtSize'] === 'full') ? 'Full Court' : (($court['courtSize'] === 'half') ? 'Half Court' : $court['courtSize']);
                        $surfaceType = ($court['surfaceType'] === 'wooden') ? 'Wood Floors' : $court['courtCondition'];
                        $details[] = $courtSize . " - " . $surfaceType . ", " . $court['courtCount'] . " Courts";
                        if ($court['courtType'] === 'outdoor' && !empty($court['lightingAvailable'])) {
                            $details[] = "Lighting Available";
                        }
                        echo htmlspecialchars(implode(", ", $details));
                        ?>
                    </p>
                    <p class="player-count"><strong>Players Currently Here:</strong> <?php echo $playerCount; ?></p>

                </div>
                <div id="map"></div>
            </div>

            <div class="court-details-column-right">
                <!-- Court Image -->
                <img src="<?php echo $courtImage; ?>" alt="<?php echo htmlspecialchars($court['name']); ?> Court Image" class="court-image">

                <div class="under-img-buttons">
                    <!-- Check-in / Check-out Button -->
                    <button type="button" id="checkinButton-<?php echo $courtID; ?>" class="check-btn" data-court-id="<?php echo $courtID; ?>" data-action="<?php echo $isCheckedIn ? 'checkout' : 'checkin'; ?>">
                        <?php echo $isCheckedIn ? 'Check Out' : 'Check In'; ?>
                    </button>

                    <!-- View Players Button -->
                    <button type="button" id="viewPlayers-<?php echo $courtID; ?>" class="check-btn view-players-btn" data-court-id="<?php echo $courtID; ?>">View Players</button>
                </div>

                <?php if (isset($_SESSION['user']['userID']) && $userTypeID === 3): ?>
                    <!-- Edit Photo Button and Popup Form -->
                    <div class="edit-photo-container">
                        <!-- Edit Photo Button -->
                        <button type="button" class="check-btn edit-photo-btn" onclick="toggleEditPhotoForm()">Edit Photo</button>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Reviews Section -->
        <section class="reviews-section">

            <!-- Buttons for adding a review and viewing all reviews -->
            <div class="review-buttons">
                <button id="addReview" class="review-btn">Add a Review</button>
                <button id="seeAllReviews" class="review-btn">View All Reviews</button>
            </div>

            <!-- first three reviews -->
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

            <!-- Add Review Popup -->
            <div id="reviewPopup" class="popup">
                <div class="popup-content">
                    <span class="close">&times;</span>
                    <h2 class="review-popup-h2">Add a Review</h2>
                    <form id="reviewForm">
                        <!-- Hidden input for courtID (can be dynamically set via JavaScript) -->
                        <input type="hidden" id="courtID" name="courtID" value="">

                        <!-- Rating Input -->
                        <div class="rating-container">
                            <label for="rating">Rating (1.0 - 5.0):</label>
                            <input type="number" id="rating" name="rating" min="1.0" max="5.0" step="0.1" required>
                        </div>

                        <!-- Review Description -->
                        <textarea id="reviewDescription" name="description" placeholder="Write your review here..." required></textarea>

                        <!-- Submit Button -->
                        <button id="submitReview" type="submit">Submit Review</button>
                    </form>
                </div>
            </div>

            <!-- Already Reviewed Popup -->
            <div id="alreadyReviewedPopup" class="popup">
                <div class="popup-content">
                    <span class="close">&times;</span>
                    <h2 class="review-popup-h2">Review Already Exists</h2>
                    <p>You have already submitted a review for this court.</p>
                </div>
            </div>

            <!-- See All Reviews Popup -->
            <div id="seeAllReviewsPopup" class="popup" style="padding:30px;">
                <div class="popup-content">
                    <span class="close">&times;</span>
                    <h2 class="review-popup-h2">All Reviews</h2>
                    <div id="reviewsContainer" class="reviews-container">
                        <!-- Reviews will be dynamically loaded here -->
                    </div>
                </div>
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

    <div class="overlay" id="popupOverlay"></div>

    <script>
        /* ///////////////////// ALL POPUP & FORM SUBMISSION LOGIC //////////////////// */

        document.addEventListener("DOMContentLoaded", function() {
            // Constants for DOM elements
            const popupOverlay = document.getElementById("popupOverlay");
            const loginPopup = document.getElementById("loginPopup");
            const signupPopup = document.getElementById("signupPopup");
            const playersPopup = document.getElementById("playerPopup");
            const addReviewPopup = document.getElementById("reviewPopup");
            const seeReviewPopup = document.getElementById("seeAllReviewsPopup");
            const alreadyReviewed = document.getElementById("alreadyReviewedPopup");

            // Track open popups
            let openPopups = [];

            // Function to toggle overlay visibility
            function toggleOverlay() {
                if (!popupOverlay) {
                    console.error("Overlay element not found!");
                    return;
                }

                // Show or hide the overlay based on the number of open popups
                popupOverlay.style.display = openPopups.length > 0 ? "block" : "none";
                document.body.classList.toggle("nav-open", openPopups.length > 0);

                // Add event listener to close popups when the overlay is clicked
                popupOverlay.addEventListener("click", function(event) {
                    // Ensure the click is on the overlay itself, not its children
                    if (event.target === popupOverlay) {
                        // Close all open popups
                        openPopups.forEach(popup => {
                            popup.style.display = "none";
                        });

                        // Clear the list of open popups
                        openPopups = [];

                        // Hide the overlay
                        toggleOverlay();
                    }
                });
            }

            // Function to open a specific popup (general use)
            function openPopup(popupElement) {
                if (!popupElement) {
                    console.error("Popup element not found!");
                    return;
                }

                // Close all other popups
                openPopups.forEach(popup => {
                    if (popup !== popupElement) {
                        popup.style.display = "none";
                    }
                });

                // Open the requested popup
                popupElement.style.display = "block";
                openPopups = [popupElement]; // Reset the list of open popups
                toggleOverlay();
            }

            // Function to open a specific popup (requires login)
            function openPopupAuth(popupElement, courtID = null) {
                requireLogin(function() {
                    if (courtID) {
                        console.log("Court ID:", courtID); // Log the courtID for debugging
                        // Set the courtID in the hidden input field (if applicable)
                        const courtIDInput = popupElement.querySelector("#courtID");
                        if (courtIDInput) {
                            courtIDInput.value = courtID;
                            console.log("Hidden input value set to:", courtIDInput.value); // Debugging
                        } else {
                            console.error("Hidden input for courtID not found!"); // Debugging
                        }
                    }
                    openPopup(popupElement);
                });
            }

            // Function to close a specific popup
            function closePopup(popupElement) {
                if (!popupElement) {
                    console.error("Popup element not found!");
                    return;
                }
                popupElement.style.display = "none";
                openPopups = openPopups.filter(popup => popup !== popupElement);
                toggleOverlay();
            }

            // Check if the user is logged in
            function requireLogin(callback) {
                const isLoggedIn = <?php echo isset($_SESSION['user']) ? 'true' : 'false'; ?>;
                if (isLoggedIn) {
                    callback();
                } else {
                    openPopup(loginPopup); // Open login popup if not logged in
                }
            }

            // Handle form submission
            function handleFormSubmission(formId, url, successCallback) {
                const form = document.getElementById(formId); // Get the form element by ID
                if (!form) {
                    console.error(`Form with ID ${formId} not found!`);
                    return;
                }

                // Attach an event listener to the form's submit event
                form.addEventListener("submit", function(event) {
                    event.preventDefault(); // Prevent the default form submission behavior

                    const formData = new FormData(form); // Collect form data

                    // Log form data for debugging
                    for (let [key, value] of formData.entries()) {
                        console.log(key, value); // Debugging
                    }

                    // Send the form data to the server using fetch
                    fetch(url, {
                            method: "POST",
                            body: formData,
                        })
                        .then((response) => {
                            console.log("Raw response:", response); // Debugging
                            if (!response.ok) {
                                throw new Error("Network response was not ok");
                            }
                            return response.text(); // Use .text() for debugging
                        })
                        .then((data) => {
                            console.log("Response data:", data); // Debugging
                            try {
                                const jsonData = JSON.parse(data); // Parse the response as JSON
                                if (jsonData.success) {
                                    alert(jsonData.message);
                                    if (successCallback) successCallback();
                                } else {
                                    alert(jsonData.message);
                                }
                            } catch (error) {
                                console.error("Error parsing JSON:", error);
                                alert("An unexpected error occurred. Please try again.");
                            }
                        })
                        .catch((error) => {
                            console.error("Error:", error);
                            alert("An error occurred. Please try again.");
                        });
                });
            }

            // Handle login form submission
            handleFormSubmission("loginForm", "login.php", function() {
                closePopup(loginPopup);
                toggleOverlay();
                location.reload();
            });

            // Handle signup form submission
            handleFormSubmission("signupForm", "signUp.php", function() {
                closePopup(signupPopup);
                toggleOverlay();
                openPopup(loginPopup);
            });

            handleFormSubmission("reviewForm", "addReview.php", function() {
                closePopup(addReviewPopup);
                toggleOverlay();
                location.reload();
            });


            // event delegation for check in check out
            document.addEventListener("click", function(event) {
                // Check if the clicked element is a check-in/check-out button
                if (event.target.classList.contains("check-btn") && event.target.getAttribute("data-action")) {
                    event.preventDefault(); // Prevent default behavior
                    const button = event.target; // Get the clicked button
                    const courtID = button.getAttribute("data-court-id"); // Get courtID from data attribute
                    const action = button.getAttribute("data-action"); // Get action (checkin/checkout)

                    // Ensure the user is logged in before proceeding
                    requireLogin(function() {
                        submitCheckInOut(courtID, action); // Call the check-in/check-out function
                    });
                }
            });

            // event delgation for viewing players
            document.addEventListener("click", function(event) {
                // Check if the clicked element is a view players button
                if (event.target.classList.contains("view-players-btn")) {
                    event.preventDefault();
                    const courtID = event.target.getAttribute("data-court-id");
                    openPopup(document.getElementById(`playerPopup-${courtID}`));
                }
            });

            // Event delegation for popup close buttons
            document.addEventListener("click", function(event) {
                if (event.target.classList.contains("close")) {
                    const popup = event.target.closest(".popup");
                    if (popup) {
                        closePopup(popup);
                    }
                }
            });

            function getCourtIDFromURL() {
                const urlParams = new URLSearchParams(window.location.search);
                return urlParams.get('courtID'); // Returns the courtID as a string (or null if not found)
            }

            document.getElementById("signupButton")?.addEventListener("click", function() {
                openPopup(signupPopup); // Does not require login
            });

            document.getElementById("loginButton")?.addEventListener("click", function() {
                openPopup(loginPopup); // Opens the login popup
            });

            // Event listener for "See All Reviews" button
            document.getElementById("seeAllReviews")?.addEventListener("click", function() {
                const courtID = getCourtIDFromURL();
                if (courtID) {
                    fetchReviews(courtID);
                    openPopup(seeReviewPopup);
                } else {
                    alert("Court ID not found in the URL.");
                }
            });

            document.getElementById("addReview")?.addEventListener("click", function() {
                const courtID = getCourtIDFromURL();
                if (courtID) {
                    openPopupAuth(addReviewPopup, courtID);
                } else {
                    alert("Court ID not found in the URL.");
                }
            });
        });


        /* ///////////////////////////////////////////////////////// */
        // Friend Request Handling Function
        function handleFriendRequest(event, friendID) {
            event.preventDefault();
            event.stopPropagation();

            const form = event.target;
            const formData = new FormData(form);
            const button = form.querySelector('button');
            const originalText = button.textContent;
            const originalClass = button.className;

            // Show loading state
            button.disabled = true;
            button.textContent = 'Processing...';
            button.className = 'btn-processing';

            fetch('addFriend.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        const action = formData.get('action');

                        // Update UI based on action
                        if (action === 'send') {
                            button.textContent = 'Request Sent';
                            button.className = 'btn-secondary';
                            form.querySelector('input[name="action"]').value = 'cancel';
                        } else if (action === 'cancel') {
                            button.textContent = 'Add Friend';
                            button.className = 'btn-primary';
                            form.querySelector('input[name="action"]').value = 'send';
                        } else if (action === 'accept') {
                            button.textContent = 'Friends';
                            button.className = 'btn-disabled';
                            button.disabled = true;
                        }

                        button.disabled = false;
                    } else {
                        alert(data.message || 'Request failed');
                        button.textContent = originalText;
                        button.className = originalClass;
                        button.disabled = false;
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Request failed. Please try again.');
                    button.textContent = originalText;
                    button.className = originalClass;
                    button.disabled = false;
                });

            return false;
        }


        // Function to submit check-in/check-out
        function submitCheckInOut(courtID, action) {
            // Construct the request body
            const body = `courtID=${courtID}&action=${action}`;

            // Send the request to the server
            fetch('activePlayer.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: body,
                })
                .then((response) => {
                    if (!response.ok) {
                        throw new Error("Network response was not ok");
                    }
                    return response.text();
                })
                .then((data) => {
                    console.log("Response:", data); // Debugging

                    // Only reload if the operation was successful
                    if (data.includes("successfully")) {
                        // Additional check for check-out to update UI immediately
                        if (action === 'check-out') {
                            const button = document.querySelector(`[data-court-id="${courtID}"]`);
                            if (button) {
                                button.setAttribute('data-action', 'check-in');
                                button.textContent = 'Check In';
                            }
                        }
                        location.reload(); // Reload the page to update the UI
                    }
                    alert(data); // Show success or error message
                })
                .catch((error) => {
                    console.error('Error:', error);
                    alert("An error occurred. Please try again.");
                });
        }

        // Function to fetch reviews for a specific courtID
        function fetchReviews(courtID) {
            fetch(`getReviews.php?courtID=${courtID}`)
                .then((response) => {
                    if (!response.ok) {
                        throw new Error("Network response was not ok");
                    }
                    return response.json();
                })
                .then((data) => {
                    if (data.success) {
                        // Pass the logged-in user's ID to displayReviews
                        const loggedInUserID = <?php echo isset($_SESSION['user']['userID']) ? $_SESSION['user']['userID'] : 'null'; ?>;
                        displayReviews(data.reviews, loggedInUserID);
                    } else {
                        alert(data.message);
                    }
                })
                .catch((error) => {
                    console.error("Error fetching reviews:", error);
                    alert("An error occurred while fetching reviews.");
                });
        }

        // Function to display reviews in the popup
        function displayReviews(reviews, loggedInUserID) {
            const reviewsContainer = document.getElementById("reviewsContainer");
            reviewsContainer.innerHTML = ""; // Clear previous content

            if (reviews.length === 0) {
                reviewsContainer.innerHTML = "<h2 class='no-reviews'>No reviews currently</h2>";
                return;
            }
            // Iterate over all reviews
            reviews.forEach((review) => {
                const reviewElement = document.createElement("div");
                reviewElement.classList.add("review-box");

                // Format the date (without time)
                const reviewDate = new Date(review.time).toLocaleDateString();

                // Add review details
                reviewElement.innerHTML = `
            <p><strong>${review.firstName} ${review.lastName}</strong> - ${review.rating}/5</p>
            <p>${reviewDate}</p>
            <p class="review-text">${review.description.replace(/\n/g, '<br>')}</p>
        `;
                // Add delete button if the review belongs to the logged-in user
                if (review.userID === loggedInUserID) {
                    const deleteButton = document.createElement("button");
                    deleteButton.innerText = "Delete Review";
                    deleteButton.classList.add("delete-review-button");
                    deleteButton.addEventListener("click", () => deleteReview(review.reviewID));
                    reviewElement.appendChild(deleteButton);
                }

                reviewsContainer.appendChild(reviewElement);
            });
        }

        // Function to delete a review
        function deleteReview(reviewID) {
            if (confirm("Are you sure you want to delete this review?")) {
                fetch(`deleteReview.php`, {
                        method: "POST",
                        headers: {
                            "Content-Type": "application/x-www-form-urlencoded",
                        },
                        body: `reviewID=${reviewID}`,
                    })
                    .then((response) => {
                        if (!response.ok) {
                            throw new Error(`Network response was not ok. Status: ${response.status}`);
                        }
                        return response.json();
                    })
                    .then((data) => {
                        if (data.success) {
                            alert("Review deleted successfully!");
                            location.reload(); // Reload the page to reflect the changes
                        } else {
                            alert(data.message);
                        }
                    })
                    .catch((error) => {
                        console.error("Error deleting review:", error);
                        alert("An error occurred while deleting the review.");
                    });
            }
        }

        // Function to toggle the edit photo form
        function toggleEditPhotoForm() {
            const editPhotoPopup = document.getElementById("editPhotoPopup");
            if (editPhotoPopup.style.display === "none" || editPhotoPopup.style.display === "") {
                editPhotoPopup.style.display = "flex"; // Show the popup
            } else {
                editPhotoPopup.style.display = "none"; // Hide the popup
            }
        }

        // Function to handle image compression for the edit photo form
        document.addEventListener('DOMContentLoaded', function() {
            const editPhotoForm = document.getElementById('editPhotoForm');

            if (editPhotoForm) {
                editPhotoForm.addEventListener('submit', async function(event) {
                    event.preventDefault();

                    const fileInput = document.getElementById('courtPhoto');
                    const fileError = document.getElementById('fileError');
                    const maxSizeMB = 2;
                    const maxWidthOrHeight = 1024;

                    if (fileInput.files.length === 0) {
                        fileError.textContent = 'Please select a file.';
                        return;
                    }

                    const file = fileInput.files[0];

                    if (file.size > maxSizeMB * 1024 * 1024) {
                        try {
                            const options = {
                                maxSizeMB: maxSizeMB,
                                maxWidthOrHeight: maxWidthOrHeight,
                                useWebWorker: true,
                                fileType: 'image/jpeg',
                            };

                            const compressedFile = await imageCompression(file, options);
                            const compressedFileObject = new File([compressedFile], file.name, {
                                type: compressedFile.type,
                                lastModified: Date.now(),
                            });

                            const dataTransfer = new DataTransfer();
                            dataTransfer.items.add(compressedFileObject);
                            fileInput.files = dataTransfer.files;
                        } catch (error) {
                            fileError.textContent = 'Error compressing image. Please try again.';
                            console.error('Compression error:', error);
                            return;
                        }
                    }

                    const formData = new FormData(editPhotoForm);

                    fetch('addCourtPhoto.php', {
                            method: 'POST',
                            body: formData,
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                alert(data.message);
                                // Update the image source dynamically
                                const courtImage = document.querySelector('.court-image');
                                if (courtImage) {
                                    courtImage.src = data.filePath;
                                }
                                toggleEditPhotoForm(); // Close the popup
                            } else {
                                alert(data.message);
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            alert('An error occurred. Please try again.');
                        });
                });
            }
        });

        /* ////////////////////////////// MAP CODE  ///////////////////////////////// */

        // Initialize the map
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

            // Use the fetched latitude and longitude
            var lat = <?php echo $court['latitude']; ?>;
            var lon = <?php echo $court['longitude']; ?>;
            L.marker([lat, lon], {
                icon: customIcon
            }).addTo(map);
            map.setView([lat, lon], 16);
        });


        /* ////////////////////////////// MOBILE NAV BAR CODE///////////////////////////////// */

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