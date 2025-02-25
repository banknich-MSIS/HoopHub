<?php
// Enable error reporting for debugging
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php"); // Redirect to login if not logged in
    exit();
}

// Ensure user session contains userID
$loggedInUserID = null;

if (is_array($_SESSION['user']) && isset($_SESSION['user']['userID'])) {
    $loggedInUserID = intval($_SESSION['user']['userID']);
} elseif (is_numeric($_SESSION['user'])) {
    $loggedInUserID = intval($_SESSION['user']);
} elseif (is_string($_SESSION['user']) && filter_var($_SESSION['user'], FILTER_VALIDATE_EMAIL)) {
    // Fetch userID using email if only email is stored
    $con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
    if (!$con) {
        die("Database Connection Error: " . mysqli_connect_error());
    }

    $sql = "SELECT userID FROM User WHERE email = ?";
    $stmt = mysqli_prepare($con, $sql);
    mysqli_stmt_bind_param($stmt, "s", $_SESSION['user']);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $userData = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    if ($userData) {
        $loggedInUserID = intval($userData['userID']);
        $_SESSION['user'] = ['userID' => $loggedInUserID];
    } else {
        die("Error: No user found with this email.");
    }
} else {
    die("Session error: Invalid session format.");
}

if (!$loggedInUserID) {
    die("Error: Invalid logged-in user ID.");
}

// Connect to the database
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die("Couldn't connect to database: " . mysqli_connect_error());
}

// Fetch user details (only for the logged-in user)
$sql = "SELECT U.userName, U.firstName, U.lastName, U.userTypeID, 
               U.userBio, U.profilePicture, U.dateOfBirth, 
               T.specialty, T.experienceYears, T.background, T.availability, 
               T.hourlyRate, T.socialMediaLinks
        FROM User U
        LEFT JOIN Trainer T ON U.userID = T.userID
        WHERE U.userID = ?";

$stmt = mysqli_prepare($con, $sql);
mysqli_stmt_bind_param($stmt, "i", $loggedInUserID);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$user) {
    die("Error: User not found.");
}

// Fetch player stats (total games played, averages, and totals for points, rebounds, assists, steals, blocks, turnovers, and minutes)
$sql = "SELECT COUNT(*) AS totalGames,
               COALESCE(SUM(points), 0) AS totalPoints, COALESCE(AVG(points), 0) AS avgPoints,
               COALESCE(SUM(rebounds), 0) AS totalRebounds, COALESCE(AVG(rebounds), 0) AS avgRebounds,
               COALESCE(SUM(assists), 0) AS totalAssists, COALESCE(AVG(assists), 0) AS avgAssists,
               COALESCE(SUM(steals), 0) AS totalSteals, COALESCE(AVG(steals), 0) AS avgSteals,
               COALESCE(SUM(blocks), 0) AS totalBlocks, COALESCE(AVG(blocks), 0) AS avgBlocks,
               COALESCE(SUM(turnovers), 0) AS totalTurnovers, COALESCE(AVG(turnovers), 0) AS avgTurnovers,
               COALESCE(SUM(minutesPlayed), 0) AS totalMinutes, COALESCE(AVG(minutesPlayed), 0) AS avgMinutes
        FROM PlayerStat
        WHERE userID = ?";

$stmt = mysqli_prepare($con, $sql);
mysqli_stmt_bind_param($stmt, "i", $loggedInUserID);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$stats = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

// Ensure all stats default to 0 if NULL
$stats = array_map(fn($value) => $value ?? 0, $stats);

// Handle adding new game stats
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["addStats"])) {
    $points = $_POST['points'] ?? 0;
    $rebounds = $_POST['rebounds'] ?? 0;
    $assists = $_POST['assists'] ?? 0;
    $steals = $_POST['steals'] ?? 0;
    $blocks = $_POST['blocks'] ?? 0;
    $turnovers = $_POST['turnovers'] ?? 0;
    $minutesPlayed = $_POST['minutesPlayed'] ?? 0;

    // Insert the new game stats into the PlayerStat table
    $insertSql = "INSERT INTO PlayerStat (userID, points, rebounds, assists, steals, blocks, turnovers, minutesPlayed)
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = mysqli_prepare($con, $insertSql);
    mysqli_stmt_bind_param($stmt, "iiiiiiii", $loggedInUserID, $points, $rebounds, $assists, $steals, $blocks, $turnovers, $minutesPlayed);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    // Refresh stats after inserting new data
    header("Location: myProfile.php"); // Redirect to refresh the profile page with updated stats
    exit();
}

// Close the database connection
mysqli_close($con);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hoop Hub - My Profile</title>
    <link rel="icon" type="image/x-icon" href="Images\HoopHubLogo.PNG">
    <link href="styles.css" rel="stylesheet">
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
                <li><a href="home.php">Community</a></li>
                <li><a href="userSearch.php">User Search</a></li>
                <li><a href="aboutUs.php">About Us</a></li>
                <li><a href="gameInvite.php">Game Invite</a></li>
                <li><a href="friendsList.php">Friends List</a></li>
            <div class="userAccountBtn">
                <li>
                    <a href="myProfile.php">
                        <img src="Images/profileIcon.svg" alt="Profile Icon">
                    </a>
                </li>
            </div>
            </ul>
        </nav>
    </header>

<!-- Profile Container -->
<div class="profile-container">
    <div class="profile-header">
        <!-- Profile Image -->
        <img src="<?php echo htmlspecialchars($user["profilePicture"] ?? 'Images/default-profile.png'); ?>" alt="Profile" class="profile-image">
        
        <!-- Profile Info -->
        <div class="profile-info">
            <h2><?php echo htmlspecialchars($user["userName"] ?? "Unknown User"); ?></h2>
            <h3><?php echo ($user["userTypeID"] == 1) ? "Player" : "Trainer"; ?></h3>
        </div>
    </div>

    <!-- Player Stats Section -->
    <?php if ($user["userTypeID"] == 1): ?>
    <div class="player-stats">
        <h2>Player Stats</h2>
        <p><strong>Total Games Played:</strong> <?php echo $stats['totalGames']; ?></p>
        <p><strong>Total Points:</strong> <?php echo $stats['totalPoints']; ?> | <strong>Average Points:</strong> <?php echo number_format($stats['avgPoints'], 1); ?></p>
        <p><strong>Total Rebounds:</strong> <?php echo $stats['totalRebounds']; ?> | <strong>Average Rebounds:</strong> <?php echo number_format($stats['avgRebounds'], 1); ?></p>
        <p><strong>Total Assists:</strong> <?php echo $stats['totalAssists']; ?> | <strong>Average Assists:</strong> <?php echo number_format($stats['avgAssists'], 1); ?></p>
        <p><strong>Total Steals:</strong> <?php echo $stats['totalSteals']; ?> | <strong>Average Steals:</strong> <?php echo number_format($stats['avgSteals'], 1); ?></p>
        <p><strong>Total Blocks:</strong> <?php echo $stats['totalBlocks']; ?> | <strong>Average Blocks:</strong> <?php echo number_format($stats['avgBlocks'], 1); ?></p>
        <p><strong>Total Turnovers:</strong> <?php echo $stats['totalTurnovers']; ?> | <strong>Average Turnovers:</strong> <?php echo number_format($stats['avgTurnovers'], 1); ?></p>
        <p><strong>Total Minutes Played:</strong> <?php echo $stats['totalMinutes']; ?> | <strong>Average Minutes:</strong> <?php echo number_format($stats['avgMinutes'], 1); ?></p>
    </div>
    
    <!-- Form to Add New Stats -->
    <h3>Add New Game Stats</h3>
    <form method="POST" action="myProfile.php">
        <label for="points">Points:</label>
        <input type="number" name="points" id="points" required><br>

        <label for="rebounds">Rebounds:</label>
        <input type="number" name="rebounds" id="rebounds" required><br>

        <label for="assists">Assists:</label>
        <input type="number" name="assists" id="assists" required><br>

        <label for="steals">Steals:</label>
        <input type="number" name="steals" id="steals" required><br>

        <label for="blocks">Blocks:</label>
        <input type="number" name="blocks" id="blocks" required><br>

        <label for="turnovers">Turnovers:</label>
        <input type="number" name="turnovers" id="turnovers" required><br>

        <label for="minutesPlayed">Minutes Played:</label>
        <input type="number" name="minutesPlayed" id="minutesPlayed" required><br>

        <button type="submit" name="addStats">Add Stats</button>
    </form>
    <?php endif; ?>
</div>

</body>
</html>



<?php
// Close the database connection
mysqli_close($con);
?>
