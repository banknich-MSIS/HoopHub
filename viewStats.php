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
// Ensure all stats default to 0 if NULL
$stats = array_map(fn($value) => $value ?? 0, $stats);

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
$dates = [];
$points = [];
while ($log = mysqli_fetch_assoc($gameLogs)) {
    $dates[] = $log['statDate'] . " 00:00:00";  // Appending time to the date
    $points[] = $log['points'];
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hoop Hub - View Stats</title>
    <link rel="icon" type="image/x-icon" href="Images/Icons/hoopHubBallLogo.svg">
    <link rel="apple-touch-icon" href="Images/Icons/HoopHubBallIphoneIcon.png">
    <link href="styles.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .game-logs-container {
            max-width: 800px;
            margin-top: 20px;
        }

        .game-logs-container h2 {
            color: var(--primary-color);
            border-bottom: 2px solid var(--accent-color);
            padding-bottom: 5px;
            margin-bottom: 10px;
        }

        .game-logs {
            max-height: 250px;
            overflow-y: auto;
            border: 1px solid #ccc;
            padding: 10px;
        }

        .game-logs table {
            width: 100%;
            border-collapse: collapse;
        }

        .game-logs th,
        .game-logs td {
            border: 1px solid #ccc;
            padding: 8px;
            text-align: left;
            white-space: nowrap;
            /* Prevents text from wrapping */
        }

        .game-logs th {
            background-color: #FFB481;
        }
    </style>
</head>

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
            </div>
            <!-- Line Chart Section -->
            <div class="chart-container">
                    <h2 style="color: var(--accent-color);">Points Per Game</h2>
                    <pre><?php print_r($dates); print_r($points); ?></pre>
                    <canvas id="pointsChart"></canvas>
            </div>

            <div class="profile-details">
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
                    <h2 style="color: var(--accent-color);">Game Logs</h2>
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
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </main>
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
                3>Social</h3>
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
            <p>© 2024 Hoop Hub. All rights reserved.</p>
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
        // Chart.js setup
        const ctx = document.getElementById('pointsChart').getContext('2d');
        const pointsChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($dates); ?>,
                datasets: [{
                    label: 'Points Per Game',
                    data: <?php echo json_encode($points); ?>,
                    borderColor: 'rgba(75, 192, 192, 1)',
                    backgroundColor: 'rgba(75, 192, 192, 0.2)',
                    borderWidth: 1,
                    fill: true
                }]
            },
            options: {
                scales: {
                    x: {
                        type: 'time',  // Use time scale for the x-axis
                        time: {
                            unit: 'day',  // If you just want to group by day
                            tooltipFormat: 'll',  // Optional, adjusts the format of the tooltip
                        }
                        title: {
                            display: true,
                            text: 'Date'
                        }
                    },
                    y: {
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'Points'
                        }
                    }
                }
            }
        });
    </script>
</body>

</html>
<?php mysqli_close($con); ?>