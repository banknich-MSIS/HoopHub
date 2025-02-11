<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start(); // Start session (only once)

// Check if user is logged in
if (!isset($_SESSION['user'])) {
    header("Location: login.php"); // Redirect to the login page if not logged in
    exit();
}

// Ensure session contains userID
if (is_array($_SESSION['user'])) {
    $loggedInUserID = $_SESSION['user']['userID']; // Get userID
} else {
    die("Session error: Invalid session format."); // Debugging fallback in case of errors 
}

// Connecting to the Team 44 database
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die("Couldn't connect to database: " . mysqli_connect_error());
}

// Get the userID from the URL
$userID = isset($_GET["userID"]) ? intval($_GET["userID"]) : 0;
$user = null; // Store profile info
$friendshipStatus = null; // Store friendship status

// Query to fetch the user's profile data
if ($userID > 0) {
    $sql = "SELECT userName, firstName, lastName, userTypeID, userBio, profilePicture, dateOfBirth FROM User WHERE userID = ?";
    $stmt = mysqli_prepare($con, $sql);
    mysqli_stmt_bind_param($stmt, "i", $userID);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
}

// Check friendship status between logged-in user and profile user
if ($userID > 0 && $userID != $loggedInUserID) {
    $sql = "SELECT status FROM Friendship 
            WHERE (userID1 = ? AND userID2 = ?) 
            OR (userID1 = ? AND userID2 = ?)";
    $stmt = mysqli_prepare($con, $sql);
    mysqli_stmt_bind_param($stmt, "iiii", $loggedInUserID, $userID, $userID, $loggedInUserID);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $friendship = mysqli_fetch_assoc($result);
    $friendshipStatus = $friendship['status'] ?? null;
    mysqli_stmt_close($stmt);
}

// Handle friend request actions when form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["action"])) {
    $action = $_POST["action"];

    if ($action == "send") {
        // Send a friend request
        $sql = "INSERT INTO Friendship (userID1, userID2, status, creationDate) VALUES (?, ?, 'pending', CURDATE())";
        $stmt = mysqli_prepare($con, $sql);
        mysqli_stmt_bind_param($stmt, "ii", $loggedInUserID, $userID);
    } elseif ($action == "cancel") {
        // Cancel a pending request
        $sql = "DELETE FROM Friendship WHERE userID1 = ? AND userID2 = ? AND status = 'pending'";
        $stmt = mysqli_prepare($con, $sql);
        mysqli_stmt_bind_param($stmt, "ii", $loggedInUserID, $userID);
    } elseif ($action == "accept") {
        // Accept a friend request
        $sql = "UPDATE Friendship SET status = 'accepted' WHERE userID1 = ? AND userID2 = ? AND status = 'pending'";
        $stmt = mysqli_prepare($con, $sql);
        mysqli_stmt_bind_param($stmt, "ii", $userID, $loggedInUserID);
    } elseif ($action == "decline") {
        // Decline a friend request
        $sql = "DELETE FROM Friendship WHERE userID1 = ? AND userID2 = ? AND status = 'pending'";
        $stmt = mysqli_prepare($con, $sql);
        mysqli_stmt_bind_param($stmt, "ii", $userID, $loggedInUserID);
    }

    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    // Refresh the page after performing an action
    header("Location: viewProfile.php?userID=$userID");
    exit();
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
            <li><a href="home.php"><img src="Images\HoopHubLogo.PNG" alt="Logo"></a></li>
            <li><a href="courtSearch.php">Find Courts</a></li>
            <li><a href="community.php">Community</a></li>
            <li><a href="userSearch.php">User Search</a></li>
            <li><a href="aboutUs.php">About Us</a></li>
            <!-- Temporary links just for testing --> 
            <li><a href="userSearch.php">Game Invite</a></li>
            <li><a href="aboutUs.php">About Us</a></li>
        </ul>
    </nav>
</header>

<!-- Profile container with user details -->
<div class="profile-container">
    <div class="profile-header">
        <!-- Displays the user's profile picture -->
        <img src="<?php echo htmlspecialchars($user["profilePicture"] ?? 'Images/default-profile.png'); ?>" alt="Profile" class="profile-image">

        <!-- Username and player type -->
        <div class="profile-info">
            <h2><?php echo htmlspecialchars($user["userName"] ?? "Unknown User"); ?></h2>
            <h3><?php echo ($user["userTypeID"] == 1) ? "Player" : "Trainer"; ?></h3>
        </div>

        <!-- Follow & Stats buttons (aligned to the right) -->
        <div class="profile-actions">
            <?php if ($userID != $loggedInUserID): ?>
                <form method="POST">
                    <input type="hidden" name="profileUserID" value="<?php echo $userID; ?>">
                    <!-- depending on the relationship between the two users, the different buttons will appear --> 
                    <!-- The buttons include send, cancel, accept, decline --> 
                    <?php if (!$friendshipStatus): ?>
                        <button type="submit" name="action" value="send" class="follow-btn">Request Friend</button>
                    <?php elseif ($friendshipStatus == 'pending' && $loggedInUserID < $userID): ?>
                        <button type="submit" name="action" value="cancel" class="follow-btn">Pending (Cancel Request)</button>
                    <?php elseif ($friendshipStatus == 'pending' && $loggedInUserID > $userID): ?>
                        <button type="submit" name="action" value="accept" class="follow-btn">Accept</button>
                        <button type="submit" name="action" value="decline" class="follow-btn">Decline</button>
                    <?php elseif ($friendshipStatus == 'accepted'): ?>
                        <button class="follow-btn" disabled>Friends</button>
                    <?php endif; ?>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <!-- Profile details section -->
    <div class="profile-details">
        <div class="bio-section">
            <h2>Bio</h2>
            <p><?php echo htmlspecialchars($user["userBio"] ?? "No bio available."); ?></p>
        </div>

        <div class="info-section">
            <p><strong>First Name:</strong> <?php echo htmlspecialchars($user["firstName"] ?? "N/A"); ?></p>
            <p><strong>Last Name:</strong> <?php echo htmlspecialchars($user["lastName"] ?? "N/A"); ?></p>
            <p><strong>Date of Birth:</strong> <?php echo htmlspecialchars($user["dateOfBirth"] ?? "N/A"); ?></p>
        </div>
    </div>
</div>

</body>
</html>
