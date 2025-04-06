<?php
session_start();

// Database connection
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die("Couldn't connect to database: " . mysqli_connect_error());
}

// Initialize default values for the profile and stats
$loggedInUserID = 0; // Default to 0 if no user is logged in
$user = [
    "userName" => "Guest",
    "firstName" => "N/A",
    "lastName" => "N/A",
    "userTypeID" => 1, // Assume guest is a player
    "userBio" => "No bio available.",
    "profilePicture" => "Images/Icons/profileIcon.svg",
    "dateOfBirth" => "N/A",
    "specialty" => "N/A",
    "experienceYears" => "N/A",
    "background" => "N/A",
    "availability" => "N/A",
    "hourlyRate" => "N/A",
    "socialMediaLinks" => "N/A"
];

$stats = [
    "totalGames" => 0,
    "totalPoints" => 0,
    "avgPoints" => 0,
    "totalRebounds" => 0,
    "avgRebounds" => 0,
    "totalAssists" => 0,
    "avgAssists" => 0,
    "totalSteals" => 0,
    "avgSteals" => 0,
    "totalBlocks" => 0,
    "avgBlocks" => 0,
    "totalTurnovers" => 0,
    "avgTurnovers" => 0,
    "totalMinutes" => 0,
    "avgMinutes" => 0
];

// Handle adding new game stats
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["addStats"])) {
    $gameType = $_POST['gameType'] ?? '';
    $points = $_POST['points'] ?? 0;
    $rebounds = $_POST['rebounds'] ?? 0;
    $assists = $_POST['assists'] ?? 0;
    $steals = $_POST['steals'] ?? 0;
    $blocks = $_POST['blocks'] ?? 0;
    $turnovers = $_POST['turnovers'] ?? 0;
    $fieldGoalAttempts = $_POST['fieldGoalAttempts'] ?? 0;
    $fieldGoalsMade = $_POST['fieldGoalsMade'] ?? 0;
    $threePointAttempts = $_POST['threePointAttempts'] ?? 0;
    $threePointsMade = $_POST['threePointsMade'] ?? 0;
    $freeThrowAttempts = $_POST['freeThrowAttempts'] ?? 0;
    $freeThrowsMade = $_POST['freeThrowsMade'] ?? 0;
    $statDate = $_POST['statDate'] ?? date('Y-m-d');

    // Insert the new game stats into the PlayerStat table
    $insertSql = "INSERT INTO PlayerStat (userID, gameType, points, rebounds, assists, steals, blocks, turnovers, fieldGoalAttempts, fieldGoalsMade, threePointAttempts, threePointsMade, freeThrowAttempts, freeThrowsMade, statDate)
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($con, $insertSql);
    mysqli_stmt_bind_param($stmt, "isiiiiiiiiiiiss", $loggedInUserID, $gameType, $points, $rebounds, $assists, $steals, $blocks, $turnovers, $fieldGoalAttempts, $fieldGoalsMade, $threePointAttempts, $threePointsMade, $freeThrowAttempts, $freeThrowsMade, $statDate);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    // Redirect back to the profile page after adding stats
    header("Location: myProfile.php");
    exit();
}


// Check if a user is logged in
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

// If a user is logged in, fetch their details and stats
if ($loggedInUserID) {
    // Fetch user details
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

    // Debug: Check if query returned results
    if (!$user = mysqli_fetch_assoc($result)) {
        error_log("No user found with ID: " . $loggedInUserID);
        // Fall back to session data if query fails
        $user = $_SESSION['user'];
        $user['profilePicture'] = $user['profilePicture'] ?? 'Images/Icons/profileIcon.svg';
        $user['userBio'] = $user['userBio'] ?? 'No bio available.';
    }
    mysqli_stmt_close($stmt);


    if ($user && $user["userTypeID"] == 1 || 3) {
        // Fetch player stats
        $sql = "SELECT COUNT(*) AS totalGames,
                        COALESCE(SUM(points), 0) AS totalPoints, COALESCE(AVG(points), 0) AS avgPoints,
                        COALESCE(SUM(rebounds), 0) AS totalRebounds, COALESCE(AVG(rebounds), 0) AS avgRebounds,
                        COALESCE(SUM(assists), 0) AS totalAssists, COALESCE(AVG(assists), 0) AS avgAssists,
                        COALESCE(SUM(steals), 0) AS totalSteals, COALESCE(AVG(steals), 0) AS avgSteals,
                        COALESCE(SUM(blocks), 0) AS totalBlocks, COALESCE(AVG(blocks), 0) AS avgBlocks,
                        COALESCE(SUM(turnovers), 0) AS totalTurnovers, COALESCE(AVG(turnovers), 0) AS avgTurnovers
                FROM PlayerStat
                WHERE userID = ?";
        $stmt = mysqli_prepare($con, $sql);
        mysqli_stmt_bind_param($stmt, "i", $loggedInUserID);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $stats = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);

        // Fetch game logs
        $sql = "SELECT statDate, gameType, points, rebounds, assists, steals, blocks, turnovers, fieldGoalAttempts, fieldGoalsMade, threePointAttempts, threePointsMade
                FROM PlayerStat
                WHERE userID = ?
                ORDER BY statDate DESC";
        $stmt = mysqli_prepare($con, $sql);
        mysqli_stmt_bind_param($stmt, "i", $loggedInUserID); // Use $loggedInUserID instead of $userID
        mysqli_stmt_execute($stmt);
        $gameLogs = mysqli_stmt_get_result($stmt);
        mysqli_stmt_close($stmt);


        // Close the database connection
        mysqli_close($con);
    }
}

// Calculate age
function calculateAge($dob)
{
    if (empty($dob) || $dob === "N/A") {
        return "N/A";
    }

    $dobDate = new DateTime($dob);
    $today = new DateTime();
    $age = $today->diff($dobDate);
    return $age->y;
}

$age = calculateAge($user["dateOfBirth"] ?? "N/A");

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile</title>
    <link rel="icon" type="image/x-icon" href="Images\Icons\hoopHubBallLogo.svg">
    <link rel="apple-touch-icon" href="Images\Icons\HoopHubBallIphoneIcon.png">
    <link href="styles.css" rel="stylesheet">
</head>

<body>


    <header>
        <nav>
            <!-- Mobile-Specific Elements -->
            <div class="mobile-nav">
                <!-- Hamburger Menu Icon -->
                <div class="hamburger" onclick="toggleNav()">☰</div>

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

    <main class="main-content" id="profile-page">

        <div id="loginPopup" class="popup">
            <div class="popup-content">
                <span class="close">&times;</span>
                <h2 class="popup-header">Login Required</h2>
                <form id="loginForm">
                    <label for="email" class="popup-label">Email:</label>
                    <input type="email" id="login-email" name="email" required class="popup-input">

                    <label for="password" class="popup-label">Password:</label>
                    <input type="password" id="login-password" name="password" required class="popup-input">

                    <button type="submit" id="submitLogin" class="popup-button" style="margin-top: 45px;">Login</button>
                </form>

                <div class="separator">
                    <span>Don't have an account?</span>
                </div>
                <div class="signup-prompt">
                    <button class="popup-button" id="signupButton">Sign Up</button>
                </div>
            </div>
        </div>

        <div id="signupPopup" class="popup">
            <div class="popup-content">
                <span class="close">&times;</span>
                <h2 class="popup-header">Sign Up</h2>
                <form id="signupForm">
                    <!-- Required Fields -->
                    <label for="signup-firstName" class="popup-label">First Name:</label>
                    <input type="text" id="signup-firstName" name="firstName" required class="popup-input" autocomplete="given-name">

                    <label for="signup-lastName" class="popup-label">Last Name:</label>
                    <input type="text" id="signup-lastName" name="lastName" required class="popup-input" autocomplete="family-name">

                    <label for="signup-userName" class="popup-label">Username:</label>
                    <input type="text" id="signup-userName" name="userName" required class="popup-input"
                        minlength="3" maxlength="30" pattern="[a-zA-Z0-9_]+"
                        title="Letters, numbers, and underscores only" autocomplete="username">

                    <label for="signup-email" class="popup-label">Email:</label>
                    <input type="email" id="signup-email" name="email" required class="popup-input"
                        maxlength="45" autocomplete="email">

                    <label for="signup-password" class="popup-label">Password:</label>
                    <input type="password" id="signup-password" name="password" required class="popup-input"
                        minlength="8" autocomplete="new-password">

                    <!-- Optional Fields -->
                    <label for="signup-phoneNumber" class="popup-label">Phone Number:</label>
                    <input type="tel" id="signup-phoneNumber" name="phoneNumber" class="popup-input"
                        maxlength="20" pattern="[0-9+\- ]+" autocomplete="tel">

                    <label for="signup-dateOfBirth" class="popup-label">Date of Birth:</label>
                    <input type="date" id="signup-dateOfBirth" name="dateOfBirth" class="popup-input" autocomplete="bday">

                    <label for="signup-userBio" class="popup-label">Bio (Optional):</label>
                    <textarea id="signup-userBio" name="userBio" class="popup-input" rows="3"></textarea>

                    <button type="submit" class="popup-button" id="submitSignup">Sign Up</button>
                </form>

                <div class="separator">
                    <span>Already have an account?</span>
                </div>
                <div class="login-prompt">
                    <button id="loginButton" class="popup-button">Login</button>
                </div>
            </div>
        </div>

        <!-- Settings Popup -->
        <div id="settingsPopup" class="popup">
            <div class="popup-content">
                <!-- Close Button -->
                <span class="close">&times;</span>

                <!-- Popup Header -->
                <h2 class="popup-header">Settings</h2>

                <!-- Settings Form -->
                <form id="settingsForm" method="POST" action="updateProfile.php">
                    <!-- User Information Section -->
                    <div class="settings-section">
                        <h3>Profile Information</h3>

                        <!-- Username -->
                        <label for="userName" class="popup-label">Username:</label>
                        <input type="text" id="userName" name="userName" class="popup-input" value="<?php echo htmlspecialchars($user['userName'] ?? ''); ?>" required>

                        <!-- First Name -->
                        <label for="firstName" class="popup-label">First Name:</label>
                        <input type="text" id="firstName" name="firstName" class="popup-input" value="<?php echo htmlspecialchars($user['firstName'] ?? ''); ?>" required>

                        <!-- Last Name -->
                        <label for="lastName" class="popup-label">Last Name:</label>
                        <input type="text" id="lastName" name="lastName" class="popup-input" value="<?php echo htmlspecialchars($user['lastName'] ?? ''); ?>" required>

                        <!-- Email -->
                        <label for="email" class="popup-label">Email:</label>
                        <input type="email" id="email" name="email" class="popup-input" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" required>

                        <!-- Phone Number -->
                        <label for="phoneNumber" class="popup-label">Phone Number:</label>
                        <input type="text" id="phoneNumber" name="phoneNumber" class="popup-input" value="<?php echo htmlspecialchars($user['phoneNumber'] ?? ''); ?>">

                        <!-- Bio -->
                        <label for="userBio" class="popup-label">Bio:</label>
                        <textarea id="userBio" name="userBio" class="popup-input" rows="4"><?php echo htmlspecialchars($user['userBio'] ?? ''); ?></textarea>

                        <!-- Profile Picture -->
                        <label for="profilePicture" class="popup-label">Profile Picture:</label>
                        <div class="profile-picture-upload">
                            <input type="file" id="profilePictureUpload" name="profilePictureUpload" accept="image/*" style="display: none;">
                            <button type="button" id="uploadPhotoButton" class="popup-button">Upload Photo</button>
                            <span id="profilePictureFileName"></span>
                        </div>
                        <input type="hidden" id="profilePicture" name="profilePicture" value="<?php echo htmlspecialchars($user['profilePicture'] ?? ''); ?>">
                    </div>

                    <!-- Parent ID Section (Only for users under 18) -->
                    <?php if ($age < 18): ?>
                        <div class="settings-section">
                            <h3>Parent/Guardian</h3>

                            <!-- Parent ID Selection -->
                            <label for="parentID" class="popup-label">Select Parent/Guardian:</label>
                            <select id="parentID" name="parentID" class="popup-input">
                                <option value="">-- Select a Parent/Guardian --</option>
                                <?php
                                // Fetch users over 21 from the database
                                $sql = "SELECT userID, userName, firstName, lastName FROM User WHERE TIMESTAMPDIFF(YEAR, dateOfBirth, CURDATE()) > 21";
                                $result = mysqli_query($con, $sql);
                                while ($row = mysqli_fetch_assoc($result)) {
                                    $selected = ($row['userID'] == $user['parentID']) ? "selected" : "";
                                    echo "<option value='{$row['userID']}' $selected>{$row['firstName']} {$row['lastName']} (@{$row['userName']})</option>";
                                }
                                ?>
                            </select>
                            <p class="note">An invite will be sent to the selected user to confirm.</p>
                        </div>
                    <?php endif; ?>

                    <!-- Submit Button -->
                    <button type="submit" class="popup-button" id="submitSettings">Save Changes</button>
                </form>

                <!-- Separator -->
                <div class="separator">
                    <span>Account Actions</span>
                </div>

                <!-- Change Password Button -->
                <div class="account-actions">
                    <button id="changePasswordButton" class="popup-button">Change Password</button>
                </div>

                <!-- Logout Button -->
                <div class="account-actions">
                    <form method="POST" action="logout.php">
                        <button type="submit" name="action" value="logout" class="popup-button logout-button">Logout</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Change Password Popup -->
        <div id="changePasswordPopup" class="popup">
            <div class="popup-content">
                <span class="close">&times;</span>
                <h2 class="popup-header">Change Password</h2>
                <form id="changePasswordForm" method="POST" action="changePassword.php">
                    <!-- Current Password -->
                    <label for="currentPassword" class="popup-label">Current Password:</label>
                    <input type="password" id="currentPassword" name="currentPassword" class="popup-input" required>

                    <!-- New Password -->
                    <label for="newPassword" class="popup-label">New Password:</label>
                    <input type="password" id="newPassword" name="newPassword" class="popup-input" required>

                    <!-- Confirm New Password -->
                    <label for="confirmNewPassword" class="popup-label">Confirm New Password:</label>
                    <input type="password" id="confirmNewPassword" name="confirmNewPassword" class="popup-input" required>

                    <!-- Submit Button -->
                    <button type="submit" class="popup-button">Change Password</button>
                </form>
            </div>
        </div>

        <?php
        // DEBUG: Force show container
        echo '<div style="border:3px solid red; padding:20px;">';
        echo 'DEBUG: User ID ' . $loggedInUserID . ' is logged in. ';
        echo 'Session data: ' . print_r($_SESSION['user'], true);
        echo '</div>';
        ?>

        <!-- Profile Container -->
        <div class="profile-container">
            <div class="profile-header">
                <div class="profileheader-container">
                    <!-- Profile Image -->
                    <img src="<?php echo htmlspecialchars($user["profilePicture"] ?? 'Images/Icons/profileIcon.svg'); ?>" alt="Profile" class="profile-image">

                    <!-- setting button -->
                    <button class="profile-settings-button" id="settingsButton">
                        <img src="Images/Icons/settingsWheel.svg" alt="Settings" class="settings-icon">
                    </button>
                </div>

                <!-- Profile Info -->
                <div class="profilefriends-container">
                    <div class="profile-info">
                        <h2><?php echo htmlspecialchars($user["userName"] ?? "Unknown User"); ?></h2>
                        <h3>
                            <?php
                            if ($user["userTypeID"] == 1) {
                                echo "Player";
                            } elseif ($user["userTypeID"] == 2) {
                                echo "Trainer";
                            } elseif ($user["userTypeID"] == 3) {
                                echo "Admin";
                            } else {
                                echo "Unknown Role"; // Fallback for unexpected values
                            }
                            ?>
                        </h3>
                    </div>
                    <!-- Friends Section -->
                    <div class="friends-section">
                        <button class="see-friends-btn" id="seeFriendsButton">See Friends</button>
                        <button class="see-friends-btn" id="addFriendsButton">Add Friends</button>
                    </div>
                </div>


                <!-- Profile Details (Bio & Info Section) -->
                <div class="profile-details">
                    <!-- Info Section -->
                    <div class="info-section">
                        <h2>Info</h2>
                        <p><strong>First Name:</strong> <span><?php echo htmlspecialchars($user["firstName"] ?? "N/A"); ?></span></p>
                        <p><strong>Last Name:</strong> <span><?php echo htmlspecialchars($user["lastName"] ?? "N/A"); ?></span></p>
                        <p><strong>Age:</strong> <span><?php echo htmlspecialchars($age); ?></span></p>
                    </div>

                    <!-- Bio Section -->
                    <div class="bio-section">
                        <h2>Bio</h2>
                        <p><?php echo htmlspecialchars($user["userBio"] ?? "No bio available."); ?></p>
                    </div>

                </div>


                <!-- Player Stats Section -->
                <?php if ($user["userTypeID"] == 1): ?>
                    <div class="player-stats">
                        <h2>Player Stats</h2>
                        <div class="stats-grid">
                            <div class="stat-category">Total Games Played</div>
                            <div class="stat-value"><?php echo $stats['totalGames']; ?></div>
                            <div class="stat-category">Total Points</div>
                            <div class="stat-value"><?php echo $stats['totalPoints']; ?></div>
                            <div class="stat-category">Average Points</div>
                            <div class="stat-value"><?php echo number_format($stats['avgPoints'], 1); ?></div>
                            <div class="stat-category">Total Rebounds</div>
                            <div class="stat-value"><?php echo $stats['totalRebounds']; ?></div>
                            <div class="stat-category">Average Rebounds</div>
                            <div class="stat-value"><?php echo number_format($stats['avgRebounds'], 1); ?></div>
                            <div class="stat-category">Total Assists</div>
                            <div class="stat-value"><?php echo $stats['totalAssists']; ?></div>
                            <div class="stat-category">Average Assists</div>
                            <div class="stat-value"><?php echo number_format($stats['avgAssists'], 1); ?></div>
                            <div class="stat-category">Total Steals</div>
                            <div class="stat-value"><?php echo $stats['totalSteals']; ?></div>
                            <div class="stat-category">Average Steals</div>
                            <div class="stat-value"><?php echo number_format($stats['avgSteals'], 1); ?></div>
                            <div class="stat-category">Total Blocks</div>
                            <div class="stat-value"><?php echo $stats['totalBlocks']; ?></div>
                            <div class="stat-category">Average Blocks</div>
                            <div class="stat-value"><?php echo number_format($stats['avgBlocks'], 1); ?></div>
                            <div class="stat-category">Total Turnovers</div>
                            <div class="stat-value"><?php echo $stats['totalTurnovers']; ?></div>
                            <div class="stat-category">Average Turnovers</div>
                            <div class="stat-value"><?php echo number_format($stats['avgTurnovers'], 1); ?></div>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Game Logs Section -->
                <!-- <div class="game-logs-container">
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
                                <th>Field Goal Attempts</th>
                                <th>Field Goals Made</th>
                                <th>3-Point Attempts</th>
                                <th>3-Points Made</th>
                            </tr>
                        </thead>
                        <tbody>
                            < ?php if (mysqli_num_rows($gameLogs) == 0): ?>
                            <tr>
                                <td colspan="12">No games logged.</td>
                            </tr>
                            < ?php else: ?>
                            < ?php while ($log = mysqli_fetch_assoc($gameLogs)): ?>
                            <tr>
                                <td>< ?php echo htmlspecialchars($log['statDate']); ?></td>
                                <td>< ?php echo htmlspecialchars($log['gameType']); ?></td>
                                <td>< ?php echo htmlspecialchars($log['points']); ?></td>
                                <td>< ?php echo htmlspecialchars($log['rebounds']); ?></td>
                                <td>< ?php echo htmlspecialchars($log['assists']); ?></td>
                                <td>< ?php echo htmlspecialchars($log['steals']); ?></td>
                                <td>< ?php echo htmlspecialchars($log['blocks']); ?></td>
                                <td>< ?php echo htmlspecialchars($log['turnovers']); ?></td>
                                <td>< ?php echo htmlspecialchars($log['fieldGoalAttempts']); ?></td>
                                <td>< ?php echo htmlspecialchars($log['fieldGoalsMade']); ?></td>
                                <td>< ?php echo htmlspecialchars($log['threePointAttempts']); ?></td>
                                <td>< ?php echo htmlspecialchars($log['threePointsMade']); ?></td>
                            </tr>
                            < ?php endwhile; ?>
                            < ?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div> -->

                <!-- Popup Container -->
                <div id="addStatsPopup" class="popup" style="display: none;">
                    <div class="popup-content">
                        <!-- Close Button -->
                        <span class="close" onclick="hideAddStatsPopup()">&times;</span>

                        <!-- Popup Title -->
                        <h2 class="add-h2">Add Stats</h2>

                        <!-- Form -->
                        <div class="form-wrapper">
                            <form method="post" action="addPlayerStats.php">
                                <!-- Date -->
                                <div class="form-field">
                                    <label for="statDate">Stat Date: <span style="color:red">*</span></label>
                                    <input type="date" name="statDate" id="statDate" required class="date-input" title="Enter the date of the game.">
                                </div>

                                <!-- Game Type -->
                                <div class="form-field">
                                    <label for="gameType">Game Type: <span style="color:red">*</span></label>
                                    <select name="gameType" id="gameType" required>
                                        <option value="1v1">1v1</option>
                                        <option value="2v2">2v2</option>
                                        <option value="3v3">3v3</option>
                                        <option value="4v4">4v4</option>
                                        <option value="5v5">5v5</option>
                                        <option value="shootaround">Shootaround</option>
                                    </select>
                                </div>

                                <!-- Player Stats Section -->
                                <div class="grid-container">
                                    <!-- Points -->
                                    <div class="form-field">
                                        <label for="points">Points Scored: <span style="color:red">*</span></label>
                                        <input type="number" name="points" id="points" required min="0" class="whole-number-input"
                                            title="Enter the total points scored (e.g., 25). Must be a whole number.">
                                    </div>

                                    <!-- Assists -->
                                    <div class="form-field">
                                        <label for="assists">Assists: <span style="color:red">*</span></label>
                                        <input type="number" name="assists" id="assists" required min="0" class="whole-number-input"
                                            title="Enter the total assists (e.g., 10). Must be a whole number.">
                                    </div>

                                    <!-- Rebounds -->
                                    <div class="form-field">
                                        <label for="rebounds">Rebounds: <span style="color:red">*</span></label>
                                        <input type="number" name="rebounds" id="rebounds" required min="0" class="whole-number-input"
                                            title="Enter the total rebounds (e.g., 12). Must be a whole number.">
                                    </div>

                                    <!-- Turnovers -->
                                    <div class="form-field">
                                        <label for="turnovers">Turnovers: <span style="color:red">*</span></label>
                                        <input type="number" name="turnovers" id="turnovers" required min="0" class="whole-number-input"
                                            title="Enter the total turnovers (e.g., 3). Must be a whole number.">
                                    </div>

                                    <!-- Steals -->
                                    <div class="form-field">
                                        <label for="steals">Steals: <span style="color:red">*</span></label>
                                        <input type="number" name="steals" id="steals" required min="0" class="whole-number-input"
                                            title="Enter the total steals (e.g., 5). Must be a whole number.">
                                    </div>

                                    <!-- Blocks -->
                                    <div class="form-field">
                                        <label for="blocks">Blocks: <span style="color:red">*</span></label>
                                        <input type="number" name="blocks" id="blocks" required min="0" class="whole-number-input"
                                            title="Enter the total blocks (e.g., 2). Must be a whole number.">
                                    </div>

                                    <!-- Field Goal Attempts -->
                                    <div class="form-field">
                                        <label for="fieldGoalAttempts">Field Goal Attempts: <span style="color:red">*</span></label>
                                        <input type="number" name="fieldGoalAttempts" id="fieldGoalAttempts" required min="0" class="whole-number-input"
                                            title="Enter the total field goal attempts (e.g., 15). Must be a whole number.">
                                    </div>

                                    <!-- Field Goals Made -->
                                    <div class="form-field">
                                        <label for="fieldGoalsMade">Field Goals Made: <span style="color:red">*</span></label>
                                        <input type="number" name="fieldGoalsMade" id="fieldGoalsMade" required min="0" class="whole-number-input"
                                            title="Enter the total field goals made (e.g., 10). Must be a whole number.">
                                    </div>

                                    <!-- 3-Point Attempts -->
                                    <div class="form-field">
                                        <label for="threePointAttempts">3-Point Attempts: <span style="color:red">*</span></label>
                                        <input type="number" name="threePointAttempts" id="threePointAttempts" required min="0" class="whole-number-input"
                                            title="Enter the total 3-point attempts (e.g., 5). Must be a whole number.">
                                    </div>

                                    <!-- 3-Points Made -->
                                    <div class="form-field">
                                        <label for="threePointsMade">3-Points Made: <span style="color:red">*</span></label>
                                        <input type="number" name="threePointsMade" id="threePointsMade" required min="0" class="whole-number-input"
                                            title="Enter the total 3-points made (e.g., 3). Must be a whole number.">
                                    </div>

                                    <!-- Free Throw Attempts -->
                                    <div class="form-field">
                                        <label for="freeThrowAttempts">Free Throw Attempts: <span style="color:red">*</span></label>
                                        <input type="number" name="freeThrowAttempts" id="freeThrowAttempts" required min="0" class="whole-number-input"
                                            title="Enter the total free throw attempts (e.g., 5). Must be a whole number.">
                                    </div>

                                    <!-- Free Throws Made -->
                                    <div class="form-field">
                                        <label for="freeThrowsMade">Free Throws Made: <span style="color:red">*</span></label>
                                        <input type="number" name="freeThrowsMade" id="freeThrowsMade" required min="0" class="whole-number-input"
                                            title="Enter the total free throws made (e.g., 4). Must be a whole number.">
                                    </div>
                                </div>

                                <!-- Submit Button -->
                                <div class="form-field">
                                    <input type="submit" value="Add Stats" class="cta-button" name="addStats">
                                </div>
                            </form>
                        </div>
                    </div>
                </div>


                <!-- Add Stats Button -->
                <div class="stats-section">
                    <button id="addStats" style="background-color: var(--accent-color); color: white; font-size: 18px; padding: 12px 24px; border: none; border-radius: 8px; cursor: pointer; transition: background-color 0.3s ease;">Add Stats</button>
                    <button id="seeGameLog" style="background-color: var(--accent-color); color: white; font-size: 18px; padding: 12px 24px; border: none; border-radius: 8px; cursor: pointer; transition: background-color 0.3s ease;">Game Log</button>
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


                    <!-- Reviews Section -->
                    <section class="reviews-section">

                        <!-- Buttons for adding a review and viewing all reviews -->
                        <div class="review-buttons">
                            <button id="addReview" class="review-btn">Add a Review</button>
                            <button id="seeAllReviews" class="review-btn">View All Reviews</button>
                        </div>

                        <!-- first three reviews -->
                        <div class="reviews-container">
                            <?php if (count($reviews) > 0): ?>
                                <?php foreach (array_slice($reviews, 0, 3) as $review): ?>
                                    <div class="review-box">
                                        <p><strong><?php echo htmlspecialchars($review['firstName']) . ' ' . htmlspecialchars($review['lastName']); ?></strong> -
                                            <?php echo htmlspecialchars($review['rating']); ?>/5</p>
                                        <p class="review-text"><?php echo nl2br(htmlspecialchars($review['description'])); ?></p>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <h2 class="no-reviews">No reviews currently</h2>
                            <?php endif; ?>
                        </div>

                        <!-- Add Review Popup -->
                        <div id="reviewPopup" class="popup">
                            <div class="popup-content">
                                <span class="close">&times;</span>
                                <h2 class="review-popup-h2">Add a Review</h2>
                                <form id="reviewForm">
                                    <!-- Hidden input for trainerID (can be dynamically set via JavaScript) -->
                                    <input type="hidden" id="trainerID" name="trainerID" value="">

                                    <!-- Rating Input -->
                                    <div class="rating-container">
                                        <label for="rating">Rating (1.0 - 5.0):</label>
                                        <input type="number" id="rating" name="rating" min="1.0" max="5.0" step="0.1" required>
                                    </div>

                                    <!-- Review Description -->
                                    <textarea id="reviewDescription" name="description" placeholder="Write your review here..." required></textarea>

                                    <!-- Submit Button -->
                                    <button id="submitReview" type="submit">Submit Review</button>
                                </form>
                            </div>
                        </div>

                        <!-- Already Reviewed Popup -->
                        <div id="alreadyReviewedPopup" class="popup">
                            <div class="popup-content">
                                <span class="close">&times;</span>
                                <h2 class="review-popup-h2">Review Already Exists</h2>
                                <p>You have already submitted a review for this trainer.</p>
                            </div>
                        </div>

                        <!-- See All Reviews Popup -->
                        <div id="seeAllReviewsPopup" class="popup" style="padding:30px;">
                            <div class="popup-content">
                                <span class="close">&times;</span>
                                <h2 class="review-popup-h2">All Reviews</h2>
                                <div id="reviewsContainer" class="reviews-container">
                                    <!-- Reviews will be dynamically loaded here -->
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- Trainer Reviews Section -->
                    <div class="trainer-reviews">
                        <h2>Trainer Reviews</h2>

                        <!-- GET THE AVERAGE RATING BUTTON -->
                        <div class="average-rating">
                            <strong>Average Rating:</strong> <span><?php echo $averageRating; ?>/5</span>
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
        </div>
    </main>
    <footer>
        <div class="banner" id="profile-page-footer"></div>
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

    <div class="overlay" id="popupOverlay"></div>
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            // Constants for DOM elements
            const popupOverlay = document.getElementById("popupOverlay");
            const loginPopup = document.getElementById("loginPopup");
            const signupPopup = document.getElementById("signupPopup");
            const addReviewPopup = document.getElementById("reviewPopup");
            const seeReviewPopup = document.getElementById("seeAllReviewsPopup");
            const alreadyReviewed = document.getElementById("alreadyReviewedPopup");
            const settingsPage = document.getElementById("settingsPopup");
            const addStats = document.getElementById("addStatsPopup");
            const changePassword = document.getElementById("changePasswordPopup");


            // Track open popups
            let openPopups = [];

            // Function to toggle overlay visibility
            function toggleOverlay() {
                if (!popupOverlay) {
                    console.error("Overlay element not found!");
                    return;
                }

                // Show or hide the overlay based on the number of open popups
                popupOverlay.style.display = openPopups.length > 0 ? "block" : "none";
                document.body.classList.toggle("nav-open", openPopups.length > 0);

                // Add event listener to close popups when the overlay is clicked
                popupOverlay.addEventListener("click", function(event) {
                    // Ensure the click is on the overlay itself, not its children
                    if (event.target === popupOverlay) {
                        // Close all open popups
                        openPopups.forEach(popup => {
                            popup.style.display = "none";
                        });

                        // Clear the list of open popups
                        openPopups = [];

                        // Hide the overlay
                        toggleOverlay();
                    }
                });
            }

            // Function to open a specific popup (general use)
            function openPopup(popupElement) {
                if (!popupElement) {
                    console.error("Popup element not found!");
                    return;
                }

                // Close all other popups
                openPopups.forEach(popup => {
                    if (popup !== popupElement) {
                        popup.style.display = "none";
                    }
                });

                // Open the requested popup
                popupElement.style.display = "block";
                openPopups = [popupElement]; // Reset the list of open popups
                toggleOverlay();
            }

            // Function to open a specific popup (requires login)
            function openPopupAuth(popupElement, trainerID = null) {
                requireLogin(function() {
                    if (trainerID) {
                        console.log("trainer ID:", trainerID); // Log the trainerID for debugging
                        // Set the trainerID in the hidden input field (if applicable)
                        const trainerIDInput = popupElement.querySelector("#trainerID");
                        if (trainerIDInput) {
                            trainerIDInput.value = trainerID;
                            console.log("Hidden input value set to:", trainerIDInput.value); // Debugging
                        } else {
                            console.error("Hidden input for trainerID not found!"); // Debugging
                        }
                    }
                    openPopup(popupElement);
                });
            }

            // Check if the user is logged in
            function requireLogin(callback) {
                const isLoggedIn = <?php echo isset($_SESSION['user']) ? 'true' : 'false'; ?>;
                if (isLoggedIn) {
                    callback();
                } else {
                    openPopup(loginPopup); // Open login popup if not logged in
                }
            }

            // Function to close a specific popup
            function closePopup(popupElement) {
                if (!popupElement) {
                    console.error("Popup element not found!");
                    return;
                }
                popupElement.style.display = "none";
                openPopups = openPopups.filter(popup => popup !== popupElement);
                toggleOverlay();
            }

            // Check if the user is logged in
            function requireLogin(callback) {
                const isLoggedIn = <?php echo isset($_SESSION['user']) ? 'true' : 'false'; ?>;
                if (isLoggedIn) {
                    callback();
                } else {
                    openPopup(loginPopup); // Open login popup if not logged in
                }
            }

            // Handle form submissions
            function handleFormSubmission(formId, url, successCallback) {
                const form = document.getElementById(formId); // Get the form element by ID
                if (!form) {
                    console.error(`Form with ID ${formId} not found!`);
                    return;
                }

                // Attach an event listener to the form's submit event
                form.addEventListener("submit", function(event) {
                    event.preventDefault(); // Prevent the default form submission behavior

                    const formData = new FormData(form); // Collect form data

                    // Log form data for debugging
                    for (let [key, value] of formData.entries()) {
                        console.log(key, value); // Debugging
                    }

                    // Send the form data to the server using fetch
                    fetch(url, {
                            method: "POST",
                            body: formData,
                        })
                        .then((response) => {
                            console.log("Raw response:", response); // Debugging
                            if (!response.ok) {
                                throw new Error("Network response was not ok");
                            }
                            return response.text(); // Use .text() for debugging
                        })
                        .then((data) => {
                            console.log("Response data:", data); // Debugging
                            try {
                                const jsonData = JSON.parse(data); // Parse the response as JSON
                                if (jsonData.success) {
                                    alert(jsonData.message);
                                    if (successCallback) successCallback();
                                } else {
                                    alert(jsonData.message);
                                }
                            } catch (error) {
                                console.error("Error parsing JSON:", error);
                                alert("An unexpected error occurred. Please try again.");
                            }
                        })
                        .catch((error) => {
                            console.error("Error:", error);
                            alert("An error occurred. Please try again.");
                        });
                });
            }

            // Handle login form submission
            handleFormSubmission("loginForm", "login.php", function() {
                closePopup(loginPopup);
                toggleOverlay();
                location.reload();
            });

            // Handle signup form submission
            handleFormSubmission("signupForm", "signUp.php", function() {
                closePopup(signupPopup);
                toggleOverlay();
                openPopup(loginPopup);
            });

            handleFormSubmission("reviewForm", "addReview.php", function() {
                closePopup(addReviewPopup);
                toggleOverlay();
                location.reload();
            });

            handleFormSubmission("settingsForm", "updateProfile.php", function() {
                closePopup(settingsPage);
                toggleOverlay();
                location.reload();
            });

            handleFormSubmission("changePasswordForm", "changePassword.php", function() {
                closePopup(changePassword);
                toggleOverlay();
                location.reload();
            });

            // Event delegation for popup close buttons
            document.addEventListener("click", function(event) {
                if (event.target.classList.contains("close")) {
                    const popup = event.target.closest(".popup");
                    if (popup) {
                        closePopup(popup);
                    }
                }
            });

            function getTrainerIDFromURL() {
                const urlParams = new URLSearchParams(window.location.search);
                return urlParams.get('trainerID'); // Returns the trainerID as a string (or null if not found)
            }

            function handleSeeFriends() {
                requireLogin(function() {
                    // Redirect to friendsList.php
                    window.location.href = "friendsList.php";
                });
            }

            function handleAddFriends() {
                requireLogin(function() {
                    // Redirect to userSearch.php
                    window.location.href = "userSearch.php";
                });
            }

            function handleSeeStats() {
                requireLogin(function() {
                    // Redirect to viewStats.php with the logged-in user's ID
                    const userID = <?php echo json_encode($loggedInUserID); ?>;
                    window.location.href = `viewStats.php?userID=${userID}`;
                });
            }

            document.getElementById("uploadPhotoButton")?.addEventListener("click", function() {
                document.getElementById("profilePictureUpload").click();
            });

            document.getElementById("profilePictureUpload")?.addEventListener("change", function() {
                const fileName = this.files[0]?.name || "No file selected";
                document.getElementById("profilePictureFileName").textContent = fileName;
            });

            document.getElementById("changePasswordButton")?.addEventListener("click", function() {
                openPopup(changePassword);
            })

            document.getElementById("addFriendsButton")?.addEventListener("click", function() {
                window.location.href = "userSearch.php";
            });

            document.getElementById("seeFriendsButton")?.addEventListener("click", function() {
                window.location.href = "friendsList.php";
            });

            document.getElementById("addStatsButton")?.addEventListener("click", function() {
                openPopupAuth(addStats);
            });

            document.getElementById("seeGameLog")?.addEventListener("click", function() {
                window.location.href = "gameLog.php"; // Example
            });

            document.getElementById("signupButton")?.addEventListener("click", function() {
                openPopup(signupPopup); // Does not require login
            });

            document.getElementById("loginButton")?.addEventListener("click", function() {
                openPopup(loginPopup); // Opens the login popup
            });

            document.getElementById("settingsButton")?.addEventListener("click", function() {
                openPopupAuth(settingsPage);
            });

            // Event listener for "See All Reviews" button
            document.getElementById("seeAllReviews")?.addEventListener("click", function() {
                const trainerID = gettrainerIDFromURL();
                if (trainerID) {
                    fetchReviews(trainerID);
                    openPopup(seeReviewPopup);
                } else {
                    alert("trainer ID not found in the URL.");
                }
            });

            document.getElementById("addReview")?.addEventListener("click", function() {
                const trainerID = gettrainerIDFromURL();
                if (trainerID) {
                    openPopupAuth(addReviewPopup, trainerID);
                } else {
                    alert("trainer ID not found in the URL.");
                }
            });


        });

        /* ///////////////////////////////////////////////////////// */


        // Function to fetch reviews for a specific trainerID
        function fetchReviews(trainerID) {
            fetch(`getReviews.php?trainerID=${trainerID}`)
                .then((response) => {
                    if (!response.ok) {
                        throw new Error("Network response was not ok");
                    }
                    return response.json();
                })
                .then((data) => {
                    if (data.success) {
                        // Pass the logged-in user's ID to displayReviews
                        const loggedInUserID = <?php echo isset($_SESSION['user']['userID']) ? $_SESSION['user']['userID'] : 'null'; ?>;
                        displayReviews(data.reviews, loggedInUserID);
                    } else {
                        alert(data.message);
                    }
                })
                .catch((error) => {
                    console.error("Error fetching reviews:", error);
                    alert("An error occurred while fetching reviews.");
                });
        }

        // Function to display reviews in the popup
        function displayReviews(reviews, loggedInUserID) {
            const reviewsContainer = document.getElementById("reviewsContainer");
            reviewsContainer.innerHTML = ""; // Clear previous content

            if (reviews.length === 0) {
                reviewsContainer.innerHTML = "<h2 class='no-reviews'>No reviews currently</h2>";
                return;
            }
            // Iterate over all reviews
            reviews.forEach((review) => {
                const reviewElement = document.createElement("div");
                reviewElement.classList.add("review-box");

                // Format the date (without time)
                const reviewDate = new Date(review.time).toLocaleDateString();

                // Add review details
                reviewElement.innerHTML = `
            <p><strong>${review.firstName} ${review.lastName}</strong> - ${review.rating}/5</p>
            <p>${reviewDate}</p>
            <p class="review-text">${review.description.replace(/\n/g, '<br>')}</p>
        `;
                // Add delete button if the review belongs to the logged-in user
                if (review.userID === loggedInUserID) {
                    const deleteButton = document.createElement("button");
                    deleteButton.innerText = "Delete Review";
                    deleteButton.classList.add("delete-review-button");
                    deleteButton.addEventListener("click", () => deleteReview(review.reviewID));
                    reviewElement.appendChild(deleteButton);
                }

                reviewsContainer.appendChild(reviewElement);
            });
        }

        // Function to delete a review
        function deleteReview(reviewID) {
            if (confirm("Are you sure you want to delete this review?")) {
                fetch(`deleteReview.php`, {
                        method: "POST",
                        headers: {
                            "Content-Type": "application/x-www-form-urlencoded",
                        },
                        body: `reviewID=${reviewID}`,
                    })
                    .then((response) => {
                        if (!response.ok) {
                            throw new Error(`Network response was not ok. Status: ${response.status}`);
                        }
                        return response.json();
                    })
                    .then((data) => {
                        if (data.success) {
                            alert("Review deleted successfully!");
                            location.reload(); // Reload the page to reflect the changes
                        } else {
                            alert(data.message);
                        }
                    })
                    .catch((error) => {
                        console.error("Error deleting review:", error);
                        alert("An error occurred while deleting the review.");
                    });
            }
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