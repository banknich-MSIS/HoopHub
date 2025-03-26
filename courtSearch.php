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
    // If lat/lng is missing, queue for geocoding
    if (empty($row['latitude']) || empty($row['longitude'])) {
        $row['needs_geocoding'] = true;
    } else {
        $row['needs_geocoding'] = false;
    }
    $courts[] = $row; // For the map
}

// Fetch ALL courts for the scroll wheel (no pagination)
$searchTerm = isset($_GET['searchInput']) ? $_GET['searchInput'] : '';
$courtType = isset($_GET['indoorOutdoor']) ? $_GET['indoorOutdoor'] : '';
$locationSearch = isset($_GET['location-search']) ? $_GET['location-search'] : '';
$radius = isset($_GET['radius']) ? $_GET['radius'] : '';

$scrollCourtsQuery = "
    SELECT c.courtID, c.name, CONCAT(a.street, ', ', a.city, ', ', a.state, ' ', a.zip) AS full_address, 
           c.latitude, c.longitude, c.profilePicture, COUNT(ap.userID) AS playerCount
    FROM Court c
    JOIN Address a ON c.addressID = a.addressID
    LEFT JOIN ActivePlayers ap ON c.courtID = ap.courtID
    WHERE a.addressType = 'Court'
";

// Apply filters
if (!empty($searchTerm)) {
    $scrollCourtsQuery .= " AND (c.name LIKE '%$searchTerm%' OR a.city LIKE '%$searchTerm%' OR a.state LIKE '%$searchTerm%')";
}

if (!empty($courtType)) {
    $scrollCourtsQuery .= " AND c.courtType = '$courtType'";
}

if (!empty($locationSearch)) {
    $scrollCourtsQuery .= " AND a.zip = '$locationSearch'";
}

// Finalize query
$scrollCourtsQuery .= "
    GROUP BY c.courtID, c.name, a.street, a.city, a.state, a.zip, c.latitude, c.longitude, c.profilePicture
    ORDER BY playerCount DESC
";

$scrollResult = mysqli_query($con, $scrollCourtsQuery);
if (!$scrollResult) {
    die("Error with SQL query: " . mysqli_error($con));
}

$allCourts = [];
while ($row = mysqli_fetch_assoc($scrollResult)) {
    $allCourts[] = $row;
}

// Return JSON response
header('Content-Type: application/json');
echo json_encode([
    'success' => true,
    'data' => $allCourts,
    'total' => count($allCourts),
    'mapCourts' => $courts // Still include map-specific data
]);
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
        // ======================
        //  GLOBAL STATE
        // ======================
        let currentPage = 1;
        const courtsPerPage = 10;
        let allCourts = [];
        let filteredCourts = [];
        let map;
        let markers = [];
        const defaultImage = 'Images/Courts/basketballBackground.jpg';

        // ======================
        //  INITIALIZATION
        // ======================
        document.addEventListener("DOMContentLoaded", function() {
            initializeMap();
            setupEventListeners();
            setupLoginSignup();
            loadInitialCourts();
        });

        function initializeMap() {
            map = L.map("map").setView([39.1658, -86.5260], 13);
            L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
            }).addTo(map);
        }

        function setupEventListeners() {
            // Court filtering
            document.getElementById('court-filter-form').addEventListener('submit', function(e) {
                e.preventDefault();
                applyFilters();
            });

            document.getElementById("searchInput").addEventListener("keyup", function(e) {
                if (e.key === "Enter") applyFilters();
            });

            // Navigation menu
            const hamburger = document.querySelector(".hamburger");
            hamburger.addEventListener("click", toggleNav);

            document.getElementById("overlay").addEventListener("click", closeNav);

            window.addEventListener("resize", setOverlayPosition);
        }

        function setupLoginSignup() {
            // Login form
            document.getElementById("loginForm").addEventListener("submit", function(e) {
                e.preventDefault();
                handleLogin();
            });

            // Signup form
            document.getElementById("signupForm").addEventListener("submit", function(e) {
                e.preventDefault();
                handleSignup();
            });

            // Popup close buttons
            document.querySelectorAll(".popup .close").forEach(btn => {
                btn.addEventListener("click", function() {
                    document.querySelector(this.dataset.target).style.display = "none";
                    overlayLoginSignupHidden();
                });
            });
        }

        function loadInitialCourts() {
            updateCourts("", "", "", "");
        }

        // ======================
        //  CORE COURT FUNCTIONS
        // ======================
        function updateCourts(searchText, zipCode, radius, courtType) {
            currentPage = 1;
            showLoading();

            const params = new URLSearchParams();
            params.append('searchInput', searchText);
            if (courtType) params.append('court-type', courtType);
            if (zipCode) params.append('location-search', zipCode);
            if (radius) params.append('radius', radius);

            fetch(`filterCourts.php?${params.toString()}`)
                .then(response => response.json())
                .then(data => {
                    allCourts = data.data;
                    filteredCourts = data.data;

                    if (zipCode && radius) {
                        getCoordinatesFromZip(zipCode, (lat, lon) => {
                            filteredCourts = filterCourtsByRadius(allCourts, lat, lon, radius);
                            updateDisplay();
                        });
                    } else {
                        updateDisplay();
                    }
                })
                .catch(error => {
                    console.error("Error:", error);
                    showError("Failed to load courts");
                })
                .finally(() => hideLoading());
        }

        function updateDisplay() {
            updateMapMarkers();
            updateCourtList();
            updatePagination();
        }

        function updateMapMarkers() {
            // Clear existing markers
            markers.forEach(marker => map.removeLayer(marker));
            markers = [];

            // Add new markers
            filteredCourts.forEach(court => {
                if (court.needs_geocoding) {
                    geocodeAddress(court.full_address, (lat, lon) => {
                        saveCoordinates(court.courtID, lat, lon);
                        addMapMarker(lat, lon, court);
                    });
                } else if (court.latitude && court.longitude) {
                    addMapMarker(court.latitude, court.longitude, court);
                }
            });

            // Center map if we have valid coordinates
            const validCourts = filteredCourts.filter(c => c.latitude && c.longitude);
            if (validCourts.length > 0) {
                const bounds = new L.LatLngBounds(validCourts.map(c => [c.latitude, c.longitude]));
                map.fitBounds(bounds, {
                    padding: [50, 50],
                    maxZoom: 15
                });
            }
        }

        function updateCourtList() {
            const container = document.querySelector(".court-window-display");
            container.innerHTML = "";

            const startIdx = (currentPage - 1) * courtsPerPage;
            const courtsToShow = filteredCourts.slice(startIdx, startIdx + courtsPerPage);

            courtsToShow.forEach(court => {
                container.appendChild(createCourtCard(court));
            });
        }

        function updatePagination() {
            const totalPages = Math.ceil(filteredCourts.length / courtsPerPage);
            const container = document.querySelector(".pagination-container") || createPaginationContainer();

            container.innerHTML = "";

            // Previous Button
            const prevBtn = createPaginationButton("←", currentPage === 1, () => {
                if (currentPage > 1) navigateToPage(currentPage - 1);
            });
            container.appendChild(prevBtn);

            // Page Numbers
            for (let i = 1; i <= totalPages; i++) {
                const pageBtn = createPaginationButton(
                    i,
                    false,
                    () => navigateToPage(i),
                    i === currentPage ? "active" : ""
                );
                container.appendChild(pageBtn);
            }

            // Next Button
            const nextBtn = createPaginationButton("→", currentPage === totalPages, () => {
                if (currentPage < totalPages) navigateToPage(currentPage + 1);
            });
            container.appendChild(nextBtn);
        }

        // ======================
        //  HELPER FUNCTIONS
        // ======================
        function applyFilters() {
            const searchText = document.getElementById('searchInput').value.trim();
            const courtType = document.getElementById('court-type').value;
            const locationSearch = document.getElementById('location-search').value.trim();
            const radius = document.getElementById('radius').value;
            updateCourts(searchText, locationSearch, radius, courtType);
        }

        function navigateToPage(page) {
            currentPage = page;
            updateCourtList();
            updatePagination();
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        }

        function createCourtCard(court) {
            const fullAddress = court.full_address || 'Address not available';
            const courtImage = court.profilePicture || defaultImage;

            const cardLink = document.createElement("a");
            cardLink.href = `courtDetails.php?courtID=${court.courtID}`;
            cardLink.className = "court-card-link";
            cardLink.innerHTML = `
        <div class="court-card">
            <img src="${courtImage}" alt="Court Image" class="court-card-image">
            <div class="court-banner">
                <h2>${court.name}</h2>
                <p>${fullAddress}</p>
                <p><strong>Players:</strong> ${court.playerCount}</p>
            </div>
        </div>
    `;
            return cardLink;
        }

        function createPaginationContainer() {
            const container = document.createElement("div");
            container.className = "pagination-container";
            document.querySelector(".court-window-display").after(container);
            return container;
        }

        function createPaginationButton(text, disabled, onClick, className = "") {
            const button = document.createElement("button");
            button.textContent = text;
            button.disabled = disabled;
            button.className = className;
            button.addEventListener("click", onClick);
            return button;
        }

        function addMapMarker(lat, lon, court) {
            const customIcon = L.icon({
                iconUrl: "Images/Icons/basketballPingIcon.svg",
                iconSize: [32, 32],
                iconAnchor: [16, 32],
                popupAnchor: [0, -32]
            });

            const marker = L.marker([lat, lon], {
                    icon: customIcon
                })
                .addTo(map)
                .bindPopup(
                    `<b>${court.name}</b><br>${court.full_address}<br>
             <a href="courtDetails.php?courtID=${court.courtID}">View Details</a>`, {
                        className: "custom-popup"
                    }
                );

            markers.push(marker);
        }

        // ======================
        //  GEOCODING & FILTERING
        // ======================
        function getCoordinatesFromZip(zipCode, callback) {
            if (!/^\d{5}(-\d{4})?$/.test(zipCode)) {
                callback(39.1653, -86.5264); // Default to Bloomington
                return;
            }

            fetch(`https://nominatim.openstreetmap.org/search?format=json&postalcode=${zipCode}&country=US`)
                .then(response => response.json())
                .then(data => {
                    if (data && data[0]) {
                        callback(parseFloat(data[0].lat), parseFloat(data[0].lon));
                    } else {
                        callback(39.1653, -86.5264); // Fallback
                    }
                })
                .catch(() => callback(39.1653, -86.5264)); // Fallback
        }

        function geocodeAddress(address, callback) {
            if (!address) {
                callback(39.1653, -86.5264);
                return;
            }

            fetch(`https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(address)}`)
                .then(response => response.json())
                .then(data => {
                    if (data && data[0]) {
                        callback(parseFloat(data[0].lat), parseFloat(data[0].lon));
                    } else {
                        callback(39.1653, -86.5264);
                    }
                })
                .catch(() => callback(39.1653, -86.5264));
        }

        function filterCourtsByRadius(courts, centerLat, centerLon, radiusMiles) {
            return courts.filter(court => {
                    const courtLat = parseFloat(court.latitude);
                    const courtLon = parseFloat(court.longitude);

                    if (isNaN(courtLat) {
                            console.error(`Invalid latitude for court: ${court.name}`);
                            return false;
                        }
                        if (isNaN(courtLon)) {
                            console.error(`Invalid longitude for court: ${court.name}`);
                            return false;
                        }

                        const distance = haversineDistance(centerLat, centerLon, courtLat, courtLon);
                        return distance <= radiusMiles;
                    });
            }

            function haversineDistance(lat1, lon1, lat2, lon2) {
                const toRad = x => x * Math.PI / 180;
                const R = 3959; // Earth radius in miles
                const dLat = toRad(lat2 - lat1);
                const dLon = toRad(lon2 - lon1);
                const a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
                    Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) *
                    Math.sin(dLon / 2) * Math.sin(dLon / 2);
                return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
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

            // ======================
            //  AUTHENTICATION
            // ======================
            function handleLogin() {
                const formData = new FormData(document.getElementById("loginForm"));

                fetch("login.php", {
                        method: "POST",
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        alert(data.message);
                        if (data.success) {
                            setTimeout(() => {
                                closeLoginPopup();
                                overlayLoginSignupHidden();
                                location.reload();
                            }, 1000);
                        }
                    })
                    .catch(error => console.error("Error:", error));
            }

            function handleSignup() {
                const formData = new FormData(document.getElementById("signupForm"));

                fetch("signUp.php", {
                        method: "POST",
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        alert(data.message);
                        if (data.success) {
                            setTimeout(() => {
                                closeSignupPopup();
                                overlayLoginSignupHidden();
                                openLoginPopup();
                            }, 1000);
                        }
                    })
                    .catch(error => console.error("Error:", error));
            }

            function requireLogin(callback) {
                const isLoggedIn = <?php echo isset($_SESSION['user']) ? 'true' : 'false'; ?>;
                if (isLoggedIn) {
                    callback();
                } else {
                    openLoginPopup();
                }
            }

            // ======================
            //  UI FUNCTIONS
            // ======================
            function showLoading() {
                const loadingControl = L.control({
                    position: 'topright'
                });
                loadingControl.onAdd = function() {
                    this._div = L.DomUtil.create('div', 'loading-control');
                    this._div.innerHTML = '<div class="loading-spinner">Loading courts...</div>';
                    return this._div;
                };
                loadingControl.addTo(map);
                return loadingControl;
            }

            function hideLoading() {
                document.querySelectorAll('.loading-control').forEach(el => el.remove());
            }

            function showError(message) {
                const errorDiv = document.createElement('div');
                errorDiv.className = 'error-message';
                errorDiv.textContent = message;
                document.querySelector('.court-window-display').prepend(errorDiv);
                setTimeout(() => errorDiv.remove(), 5000);
            }

            function openAddCourtPopup() {
                requireLogin(function() {
                    overlayLoginSignupVisible();
                    document.getElementById("addCourtPopup").style.display = "flex";
                });
            }

            function closeAddCourtPopup() {
                overlayLoginSignupHidden();
                document.getElementById("addCourtPopup").style.display = "none";
            }

            function toggleNav() {
                const navLinks = document.getElementById("nav-links");
                if (navLinks.classList.contains("active")) {
                    closeNav();
                } else {
                    openNav();
                }
            }

            function openNav() {
                document.getElementById("nav-links").classList.add("active");
                document.getElementById("overlay").style.display = "block";
                document.body.classList.add("nav-open");
                setOverlayPosition();
            }

            function closeNav() {
                document.getElementById("nav-links").classList.remove("active");
                document.getElementById("overlay").style.display = "none";
                document.body.classList.remove("nav-open");
            }

            function setOverlayPosition() {
                const header = document.querySelector("header");
                document.getElementById("overlay").style.top = `${header.offsetHeight}px`;
            }

            // ======================
            //  POPUP FUNCTIONS
            // ======================
            function openLoginPopup() {
                document.getElementById("loginPopup").style.display = "block";
                document.getElementById("signupPopup").style.display = "none";
                overlayLoginSignupVisible();
            }

            function closeLoginPopup() {
                document.getElementById("loginPopup").style.display = "none";
                overlayLoginSignupHidden();
            }

            function openSignupPopup() {
                document.getElementById("signupPopup").style.display = "block";
                document.getElementById("loginPopup").style.display = "none";
                overlayLoginSignupVisible();
            }

            function closeSignupPopup() {
                document.getElementById("signupPopup").style.display = "none";
                overlayLoginSignupHidden();
            }

            function overlayLoginSignupVisible() {
                document.getElementById("popup-overlay").style.display = "block";
                document.body.classList.add("nav-open");
            }

            function overlayLoginSignupHidden() {
                document.getElementById("popup-overlay").style.display = "none";
                document.body.classList.remove("nav-open");
            }
    </script>

</body>

</html>