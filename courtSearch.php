<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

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
    <title>Hoop Hub - Court Search</title>
    <link rel="icon" type="image/x-icon" href="Images/HoopHubLogo.PNG">
    <link href="styles.css" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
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
                        <img src="Images/profileIcon.svg" alt="Profile Icon">
                    </a>
                </li>
            </div>
        </ul>
    </nav>
</header>

<!-- Search Bar -->
<div class="search-container">
    <form action="courtSearch.php" method="GET">
        <input type="text" name="query" placeholder="Search for a court..." value="<?php echo isset($_GET['query']) ? htmlspecialchars($_GET['query']) : ''; ?>">
        <button type="submit">Search</button>
    </form>
    <button class="add-court-btn" onclick="location.href='addCourt.php'">+ Add Court</button>
</div>

<!-- Map Container -->
<div id="map"></div>

<script>
document.addEventListener("DOMContentLoaded", function () {
    var map = L.map('map').setView([39.1658, -86.5260], 13);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
    }).addTo(map);

    var courts = <?php echo json_encode($courts); ?>;

    function getCoordinates(court) {
        var url = "https://nominatim.openstreetmap.org/search?format=json&q=" + encodeURIComponent(court.full_address);
        fetch(url)
            .then(response => response.json())
            .then(data => {
                if (data && data[0]) {
                    var lat = data[0].lat;
                    var lon = data[0].lon;
                    saveCoordinates(court.courtID, lat, lon);
                    addMarker(court.name, lat, lon, court.courtID);
                }
            })
            .catch(error => console.error("Geocoding failed: ", error));
    }

    function saveCoordinates(courtID, lat, lon) {
        fetch("save_coordinates.php", {
            method: "POST",
            headers: { "Content-Type": "application/x-www-form-urlencoded" },
            body: `courtID=${courtID}&latitude=${lat}&longitude=${lon}`
        });
    }

    function addMarker(name, lat, lon, courtID) {
        L.marker([lat, lon]).addTo(map)
            .bindPopup(`<b>${name}</b><br><a href='courtDetails.php?courtID=${courtID}'>View Details</a>`);
    }

    courts.forEach(function(court) {
        if (court.needs_geocoding) {
            getCoordinates(court);
        } else {
            addMarker(court.name, court.latitude, court.longitude, court.courtID);
        }
    });
});
</script>

<style>
/* Style for Search Bar */
.search-container {
    text-align: center;
    margin: 20px auto;
    display: flex;
    justify-content: center;
    gap: 10px;
}

.search-container input {
    padding: 10px;
    width: 300px;
    border: 2px solid #AA3509;
    border-radius: 5px;
}

.search-container button {
    padding: 10px 15px;
    background-color: #AA3509;
    color: white;
    border: none;
    border-radius: 5px;
    cursor: pointer;
}

.search-container button:hover {
    background-color: #881F06;
}

/* Add Court Button */
.add-court-btn {
    padding: 10px 15px;
    background-color: #198754;
    color: white;
    border: none;
    border-radius: 5px;
    cursor: pointer;
}

.add-court-btn:hover {
    background-color: #146C43;
}

/* Style for Map */
#map {
    height: 650px;
    width: 75%;
    margin: auto;
    border-radius: 10px;
    border: 2px solid #AA3509;
}
</style>

</body>
</html>
