<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hoop Hub - Search</title>
    <link rel="icon" type="image/x-icon" href="Images\HoopHubLogo.PNG">
    <link href="styles.css" rel="stylesheet">
</head>
<body>

<header id="main-header">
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

<main id="main-content">
    <h1>Connect with players and trainers!</h1>
    
    <div class="search-container" id="search-container">
        <input type="text" id="searchInput" placeholder="Search For Other Users">
        <button id="searchBtn">🔍</button>
    </div>

    <div class="search-wrapper">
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