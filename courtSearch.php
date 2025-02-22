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
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
</head>
<body>
    <div id="map" style="height: 650px; width: 75%; margin: auto; border-radius: 10px; border: 2px solid #AA3509;"></div>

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
</body>
</html>