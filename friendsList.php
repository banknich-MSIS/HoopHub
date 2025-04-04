<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
// Ensure user session contains userID
$loggedInUserID = null;

if (isset($_SESSION['user'])) {
    // Ensure user session contains userID
    if (is_array($_SESSION['user']) && isset($_SESSION['user']['userID'])) {
        $loggedInUserID = intval($_SESSION['user']['userID']);
    } elseif (is_numeric($_SESSION['user'])) {
        $loggedInUserID = intval($_SESSION['user']);
    }
}

// Database Connection
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die("Couldn't connect to database: " . mysqli_connect_error());
}

// Handle Friend Removal
if (isset($_GET['removeFriend'])) {
    $friendID = intval($_GET['removeFriend']);
    $sql = "DELETE FROM Friendship WHERE (userID1 = ? AND userID2 = ?) OR (userID1 = ? AND userID2 = ?)";
    $stmt = mysqli_prepare($con, $sql);
    mysqli_stmt_bind_param($stmt, "iiii", $loggedInUserID, $friendID, $friendID, $loggedInUserID);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    mysqli_close($con);
    header("Location: friendsList.php");
    exit();
}

// Get Filter Option
$filter = isset($_GET['filter']) ? $_GET['filter'] : "all";

// Fetch Friends and Check Online Status
$sql = "SELECT u.userID, u.userName, u.profilePicture,
        (CASE WHEN ap.userID IS NOT NULL THEN 'active' ELSE 'inactive' END) AS status,
        c.name AS courtName
        FROM Friendship f
        JOIN User u ON (u.userID = f.userID1 OR u.userID = f.userID2)
        LEFT JOIN ActivePlayers ap ON u.userID = ap.userID
        LEFT JOIN Court c ON ap.courtID = c.courtID
        WHERE (f.userID1 = ? OR f.userID2 = ?) AND f.status = 'accepted' AND u.userID != ?";

$stmt = mysqli_prepare($con, $sql);
mysqli_stmt_bind_param($stmt, "iii", $loggedInUserID, $loggedInUserID, $loggedInUserID);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$friends = [];
while ($row = mysqli_fetch_assoc($result)) {
    if ($filter == "online" && $row['status'] !== "active") continue;
    if ($filter == "offline" && $row['status'] !== "inactive") continue;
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
    <link rel="apple-touch-icon" href="Images\Icons\HoopHubBallIphoneIcon.png">
    <link href="styles.css" rel="stylesheet">
</head>

<body>
    <header>
        <nav>
            <!-- Mobile-Specific Elements -->
            <div class="mobile-nav">
                <div class="overlay" id="overlay"></div>
                <!-- Hamburger Menu Icon -->
                <div class="hamburger">☰</div>

                <div class="hoop-hub-text">
                    <a href="home.php"><img src="Images/Icons/hoopHubBallLogo.svg" alt="HoopHub Logo">Hoop Hub</a>
                </div>
                <div class="user-icon">
                    <a href="myProfile.php"><img src="Images/Icons/profileIcon.svg" alt="User Icon"></a>
                </div>
            </div>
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
        <h1>Friends List</h1>

        <!-- Filter Form -->
        <div class="filter-container">
            <form method="GET" action="friendsList.php">
                <label><input type="radio" name="filter" value="all" <?= $filter == "all" ? "checked" : "" ?>> Show All</label>
                <label><input type="radio" name="filter" value="online" <?= $filter == "online" ? "checked" : "" ?>> Online Only</label>
                <label><input type="radio" name="filter" value="offline" <?= $filter == "offline" ? "checked" : "" ?>> Offline Only</label>
                <button type="submit">Apply Filters</button>
            </form>
        </div>

        <div class="results">
            <h3>Your Friends</h3>
            <div id="resultsContainer">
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
                                    <span class="status-circle <?= $friend['status'] == 'active' ? 'active' : 'inactive' ?>"></span>
                                    <span class="<?= $friend['status'] == 'active' ? 'status-text green' : 'status-text red' ?>">
                                        <?= $friend['status'] == 'active' ? "Active at " . htmlspecialchars($friend['courtName']) : "Inactive" ?>
                                    </span>
                                </p>
                            </div>
                            <div class="user-actions">
                                <button class="remove-friend-btn" onclick="confirmRemove(<?php echo $friend['userID']; ?>)">Remove Friend</button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>No friends found.</p>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <div id="removeFriendPopup" class="popup">
        <div class="popup-content">
            <p>Are you sure you want to remove this user as a friend?</p>
            <div class="popup-buttons">
                <button id="confirmRemoveBtn">Yes</button>
                <button onclick="closePopup()">Cancel</button>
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