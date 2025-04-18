<?php
session_start();

// Check if the user is logged in
$isLoggedIn = isset($_SESSION['user']['userID']);

$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die("Error: Could not connect to the database.");
}

$myID = $isLoggedIn ? (int)$_SESSION['user']['userID'] : 0;

// First get favorite status for all friends (keep this part)
$favorites = [];
$favQuery = "SELECT targetID FROM Favorite WHERE userID = $myID AND targetType IN ('friend', 'trainer')";
$favResult = mysqli_query($con, $favQuery);
while ($row = mysqli_fetch_assoc($favResult)) {
    $favorites[$row['targetID']] = true;
}

// Modified query for friends with unread message info
$query = "
SELECT 
    u.userID,
    u.userName,
    u.profilePicture,
    f.status,
    f.userID1,
    f.userID2,
    ap.courtID AS activeCourtID,
    ap.checkInTime AS activeCheckInTime,
    c.name AS activeCourtName,
    lp.courtID AS lastCourtID,
    lp.checkOutTime AS lastPlayedTime,
    lc.name AS lastCourtName,
    (SELECT COUNT(*) FROM Messages 
     WHERE sender_id = u.userID AND receiver_id = $myID AND is_read = 0) AS unreadCount
FROM Friendship f
JOIN User u ON (u.userID = IF(f.userID1 = $myID, f.userID2, f.userID1))
LEFT JOIN ActivePlayers ap ON ap.userID = u.userID
LEFT JOIN Court c ON ap.courtID = c.courtID
LEFT JOIN (
    SELECT userID, courtID, checkOutTime
    FROM lastPlayed
    WHERE (userID, checkOutTime) IN (
        SELECT userID, MAX(checkOutTime)
        FROM lastPlayed
        GROUP BY userID
    )
) lp ON lp.userID = u.userID
LEFT JOIN Court lc ON lp.courtID = lc.courtID
WHERE f.userID1 = $myID OR f.userID2 = $myID
";

$result = mysqli_query($con, $query);

// Process results with manual sorting
$friends = [];
$sentRequests = [];
$incomingRequests = [];

while ($row = mysqli_fetch_assoc($result)) {
    $friendID = $row['userID'];
    $isSender = $row['userID1'] == $myID;

    // Add favorite status
    $row['isFavorite'] = isset($favorites[$friendID]);
    $row['isOnline'] = !empty($row['activeCourtID']);

    switch ($row['status']) {
        case 'accepted':
            $friends[] = $row;
            break;
        case 'pending':
            if ($isSender) {
                $sentRequests[] = $row;
            } else {
                $incomingRequests[] = $row;
            }
            break;
    }
}

// Custom sorting function for friends
usort($friends, function ($a, $b) {
    // Favorites come first
    if ($a['isFavorite'] && !$b['isFavorite']) return -1;
    if (!$a['isFavorite'] && $b['isFavorite']) return 1;

    // Online comes before offline
    if ($a['isOnline'] && !$b['isOnline']) return -1;
    if (!$a['isOnline'] && $b['isOnline']) return 1;

    // Alphabetical by username
    return strcasecmp($a['userName'], $b['userName']);
});

function formatLastPlayedTime($timestamp)
{
    if (!$timestamp) return "Never played";

    // Get current time and the input timestamp
    $now = time();
    $then = strtotime($timestamp);

    // Calculate the difference in seconds
    $diff = $now - $then;

    // Define time units
    $days = floor($diff / (60 * 60 * 24));
    $hours = floor(($diff % (60 * 60 * 24)) / (60 * 60));
    $minutes = floor(($diff % (60 * 60)) / 60);

    if ($days > 1) {
        return "$days days ago";
    } elseif ($days == 1) {
        return "1 day ago";
    } elseif ($hours > 0) {
        return "$hours hour" . ($hours > 1 ? "s" : "") . " ago";
    } elseif ($minutes > 0) {
        return "$minutes minute" . ($minutes > 1 ? "s" : "") . " ago";
    } else {
        return "Just now";
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Friends List</title>
    <link rel="icon" type="image/x-icon" href="Images/Icons/hoopHubBallLogo.svg">
    <link rel="apple-touch-icon" href="Images\Icons\HoopHubBallIphoneIcon.png">
    <link href="styles.css" rel="stylesheet">
</head>

<style>
    /* Add to your styles.css */
    .profile-pic-container {
        position: relative;
        display: inline-block;
        width: 80px;
        height: 80px;
    }

    .profile-pic {
        width: 100%;
        height: 100%;
        border-radius: 50%;
        object-fit: cover;
    }

    .status-icon {
        position: absolute;
        bottom: 2px;
        right: 2px;
        width: 20px;
        height: 20px;
        border-radius: 50%;
        border: none;
        background: none;
    }

    /* Main Layout */
    .main-content {
        display: flex;
        min-height: calc(100vh - 150px);
        /* Adjust based on your header/footer */
        padding: 20px;
        gap: 20px;
    }

    /* Left Sidebar */
    .sidebar {
        flex: 1;
        display: flex;
        flex-direction: column;
    }

    .sidebar-section {
        border: 2px solid #aa3509;
        border-radius: 10px;
        padding: 15px;
        overflow-y: auto;
        height: 275px;
        width: 90%;
    }

    /* Right Main Content */
    .main {
        flex: 1;
        background-color: #ffb481;
        border-radius: 10px;
        padding: 20px;
        height: 687px;
    }

    /* Friend Cards */
    .friend-container {
        display: flex;
        flex-direction: column;
        gap: 15px;
        margin-top: 20px;
        height: 615px;
    }

    .friend-card {
        display: flex;
        align-items: center;
        background-color: #aa3509;
        border-radius: 8px;
        padding: 15px;
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        height: 85px;
        position: relative;
    }

    .friend-info {
        flex-grow: 1;
        min-width: 0;
        margin-left: 20px;
        /* Allows text truncation */
    }

    .friend-name {
        font-size: 1.4rem;
        font-weight: bold;
        color: #fff0bf;
        margin-bottom: 5px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .friend-status {
        font-size: 0.9rem;
        color: #fff0bf;
        margin-left: 5px;
    }

    .friend-actions {
        display: flex;
        flex-direction: column;
        gap: 8px;
        margin-left: auto;
        padding-left: 15px;
    }

    .friend-page-btn {
        background-color: #fff0bf;
        color: #551144;
        padding: 10px 30px;
        border: none;
        font-weight: bold;
        border-radius: 5px;
        cursor: pointer;
        white-space: nowrap;
        transition: background-color 0.3s ease;
    }

    .friend-page-btn:hover {
        background-color: rgb(239, 221, 162) !important;
    }

    /* Request Cards */
    .request-card {
        display: flex;
        align-items: center;
        padding: 10px;
        margin-bottom: 10px;
        border: none;
        background: #aa3509;
        border-radius: 8px;
    }

    .request-pic {
        width: 50px;
        height: 50px;
        border-radius: 50%;
        object-fit: cover;
        margin-right: 10px;
    }

    .request-info {
        flex-grow: 1;
        color: #fff0bf;
        margin-left: 5px;
    }

    .request-name {
        font-weight: bold;
        font-size: 1.1rem;
        color: #fff0bf;
        margin-left: 15px;
    }

    .request-actions {
        display: flex;
        gap: 5px;
    }

    .request-actions button {
        border: none;
        border-radius: 5px;
        padding: 10px 30px;
        font-weight: bold;
        cursor: pointer;
    }

    .accept-btn {
        background-color: #4CAF50;
        color: white;
    }

    .decline-btn {
        background-color: rgb(199, 34, 34);
        color: white;
    }

    .accept-btn:hover {
        background-color: rgb(58, 162, 61) !important;
    }

    .decline-btn:hover {
        background-color: rgb(181, 49, 49) !important;
    }

    /* Headers */
    h1 {
        font-size: 1.8rem;
        margin-bottom: 15px;
        color: #aa3509;
    }

    h2 {
        font-size: 1.5rem;
        margin-bottom: 15px;
        color: #aa3509;
    }

    .infoh3 {
        font-size: 1.3rem;
        margin-bottom: 10px;
        color: #aa3509;
        margin-left: 5px;
    }

    /* For WebKit browsers (Chrome, Safari, Edge) */
    .sidebar-section::-webkit-scrollbar {
        width: 12px;
        /* Keep scrollbar width */
    }

    .sidebar-section::-webkit-scrollbar-track {
        background: transparent;
        /* Make track transparent */
    }

    .sidebar-section::-webkit-scrollbar-thumb {
        background-color: #551144;
        /* Keep thumb visible */
        border-radius: 6px;
        border: 3px solid transparent;
        /* Creates padding effect */
        background-clip: content-box;
        /* Contains thumb within padding */
    }

    .sidebar-section::-webkit-scrollbar-thumb:hover {
        background-color: #551144;
        /* Hover state for thumb */
    }

    /* Hide scrollbar buttons (arrows) if you want */
    .sidebar-section::-webkit-scrollbar-button {
        display: none;
    }

    /* For Firefox */
    .sidebar-section {
        scrollbar-width: thin;
        /* "auto" or "thin" */
        scrollbar-color: #551144 transparent;
        /* thumb and track color */
    }

    /* Style for the court link */
    .court-link {
        color: #f0d57d;
        font-weight: bold;
        text-decoration: none;
    }

    .court-link:hover {
        text-decoration: underline;
    }

    /* For last played court (less prominent but still clickable) */
    .last-played-link {
        color: #f0d57d;
        font-weight: 600;
        /* Semi-bold */
        text-decoration: none;
    }

    .last-played-link:hover {
        text-decoration: underline;
    }

    .friend-card,
    .request-card {
        position: relative;
    }

    .card-link {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        z-index: 1;
        opacity: 0;
    }

    /* Make sure buttons stay clickable */
    .friend-actions,
    .request-actions,
    .friend-actions *,
    .request-actions * {
        position: relative;
        z-index: 2;
    }

    /* Hover effects */
    .friend-card:hover,
    .request-card:hover {
        background-color: #9a2e08;
        /* Slightly darker */
        cursor: pointer;
    }

    /* Prevent nested links from breaking layout */
    .friend-info a,
    .friend-status a {
        position: relative;
        z-index: 2;
    }

    .empty-message {
        text-align: center;
        color: #aa3509;
        font-size: 1.1rem;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        height: 30%;
        font-style: italic;
    }

    .empty-message p {
        margin-bottom: 20px;
    }

    .empty-message .friend-page-btn {
        background-color: #f0d57d;
        color: #551144;
        padding: 10px 20px;
        border-radius: 5px;
        text-decoration: none;
        transition: background-color 0.3s ease;
    }

    .empty-message .friend-page-btn:hover {
        background-color: rgb(239, 221, 162);
    }

    /* Message button with notification dot */
    .message-btn-wrapper {
        position: relative;
        display: inline-block;
    }

    .unread-message-dot {
        position: absolute;
        top: -5px;
        right: -5px;
        width: 12px;
        height: 12px;
        background-color: #ff0000;
        border-radius: 50%;
        border: 2px solid #fff0bf;
        display: none;
    }

    .unread-message-dot.visible {
        display: block;
    }

    /* Tooltip for unread count */
    .tooltip {
        position: relative;
        display: inline-block;
    }

    .tooltip .tooltiptext {
        visibility: hidden;
        width: 120px;
        background-color: #555;
        color: #fff;
        text-align: center;
        border-radius: 6px;
        padding: 5px;
        position: absolute;
        z-index: 1;
        bottom: 125%;
        left: 50%;
        margin-left: -60px;
        opacity: 0;
        transition: opacity 0.3s;
    }

    .tooltip:hover .tooltiptext {
        visibility: visible;
        opacity: 1;
    }
</style>

<!-- Login Popup -->
<div id="loginPopup" class="popup">
    <div class="popup-content">
        <span class="close">&times;</span>
        <h2 class="popup-header">Login Required</h2>
        <form id="loginForm">
            <label for="email" class="popup-label">Email:</label>
            <input type="email" id="email" name="email" required class="popup-input">

            <label for="password" class="popup-label">Password:</label>
            <input type="password" id="password" name="password" required class="popup-input">

            <button type="submit" class="popup-button" style="margin-top: 45px;">Login</button>
        </form>

        <div class="separator">
            <span>Don't have an account?</span>
        </div>
        <!-- New Section: Sign Up Prompt -->
        <div class="signup-prompt">
            <button class="popup-button" id="signupButton">Sign Up</button>
        </div>
    </div>
</div>

<!-- Signup Popup -->
<div id="signupPopup" class="popup">
    <div class="popup-content">
        <span class="close">&times;</span>
        <h2 class="popup-header">Sign Up</h2>
        <form id="signupForm">
            <label for="firstName" class="popup-label">First Name:</label>
            <input type="text" id="firstName" name="firstName" required class="popup-input">

            <label for="lastName" class="popup-label">Last Name:</label>
            <input type="text" id="lastName" name="lastName" required class="popup-input">

            <label for="email" class="popup-label">Email:</label>
            <input type="email" id="email" name="email" required class="popup-input">

            <label for="password" class="popup-label">Password:</label>
            <input type="password" id="password" name="password" required class="popup-input">

            <label for="dateOfBirth" class="popup-label">Date of Birth:</label>
            <input type="date" id="dateOfBirth" name="dateOfBirth" class="popup-input">

            <button type="submit" class="popup-button">Sign Up</button>
        </form>

        <div class="separator">
            <span>Already have an account?</span>
        </div>
        <div class="login-prompt">
            <button class="popup-button" id="loginButton">Login</button>
        </div>
    </div>
</div>

<body class="friends-page"
    <div class="friends-wrapper">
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
            <!-- Left Sidebar -->
            <div class="sidebar">
                <h3 class="infoh3">Incoming Requests</h3>
                <div class="sidebar-section">
                    <?php if (!empty($incomingRequests)): ?>
                        <?php foreach ($incomingRequests as $req): ?>
                            <div class="request-card">
                                <a href="viewProfile.php?userID=<?= $req['userID'] ?>" class="card-link"></a>
                                <img src="<?= htmlspecialchars($req['profilePicture'] ?? 'Images/Icons/blackpfp.svg') ?>" class="request-pic">
                                <div class="request-info">
                                    <div class="request-name"><?= htmlspecialchars($req['userName']) ?></div>
                                </div>
                                <div class="request-actions">
                                    <form action="friendAction.php" method="POST" style="display:inline;">
                                        <input type="hidden" name="friendID" value="<?= $req['userID'] ?>">
                                        <button type="submit" name="action" value="accept" class="accept-btn">Accept</button>
                                        <button type="submit" name="action" value="decline" class="decline-btn">Decline</button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-message">
                            <p>No incoming friend requests at this time</p>
                        </div>
                    <?php endif; ?>
                </div>

                <h3 class="infoh3">Sent Requests</h3>
                <div class="sidebar-section">
                    <?php if (!empty($sentRequests)): ?>
                        <?php foreach ($sentRequests as $req): ?>
                            <div class="request-card">
                                <a href="viewProfile.php?userID=<?= $req['userID'] ?>" class="card-link"></a>
                                <img src="<?= htmlspecialchars($req['profilePicture'] ?? 'Images/Icons/blackpfp.svg') ?>" class="request-pic">
                                <div class="request-info">
                                    <div class="request-name"><?= htmlspecialchars($req['userName']) ?></div>
                                </div>
                                <div class="request-actions">
                                    <form action="friendAction.php" method="POST" style="display:inline;">
                                        <input type="hidden" name="friendID" value="<?= $req['userID'] ?>">
                                        <button type="submit" name="action" value="cancel" class="friend-page-btn">Cancel</button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-message">
                            <p>No pending friend requests</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Right Main Content -->
            <div class="main">
                <h1>Friends</h1>
                <div class="friend-container">
                    <?php if (!empty($friends)): ?>
                        <?php foreach ($friends as $friend): ?>
                            <div class="friend-card">
                                <a href="viewProfile.php?userID=<?= $friend['userID'] ?>" class="card-link"></a>
                                <div class="profile-pic-container">
                                    <img src="<?= htmlspecialchars($friend['profilePicture'] ?? 'Images/Icons/blackpfp.svg') ?>" class="profile-pic">
                                    <?php if ($friend['isFavorite']): ?>
                                        <img src="Images/Icons/<?= $friend['isOnline'] ? 'favoriteOnline.svg' : 'favoriteOffline.svg' ?>"
                                            class="status-icon favorite-icon"
                                            title="<?= $friend['isOnline'] ? 'Favorite (Online)' : 'Favorite (Offline)' ?>">
                                    <?php else: ?>
                                        <img src="Images/Icons/<?= $friend['isOnline'] ? 'friendOnline.svg' : 'friendOffline.svg' ?>"
                                            class="status-icon friend-icon"
                                            title="<?= $friend['isOnline'] ? 'Online' : 'Offline' ?>">
                                    <?php endif; ?>
                                </div>
                                <div class="friend-info">
                                    <div class="friend-name"><?= htmlspecialchars($friend['userName']) ?></div>
                                    <div class="friend-status">
                                        <?php if ($friend['activeCourtID']): ?>
                                            Playing at <a href="courtDetails.php?courtID=<?= $friend['activeCourtID'] ?>" class="court-link"><?= htmlspecialchars($friend['activeCourtName']) ?></a>
                                        <?php elseif ($friend['lastCourtID']): ?>
                                            Last played at <a href="courtDetails.php?courtID=<?= $friend['lastCourtID'] ?>" class="last-played-link"><?= htmlspecialchars($friend['lastCourtName']) ?></a>
                                            <?= formatLastPlayedTime($friend['lastPlayedTime']) ?>
                                        <?php else: ?>
                                            Never played
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="friend-actions">
                                    <div class="message-btn-wrapper tooltip">
                                        <a href="messageThread.php?recipient_id=<?= $friend['userID'] ?>">
                                            <button class="friend-page-btn">Message</button>
                                            <?php if ($friend['unreadCount'] > 0): ?>
                                                <span class="unread-message-dot visible"
                                                    data-count="<?= $friend['unreadCount'] ?>"></span>
                                                <span class="tooltiptext">
                                                    <?= $friend['unreadCount'] ?> unread <?= ($friend['unreadCount'] == 1) ? 'message' : 'messages' ?>
                                                </span>
                                            <?php endif; ?>
                                        </a>
                                    </div>
                                    <button type="button" onclick="confirmRemove(<?= $friend['userID'] ?>)" class="friend-page-btn">Remove</button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-message">
                            <p>Add friends to see where they're playing and connect on the court!</p>
                            <a href="userSearch.php" class="friend-page-btn">Find Friends</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>

        <div id="removeFriendPopup" class="popup">
            <div class="popup-content">
                <span class="close">&times;</span>
                <p>Are you sure you want to remove this user as a friend?</p>
                <div class="popup-buttons">
                    <button id="confirmRemoveBtn" class="trainer-rsvp-button">Yes</button>
                    <button id="cancelRemoveBtn" class="trainer-rsvp-button">Cancel</button>
                </div>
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

    <div class="overlay" id="popupOverlay"></div>

    <script>
        document.addEventListener("DOMContentLoaded", function() {
            // ========== ELEMENT REFERENCES ==========
            const popupOverlay = document.getElementById("popupOverlay");
            const loginPopup = document.getElementById("loginPopup");
            const signupPopup = document.getElementById("signupPopup");
            const removeFriendPopup = document.getElementById("removeFriendPopup");
            const hamburger = document.querySelector(".hamburger");
            const navLinks = document.getElementById("nav-links");
            const navOverlay = document.getElementById("overlay");
            const header = document.querySelector("header");

            let userIDToRemove = 0;
            let openPopups = [];

            // ========== POPUP MANAGEMENT FUNCTIONS ==========
            function toggleOverlay() {
                popupOverlay.style.display = openPopups.length > 0 ? "block" : "none";
                document.body.classList.toggle("nav-open", openPopups.length > 0);
            }

            function openPopup(popupElement) {
                // Close all other popups first
                openPopups.forEach(popup => {
                    if (popup !== popupElement) {
                        popup.style.display = "none";
                    }
                });

                // Open the requested popup
                popupElement.style.display = "block";
                openPopups = [popupElement];
                toggleOverlay();
            }

            window.closePopup = function(popupElement) {
                if (!popupElement) return;
                popupElement.style.display = 'none';
                openPopups = openPopups.filter(popup => popup !== popupElement);
                toggleOverlay();
            }

            function closeAllPopups() {
                document.querySelectorAll(".popup").forEach(popup => {
                    popup.style.display = "none";
                });
                openPopups = [];
                toggleOverlay();
            }

            // ========== EVENT LISTENERS ==========
            // Overlay click (closes all popups)
            popupOverlay.addEventListener("click", closeAllPopups);

            // Close buttons (closes specific popup)
            document.addEventListener("click", function(event) {
                if (event.target.classList.contains("close")) {
                    const popup = event.target.closest(".popup");
                    closePopup(popup);
                }
            });

            // Specific popup triggers
            document.getElementById("signupButton")?.addEventListener("click", function() {
                openPopup(signupPopup);
            });

            document.getElementById("loginButton")?.addEventListener("click", function() {
                openPopup(loginPopup);
            });

            document.getElementById("loginPrompt")?.addEventListener("click", function(e) {
                e.preventDefault();
                openPopup(loginPopup);
            });

            // Inside your DOMContentLoaded event listener
            document.getElementById("cancelRemoveBtn")?.addEventListener("click", function() {
                closePopup(removeFriendPopup);
            });

            window.confirmRemove = function(userID) {
                userIDToRemove = userID;
                openPopup(removeFriendPopup);
            }

            // Remove friend functionality
            function confirmRemove(userID) {
                userIDToRemove = userID;
                openPopup(removeFriendPopup);
            }

            document.getElementById("confirmRemoveBtn")?.addEventListener("click", function() {
                if (userIDToRemove) {
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = 'friendAction.php';

                    const friendID = document.createElement('input');
                    friendID.type = 'hidden';
                    friendID.name = 'friendID';
                    friendID.value = userIDToRemove;

                    const action = document.createElement('input');
                    action.type = 'hidden';
                    action.name = 'action';
                    action.value = 'remove';

                    form.appendChild(friendID);
                    form.appendChild(action);
                    document.body.appendChild(form);
                    form.submit();
                }
                closePopup(removeFriendPopup);
            });

            // Add hover effect for unread dots
            document.addEventListener('DOMContentLoaded', function() {
                const dots = document.querySelectorAll('.unread-message-dot');
                dots.forEach(dot => {
                    dot.addEventListener('mouseover', function() {
                        const count = this.getAttribute('data-count');
                        this.setAttribute('title', count + ' unread message' + (count > 1 ? 's' : ''));
                    });
                });
            });



            // ========== NAVIGATION MENU ==========
            function setOverlayTop() {
                const headerHeight = header.offsetHeight;
                navOverlay.style.top = `${headerHeight}px`;
            }

            function toggleNav() {
                navLinks.classList.toggle("active");
                navOverlay.style.display = navLinks.classList.contains("active") ? "block" : "none";
                document.body.classList.toggle("nav-open", navLinks.classList.contains("active"));
            }

            hamburger.addEventListener("click", function(event) {
                event.stopPropagation();
                toggleNav();
            });

            navOverlay.addEventListener("click", toggleNav);

            // Close nav when clicking outside
            document.addEventListener("click", function(event) {
                if (!navLinks.contains(event.target) && !hamburger.contains(event.target)) {
                    if (navLinks.classList.contains("active")) {
                        toggleNav();
                    }
                }
            });

            document.addEventListener('click', function(e) {
                // If clicked on a card link
                if (e.target.classList.contains('card-link')) {
                    e.preventDefault();
                    window.location.href = e.target.getAttribute('href');
                }

                // If clicked inside a card but not on a button/link
                const card = e.target.closest('.friend-card, .request-card');
                if (card && !e.target.closest('.friend-actions, .request-actions, a')) {
                    const link = card.querySelector('.card-link');
                    if (link) {
                        window.location.href = link.getAttribute('href');
                    }
                }
            });

            // ========== FORM HANDLING ==========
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
                        .then(response => {
                            if (!response.ok) throw new Error("Network response was not ok");
                            return response.text();
                        })
                        .then(data => {
                            try {
                                const jsonData = JSON.parse(data);
                                if (jsonData.success) {
                                    if (successCallback) successCallback();
                                } else {
                                    alert(jsonData.message || "Action failed");
                                }
                            } catch (error) {
                                console.error("Error parsing JSON:", error);
                                alert("An unexpected error occurred");
                            }
                        })
                        .catch(error => {
                            console.error("Error:", error);
                            alert("An error occurred. Please try again.");
                        });
                });
            }

            // Initialize form handlers
            handleFormSubmission("loginForm", "login.php", function() {
                closePopup(loginPopup);
                location.reload();
            });

            handleFormSubmission("signupForm", "signUp.php", function() {
                closePopup(signupPopup);
                openPopup(loginPopup);
            });

            // ========== INITIAL SETUP ==========
            setOverlayTop();
            window.addEventListener("resize", setOverlayTop);
        });
    </script>
</body>

</html>