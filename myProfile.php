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

// Close the database connection
mysqli_close($con);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hoop Hub - My Profile</title>
    <link rel="icon" type="image/x-icon" href="Images/HoopHubLogo.PNG">
</head>
<body>

    <header>
        <nav>
            <ul>
                <div class="hoopHubBtn">
                    <li><a href="home.php"><img src="Images/HoopHubLogo.PNG" alt="HoopHub Logo"></a></li>
                </div>
                <li><a href="courtSearch.php">Find Courts</a></li>
                <li><a href="home.php">Community</a></li>
                <li><a href="userSearch.php">User Search</a></li>
                <li><a href="aboutUs.php">About Us</a></li>
                <li><a href="gameInvite.php">Game Invite</a></li>
                <li><a href="friendsList.php">Friends List</a></li>
                <div class="userAccountBtn">
                    <li><a href="myProfile.php"><img src="Images/profileIcon.svg" alt="Profile Icon"></a></li>
                </div>
            </ul>
        </nav>
    </header>

    <!-- Profile Container -->
    <div class="profile-container" style="max-width: 1200px; margin: 0 auto; padding: 20px;">

        <!-- Profile Header (Image & Info) -->
        <div class="profile-header" style="display: flex; gap: 20px; align-items: center; margin-bottom: 20px;">
            <!-- Profile Image -->
            <img src="<?php echo htmlspecialchars($user["profilePicture"] ?? 'Images/default-profile.png'); ?>" alt="Profile" class="profile-image" style="width: 150px; height: 150px; border-radius: 50%; object-fit: cover;">
            
            <!-- Profile Info -->
            <div class="profile-info">
                <h2><?php echo htmlspecialchars($user["userName"] ?? "Unknown User"); ?></h2>
                <h3><?php echo ($user["userTypeID"] == 1) ? "Player" : "Trainer"; ?></h3>
            </div>
        </div>

        <!-- Profile Details (Bio & Info Section) -->
        <div class="profile-details" style="display: flex; gap: 40px;">
            <div class="bio-section" style="flex: 1; padding: 20px; border: 1px solid #ddd; border-radius: 8px;">
                <h2>Bio</h2>
                <p><?php echo htmlspecialchars($user["userBio"] ?? "No bio available."); ?></p>
            </div>

            <div class="info-section" style="flex: 1; padding: 20px; border: 1px solid #ddd; border-radius: 8px;">
                <h2>Info</h2>
                <p><strong>First Name:</strong> <span><?php echo htmlspecialchars($user["firstName"] ?? "N/A"); ?></span></p>
                <p><strong>Last Name:</strong> <span><?php echo htmlspecialchars($user["lastName"] ?? "N/A"); ?></span></p>
                <p><strong>Date of Birth:</strong> <span><?php echo htmlspecialchars($user["dateOfBirth"] ?? "N/A"); ?></span></p>
            </div>
        </div>

        <!-- Player Stats Section (Only for Players) -->
        <?php if ($user["userTypeID"] == 1): ?>
        <div class="player-stats" style="margin-top: 20px; padding: 20px; border: 1px solid #ddd; border-radius: 8px;">
            <h2 style="color: #333;">Player Stats</h2>
            <p><strong>Total Games Played:</strong> <?php echo $stats['totalGames']; ?></p>
            <p><strong>Total Points:</strong> <?php echo $stats['totalPoints']; ?> | <strong>Average Points:</strong> <?php echo number_format($stats['avgPoints'], 1); ?></p>
            <p><strong>Total Rebounds:</strong> <?php echo $stats['totalRebounds']; ?> | <strong>Average Rebounds:</strong> <?php echo number_format($stats['avgRebounds'], 1); ?></p>
            <p><strong>Total Assists:</strong> <?php echo $stats['totalAssists']; ?> | <strong>Average Assists:</strong> <?php echo number_format($stats['avgAssists'], 1); ?></p>
            <p><strong>Total Steals:</strong> <?php echo $stats['totalSteals']; ?> | <strong>Average Steals:</strong> <?php echo number_format($stats['avgSteals'], 1); ?></p>
            <p><strong>Total Blocks:</strong> <?php echo $stats['totalBlocks']; ?> | <strong>Average Blocks:</strong> <?php echo number_format($stats['avgBlocks'], 1); ?></p>
            <p><strong>Total Turnovers:</strong> <?php echo $stats['totalTurnovers']; ?> | <strong>Average Turnovers:</strong> <?php echo number_format($stats['avgTurnovers'], 1); ?></p>
            <p><strong>Total Minutes Played:</strong> <?php echo $stats['totalMinutes']; ?> | <strong>Average Minutes Played:</strong> <?php echo number_format($stats['avgMinutes'], 1); ?></p>
        </div>
        <?php endif; ?>

        <!-- Add Stats Button -->
        <div class="profile-actions" style="margin-top: 20px;">
            <form method="POST">
                <button type="submit" name="action" value="addStats" class="add-stats-btn" style="padding: 10px 20px; background-color: #007BFF; color: white; border: none; border-radius: 5px; cursor: pointer;">Add Game Stats</button>
            </form>
        </div>

        <!-- Trainer Info Section (Only for Trainers) -->
        <?php if ($user["userTypeID"] == 2): ?>
        <div class="trainer-info" style="margin-top: 20px; padding: 20px; border: 1px solid #ddd; border-radius: 8px;">
            <h2>Trainer Information</h2>
            <p><strong>Specialty:</strong> <?php echo htmlspecialchars($user["specialty"] ?? "Not Specified"); ?></p>
            <p><strong>Experience:</strong> <?php echo htmlspecialchars($user["experienceYears"] ?? "Not Specified"); ?> years</p>
            <p><strong>Background:</strong> <?php echo htmlspecialchars($user["background"] ?? "Not Specified"); ?></p>
            <p><strong>Availability:</strong> <?php echo htmlspecialchars($user["availability"] ?? "Not Specified"); ?></p>
            <p><strong>Hourly Rate:</strong> $<?php echo htmlspecialchars($user["hourlyRate"] ?? "N/A"); ?></p>
            <p><strong>Social Media Links:</strong> <?php echo htmlspecialchars($user["socialMediaLinks"] ?? "Not Specified"); ?></p>
        </div>
        <?php endif; ?>

    </div>

</body>
</html>


<?php
// Close the database connection
mysqli_close($con);
?>
