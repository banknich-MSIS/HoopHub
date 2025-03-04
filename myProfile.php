<?php
session_start();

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
    mysqli_stmt_bind_param($stmt, "i", $loggedInUserID);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    // Fetch player stats
    if ($user && $user["userTypeID"] == 1) {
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
        mysqli_stmt_bind_param($stmt, "i", $loggedInUserID);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $stats = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);
    }

    // Close the database connection
    mysqli_close($con);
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
    <title>Hoop Hub - My Profile</title>
    <link rel="icon" type="image/x-icon" href="Images\Icons\hoopHubBallLogo.svg">
    <link rel="apple-touch-icon" href="Images\Icons\HoopHubBallIphoneIcon.png">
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
    <main class="main-content" id="profile-page">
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
                <div class="profile-settings">
                    <a href="settings.php">
                        <img src="Images/Icons/settingsWheel.svg" alt="Settings" class="settings-icon">
                    </a>
                </div>
            </div>
            <!-- Add Favorite Courts Button -->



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

                <!-- Friends Section -->
                <div class="friends-section">
                    <h2 style="color: var(--accent-color); border-bottom: 2px solid var(--accent-color); padding-bottom: 5px; margin-bottom: 10px;">Friends</h2>
                    <button onclick="openFriendsPopup()" style="background-color: var(--accent-color); color: white; font-size: 18px; padding: 12px 24px; border: none; border-radius: 8px; cursor: pointer; transition: background-color 0.3s ease;">See Friends</button>
                    <button onclick="window.location.href='userSearch.php'" style="background-color: var(--accent-color); color: white; font-size: 18px; padding: 12px 24px; border: none; border-radius: 8px; cursor: pointer; transition: background-color 0.3s ease;">Add Friends</button>
                </div>


            </div>

            <!-- Popup for displaying Friends -->
            <div id="friends-popup" class="popup">
                <div class="popup-content">
                    <h3>Your Friends</h3>
                    <ul id="friends-list">
                        <!-- Friends will be populated here by JavaScript -->
                    </ul>
                    <button onclick="closeFriendsPopup()">Close</button>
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
                        <div class="stat-category">Total Minutes Played</div>
                        <div class="stat-value"><?php echo $stats['totalMinutes']; ?></div>
                        <div class="stat-category">Average Minutes Played</div>
                        <div class="stat-value"><?php echo number_format($stats['avgMinutes'], 1); ?></div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Logout Button -->
            <div class="profile-actions" style="margin-top: 20px;">
                <form method="POST" action="backend/logout.php">
                    <button type="submit" name="action" value="logout" class="logout-button">Logout</button>
                </form>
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
    <footer>
        <div class="banner" id="profile-page-footer"></div>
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

        // Popup functionality for Friends Section
        function openFriendsPopup() {
            // Fetch friends list from friendsList.php and display them in the popup
            fetch('friendsList.php')
                .then(response => response.text())
                .then(data => {
                    // Parse the data into the popup
                    const friendsList = document.getElementById("friends-list");
                    friendsList.innerHTML = ""; // Clear the current list (if any)

                    // Create a list item for each friend
                    const friends = JSON.parse(data); // Assuming the response is a JSON array of friends
                    friends.forEach(friend => {
                        const listItem = document.createElement("li");
                        listItem.textContent = friend.userName;
                        friendsList.appendChild(listItem);
                    });

                    // Show the popup
                    document.getElementById("friends-popup").style.display = "block";
                })
                .catch(error => console.error("Error fetching friends:", error));
        }

        function closeFriendsPopup() {
            // Close the popup
            document.getElementById("friends-popup").style.display = "none";
        }
    </script>
</body>

</html>