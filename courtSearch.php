<?php
session_start();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hoop Hub - Court Search</title>
    <link href="styles.css" rel="stylesheet">
    
    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

    <style>
        /* Style for the map container */
        #map {
            height: 500px; /* Adjust height as needed */
            width: 100%;
            margin-top: 20px;
            border-radius: 10px;
        }
    </style>
</head>

<body>

<header>
        <nav>
        <ul>
<<<<<<< HEAD
            <li>
                <img src="Images/HoopHubLogo.PNG" alt="Logo" style="width: 50px; height: auto; position: absolute; top: 15px; left: 15px;">
            </li>
            <li class="dropdown">
                <a href="courtSearch.php">Find Courts <span class="arrow"></span></a>
            </li>
            <li class="dropdown">
                <a href="team.php">Community <span class="arrow"></span></a>
            </li>
            <li class="dropdown">
                <a href="project.php">Statistics <span class="arrow"></span></a>
            </li>
            <li style="float: right;"><a href="login.php">Login</a></li>
=======
            <li><a href="home.php"><img src="Images\HoopHubLogo.PNG" alt="Logo" 
            style="width: 50px; height: auto; position: absolute; top: 15px; left: 15px;"></li></a>
            <li><a href="courtSearch.php">Find Courts</a></li>
            <li><a href="community.php">Community</a></li>
            <li><a href="userSearch.php">User Search</a></li>
            <li><a href="aboutUs.php">About Us</a></li>
            <!-- Updated login link to trigger Google Sign-In popup -->
            <li style="float: right;"><a href="#" onclick="gapi.auth2.getAuthInstance().signIn();">Login</a></li>
>>>>>>> dfa3458cf48b172a0ac8f0b2099780a2be74381f
        </ul>
    </nav>
</header>

<main>
    <h1>Find the perfect court for your game!</h1>
    
    <!-- Search Bar -->
    <div class="search-container">
        <input type="text" id="searchInput" placeholder="Search For Courts">
        <button id="searchBtn">🔍</button>
    </div>

    <div class="button-container">
        <p class="add-court-text">Can't find the court you're looking for? <button class="add-court-btn" onclick="location.href='addCourt.php'">Add it Here!</button></p>
    </div>



    <!-- Filters and Search Results Container -->
    <div class="search-wrapper">
        <!-- Filters Section -->
        <div class="filters">
            <h3>Filters</h3>
            <h4>Distance</h4>
            <div class="distance-filter">
                <label><input type="radio" name="distance" value="5" checked> 5 Miles</label>
                <label><input type="radio" name="distance" value="10"> 10 Miles</label>
                <label><input type="radio" name="distance" value="25"> 25 Miles</label>
            </div>

            <h4>Court Type</h4>
            <div>
                <label><input type="radio" name="courtType" value="indoor" checked> Indoor</label>
                <label><input type="radio" name="courtType" value="outdoor"> Outdoor</label>
            </div>

            <h4>Features</h4>
            <div>
                <label><input type="checkbox" name="features" value="lights"> Lights</label>
                <label><input type="checkbox" name="features" value="restrooms"> Restrooms</label>
                <label><input type="checkbox" name="features" value="parking"> Parking</label>
            </div>
        </div>

        <!-- Search Results Section -->
        <div class="results">
            <h3>Available Courts</h3>
        <!-- Map Container -->
            <div id="map"></div>
                <p>Search results will appear here after applying filters or searching.</p>
            </div>
        </div>
    </div>
</main>

<footer>
    <p>© 2024 Hoop Hub</p>
</footer>

<!-- Leaflet JS (Must be after the map container) -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    document.addEventListener("DOMContentLoaded", function () {
        // Initialize the map and set view to a default location (U.S. center)
        var map = L.map('map').setView([39.8283, -98.5795], 5); 

        // Load OpenStreetMap tiles
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
        }).addTo(map);

        // Example: Add a marker (replace with dynamic data)
        var marker = L.marker([40.7128, -74.0060]).addTo(map)  
            .bindPopup("<b>Example Court</b><br>New York City.")
            .openPopup();
    });
</script>

</body>
</html>

