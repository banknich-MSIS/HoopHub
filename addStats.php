<?php
session_start();
// Check if the user is logged in, if not terminate.
if (!isset($_SESSION['user']['userID'])) {
    // Return a JSON response instead of redirecting
    header('Content-Type: application/json');
    echo json_encode(["success" => false, "message" => "You must be logged in to add game stats."]);
    exit();
}

// Ensure user session contains userID
$loggedInUserID = $_SESSION['user']['userID'] ?? null;
if (!$loggedInUserID) {
    die("Error: Invalid logged-in user ID.");
}

$errors = array();
// Connect to the database
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die("Couldn't connect to database: " . mysqli_connect_error());
}

// Handle adding new game stats
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["addStats"])) {
    $gameType = $_POST['gameType'] ?? '';
    $points = $_POST['points'] ?? 0;
    $rebounds = $_POST['rebounds'] ?? 0;
    $assists = $_POST['assists'] ?? 0;
    $steals = $_POST['steals'] ?? 0;
    $blocks = $_POST['blocks'] ?? 0;
    $turnovers = $_POST['turnovers'] ?? 0;
    $minutesPlayed = $_POST['minutesPlayed'] ?? 0;
    $fieldGoalAttempts = $_POST['fieldGoalAttempts'] ?? 0;
    $fieldGoalsMade = $_POST['fieldGoalsMade'] ?? 0;
    $threePointAttempts = $_POST['threePointAttempts'] ?? 0;
    $threePointsMade = $_POST['threePointsMade'] ?? 0;
    $freeThrowAttempts = $_POST['freeThrowAttempts'] ?? 0;
    $freeThrowsMade = $_POST['freeThrowsMade'] ?? 0;
    $statDate = $_POST['statDate'] ?? date('Y-m-d');

    // Insert the new game stats into the PlayerStat table
    $insertSql = "INSERT INTO PlayerStat (userID, gameType, points, rebounds, assists, steals, blocks, turnovers, minutesPlayed, fieldGoalAttempts, fieldGoalsMade, threePointAttempts, threePointsMade, freeThrowAttempts, freeThrowsMade, statDate)
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($con, $insertSql);
    mysqli_stmt_bind_param($stmt, "isiiiiiiiiiiiiss", $loggedInUserID, $gameType, $points, $rebounds, $assists, $steals, $blocks, $turnovers, $minutesPlayed, $fieldGoalAttempts, $fieldGoalsMade, $threePointAttempts, $threePointsMade, $freeThrowAttempts, $freeThrowsMade, $statDate);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    // Redirect back to the profile page after adding stats
    header("Location: myProfile.php");
    exit();
}

// Close the database connection
mysqli_close($con);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Stats</title>
    <link rel="icon" type="image/x-icon" href="Images\Icons\hoopHubBallLogo.svg">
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


    <main class="main-content-add">
        <section class="form-section">
            <h2 class="add-h2">Add Stats</h2>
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
                        <div class="form-field">
                            <label for="points">Points Scored: <span style="color:red">*</span></label>
                            <input type="number" name="points" id="points" required min="0" class="whole-number-input"
                                title="Enter the total points scored (e.g., 25). Must be a whole number.">
                        </div>
                        <div class="form-field">
                            <label for="assists">Assists: <span style="color:red">*</span></label>
                            <input type="number" name="assists" id="assists" required min="0" class="whole-number-input"
                                title="Enter the total assists (e.g., 10). Must be a whole number.">
                        </div>
                        <div class="form-field">
                            <label for="rebounds">Rebounds: <span style="color:red">*</span></label>
                            <input type="number" name="rebounds" id="rebounds" required min="0" class="whole-number-input"
                                title="Enter the total rebounds (e.g., 12). Must be a whole number.">
                        </div>
                        <div class="form-field">
                            <label for="turnovers">Turnovers: <span style="color:red">*</span></label>
                            <input type="number" name="turnovers" id="turnovers" required min="0" class="whole-number-input"
                                title="Enter the total turnovers (e.g., 3). Must be a whole number.">
                        </div>
                        <div class="form-field">
                            <label for="steals">Steals: <span style="color:red">*</span></label>
                            <input type="number" name="steals" id="steals" required min="0" class="whole-number-input"
                                title="Enter the total steals (e.g., 5). Must be a whole number.">
                        </div>
                        <div class="form-field">
                            <label for="blocks">Blocks: <span style="color:red">*</span></label>
                            <input type="number" name="blocks" id="blocks" required min="0" class="whole-number-input"
                                title="Enter the total blocks (e.g., 2). Must be a whole number.">
                        </div>
                        <div class="form-field">
                            <label for="minutesPlayed">Minutes Played: <span style="color:red">*</span></label>
                            <input type="number" name="minutesPlayed" id="minutesPlayed" required min="0" class="whole-number-input"
                                title="Enter the total minutes played (e.g., 30). Must be a whole number.">
                        </div>
                        <div class="form-field">
                            <label for="fieldGoalAttempts">Field Goal Attempts: <span style="color:red">*</span></label>
                            <input type="number" name="fieldGoalAttempts" id="fieldGoalAttempts" required min="0" class="whole-number-input"
                                title="Enter the total field goal attempts (e.g., 15). Must be a whole number.">
                        </div>
                        <div class="form-field">
                            <label for="fieldGoalsMade">Field Goals Made: <span style="color:red">*</span></label>
                            <input type="number" name="fieldGoalsMade" id="fieldGoalsMade" required min="0" class="whole-number-input"
                                title="Enter the total field goals made (e.g., 10). Must be a whole number.">
                        </div>
                        <div class="form-field">
                            <label for="threePointAttempts">3-Point Attempts: <span style="color:red">*</span></label>
                            <input type="number" name="threePointAttempts" id="threePointAttempts" required min="0" class="whole-number-input"
                                title="Enter the total 3-point attempts (e.g., 5). Must be a whole number.">
                        </div>
                        <div class="form-field">
                            <label for="threePointsMade">3-Points Made: <span style="color:red">*</span></label>
                            <input type="number" name="threePointsMade" id="threePointsMade" required min="0" class="whole-number-input"
                                title="Enter the total 3-points made (e.g., 3). Must be a whole number.">
                        </div>
                        <div class="form-field">
                            <label for="freeThrowAttempts">Free Throw Attempts: <span style="color:red">*</span></label>
                            <input type="number" name="freeThrowAttempts" id="freeThrowAttempts" required min="0" class="whole-number-input"
                                title="Enter the total free throw attempts (e.g., 5). Must be a whole number.">
                        </div>
                        <div class="form-field">
                            <label for="freeThrowsMade">Free Throws Made: <span style="color:red">*</span></label>
                            <input type="number" name="freeThrowsMade" id="freeThrowsMade" required min="0" class="whole-number-input"
                                title="Enter the total free throws made (e.g., 4). Must be a whole number.">
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <div class="form-field">
                        <input type="submit" value="addStats" class="cta-button" name="addStats">
                    </div>
                </form>
            </div>
        </section>
    </main>

    <footer>
        <div class="banner" style="background: var(--secondary-color);"></div>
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
        // Function to validate whole numbers
        function validateWholeNumber(input) {
            const value = parseFloat(input.value);
            if (!Number.isInteger(value) || value < 0) {
                input.setCustomValidity('Please enter a whole number (e.g., 0, 1, 2, etc.).');
            } else {
                input.setCustomValidity('');
            }
        }

        // Add event listeners to all relevant fields
        document.querySelectorAll('.whole-number-input').forEach(input => {
            input.addEventListener('input', function() {
                validateWholeNumber(this);
            });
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