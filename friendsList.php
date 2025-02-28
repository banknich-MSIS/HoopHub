<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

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
        $_SESSION['user'] = ['userID' => $loggedInUserID]; // Store it properly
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

    // Remove friendship from the database
    $con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
    if ($con) {
        $sql = "DELETE FROM Friendship WHERE (userID1 = ? AND userID2 = ?) OR (userID1 = ? AND userID2 = ?)";
        $stmt = mysqli_prepare($con, $sql);
        mysqli_stmt_bind_param($stmt, "iiii", $loggedInUserID, $friendID, $friendID, $loggedInUserID);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        mysqli_close($con);
    }

    // Redirect back to the friends list after removing a friend
    header("Location: friendsList.php");
    exit();
}

// Connecting to the Team 44 database
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die("Couldn't connect to database: " . mysqli_connect_error());
}

// Array to store friends
$friends = [];

// Query to get all friends of the logged-in user
$sql = "SELECT u.userID, u.userName, u.profilePicture 
        FROM Friendship f
        JOIN User u ON (u.userID = f.userID1 OR u.userID = f.userID2)
        WHERE (f.userID1 = ? OR f.userID2 = ?) AND f.status = 'accepted' AND u.userID != ?";
$stmt = mysqli_prepare($con, $sql);
mysqli_stmt_bind_param($stmt, "iii", $loggedInUserID, $loggedInUserID, $loggedInUserID);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

// Store results in an array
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
    <link rel="icon" type="image/x-icon" href="Images\Icons\hoopHubBallLogo.svg">
    <link href="styles2.css" rel="stylesheet">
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
                <li><a href="userSearch.php">User Search</a></li>
                <li><a href="gameInvite.php">Game Invite</a></li>
                <li><a href="friendsList.php">Friends List</a></li>
                <li>
                    <a href="myProfile.php" class="user-account-button">
                        <span class="icon"><img src="Images/Icons/profileIcon.svg" alt="Profile Icon"></span>
                    </a>
                </li>
            </ul>
        </nav>
    </header>

    <!-- Main content for the Friends List -->
    <main class="main-content">
        <h1>Friends List</h1>

        <div class="results">
            <h3>Your Friends</h3>
            <div id="resultsContainer">
                <?php if (!empty($friends)): ?>
                    <?php foreach ($friends as $friend): ?>
                        <div class="user-result">
                            <!-- Profile picture (replace with preset user icon) -->
                            <img src="Images/Icons/profileIcon.svg" alt="Profile" class="profile-pic">
                            <!-- User info section -->
                            <div class="user-info">
                                <p class="username">
                                    <a href="viewProfile.php?userID=<?php echo $friend['userID']; ?>">
                                        <?php echo htmlspecialchars($friend['userName']); ?>
                                    </a>
                                </p>
                                <p class="user-status">
                                    <span class="status-circle online"></span> Online
                                </p>
                            </div>
                            <!-- Remove Friend button (aligned all the way to the right) -->
                            <div class="user-actions">
                                <button class="remove-friend-btn" onclick="confirmRemove(<?php echo $friend['userID']; ?>)">Remove Friend</button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>You have no friends added yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- This is the popup if you try to remove a friend -->
    <div id="removeFriendPopup" class="popup">
        <div class="popup-content">
            <p>Are you sure you want to remove this user as a friend?</p>
            <div class="popup-buttons">
                <button id="confirmRemoveBtn">Yes</button>
                <button onclick="closePopup()">Cancel</button>
            </div>
        </div>
    </div>

    <!-- JavaScript for popup functionality  -->
    <script>
        let userIDToRemove = 0;

        function confirmRemove(userID) {
            userIDToRemove = userID;
            document.getElementById("removeFriendPopup").style.display = "block";
        }

        function closePopup() {
            document.getElementById("removeFriendPopup").style.display = "none";
        }

        document.getElementById("confirmRemoveBtn").addEventListener("click", function() {
            window.location.href = "friendsList.php?removeFriend=" + userIDToRemove;
        });
    </script>

    <footer>
        <div class="banner"></div>
        <div class="footer-content">
            <div class="footer-column">
                <h3>Company</h3>
                <ul>
                    <li><a href="aboutUs.php">About Us</a></li>
                    <li><a href="#">Careers</a></li>
                    <li><a href="#">Partnerships</a></li>
                </ul>
            </div>
            <div class="footer-column">
                <h3>Social</h3>
                <ul>
                    <li><a href="#">Twitter</a></li>
                    <li><a href="#">Facebook</a></li>
                    <li><a href="#">Instagram</a></li>
                </ul>
            </div>
            <div class="footer-column">
                <h3>Resources</h3>
                <ul>
                    <li><a href="#">Blog</a></li>
                    <li><a href="#">FAQ's</a></li>
                    <li><a href="#">Support</a></li>
                </ul>
            </div>
            <div class="footer-column">
                <h3>Legal</h3>
                <ul>
                    <li><a href="#">Terms</a></li>
                    <li><a href="#">Privacy</a></li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; 2024 Hoop Hub. All rights reserved.</p>
        </div>
    </footer>
    <script>
        function toggleNav() {
            const navLinks = document.getElementById("nav-links");
            navLinks.classList.toggle("active");
        }
    </script>
</body>

</html>