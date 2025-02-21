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
    <link rel="icon" type="image/x-icon" href="Images/HoopHubLogo.PNG">
    <link href="styles.css" rel="stylesheet">
    
    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

    <style>
        #map {
            height: 650px;
            width: 75%;
            margin-top: 20px;
            margin-left: auto;
            margin-right: auto;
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
            <ul>
            <div class="hoopHubBtn">
                <li>
                    <a href="home.php">
                        <img src="Images/HoopHubLogo.PNG" alt="HoopHub Logo">
                    </a>
                </li>
            </div>
                <li><a href="courtSearch.php">Find Courts</a></li>
                <li><a href="community.php">Community</a></li>
                <li><a href="userSearch.php">User Search</a></li>
                <li><a href="aboutUs.php">About Us</a></li>
                <li><a href="gameInvite.php">Game Invite</a></li>
                <li><a href="friendsList.php">Friends List</a></li>
            <div class="userAccountBtn">
                <li>
                    <a href="viewProfile.php">
                        <img src="Images/profileIcon.svg" alt="Profile Icon" style="position: absolute; top: 20px; right: 20px;">
                    </a>
                </li>
            </div>
            </ul>
        </nav>
    </header>

<main>
    <h1 style="margin-top:0px;">Find the perfect court for your game!</h1>
    
    <!-- Search Bar -->
    <div class="search-container">
        <input type="text" id="searchInput" placeholder="Search For Courts">
        <button id="searchBtn"><img src="Images/search.png" alt="searchIcon" style="width: 20px; height: 20px"></button>
    </div>

    <!-- Map Container -->
    <div id="map">
        <button class="add-court-btn" onclick="location.href='addCourt.php'">Add a Court</button>
    </div>
</main>
<footer>
    <p>© 2024 Hoop Hub</p>
</footer>

<!-- Leaflet JS (Must be after the map container) -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    document.addEventListener("DOMContentLoaded", function () {
        var map = L.map('map').setView([39.1658, -86.5260], 13);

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
                    } else {
                        console.error("No results found for address: " + address);
                    }
                })
                .catch(error => console.error("Error fetching data from Nominatim:", error));
        }

        var customIcon = L.icon({
            iconUrl: 'Images/basketballPingIcon.svg',
            iconSize: [32, 32],
            iconAnchor: [16, 32],
            popupAnchor: [0, -32]
        });

        var courts = <?php echo json_encode($courts); ?>;
        
        courts.forEach(function(court) {
            getCoordinates(court.full_address, function(lat, lon) {
                L.marker([lat, lon], { icon: customIcon }).addTo(map)
                    .bindPopup("<b>" + court.name + "</b><br>" + court.full_address + "<br><a href='courtDetails.php?courtID=" + court.courtID + "'>View Details</a>")
                    .openPopup();
            });
        });
    });
</script>

</body>
</html>
