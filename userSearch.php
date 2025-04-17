<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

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
    $sql = "SELECT U.userID, U.userName, U.profilePicture, U.userTypeID, U.firstName, U.lastName, 
        U.accountCreatedDate, T.specialty, T.experienceYears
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

// Fetch friendship status for each user
if (isset($_SESSION["user"]["userID"])) {
    $loggedInUserID = $_SESSION["user"]["userID"];
    foreach ($results as &$user) {
        $friendID = $user['userID'];

        // Query to check friendship status
        $sql = "SELECT status FROM Friendship 
                WHERE (userID1 = ? AND userID2 = ?) OR (userID1 = ? AND userID2 = ?)";
        $stmt = mysqli_prepare($con, $sql);
        mysqli_stmt_bind_param($stmt, "iiii", $loggedInUserID, $friendID, $friendID, $loggedInUserID);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);

        if (mysqli_stmt_num_rows($stmt) > 0) {
            mysqli_stmt_bind_result($stmt, $status);
            mysqli_stmt_fetch($stmt);
            $user['friendshipStatus'] = $status; // Store the status
        } else {
            $user['friendshipStatus'] = "none"; // No friendship exists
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
<style>
    .user-card {
        position: relative;
        /* Your existing styles */
    }

    .card-content-link {
        display: block;
        text-decoration: none;
        color: inherit;
        /* Cover all content except the button */
        padding-right: 120px;
        /* Adjust based on your button width */
    }

    .user-search-request {
        position: absolute;
        right: 10px;
        bottom: 10px;
        z-index: 2;
    }

    /* Make sure pointer events work properly */
    .card-content-link {
        pointer-events: none;
        /* Let clicks pass through to underlying elements */
    }

    .card-content-link>* {
        pointer-events: auto;
        /* But allow clicks on child elements */
    }

    button.contact-trainer-button {
        position: absolute;
        bottom: 12px;
        right: 12px;
        padding: 10px 30px;
        font-weight: bold;
        background: #f0d57d;
        color: #551144;
        border: none;
        font-size: 1rem;
        border-radius: 6px;
    }
</style>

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

    <!-- Main Content -->
    <main class="user-search-main-content">
        <!-- Filter Bar -->
        <section class="filter-bar-user">
            <form method="POST" id="user-search-form">
                <!-- Specialty Filters -->
                <div class="filters">
                    <div id="trainer-filter" class="trainer-filter" style="display: none;">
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
                    </div>
                    <div class="search-and-role">
                        <div class="search-container">
                            <input type="text" name="searchQuery" autocomplete="off" id="searchInput" placeholder="Search For Other Users" value="<?php echo htmlspecialchars($searchQuery); ?>"><button type="submit">
                                <img src="Images/Icons/searchIcon.svg" alt="searchIcon" style="width: 40px; height: 40px">
                            </button>
                        </div>
                        <h2 class="specialty-filters">Filter by User Type:</h2>
                        <!-- Role filter (Players or Trainers) -->
                        <div class="role-filters">
                            <label>
                                <input type="radio" name="role" value="player" id="player-radio" <?php echo ($userType == "player") ? "checked" : ""; ?>> Players
                            </label>
                            <label>
                                <input type="radio" name="role" value="trainer" id="trainer-radio" <?php echo ($userType == "trainer") ? "checked" : ""; ?>> Trainers
                            </label>
                        </div>
                    </div>
                </div>
            </form>
        </section>

        <!-- Search Results -->
        <div class="results-container">
            <section class="user-results-display" id="live-search-results">
            </section>



            <div class="load-more-container">
                <button id="load-more-button">Load More</button>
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
        document.addEventListener("DOMContentLoaded", function() {
            const searchInput = document.getElementById("searchInput");
            const liveSearchResults = document.getElementById("live-search-results");
            const playerRadio = document.getElementById("player-radio");
            const trainerRadio = document.getElementById("trainer-radio");
            const trainerFilter = document.getElementById("trainer-filter");
            const loadMoreButton = document.getElementById("load-more-button");
            const specialtyCheckboxes = document.querySelectorAll('input[name="specialty[]"]');
            let currentPage = 1; // Track the current page for infinite scroll
            let isFetching = false; // Prevent multiple simultaneous fetches
            let allUsersLoaded = false;

            function toggleTrainerFilters() {
                if (trainerRadio.checked) {
                    trainerFilter.style.display = "block";
                } else {
                    trainerFilter.style.display = "none";
                }
            }

            toggleTrainerFilters();

            playerRadio.addEventListener("change", toggleTrainerFilters);
            trainerRadio.addEventListener("change", toggleTrainerFilters);

            specialtyCheckboxes.forEach(checkbox => {
                checkbox.addEventListener("change", function() {
                    const query = searchInput.value.trim();
                    currentPage = 1; // Reset to first page
                    fetchLiveResults(query, currentPage);
                });
            });

            // Debounce function to limit API calls
            function debounce(func, delay) {
                let timeout;
                return function(...args) {
                    clearTimeout(timeout);
                    timeout = setTimeout(() => func.apply(this, args), delay);
                };
            }

            const fetchLiveResults = debounce(async function(query, page = 1) {
                if (isFetching || allUsersLoaded) return;
                isFetching = true;

                try {
                    const formData = new FormData(document.getElementById('user-search-form'));
                    formData.append('searchQuery', query);
                    formData.append('page', page);

                    const response = await fetch('liveSearch.php', {
                        method: 'POST',
                        body: formData
                    });

                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }

                    const data = await response.text();

                    if (data.trim() === '') {
                        if (page === 1) {
                            liveSearchResults.innerHTML = '<p>No users found.</p>';
                        } else if (!allUsersLoaded) {
                            liveSearchResults.innerHTML += '<p>No more users found.</p>';
                            allUsersLoaded = true;
                        }
                        loadMoreButton.style.display = 'none';
                    } else {
                        // Process the HTML to hide friend buttons for trainers
                        const tempDiv = document.createElement('div');
                        tempDiv.innerHTML = data;

                        // Find all user cards and hide friend buttons for trainers
                        const userCards = tempDiv.querySelectorAll('.user-card');
                        userCards.forEach(card => {
                            const userType = card.querySelector('.user-type-search');
                            if (userType && userType.textContent.includes('Specialty')) {
                                const friendForm = card.querySelector('.user-search-request');
                                if (friendForm) {
                                    friendForm.style.display = 'none';
                                }
                            }
                        });

                        const processedHtml = tempDiv.innerHTML;

                        if (page === 1) {
                            liveSearchResults.innerHTML = processedHtml;
                        } else {
                            liveSearchResults.innerHTML += processedHtml;
                        }
                        loadMoreButton.style.display = 'block';
                    }
                } catch (error) {
                    console.error('Error fetching live search results:', error);
                    if (page === 1) {
                        liveSearchResults.innerHTML = '<p>Error loading results. Please try again.</p>';
                    }
                } finally {
                    isFetching = false;
                }
            }, 100);

            // Load initial users when the page loads
            function loadInitialUsers() {
                const query = searchInput.value.trim();
                currentPage = 1; // Reset to the first page
                allUsersLoaded = false;
                fetchLiveResults(query, currentPage);
            }

            // Call loadInitialUsers when the page loads
            loadInitialUsers();


            // Listen for input events
            searchInput.addEventListener("input", function() {
                const query = searchInput.value.trim();
                currentPage = 1; // Reset to the first page when typing
                allUsersLoaded = false;

                // If query is empty or has 2+ characters, fetch results
                if (query.length === 0 || query.length >= 2) {
                    fetchLiveResults(query, currentPage);
                } else {
                    // For queries with 1 character, you might want to show a message
                    liveSearchResults.innerHTML = "<p>Please enter at least 2 characters to search.</p>";
                    loadMoreButton.style.display = "none";
                }
            });

            // Listen for Player/Trainer radio button clicks
            playerRadio.addEventListener("change", function() {
                currentPage = 1; // Reset to the first page
                const query = searchInput.value.trim();
                fetchLiveResults(query, currentPage);
            });

            trainerRadio.addEventListener("change", function() {
                currentPage = 1; // Reset to the first page
                const query = searchInput.value.trim();
                fetchLiveResults(query, currentPage);
            });

            loadMoreButton.addEventListener("click", function() {
                if (!allUsersLoaded) { // Only fetch more users if not all users are loaded
                    currentPage++; // Increment the page
                    const query = searchInput.value.trim();
                    fetchLiveResults(query, currentPage);
                }
            });

        });

        function handleFriendRequest(event, friendID) {
            event.preventDefault();
            event.stopPropagation();

            const form = event.target;
            const formData = new FormData(form);
            const button = form.querySelector('button');
            const originalText = button.textContent;
            const originalClass = button.className;

            // Show loading state
            button.disabled = true;
            button.textContent = 'Processing...';
            button.className = 'btn-processing'; // Add a loading state class if needed

            fetch('addFriend.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        const action = formData.get('action');

                        // Immediate UI updates without page refresh
                        if (action === 'send') {
                            // After sending request
                            button.textContent = 'Request Sent';
                            button.className = 'btn-secondary';
                            form.querySelector('input[name="action"]').value = 'cancel';
                        } else if (action === 'cancel') {
                            // After canceling request
                            button.textContent = 'Add Friend';
                            button.className = 'btn-primary';
                            form.querySelector('input[name="action"]').value = 'send';
                        } else if (action === 'accept') {
                            // If you implement accept functionality later
                            button.textContent = 'Friends';
                            button.className = 'btn-disabled';
                            button.disabled = true;
                        }

                        button.disabled = false;
                    } else {
                        // Show error but maintain current state
                        alert(data.message || 'Request failed');
                        button.textContent = originalText;
                        button.className = originalClass;
                        button.disabled = false;
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Request failed. Please try again.');
                    button.textContent = originalText;
                    button.className = originalClass;
                    button.disabled = false;
                });

            return false;
        }

        // Add to your existing JavaScript
        function handleTrainerContact(event, trainerID) {
            event.preventDefault();
            event.stopPropagation();

            const button = event.target;
            const originalText = button.textContent;

            // Show loading state
            button.disabled = true;
            button.textContent = 'Loading...';

            requireLogin(function() {
                // User is logged in - redirect to messaging
                window.location.href = `messageThread.php?recipient_id=${trainerID}`;

                // Reset button if navigation fails
                setTimeout(() => {
                    button.disabled = false;
                    button.textContent = originalText;
                }, 3000);
            }, function() {
                // Login failed/cancelled
                button.disabled = false;
                button.textContent = originalText;
            });
        }

        // Enhanced requireLogin with callbacks
        function requireLogin(successCallback, failureCallback) {
            const isLoggedIn = <?php echo isset($_SESSION['user']) ? 'true' : 'false'; ?>;
            if (isLoggedIn) {
                successCallback();
            } else {
                const loginConfirmed = confirm('You need to login to contact this trainer. Go to login page?');
                if (loginConfirmed) {
                    window.location.href = 'login.php?return=' + encodeURIComponent(window.location.href);
                } else if (failureCallback) {
                    failureCallback();
                }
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