<?php
session_start();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hoop Hub - Court Search</title>
    <link rel="icon" type="image/x-icon" href="Images\HoopHubLogo.PNG">
    <link href="styles.css" rel="stylesheet">
</head>
<body>

<header>
    <nav>
        <ul>
            <li>
                <img src="Images/HoopHubLogo.PNG" alt="Logo" style="width: 50px; height: auto; position: absolute; top: 15px; left: 15px;">
            </li>
            <li class="dropdown">
                <a href="courtSearch.php">Find Courts <span class="arrow"></span></a>
            </li>
            <li class="dropdown">
                <a href="#" class="dropdown-toggle">Community <span class="arrow"></span></a>
                <ul class="dropdown-menu">
                    <li><a href="userSearch.php">User Search</a></li>
                    <li><a href="team.php">About Us</a></li>
                </ul>
            </li>
            <li class="dropdown">
                <a href="project.php">Statistics <span class="arrow"></span></a>
            </li>
            <li style="float: right;"><a href="login.php">Login</a></li>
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
            <div id="resultsContainer">
                <p>Search results will appear here after applying filters or searching.</p>
            </div>
        </div>
    </div>
</main>

<footer>
    <p>© 2024 Hoop Hub</p>
</footer>

</body>
</html>