<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

// Check if user is logged in
if (!isset($_SESSION['user'])) {
    die("Error: User session is not set. Please log in.");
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
        $_SESSION['user'] = ['userID' => $loggedInUserID]; // Store properly in session
    } else {
        die("Error: No user found with this email.");
    }
} else {
    die("Session error: Invalid session format.");
}

// Check if the logged-in user ID is valid
if (!$loggedInUserID) {
    die("Error: Invalid logged-in user ID.");
}

// Get the userID from the URL
$userID = isset($_GET["userID"]) ? intval($_GET["userID"]) : 0;

if ($userID <= 0) {
    die("Error: Invalid or missing user ID in the URL.");
}

// Connect to the database
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die("Couldn't connect to database: " . mysqli_connect_error());
}

// Fetch user details
$sql = "SELECT userName, firstName, lastName, userTypeID, userBio, profilePicture, dateOfBirth FROM User WHERE userID = ?";
$stmt = mysqli_prepare($con, $sql);
mysqli_stmt_bind_param($stmt, "i", $userID);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$user) {
    die("Error: User not found.");
}

// Check friendship status
$friendshipStatus = null;
$sql = "SELECT status FROM Friendship WHERE (userID1 = ? AND userID2 = ?) OR (userID1 = ? AND userID2 = ?)";
$stmt = mysqli_prepare($con, $sql);
mysqli_stmt_bind_param($stmt, "iiii", $loggedInUserID, $userID, $userID, $loggedInUserID);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$friendship = mysqli_fetch_assoc($result);
$friendshipStatus = $friendship['status'] ?? null;
mysqli_stmt_close($stmt);

// Handle friend request actions
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["action"])) {
    $action = $_POST["action"];

    if ($action == "send") {
        $sql = "INSERT INTO Friendship (userID1, userID2, status, creationDate) VALUES (?, ?, 'pending', CURDATE())";
    } elseif ($action == "cancel") {
        $sql = "DELETE FROM Friendship WHERE userID1 = ? AND userID2 = ? AND status = 'pending'";
    } elseif ($action == "accept") {
        $sql = "UPDATE Friendship SET status = 'accepted' WHERE userID1 = ? AND userID2 = ? AND status = 'pending'";
    } elseif ($action == "decline") {
        $sql = "DELETE FROM Friendship WHERE userID1 = ? AND userID2 = ? AND status = 'pending'";
    }

    if ($sql) {
        $stmt = mysqli_prepare($con, $sql);
    
        // Define the correct parameter values
        $param1 = $loggedInUserID;
        $param2 = $userID;
    
        if ($action == "accept" || $action == "decline") {
            $param1 = $userID;
            $param2 = $loggedInUserID;
        }
    
        mysqli_stmt_bind_param($stmt, "ii", $param1, $param2);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
    
    header("Location: viewProfile.php?userID=$userID");
    exit();
}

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

<div class="profile-container">
    <div class="profile-header">
        <img src="<?php echo htmlspecialchars($user["profilePicture"] ?? 'Images/default-profile.png'); ?>" alt="Profile" class="profile-image">
        <div class="profile-info">
            <h2><?php echo htmlspecialchars($user["userName"] ?? "Unknown User"); ?></h2>
            <h3><?php echo ($user["userTypeID"] == 1) ? "Player" : "Trainer"; ?></h3>
        </div>

        <div class="profile-actions">
            <?php if ($userID != $loggedInUserID): ?>
                <form method="POST">
                    <input type="hidden" name="profileUserID" value="<?php echo $userID; ?>">

                    <?php if (!$friendshipStatus): ?>
                        <!-- No friendship exists, show "Request Friend" -->
                        <button type="submit" name="action" value="send">Request Friend</button>

                    <?php elseif ($friendshipStatus == 'pending'): ?>
                        <?php
                        // Check who sent the request
                        $sql = "SELECT userID1 FROM Friendship WHERE (userID1 = ? AND userID2 = ?) OR (userID1 = ? AND userID2 = ?)";
                        $stmt = mysqli_prepare($con, $sql);
                        mysqli_stmt_bind_param($stmt, "iiii", $loggedInUserID, $userID, $userID, $loggedInUserID);
                        mysqli_stmt_execute($stmt);
                        $result = mysqli_stmt_get_result($stmt);
                        $friendshipData = mysqli_fetch_assoc($result);
                        mysqli_stmt_close($stmt);

                        $requestSender = $friendshipData['userID1'];

                        if ($requestSender == $loggedInUserID): ?>
                            <!-- If YOU sent the request, show "Pending (Cancel Request)" -->
                            <button type="submit" name="action" value="cancel">Pending (Cancel Request)</button>
                        <?php else: ?>
                            <!-- If THEY sent the request, show "Accept / Decline" -->
                            <button type="submit" name="action" value="accept">Accept</button>
                            <button type="submit" name="action" value="decline">Decline</button>
                        <?php endif; ?>

                    <?php elseif ($friendshipStatus == 'accepted'): ?>
                        <!-- Already friends -->
                        <button disabled>Friends</button>

                    <?php endif; ?>
                </form>
            <?php endif; ?>
        </div>
    </div>


    <div class="profile-details">
        <div class="bio-section">
            <h2>Bio</h2>
            <p><?php echo htmlspecialchars($user["userBio"] ?? "No bio available."); ?></p>
        </div>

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
