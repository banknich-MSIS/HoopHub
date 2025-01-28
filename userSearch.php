<?php
session_start();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hoop Hub - Search</title>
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
                <a href="index.php">Find Courts <span class="arrow"></span></a>
            </li>
            <li class="dropdown">
                <a href="team.php">Community <span class="arrow"></span></a>
            </li>
            <li class="dropdown">
                <a href="project.php">Statistics <span class="arrow"></span></a>
            </li>
            <li style="float: right;"><a href="login.php">Login</a></li>
        </ul>
    </nav>
</header>

<main>
    <h1>Connect with players and trainers!</h1>
    
    <!-- Search Bar -->
    <div class="search-container">
        <input type="text" id="searchInput" placeholder="Search For Other Users">
        <button id="searchBtn">🔍</button>
    </div>

    <!-- Filters and Search Results Container -->
    <div class="search-wrapper">
        <!-- Filters Section -->
        <div class="filters">
            <h3>Filters</h3>
            <div>
                <label><input type="radio" name="role" value="player" checked> Players</label>
                <label><input type="radio" name="role" value="trainer"> Trainers</label>
            </div>
            <h4>Within</h4>
            <div class="distance-filter">
                <label><input type="radio" name="distance" value="5" checked> 5 Miles</label>
                <label><input type="radio" name="distance" value="10"> 10 Miles</label>
                <label><input type="radio" name="distance" value="25"> 25 Miles</label>
            </div>
        </div>

        <!-- Search Results Section -->
        <div class="results">
            <h3>Search Results Will Appear Here</h3>
            <div id="resultsContainer"></div>
        </div>
    </div>
</main>

<footer> 
    <p>© 2024 Hoop Hub</p>
</footer>

</body>
</html>