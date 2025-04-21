<?php
// Enable full error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

session_start();

// Debug output at the very start
echo "<!-- DEBUG: Session started -->\n";
echo "<!-- DEBUG: Session data: " . json_encode($_SESSION) . " -->\n";

// Database connection
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die("<!-- DEBUG: Database connection failed: " . mysqli_connect_error() . " -->");
}
echo "<!-- DEBUG: Database connection successful -->\n";

// Initialize default values for the profile and stats
$loggedInUserID = 0;
$viewingUserID = $_GET['userID'] ?? 0;
$isOwnProfile = false;

echo "<!-- DEBUG: Initializing variables -->\n";
echo "<!-- DEBUG: viewingUserID = $viewingUserID -->\n";

$user = [
    "userName" => "Guest",
    "firstName" => "N/A",
    "lastName" => "N/A",
    "userBio" => "No bio available.",
    "profilePicture" => "Images/Icons/profileIcon.svg",
    "dateOfBirth" => "N/A"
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
    "avgTurnovers" => 0
];

// Check if a user is logged in
echo "<!-- DEBUG: Checking session -->\n";
if (isset($_SESSION['user'])) {
    echo "<!-- DEBUG: Session user data exists -->\n";

    if (is_array($_SESSION['user']) && isset($_SESSION['user']['userID'])) {
        $loggedInUserID = intval($_SESSION['user']['userID']);
        echo "<!-- DEBUG: Logged in user ID (array format): $loggedInUserID -->\n";
    } elseif (is_numeric($_SESSION['user'])) {
        $loggedInUserID = intval($_SESSION['user']);
        echo "<!-- DEBUG: Logged in user ID (legacy format): $loggedInUserID -->\n";
    }
} else {
    echo "<!-- DEBUG: No user session found -->\n";
}

// Determine which user profile to show
$profileUserID = $viewingUserID ? intval($viewingUserID) : $loggedInUserID;
$isOwnProfile = ($profileUserID === $loggedInUserID);

echo "<!-- DEBUG: profileUserID = $profileUserID -->\n";
echo "<!-- DEBUG: isOwnProfile = " . ($isOwnProfile ? 'true' : 'false') . " -->\n";

// Fetch user data if we have a valid user ID
if ($profileUserID) {
    echo "<!-- DEBUG: Attempting to fetch profile data for user $profileUserID -->\n";

    // Fetch basic user details
    $sql = "SELECT userName, firstName, lastName, userBio, profilePicture, dateOfBirth 
            FROM User 
            WHERE userID = ?";
    echo "<!-- DEBUG: User query: $sql -->\n";

    $stmt = mysqli_prepare($con, $sql);
    if (!$stmt) {
        echo "<!-- DEBUG: Prepare failed: " . mysqli_error($con) . " -->\n";
    } else {
        mysqli_stmt_bind_param($stmt, "i", $profileUserID);

        if (!mysqli_stmt_execute($stmt)) {
            echo "<!-- DEBUG: Execute failed: " . mysqli_stmt_error($stmt) . " -->\n";
        } else {
            $result = mysqli_stmt_get_result($stmt);
            if (!$result) {
                echo "<!-- DEBUG: Get result failed: " . mysqli_stmt_error($stmt) . " -->\n";
            } else {
                $userData = mysqli_fetch_assoc($result);
                if ($userData) {
                    echo "<!-- DEBUG: Found user data -->\n";
                    $user = array_merge($user, $userData);
                    echo "<!-- DEBUG: Merged user data: " . json_encode($user) . " -->\n";
                } else {
                    echo "<!-- DEBUG: No user found with ID $profileUserID -->\n";
                }
            }
        }
        mysqli_stmt_close($stmt);
    }

    // Fetch player stats
    $sql = "SELECT 
                COUNT(*) AS totalGames,
                COALESCE(SUM(points), 0) AS totalPoints, 
                COALESCE(AVG(points), 0) AS avgPoints,
                COALESCE(SUM(rebounds), 0) AS totalRebounds, 
                COALESCE(AVG(rebounds), 0) AS avgRebounds,
                COALESCE(SUM(assists), 0) AS totalAssists, 
                COALESCE(AVG(assists), 0) AS avgAssists,
                COALESCE(SUM(steals), 0) AS totalSteals, 
                COALESCE(AVG(steals), 0) AS avgSteals,
                COALESCE(SUM(blocks), 0) AS totalBlocks, 
                COALESCE(AVG(blocks), 0) AS avgBlocks,
                COALESCE(SUM(turnovers), 0) AS totalTurnovers, 
                COALESCE(AVG(turnovers), 0) AS avgTurnovers
            FROM PlayerStat
            WHERE userID = ?";
    echo "<!-- DEBUG: Stats query: $sql -->\n";

    $stmt = mysqli_prepare($con, $sql);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "i", $profileUserID);
        if (mysqli_stmt_execute($stmt)) {
            $result = mysqli_stmt_get_result($stmt);
            if ($result) {
                $statsData = mysqli_fetch_assoc($result);
                if ($statsData) {
                    echo "<!-- DEBUG: Found stats data -->\n";
                    $stats = array_merge($stats, $statsData);
                    echo "<!-- DEBUG: Merged stats data: " . json_encode($stats) . " -->\n";
                } else {
                    echo "<!-- DEBUG: No stats found for user $profileUserID -->\n";
                }
            }
        }
        mysqli_stmt_close($stmt);
    }

    // Fetch recent game logs
    $sql = "SELECT statDate, gameType, points, rebounds, assists, steals, blocks, turnovers
            FROM PlayerStat
            WHERE userID = ?
            ORDER BY statDate DESC
            LIMIT 5";
    echo "<!-- DEBUG: Game logs query: $sql -->\n";

    $stmt = mysqli_prepare($con, $sql);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "i", $profileUserID);
        if (mysqli_stmt_execute($stmt)) {
            $gameLogs = mysqli_stmt_get_result($stmt);
            echo "<!-- DEBUG: Found " . mysqli_num_rows($gameLogs) . " game logs -->\n";
        }
        mysqli_stmt_close($stmt);
    }
} else {
    echo "<!-- DEBUG: No profileUserID available -->\n";
}


// Calculate age
function calculateAge($dob)
{
    if (empty($dob) || $dob === "N/A") {
        return "N/A";
    }
    try {
        $dobDate = new DateTime($dob);
        $today = new DateTime();
        return $today->diff($dobDate)->y;
    } catch (Exception $e) {
        echo "<!-- DEBUG: Age calculation error: " . $e->getMessage() . " -->\n";
        return "N/A";
    }
}

$age = calculateAge($user["dateOfBirth"]);
echo "<!-- DEBUG: Calculated age: $age -->\n";

// Final debug output
echo "<!-- DEBUG: Final user data: " . json_encode($user) . " -->\n";
echo "<!-- DEBUG: Final stats data: " . json_encode($stats) . " -->\n";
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
    <style>
        /* Settings Popup Styles */

        .settingsPopup {
            display: none;
            /* Hidden by default */
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background-color: var(--background-color);
            padding: 20px;
            border-radius: 10px;
            border: 2px solid var(--accent-color);
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.2);
            z-index: 1002;
            height: auto;
            text-align: center;
        }

        .settings-container {
            width: 80vw;
            max-width: 1000px;
            height: 80vh;
            max-height: 700px;
            padding: 0;
            overflow: hidden;
        }

        .settings-header {
            padding: 20px;
            margin: 0;
            border-bottom: 1px solid #aa3509;
            font-size: 1.5rem;
        }

        .settings-layout {
            display: flex;
            height: calc(100% - 70px);
        }

        .settings-sidebar {
            width: 30%;
            border-right: 1px solid #aa3509;
            overflow-y: auto;
        }

        .settings-content {
            width: 70%;
            padding: 20px;
            overflow-y: auto;
        }

        .settings-menu {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .menu-item {
            display: flex;
            align-items: center;
            padding: 15px 20px;
            cursor: pointer;
            transition: background-color 0.2s;
        }

        .menu-item:hover {
            background-color: rgb(247, 225, 151);
        }

        .menu-item.active {
            background-color: #f0d57d;
            border-left: 3px solid var(--accent-color);
        }

        .menu-item img {
            width: 20px;
            height: 20px;
            margin-right: 15px;
            opacity: 0.7;
        }

        .menu-item.active img {
            opacity: 1;
        }

        .menu-item span {
            font-size: 0.95rem;
        }

        .settings-section {
            display: none;
            animation: fadeIn 0.3s ease;
        }

        .settings-section.active {
            display: block;
        }

        .form-field {
            margin-bottom: 20px;
        }

        .form-field input,
        .form-field textarea,
        .form-field select {
            width: 96%;
            padding: 10px;
            border: 1px solid #aa3509;
            border-radius: 4px;
            font-size: 0.95rem;
        }

        .form-field textarea {
            min-height: 100px;
            resize: vertical;
        }

        .form-row {
            display: flex;
            gap: 15px;
        }

        .form-row .form-field {
            flex: 1;
        }

        .profile-picture-upload {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .current-profile-pic {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            object-fit: cover;
        }

        .save-button {
            background-color: var(--accent-color);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.95rem;
            transition: background-color 0.2s;
        }

        .save-button:hover {
            background-color: #0056b3;
        }

        .logout-button {
            background-color: #dc3545;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.95rem;
            transition: background-color 0.2s;
        }

        .logout-button:hover {
            background-color: #c82333;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateX(10px);
            }

            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        /* Add to your existing CSS */
        .switch-container {
            display: flex;
            align-items: center;
            margin-bottom: 10px;
            justify-content: space-between;
        }

        .switch {
            position: relative;
            display: inline-block;
            width: 50px;
            height: 24px;
            margin-left: 10px;
        }

        .switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }

        .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #ccc;
            transition: .4s;
            border-radius: 24px;
        }

        .slider:before {
            position: absolute;
            content: "";
            height: 16px;
            width: 16px;
            left: 4px;
            bottom: 4px;
            background-color: white;
            transition: .4s;
            border-radius: 50%;
        }

        input:checked+.slider {
            background-color: var(--accent-color);
        }

        input:checked+.slider:before {
            transform: translateX(26px);
        }

        .switch-label {
            margin-left: 10px;
            font-size: 0.9rem;
        }

        @media screen and (max-width: 768px) {
            .settingsPopup {
                width: 95vw;
                height: 90vh;
                max-height: none;
                overflow-y: auto;
                padding: 10px;
            }

            .settings-container {
                width: 100%;
                height: auto;
            }

            .settings-layout {
                flex-direction: column;
                height: auto;
            }

            .settings-sidebar,
            .settings-content {
                width: 100%;
                height: auto;
                border: none;
                padding: 10px;
            }

            .settings-sidebar {
                border-bottom: 1px solid #aa3509;
            }

            .form-row {
                flex-direction: column;
                gap: 0;
            }

            .form-field input,
            .form-field textarea {
                width: 100%;
            }

            #profileForm {
                padding-bottom: 50px;       /* Adds space under last input (bio/profile image) */
            }

            .settings-content {
                max-height: 100vh;
                overflow-y: auto;
                padding-bottom: 250px; /* give extra space for bottom inputs + keyboard */
                scroll-behavior: smooth; /* optional but smooths user scroll */
            }

            html, body {
                height: 100%;
                overflow: hidden; /* prevent iOS rubber banding effect */
            }

            body {
                overscroll-behavior: contain; /* prevent bouncing when scrolling to top */
            }
        }


    </style>

    <main class="main-content" id="profile-page">

        <div id="loginPopup" class="popup">
            <div class="popup-content">
                <span class="close">&times;</span>
                <h2 class="popup-header">Login Required</h2>
                <form id="loginForm">
                    <label for="email" class="popup-label">Email:</label>
                    <input type="email" id="login-email" name="email" required class="popup-input"
                        maxlength="45" autocomplete="email">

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
        <div id="settingsPopup" class="settingsPopup">
            <div class="popup-content settings-container">
                <!-- Close Button -->
                <span class="close">&times;</span>

                <!-- Settings Header -->
                <h2 class="settings-header">Settings</h2>

                <div class="settings-layout">
                    <!-- Left Sidebar Navigation -->
                    <div class="settings-sidebar">
                        <ul class="settings-menu">
                            <li class="menu-item active" data-section="profile">
                                <img src="Images/Icons/profileIcon.svg" alt="Profile">
                                <span>Profile Information</span>
                            </li>
                            <!--
                             <li class="menu-item" data-section="account">
                                <img src="Images/Icons/settingsWheel.svg" alt="Account">
                                <span>Account Settings</span>
                            </li>
    -->

                            <li class="menu-item" data-section="privacy">
                                <img src="Images/Icons/lockIcon.png" alt="Privacy">
                                <span>Privacy & Security</span>
                            </li>
                            <li class="menu-item" data-section="notifications">
                                <img src="Images/Icons/bellIcon.png" alt="Notifications">
                                <span>Notifications</span>
                            </li>
                            <li class="menu-item" data-section="password">
                                <img src="Images/Icons/keyIcon.png" alt="Password">
                                <span>Change Password</span>
                            </li>
                            <li class="menu-item" data-section="logout">
                                <img src="Images/Icons/exitIcon.png" alt="Logout">
                                <span>Logout</span>
                            </li>
                        </ul>
                    </div>

                    <!-- Right Content Area -->
                    <div class="settings-content">
                        <!-- Profile Section (default visible) -->
                        <div class="settings-section active" id="profile-section">
                            <h3>Profile Information</h3>
                            <form id="profileForm" method="POST" action="updateProfile.php">
                                <!-- Username -->
                                <div class="form-field">
                                    <label for="userName">Username</label>
                                    <input type="text" id="userName" name="userName" value="<?php echo htmlspecialchars($user['userName'] ?? ''); ?>">
                                </div>

                                <!-- Name Fields -->
                                <div class="form-row">
                                    <div class="form-field">
                                        <label for="firstName">First Name</label>
                                        <input type="text" id="firstName" name="firstName" value="<?php echo htmlspecialchars($user['firstName'] ?? ''); ?>">
                                    </div>
                                    <div class="form-field">
                                        <label for="lastName">Last Name</label>
                                        <input type="text" id="lastName" name="lastName" value="<?php echo htmlspecialchars($user['lastName'] ?? ''); ?>">
                                    </div>
                                </div>
                                <!-- Email -->
                                <div class="form-field">
                                    <label for="email">Email</label>
                                    <input type="email" id="email" name="email"
                                        value="<?php echo htmlspecialchars($user['email'] ?? $_SESSION['user']['email'] ?? ''); ?>"
                                        required>
                                </div>

                                <!-- Bio -->
                                <div class="form-field">
                                    <label for="userBio">Bio</label>
                                    <textarea id="userBio" name="userBio"><?php echo htmlspecialchars($user['userBio'] ?? ''); ?></textarea>
                                </div>

                                <!-- Profile Picture Section -->
                                <div class="form-field">
                                    <label>Profile Picture</label>
                                    <div class="profile-picture-upload">
                                        <img src="<?php echo htmlspecialchars($user['profilePicture'] ?? 'Images/Icons/profileIcon.svg'); ?>"
                                            alt="Profile" class="current-profile-pic" id="currentProfilePic">
                                        <input type="file" id="profilePictureUpload" name="profilePictureUpload" accept="image/*" style="display: none;">
                                        <button type="button" id="uploadPhotoButton" class="upload-button">Change Photo</button>
                                        <span id="profilePhotoError" style="color: red; display: block; margin-top: 5px;"></span>
                                    </div>
                                    <input type="hidden" id="profilePicture" name="profilePicture" value="<?php echo htmlspecialchars($user['profilePicture'] ?? ''); ?>">
                                </div>
                                <button type="submit" class="save-button">Save Changes</button>
                            </form>
                        </div>

                        <!-- Account Settings Section (hidden by default) 
                        <div class="settings-section" id="account-section">
                            <h3>Account Settings</h3>
                            <div class="account-options">
                                <div class="option-item">
                                    <h4>Language Preferences</h4>
                                    <select class="language-select">
                                        <option>English</option>
                                        <option>Spanish</option>
                                        <option>French</option>
                                    </select>
                                </div>
                                <div class="option-item">
                                    <h4>Theme</h4>
                                    <div class="theme-options">
                                        <button class="theme-option light">Light</button>
                                        <button class="theme-option dark">Dark</button>
                                        <button class="theme-option system">System</button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        -->

                        <!-- Privacy Section -->
                        <div class="settings-section" id="privacy-section">
                            <h3>Privacy Settings</h3>
                            <form id="privacyForm">
                                <div class="form-field">
                                    <label class="switch-container">
                                        <span>Profile Visibility</span>
                                        <label class="switch">
                                            <input type="checkbox" name="profilePublic" checked>
                                            <span class="slider round"></span>
                                        </label>
                                        <span class="switch-label">Public Profile</span>
                                    </label>
                                </div>

                                <div class="form-field">
                                    <label class="switch-container">
                                        <span>Activity Visibility</span>
                                        <label class="switch">
                                            <input type="checkbox" name="activityPublic" checked>
                                            <span class="slider round"></span>
                                        </label>
                                        <span class="switch-label">Show My Activity</span>
                                    </label>
                                </div>

                                <div class="form-field">
                                    <label class="switch-container">
                                        <span>Friend Requests</span>
                                        <label class="switch">
                                            <input type="checkbox" name="allowFriendRequests" checked>
                                            <span class="slider round"></span>
                                        </label>
                                        <span class="switch-label">Allow Friend Requests</span>
                                    </label>
                                </div>

                                <div class="form-field">
                                    <label class="switch-container">
                                        <span>Message Privacy</span>
                                        <select name="messagePrivacy" class="popup-input" style="width: 35% !important;">
                                            <option value="all">Everyone can message me</option>
                                            <option value="friends">Friends only</option>
                                            <option value="none">No one</option>
                                        </select>
                                    </label>
                                </div>

                                <button type="submit" class="save-button">Save Privacy Settings</button>
                            </form>
                        </div>

                        <!-- Notifications Section -->
                        <div class="settings-section" id="notifications-section">
                            <h3>Notification Preferences</h3>
                            <form id="notificationsForm">
                                <div class="form-field">
                                    <h4>Email Notifications</h4>
                                    <label class="switch-container">
                                        <span>Event Invitations</span>
                                        <label class="switch">
                                            <input type="checkbox" name="emailEventInvites" checked>
                                            <span class="slider round"></span>
                                        </label>
                                    </label>

                                    <label class="switch-container">
                                        <span>Friend Requests</span>
                                        <label class="switch">
                                            <input type="checkbox" name="emailFriendRequests" checked>
                                            <span class="slider round"></span>
                                        </label>
                                    </label>

                                    <label class="switch-container">
                                        <span>Game Updates</span>
                                        <label class="switch">
                                            <input type="checkbox" name="emailGameUpdates" checked>
                                            <span class="slider round"></span>
                                        </label>
                                    </label>
                                </div>

                                <div class="form-field">
                                    <h4>Push Notifications</h4>
                                    <label class="switch-container">
                                        <span>New Messages</span>
                                        <label class="switch">
                                            <input type="checkbox" name="pushMessages" checked>
                                            <span class="slider round"></span>
                                        </label>
                                    </label>

                                    <label class="switch-container">
                                        <span>Upcoming Events</span>
                                        <label class="switch">
                                            <input type="checkbox" name="pushEventReminders" checked>
                                            <span class="slider round"></span>
                                        </label>
                                    </label>
                                </div>

                                <button type="submit" class="save-button">Save Notification Settings</button>
                            </form>
                        </div>
                        <!-- Password Section -->
                        <div class="settings-section" id="password-section">
                            <h3>Change Password</h3>
                            <form id="passwordForm" method="POST">
                                <div class="form-field">
                                    <label for="currentPassword">Current Password</label>
                                    <input type="password" id="currentPassword" name="currentPassword" required>
                                </div>
                                <div class="form-field">
                                    <label for="newPassword">New Password</label>
                                    <input type="password" id="newPassword" name="newPassword" required minlength="8">
                                </div>
                                <div class="form-field">
                                    <label for="confirmPassword">Confirm New Password</label>
                                    <input type="password" id="confirmPassword" name="confirmPassword" required minlength="8">
                                </div>
                                <button type="submit" class="save-button">Change Password</button>
                            </form>
                        </div>

                        <!-- Logout Section -->
                        <div class="settings-section" id="logout-section">
                            <h3>Logout</h3>
                            <div class="logout-content">
                                <p>Are you sure you want to log out?</p>
                                <form method="POST" action="logout.php">
                                    <button type="submit" class="logout-button">Logout</button>
                                </form>
                            </div>
                        </div>
                    </div>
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
        <!-- Profile Container -->
        <div class="profile-container">
            <div class="profile-header">
                <div class="profileheader-container">
                    <!-- Profile Image -->
                    <img src="<?php echo !empty($user['profilePicture']) ? htmlspecialchars($user['profilePicture']) : 'Images/Icons/profileIcon.svg'; ?>"
                        alt="Profile" class="profile-image">

                    <!-- setting button -->
                    <button class="profile-settings-button" id="settingsButton">
                        <img src="Images/Icons/settingsWheel.svg" alt="Settings" class="settings-icon">
                    </button>
                </div>

                <!-- Profile Info -->
                <div class="profilefriends-container">
                    <div class="profile-info">
                        <h2><?php echo htmlspecialchars($user["userName"] ?? "Unknown User"); ?></h2>
                        <h3>Player</h3>
                    </div>
                    <!-- Friends Section -->
                    <div class="friends-section">
                        <button class="orange-button" id="seeFriendsButton">See Friends</button>
                        <button class="orange-button" id="addFriendsButton">Add Friends</button>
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

                <!-- Game Logs Section -->
                <div class="game-logs-container">
                    <h2>Recent Games</h2>
                    <div class="game-logs">
                        <table>
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Type</th>
                                    <th>PTS</th>
                                    <th>REB</th>
                                    <th>AST</th>
                                    <th>STL</th>
                                    <th>BLK</th>
                                    <th>TO</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (isset($gameLogs) && mysqli_num_rows($gameLogs) > 0): ?>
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
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="8">No games logged yet</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Popup Container -->
                <div id="addStatsPopup" class="addStatsPopup" style="display: none;">
                    <div class="popup-content">
                        <!-- Close Button -->
                        <span class="close">&times;</span>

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
                    <button id="addStatsButton" style="background-color: var(--accent-color); color: white; font-size: 18px; padding: 12px 24px; border: none; border-radius: 8px; cursor: pointer; transition: background-color 0.3s ease;">Add Stats</button>
                    <!-- <button id="seeGameLog">Game Log</button>   REMOVED GAME LOG BUTTON FOR NOW-->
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
            function openPopupAuth(popupElement) {
                requireLogin(function() {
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

            const menuItems = document.querySelectorAll('.settings-menu .menu-item');

            menuItems.forEach(item => {
                item.addEventListener('click', function() {
                    // Remove active class from all items
                    menuItems.forEach(i => i.classList.remove('active'));

                    // Add active class to clicked item
                    this.classList.add('active');

                    // Get the section to show
                    const sectionId = this.getAttribute('data-section') + '-section';

                    // Hide all sections
                    document.querySelectorAll('.settings-section').forEach(section => {
                        section.classList.remove('active');
                    });

                    // Show the selected section
                    document.getElementById(sectionId).classList.add('active');

                    // Special handling for logout
                    if (this.getAttribute('data-section') === 'logout') {
                        // You might want to add confirmation logic here
                    }
                });
            });

            // Profile picture upload
            const uploadButton = document.getElementById('uploadPhotoButton');
            const fileInput = document.getElementById('profilePictureUpload');
            const profilePic = document.querySelector('.current-profile-pic');

            if (uploadButton && fileInput) {
                uploadButton.addEventListener('click', function() {
                    fileInput.click();
                });

                fileInput.addEventListener('change', function() {
                    if (this.files && this.files[0]) {
                        const reader = new FileReader();

                        reader.onload = function(e) {
                            profilePic.src = e.target.result;
                        }

                        reader.readAsDataURL(this.files[0]);
                    }
                });
            }

            // Handle form submissions
            function handleFormSubmission(formId, url, successCallback) {
                const form = document.getElementById(formId);
                if (!form) return;

                form.addEventListener("submit", function(event) {
                    event.preventDefault();
                    const formData = new FormData(form);

                    fetch(url, {
                            method: "POST",
                            body: formData,
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                alert(data.message || "Changes saved successfully!");
                                if (typeof successCallback === 'function') {
                                    successCallback(data);
                                }
                            } else {
                                alert(data.message || "Error saving changes");
                            }
                        })
                        .catch(error => {
                            console.error("Error:", error);
                            alert("An error occurred. Please try again.");
                        });
                });
            }

            // Add these after your existing handleFormSubmission calls
            handleFormSubmission("privacyForm", "updatePrivacy.php", function(data) {
                // Optional callback after privacy settings save
            });

            handleFormSubmission("notificationsForm", "updateNotifications.php", function(data) {
                // Optional callback after notification settings save
            });

            handleFormSubmission("profileForm", "updateProfile.php", function(data) {
                // Optional: Update any dynamic content on the page if needed
                if (data.newPicture) {
                    document.getElementById('currentProfilePic').src = data.newPicture;
                    // Update profile picture in other parts of the page if needed
                    const profilePics = document.querySelectorAll('.profile-pic-in-header');
                    profilePics.forEach(pic => pic.src = data.newPicture);
                }
            });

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

            handleFormSubmission("settingsForm", "updateProfile.php", function() {
                closePopup(settingsPage);
                toggleOverlay();
                location.reload();
            });

            // Handle password form submission
            document.getElementById('passwordForm').addEventListener('submit', function(e) {
                e.preventDefault();

                // Client-side validation
                const currentPassword = document.getElementById('currentPassword').value;
                const newPassword = document.getElementById('newPassword').value;
                const confirmPassword = document.getElementById('confirmPassword').value;

                if (!currentPassword || !newPassword || !confirmPassword) {
                    alert('All fields are required');
                    return;
                }

                if (newPassword !== confirmPassword) {
                    alert('New passwords must match');
                    return;
                }

                if (newPassword.length < 8) {
                    alert('Password must be at least 8 characters');
                    return;
                }

                // Submit via AJAX
                const formData = new FormData(this);
                formData.append('formType', 'password');

                fetch('updateProfile.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            alert(data.message);
                            document.getElementById('passwordForm').reset();
                        } else {
                            alert('Error: ' + data.message);
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('An error occurred');
                    });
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

            document.addEventListener("click", function(event) {
                if (event.target.classList.contains("close")) {
                    const popup = event.target.closest(".addStatsPopup");
                    if (popup) {
                        closePopup(popup);
                    }
                }
            });

            document.addEventListener("click", function(event) {
                if (event.target.classList.contains("close")) {
                    const popup = event.target.closest(".settingsPopup");
                    if (popup) {
                        closePopup(popup);
                    }
                }
            });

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



            document.getElementById('profilePictureUpload').addEventListener('change', function(e) {
                const file = e.target.files[0];
                const errorElement = document.getElementById('profilePhotoError');
                errorElement.textContent = '';

                // Basic validation
                if (!file) return;

                if (!file.type.match('image.*')) {
                    errorElement.textContent = 'Please select an image file';
                    return;
                }

                if (file.size > 2 * 1024 * 1024) { // 2MB limit
                    errorElement.textContent = 'File size must be less than 2MB';
                    return;
                }

                // Preview the image
                const reader = new FileReader();
                reader.onload = function(event) {
                    document.getElementById('currentProfilePic').src = event.target.result;
                };
                reader.readAsDataURL(file);

                // Upload the image immediately
                uploadProfilePicture(file);
            });

            function uploadProfilePicture(file) {
                const formData = new FormData();
                formData.append('profilePhoto', file);
                formData.append('userID', <?php echo $loggedInUserID ?? 0; ?>);

                fetch('updateProfilePicture.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        const errorElement = document.getElementById('profilePhotoError');
                        if (data.success) {
                            // Update the hidden field and display success
                            document.getElementById('profilePicture').value = data.filePath;
                            document.getElementById('currentProfilePic').src = data.filePath;
                            errorElement.textContent = '';
                            alert('Profile picture updated successfully!');
                        } else {
                            errorElement.textContent = data.message || 'Error uploading photo';
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        document.getElementById('profilePhotoError').textContent = 'An error occurred during upload';
                    });
            }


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
            })

        });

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

            document.getElementById('userBio').addEventListener('focus', function () {
                setTimeout(() => {
                    window.scrollTo({ top: 100, behavior: 'smooth' }); // adjust as needed
                }, 300);
            });

        });
    </script>
</body>

</html>