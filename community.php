<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start([
    'cookie_secure' => true, // Only send cookies over HTTPS
    'cookie_httponly' => true, // Prevent JavaScript access to cookies
    'use_strict_mode' => true // Prevent session fixation attacks
]);
error_log("User ID in session: " . ($_SESSION['user']['userID'] ?? 'Not set'));

$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die("Couldn't connect to database: " . mysqli_connect_error());
}

$eventType = htmlspecialchars($_GET['eventType'] ?? '');
$zipCode = htmlspecialchars($_GET['zipCode'] ?? '');
$userID = $_SESSION['userID'] ?? null;

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Community</title>
    <link rel="icon" type="image/x-icon" href="Images\Icons\hoopHubBallLogo.svg">
    <link rel="apple-touch-icon" href="Images\Icons\HoopHubBallIphoneIcon.png">
    <link href="styles.css" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.css">
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.js"></script>
    <style>
        /* Carousel button states */
        .event-card:not(.active) .carousel-rsvp-button {
            pointer-events: none;
            opacity: 0.5;
            transition: opacity 0.3s ease;
        }

        .event-card.active .carousel-rsvp-button {
            pointer-events: auto;
            opacity: 1;
        }

        /* Button hover states for all cards */
        .event-card .carousel-rsvp-button:hover {
            background-color: #2c7be5;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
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

        <!-- ////////////////////////////// LOGIN AND SIGN UP CODE ///////////////////////////////// -->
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
                    <button class="popup-button">Sign Up</button>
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

                    <label for="phoneNumber" class="popup-label">Phone Number:</label>
                    <input type="text" id="phoneNumber" name="phoneNumber" class="popup-input">

                    <label for="dateOfBirth" class="popup-label">Date of Birth:</label>
                    <input type="date" id="dateOfBirth" name="dateOfBirth" class="popup-input">

                    <button type="submit" class="popup-button">Sign Up</button>
                </form>

                <div class="separator">
                    <span>Already have an account?</span>
                </div>
                <div class="login-prompt">
                    <button onclick="openLoginPopup();" class="popup-button">Login</button>
                </div>
            </div>
        </div>

        <!-- Popup for Event Details -->
        <div id="eventDetailsPopup" class="popup">
            <div class="popup-content">
                <span class="close">&times;</span>
                <h1 id="eventDetailsTitle" class="event-title"></h1>

                <div class="event-details-container">
                    <!-- Left Column -->
                    <div class="event-info">
                        <div class="detail-row">
                            <span class="detail-label">Date & Time:</span>
                            <span id="eventDetailsDateTime" class="detail-value"></span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Address:</span>
                            <span id="eventDetailsAddress" class="detail-value"></span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Type:</span>
                            <span id="eventDetailsType" class="detail-value"></span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Status:</span>
                            <span id="eventDetailsStatus" class="detail-value"></span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">RSVP Deadline:</span>
                            <span id="eventDetailsDeadline" class="detail-value"></span>
                        </div>
                        <div class="detail-row full-width">
                            <span class="detail-label">Description:</span>
                            <p id="eventDetailsDescription" class="detail-value"></p>
                        </div>

                        <!-- Map Container -->
                        <div id="eventDetailsMap" class="event-map" style="height: 250px;"></div>

                        <!-- Action Buttons -->
                        <div class="event-actions">
                            <button id="eventDetailsRsvpButton" class="rsvp-button">RSVP for this Event</button>
                            <button id="eventDetailsDeleteButton" class="delete-button" style="display: none;">Delete Event</button>
                        </div>
                    </div>

                    <!-- Right Column -->
                    <div class="attendee-info">
                        <div class="attendee-header">
                            <h3>Players Registered</h3>
                            <div class="attendee-count" id="eventDetailsAttendeeCount">0/0</div>
                        </div>

                        <div id="eventDetailsAttendees" class="user-list">
                            <!-- Attendees will be loaded here -->
                            <div class="no-attendees">No players registered yet</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ///////////////////////////////////////////////////////////////////////////////////// -->


        <!-- Events Near You Section -->
        <section class="events-section">
            <h1>Events Near You</h1>
            <div class="events-container">

                <!-- Left Column (1fr) -->
                <div class="events-calendar">
                    <div id="calendar"></div>
                </div>
                <!-- Right Column (2fr) -->
                <div class="events-content">
                    <!-- Filter Section -->
                    <div class="filter-section">
                        <h2 class="filter-heading">Filter Events</h2>
                        <form id="filterForm" class="filter-form">
                            <!-- Event Type Filter -->
                            <div class="filter-group">
                                <label for="eventType">Event Type:</label>
                                <select id="eventType" name="eventType">
                                    <option value="" <?php echo (empty($eventType)) ? 'selected' : ''; ?>>All</option>
                                    <option value="Game" <?php echo ($eventType === 'Game') ? 'selected' : ''; ?>>Game</option>
                                    <option value="Practice" <?php echo ($eventType === 'Practice') ? 'selected' : ''; ?>>Practice</option>
                                    <option value="Tournament" <?php echo ($eventType === 'Tournament') ? 'selected' : ''; ?>>Tournament</option>
                                </select>
                            </div>

                            <!-- Zip Code Filter -->
                            <div class="filter-group">
                                <label for="zipCode">Zip Code:</label>
                                <input type="text" id="zipCode" name="zipCode" placeholder="Enter your zip code" value="<?php echo htmlspecialchars($zipCode); ?>">
                            </div>

                            <!-- Submit Button -->
                            <button type="submit" class="apply-button">Apply Filters</button>
                        </form>
                    </div>

                    <div class="events-carousel">
                        <?php
                        // Get filters from the form submission
                        $eventType = filter_input(INPUT_GET, 'eventType', FILTER_DEFAULT);
                        $zipCode = filter_input(INPUT_GET, 'zipCode', FILTER_DEFAULT);

                        // Additional sanitization if needed
                        $eventType = htmlspecialchars($eventType ?? '');
                        $zipCode = htmlspecialchars($zipCode ?? '');

                        // Validate zip code format (5 digits)
                        if ($zipCode && !preg_match('/^\d{5}$/', $zipCode)) {
                            die("Invalid zip code format.");
                        }

                        // Validate event type (only allow specific values)
                        $allowedEventTypes = ['Game', 'Practice', 'Tournament', ''];
                        if (!in_array($eventType, $allowedEventTypes)) {
                            die("Invalid event type.");
                        }

                        // Fetch events for the calendar with filters
                        $calendarEventsQuery = "
                            SELECT e.eventID, e.eventName, e.eventDate, e.eventTime, c.name AS courtName, 
                                   CONCAT(a.street, ', ', a.city, ', ', a.state, ' ', a.zip) AS fullAddress,
                                   c.latitude, c.longitude, e.eventType
                            FROM Event e
                            JOIN Court c ON e.courtID = c.courtID
                            JOIN Address a ON c.addressID = a.addressID
                            WHERE e.isPublic = 1
                            ";

                        if (!empty($eventType)) {
                            $calendarEventsQuery .= " AND e.eventType = ?";
                        }
                        if (!empty($zipCode)) {
                            $calendarEventsQuery .= " AND a.zip = ?";
                        }

                        $calendarEventsQuery .= " ORDER BY e.eventDate ASC;";

                        $stmt = $con->prepare($calendarEventsQuery);

                        if (!empty($eventType) && !empty($zipCode)) {
                            $stmt->bind_param("ss", $eventType, $zipCode);
                        } elseif (!empty($eventType)) {
                            $stmt->bind_param("s", $eventType);
                        } elseif (!empty($zipCode)) {
                            $stmt->bind_param("s", $zipCode);
                        }

                        $stmt->execute();
                        $calendarEventsResult = $stmt->get_result();
                        $calendarEvents = $calendarEventsResult->fetch_all(MYSQLI_ASSOC);

                        // New query specifically for the carousel
                        $carouselEventsQuery = "
                        SELECT e.eventID, e.eventName, e.eventDate, e.eventTime, c.name AS courtName, 
                               CONCAT(a.street, ', ', a.city, ', ', a.state, ' ', a.zip) AS fullAddress,
                               c.latitude, c.longitude, e.eventType
                        FROM Event e
                        JOIN Court c ON e.courtID = c.courtID
                        JOIN Address a ON c.addressID = a.addressID
                        WHERE e.eventDate >= CURDATE() AND e.isPublic = 1
                        ";

                        if (!empty($eventType)) {
                            $carouselEventsQuery .= " AND e.eventType = ?";
                        }
                        if (!empty($zipCode)) {
                            $carouselEventsQuery .= " AND a.zip = ?";
                        }

                        $carouselEventsQuery .= " ORDER BY e.eventDate ASC LIMIT 4;";

                        $stmt = $con->prepare($carouselEventsQuery);

                        if (!empty($eventType) && !empty($zipCode)) {
                            $stmt->bind_param("ss", $eventType, $zipCode);
                        } elseif (!empty($eventType)) {
                            $stmt->bind_param("s", $eventType);
                        } elseif (!empty($zipCode)) {
                            $stmt->bind_param("s", $zipCode);
                        }

                        $stmt->execute();
                        $carouselEventsResult = $stmt->get_result();
                        $carouselEvents = $carouselEventsResult->fetch_all(MYSQLI_ASSOC);
                        ?>
                        <?php foreach ($carouselEvents as $index => $event):
                            $eventDate = date("F j, Y", strtotime($event['eventDate']));
                            $eventTime = date("g:i A", strtotime($event['eventTime']));
                        ?>
                            <div class="event-card <?php echo $index === 0 ? 'active' : ''; ?>"
                                data-event-index="<?php echo $index; ?>"
                                data-event-id="<?php echo htmlspecialchars($event['eventID']); ?>"
                                data-lat="<?php echo htmlspecialchars($event['latitude']); ?>"
                                data-lng="<?php echo htmlspecialchars($event['longitude']); ?>">

                                <!-- Map container -->
                                <div id="map-<?php echo htmlspecialchars($event['eventID']); ?>"
                                    class="event-map-carousel"
                                    style="height: 200px;"></div>

                                <div class="event-details-carousel">
                                    <h2><?php echo htmlspecialchars($event['eventName']); ?></h2>
                                    <p><?php echo htmlspecialchars("$eventDate at $eventTime"); ?></p>
                                    <p><?php echo htmlspecialchars($event['courtName']); ?></p>
                                    <p><?php echo htmlspecialchars($event['fullAddress']); ?></p>
                                    <button class="carousel-rsvp-button"
                                        data-event-id="<?php echo htmlspecialchars($event['eventID']); ?>">
                                        See Details
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Progress Bar -->
                    <div class=" carousel-progress">
                        <?php for ($i = 0; $i < count($carouselEvents); $i++): ?>
                            <div class="progress-dot <?php echo $i === 0 ? 'active' : ''; ?>"></div>
                        <?php endfor; ?>
                    </div>

                    <!-- See More Button -->
                    <a href="events.php" class="see-more-button">See More Events</a>
                </div>
            </div>
        </section>


        <!-- Connect with Trainers and Teams Section -->
        <section class="trainers-section">
            <div class="trainers-text">
                <h1>Connect with Trainers and Teams</h1>
            </div>
            <div class="trainers-container">
                <div class="trainers-column">
                    <?php
                    // Fetch 2-3 trainers or teams
                    $trainersQuery = "
                    SELECT u.userID, u.firstName, u.lastName, u.profilePicture, t.specialty, t.experienceYears
                    FROM User u
                    JOIN Trainer t ON u.userID = t.userID
                    WHERE u.userTypeID = 2 -- Assuming userTypeID 2 is for trainers
                    LIMIT 3;
                ";
                    $trainersResult = mysqli_query($con, $trainersQuery);
                    if (!$trainersResult) {
                        die("Database error: " . mysqli_error($con));
                    }
                    $trainers = mysqli_fetch_all($trainersResult, MYSQLI_ASSOC);

                    foreach ($trainers as $trainer):
                    ?>
                        <div class="trainer-card">
                            <!-- Profile Picture with Default (uncommented and updated) -->
                            <img src="<?php echo htmlspecialchars($trainer['profilePicture'] ?? 'Images/Icons/blackpfp.svg'); ?>"
                                alt="Profile Picture"
                                class="trainer-image">

                            <div class="trainer-details">
                                <h2><?php echo htmlspecialchars($trainer['firstName'] . ' ' . $trainer['lastName']); ?></h2>
                                <h3><?php echo htmlspecialchars($trainer['specialty']); ?></h3>
                                <h3><?php echo htmlspecialchars($trainer['experienceYears'] . ' years experience'); ?></h3>
                            </div>

                            <!-- Updated RSVP Button with Conditional Action -->
                            <button class="trainer-rsvp-button"
                                <?php if (isset($_SESSION['user'])): ?>
                                onclick="window.location.href='messageThread.php?recipient_id=<?php echo $trainer['userID']; ?>'"
                                <?php else: ?>
                                onclick="showLoginPopup()"
                                <?php endif; ?>>
                                <?php echo isset($_SESSION['user']) ? 'Contact' : 'Log In to Contact'; ?>
                            </button>
                        </div>
                    <?php endforeach; ?>
                </div> <!-- Close the trainers-column div -->
                <div class="trainers-img-column">
                    <img src="Images/trainingPhotoCommunityPageCropped.png" alt="Training Photo">
                </div>
            </div> <!-- Close the trainers-container div -->
        </section>

        <!-- Busy Courts Near You Section -->
        <section class="courts-section">
            <h1>Busy Courts Near You</h1>
            <div class="courts-grid">
                <?php

                // Fetch the top 4 courts with the most players
                $courtsQuery = "
    SELECT c.courtID, c.name, c.profilePicture, a.street, a.city, a.state, a.zip, 
        COUNT(ap.userID) AS playerCount
    FROM Court c
    JOIN Address a ON c.addressID = a.addressID
    LEFT JOIN ActivePlayers ap ON c.courtID = ap.courtID
    GROUP BY c.courtID, c.profilePicture
    ORDER BY playerCount DESC
    LIMIT 4;
";
                $stmt = $con->prepare($courtsQuery);
                $stmt->execute();
                $courtsResult = $stmt->get_result();
                $courts = $courtsResult->fetch_all(MYSQLI_ASSOC);

                $defaultImage = 'Images/Courts/basketballBackground.jpg';

                foreach ($courts as $court):
                    $fullAddress = htmlspecialchars("{$court['street']}, {$court['city']}, {$court['state']} {$court['zip']}");
                    $courtID = $court['courtID'];
                    $courtImage = isset($court['profilePicture']) ? htmlspecialchars($court['profilePicture']) : $defaultImage;

                    // Check if the user is checked into this court
                    $isCheckedIn = false;
                    if (isset($_SESSION['userID'])) {
                        $userID = $_SESSION['userID'];
                        $checkQuery = "SELECT * FROM ActivePlayers WHERE userID = ? AND courtID = ?";
                        $stmt = $con->prepare($checkQuery);
                        $stmt->bind_param("ii", $userID, $courtID);
                        $stmt->execute();
                        $checkResult = $stmt->get_result();
                        if ($checkResult->num_rows > 0) {
                            $isCheckedIn = true;
                        }
                    }
                ?>

                    <a href="courtDetails.php?courtID=<?php echo $courtID; ?>" class="court-card-link">
                        <div class="community-court-card">
                            <img src="<?php echo $courtImage; ?>" alt="Court Image" class="court-card-image">
                            <div class="community-court-banner">
                                <h2><?php echo htmlspecialchars($court['name']); ?></h2>
                                <p><?php echo $fullAddress; ?></p>
                                <p><strong>Players:</strong> <?php echo $court['playerCount']; ?></p>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
            <a href="courtSearch.php" class="see-more-button">See More Courts</a>
        </section>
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

    <div class="overlay" id="popupOverlay"></div>

    <script>
        document.addEventListener("DOMContentLoaded", function() {
            // Constants for DOM elements
            const popupOverlay = document.getElementById("popupOverlay");
            const loginPopup = document.getElementById("loginPopup");
            const signupPopup = document.getElementById("signupPopup");
            const eventRSVPPopup = document.getElementById("eventRSVPPopup");
            const trainerRSVPButtons = document.querySelectorAll(".trainer-rsvp-button");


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
            function openPopupAuth(popupElement, courtID = null) {
                requireLogin(function() {
                    if (courtID) {
                        console.log("Court ID:", courtID); // Log the courtID for debugging
                        // Set the courtID in the hidden input field (if applicable)
                        const courtIDInput = popupElement.querySelector("#courtID");
                        if (courtIDInput) {
                            courtIDInput.value = courtID;
                            console.log("Hidden input value set to:", courtIDInput.value); // Debugging
                        } else {
                            console.error("Hidden input for courtID not found!"); // Debugging
                        }
                    }
                    openPopup(popupElement);
                });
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

            // Handle form submissions
            function handleFormSubmission(formId, url, successCallback) {
                const form = document.getElementById(formId);
                if (!form) {
                    console.error(`Form with ID ${formId} not found!`);
                    return;
                }

                form.addEventListener("submit", function(event) {
                    event.preventDefault();

                    // Check if user is logged in (for forms that require authentication)
                    const userID = <?php echo isset($_SESSION['user']['userID']) ? $_SESSION['user']['userID'] : 'null'; ?>;
                    if (!userID) {
                        openPopup(loginPopup);
                        return;
                    }

                    // Create FormData and convert to JSON
                    const formData = new FormData(form);
                    const jsonData = {};
                    formData.forEach((value, key) => jsonData[key] = value);

                    // Add userID from session to the data
                    jsonData.userID = userID;

                    fetch(url, {
                            method: "POST",
                            headers: {
                                "Content-Type": "application/json",
                            },
                            body: JSON.stringify(jsonData)
                        })
                        .then(response => {
                            if (!response.ok) {
                                throw new Error("Network response was not ok");
                            }
                            return response.json();
                        })
                        .then(data => {
                            if (successCallback) successCallback(data);
                        })
                        .catch(error => {
                            console.error("Error:", error);
                            alert("An error occurred. Please try again.");
                        });
                });
            }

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

            // event delegation for check in check out
            document.addEventListener("click", function(event) {
                // Check if the clicked element is a check-in/check-out button
                if (event.target.classList.contains("check-btn") && event.target.getAttribute("data-action")) {
                    event.preventDefault(); // Prevent default behavior
                    const button = event.target; // Get the clicked button
                    const courtID = button.getAttribute("data-court-id"); // Get courtID from data attribute
                    const action = button.getAttribute("data-action"); // Get action (checkin/checkout)

                    // Ensure the user is logged in before proceeding
                    requireLogin(function() {
                        submitCheckInOut(courtID, action); // Call the check-in/check-out function
                    });
                }
            });

            // event delgation for viewing players
            document.addEventListener("click", function(event) {
                // Check if the clicked element is a view players button
                if (event.target.classList.contains("view-players-btn")) {
                    event.preventDefault(); // Prevent default behavior
                    const courtID = event.target.getAttribute("data-court-id"); // Get courtID from data attribute

                    // Fetch players and open the popup
                    fetchPlayers(courtID);
                    openPopup(document.getElementById(`playerPopup-${courtID}`));
                }
            });

            document.addEventListener("click", function(e) {
                const button = e.target.closest('.carousel-rsvp-button');
                if (button) {
                    e.preventDefault();
                    const eventID = button.dataset.eventId;
                    if (eventID) {
                        fetchEventDetails(eventID);
                    }
                }

                if (e.target.id === "confirmRSVP") {
                    const eventID = e.target.getAttribute("data-event-id");
                    const userID = <?php echo isset($_SESSION['user']['userID']) ? $_SESSION['user']['userID'] : 'null'; ?>;

                    if (!userID) {
                        openPopup(loginPopup);
                        return;
                    }

                    fetch("registerForEvent.php", {
                            method: "POST",
                            headers: {
                                "Content-Type": "application/json"
                            },
                            body: JSON.stringify({
                                eventID,
                                userID
                            })
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                alert(data.message);
                                closePopup(eventRSVPPopup);
                                // Update UI
                                document.querySelectorAll(`[data-event-id="${eventID}"]`).forEach(btn => {
                                    btn.textContent = "Registered";
                                    btn.disabled = true;
                                });
                            } else {
                                alert(data.message);
                            }
                        });
                }
            });

            document.addEventListener('click', function(event) {
                // Handle details button clicks (keep your existing one if you have it)
                const detailsButton = event.target.closest('.details-button');
                if (detailsButton) {
                    event.preventDefault();
                    event.stopPropagation();
                    const eventID = detailsButton.getAttribute('data-event-id');
                    console.log('Details button clicked, ID:', eventID); // Debug log
                    if (eventID) {
                        fetchEventDetails(eventID);
                    }
                }
            });

            function fetchEventDetails(eventID) {
                fetch(`getEventDetails.php?eventID=${eventID}`)
                    .then(response => {
                        if (!response.ok) throw new Error('Network response was not ok');
                        return response.json();
                    })
                    .then(data => {
                        if (!data?.success) {
                            console.error("Backend error:", data?.message);
                            throw new Error(data?.message || "Invalid event data");
                        }

                        // Debug log to verify we're getting correct data
                        console.log('Event details loaded:', {
                            id: data.event.eventID,
                            name: data.event.eventName,
                            lat: data.event.latitude,
                            lng: data.event.longitude,
                            court: data.event.courtName
                        });

                        // Open popup with the event data
                        openEventDetailsPopup(data.event);

                        // Handle RSVP button
                        const rsvpButton = document.getElementById("eventDetailsRsvpButton");
                        if (rsvpButton) {
                            const userID = <?php echo $userID ?: 'null'; ?>;
                            if (!userID) {
                                rsvpButton.textContent = "Login to RSVP";
                                rsvpButton.onclick = function() {
                                    openPopupAuth(document.getElementById("loginPopup"), function() {
                                        rsvpForEvent(eventID);
                                    });
                                };
                            } else {
                                checkUserRegistration(eventID, userID);
                                rsvpButton.onclick = function() {
                                    rsvpForEvent(eventID);
                                };
                            }
                        }
                    })
                    .catch(error => {
                        console.error("Error loading event details:", error);
                        // Only show alert if popup didn't open successfully
                        if (!document.getElementById("eventDetailsPopup").style.display === "block") {
                            alert("Error loading event details: " + error.message);
                        }
                    });
            }

            async function rsvpForEvent(eventID) {
                const rsvpButton = document.getElementById("eventDetailsRsvpButton");
                if (!rsvpButton) return;

                const userID = <?php echo $userID ?: 'null'; ?>;
                if (!userID) {
                    openPopupAuth(document.getElementById("loginPopup"), () => rsvpForEvent(eventID));
                    return;
                }

                try {
                    // Visual feedback
                    rsvpButton.disabled = true;
                    const originalText = rsvpButton.textContent;
                    rsvpButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';

                    const isCanceling = originalText.includes("Cancel");
                    const endpoint = isCanceling ? "cancelRegistration.php" : "registerForEvent.php";

                    // 1. Update registration
                    const response = await fetch(endpoint, {
                        method: "POST",
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({
                            eventID,
                            userID
                        })
                    });

                    if (!response.ok) {
                        const errorText = await response.text();
                        throw new Error(`Server error: ${response.status} - ${errorText}`);
                    }

                    const result = await response.json();
                    if (!result?.success) {
                        throw new Error(result?.message || 'Operation failed');
                    }

                    // 2. Update UI
                    rsvpButton.textContent = isCanceling ? "RSVP for this Event" : "Cancel Registration";
                    rsvpButton.classList.toggle("cancel-rsvp", !isCanceling);

                    // 3. Update attendees list
                    await fetchEventAttendees(eventID);

                    // 4. Refresh events with error handling
                    try {
                        await loadUpcomingEvents();
                    } catch (refreshError) {
                        console.warn("Background refresh failed (non-critical):", refreshError);
                    }

                } catch (error) {
                    console.error("RSVP Error:", error);
                    alert(`Failed to update RSVP: ${error.message}`);

                    // Reset button to previous state
                    rsvpButton.textContent = originalText;
                    rsvpButton.classList.toggle("cancel-rsvp", isCanceling);
                } finally {
                    rsvpButton.disabled = false;
                }
            }

            function openEventDetailsPopup(eventData) {
                // 1. First completely reset the map container
                const mapContainer = document.getElementById('eventDetailsMap');
                if (mapContainer._map) {
                    mapContainer._map.remove();
                    mapContainer._map = null;
                }
                mapContainer.innerHTML = '';

                // 2. Set ALL event details
                document.getElementById("eventDetailsTitle").textContent =
                    `${eventData.eventName || "Event"} - ${eventData.courtName || "Court"}`;

                // Format the date and time properly
                const eventDateTime = formatEventDateTime(eventData.eventDate, eventData.eventTime);

                // Main details section
                document.getElementById("eventDetailsDateTime").textContent = eventDateTime;
                document.getElementById("eventDetailsAddress").textContent =
                    eventData.fullAddress || `${eventData.street}, ${eventData.city}, ${eventData.state} ${eventData.zip}`;
                document.getElementById("eventDetailsType").textContent =
                    eventData.eventType || "N/A";
                document.getElementById("eventDetailsStatus").textContent =
                    eventData.status || "Upcoming";
                document.getElementById("eventDetailsDeadline").textContent =
                    eventData.registrationDeadline ? new Date(eventData.registrationDeadline).toLocaleString() : "N/A";
                document.getElementById("eventDetailsDescription").textContent =
                    eventData.eventDescription || "No description provided";

                // 3. Initialize map if coordinates are valid
                const lat = parseFloat(eventData.latitude);
                const lng = parseFloat(eventData.longitude);

                if (!isNaN(lat) && !isNaN(lng)) {
                    initEventDetailsMap(lat, lng, eventData.eventName);
                } else {
                    console.error("Invalid coordinates for event:", eventData);
                    document.getElementById("eventDetailsAddress").textContent += " (Exact location not available)";
                }

                // 4. Setup action buttons
                const rsvpButton = document.getElementById("eventDetailsRsvpButton");
                if (rsvpButton) {
                    const userID = <?php echo $userID ?: 'null'; ?>;
                    if (!userID) {
                        rsvpButton.textContent = "Login to RSVP";
                        rsvpButton.onclick = function() {
                            openPopupAuth(document.getElementById("loginPopup"), function() {
                                rsvpForEvent(eventData.eventID);
                            });
                        };
                    } else {
                        rsvpButton.onclick = function() {
                            rsvpForEvent(eventData.eventID);
                        };
                        checkUserRegistration(eventData.eventID, userID);
                    }
                }

                const deleteButton = document.getElementById("eventDetailsDeleteButton");
                if (deleteButton) {
                    const isCreator = <?php echo $userID ?: 'null'; ?> === eventData.createdByUserID;
                    deleteButton.style.display = isCreator ? "block" : "none";
                    deleteButton.onclick = function() {
                        if (confirm("Are you sure you want to delete this event?")) {
                            deleteEvent(eventData.eventID);
                        }
                    };
                }

                // 5. Load attendees and open popup
                fetchEventAttendees(eventData.eventID)
                    .then(() => {
                        // After attendees are loaded, open the popup
                        openPopup(eventDetailsPopup);

                        // Set focus to the popup for accessibility
                        eventDetailsPopup.setAttribute('tabindex', '-1');
                        eventDetailsPopup.focus();
                    })
                    .catch(error => {
                        console.error("Error loading attendees:", error);
                        // Still open popup even if attendees fail to load
                        openPopup(eventDetailsPopup);
                    });
            }

            // Helper function to format date and time
            function formatEventDateTime(dateStr, timeStr) {
                try {
                    const date = new Date(`${dateStr}T${timeStr}`);
                    return date.toLocaleString('en-US', {
                        weekday: 'long',
                        month: 'long',
                        day: 'numeric',
                        year: 'numeric',
                        hour: '2-digit',
                        minute: '2-digit'
                    });
                } catch (e) {
                    console.error("Error formatting date:", e);
                    return `${dateStr} at ${timeStr}`; // Fallback to raw values
                }
            }

            function fetchEventAttendees(eventID) {
                return fetch(`getRegisteredUsers.php?eventID=${eventID}`)
                    .then(response => response.json())
                    .then(data => {
                        const attendeesContainer = document.getElementById("eventDetailsAttendees");
                        attendeesContainer.innerHTML = '';

                        if (data.users && data.users.length > 0) {
                            data.users.forEach(user => {
                                const userElement = document.createElement("div");
                                userElement.className = "user-card";

                                // Profile picture with fallback
                                const profilePic = user.photoURL ?
                                    `<img src="${user.photoURL}" alt="Profile" class="user-photo">` :
                                    `<img src="Images/Icons/profileIcon.svg" alt="Profile" class="user-photo">`;

                                // Star icon for creator (using is_creator from SQL)
                                const starIcon = user.is_creator === 1 ?
                                    '<img src="Images/Icons/star.svg" alt="Event Creator" class="star-icon">' :
                                    '';

                                userElement.innerHTML = `
                        <div class="user-avatar">
                            ${profilePic}
                        </div>
                        <div class="user-info">
                            <strong>${user.firstName} ${user.lastName}</strong>
                            <span>@${user.userName}</span>
                            ${starIcon}
                        </div>
                        <a href="viewProfile.php?userID=${user.userID}" class="profile-link"></a>
                    `;
                                attendeesContainer.appendChild(userElement);
                            });
                        } else {
                            attendeesContainer.innerHTML = '<div class="no-attendees">No players registered yet</div>';
                        }

                        // Update count display
                        const countContainer = document.getElementById("eventDetailsAttendeeCount");
                        const countText = data.maxParticipants > 0 ?
                            `${data.registeredCount}/${data.maxParticipants}` :
                            `${data.registeredCount}`;
                        countContainer.textContent = countText;

                        return data;
                    })
                    .catch(error => {
                        console.error("Error fetching attendees:", error);
                        document.getElementById("eventDetailsAttendeeCount").textContent = "Error";
                        throw error;
                    });
            }


            function initEventDetailsMap(lat, lng, eventName) {
                const mapContainer = document.getElementById('eventDetailsMap');

                // Set fixed size
                mapContainer.style.height = '250px';
                mapContainer.style.width = '100%';

                // Initialize map
                const map = L.map(mapContainer, {
                    center: [lat, lng],
                    zoom: 17,
                    dragging: false
                });

                // Add tile layer
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '© OpenStreetMap contributors'
                }).addTo(map);

                // Add simple marker (no popup as requested)
                const customIcon = L.icon({
                    iconUrl: "Images/Icons/basketballPingIcon.svg",
                    iconSize: [32, 32],
                    iconAnchor: [16, 32]
                });

                L.marker([lat, lng], {
                    icon: customIcon
                }).addTo(map);

                // Force resize
                setTimeout(() => {
                    map.invalidateSize(true);
                    map.setView([lat, lng], 17);
                }, 150);

                // Store reference
                mapContainer._map = map;
                return map;
            }




            function checkUserRegistration(eventID, userID) {
                if (!userID) return;

                fetch(`checkRegistration.php?eventID=${eventID}&userID=${userID}`)
                    .then(response => response.json())
                    .then(data => {
                        if (!data.success) return;

                        const rsvpButton = document.getElementById("eventDetailsRsvpButton");
                        if (rsvpButton) {
                            if (data.isRegistered) {
                                rsvpButton.textContent = "Cancel Registration";
                                rsvpButton.classList.add("cancel-rsvp");
                            } else {
                                rsvpButton.textContent = "RSVP for this Event";
                                rsvpButton.classList.remove("cancel-rsvp");
                            }
                            rsvpButton.disabled = false;
                        }
                    })
                    .catch(error => console.error('Error checking registration:', error));
            }


            // Event delegation for popup close buttons
            document.addEventListener("click", function(event) {
                if (event.target.classList.contains("close")) {
                    const popup = event.target.closest(".popup");
                    if (popup) {
                        closePopup(popup);
                    }
                }
            });

            function getCourtIDFromURL() {
                const urlParams = new URLSearchParams(window.location.search);
                return urlParams.get('courtID'); // Returns the courtID as a string (or null if not found)
            }

            document.getElementById("carouselRSVP")?.addEventListener("click", function() {
                openPopupAuth(eventRSVPPopup);
            });

            document.getElementById("signupButton")?.addEventListener("click", function() {
                openPopup(signupPopup); // Does not require login
            });

            document.getElementById("loginButton")?.addEventListener("click", function() {
                openPopup(loginPopup); // Opens the login popup
            });

        });

        // Add event listeners to trainer button
        document.addEventListener("click", function(event) {
            if (event.target.classList.contains("trainer-rsvp-button")) {
                event.preventDefault();
                const trainerID = event.target.getAttribute("data-trainer-id");
                const isLoggedIn = <?php echo isset($_SESSION['user']) ? 'true' : 'false'; ?>;

                if (!isLoggedIn) {
                    openPopup(document.getElementById("loginPopup"));
                    return;
                }

                console.log("Contacting trainer with ID:", trainerID);
                // Here you would implement the actual contact functionality
                alert("You are now contacting the trainer!");
            }
        });

        // Function to handle check-in/check-out
        function handleCheckIn() {
            requireLogin(function() {
                // Proceed with check-in/check-out
                submitCheckInOut();
            });
        }

        // Function to submit check-in/check-out
        function submitCheckInOut() {
            var form = document.getElementById('checkInForm');
            var formData = new FormData(form);

            fetch('activePlayer.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => {
                    if (!response.ok) {
                        throw new Error("Network response was not ok");
                    }
                    return response.text();
                })
                .then(data => {
                    console.log("Response:", data); // Debugging
                    alert(data); // Show success or error message
                    location.reload(); // Reload the page to update the UI
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert("An error occurred. Please try again.");
                });
        }



        document.addEventListener("DOMContentLoaded", function() {
            const filterForm = document.getElementById("filterForm");

            // Handle form submission
            filterForm.addEventListener("submit", function(event) {
                event.preventDefault(); // Prevent page reload
                const eventType = document.getElementById("eventType").value;
                const zipCode = document.getElementById("zipCode").value;
                window.location.href = `community.php?eventType=${eventType}&zipCode=${zipCode}`;
            });

            // Initialize FullCalendar
            var calendarEvents = <?php echo json_encode($calendarEvents); ?>;
            var formattedEvents = calendarEvents.map(function(event) {
                return {
                    title: event.eventName,
                    start: event.eventDate + 'T' + event.eventTime,
                    extendedProps: {
                        description: event.courtName + ' - ' + event.fullAddress,
                        url: '#',
                        eventType: event.eventType
                    },
                    className: 'fc-event-' + event.eventType.toLowerCase()
                };
            });

            var calendarEl = document.getElementById('calendar');
            var calendar = new FullCalendar.Calendar(calendarEl, {
                initialView: 'dayGridMonth',
                headerToolbar: {
                    left: 'prev,next today',
                    center: 'title',
                    right: 'dayGridMonth,timeGridWeek'
                },
                events: formattedEvents,
                eventClick: function(info) {
                    window.location.href = info.event.extendedProps.url;
                },
                eventMouseEnter: function(info) {
                    var tooltip = document.createElement('div');
                    tooltip.className = 'event-tooltip';
                    tooltip.innerHTML = `<strong>${info.event.title}</strong><br>${info.event.extendedProps.description}`;
                    document.body.appendChild(tooltip);

                    var rect = info.el.getBoundingClientRect();
                    tooltip.style.position = 'absolute';
                    tooltip.style.top = rect.top + window.scrollY - tooltip.offsetHeight - 10 + 'px';
                    tooltip.style.left = rect.left + window.scrollX + 'px';

                    info.el.addEventListener('mouseleave', function() {
                        tooltip.remove();
                    });
                }
            });

            calendar.render();
        });

        document.addEventListener("DOMContentLoaded", function() {
            // Fetch events from PHP for the calendar
            var calendarEvents = <?php echo json_encode($calendarEvents); ?>;

            // Format events for FullCalendar
            var formattedEvents = calendarEvents.map(function(event) {
                return {
                    title: event.eventName,
                    start: event.eventDate + 'T' + event.eventTime, // Combine date and time
                    extendedProps: {
                        description: event.courtName + ' - ' + event.fullAddress,
                        url: '#', // Redirect to event page (replace with actual URL later)
                        eventType: event.eventType // Add event type
                    },
                    className: 'fc-event-' + event.eventType.toLowerCase() // Add class for event type
                };
            });

        });

        document.addEventListener("DOMContentLoaded", function() {
            // Define a custom icon for the map markers
            var customIcon = L.icon({
                iconUrl: "Images/Icons/basketballPingIcon.svg",
                iconSize: [32, 32],
                iconAnchor: [16, 32],
                popupAnchor: [0, -32]
            });

            // Loop through each event and initialize a map
            <?php foreach ($carouselEvents as $event): ?>
                var eventID = <?php echo $event['eventID']; ?>;
                var latitude = <?php echo $event['latitude']; ?>;
                var longitude = <?php echo $event['longitude']; ?>;

                if (latitude && longitude) {
                    var map = L.map(`map-${eventID}`).setView([latitude, longitude], 17);
                    L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
                        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
                        detectRetina: true
                    }).addTo(map);

                    L.marker([latitude, longitude], {
                        icon: customIcon
                    }).addTo(map);
                }
            <?php endforeach; ?>
        });



        let currentIndex = 0;
        const cards = document.querySelectorAll('.event-card');
        const dots = document.querySelectorAll('.progress-dot');
        let autoSlide = setInterval(nextSlide, 5000);

        function updateCarousel(index) {
            // Update active states
            cards.forEach((card, i) => {
                const isActive = i === index;
                card.classList.toggle('active', isActive);

                // Enable/disable buttons based on active state
                const button = card.querySelector('.carousel-rsvp-button');
                if (button) {
                    button.disabled = !isActive;
                    button.style.opacity = isActive ? '1' : '0.5';
                }
            });

            dots.forEach((dot, i) => dot.classList.toggle('active', i === index));
        }

        function nextSlide() {
            currentIndex = (currentIndex + 1) % cards.length;
            updateCarousel(currentIndex);
        }

        function goToSlide(index) {
            currentIndex = index;
            updateCarousel(currentIndex);
            resetAutoSlide();
        }

        function resetAutoSlide() {
            clearInterval(autoSlide);
            autoSlide = setInterval(nextSlide, 5000);
        }

        // Initialize
        updateCarousel(0);


        // Event listeners
        dots.forEach((dot, i) => {
            dot.addEventListener('click', () => goToSlide(i));
        });

        // 2. Map Initialization (for all cards)
        const customIcon = L.icon({
            iconUrl: "Images/Icons/basketballPingIcon.svg",
            iconSize: [32, 32],
            iconAnchor: [16, 32]
        });

        cards.forEach(card => {
            const eventID = card.dataset.eventId;
            const mapElement = card.querySelector('.event-map');

            // Get coordinates from data attributes
            const lat = parseFloat(card.dataset.lat);
            const lng = parseFloat(card.dataset.lng);

            if (mapElement && !isNaN(lat) && !isNaN(lng)) {
                const map = L.map(mapElement).setView([lat, lng], 17);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png').addTo(map);
                L.marker([lat, lng], {
                    icon: customIcon
                }).addTo(map);
                mapElement._map = map;
            }
        });

        // 3. Event Details Handling
        document.addEventListener('click', function(e) {
            const button = e.target.closest('.carousel-rsvp-button');
            if (button && !button.disabled) {
                e.preventDefault();
                const eventID = button.dataset.eventId;
                if (eventID) fetchEventDetails(eventID);
            }
        });
        // Auto-cycle every 5 seconds
        function startAutoSlide() {
            autoSlideInterval = setInterval(nextEvent, 5000); // 5 seconds
        }

        // Stop auto-cycling when the user interacts with the carousel
        function stopAutoSlide() {
            clearInterval(autoSlideInterval);
        }

        // Initialize the carousel
        showEvent(currentEventIndex);
        startAutoSlide();

        // Add event listeners for progress dots
        progressDots.forEach((dot, index) => {
            dot.addEventListener('click', () => {
                stopAutoSlide();
                startAutoSlide();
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