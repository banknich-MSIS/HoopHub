<?php
// Connecting to the Team 44 database 
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die("Couldn't connect to database: " . mysqli_connect_error());
}

// Creating some initial variables 
$searchQuery = ""; // This is to store the search input from the user 
$userType = "player"; // Default filter is going to be "player"
$results = []; // Array to store the search results

// Form submission handling
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $searchQuery = isset($_POST["searchQuery"]) ? trim($_POST["searchQuery"]) : "";
    $userType = isset($_POST["role"]) ? trim($_POST["role"]) : "player";
    $distance = isset($_POST["distance"]) ? trim($_POST["distance"]) : "5"; // Default distance 5 miles (currently does nothing)

    // Convert user type to ID (1 = player, 2 = trainer)
    $userTypeID = ($userType == "trainer") ? 2 : 1;

    // Query to match the username and filter criteria for results (distance filter not used yet)
    $sql = "SELECT userName, profilePicture, userTypeID FROM User 
            WHERE userTypeID = ? AND userName LIKE ?";
    
    $stmt = mysqli_prepare($con, $sql);
    $searchPattern = "%" . $searchQuery . "%"; // Allows results that have partial matches
    mysqli_stmt_bind_param($stmt, "is", $userTypeID, $searchPattern);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    // Store search results in an array
    while ($row = mysqli_fetch_assoc($result)) {
        $results[] = $row;
    }

    mysqli_stmt_close($stmt);
}

// Closing the database connection 
mysqli_close($con);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hoop Hub - Search</title>
    <link rel="icon" type="image/x-icon" href="Images/HoopHubLogo.PNG">
    <link href="styles.css" rel="stylesheet">
</head>
<body>
<!-- header contains navbar with website links -->
<header id="main-header">
    <nav>
        <ul>
            <li>
                <img src="Images/HoopHubLogo.PNG" alt="Logo" style="width: 50px; height: auto; position: absolute; top: 15px; left: 15px;">
            </li>
            <li class="dropdown"><a href="courtSearch.php">Find Courts</a></li>
            <li class="dropdown">
                <a href="#">Community</a>
                <ul class="dropdown-menu">
                    <li><a href="userSearch.php">User Search</a></li>
                    <li><a href="team.php">About Us</a></li>
                </ul>
            </li>
            <li class="dropdown"><a href="project.php">Statistics</a></li>
            <li style="float: right;"><a href="login.php">Login</a></li>
        </ul>
    </nav>
</header>

<!-- Form for searching and displaying the search results --> 
<main id="main-content">
    <h1>Connect with players and trainers!</h1>
    
    <form method="POST">
        <!-- Search bar --> 
        <div class="search-container">
            <input type="text" name="searchQuery" id="searchInput" placeholder="Search For Other Users" value="<?php echo htmlspecialchars($searchQuery); ?>">
            <button type="submit">🔍</button>
        </div>

        <div class="search-wrapper">
            <!-- Filter section --> 
            <div class="filters">
                <h3>Filters</h3>
                <!-- Role filter (Players or Trainers) -->
                <label><input type="radio" name="role" value="player" <?php echo ($userType == "player") ? "checked" : ""; ?>> Players</label>
                <label><input type="radio" name="role" value="trainer" <?php echo ($userType == "trainer") ? "checked" : ""; ?>> Trainers</label>

                <!-- Distance filter (currently does nothing) -->
                <h4>Within</h4>
                <div class="distance-filter">
                    <label><input type="radio" name="distance" value="5" <?php echo ($distance == "5") ? "checked" : ""; ?>> 5 Miles</label>
                    <label><input type="radio" name="distance" value="10" <?php echo ($distance == "10") ? "checked" : ""; ?>> 10 Miles</label>
                    <label><input type="radio" name="distance" value="25" <?php echo ($distance == "25") ? "checked" : ""; ?>> 25 Miles</label>
                </div>
            </div>

            <div class="results">
                <h3>Search Results</h3>
                <!-- Search results section --> 
                <div id="resultsContainer">
                    <?php if (!empty($results)): ?>
                        <!-- Looping through each search result and displaying it -->
                        <?php foreach ($results as $user): ?>
                            <div class='user-result'>
                                <!-- Display user's profile picture -->
                                <img src='<?php echo htmlspecialchars($user["profilePicture"]); ?>' alt='Profile' class='profile-pic'>
                                <div class='user-info'>
                                    <!-- Display username -->
                                    <p class='username'><?php echo htmlspecialchars($user["userName"]); ?></p>
                                    <!-- Display user type (Player or Trainer) -->
                                    <p class='user-type'><?php echo ($user["userTypeID"] == 1) ? "Player" : "Trainer"; ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <!-- Show this message if no users are found -->
                        <p>No users found.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </form>
</main>

<footer> 
    <p>© 2024 Hoop Hub</p>
</footer>

</body>
</html>
