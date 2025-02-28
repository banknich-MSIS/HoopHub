<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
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
    die("Error: Invalid user session.");
}

// Handle friend removal before rendering any HTML
if (isset($_GET['removeFriend'])) {
    $friendID = intval($_GET['removeFriend']);

    $con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
    if ($con) {
        $sql = "DELETE FROM Friendship WHERE (userID1 = ? AND userID2 = ?) OR (userID1 = ? AND userID2 = ?)";
        $stmt = mysqli_prepare($con, $sql);
        mysqli_stmt_bind_param($stmt, "iiii", $loggedInUserID, $friendID, $friendID, $loggedInUserID);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        mysqli_close($con);
    }

    header("Location: friendsList.php");
    exit();
}

// Connecting to the database
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) { 
    die("Couldn't connect to database: " . mysqli_connect_error()); 
}

// Check filter option
$filter = isset($_GET['filter']) ? $_GET['filter'] : "all";

// Fetch friends with their active/inactive status
$sql = "SELECT u.userID, u.userName, u.profilePicture, 
               CASE WHEN ap.userID IS NOT NULL THEN 'active' ELSE 'inactive' END AS status,
               c.name AS courtName
        FROM Friendship f
        JOIN User u ON (u.userID = f.userID1 OR u.userID = f.userID2)
        LEFT JOIN ActivePlayers ap ON u.userID = ap.userID
        LEFT JOIN Court c ON ap.courtID = c.courtID
        WHERE (f.userID1 = ? OR f.userID2 = ?) 
        AND f.status = 'accepted' 
        AND u.userID != ?";

if ($filter === "online") {
    $sql .= " AND ap.userID IS NOT NULL"; // Only get active friends
} elseif ($filter === "offline") {
    $sql .= " AND ap.userID IS NULL"; // Only get inactive friends
}

$stmt = mysqli_prepare($con, $sql);
mysqli_stmt_bind_param($stmt, "iii", $loggedInUserID, $loggedInUserID, $loggedInUserID);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$friends = [];
while ($row = mysqli_fetch_assoc($result)) {
    $friends[] = $row;
}

mysqli_stmt_close($stmt);
mysqli_close($con);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hoop Hub - Friends List</title>
    <link rel="icon" type="image/x-icon" href="Images/Icons/hoopHubBallLogo.svg">
    <link href="styles2.css" rel="stylesheet">
</head>
<body>

<header>
    <nav>
        <div class="mobile-nav">
            <div class="hamburger" onclick="toggleNav()">☰</div>
            <div class="hoop-hub-text">
                <a href="home.php"><img src="Images/Icons/hoopHubBallLogo.svg" alt="HoopHub Logo">Hoop Hub</a>
            </div>
            <div class="user-icon">
                <a href="myProfile.php"><img src="Images/Icons/profileIcon.svg" alt="User Icon"></a>
            </div>
        </div>
    </nav>
</header>

<main class="main-content">
    <h1>Friends List</h1>

    <!-- FILTER FORM -->
    <form method="GET" action="friendsList.php" class="filter-container">
        <label>
            <input type="radio" name="filter" value="all" <?php echo ($filter === "all") ? "checked" : ""; ?>> Show All
        </label>
        <label>
            <input type="radio" name="filter" value="online" <?php echo ($filter === "online") ? "checked" : ""; ?>> Show Online Only
        </label>
        <label>
            <input type="radio" name="filter" value="offline" <?php echo ($filter === "offline") ? "checked" : ""; ?>> Show Offline Only
        </label>
        <button type="submit">Apply Filters</button>
    </form>

    <div class="results">
        <h3>Your Friends</h3>
        <div class="results-container">
            <?php if (!empty($friends)): ?>
                <?php foreach ($friends as $friend): ?>
                    <div class="user-result">
                        <img src="Images/Icons/profileIcon.svg" alt="Profile" class="profile-pic">
                        <div class="user-info">
                            <p class="username">
                                <a href="viewProfile.php?userID=<?php echo $friend['userID']; ?>">
                                    <?php echo htmlspecialchars($friend['userName']); ?>
                                </a>
                            </p>
                            <p class="user-status">
                                <?php if ($friend['status'] === 'active'): ?>
                                    <span class="status-circle active"></span>
                                    <span class="status-text green">Active at <?php echo htmlspecialchars($friend['courtName']); ?></span>
                                <?php else: ?>
                                    <span class="status-circle inactive"></span>
                                    <span class="status-text red">Inactive</span>
                                <?php endif; ?>
                            </p>
                        </div>
                        <div class="user-actions">
                            <button class="remove-friend-btn" onclick="confirmRemove(<?php echo $friend['userID']; ?>)">Remove Friend</button>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p>No friends match this filter.</p>
            <?php endif; ?>
        </div>
    </div>
</main>

<footer>
    <div class="footer-bottom">
        <p>&copy; 2024 Hoop Hub. All rights reserved.</p>
    </div>
</footer>

</body>
</html>