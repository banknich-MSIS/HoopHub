<?php

session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php"); // Redirect to login if not logged in
    exit();
}

ini_set('display_errors', 1);
error_reporting(E_ALL);

// Database connection
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die("Couldn't connect to database: " . mysqli_connect_error());
}

// Fetch court names and full addresses from the database
$sql = "
    SELECT c.courtID, c.name, CONCAT(a.street, ', ', a.city, ', ', a.state, ' ', a.zip) AS full_address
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
    <link rel="icon" type="image/x-icon" href="Images\HoopHubLogo.PNG">
    <link href="styles.css" rel="stylesheet">
    
    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

    <style>
        /* Style for the map container */
        #map {
            height: 600px; /* Adjust height as needed */
            width: 75%;
            margin-top: 20px;
            margin-left: auto;
            margin-right: auto;
            border-radius: 10px;
            border-width:2px solid #AA3509;
            z-index: -1; /* Ensure map is below footer */
        }
    </style>
</head>

<body>

<header>
    <nav>
        <ul>
            <li><a href="home.php"><img src="Images\HoopHubLogo.PNG" alt="Logo" 
            style="width: 50px; height: auto; position: absolute; top: 15px; left: 15px;"></li></a>
            <li><a href="courtSearch.php">Find Courts</a></li>
            <li><a href="community.php">Community</a></li>
            <li><a href="userSearch.php">User Search</a></li>
            <li><a href="aboutUs.php">About Us</a></li>
            <li><a href="home.php"><img src="Images\profileIcon.svg" alt="ProfileIcon" 
            style="width: 50px; height: auto; position: absolute; top: 23px; right: 20px;"></a><li>
        </ul>
    </nav>
</header>

<main>
    <h1 style="margin-top:0px;">Find the perfect court for your game!</h1>
    
    <!-- Search Bar -->
    <div class="search-container">
        <input type="text" id="searchInput" placeholder="Search For Courts">
        <button id="searchBtn"><img src="Images\search.png" alt="searchIcon" style="width: 20px; height 20px"></button>
    </div>

    <!-- Map Container -->
    <div id="map"></div>

    <div class="button-container">
        <p class="add-court-text">Can't find the court you're looking for? <button class="add-court-btn" onclick="location.href='addCourt.php'">Add it Here!</button></p>
    </div>
</main>

<footer>
    <p>© 2024 Hoop Hub</p>
</footer>

<!-- Leaflet JS (Must be after the map container) -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    document.addEventListener("DOMContentLoaded", function () {
        // Initialize the map and set view to a default location (Bloomington)
        var map = L.map('map').setView([39.1658, -86.5260], 13);

        // Load OpenStreetMap tiles
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
        }).addTo(map);

        // Function to get coordinates from Nominatim API
        function getCoordinates(address, callback) {
            var url = "https://nominatim.openstreetmap.org/search?format=json&q=" + encodeURIComponent(address);

            fetch(url)
                .then(response => response.json())
                .then(data => {
                    if (data && data[0]) {
                        var lat = data[0].lat;
                        var lon = data[0].lon;
                        callback(lat, lon);
                    } else {
                        console.error("No results found for address: " + address);
                    }
                })
                .catch(error => console.error("Error fetching data from Nominatim:", error));
        }

        // Define the custom icon for the court markers
        var customIcon = L.icon({
            iconUrl: 'Images/basketballPingIcon.svg',  // Path to your custom pin image
            iconSize: [32, 32],  // Size of the icon (adjust as needed)
            iconAnchor: [16, 32],  // Point of the icon which will correspond to the marker's location
            popupAnchor: [0, -32]  // Popup anchor point relative to the icon
        });

        // Loop through all courts and add markers to the map
        var courts = <?php echo json_encode($courts); ?>;
        
        courts.forEach(function(court) {
            var address = court.full_address;
            var name = court.name;
            var courtID = court.courtID;  // Get court ID
            
            // Get coordinates for each court address
            getCoordinates(address, function(lat, lon) {
                // Add marker to map with the custom pin
                L.marker([lat, lon], { icon: customIcon }).addTo(map)
                    .bindPopup("<b>" + name + "</b><br>" + address + "<br><a href='courtDetails.php?courtID=" + courtID + "'>View Details</a>")
                    .openPopup();
            });
        });
    });
</script>

</body>
</html>
