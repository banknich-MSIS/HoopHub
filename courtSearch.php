<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Database connection
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die("Couldn't connect to database: " . mysqli_connect_error());
}

// Fetch court details, including lat/lng if available
$sql = "
    SELECT c.courtID, c.name, CONCAT(a.street, ', ', a.city, ', ', a.state, ' ', a.zip) AS full_address, c.latitude, c.longitude
    FROM Court c
    JOIN Address a ON c.addressID = a.addressID
    WHERE a.addressType = 'Court';
";
$result = mysqli_query($con, $sql);

if (!$result) {
    die("Error with SQL query: " . mysqli_error($con));
}

$courts = [];
while ($row = mysqli_fetch_assoc($result)) {
    // If lat/lng is missing, queue for geocoding
    if (empty($row['latitude']) || empty($row['longitude'])) {
        $row['needs_geocoding'] = true;
    } else {
        $row['needs_geocoding'] = false;
    }
    $courts[] = $row;
}
mysqli_close($con);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hoop Hub - Court Search</title>
    <link rel="icon" type="image/x-icon" href="Images\Icons\hoopHubBallLogo.svg">
    <link rel="apple-touch-icon" href="Images\Icons\HoopHubBallIphoneIcon.png">
    <link href="styles2.css" rel="stylesheet">

    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

    <style>
        #map {
            height: 650px;
            width: 75%;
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
        <h1 class="find-court-h1">Find the perfect court for your game!</h1>

        <!-- Search Bar -->
        <div class="search-container">
            <input type="text" id="searchInput" placeholder="Search For Courts">
            <button id="searchBtn"><img src="Images/Icons/searchIcon.svg" alt="searchIcon" style="width: 20px; height: 20px"></button>
        </div>

        <!-- Map Container -->
        <div id="map">
            <button class="add-court-btn" onclick="location.href='addCourt.php'">+ Add a Court</button>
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

    <!-- Leaflet JS (Must be after the map container) -->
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

            var markers = []; // Store all markers

            function addMarker(lat, lon, court) {
                var marker = L.marker([lat, lon], { icon: customIcon })
                    .addTo(map)
                    .bindPopup(
                        `<b>${court.name}</b><br>${court.full_address}<br>
                        <a href="courtDetails.php?courtID=${court.courtID}">View Details</a>`, 
                        { className: "custom-popup" }
                    );
                markers.push({ marker, court }); // Store marker with court data
            }

            function updateMarkers(searchText) {
                // Clear all markers from the map
                function updateMarkers(searchText) {
                    // Remove all markers
                    markers.forEach(({ marker }) => {
                        if (map.hasLayer(marker)) {
                            map.removeLayer(marker);
                        }
                    });

                    // Filter courts
                    var filteredCourts = courts.filter(court =>
                        court.name.toLowerCase().includes(searchText.toLowerCase()) ||
                        court.full_address.toLowerCase().includes(searchText.toLowerCase())
                    );

                    // Clear markers array before adding new ones
                    markers.length = 0;

                    // Add filtered markers
                    filteredCourts.forEach(court => addMarker(court.latitude, court.longitude, court));
                }

            
            // Handle Search
            var searchBtn = document.getElementById("searchBtn");
            var searchInput = document.getElementById("searchInput");

            document.getElementById("searchBtn").addEventListener("click", function() {
                var searchText = document.getElementById("searchInput").value.trim();
                updateMarkers(searchText);
            });

            document.getElementById("searchInput").addEventListener("keyup", function(event) {
                if (event.key === "Enter") {
                    updateMarkers(event.target.value.trim());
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
    </script>

</body>

</html>