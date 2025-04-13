<?php
session_start();

// Initialize loggedInUserID as null
$loggedInUserID = null;

// Check if the user is logged in
if (isset($_SESSION['user'])) {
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
        }
    }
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
$sql = "SELECT U.userName, U.firstName, U.lastName, U.userTypeID, 
               U.userBio, U.profilePicture, U.dateOfBirth, 
               T.specialty, T.experienceYears, T.background, T.availability, 
               T.hourlyRate, T.socialMediaLinks
        FROM User U
        LEFT JOIN Trainer T ON U.userID = T.userID
        WHERE U.userID = ?";

$stmt = mysqli_prepare($con, $sql);
mysqli_stmt_bind_param($stmt, "i", $userID);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$user) {
    die("Error: User not found.");
}

// Fetch player stats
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
mysqli_stmt_bind_param($stmt, "i", $userID);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$stats = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

// Fetch game logs
$sql = "SELECT statDate, gameType, points, rebounds, assists, steals, blocks, turnovers, minutesPlayed, fieldGoalAttempts, fieldGoalsMade, threePointAttempts, threePointsMade, freeThrowAttempts, freeThrowsMade
        FROM PlayerStat
        WHERE userID = ?
        ORDER BY statDate DESC";
$stmt = mysqli_prepare($con, $sql);
mysqli_stmt_bind_param($stmt, "i", $userID);
mysqli_stmt_execute($stmt);
$gameLogs = mysqli_stmt_get_result($stmt);
mysqli_stmt_close($stmt);

// Ensure all stats default to 0 if NULL
$stats = array_map(fn($value) => $value ?? 0, $stats);

// Check friendship status if logged in
$friendshipStatus = null;
if ($loggedInUserID) {
    $sql = "SELECT status, userID1 FROM Friendship WHERE (userID1 = ? AND userID2 = ?) OR (userID1 = ? AND userID2 = ?)";
    $stmt = mysqli_prepare($con, $sql);
    mysqli_stmt_bind_param($stmt, "iiii", $loggedInUserID, $userID, $userID, $loggedInUserID);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $friendship = mysqli_fetch_assoc($result);
    $friendshipStatus = $friendship['status'] ?? null;
    $requestSender = $friendship['userID1'] ?? null;
    mysqli_stmt_close($stmt);
}

// Handle friend request actions if logged in
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["action"]) && $loggedInUserID) {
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

// Fetch reviews for trainers
$reviews = [];
if ($user["userTypeID"] == 2) {
    $sql = "SELECT R.reviewID, R.userID, U.userName, R.description, R.rating, R.time
        FROM Review R
        JOIN User U ON R.userID = U.userID
        WHERE R.userID = ?
        ORDER BY R.time DESC";

    $stmt = mysqli_prepare($con, $sql);
    mysqli_stmt_bind_param($stmt, "i", $userID);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $reviews = mysqli_fetch_all($result, MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);

    // Get the average rating
    $sql = "SELECT AVG(rating) as avgRating FROM Review WHERE userID = ?";
    $stmt = mysqli_prepare($con, $sql);
    mysqli_stmt_bind_param($stmt, "i", $userID);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $ratingData = mysqli_fetch_assoc($result);
    $averageRating = number_format($ratingData["avgRating"] ?? 0, 1);
    mysqli_stmt_close($stmt);
}
// age for viewing profile
function calculateAge($dob)
{
    if (empty($dob) || $dob === "N/A") {
        return "N/A";
    }

    // Create DateTime objects for DOB and today's date
    $dobDate = new DateTime($dob);
    $today = new DateTime();

    // Calculate the difference
    $age = $today->diff($dobDate);

    // Return the years part of the difference
    return $age->y;
}

// Calculate the age
$age = calculateAge($user["dateOfBirth"] ?? "N/A");
// Check if the user is favorited by the logged-in user and is a friend
$isFavorited = false;
$favoriteIcon = 'Images/Icons/favoriteEmptyStar.svg'; // Default empty star
$canFavorite = false; // Flag to determine if favoriting is allowed

if ($loggedInUserID && $userID != $loggedInUserID) {
    // Check if users are friends (accepted friendship)
    $sql = "SELECT friendshipID FROM Friendship 
            WHERE ((userID1 = ? AND userID2 = ?) OR (userID1 = ? AND userID2 = ?))
            AND status = 'accepted'";
    $stmt = mysqli_prepare($con, $sql);
    mysqli_stmt_bind_param($stmt, "iiii", $loggedInUserID, $userID, $userID, $loggedInUserID);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $canFavorite = mysqli_num_rows($result) > 0;
    mysqli_stmt_close($stmt);

    if ($canFavorite) {
        // Check if this user is favorited
        $sql = "SELECT favoriteID FROM Favorite 
                WHERE userID = ? AND targetID = ? 
                AND targetType IN ('friend', 'trainer')";
        $stmt = mysqli_prepare($con, $sql);
        mysqli_stmt_bind_param($stmt, "ii", $loggedInUserID, $userID);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $isFavorited = mysqli_num_rows($result) > 0;
        mysqli_stmt_close($stmt);

        // Check if the user is checked into any court (online)
        $sql = "SELECT courtID FROM ActivePlayers WHERE userID = ?";
        $stmt = mysqli_prepare($con, $sql);
        mysqli_stmt_bind_param($stmt, "i", $userID);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $isOnline = mysqli_num_rows($result) > 0;
        mysqli_stmt_close($stmt);

        // Set the appropriate icon
        if ($isFavorited) {
            $favoriteIcon = $isOnline ? 'Images/Icons/favoriteOnlineStar.svg' : 'Images/Icons/favoriteOfflineStar.svg';
        }
    }
}

// Handle favorite toggle
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["favorite_action"])) {
    // Verify friendship exists before processing
    $sql = "SELECT friendshipID FROM Friendship 
            WHERE ((userID1 = ? AND userID2 = ?) OR (userID1 = ? AND userID2 = ?))
            AND status = 'accepted'";
    $stmt = mysqli_prepare($con, $sql);
    mysqli_stmt_bind_param($stmt, "iiii", $loggedInUserID, $userID, $userID, $loggedInUserID);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $canFavorite = mysqli_num_rows($result) > 0;
    mysqli_stmt_close($stmt);

    if ($canFavorite) {
        $action = $_POST["favorite_action"];

        if ($action == "add") {
            // Add to favorites
            $targetType = ($user["userTypeID"] == 1) ? "friend" : "trainer";
            $sql = "INSERT INTO Favorite (userID, targetID, targetType) VALUES (?, ?, ?)";
            $stmt = mysqli_prepare($con, $sql);
            mysqli_stmt_bind_param($stmt, "iis", $loggedInUserID, $userID, $targetType);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        } elseif ($action == "remove") {
            // Remove from favorites
            $sql = "DELETE FROM Favorite WHERE userID = ? AND targetID = ? AND targetType IN ('friend', 'trainer')";
            $stmt = mysqli_prepare($con, $sql);
            mysqli_stmt_bind_param($stmt, "ii", $loggedInUserID, $userID);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
    }

    // Refresh the page to update the icon
    header("Location: viewProfile.php?userID=$userID");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hoop Hub - View Profile</title>
    <link rel="icon" type="image/x-icon" href="Images\Icons\hoopHubBallLogo.svg">
    <link rel="apple-touch-icon" href="Images\Icons\HoopHubBallIphoneIcon.png">
    <link href="styles.css" rel="stylesheet">
</head>
<style>
    .main-content {
        background-color: #551144;
    }

    .favorite-star {
        position: absolute;
        top: 20px;
        right: 20px;
    }

    .favorite-btn {
        background: none;
        border: none;
        cursor: pointer;
        padding: 0;
    }

    .favorite-icon {
        width: 30px;
        height: 30px;
        transition: transform 0.2s;
    }

    .favorite-btn:hover .favorite-icon {
        transform: scale(1.2);
    }

    .profile-header {
        position: relative;
    }
</style>

<body>
    <header>
        <nav>
            <!-- Mobile-Specific Elements -->
            <div class="mobile-nav">
                <div class="overlay" id="overlay"></div>
                <!-- Hamburger Menu Icon -->
                <div class="hamburger">☰</div>

                <!-- HoopHub Text (Centered) -->
                <div class="hoop-hub-text">
                    <a href="home.php"><img src="Images/Icons/hoopHubBallLogo.svg" alt="HoopHub Logo">Hoop Hub</a>
                </div>

                <!-- User Icon -->
                <div class="user-icon">
                    <a href="myProfile.php"><img src="Images/Icons/profileIcon.svg" alt="User Icon"></a>
                </div>
            </div>

            <!-- Navbar Links -->
            <ul id="nav-links">
                <li>
                    <a href="home.php" class="hoop-hub-button">
                        <span class="icon"><img src="Images/Icons/hoopHubBallLogo.svg" alt="HoopHub Logo"></span>
                        <span class="text">Home</span>
                    </a>
                </li>
                <li><a href="courtSearch.php">Find Courts</a></li>
                <li><a href="community.php">Community</a></li>
                <li><a href="events.php">Events</a></li>
                <li><a href="userSearch.php">User Search</a></li>
                <!--<li><a href="gameInvite.php">Games</a></li>-->
                <li><a href="friendsList.php">Friends List</a></li>
                <li>
                    <a href="myProfile.php" class="user-account-button">
                        <span class="icon"><img src="Images/Icons/profileIcon.svg" alt="Profile Icon"></span>
                    </a>
                </li>
            </ul>
        </nav>
    </header>
    <main class="main-content">
        <!-- Profile Container -->
        <div class="profile-container">
            <div class="profile-header">
                <!-- Profile Image -->
                <img src="<?php echo htmlspecialchars($user["profilePicture"] ?? 'Images/Icons/profileIcon.svg'); ?>" alt="Profile" class="profile-image">

                <!-- Profile Info -->
                <div class="profile-info">
                    <h2><?php echo htmlspecialchars($user["userName"] ?? "Unknown User"); ?></h2>
                    <h3><?php echo ($user["userTypeID"] == 1) ? "Player" : "Trainer"; ?></h3>
                </div>

                <!-- Favorite Star - Only show if logged in, viewing someone else, and friends -->
                <?php if ($loggedInUserID && $userID != $loggedInUserID && $canFavorite): ?>
                    <div class="favorite-star">
                        <form method="POST">
                            <?php if ($isFavorited): ?>
                                <button type="submit" name="favorite_action" value="remove" class="favorite-btn">
                                    <img src="<?php echo $favoriteIcon; ?>" alt="Favorite" class="favorite-icon">
                                </button>
                            <?php else: ?>
                                <button type="submit" name="favorite_action" value="add" class="favorite-btn">
                                    <img src="Images/Icons/favoriteEmptyStar.svg" alt="Add to favorites" class="favorite-icon">
                                </button>
                            <?php endif; ?>
                        </form>
                    </div>
                <?php endif; ?>

                <!-- Friend Request Actions -->
                <div class="profile-actions">
                    <?php if ($userID != $loggedInUserID): ?>
                        <?php if ($loggedInUserID): ?>
                            <form method="POST">
                                <?php if (!$friendshipStatus): ?>
                                    <button type="submit" name="action" value="send" class="follow-btn">Request Friend</button>
                                <?php elseif ($friendshipStatus == 'pending' && $requestSender == $loggedInUserID): ?>
                                    <button type="submit" name="action" value="cancel" class="follow-btn">Pending (Cancel Request)</button>
                                <?php elseif ($friendshipStatus == 'pending' && $requestSender != $loggedInUserID): ?>
                                    <button type="submit" name="action" value="accept" class="follow-btn">Accept</button>
                                    <button type="submit" name="action" value="decline" class="follow-btn">Decline</button>
                                <?php elseif ($friendshipStatus == 'accepted'): ?>
                                    <button class="follow-btn" disabled>Friends</button>
                                <?php endif; ?>
                            </form>
                        <?php else: ?>
                            <button onclick="showLoginPopup()" class="follow-btn">Request Friend</button>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Profile Details (Bio & Info Section) -->
            <div class="profile-details">
                <!-- Bio Section -->
                <div class="bio-section">
                    <h2>Bio</h2>
                    <p><?php echo htmlspecialchars($user["userBio"] ?? "No bio available."); ?></p>
                </div>

                <!-- Info Section -->
                <div class="info-section">
                    <h2>Info</h2>
                    <p><strong>First Name:</strong> <span><?php echo htmlspecialchars($user["firstName"] ?? "N/A"); ?></span></p>
                    <p><strong>Last Name:</strong> <span><?php echo htmlspecialchars($user["lastName"] ?? "N/A"); ?></span></p>
                    <p><strong>Age:</strong> <span><?php echo htmlspecialchars($age); ?></span></p>
                </div>
            </div>


            <!-- Player Stats Section -->
            <?php if ($user["userTypeID"] == 1): ?>
                <div class="player-stats" style="color: black;">
                    <h2 style="color: var(--accent-color);">Player Stats</h2>
                    <table>
                        <tr>
                            <td style="padding-right: 20px;"><strong>Total Games Played:</strong></td>
                            <td style="padding-right: 20px;"><?php echo $stats['totalGames']; ?></td>
                        </tr>
                        <tr>
                            <td style="padding-right: 20px;"><strong>Total Points:</strong></td>
                            <td style="padding-right: 20px;"><?php echo $stats['totalPoints']; ?></td>
                            <td style="padding-right: 20px;"><strong>Average Points:</strong></td>
                            <td><?php echo number_format($stats['avgPoints'], 1); ?></td>
                        </tr>
                        <tr>
                            <td style="padding-right: 20px;"><strong>Total Rebounds:</strong></td>
                            <td style="padding-right: 20px;"><?php echo $stats['totalRebounds']; ?></td>
                            <td style="padding-right: 20px;"><strong>Average Rebounds:</strong></td>
                            <td><?php echo number_format($stats['avgRebounds'], 1); ?></td>
                        </tr>
                        <tr>
                            <td style="padding-right: 20px;"><strong>Total Assists:</strong></td>
                            <td style="padding-right: 20px;"><?php echo $stats['totalAssists']; ?></td>
                            <td style="padding-right: 20px;"><strong>Average Assists:</strong></td>
                            <td><?php echo number_format($stats['avgAssists'], 1); ?></td>
                        </tr>
                        <tr>
                            <td style="padding-right: 20px;"><strong>Total Steals:</strong></td>
                            <td style="padding-right: 20px;"><?php echo $stats['totalSteals']; ?></td>
                            <td style="padding-right: 20px;"><strong>Average Steals:</strong></td>
                            <td><?php echo number_format($stats['avgSteals'], 1); ?></td>
                        </tr>
                        <tr>
                            <td style="padding-right: 20px;"><strong>Total Blocks:</strong></td>
                            <td style="padding-right: 20px;"><?php echo $stats['totalBlocks']; ?></td>
                            <td style="padding-right: 20px;"><strong>Average Blocks:</strong></td>
                            <td><?php echo number_format($stats['avgBlocks'], 1); ?></td>
                        </tr>
                        <tr>
                            <td style="padding-right: 20px;"><strong>Total Turnovers:</strong></td>
                            <td style="padding-right: 20px;"><?php echo $stats['totalTurnovers']; ?></td>
                            <td style="padding-right: 20px;"><strong>Average Turnovers:</strong></td>
                            <td><?php echo number_format($stats['avgTurnovers'], 1); ?></td>
                        </tr>
                        <tr>
                            <td style="padding-right: 20px;"><strong>Total Minutes Played:</strong></td>
                            <td style="padding-right: 20px;"><?php echo $stats['totalMinutes']; ?></td>
                            <td style="padding-right: 20px;"><strong>Average Minutes Played:</strong></td>
                            <td><?php echo number_format($stats['avgMinutes'], 1); ?></td>
                        </tr>
                    </table>
                </div>
            <?php endif; ?>

            <!-- Game Logs Section -->
            <div class="game-logs-container">
                <h2 style="color: var(--accent-color); text-align: center;">Game Logs</h2>
                <div class="game-logs">
                    <table>
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Game Type</th>
                                <th>Points</th>
                                <th>Rebounds</th>
                                <th>Assists</th>
                                <th>Steals</th>
                                <th>Blocks</th>
                                <th>Turnovers</th>
                                <th>Minutes Played</th>
                                <th>Field Goal Attempts</th>
                                <th>Field Goals Made</th>
                                <th>3-Point Attempts</th>
                                <th>3-Points Made</th>
                                <th>Free Throw Attempts</th>
                                <th>Free Throws Made</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $numRows = mysqli_num_rows($gameLogs);

                            if ($numRows > 0): ?>
                                <?php while ($log = mysqli_fetch_assoc($gameLogs)): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($log['statDate']); ?></td>
                                        <td><?php echo htmlspecialchars($log['gameType']); ?></td>
                                        <td><?php echo htmlspecialchars($log['points']); ?></td>
                                        <td><?php echo htmlspecialchars($log['rebounds']); ?></td>
                                        <td><?php echo htmlspecialchars($log['assists']); ?></td>
                                        <td><?php echo htmlspecialchars($log['steals']); ?></td>
                                        <td><?php echo htmlspecialchars($log['blocks']); ?></td>
                                        <td><?php echo htmlspecialchars($log['turnovers']); ?></td>
                                        <td><?php echo htmlspecialchars($log['minutesPlayed']); ?></td>
                                        <td><?php echo htmlspecialchars($log['fieldGoalAttempts']); ?></td>
                                        <td><?php echo htmlspecialchars($log['fieldGoalsMade']); ?></td>
                                        <td><?php echo htmlspecialchars($log['threePointAttempts']); ?></td>
                                        <td><?php echo htmlspecialchars($log['threePointsMade']); ?></td>
                                        <td><?php echo htmlspecialchars($log['freeThrowAttempts']); ?></td>
                                        <td><?php echo htmlspecialchars($log['freeThrowsMade']); ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="15" style="text-align: center; font-weight: bold; color: red;">No games logged yet.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>


            <!-- Trainer Section (Only Visible If User is a Trainer) -->
            <?php if ($user["userTypeID"] == 2): ?>
                <div class="trainer-section">
                    <h2>Trainer Details</h2>
                    <div class="trainer-grid">
                        <div class="trainer-item">
                            <p><strong>Specialty:</strong> <span><?php echo htmlspecialchars($user["specialty"] ?? "N/A"); ?></span></p>
                            <p><strong>Experience:</strong> <span><?php echo htmlspecialchars($user["experienceYears"] ?? "N/A"); ?> years</span></p>
                            <p><strong>Hourly Rate:</strong> <span>$<?php echo htmlspecialchars($user["hourlyRate"] ?? "N/A"); ?>/hour</span></p>
                        </div>
                        <div class="trainer-item">
                            <p><strong>Background:</strong></p>
                            <p><?php echo nl2br(htmlspecialchars($user["background"] ?? "N/A")); ?></p>
                        </div>
                        <div class="trainer-item">
                            <p><strong>Availability:</strong></p>
                            <p><?php echo nl2br(htmlspecialchars($user["availability"] ?? "N/A")); ?></p>
                        </div>
                        <div class="trainer-item">
                            <?php if (!empty($user["socialMediaLinks"])): ?>
                                <p><strong>Social Media:</strong></p>
                                <p><a href="<?php echo htmlspecialchars($user["socialMediaLinks"]); ?>" target="_blank">
                                        <?php echo htmlspecialchars($user["socialMediaLinks"]); ?>
                                    </a></p>
                            <?php endif; ?>
                            <p><strong>Book a Session:</strong></p>
                            <p><a href="trainingInvite.php?userID=<?php echo $userID; ?>" class="signup-link">Schedule Training</a></p>
                        </div>
                    </div>
                </div>

                <!-- Trainer Reviews Section -->
                <div class="trainer-reviews">
                    <h2>Trainer Reviews</h2>

                    <!-- GET THE AVERAGE RATING BUTTON -->
                    <div class="average-rating">
                        <strong>Average Rating:</strong> <span><?php echo $averageRating; ?>/5</span>
                    </div>

                    <!-- BUTTON FOR USE RTO ADD A NEW REVIEW -->
                    <div class="add-review">
                        <a href="addReview.php?trainerID=<?php echo $userID; ?>" class="review-btn">Add Review</a>
                    </div>

                    <!-- SPECIFIC REVIEW CARDS -->
                    <div class="review-grid">
                        <?php if (!empty($reviews)): ?>
                            <?php foreach ($reviews as $review): ?>
                                <div class="review-card">
                                    <div class="review-header">
                                        <strong><?php echo htmlspecialchars($review["userName"]); ?></strong>
                                        <span class="review-date"><?php echo date("F j, Y", strtotime($review["time"])); ?></span>
                                    </div>
                                    <div class="review-rating">
                                        <strong>Rating:</strong> <?php echo $review["rating"]; ?>/5
                                    </div>
                                    <p class="review-text"><?php echo nl2br(htmlspecialchars($review["description"])); ?></p>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="no-reviews">No Reviews!</p>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

        </div>
    </main>

    <!-- Login Popup -->
    <div id="loginPopup" class="popup" style="display: none;">
        <div class="popup-content">
            <span class="close" onclick="hideLoginPopup()">&times;</span>
            <div class="login-welcome-text">
                <h2>Please Login or Sign Up to Continue.</h2>
            </div>
            <div class="login-container">
                <?php if (!empty($error)) echo "<p style='color:red;'>$error</p>"; ?>
                <form action="login.php" method="POST">
                    <input type="email" name="email" placeholder="Email" required>
                    <input type="password" name="password" placeholder="Password" required>
                    <button type="submit" name="login">Login</button>
                </form>
                <div class="separator">
                    <span>Don't have an account?</span>
                </div>
                <a href="signUp.php">Sign Up</a>
            </div>
        </div>
    </div>

    <footer>
        <div class="banner"></div>
        <div class="footer-content">
            <div class="footer-column">
                <h3>Company</h3>
                <ul>
                    <li><a href="aboutUs.php">About Us</a></li>
                    <li><a href="careers.php">Careers</a></li>
                    <li><a href="partnerships.php">Partnerships</a></li>
                </ul>
            </div>
            <div class="footer-column">
                <h3>Social</h3>
                <ul>
                    <li><a href="https://x.com/OfficialHoopHub">Twitter</a></li>
                    <li><a href="https://www.instagram.com/officialhoophub/">Instagram</a></li>
                </ul>
            </div>
            <div class="footer-column">
                <h3>Resources</h3>
                <ul>
                    <li><a href="blog.php">Blog</a></li>
                    <li><a href="FAQ.php">FAQ's</a></li>
                    <li><a href="support.php">Support</a></li>
                </ul>
            </div>
            <div class="footer-column">
                <h3>Legal</h3>
                <ul>
                    <li><a target="_blank" href="termsAndConditions.php">Terms</a></li>
                    <li><a target="_blank" href="privacyPolicy.php">Privacy</a></li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; 2024 Hoop Hub. All rights reserved.</p>
        </div>
    </footer>

    <script>
        function showLoginPopup() {
            document.getElementById('loginPopup').style.display = 'block';
        }

        function hideLoginPopup() {
            document.getElementById('loginPopup').style.display = 'none';
        }
        document.addEventListener("DOMContentLoaded", function() {
            const hamburger = document.querySelector(".hamburger");
            const navLinks = document.getElementById("nav-links");
            const overlay = document.getElementById("overlay");
            const body = document.body;
            const header = document.querySelector("header");

            // Function to open the navigation menu
            function openNav() {
                navLinks.classList.add("active");
                overlay.style.display = "block"; // Show overlay
                body.classList.add("nav-open"); // Prevent scrolling
                setOverlayTop(); // Ensure overlay is positioned correctly
            }

            // Function to close the navigation menu
            function closeNav() {
                navLinks.classList.remove("active");
                overlay.style.display = "none"; // Hide overlay
                body.classList.remove("nav-open"); // Allow scrolling
            }

            // Function to set the overlay's top position
            function setOverlayTop() {
                const headerHeight = header.offsetHeight; // Get the height of the header
                overlay.style.top = `${headerHeight}px`; // Set the overlay's top value
            }

            // Hamburger menu click event
            hamburger.addEventListener("click", function(event) {
                event.stopPropagation(); // Prevent the click from bubbling up to the overlay
                if (navLinks.classList.contains("active")) {
                    closeNav();
                } else {
                    openNav();
                }
            });

            // Overlay click event
            overlay.addEventListener("click", closeNav);

            // Close the nav if clicking outside of it
            document.addEventListener("click", function(event) {
                if (!navLinks.contains(event.target) && !hamburger.contains(event.target)) {
                    closeNav();
                }
            });

            // Set the initial top value for the overlay
            setOverlayTop();

            // Update the top value on window resize (in case the header height changes)
            window.addEventListener("resize", setOverlayTop);
        });
    </script>

</body>

</html>

<?php mysqli_close($con); ?>