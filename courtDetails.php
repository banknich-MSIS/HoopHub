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
           c.surfaceType, c.indoorOutdoor, c.courtCount, c.courtSize, c.lightingAvailable, c.courtCondition,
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
if (isset($_SESSION['user']['userID'])) { // Check for nested userID
    $userID = $_SESSION['user']['userID']; // Access nested userID
    $userTypeID = isset($_SESSION['user']['userTypeID']) ? $_SESSION['user']['userTypeID'] : null;
    $checkQuery = "SELECT * FROM ActivePlayers WHERE userID = ? AND courtID = ?";
    $stmt = $con->prepare($checkQuery);
    $stmt->bind_param("ii", $userID, $courtID);
    $stmt->execute();
    $checkResult = $stmt->get_result();
    if ($checkResult->num_rows > 0) {
        $isCheckedIn = true;
    }
}

$isLoggedIn = isset($_SESSION['user']['userID']);


$defaultImage = 'Images/Courts/basketballBackground.jpg';
$courtImage = isset($court['profilePicture']) ? $court['profilePicture'] : $defaultImage;

mysqli_close($con);
?>

<script>
    console.log("Is Logged In: <?php echo $isLoggedIn ? 'Yes' : 'No'; ?>");
    console.log("User Type: <?php echo isset($_SESSION['user']['userTypeID']) ? json_encode($_SESSION['user']['userTypeID']) : 'Not set'; ?>");
</script>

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
                <li><a href="gameInvite.php">Games</a></li>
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
                <span class="close" onclick="closeLoginPopup();">&times;</span>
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
                    <button onclick="openSignupPopup();" class="popup-button">Sign Up</button>
                </div>
            </div>
        </div>

        <!-- Signup Popup -->
        <div id="signupPopup" class="popup">
            <div class="popup-content">
                <span class="close" onclick="closeSignupPopup();">&times;</span>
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

                    <label for="phoneNumber" class="popup-label">Phone Number:</label>
                    <input type="text" id="phoneNumber" name="phoneNumber" class="popup-input">

                    <label for="dateOfBirth" class="popup-label">Date of Birth:</label>
                    <input type="date" id="dateOfBirth" name="dateOfBirth" class="popup-input">

                    <button type="submit" class="popup-button">Sign Up</button>
                </form>

                <div class="separator">
                    <span>Already have an account?</span>
                </div>
                <div class="login-prompt">
                    <button onclick="openLoginPopup();" class="popup-button">Login</button>
                </div>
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
                        $details[] = ($court['indoorOutdoor'] === 'indoor') ? 'Indoors' : 'Outdoors';
                        $courtSize = ($court['courtSize'] === 'full') ? 'Full Court' : (($court['courtSize'] === 'half') ? 'Half Court' : $court['courtSize']);
                        $surfaceType = ($court['surfaceType'] === 'wooden') ? 'Wood Floors' : $court['courtCondition'];
                        $details[] = $courtSize . " - " . $surfaceType . ", " . $court['courtCount'] . " Courts";
                        if ($court['indoorOutdoor'] === 'outdoor' && !empty($court['lightingAvailable'])) {
                            $details[] = "Lighting Available";
                        }
                        echo htmlspecialchars(implode(", ", $details));
                        ?>
                    </p>
                    <p class="player-count"><strong>Players Currently Here:</strong> <?php echo $playerCount; ?></p>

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
                <!-- <img src="< ?php echo isset($court['profilePicture']) ? $court['profilePicture'] : 'Images/Courts/standardCourtImage.png'; ?>" alt="Court Image" class="court-image"> -->
                <img src="<?php echo $courtImage; ?>" alt="Court Image" class="court-image">
                <form id="checkInForm" method="POST" class="check-in-button-form">
                    <input type="hidden" name="courtID" value="<?php echo $courtID; ?>">
                    <input type="hidden" name="action" id="action" value="<?php echo $isCheckedIn ? 'checkout' : 'checkin'; ?>">

                    <!-- Check-in / Check-out Button -->
                    <button type="button" onclick="handleCheckIn()" class="check-btn">
                        <?php echo $isCheckedIn ? 'Check Out' : 'Check In'; ?>
                    </button>

                    <!-- View Players Button -->
                    <button type="button" class="check-btn view-players-btn" onclick="openPlayerPopup()">View Players</button>
                </form>

                <?php if (isset($_SESSION['user']['userID']) && $userTypeID === 3): ?>
                    <!-- Edit Photo Button and Popup Form -->
                    <div class="edit-photo-container">
                        <!-- Edit Photo Button -->
                        <button type="button" class="check-btn edit-photo-btn" onclick="toggleEditPhotoForm()">Edit Photo</button>
                        <!-- Edit Photo Popup -->
                        <div id="editPhotoPopup" class="popup">
                            <div class="popup-content">
                                <span class="close" onclick="toggleEditPhotoForm()">&times;</span>
                                <h2>Edit Court Photo</h2>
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
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Reviews Section -->
        <section class="reviews-section">
            <!-- Buttons for adding a review and viewing all reviews -->
            <div class="review-buttons">
                <a href="#" onclick="handleAddReviewClick(<?php echo $courtID; ?>)" class="review-btn">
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
            <!-- Already Reviewed Popup -->
            <div id="alreadyReviewedPopup" class="popup">
                <div class="popup-content">
                    <span class="close" onclick="closeAlreadyReviewedPopup()">&times;</span>
                    <h2>Review Already Exists</h2>
                    <p>You have already submitted a review for this court.</p>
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
                    <li><a target="_blank" href="termsAndConditions.php">Terms</a></li>
                    <li><a href="#">Privacy</a></li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; 2024 Hoop Hub. All rights reserved.</p>
        </div>
    </footer>

    <div class="overlay" id="popup-overlay"></div>

    <script>
        /* ////////////////////////////// OVERLAY CODE, LOGIN ADN SIGN UP POPUP CODE, ///////////////////////////////// */

        // Function to show the overlay
        function overlayLoginSignupVisible() {
            const popupOverlay = document.getElementById("popup-overlay");
            const body = document.body;
            popupOverlay.style.display = "block"; // Show overlay
            body.classList.add("nav-open"); // Prevent scrolling
        }

        // Function to hide the overlay
        function overlayLoginSignupHidden() {
            const popupOverlay = document.getElementById("popup-overlay");
            const body = document.body;
            popupOverlay.style.display = "none"; // Hide overlay
            body.classList.remove("nav-open"); // Allow scrolling
        }

        // Function to open the login popup
        function openLoginPopup() {
            document.getElementById("loginPopup").style.display = "block";
            document.getElementById("signupPopup").style.display = "none"; // Hide signup popup
            overlayLoginSignupVisible(); // Show overlay
        }

        // Function to close the login popup
        function closeLoginPopup() {
            document.getElementById("loginPopup").style.display = "none";
            overlayLoginSignupHidden(); // Hide overlay
        }

        // Function to open the signup popup
        function openSignupPopup() {
            document.getElementById("signupPopup").style.display = "block";
            document.getElementById("loginPopup").style.display = "none"; // Hide login popup
            overlayLoginSignupVisible(); // Keep overlay visible
        }

        // Function to close the signup popup
        function closeSignupPopup() {
            document.getElementById("signupPopup").style.display = "none";
            overlayLoginSignupHidden(); // Hide overlay
        }

        // Add event listener to the overlay to close popups when clicking outside
        document.addEventListener("DOMContentLoaded", function() {
            const popupOverlay = document.getElementById("popup-overlay");
            const loginPopup = document.getElementById("loginPopup");
            const signupPopup = document.getElementById("signupPopup");

            // Close login popup when clicking outside
            popupOverlay.addEventListener("click", function(event) {
                if (!loginPopup.contains(event.target) && !signupPopup.contains(event.target)) {
                    closeLoginPopup();
                    closeSignupPopup();
                }
            });
        });

        // Update the "Sign Up" button in the login popup
        document.querySelector("#loginPopup .signup-prompt button").addEventListener("click", function() {
            openSignupPopup(); // Open signup popup and keep overlay visible
        });



        /* ////////////////////////////// PROCESSING CODE FOR FORMS, LOGIN REQUIRED,  ///////////////////////////////// */

        // Login Form Submission
        document.getElementById("loginForm").addEventListener("submit", function(event) {
            event.preventDefault();

            let formData = new FormData(this);

            fetch("login.php", {
                    method: "POST",
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert(data.message)
                        setTimeout(() => {
                            closeLoginPopup();
                            overlayLoginSignupHidden();
                            location.reload();
                        }, 1000);
                    } else {
                        alert(data.message)
                    }
                })
                .catch(error => console.error("Error:", error));

        });

        // Signup Form Submission
        document.getElementById("signupForm").addEventListener("submit", function(event) {
            event.preventDefault();

            let formData = new FormData(this);

            fetch("signUp.php", {
                    method: "POST",
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert(data.message)
                        setTimeout(() => {
                            closeSignupPopup();
                            overlayLoginSignupHidden();
                            openLoginPopup();
                        }, 1000);
                    } else {
                        alert(data.message)
                    }
                })
                .catch(error => console.error("Error:", error));
        });

        // Function to check if the user is logged in
        function requireLogin(callback) {
            // Check if the user is logged in (e.g., by checking a session variable or token)
            const isLoggedIn = <?php echo isset($_SESSION['user']) ? 'true' : 'false'; ?>;

            if (isLoggedIn) {
                // If logged in, execute the callback
                callback();
            } else {
                // If not logged in, show a login popup or redirect to the login page
                openLoginPopup(); // Assuming you have a function to open the login popup
            }
        }

        /* ///////////////////////////////    VARIOUS BUTTON HANDLING ACROSS PAGE    ////////////////////////////// */

        // Function to handle check-in/check-out
        function handleCheckIn() {
            requireLogin(function() {
                // Proceed with check-in/check-out
                submitCheckInOut();
            });
        }

        // Function to submit check-in/check-out
        function submitCheckInOut() {
            var form = document.getElementById('checkInForm');
            var formData = new FormData(form);

            fetch('activePlayer.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => {
                    if (!response.ok) {
                        throw new Error("Network response was not ok");
                    }
                    return response.text();
                })
                .then(data => {
                    console.log("Response:", data); // Debugging
                    alert(data); // Show success or error message
                    location.reload(); // Reload the page to update the UI
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert("An error occurred. Please try again.");
                });
        }

        // Function to handle "Add Review" button click
        function handleAddReviewClick(courtID) {
            requireLogin(function() {
                // Proceed to add review
                window.location.href = `addReview.php?courtID=${courtID}`;
            });
        }

        // Function to open the player popup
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
        };

        // Function to close the player popup
        function closePlayerPopup() {
            document.getElementById("playerPopup").style.display = "none"; // Hide popup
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

                    if (file.size <= maxSizeMB * 1024 * 1024) {
                        event.target.submit();
                        return;
                    }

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

                        event.target.submit();
                    } catch (error) {
                        fileError.textContent = 'Error compressing image. Please try again.';
                        console.error('Compression error:', error);
                    }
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

            /*getCoordinates("< ?php echo htmlspecialchars($court['full_address']); ?>", function(lat, lon) {
                L.marker([lat, lon], {
                    icon: customIcon
                }).addTo(map);
                map.setView([lat, lon], 16);
            });*/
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