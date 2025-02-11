<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start(); // Start session (only once)

// Check if user is logged in
if (!isset($_SESSION['user'])) {
    die("Error: User session is not set. Please log in.");
}

// Check if the session contains an email instead of user data
if (is_string($_SESSION['user']) && filter_var($_SESSION['user'], FILTER_VALIDATE_EMAIL)) {
    // User session only contains an email, so we need to fetch their userID from the database
    $userEmail = $_SESSION['user'];

    // Connect to the database
    $con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
    if (!$con) {
        die("Couldn't connect to database: " . mysqli_connect_error());
    }

    // Query to get userID based on email
    $sql = "SELECT userID FROM User WHERE email = ?";
    $stmt = mysqli_prepare($con, $sql);
    mysqli_stmt_bind_param($stmt, "s", $userEmail);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $userData = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    if ($userData) {
        $loggedInUserID = intval($userData['userID']); // Now we have the correct userID
    } else {
        die("Error: No user found with this email. Please check your login system.");
    }
} elseif (is_array($_SESSION['user']) && isset($_SESSION['user']['userID'])) {
    $loggedInUserID = intval($_SESSION['user']['userID']); // Ensure valid integer
} elseif (is_numeric($_SESSION['user'])) {
    $loggedInUserID = intval($_SESSION['user']); // If stored as just an ID
} else {
    die("Session error: Invalid session format. Debug: " . print_r($_SESSION, true));
}

// Debugging: Check if session userID is correctly set
if ($loggedInUserID <= 0) {
    die("Error: Invalid logged-in user ID. Debug: " . print_r($_SESSION, true));
}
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
            <li><a href="home.php"><img src="Images/HoopHubLogo.PNG" alt="Logo"></a></li>
            <li><a href="courtSearch.php">Find Courts</a></li>
            <li><a href="community.php">Community</a></li>
            <li><a href="userSearch.php">User Search</a></li>
            <li><a href="aboutUs.php">About Us</a></li>
        </ul>
    </nav>
</header>

<!-- Profile container with user details -->
<div class="profile-container">
    <div class="profile-header">
        <img src="<?php echo htmlspecialchars($user["profilePicture"] ?? 'Images/default-profile.png'); ?>" alt="Profile" class="profile-image">
        <div class="profile-info">
            <h2><?php echo htmlspecialchars($user["userName"] ?? "Unknown User"); ?></h2>
            <h3><?php echo ($user["userTypeID"] == 1) ? "Player" : "Trainer"; ?></h3>
        </div>

        <!-- Friend Request Button Section -->
        <div class="profile-actions">
            <?php if ($userID != $loggedInUserID): ?>
                <form method="POST">
                    <input type="hidden" name="profileUserID" value="<?php echo $userID; ?>">
                    <?php if (!$friendshipStatus): ?>
                        <button type="submit" name="action" value="send" class="follow-btn">Request Friend</button>
                    <?php elseif ($friendshipStatus == 'pending'): ?>
                        <button type="submit" name="action" value="cancel" class="follow-btn">Cancel Request</button>
                    <?php elseif ($friendshipStatus == 'accepted'): ?>
                        <button class="follow-btn" disabled>Friends</button>
                    <?php endif; ?>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <!-- Profile Details Section -->
    <div class="profile-details">
        <!-- Bio Section -->
        <div class="bio-section">
            <h2>Bio</h2>
            <p><?php echo htmlspecialchars($user["userBio"] ?? "No bio available."); ?></p>
        </div>

        <!-- User Info Section -->
        <div class="info-section">
            <h2>Info</h2>
            <p><strong>First Name:</strong> <?php echo htmlspecialchars($user["firstName"] ?? "N/A"); ?></p>
            <p><strong>Last Name:</strong> <?php echo htmlspecialchars($user["lastName"] ?? "N/A"); ?></p>
            <p><strong>Date of Birth:</strong> <?php echo htmlspecialchars($user["dateOfBirth"] ?? "N/A"); ?></p>
        </div>
    </div>
</div>

</body>
</html>
