<?php
// Connecting to the Team 44 database
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) { die("Couldn't connect to database: " . mysqli_connect_error()); }

// Get the userID from the URL
$userID = isset($_GET["userID"]) ? intval($_GET["userID"]) : 0;
$user = null; //this is to stoe the user's profile info


//query to fetch the users data for the page 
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

<!-- this section displays all the users information -->
<div class="profile-container" id="profile-container">
    <div class="profile-header">
        <!-- Displays the users profile picture-->
        <img src="<?php echo htmlspecialchars($user["profilePicture"]); ?>" alt="Profile" class="profile-image">

            <!-- Display username -->
            <h2><?php echo htmlspecialchars($user["userName"] ?? "Unknown User"); ?></h2>
            <!-- Display player type (Player or Trainer) -->
            <h3><?php echo ($user["userTypeID"] == 1) ? "Player" : "Trainer"; ?></h3>
        </div>
        <div class="profile-actions">
            <button class="follow-btn">Follow</button>
            <button class="stats-btn">View Detailed Stats</button>
        </div>
    </div>

    <!-- Profile details section -->
    <div class="profile-details">
        <div class="bio-section">
            <!-- User bio section -->
            <h2>Bio</h2>
            <p><?php echo htmlspecialchars($user["userBio"] ?? "No bio available."); ?></p>
        </div>
        <!-- Other user information is displayed in this section... -->
        <div class="info-section">
            <p><strong>First Name:</strong> <?php echo htmlspecialchars($user["firstName"] ?? "N/A"); ?></p>
            <p><strong>Last Name:</strong> <?php echo htmlspecialchars($user["lastName"] ?? "N/A"); ?></p>
            <p><strong>Date of Birth:</strong> <?php echo htmlspecialchars($user["dateOfBirth"] ?? "N/A"); ?></p>
        </div>
    </div>
</div>

</body>
</html>
