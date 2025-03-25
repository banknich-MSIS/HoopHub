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
    if (empty($row['latitude']) || empty($row['longitude'])) {
        $row['needs_geocoding'] = true;
    } else {
        $row['needs_geocoding'] = false;
    }
    $courts[] = $row;
}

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

    <!-- Add Court Popup -->
    <div id="addCourtPopup" class="popup-add-court">
        <div class="popup-content-add-court">
            <span class="close" onclick="closeAddCourtPopup();">&times;</span>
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
                    <label for="courtType" class="popup-label-add-court">Indoor/Outdoor<span style="color:red">*</span></label>
                    <select id="courtType" name="courtType" required class="popup-input">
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
                <button onclick="openSignupPopup();" class="popup-button">Sign Up</button>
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




    <main class="main-content">


        <!-- Filter Bar (Full Width, Above the Grid) -->
        <section class="filter-bar">
            <form id="court-filter-form" method="GET" action="">
                <label for="court-search-container">Search Courts:</label>
                <div class="court-search-container">
                    <input type="text" autocomplete="off" id="searchInput" name="searchInput" placeholder="Court name ..." value="<?php echo isset($_GET['searchInput']) ? htmlspecialchars($_GET['searchInput']) : ''; ?>">
                </div>
                <label for="court-type">Filter by Court Type:</label>
                <select id="court-type" name="courtType">
                    <option value="">All</option>
                    <option value="indoor" <?php echo (isset($_GET['courtType']) && $_GET['courtType'] == 'indoor') ? 'selected' : ''; ?>>Indoor</option>
                    <option value="outdoor" <?php echo (isset($_GET['courtType']) && $_GET['courtType'] == 'outdoor') ? 'selected' : ''; ?>>Outdoor</option>
                </select>
                <input type="text" id="location-search" name="location-search" placeholder="Enter Zip Code..." value="<?php echo isset($_GET['location-search']) ? htmlspecialchars($_GET['location-search']) : ''; ?>" />
                <select id="radius" name="radius">
                    <option value="5" <?php echo (isset($_GET['radius']) && $_GET['radius'] == '5') ? 'selected' : ''; ?>>5 miles</option>
                    <option value="10" <?php echo (isset($_GET['radius']) && $_GET['radius'] == '10') ? 'selected' : ''; ?>>10 miles</option>
                    <option value="25" <?php echo (isset($_GET['radius']) && $_GET['radius'] == '25') ? 'selected' : ''; ?>>25 miles</option>
                </select>
                <button type="submit">Apply Filter</button>
            </form>
        </section>

        <div class="grid-container-court-search">

            <!-- court map left 2fr -->
            <div class="court-search-left">
                <!-- Map Container -->
                <div id="map">
                    <button class="add-court-btn" onclick="openAddCourtPopup();">+ Add a Court</button>
                </div>
            </div>

            <!-- court window right 1fr -->
            <div class="court-search-right">
                <!-- court card Display -->
                <section class="court-window-display" id="courtWindowDisplay">
                    <!-- This will be populated by JavaScript -->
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

    <div class="overlay" id="popup-overlay"></div>

    <!-- Leaflet JS (Must be after the map container) -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        /* ////////////////////////////// OVERLAY CODE, LOGIN AND SIGN UP POPUP CODE ///////////////////////////////// */
        // Function to show the overlay
        function overlayLoginSignupVisible() {
            const popupOverlay = document.getElementById("popup-overlay");
            const body = document.body;
            popupOverlay.style.display = "block";
            body.classList.add("nav-open");
        }

        // Function to hide the overlay
        function overlayLoginSignupHidden() {
            const popupOverlay = document.getElementById("popup-overlay");
            const body = document.body;
            popupOverlay.style.display = "none";
            body.classList.remove("nav-open");
        }

        // Function to open the login popup
        function openLoginPopup() {
            document.getElementById("loginPopup").style.display = "block";
            document.getElementById("signupPopup").style.display = "none";
            overlayLoginSignupVisible();
        }

        // Function to close the login popup
        function closeLoginPopup() {
            document.getElementById("loginPopup").style.display = "none";
            overlayLoginSignupHidden();
        }

        // Function to open the signup popup
        function openSignupPopup() {
            document.getElementById("signupPopup").style.display = "block";
            document.getElementById("loginPopup").style.display = "none";
            overlayLoginSignupVisible();
        }

        // Function to close the signup popup
        function closeSignupPopup() {
            document.getElementById("signupPopup").style.display = "none";
            overlayLoginSignupHidden();
        }

        // Close popups when clicking outside
        document.addEventListener("DOMContentLoaded", function() {
            const popupOverlay = document.getElementById("popup-overlay");
            const loginPopup = document.getElementById("loginPopup");
            const signupPopup = document.getElementById("signupPopup");
            const addCourtPopup = document.getElementById("addCourtPopup");

            popupOverlay.addEventListener("click", function(event) {
                if (!loginPopup.contains(event.target) && !signupPopup.contains(event.target) && !addCourtPopup.contains(event.target)) {
                    closeLoginPopup();
                    closeSignupPopup();
                    closeAddCourtPopup();
                }
            });

            // Sign up button in login popup
            document.querySelector("#loginPopup .signup-prompt button").addEventListener("click", function() {
                openSignupPopup();
            });
        });

        /* ////////////////////////////// PROCESSING CODE FOR FORMS ///////////////////////////////// */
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
            const isLoggedIn = <?php echo isset($_SESSION['user']) ? 'true' : 'false'; ?>;

            if (isLoggedIn) {
                callback();
            } else {
                openLoginPopup();
            }
        }

        // Function to open the Add Court Popup
        function openAddCourtPopup() {
            requireLogin(function() {
                overlayLoginSignupVisible();
                document.getElementById("addCourtPopup").style.display = "flex";
            });
        }

        // Function to close the Add Court Popup
        function closeAddCourtPopup() {
            overlayLoginSignupHidden();
            document.getElementById("addCourtPopup").style.display = "none";
        }

        /* ////////////////////////////// COURT SEARCH FUNCTIONALITY ///////////////////////////////// */
        let map;
        let courtMarkers = [];

        // Initialize map with all courts
        function initMap() {
            map = L.map("map").setView([39.1658, -86.5260], 13);
            L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
            }).addTo(map);

            // Add initial court markers
            updateMapMarkers(<?php echo json_encode($courts); ?>);
        }

        // Update map markers
        function updateMapMarkers(courts) {
            // Clear existing markers
            courtMarkers.forEach(marker => map.removeLayer(marker));
            courtMarkers = [];

            // Custom icon
            const customIcon = L.icon({
                iconUrl: "Images/Icons/basketballPingIcon.svg",
                iconSize: [32, 32],
                iconAnchor: [16, 32],
                popupAnchor: [0, -32]
            });

            // Add markers for all received courts
            courts.forEach(court => {
                if (court.latitude && court.longitude) {
                    const marker = L.marker([court.latitude, court.longitude], {
                        icon: customIcon
                    }).addTo(map).bindPopup(
                        `<b>${court.name}</b><br>${court.full_address}<br>
                <a href="courtDetails.php?courtID=${court.courtID}">View Details</a>`
                    );
                    courtMarkers.push(marker);
                }
            });

            // Fit bounds if we have markers
            if (courtMarkers.length > 0) {
                const markerGroup = new L.featureGroup(courtMarkers);
                map.fitBounds(markerGroup.getBounds());
            } else {
                // Default to Bloomington if no courts
                map.setView([39.1658, -86.5260], 13);
            }
        }

        // Helper function to add markers
        function addMarkers(courts, icon) {
            courts.forEach(court => {
                if (court.latitude && court.longitude) {
                    const marker = L.marker([court.latitude, court.longitude], {
                        icon: icon
                    }).addTo(map).bindPopup(
                        `<b>${court.name}</b><br>${court.full_address}<br>
                 <a href="courtDetails.php?courtID=${court.courtID}">View Details</a>`
                    );
                    courtMarkers.push(marker);
                }
            });

            // Fit bounds if we have markers
            if (courtMarkers.length > 0) {
                const markerGroup = new L.featureGroup(courtMarkers);
                map.fitBounds(markerGroup.getBounds());
            }
        }

        // Helper to determine zoom level based on radius
        function getZoomLevel(radius) {
            if (radius <= 5) return 13;
            if (radius <= 10) return 12;
            if (radius <= 25) return 11;
            return 10;
        }

        // Helper function to geocode zip code
        function geocodeZipCode(zip) {
            return fetch(`https://nominatim.openstreetmap.org/search?format=json&postalcode=${zip}&country=US&limit=1`)
                .then(response => response.json())
                .then(data => {
                    if (data && data.length > 0) {
                        return {
                            lat: parseFloat(data[0].lat),
                            lon: parseFloat(data[0].lon)
                        };
                    }
                    return null;
                })
                .catch(() => null);
        }
        // Load courts from API
        async function loadCourts(page = 1, filters = {}) {
            const params = new URLSearchParams({
                page,
                limit: 10,
                ...filters
            });

            try {
                const response = await fetch(`filterCourts.php?${params}`);
                if (!response.ok) throw new Error('Network response was not ok');
                const data = await response.json();

                if (data.error) {
                    console.error('API Error:', data.error);
                    return [];
                }
                return data;
            } catch (error) {
                console.error('Error loading courts:', error);
                return [];
            }
        }

        // Create a court card element
        function createCourtCard(court) {
            const fullAddress = court.full_address || 'Address not available';
            const courtImage = court.profilePicture || 'Images/Courts/basketballBackground.jpg';
            const courtID = court.courtID;

            const courtLink = document.createElement("a");
            courtLink.href = `courtDetails.php?courtID=${courtID}`;
            courtLink.className = "court-card-link";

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

            courtLink.appendChild(courtCard);
            return courtLink;
        }

        // Update the scroll wheel with courts
        function updateScrollWheel(courts) {
            const container = document.querySelector(".court-window-display");
            container.innerHTML = '';

            if (courts.length === 0) {
                container.innerHTML = '<p class="no-results">No courts found matching your criteria</p>';
                return;
            }

            courts.forEach(court => {
                container.appendChild(createCourtCard(court));
            });

            if (courts.length >= 10) {
                const loadMoreBtn = document.createElement('button');
                loadMoreBtn.className = 'load-more';
                loadMoreBtn.id = 'load-more-button';
                loadMoreBtn.textContent = 'Load More';
                loadMoreBtn.setAttribute('data-page', 2);
                container.appendChild(loadMoreBtn);
            }
        }

        // Initialize the page
        document.addEventListener("DOMContentLoaded", async function() {
            initMap();

            // Load initial courts
            const initialCourts = await loadCourts(1, getCurrentFilters());
            updateScrollWheel(initialCourts);
        });

        // Load and display courts based on current filters
        async function loadAndDisplayCourts() {
            const courts = await loadCourts(1, getCurrentFilters());
            updateMapMarkers(courts);
            updateScrollWheel(courts);
        }

        // Update map markers (just displays what it receives)
        function updateMapMarkers(courts) {
            // Clear existing markers
            courtMarkers.forEach(marker => map.removeLayer(marker));
            courtMarkers = [];

            // Custom icon
            const customIcon = L.icon({
                iconUrl: "Images/Icons/basketballPingIcon.svg",
                iconSize: [32, 32],
                iconAnchor: [16, 32],
                popupAnchor: [0, -32]
            });

            // Add markers
            courts.forEach(court => {
                if (court.latitude && court.longitude) {
                    const marker = L.marker([court.latitude, court.longitude], {
                        icon: customIcon
                    }).addTo(map).bindPopup(
                        `<b>${court.name}</b><br>${court.full_address}<br>
                <a href="courtDetails.php?courtID=${court.courtID}">View Details</a>`
                    );
                    courtMarkers.push(marker);
                }
            });

            // Auto-zoom if we have markers
            if (courtMarkers.length > 0) {
                const markerGroup = new L.featureGroup(courtMarkers);
                map.fitBounds(markerGroup.getBounds());
            }
        }

        // Filter submission handler
        document.getElementById('court-filter-form').addEventListener('submit', async function(e) {
            e.preventDefault();
            await loadAndDisplayCourts();

            // Center on zip if provided
            const filters = getCurrentFilters();
            if (filters['location-search'] && filters.radius > 0) {
                geocodeZipCode(filters['location-search']).then(coords => {
                    if (coords) {
                        map.setView([coords.lat, coords.lon], getZoomLevel(filters.radius));
                    }
                });
            }
        });

        // Update getCurrentFilters() to clean inputs
        function getCurrentFilters() {
            let zipInput = document.getElementById('location-search').value.trim();
            zipInput = zipInput.replace(/\D/g, '').substring(0, 5);

            return {
                searchInput: document.getElementById('searchInput').value.trim(),
                'court-type': document.getElementById('court-type').value,
                'location-search': zipInput,
                radius: zipInput ? document.getElementById('radius').value : 0
            };
        }

        function getZoomLevel(radius) {
            if (radius <= 5) return 13;
            if (radius <= 10) return 12;
            if (radius <= 25) return 11;
            return 10;
        }

        function geocodeZipCode(zip) {
            return fetch(`https://nominatim.openstreetmap.org/search?format=json&postalcode=${zip}&country=US&limit=1`)
                .then(response => response.json())
                .then(data => {
                    if (data && data.length > 0) {
                        return {
                            lat: parseFloat(data[0].lat),
                            lon: parseFloat(data[0].lon)
                        };
                    }
                    return null;
                })
                .catch(() => null);
        }

        // Handle load more button
        document.addEventListener('click', function(e) {
            if (e.target && e.target.id === 'load-more-button') {
                const btn = e.target;
                const page = parseInt(btn.getAttribute('data-page'));

                loadCourts(page, getCurrentFilters()).then(courts => {
                    courts.forEach(court => {
                        document.querySelector('.court-window-display')
                            .insertBefore(createCourtCard(court), btn);
                    });

                    if (courts.length >= 10) {
                        btn.setAttribute('data-page', page + 1);
                    } else {
                        btn.remove();
                    }
                });
            }
        });


        /* ////////////////////////////// NAVIGATION MENU ///////////////////////////////// */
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

        // Event listeners for navigation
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
    </script>
</body>

</html>