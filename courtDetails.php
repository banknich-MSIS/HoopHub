<?php

session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Store the current page URL
$_SESSION['last_page'] = $_SERVER['REQUEST_URI'];

// Debugging output to the browser
echo "<pre>Session in courtDetails: ";
print_r($_SESSION);
echo "</pre>";

// Debugging output to server logs
error_log("Session Data in courtDetails: " . print_r($_SESSION, true));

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
           c.profilePicture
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
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/browser-image-compression/dist/browser-image-compression.min.js"></script>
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
                    <a href="#" onclick="handleProfileClick(<?php echo $courtID; ?>)" class="user-account-button">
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
                <img src="<?php echo isset($court['profilePicture']) ? $court['profilePicture'] : 'Images/Courts/standardCourtImage.png'; ?>" alt="Court Image" class="court-image">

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

                <?php if (isset($_SESSION['user']['userTypeID']) && $_SESSION['user']['userTypeID'] === 3): ?>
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
                <?php
                $isLoggedIn = isset($_SESSION['user']['userID']);
                echo "<pre>Is Logged In: " . ($isLoggedIn ? 'Yes' : 'No') . "</pre>";
                ?>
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
        </section>

        <!--------------------------------------- Login Popup ---------------------------------------------->
        <div id="loginPopup" class="popup" style="display: none;">
            <div class="popup-content">
                <span class="close" onclick="closeLoginPopup()">&times;</span>
                <h2>Login</h2>
                <form id="loginForm" method="POST">
                    <input type="email" name="email" placeholder="Email" required autocomplete="username">
                    <input type="password" name="password" placeholder="Password" required autocomplete="current-password">
                    <button type="submit" name="login">Login</button>
                </form>
                <div class="separator">
                    <span>Don't have an account?</span>
                </div>
                <button type="button" class="popup-btn" onclick="openSignupPopup()">Sign Up</button>
            </div>
        </div>

        <!---------------------------------------- Signup Popup ----------------------------------------->
        <div id="signupPopup" class="popup" style="display: none;">
            <div class="popup-content">
                <span class="close" onclick="closeSignupPopup()">&times;</span>
                <h2>Sign Up</h2>
                <form id="signupForm" method="POST">
                    <input type="text" name="firstName" placeholder="First Name" required>
                    <input type="text" name="middleInitial" placeholder="Middle Initial" required>
                    <input type="text" name="lastName" placeholder="Last Name" required>
                    <input type="email" name="email" placeholder="Email" required>
                    <input type="password" name="password" placeholder="Password" required autocomplete="current-password">
                    <input type="text" name="phoneNumber" placeholder="Phone Number" required>
                    <div class="dob-container">
                        <p>Date of Birth</p>
                        <input type="date" name="dateOfBirth" required>
                    </div>
                    <textarea name="userBio" placeholder="Bio (Optional)" rows="3"></textarea>
                    <button type="submit" name="register">Sign Up</button>
                </form>
                <div class="separator">
                    <span>Already have an account?</span>
                </div>
                <button type="button" class="popup-btn" onclick="openLoginPopup()">Login</button>
            </div>
        </div>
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
    <script>
        // Pass PHP session state to JavaScript
        const isLoggedIn = <?php echo isset($_SESSION['user']['userID']) ? 'true' : 'false'; ?>;
        document.addEventListener("DOMContentLoaded", function() {
            // Map initialization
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

            // Mobile navigation handling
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

        function openEditPhotoPopup() {
            document.getElementById("editPhotoPopup").style.display = "flex";
        }

        function closeEditPhotoPopup() {
            document.getElementById("editPhotoPopup").style.display = "none";
        }

        document.addEventListener('DOMContentLoaded', function() {
            const editPhotoForm = document.getElementById('editPhotoForm');

            if (!editPhotoForm) {
                console.warn("editPhotoForm not found. User might not be logged in or doesn't have permission.");
                return; // Prevent further execution
            }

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
        });

        function toggleEditPhotoForm() {
            const editPhotoPopup = document.getElementById("editPhotoPopup");
            if (editPhotoPopup.style.display === "none" || editPhotoPopup.style.display === "") {
                editPhotoPopup.style.display = "flex"; // Show the popup
            } else {
                editPhotoPopup.style.display = "none"; // Hide the popup
            }
        }
        /*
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
                   document.getElementById("playerPopup").style.display = "none"; // Hide popup
               }

               */
        function submitCheckInOut() {
            if (!isLoggedIn) {
                alert("You must be logged in to check in.");
                return;
            }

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

        // Function to open the "Already Reviewed" popup
        function openAlreadyReviewedPopup() {
            document.getElementById("alreadyReviewedPopup").style.display = "flex";
        }

        // Function to close the "Already Reviewed" popup
        function closeAlreadyReviewedPopup() {
            document.getElementById("alreadyReviewedPopup").style.display = "none";
        }

        // Function to check if a review already exists
        function checkForExistingReview(courtID, userID) {
            fetch(`checkReviewExists.php?courtID=${courtID}&userID=${userID}`)
                .then(response => response.json())
                .then(data => {
                    if (data.exists) {
                        // If a review exists, show the popup
                        openAlreadyReviewedPopup();
                    } else {
                        // If no review exists, redirect to the addReview page
                        window.location.href = `addReview.php?courtID=${courtID}`;
                    }
                })
                .catch(error => {
                    console.error("Error checking for existing review:", error);
                    alert("An error occurred. Please try again.");
                });
        }

        // Add event listener to the "Add Review" button
        document.querySelector(".review-btn").addEventListener("click", function(event) {
            event.preventDefault(); // Prevent the default link behavior

            const courtID = <?php echo $courtID; ?>; // Pass the courtID from PHP to JavaScript
            const userID = <?php echo isset($_SESSION['user']['userID']) ? $_SESSION['user']['userID'] : 'null'; ?>; // Pass the userID from PHP to JavaScript

            if (userID === null) {
                // If the user is not logged in, redirect to the login page
                window.location.href = openLoginPopup;
            } else {
                // Check if a review already exists
                checkForExistingReview(courtID, userID);
            }
        });

        /*----------------------- NECCESARY FOR ALL LOGIN/SIGNUP POPUPS  --------------------*/

        // Function to open the login popup
        function openLoginPopup() {
            closeSignupPopup(); // Close signup popup if open
            document.getElementById("loginPopup").style.display = "flex";
        }

        // Function to close the login popup
        function closeLoginPopup() {
            document.getElementById("loginPopup").style.display = "none";
        }

        // Function to open the signup popup
        function openSignupPopup() {
            closeLoginPopup(); // Close login popup if open
            document.getElementById("signupPopup").style.display = "flex";
        }

        // Function to close the signup popup
        function closeSignupPopup() {
            document.getElementById("signupPopup").style.display = "none";
        }

        // Handle login form submission
        document.addEventListener("DOMContentLoaded", function() {
            const loginForm = document.getElementById("loginForm");
            if (loginForm) {
                loginForm.addEventListener("submit", function(event) {
                    event.preventDefault();

                    const formData = new FormData(this);
                    console.log([...formData.entries()]); // Debugging

                    fetch("login.php", {
                            method: "POST",
                            body: formData,
                        })
                        .then((response) => {
                            if (!response.ok) {
                                throw new Error("Network response was not ok");
                            }
                            return response.json();
                        })
                        .then((data) => {
                            console.log(data); // Debugging
                            if (data.success) {
                                window.location.href = data.redirect; // Redirect on success
                            } else {
                                alert(data.error); // Show error message
                            }
                        })
                        .catch((error) => {
                            console.error("Error:", error);
                            alert("An error occurred. Please try again.");
                        });
                });
            } else {
                console.error("Login form not found!");
            }
        });

        // Handle signup form submission
        document.getElementById("signupForm").addEventListener("submit", function(event) {
            event.preventDefault(); // Prevent form submission

            const formData = new FormData(this);

            fetch("signup.php", {
                    method: "POST",
                    body: formData,
                })
                .then((response) => response.json())
                .then((data) => {
                    if (data.success) {
                        window.location.href = data.redirect; // Redirect on success
                    } else {
                        alert(data.error); // Show error message
                    }
                })
                .catch((error) => {
                    console.error("Error:", error);
                    alert("An error occurred. Please try again.");
                });
        });

        // Function to check if the user is logged in
        function checkLogin() {
            return <?php echo isset($_SESSION['user']['userID']) ? 'true' : 'false'; ?>;
        }

        /*----------------------- PAGE SPECIFIC BUTTON HANDLING (requiring login before action)  --------------------*/

        // Function to handle "Add Review" button click
        function handleAddReviewClick(courtID) {
            if (!checkLogin()) {
                openLoginPopup(); // Show login popup if not logged in
            } else {
                // Proceed to add review (e.g., redirect or open review form)
                window.location.href = `addReview.php?courtID=${courtID}`;
            }
        }

        // Function to handle check-in/check-out
        function handleCheckIn() {
            // Check if the user is logged in
            const isLoggedIn = <?php echo isset($_SESSION['user']['userID']) ? 'true' : 'false'; ?>;

            if (!isLoggedIn) {
                // Show the login popup if the user is not logged in
                openLoginPopup();
            } else {
                // If logged in, proceed with check-in/check-out
                submitCheckInOut();
            }
        }

        // Function to handle profile link click
        function handleProfileClick(courtID) {
            // Store the courtID in localStorage or sessionStorage
            localStorage.setItem('courtID', courtID); // or sessionStorage.setItem('courtID', courtID);

            // Check if the user is logged in
            const isLoggedIn = <?php echo isset($_SESSION['user']['userID']) ? 'true' : 'false'; ?>;

            //Added console log to debug the session check
            console.log("Is user logged in? ", isLoggedIn); // Debugging the session value

            if (!isLoggedIn) {
                // Show the login popup if the user is not logged in
                openLoginPopup();
            } else {
                // If logged in, redirect to myProfile.php
                window.location.href = 'myProfile.php';
            }
        }
    </script>
</body>

</html>