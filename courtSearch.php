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

$loggedInUserID = isset($_SESSION['userID']) ? $_SESSION['userID'] : null;

// Function to fetch courts with consistent filtering
function fetchCourts($con, $page = 1, $limit = 10, $filters = [])
{
    $offset = ($page - 1) * $limit;

    $query = "
        SELECT c.courtID, c.name, CONCAT(a.street, ', ', a.city, ', ', a.state, ' ', a.zip) AS full_address, 
               c.latitude, c.longitude, c.profilePicture, COUNT(ap.userID) AS playerCount
        FROM Court c
        JOIN Address a ON c.addressID = a.addressID
        LEFT JOIN ActivePlayers ap ON c.courtID = ap.courtID
        WHERE a.addressType = 'Court'
    ";

    // Apply filters
    if (!empty($filters['searchTerm'])) {
        $searchTerm = mysqli_real_escape_string($con, $filters['searchTerm']);
        $query .= " AND (c.name LIKE '%$searchTerm%' OR a.city LIKE '%$searchTerm%' OR a.state LIKE '%$searchTerm%')";
    }

    if (!empty($filters['courtType'])) {
        $courtType = mysqli_real_escape_string($con, $filters['courtType']);
        $query .= " AND c.courtType = '$courtType'";
    }

    if (!empty($filters['locationSearch'])) {
        $locationSearch = mysqli_real_escape_string($con, $filters['locationSearch']);
        $query .= " AND a.zip = '$locationSearch'";
    }

    // Group and paginate
    $query .= "
        GROUP BY c.courtID, c.name, a.street, a.city, a.state, a.zip, c.latitude, c.longitude, c.profilePicture
        ORDER BY playerCount DESC
        LIMIT $limit OFFSET $offset
    ";

    $result = mysqli_query($con, $query);
    if (!$result) {
        die("Error with SQL query: " . mysqli_error($con));
    }

    $courts = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $row['needs_geocoding'] = (empty($row['latitude']) || empty($row['longitude']));
        $courts[] = $row;
    }

    return $courts;
}

// Get filters from request
$filters = [
    'searchTerm' => isset($_GET['searchInput']) ? $_GET['searchInput'] : '',
    'courtType' => isset($_GET['court-type']) ? $_GET['court-type'] : '',
    'locationSearch' => isset($_GET['location-search']) ? $_GET['location-search'] : '',
    'radius' => isset($_GET['radius']) ? $_GET['radius'] : ''
];

// Fetch all courts for the map (no pagination)
$mapCourtsQuery = "
    SELECT c.courtID, c.name, CONCAT(a.street, ', ', a.city, ', ', a.state, ' ', a.zip) AS full_address, 
           c.latitude, c.longitude, c.profilePicture, COUNT(ap.userID) AS playerCount
    FROM Court c
    JOIN Address a ON c.addressID = a.addressID
    LEFT JOIN ActivePlayers ap ON c.courtID = ap.courtID
    WHERE a.addressType = 'Court'
    GROUP BY c.courtID, c.name, a.street, a.city, a.state, a.zip, c.latitude, c.longitude, c.profilePicture
    ORDER BY playerCount DESC
";

$mapResult = mysqli_query($con, $mapCourtsQuery);
if (!$mapResult) {
    die("Error with SQL query: " . mysqli_error($con));
}

$courts = [];
while ($row = mysqli_fetch_assoc($mapResult)) {
    $row['needs_geocoding'] = (empty($row['latitude']) || empty($row['longitude']));
    $courts[] = $row;
}

// Fetch limited courts for the scroll wheel (with pagination)
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$courtsWindow = fetchCourts($con, $page, 10, $filters);

$defaultImage = 'Images/Courts/basketballBackground.jpg';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Court Search</title>
    <link rel="icon" type="image/x-icon" href="Images\Icons\hoopHubBallLogo.svg">
    <link rel="apple-touch-icon" href="Images\Icons\HoopHubBallIphoneIcon.png">
    <link href="styles.css" rel="stylesheet">

    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

    <style>
        /* desktop */
        #map {
            height: 650px;
            width: 90%;
            margin: 3% auto;
            border-radius: 10px;
            border: 2px solid #AA3509;
            position: relative;
        }

        .add-court-btn {
            position: absolute;
            bottom: 20px;
            left: 20px;
            background-color: #AA3509;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            z-index: 1000;
        }

        /* Mobile */
        @media (max-width: 768px) {
            #map {
                width: 100%;
                height: 525px;
                margin-bottom: 5px;
                border-radius: 0;
                border: none;
            }

            .add-court-btn {
                bottom: 10px;
                left: 10px;
                padding: 8px 14px;
                font-size: 14px;
            }
        }
    </style>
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

    <!-- Add Court Popup -->
    <div id="addCourtPopup" class="popup">
        <div class="popup-content-add-court">
            <span class="close">&times;</span>
            <h2 class="popup-header">Add a Basketball Court</h2>
            <form method="post" action="addCourt.php" class="add-court-content">
                <!-- Address Fields -->
                <div class="form-field">
                    <label for="street" class="popup-label-add-court">Street Address<span style="color:red">*</span></label>
                    <input type="text" id="street" name="street" required class="popup-input" pattern="[A-Za-z0-9\s\.\-#]+" title="Enter a valid street address.">
                </div>

                <div class="form-field">
                    <label for="city" class="popup-label-add-court">City<span style="color:red">*</span></label>
                    <input type="text" id="city" name="city" required class="popup-input" pattern="[A-Za-z\s]+" title="Enter only letters and spaces.">
                </div>

                <div class="form-field">
                    <label for="state" class="popup-label-add-court">State<span style="color:red">*</span></label>
                    <input type="text" id="state" name="state" required class="popup-input" pattern="[A-Za-z\s]+" title="Enter only letters and spaces.">
                </div>

                <div class="form-field">
                    <label for="zip" class="popup-label-add-court">ZIP Code<span style="color:red">*</span></label>
                    <input type="text" id="zip" name="zip" required class="popup-input" pattern="\d{5}(-\d{4})?" title="Enter a 5-digit ZIP or 5+4 digits (e.g., 12345 or 12345-6789).">
                </div>

                <div class="form-field">
                    <label for="courtName" class="popup-label-add-court">Court/Facility Name<span style="color:red">*</span></label>
                    <input type="text" id="courtName" name="courtName" required class="popup-input" pattern="[A-Za-z0-9\s\.\-&,]+" title="Enter a valid court name.">
                </div>

                <!-- Court Details -->
                <div class="form-field">
                    <label for="surfaceType" class="popup-label-add-court">Surface Type<span style="color:red">*</span></label>
                    <select id="surfaceType" name="surfaceType" required class="popup-input">
                        <option value="wooden">Wooden</option>
                        <option value="blacktop">Blacktop</option>
                        <option value="other">Other</option>
                    </select>
                </div>

                <div class="form-field">
                    <label for="indoorOutdoor" class="popup-label-add-court">Indoor/Outdoor<span style="color:red">*</span></label>
                    <select id="indoorOutdoor" name="indoorOutdoor" required class="popup-input">
                        <option value="indoor">Indoor</option>
                        <option value="outdoor">Outdoor</option>
                    </select>
                </div>

                <div class="form-field">
                    <label for="courtSize" class="popup-label-add-court">Court Size<span style="color:red">*</span></label>
                    <select id="courtSize" name="courtSize" required class="popup-input">
                        <option value="full">Full</option>
                        <option value="half">Half</option>
                        <option value="other">Other</option>
                    </select>
                </div>

                <div class="form-field">
                    <label for="lightingAvailable" class="popup-label-add-court">Lighting Available<span style="color:red">*</span></label>
                    <select id="lightingAvailable" name="lightingAvailable" required class="popup-input">
                        <option value="none">None</option>
                        <option value="some">Some</option>
                        <option value="full">Full</option>
                    </select>
                </div>

                <div class="form-field">
                    <label for="courtCondition" class="popup-label-add-court">Court Condition:</label>
                    <input type="text" id="courtCondition" name="courtCondition" class="popup-input" placeholder="e.g., Good, Fair, Poor">
                </div>

                <div class="form-field">
                    <label for="court-count" class="popup-label-add-court">Number of Courts<span style="color:red">*</span></label>
                    <input type="text" id="court-count" name="court-count" required class="popup-input" pattern="^\d+(\.5)?$" title="Please enter a whole number (e.g., 1) or a number ending with .5 (e.g., 1.5)." placeholder="e.g., 1, 1.5, 2">
                </div>

                <!-- Submit Button -->
                <div class="form-field">
                    <button type="submit" class="popup-button">Add Court</button>
                </div>
            </form>
        </div>
    </div>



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
                <button class="popup-button" id="signupButton">Sign Up</button>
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
                <button class="popup-button" id="loginButton">Login</button>
            </div>
        </div>
    </div>

    <!-- ///////////////////////////////////////////////////////////////////////////////////// -->




    <main class="main-content">


        <!-- Filter Bar (Full Width, Above the Grid) -->
        <!-- MOBILE + DESKTOP FRIENDLY FILTER WRAPPER -->
        <div class="mobile-filter-wrapper">
            <!-- Mobile toggle button (hidden on desktop) -->
            <button class="toggle-filter-btn" type="button" onclick="toggleFilterDropdown()">Search / Filter</button>

            <!-- Filter bar (visible always on desktop, toggled on mobile) -->
            <div class="filter-bar" id="filterBar">
                <form id="court-filter-form" method="GET" action="">
                    <label for="court-search-container">Search Courts:</label>
                    <div class="court-search-container">
                        <input type="text" autocomplete="off" id="searchInput" name="searchInput" placeholder="Court name ..." value="<?php echo isset($_GET['searchInput']) ? htmlspecialchars($_GET['searchInput']) : ''; ?>">
                    </div>

                    <label for="court-type">Filter by Court Type:</label>
                    <select id="court-type" name="court-type">
                        <option value="">All</option>
                        <option value="indoor" <?php echo (isset($_GET['court-type']) && $_GET['court-type'] == 'indoor') ? 'selected' : ''; ?>>Indoor</option>
                        <option value="outdoor" <?php echo (isset($_GET['court-type']) && $_GET['court-type'] == 'outdoor') ? 'selected' : ''; ?>>Outdoor</option>
                    </select>

                    <input type="text" id="location-search" name="location-search" placeholder="Enter Zip Code..." value="<?php echo isset($_GET['location-search']) ? htmlspecialchars($_GET['location-search']) : ''; ?>" />

                    <select id="radius" name="radius">
                        <option value="5" <?php echo (isset($_GET['radius']) && $_GET['radius'] == '5') ? 'selected' : ''; ?>>5 miles</option>
                        <option value="10" <?php echo (isset($_GET['radius']) && $_GET['radius'] == '10') ? 'selected' : ''; ?>>10 miles</option>
                        <option value="25" <?php echo (isset($_GET['radius']) && $_GET['radius'] == '25') ? 'selected' : ''; ?>>25 miles</option>
                    </select>

                    <button type="submit">Apply Filter</button>
                </form>
            </div>
        </div>


        <div class="grid-container-court-search">

            <!-- court map left 2fr -->
            <div class="court-search-left">
                <!-- Map Container -->
                <div id="map">
                    <button id="addCourtButton" class="add-court-btn">+ Add a Court</button>
                </div>
            </div>

            <!-- court window right 1fr -->
            <div class="court-search-right">
                <!-- court card Display -->
                <section class="court-window-display">
                    <?php
                    // Output the courts
                    foreach ($courtsWindow as $court):
                        $fullAddress = isset($court['full_address']) ? htmlspecialchars($court['full_address']) : 'Address not available';
                        $courtImage = isset($court['profilePicture']) ? htmlspecialchars($court['profilePicture']) : $defaultImage;
                        $courtID = isset($court['courtID']) ? $court['courtID'] : null;
                    ?>
                        <!-- Wrap the court card in an anchor tag -->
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
                    <?php endforeach; ?>
                    <!-- Load More Button -->
                    <?php if (count($courtsWindow) >= $limit): ?>
                        <button class="load-more" id="load-more-button" data-page="<?php echo $page + 1; ?>">Load More</button>
                    <?php endif; ?>
                </section>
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

    <!-- Leaflet JS (Must be after the map container) -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        document.addEventListener("DOMContentLoaded", function() {

            const popupOverlay = document.getElementById("popupOverlay");
            const loginPopup = document.getElementById("loginPopup");
            const signupPopup = document.getElementById("signupPopup");
            const addCourtPopup = document.getElementById("addCourtPopup");

            let currentFilteredCourts = [];
            let currentPage = 1;
            let isFiltered = false;


            // Track open popups
            let openPopups = [];

            // Track overlay click handler at a higher scope
            let overlayClickHandler = null;

            function toggleOverlay() {
                if (!popupOverlay) {
                    console.error("Overlay element not found!");
                    return;
                }

                // Show or hide the overlay based on the number of open popups
                popupOverlay.style.display = openPopups.length > 0 ? "block" : "none";
                document.body.classList.toggle("nav-open", openPopups.length > 0);

                // Remove previous listener if it exists
                if (overlayClickHandler) {
                    popupOverlay.removeEventListener('click', overlayClickHandler);
                }

                // Only add new listener if there are popups to close
                if (openPopups.length > 0) {
                    overlayClickHandler = function(event) {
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
                    };

                    popupOverlay.addEventListener('click', overlayClickHandler);
                }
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

                // Clean up map if this is the event details popup
                if (popupElement.id === 'eventDetailsPopup') {
                    const mapContainer = document.getElementById('eventDetailsMap');
                    if (mapContainer && mapContainer._map) {
                        mapContainer._map.remove();
                        mapContainer._map = null;
                    }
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

            // Handle form submissions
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


            document.getElementById("signupButton")?.addEventListener("click", function() {
                openPopup(signupPopup); // Does not require login
            });

            document.getElementById("loginButton")?.addEventListener("click", function() {
                openPopup(loginPopup); // Opens the login popup
            });

            document.getElementById("addCourtButton")?.addEventListener("click", function() {
                openPopupAuth(addCourtPopup); // Does not require login
            });

            // Add this right after your map initialization code
            console.log("Script loaded"); // Debugging - make sure script runs

            const loadMoreBtn = document.getElementById('load-more-button');

            if (loadMoreBtn) {
                console.log("Load more button found"); // Debugging

                loadMoreBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    console.log("Load more clicked"); // Debugging

                    const nextPage = this.getAttribute('data-page');
                    console.log("Attempting to load page:", nextPage); // Debugging

                    // Simple fetch without filters first
                    fetch(`loadMoreCourts.php?page=${nextPage}`)
                        .then(response => {
                            console.log("Response received"); // Debugging
                            if (!response.ok) {
                                throw new Error('Network response was not ok');
                            }
                            return response.text();
                        })
                        .then(data => {
                            console.log("Data received:", data); // Debugging

                            if (data.trim() === '') {
                                console.log("No more data"); // Debugging
                                this.textContent = 'No more courts';
                                this.disabled = true;
                                return;
                            }

                            // Create temporary container
                            const tempDiv = document.createElement('div');
                            tempDiv.innerHTML = data;

                            // Get the display container and load more button
                            const courtDisplay = document.querySelector('.court-window-display');
                            const loadMoreButton = document.getElementById('load-more-button');

                            // Append new courts before the load more button
                            tempDiv.querySelectorAll('.court-card-link').forEach(card => {
                                courtDisplay.insertBefore(card, loadMoreButton);
                            });

                            // Update page number
                            this.setAttribute('data-page', parseInt(nextPage) + 1);
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            alert('Error loading more courts. See console for details.');
                        });
                });
            } else {
                console.log("Load more button NOT found"); // Debugging
            }


            /*** Initialize Map ***/
            var map = L.map("map").setView([39.1658, -86.5260], 13);

            L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
            }).addTo(map);

            /*** Geocoding & Database Functions ***/
            function getCoordinates(address, callback) {
                if (!address) {
                    console.error("No address provided for geocoding");
                    callback(null, null);
                    return;
                }

                var url = `https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(address)}`;

                fetch(url)
                    .then(response => {
                        if (!response.ok) {
                            throw new Error(`Geocoding failed: ${response.status}`);
                        }
                        return response.json();
                    })
                    .then(data => {
                        if (data && data[0]) {
                            callback(parseFloat(data[0].lat), parseFloat(data[0].lon));
                        } else {
                            console.warn(`No results found for address: ${address}`);
                            // Fallback to Bloomington coordinates if geocoding fails
                            callback(39.1653, -86.5264);
                        }
                    })
                    .catch(error => {
                        console.error("Error fetching coordinates:", error);
                        // Fallback to Bloomington coordinates
                        callback(39.1653, -86.5264);
                    });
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
            var markers = []; // Store all markers

            function addMarker(lat, lon, court) {
                // Validate latitude and longitude
                if (lat === null || lon === null || isNaN(lat) || isNaN(lon)) {
                    console.error(`Invalid coordinates for court: ${court.name}`);
                    return;
                }

                var marker = L.marker([lat, lon], {
                        icon: customIcon
                    })
                    .addTo(map)
                    .bindPopup(
                        `<b>${court.name}</b><br>${court.full_address}<br>
                <a href="courtDetails.php?courtID=${court.courtID}">View Details</a>`, {
                            className: "custom-popup"
                        }
                    );
                markers.push({
                    marker,
                    court
                }); // Store marker with court data
            }

            // Initialize all markers at first
            courts.forEach(function(court) {
                if (court.needs_geocoding) {
                    getCoordinates(court.full_address, function(lat, lon) {
                        saveCoordinates(court.courtID, lat, lon);
                        addMarker(lat, lon, court);
                    });
                } else {
                    addMarker(court.latitude, court.longitude, court);
                }
            });

            function haversineDistance(lat1, lon1, lat2, lon2) {
                // Validate inputs
                if (isNaN(lat1) || isNaN(lon1) || isNaN(lat2) || isNaN(lon2)) {
                    return Infinity; // Return large distance for invalid coordinates
                }

                const toRadians = (degrees) => degrees * (Math.PI / 180);
                const R = 3959; // Earth's radius in miles

                const dLat = toRadians(lat2 - lat1);
                const dLon = toRadians(lon2 - lon1);

                const a =
                    Math.sin(dLat / 2) * Math.sin(dLat / 2) +
                    Math.cos(toRadians(lat1)) * Math.cos(toRadians(lat2)) *
                    Math.sin(dLon / 2) * Math.sin(dLon / 2);

                const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
                return R * c; // Distance in miles
            }

            function filterCourtsByRadius(courts, centerLat, centerLon, radius) {
                return courts.filter(court => {
                    const courtLat = parseFloat(court.latitude);
                    const courtLon = parseFloat(court.longitude);

                    // Check for invalid latitude or longitude
                    if (isNaN(courtLat)) {
                        console.error(`Invalid latitude for court: ${court.name}`);
                        return false;
                    }
                    if (isNaN(courtLon)) {
                        console.error(`Invalid longitude for court: ${court.name}`);
                        return false;
                    }

                    // Calculate distance using the Haversine formula
                    const distance = haversineDistance(centerLat, centerLon, courtLat, courtLon);

                    // Return true if the court is within the specified radius
                    return distance <= radius;
                });
            }


            // Improved getCoordinatesFromZip function
            function getCoordinatesFromZip(zipCode, callback) {
                if (!zipCode || !/^\d{5}(-\d{4})?$/.test(zipCode)) {
                    console.error("Invalid zip code format");
                    callback(null, null);
                    return;
                }

                const url = `https://nominatim.openstreetmap.org/search?format=json&postalcode=${zipCode}&country=US`;

                fetch(url)
                    .then(response => {
                        if (!response.ok) {
                            throw new Error(`Geocoding failed: ${response.status}`);
                        }
                        return response.json();
                    })
                    .then(data => {
                        if (data && data[0]) {
                            callback(parseFloat(data[0].lat), parseFloat(data[0].lon));
                        } else {
                            console.warn(`No results found for zip code: ${zipCode}`);
                            // Fallback to Bloomington coordinates
                            callback(39.1653, -86.5264);
                        }
                    })
                    .catch(error => {
                        console.error("Error fetching zip coordinates:", error);
                        // Fallback to Bloomington coordinates
                        callback(39.1653, -86.5264);
                    });
            }

            function updateCourts(searchText, zipCode, radius, courtType, page = 1, isLoadMore = false) {
                console.log("Updating courts with:", {
                    searchText,
                    zipCode,
                    radius,
                    courtType,
                    page,
                    isLoadMore
                });

                // Clear existing markers only if not loading more
                if (!isLoadMore) {
                    markers.forEach(({
                        marker
                    }) => map.removeLayer(marker));
                    markers = [];
                }

                // Show loading indicator (only for initial load)
                let loadingControl;
                if (!isLoadMore) {
                    loadingControl = L.control({
                        position: 'topright'
                    });
                    loadingControl.onAdd = function() {
                        this._div = L.DomUtil.create('div', 'loading-control');
                        this._div.innerHTML = '<div class="loading-spinner">Loading courts...</div>';
                        return this._div;
                    };
                    loadingControl.addTo(map);
                }

                // Build query parameters
                const params = new URLSearchParams();
                params.append('searchInput', searchText);
                if (courtType) params.append('court-type', courtType);
                if (zipCode) params.append('location-search', zipCode);
                params.append('page', page); // Always include page parameter

                fetch(`filterCourts.php?${params.toString()}`)
                    .then(response => {
                        if (!response.ok) throw new Error(`Server returned ${response.status}`);
                        return response.json();
                    })
                    .then(data => {
                        if (!data.success) throw new Error(data.error || 'Unknown server error');

                        // Handle zip code radius filtering
                        if (zipCode && radius) {
                            getCoordinatesFromZip(zipCode, (centerLat, centerLon) => {
                                // Fallback to default coordinates if needed
                                if (!centerLat || !centerLon) {
                                    centerLat = 39.1653;
                                    centerLon = -86.5264;
                                }

                                // Apply radius filter using Haversine formula
                                const filteredCourts = filterCourtsByRadius(data.data, centerLat, centerLon, radius);

                                // Update UI
                                if (!isLoadMore) {
                                    addCourtsToMap(filteredCourts);
                                    centerMapOnCourts(filteredCourts);
                                }
                                updateScrollWheel(filteredCourts, page, true, isLoadMore);

                                if (loadingControl) loadingControl.remove();
                            });
                        } else {
                            // No zip/radius filtering
                            if (!isLoadMore) {
                                addCourtsToMap(data.data);
                                centerMapOnCourts(data.data);
                            }
                            updateScrollWheel(data.data, page, true, isLoadMore);
                            if (loadingControl) loadingControl.remove();
                        }
                    })
                    .catch(error => {
                        console.error("Court loading failed:", error);
                        if (loadingControl) loadingControl.remove();

                        // Show error to user but don't block UI
                        const errorDisplay = document.createElement('div');
                        errorDisplay.className = 'error-message';
                        errorDisplay.textContent = `Error loading courts: ${error.message}`;
                        document.querySelector('.court-window-display').prepend(errorDisplay);
                        setTimeout(() => errorDisplay.remove(), 5000);
                    });
            }
            // YOUR ORIGINAL HAVERSINE FUNCTION (keep this exactly as you had it)
            function filterCourtsByRadius(courts, centerLat, centerLon, radiusMiles) {
                return courts.filter(court => {
                    const courtLat = parseFloat(court.latitude);
                    const courtLon = parseFloat(court.longitude);

                    if (isNaN(courtLat) || isNaN(courtLon)) return false;

                    const distance = haversineDistance(centerLat, centerLon, courtLat, courtLon);
                    return distance <= radiusMiles;
                });
            }

            // YOUR ORIGINAL HAVERSINE DISTANCE CALCULATION (keep this exactly as you had it)
            function haversineDistance(lat1, lon1, lat2, lon2) {
                const toRadians = degrees => degrees * (Math.PI / 180);
                const R = 3959; // Earth radius in miles

                const dLat = toRadians(lat2 - lat1);
                const dLon = toRadians(lon2 - lon1);

                const a =
                    Math.sin(dLat / 2) * Math.sin(dLat / 2) +
                    Math.cos(toRadians(lat1)) * Math.cos(toRadians(lat2)) *
                    Math.sin(dLon / 2) * Math.sin(dLon / 2);

                const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
                return R * c;
            }
            // Helper function to add courts to the map
            function addCourtsToMap(courts) {
                const markerLayer = L.layerGroup();
                const markerBounds = L.latLngBounds([]);

                courts.forEach(court => {
                    if (court.needs_geocoding) {
                        getCoordinates(court.full_address, (lat, lon) => {
                            saveCoordinates(court.courtID, lat, lon);
                            const marker = addMarker(lat, lon, court);
                            markerLayer.addLayer(marker);
                            markerBounds.extend([lat, lon]);

                            // If this is the last court needing geocoding
                            if (markerLayer.getLayers().length === courts.length) {
                                map.addLayer(markerLayer);
                            }
                        });
                    } else {
                        const marker = addMarker(court.latitude, court.longitude, court);
                        markerLayer.addLayer(marker);
                        markerBounds.extend([court.latitude, court.longitude]);
                    }
                });

                // Add layer immediately if no geocoding needed
                if (markerLayer.getLayers().length > 0) {
                    map.addLayer(markerLayer);
                }

                return markerBounds;
            }

            // Improved centerMapOnCourts function
            function centerMapOnCourts(courts) {
                if (!courts || courts.length === 0) {
                    // Default to Bloomington if no courts
                    map.setView([39.1653, -86.5264], 13);
                    return;
                }

                // Create proper Leaflet bounds object
                const bounds = new L.LatLngBounds();

                // Track how many courts we've added to bounds
                let validCourts = 0;

                courts.forEach(court => {
                    // Use existing coordinates if available
                    if (court.latitude && court.longitude) {
                        bounds.extend([court.latitude, court.longitude]);
                        validCourts++;
                    }
                    // Note: Courts needing geocoding will be added later
                });

                // Only fit bounds if we have valid coordinates
                if (validCourts > 0) {
                    try {
                        map.fitBounds(bounds, {
                            padding: [50, 50],
                            maxZoom: 15
                        });
                    } catch (e) {
                        console.error("Error fitting bounds:", e);
                        // Fallback view if bounds are invalid
                        map.setView([39.1653, -86.5264], 13);
                    }
                } else {
                    // Fallback view if no valid coordinates
                    map.setView([39.1653, -86.5264], 13);
                }
            }

            // Original addMarker function (should remain unchanged)
            function addMarker(lat, lon, court) {
                if (lat === null || lon === null || isNaN(lat) || isNaN(lon)) {
                    console.error(`Invalid coordinates for court: ${court.name}`);
                    return null;
                }

                const marker = L.marker([lat, lon], {
                        icon: customIcon
                    }).addTo(map)
                    .bindPopup(
                        `<b>${court.name}</b><br>${court.full_address}<br>
         <a href="courtDetails.php?courtID=${court.courtID}">View Details</a>`, {
                            className: "custom-popup"
                        }
                    );

                markers.push({
                    marker,
                    court
                });
                return marker;
            }
            // Modify your addMarker function to return the marker
            function addMarker(lat, lon, court) {
                // Validate latitude and longitude
                if (lat === null || lon === null || isNaN(lat) || isNaN(lon)) {
                    console.error(`Invalid coordinates for court: ${court.name}`);
                    return null;
                }

                var marker = L.marker([lat, lon], {
                        icon: customIcon
                    })
                    .addTo(map)
                    .bindPopup(
                        `<b>${court.name}</b><br>${court.full_address}<br>
            <a href="courtDetails.php?courtID=${court.courtID}">View Details</a>`, {
                            className: "custom-popup"
                        }
                    );

                markers.push({
                    marker,
                    court
                });

                return marker;
            }

            /*** Update Scroll Wheel Section ***/
            function updateScrollWheel(allCourts, currentPage, isFiltered = false, isLoadMore = false) {
                const scrollWheelSection = document.querySelector(".court-window-display");
                const defaultImage = 'Images/Courts/basketballBackground.jpg';

                // Clear existing cards only if not loading more
                if (!isLoadMore) {
                    scrollWheelSection.innerHTML = "";
                }

                // Calculate which courts to show (10 per page)
                const courtsPerPage = 10;
                const startIdx = 0;
                const endIdx = currentPage * courtsPerPage;
                const courtsToShow = allCourts.slice(startIdx, endIdx);

                // Create court cards (only new ones if loading more)
                if (!isLoadMore || currentPage === 1) {
                    courtsToShow.forEach(court => {
                        const fullAddress = court.full_address || 'Address not available';
                        const courtImage = court.profilePicture || defaultImage;
                        const courtID = court.courtID;

                        // Create court card link
                        const courtCardLink = document.createElement("a");
                        courtCardLink.href = `courtDetails.php?courtID=${courtID}`;
                        courtCardLink.className = "court-card-link";

                        // Create court card
                        const courtCard = document.createElement("div");
                        courtCard.className = "court-card";
                        courtCard.innerHTML = `
                <img src="${courtImage}" alt="Court Image" class="court-card-image">
                <div class="court-banner">
                    <h2>${court.name}</h2>
                    <p>${fullAddress}</p>
                    <p><strong>Players:</strong> ${court.playerCount}</p>
                </div>
            `;

                        courtCardLink.appendChild(courtCard);
                        scrollWheelSection.appendChild(courtCardLink);
                    });
                }

                // load more button
                document.getElementById('load-more-button')?.addEventListener('click', function(e) {
                    e.preventDefault();
                    const nextPage = parseInt(this.getAttribute('data-page'));

                    // Get all current filter values
                    const searchText = document.getElementById('searchInput').value.trim();
                    const courtType = document.getElementById('court-type').value;
                    const locationSearch = document.getElementById('location-search').value.trim();
                    const radius = document.getElementById('radius').value;

                    // Build query parameters
                    const params = new URLSearchParams();
                    params.append('page', nextPage);
                    if (searchText) params.append('searchInput', searchText);
                    if (courtType) params.append('court-type', courtType);
                    if (locationSearch) params.append('location-search', locationSearch);
                    if (radius) params.append('radius', radius);

                    fetch(`loadMoreCourts.php?${params.toString()}`)
                        .then(response => {
                            if (!response.ok) throw new Error('Network response was not ok');
                            return response.text();
                        })
                        .then(data => {
                            if (data.trim() === '') {
                                this.textContent = 'No more courts';
                                this.disabled = true;
                                return;
                            }

                            // Insert new courts before the load more button
                            const tempDiv = document.createElement('div');
                            tempDiv.innerHTML = data;

                            const courtDisplay = document.querySelector('.court-window-display');
                            const loadMoreButton = document.getElementById('load-more-button');

                            // Append all new court cards
                            tempDiv.querySelectorAll('.court-card-link').forEach(card => {
                                courtDisplay.insertBefore(card, loadMoreButton);
                            });

                            // Update page number
                            this.setAttribute('data-page', nextPage + 1);
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            alert('Error loading more courts. See console for details.');
                        });
                });
            }

            /*** Handle Search ***/
            document.getElementById('court-filter-form').addEventListener('submit', function(event) {
                event.preventDefault();

                const searchText = document.getElementById('searchInput').value.trim();
                const courtType = document.getElementById('court-type').value;
                const locationSearch = document.getElementById('location-search').value.trim();
                const radius = document.getElementById('radius').value;

                updateCourts(searchText, locationSearch, radius, courtType);
            });

            /*** Focus Map on Zip Code ***/
            function focusMapOnZip(zipCode) {
                getCoordinatesFromZip(zipCode, (lat, lon) => {
                    if (lat && lon) {
                        map.setView([lat, lon], 13);
                    } else {
                        console.error('Invalid zip code or no results found.');
                    }
                });
            }

            document.getElementById("searchInput").addEventListener("keyup", function(event) {
                console.log("Key pressed:", event.key); // Debugging
                if (event.key === "Enter") {
                    event.preventDefault(); // Prevent form submission
                    const searchText = event.target.value.trim();
                    if (searchText === "") {
                        // Reset to show all courts
                        updateCourts("");
                    } else {
                        updateCourts(searchText);
                    }
                }
            });

            // Improved close button handling using event delegation
            document.addEventListener('click', function(event) {
                // Check if the clicked element is a close button (works for dynamically added elements too)
                if (event.target.classList.contains('close')) {
                    // Find the closest popup parent
                    const popup = event.target.closest('.popup');
                    if (popup) {
                        closePopup(popup);
                    }
                }
            });

            // Initialize all markers at first
            courts.forEach(function(court) {
                if (court.needs_geocoding) {
                    getCoordinates(court.full_address, function(lat, lon) {
                        saveCoordinates(court.courtID, lat, lon);
                        addMarker(lat, lon, court);
                    });
                } else {
                    addMarker(court.latitude, court.longitude, court);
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

        // Filter Dropdown Toggle for Mobile
        function toggleFilterDropdown() {
            const filterBar = document.getElementById("filterBar");
            filterBar.classList.toggle("show");
        }
    </script>

</body>

</html>