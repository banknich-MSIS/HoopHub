<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php"); // Redirect to login if not logged in
    exit();
}

// Connecting to the Team 44 database
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) { die("Couldn't connect to database: " . mysqli_connect_error()); }

// Get the userID from the URL
$userID = isset($_GET["userID"]) ? intval($_GET["userID"]) : 0;
$user = null; // This is to store the user's profile info

// Query to fetch the user's data for the page
if ($userID > 0) {
    $sql = "SELECT userName, firstName, lastName, userTypeID, userBio, profilePicture, dateOfBirth FROM User WHERE userID = ?";
    $stmt = mysqli_prepare($con, $sql);
    mysqli_stmt_bind_param($stmt, "i", $userID);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);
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
    <title>Hoop Hub - View Profile</title>
    <link href="styles.css" rel="stylesheet">
</head>
<body>

<!-- Header contains navbar with website links -->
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
<!--
            <li class="dropdown">
                <a href="project.php">Statistics <span class="arrow"></span></a>
                <ul class="dropdown-menu">
                <li><a href="team.php">My Stats</a></li>
                <li><a href="team.php">Team Stats</a></li>
                <li><a href="team.php">Record New Game</a></li>
-->
</header>

<!-- Profile container with user details -->
<div class="profile-container" id="profile-container">
    <div class="profile-header">
        <!-- Displays the user's profile picture -->
        <img src="<?php echo htmlspecialchars($user["profilePicture"]); ?>" alt="Profile" class="profile-image">

        <!-- Username and player type -->
        <div class="profile-info">
            <h2><?php echo htmlspecialchars($user["userName"] ?? "Unknown User"); ?></h2>
            <h3><?php echo ($user["userTypeID"] == 1) ? "Player" : "Trainer"; ?></h3>
        </div>

        <!-- Follow & Stats buttons (aligned to the right) -->
        <div class="profile-actions">
            <button class="follow-btn">Follow</button>
            <button class="stats-btn">View Detailed Stats</button>
        </div>
    </div>

    <!-- Profile details section (Bio on the left, Info on the right) -->
    <div class="profile-details">
        <!-- User bio section -->
        <div class="bio-section">
            <h2>Bio</h2>
            <p><?php echo htmlspecialchars($user["userBio"] ?? "No bio available."); ?></p>
        </div>

        <!-- Other user information section -->
        <div class="info-section">
            <p><strong>First Name:</strong> <span><?php echo htmlspecialchars($user["firstName"] ?? "N/A"); ?></span></p>
            <p><strong>Last Name:</strong> <span><?php echo htmlspecialchars($user["lastName"] ?? "N/A"); ?></span></p>
            <p><strong>Date of Birth:</strong> <span><?php echo htmlspecialchars($user["dateOfBirth"] ?? "N/A"); ?></span></p>
        </div>
    </div>
</div>

</body>
</html>
