<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php"); // Redirect to login if not logged in
    exit();
}

// Connecting to the Team 44 database
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die("Couldn't connect to database: " . mysqli_connect_error());
}

// Creating some initial variables
$searchQuery = ""; // Stores the search input from the user
$userType = "player"; // Default filter is "player"
$results = []; // This array will store the search results

// Checking if the form has been submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Getting the search query and filters from the form
    $searchQuery = isset($_POST["searchQuery"]) ? trim($_POST["searchQuery"]) : "";
    $userType = isset($_POST["role"]) ? trim($_POST["role"]) : "player";
    $distance = isset($_POST["distance"]) ? trim($_POST["distance"]) : "5"; // Distance filter (does nothing for now)

    // Convert user type to ID (1 = player, 2 = trainer)
    $userTypeID = ($userType == "trainer") ? 2 : 1;

    // Query to fetch users based on the search input and selected filters
    $sql = "SELECT userID, userName, profilePicture, userTypeID FROM User 
            WHERE userTypeID = ? AND userName LIKE ?";
    
    $stmt = mysqli_prepare($con, $sql);
    $searchPattern = "%" . $searchQuery . "%"; // Enables partial matching of usernames
    mysqli_stmt_bind_param($stmt, "is", $userTypeID, $searchPattern);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    // Storing search results in an array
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
    <link href="styles.css" rel="stylesheet">
</head>
<body>
<!-- header contains navbar with website links -->
<header id="main-header">
<nav>
        <ul>
        <li><a href="home.php"><img src="Images\HoopHubLogo.PNG" alt="Logo" 
        style="width: 50px; height: auto; position: absolute; top: 15px; left: 15px;"></li></a>
            <li><a href="courtSearch.php">Find Courts</a></li>
            <li><a href="community.php">Community</a></li>
            <li><a href="userSearch.php">User Search</a></li>
            <li><a href="aboutUs.php">About Us</a></li>
            <!-- Updated login link to trigger Google Sign-In popup -->
            <li style="float: right;"><a href="#" onclick="gapi.auth2.getAuthInstance().signIn();">Login</a></li>
        </ul>
    </nav>
</header>

<!-- Form for searching users and applying filters -->
<main id="main-content">
    <h1>Connect with players and trainers!</h1>
    
    <form method="POST">
        <!-- Search bar for entering usernames -->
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

            <!-- Search results section -->
            <div class="results">
                <h3>Search Results</h3>
                <div id="resultsContainer">
                    <?php if (!empty($results)): ?>
                        <!-- Loop through each search result and display the user -->
                        <?php foreach ($results as $user): ?>
                            <div class='user-result'>
                                <!-- Display user's profile picture -->
                                <img src='<?php echo htmlspecialchars($user["profilePicture"]); ?>' alt='Profile' class='profile-pic'>
                                <div class='user-info'>
                                    <!-- Makes the username clickable so it goes to their profile! (viewProfile.php)-->
                                    <p class='username'>
                                        <a href='viewProfile.php?userID=<?php echo $user["userID"]; ?>'>
                                            <?php echo htmlspecialchars($user["userName"]); ?>
                                        </a>
                                    </p>
                                    <!-- Display user type (Player or Trainer) -->
                                    <p class='user-type'><?php echo ($user["userTypeID"] == 1) ? "Player" : "Trainer"; ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p>No users found.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </form>
</main>

</body>
</html>
