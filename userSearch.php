<?php

// Connecting to the database
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die("Couldn't connect to database: " . mysqli_connect_error());
}

// Initial variables
$searchQuery = "";
$userType = "player";
$results = [];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $searchQuery = isset($_POST["searchQuery"]) ? trim($_POST["searchQuery"]) : "";
    $userType = isset($_POST["role"]) ? trim($_POST["role"]) : "player";
    $userTypeID = ($userType == "trainer") ? 2 : 1;

    // Initialize conditions for SQL query
    $whereClauses = ["U.userTypeID = ?"];
    $params = ["i", $userTypeID];

    // Join Trainer table to get specialty information
    $joinTrainer = "LEFT JOIN Trainer T ON U.userID = T.userID";

    // Specialty Filter: If user selects multiple specialties, use IN (...)
    if ($userTypeID == 2 && !empty($_POST['specialty'])) {
        $specialtyPlaceholders = implode(',', array_fill(0, count($_POST['specialty']), '?'));
        $whereClauses[] = "T.specialty IN ($specialtyPlaceholders)";

        // Bind each selected specialty dynamically
        $params[0] .= str_repeat("s", count($_POST['specialty']));
        foreach ($_POST['specialty'] as $specialty) {
            $params[] = $specialty;
        }
    }

    // Name search: Match any name containing the search query (loose search)
    $whereClauses[] = "U.userName LIKE ?";
    $params[0] .= "s";
    $searchPattern = "%" . $searchQuery . "%";
    $params[] = &$searchPattern;

    // Final SQL Query
    $sql = "SELECT U.userID, U.userName, U.profilePicture, U.userTypeID, T.specialty
            FROM User U
            $joinTrainer
            WHERE " . implode(" AND ", $whereClauses);

    // Prepare & Execute Query
    if ($stmt = mysqli_prepare($con, $sql)) {
        // Use call_user_func_array to dynamically bind parameters
        $bindParams = [];
        foreach ($params as $key => $value) {
            $bindParams[$key] = &$params[$key];
        }

        call_user_func_array([$stmt, 'bind_param'], $bindParams);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        while ($row = mysqli_fetch_assoc($result)) {
            $results[] = $row;
        }
        mysqli_stmt_close($stmt);
    }
}

// Close DB Connection
mysqli_close($con);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hoop Hub - Search</title>
    <link rel="icon" type="image/x-icon" href="Images\Icons\hoopHubBallLogo.svg">
    <link rel="apple-touch-icon" href="Images\Icons\HoopHubBallIphoneIcon.png">
    <link href="styles2.css" rel="stylesheet">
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

    <!-- Form for searching users and applying filters -->
    <main id="main-content" class="main-content">
        <h1>Connect with players and trainers!</h1>

        <form method="POST">
            <!-- Search bar for entering usernames -->
            <div class="search-container">
                <input type="text" name="searchQuery" id="searchInput" placeholder="Search For Other Users"
                    value="<?php echo htmlspecialchars($searchQuery); ?>">
                <button type="submit"><img src="Images/Icons/searchIcon.svg" alt="searchIcon" style="width: 20px; height: 20px"></button>
            </div>

            <div class="search-wrapper">
                <!-- Filter section -->
                <div class="filters">
                    <h3>Filters</h3>

                    <!-- Role filter (Players or Trainers) -->
                    <label><input type="radio" name="role" value="player"
                            <?php echo ($userType == "player") ? "checked" : ""; ?>> Players</label>
                    <label><input type="radio" name="role" value="trainer"
                            <?php echo ($userType == "trainer") ? "checked" : ""; ?>> Trainers</label>

                    <!-- Trainer Specialty Filters (Visible when Trainer is selected) -->
                    <div class="specialty-checkboxes">
                        <h4 class="trainer-only-label">Trainer Specialty (Only Applies to Trainers)</h4>

                        <?php
                        $specialties = [
                            "Skill Development",
                            "Strength and Conditioning",
                            "Position-Specific Training",
                            "Rehabilitation and Injury Prevention",
                            "Youth Development",
                            "Shooting Coaching"
                        ];

                        foreach ($specialties as $specialty) {
                            $checked = (isset($_POST['specialty']) && in_array($specialty, $_POST['specialty'])) ? "checked" : "";
                            echo "<label><input type='checkbox' name='specialty[]' value='$specialty' $checked> $specialty</label>";
                        }
                        ?>
                    </div>
                </div>

                <!-- Search results section -->
                <div class="results">
                    <h3>Search Results</h3>
                    <div class="results-container">
                        <?php if (!empty($results)): ?>
                            <!-- Loop through each search result and display the user -->
                            <?php foreach ($results as $user): ?>
                                <div class='user-result'>
                                    <!-- Display user's profile picture -->
                                    <img src='<?php echo htmlspecialchars($user["profilePicture"]); ?>' alt='Profile' class='profile-pic'>
                                    <div class='user-info'>
                                        <!-- Makes the username clickable so it goes to their profile! (viewProfile.php) -->
                                        <p class='username'>
                                            <a href='viewProfile.php?userID=<?php echo $user["userID"]; ?>'>
                                                <?php echo htmlspecialchars($user["userName"]); ?>
                                            </a>
                                        </p>
                                        <!-- Display user type (Player or Trainer) -->
                                        <p class='user-type'>
                                            <?php
                                            if ($user["userTypeID"] == 1) {
                                                echo "Player";
                                            } elseif ($user["userTypeID"] == 2) {
                                                echo "Trainer - " . (!empty($user["specialty"]) ? htmlspecialchars($user["specialty"]) : "No Specialty Listed");
                                            }
                                            ?>
                                        </p>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p>No users found.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </form>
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
    </script>
</body>

</html>