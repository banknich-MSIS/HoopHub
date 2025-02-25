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

// Handle friend request actions (if any)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["action"])) {
    $action = $_POST["action"];

    // In this case, there won't be any action for friend requests in the 'myProfile.php'
    // because it's the logged-in user's profile.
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

        <!-- User Details (Editable by the user) -->
        <div class="user-details">
            <h3>About Me</h3>
            <p><strong>First Name:</strong> <?php echo htmlspecialchars($user["firstName"] ?? 'N/A'); ?></p>
            <p><strong>Last Name:</strong> <?php echo htmlspecialchars($user["lastName"] ?? 'N/A'); ?></p>
            <p><strong>Bio:</strong> <?php echo htmlspecialchars($user["userBio"] ?? 'N/A'); ?></p>
            <p><strong>Date of Birth:</strong> <?php echo htmlspecialchars($user["dateOfBirth"] ?? 'N/A'); ?></p>
            
            <?php if ($user["userTypeID"] == 2): ?>
                <h3>Trainer Details</h3>
                <p><strong>Specialty:</strong> <?php echo htmlspecialchars($user["specialty"] ?? 'N/A'); ?></p>
                <p><strong>Experience:</strong> <?php echo htmlspecialchars($user["experienceYears"] ?? 'N/A'); ?> years</p>
                <p><strong>Background:</strong> <?php echo htmlspecialchars($user["background"] ?? 'N/A'); ?></p>
                <p><strong>Availability:</strong> <?php echo htmlspecialchars($user["availability"] ?? 'N/A'); ?></p>
                <p><strong>Hourly Rate:</strong> $<?php echo htmlspecialchars($user["hourlyRate"] ?? 'N/A'); ?></p>
                <p><strong>Social Media Links:</strong> <?php echo htmlspecialchars($user["socialMediaLinks"] ?? 'N/A'); ?></p>
            <?php endif; ?>
        </div>

        <!-- Action Buttons -->
        <div class="action-buttons">
            <a href="editProfile.php" class="edit-btn">Edit Profile</a>
            <a href="changePassword.php" class="change-password-btn">Change Password</a>
        </div>
    </div>

</body>
</html>


<?php
// Close the database connection
mysqli_close($con);
?>
