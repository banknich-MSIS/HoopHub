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
    <link href="styles.css" rel="stylesheet">
</head>

<body>
    <div class="overlay" id="overlay"></div>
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

    <!-- Main Content -->
    <!-- Main Content -->
    <main class="user-search-main-content">
        <!-- Filter Bar -->
        <section class="filter-bar-user">
            <form method="POST">
                <!-- Specialty Filters -->
                <div class="filters">
                    <h4 class="trainer-only-label">Specialty Filters</h4>
                    <div class="specialty-checkboxes">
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
                    <div class="search-and-role">
                        <div class="search-container">
                            <!-- Added an ID to the search input for JavaScript -->
                            <input type="text" name="searchQuery" id="searchInput" placeholder="Search For Other Users"
                                value="<?php echo htmlspecialchars($searchQuery); ?>">
                            <button type="submit">
                                <img src="Images/Icons/searchIcon.svg" alt="searchIcon" style="width: 20px; height: 20px">
                            </button>
                        </div>
                        <h3>Filter by User Type:</h3>
                        <!-- Role filter (Players or Trainers) -->
                        <div class="role-filters">
                            <label>
                                <input type="radio" name="role" value="player" <?php echo ($userType == "player") ? "checked" : ""; ?>> Players
                            </label>
                            <label>
                                <input type="radio" name="role" value="trainer" <?php echo ($userType == "trainer") ? "checked" : ""; ?>> Trainers
                            </label>
                        </div>
                    </div>
                </div>
            </form>
        </section>

        <!-- Search Results -->
        <!-- Added an ID to the results container for JavaScript -->
        <section class="user-results-display" id="live-search-results">
            <?php if (!empty($results)): ?>
                <?php foreach ($results as $user): ?>
                    <a class="user-result-link" href="viewProfile.php?userID=<?php echo $user["userID"]; ?>">
                        <div class="user-card">
                            <!-- Display user's profile picture -->
                            <img src="<?php echo htmlspecialchars($user["profilePicture"]); ?>" alt="Profile" class="profile-pic">
                            <div class="user-info-search">
                                <!-- Username -->
                                <h2 class="username-search">
                                    <?php echo htmlspecialchars($user["userName"]); ?>
                                </h2>
                                <!-- User type -->
                                <h3 class="user-type-search">
                                    <?php
                                    if ($user["userTypeID"] == 1) {
                                        echo "Player";
                                    } elseif ($user["userTypeID"] == 2) {
                                        echo "Trainer - " . (!empty($user["specialty"]) ? htmlspecialchars($user["specialty"]) : "No Specialty Listed");
                                    }
                                    ?>
                                </h3>
                            </div>

                            <!-- Friend Request Button -->
                            <div class="user-search-request">
                                <?php if ($user["userID"] != $loggedInUserID): ?>
                                    <?php if ($loggedInUserID): ?>
                                        <?php
                                        // Check friendship status for this user
                                        $sql = "SELECT status, userID1 FROM Friendship 
                                            WHERE (userID1 = ? AND userID2 = ?) OR (userID1 = ? AND userID2 = ?)";
                                        $stmt = mysqli_prepare($con, $sql);
                                        mysqli_stmt_bind_param($stmt, "iiii", $loggedInUserID, $user["userID"], $user["userID"], $loggedInUserID);
                                        mysqli_stmt_execute($stmt);
                                        $result = mysqli_stmt_get_result($stmt);
                                        $friendship = mysqli_fetch_assoc($result);
                                        $friendshipStatus = $friendship['status'] ?? null;
                                        $requestSender = $friendship['userID1'] ?? null;
                                        mysqli_stmt_close($stmt);
                                        ?>

                                        <form method="POST" action="viewProfile.php?userID=<?php echo $user["userID"]; ?>">
                                            <input type="hidden" name="friendID" value="<?php echo $user["userID"]; ?>">
                                            <?php if (!$friendshipStatus): ?>
                                                <!-- No friendship exists -->
                                                <button type="submit" name="action" value="send" class="friend-request-btn">Add Friend</button>
                                            <?php elseif ($friendshipStatus == 'pending' && $requestSender == $loggedInUserID): ?>
                                                <!-- Request sent by the logged-in user -->
                                                <button type="submit" name="action" value="cancel" class="friend-request-btn">Request Sent</button>
                                            <?php elseif ($friendshipStatus == 'pending' && $requestSender != $loggedInUserID): ?>
                                                <!-- Request received from the other user -->
                                                <button type="submit" name="action" value="accept" class="friend-request-btn">Accept</button>
                                                <button type="submit" name="action" value="decline" class="friend-request-btn">Decline</button>
                                            <?php elseif ($friendshipStatus == 'accepted'): ?>
                                                <!-- Already friends -->
                                                <button type="button" class="friend-request-btn" disabled>Added</button>
                                            <?php endif; ?>
                                        </form>
                                    <?php else: ?>
                                        <!-- User is not logged in -->
                                        <button onclick="showLoginPopup()" class="friend-request-btn">Add Friend</button>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            <?php else: ?>
                <p>No users found.</p>
            <?php endif; ?>
        </section>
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
        // Live Search Functionality 
        document.addEventListener("DOMContentLoaded", function() {
            const searchInput = document.getElementById("searchInput");
            const liveSearchResults = document.getElementById("live-search-results");

            // Debounce function to limit API calls
            function debounce(func, delay) {
                let timeout;
                return function(...args) {
                    clearTimeout(timeout);
                    timeout = setTimeout(() => func.apply(this, args), delay);
                };
            }

            // Fetch live search results
            const fetchLiveResults = debounce(async function(query) {
                try {
                    const response = await fetch(`liveSearch.php?query=${encodeURIComponent(query)}`);
                    const data = await response.text();
                    liveSearchResults.innerHTML = data; // Update the results container
                } catch (error) {
                    console.error("Error fetching live search results:", error);
                }
            }, 300); // 300ms delay

            // Listen for input events
            searchInput.addEventListener("input", function() {
                const query = searchInput.value.trim();
                if (query.length >= 2) { // Only search if the query has 2 or more characters
                    fetchLiveResults(query);
                } else {
                    liveSearchResults.innerHTML = "<p>No users found.</p>"; // Clear results if the query is too short
                }
            });
        });

        document.addEventListener("DOMContentLoaded", function() {
            const friendRequestForms = document.querySelectorAll(".user-search-request form");

            friendRequestForms.forEach(form => {
                form.addEventListener("submit", function(e) {
                    e.preventDefault(); // Prevent the default form submission

                    const formData = new FormData(form);
                    const action = formData.get("action");
                    const friendID = formData.get("friendID");

                    fetch("addFriend.php", { // Updated file name
                            method: "POST",
                            body: formData
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                // Update the button text dynamically
                                const button = form.querySelector("button");
                                if (action === "send") {
                                    button.textContent = "Request Sent";
                                    button.disabled = true;
                                } else if (action === "cancel") {
                                    button.textContent = "Add Friend";
                                } else if (action === "accept") {
                                    button.textContent = "Added";
                                    button.disabled = true;
                                } else if (action === "decline") {
                                    form.remove(); // Remove the form if the request is declined
                                }
                            } else {
                                alert("Error: " + data.message);
                            }
                        })
                        .catch(error => console.error("Error:", error));
                });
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