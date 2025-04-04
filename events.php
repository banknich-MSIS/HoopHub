<?php
// Configure before session_start()
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', 1); // Enable if using HTTPS
ini_set('session.cookie_samesite', 'Strict');
session_set_cookie_params([
    'lifetime' => 86400,
    'path' => '/',
    'domain' => $_SERVER['HTTP_HOST'],
    'secure' => true,
    'httponly' => true,
    'samesite' => 'Strict'
]);
session_start();

// Then your other settings
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Debug session
error_log("Events Page Session: " . print_r($_SESSION, true));

// Check if a user is logged in
$userID = $_SESSION['user']['userID'] ?? null;


$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die("Couldn't connect to database: " . mysqli_connect_error());
}

// Fetch events for the calendar with filters
// Fetch events for the calendar (only if a user is logged in)
$calendarEventsQuery = "
    SELECT 
        e.eventID, 
        e.eventName, 
        e.eventDate, 
        e.eventTime, 
        c.name AS courtName, 
        CONCAT(a.street, ', ', a.city, ', ', a.state, ' ', a.zip) AS fullAddress,
        c.latitude, 
        c.longitude, 
        e.eventType
    FROM 
        Event e
    JOIN 
        Location l ON e.locationID = l.locationID
    JOIN 
        Court c ON l.addressID = c.addressID
    JOIN 
        Address a ON c.addressID = a.addressID
    JOIN 
        EventRegistration er ON e.eventID = er.eventID
";

// Add user filter only if a user is logged in
if ($userID) {
    $calendarEventsQuery .= " WHERE er.userID = $userID";
}

$calendarEventsQuery .= " ORDER BY e.eventDate ASC;";

$calendarEventsResult = mysqli_query($con, $calendarEventsQuery);
$calendarEvents = mysqli_fetch_all($calendarEventsResult, MYSQLI_ASSOC);

// Add event type filter
if (!empty($eventType)) {
    $calendarEventsQuery .= " AND e.eventType = '$eventType'";
}

// Add zip code filter
if (!empty($zipCode)) {
    $calendarEventsQuery .= " AND a.zip = '$zipCode'";
}

// Fetch upcoming events for the logged-in user (within the next 3 weeks)
// Replace your upcoming events query with:
if ($userID) {
    $upcomingEventsQuery = "
    SELECT DISTINCT e.eventID, e.eventName, e.eventDate, e.eventTime, 
    CONCAT(a.street, ', ', a.city, ', ', a.state, ' ', a.zip) AS fullAddress,
    e.createdByUserID
    FROM Event e
    JOIN Location l ON e.locationID = l.locationID
    JOIN Address a ON l.addressID = a.addressID
    JOIN EventRegistration er ON e.eventID = er.eventID
    WHERE er.userID = $userID
    AND e.eventDate >= CURDATE()
    ORDER BY e.eventDate ASC
    LIMIT 10";

    $upcomingEventsResult = mysqli_query($con, $upcomingEventsQuery);
    $upcomingEvents = mysqli_fetch_all($upcomingEventsResult, MYSQLI_ASSOC);
} else {
    $upcomingEvents = [];
}

// Fetch locations from the database
$locationsQuery = "
    SELECT 
        c.courtID, 
        c.name, 
        CONCAT(a.street, ', ', a.city, ', ', a.state, ' ', a.zip) AS full_address, 
        c.latitude, 
        c.longitude
    FROM 
        Court c
    JOIN 
        Address a ON c.addressID = a.addressID
    WHERE 
        a.addressType = 'Court';
";
$locationsResult = mysqli_query($con, $locationsQuery);
$locations = mysqli_fetch_all($locationsResult, MYSQLI_ASSOC);

$courtQuery = "
    SELECT c.courtID, c.name, CONCAT(a.street, ', ', a.city, ', ', a.state, ' ', a.zip) AS full_address, c.latitude, c.longitude
    FROM Court c
    JOIN Address a ON c.addressID = a.addressID
    WHERE a.addressType = 'Court';
";
$result = mysqli_query($con, $courtQuery);

if (!$result) {
    die("Error with SQL query: " . mysqli_error($con));
}

$courts = [];
while ($row = mysqli_fetch_assoc($result)) {
    // If lat/lng is missing, queue for geocoding
    if (empty($row['latitude']) || empty($row['longitude'])) {
        $row['needs_geocoding'] = true;
    } else {
        $row['needs_geocoding'] = false;
    }
    $courts[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Events</title>
    <link rel="icon" type="image/x-icon" href="Images/Icons/hoopHubBallLogo.svg">
    <link rel="apple-touch-icon" href="Images\Icons\HoopHubBallIphoneIcon.png">
    <link href="styles.css" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
    <script src="https://unpkg.com/leaflet-control-geocoder/dist/Control.Geocoder.js"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.css">
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.js"></script>

    <style>
        /* Add these styles to your existing CSS */
        #map-event-popup {
            height: 400px !important;
            /* Larger size for event creation */
            width: 100% !important;
        }

        #eventDetailsMap {
            height: 250px !important;
            /* Smaller size for event details */
            width: 100% !important;
            margin: 15px 0;
        }

        /* For the popup container */
        .popup-content.event-creation-popup {
            display: flex !important;
            flex-direction: column;
            /* Prevent animation during open */
            animation: none !important;
            transition: none !important;
        }

        .star-icon {
            width: 16px;
            height: 16px;
            margin-left: 5px;
            vertical-align: middle;
        }

        input#searchInput {
            border: 1px solid var(--accent-color);
            border-radius: 5px;
            width: 95%;
        }

        .event-creation-layout {
            display: grid;
            grid-template-columns: 1fr 1fr;
        }

        /* Switch Toggle */
        .switch-group {
            display: flex;
            align-items: center;
        }

        .switch {
            position: relative;
            display: inline-block;
            width: 50px;
            height: 24px;
            margin-right: 10px;
        }

        .switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }

        .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #ccc;
            transition: .4s;
            border-radius: 24px;
        }

        .slider:before {
            position: absolute;
            content: "";
            height: 16px;
            width: 16px;
            left: 4px;
            bottom: 4px;
            background-color: white;
            transition: .4s;
            border-radius: 50%;
        }

        input:checked+.slider {
            background-color: #3498db;
        }

        input:checked+.slider:before {
            transform: translateX(26px);
        }
    </style>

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
                <li><a href="gameInvite.php">Games</a></li>
                <li><a href="friendsList.php">Friends List</a></li>
                <li>
                    <a href="myProfile.php" class="user-account-button">
                        <span class="icon"><img src="Images/Icons/profileIcon.svg" alt="Profile Icon"></span>
                    </a>
                </li>
            </ul>
        </nav>
    </header>

    <div id="event-popup" class="popup">
        <div class="popup-content event-creation-popup">
            <span class="close">&times;</span>

            <div class="popup-header">
                <h2>Create New Event</h2>
                <p>Fill out the details below to organize your basketball event</p>
            </div>

            <div class="event-creation-layout">
                <!-- Left Column - Form Fields -->
                <div class="form-column">
                    <form id="event-form" class="create-event-left" action="addEvent.php" method="POST">
                        <div class="form-stack">
                            <!-- Event Name -->
                            <div class="form-item">
                                <label for="event-name">Event Name*</label>
                                <input type="text" id="event-name" name="event-name" required>
                            </div>

                            <!-- Date -->
                            <div class="form-item">
                                <label for="event-date">Date*</label>
                                <input type="date" id="event-date" name="event-date" required>
                            </div>

                            <!-- Time -->
                            <div class="form-item">
                                <label for="event-time">Time*</label>
                                <input type="time" id="event-time" name="event-time" required>
                            </div>

                            <!-- Event Type -->
                            <div class="form-item">
                                <label for="event-type">Event Type*</label>
                                <select id="event-type" name="event-type" required>
                                    <option value="Game">Game</option>
                                    <option value="Practice">Practice</option>
                                    <option value="Tournament">Tournament</option>
                                </select>
                            </div>

                            <!-- Max Participants -->
                            <div class="form-item">
                                <label for="max-participants">Max Participants</label>
                                <input type="number" id="max-participants" name="max-participants" min="1">
                            </div>

                            <!-- Public Event Toggle -->
                            <div class="form-item">
                                <div class="switch-container">
                                    <label for="is-public">Public Event</label>
                                    <label class="switch">
                                        <input type="checkbox" id="is-public" name="is-public" checked>
                                        <span class="slider round"></span>
                                    </label>
                                </div>
                            </div>

                            <div class="form-item">
                                <label for="event-description">Event Description</label>
                                <textarea id="event-description" name="event-description" rows="4"
                                    placeholder="Enter details about your event (format, rules, special instructions, etc.)"></textarea>
                            </div>
                        </div>
                        <input type="hidden" id="location-id" name="location-id" required>
                    </form>
                </div>

                <!-- Right Column - Map -->
                <div class="map-column">
                    <div class="map-controls">
                        <div class="search-bar">
                            <input type="text" id="searchInput" placeholder="Search courts...">
                        </div>
                        <div id="map-event-popup" class="event-map" style="height:400px; width:100%;"></div>
                    </div>
                    <div class="map-footer">
                        <h4>Selected Court:</h4>
                        <div id="selected-court-display" class="selected-court-display">
                            <p id="selected-court-name" style="font-weight: bold;"></p>
                            <p id="selected-court-address"></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Create Event Button -->
        <div class="action-footer">
            <button type="submit" form="event-form" class="create-event-button">Create Event</button>
        </div>
    </div>
    </div>


    <main class="events-main-content">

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
                    <button class="popup-button" id="loginButton">Login</button>
                </div>
            </div>
        </div>

        <!-- ///////////////////////////////////////////////////////////////////////////////////// -->


        <!-- Filter Bar (Full Width, Above the Grid) -->
        <section class="filter-bar">
            <form id="event-filter-form">
                <label for="event-type">Filter by Event Type:</label>
                <select id="event-type" name="event-type">
                    <option value="" <?= empty($_GET['event-type']) ? 'selected' : '' ?>>All</option>
                    <option value="Game" <?= ($_GET['event-type'] ?? '') === 'Game' ? 'selected' : '' ?>>Game</option>
                    <option value="Practice" <?= ($_GET['event-type'] ?? '') === 'Practice' ? 'selected' : '' ?>>Practice</option>
                    <option value="Tournament" <?= ($_GET['event-type'] ?? '') === 'Tournament' ? 'selected' : '' ?>>Tournament</option>
                </select>
                <input type="text" id="event-search" placeholder="Search events..." />
                <input type="text" id="location-search" placeholder="Enter Zip Code..." />
                <select id="radius">
                    <option value="5">5 miles</option>
                    <option value="10">10 miles</option>
                    <option value="25">25 miles</option>
                </select>
                <button type="submit">Apply Filter</button>
            </form>
        </section>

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
                            <span class="detail-label">Location:</span>
                            <span id="eventDetailsLocation" class="detail-value"></span>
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

        <!-- Grid Container (2fr 1fr Layout) -->
        <div class="grid-container-events">
            <!-- Left Column (2fr) -->
            <div class="left-column-events">
                <!-- Calendar -->
                <div id="calendar-events">
                    <?php if (!$userID): ?>
                        <button id="calendarLoginButton">Login to register for events</button>
                    <?php endif; ?>
                </div>

                <!-- Your Upcoming Events Section -->
                <div class="upcoming-events-section">
                    <button class="create-event-button" id="addEventButton">Create Event</button>
                    <h2>Your Upcoming Events</h2>
                    <?php if ($userID): ?>
                        <!-- Empty container for JavaScript to fill -->
                        <div class="upcoming-events-list" id="upcomingEventsContainer"></div>
                    <?php else: ?>
                        <p>Please log in to view your upcoming events.</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Right Column (1fr) -->
            <div class="right-column-events">
                <!-- Events Display -->
                <section class="events-display" id="events-container">
                    <?php
                    // Get the current page number from the query string
                    $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
                    $limit = 10;
                    $offset = ($page - 1) * $limit;
                    $eventType = isset($_GET['event-type']) ? mysqli_real_escape_string($con, $_GET['event-type']) : '';

                    $eventsQuery = "
    SELECT DISTINCT e.eventID, e.eventName, e.eventDate, e.eventTime, 
    e.eventType, e.eventDescription, l.locationID, l.accessType, 
    l.latitude, l.longitude, a.addressID, a.addressType, a.state, 
    a.zip, a.city, a.street, c.name AS courtName
    FROM Event e
    JOIN Location l ON e.locationID = l.locationID
    JOIN Address a ON l.addressID = a.addressID
    JOIN Court c ON a.addressID = c.addressID
    WHERE e.eventDate >= CURDATE()
    " . (!empty($eventType) ? " AND e.eventType = '$eventType'" : "") . "
    ORDER BY e.eventDate ASC, e.eventTime ASC
    LIMIT $limit OFFSET $offset
";

                    $eventsResult = mysqli_query($con, $eventsQuery);
                    if (!$eventsResult) {
                        die("Query failed: " . mysqli_error($con));
                    }
                    $events = mysqli_fetch_all($eventsResult, MYSQLI_ASSOC);

                    // Output the events
                    foreach ($events as $event):
                    ?>
                        <div class="event-card-page"
                            data-lat="<?php echo isset($event['latitude']) ? htmlspecialchars($event['latitude']) : ''; ?>"
                            data-lng="<?php echo isset($event['longitude']) ? htmlspecialchars($event['longitude']) : ''; ?>">
                            <div class="event-header">
                                <h2><?php echo isset($event['eventName']) ? htmlspecialchars($event['eventName']) : 'Event'; ?></h2>
                                <?php if (isset($event['eventType'])): ?>
                                    <p class="event-type"><?php echo htmlspecialchars($event['eventType']); ?></p>
                                <?php endif; ?>
                            </div>

                            <div class="event-details-page">
                                <?php if (isset($event['eventDate'])): ?>
                                    <p><strong>Date:</strong>
                                        <?php
                                        $date = new DateTime($event['eventDate']);
                                        echo htmlspecialchars($date->format('F jS, Y'));
                                        ?>
                                    </p>
                                <?php endif; ?>

                                <?php if (isset($event['eventTime'])): ?>
                                    <p><strong>Time:</strong>
                                        <?php
                                        $time = new DateTime($event['eventTime']);
                                        echo htmlspecialchars($time->format('g:i A'));
                                        ?>
                                    </p>
                                <?php endif; ?>

                                <?php if (isset($event['courtName'])): ?>
                                    <p><strong>Location:</strong> <?php echo htmlspecialchars($event['courtName']); ?></p>
                                <?php endif; ?>

                                <?php if (isset($event['fullAddress'])): ?>
                                    <p class="event-address"><?php echo htmlspecialchars($event['fullAddress']); ?></p>
                                <?php endif; ?>

                                <?php if (isset($event['eventDescription'])): ?>
                                    <p><strong>Description:</strong> <?php echo htmlspecialchars($event['eventDescription']); ?></p>
                                <?php endif; ?>

                                <?php if (isset($event['registeredCount']) && isset($event['maxParticipants'])): ?>
                                    <p class="registration-count">
                                        <strong>Registration:</strong>
                                        <?php echo htmlspecialchars($event['registeredCount'] . '/' . $event['maxParticipants']); ?> spots filled
                                    </p>
                                <?php endif; ?>

                                <?php if (isset($event['eventID'])): ?>
                                    <button class="details-button" data-event-id="<?php echo htmlspecialchars($event['eventID']); ?>">
                                        See Details
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </section>
                <div id="load-more-container"></div>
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

    <div class="overlay" id="popupOverlay"></div>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            // ========== GLOBAL VARIABLE DECLARATIONS ==========
            const popupOverlay = document.getElementById("popupOverlay");
            const loginPopup = document.getElementById("loginPopup");
            const signupPopup = document.getElementById("signupPopup");
            const eventCards = document.querySelectorAll(".upcoming-event-card");
            const playersPopup = document.getElementById("playerPopup");
            const addReviewPopup = document.getElementById("reviewPopup");
            const seeReviewPopup = document.getElementById("seeAllReviewsPopup");
            const alreadyReviewed = document.getElementById("alreadyReviewedPopup");
            const eventDetailsPopup = document.getElementById("eventDetailsPopup");
            const rsvpButton = document.getElementById("eventDetailsRsvpButton");
            const deleteButton = document.getElementById("eventDetailsDeleteButton");
            const createEvent = document.getElementById("event-popup");

            loadUpcomingEvents();

            let searchTimeout;
            let openPopups = [];

            // ========== POPUP MANAGEMENT FUNCTIONS ==========
            function toggleOverlay() {
                if (!popupOverlay) {
                    console.error("Overlay element not found!");
                    return;
                }

                popupOverlay.style.display = openPopups.length > 0 ? "block" : "none";
                document.body.classList.toggle("nav-open", openPopups.length > 0);

                popupOverlay.addEventListener("click", function(event) {
                    if (event.target === popupOverlay) {
                        openPopups.forEach(popup => {
                            popup.style.display = "none";
                        });
                        openPopups = [];
                        toggleOverlay();
                    }
                });
            }

            function openPopup(popupElement) {
                if (!popupElement) {
                    console.error("Popup element not found!");
                    return;
                }

                openPopups.forEach(popup => {
                    if (popup !== popupElement) {
                        popup.style.display = "none";
                    }
                });

                popupElement.style.display = "block";
                openPopups = [popupElement];
                toggleOverlay();
            }

            function openPopupAuth(popupElement, courtID = null, callback = null) {
                requireLogin(function() {
                    if (courtID && popupElement) {
                        console.log("Court ID:", courtID);
                        const courtIDInput = popupElement.querySelector("#courtID");
                        if (courtIDInput) {
                            courtIDInput.value = courtID;
                        }
                    }
                    if (popupElement) {
                        openPopup(popupElement);

                        // Delay map initialization to ensure the popup is fully displayed
                        setTimeout(() => {
                            if (typeof callback === "function") {
                                callback();
                            }
                        }, 150); // Slight delay ensures proper rendering
                    }
                });
            }


            function closePopup(popupElement) {
                if (!popupElement) return;

                popupElement.style.display = 'none';
                openPopups = openPopups.filter(popup => popup !== popupElement);

                if (openPopups.length === 0) {
                    popupOverlay.style.display = 'none';
                    document.body.classList.remove('nav-open');
                }
            }

            // ========== AUTHENTICATION FUNCTIONS ==========
            function requireLogin(callback) {
                const isLoggedIn = <?php echo isset($_SESSION['user']) ? 'true' : 'false'; ?>;
                if (isLoggedIn) {
                    callback();
                } else {
                    openPopup(loginPopup);
                }
            }

            // ========== FORM HANDLING FUNCTIONS ==========
            function handleFormSubmission(formId, url, successCallback) {
                const form = document.getElementById(formId); // Get the form element by ID
                if (!form) {
                    console.error(`Form with ID ${formId} not found!`);
                    return;
                }

                // Attach an event listener to the form's submit event
                form.addEventListener("submit", function(event) {
                    event.preventDefault(); // Prevent the default form submission behavior

                    const formData = new FormData(form); // Collect form data

                    // Log form data for debugging
                    for (let [key, value] of formData.entries()) {
                        console.log(key, value); // Debugging
                    }

                    // Send the form data to the server using fetch
                    fetch(url, {
                            method: "POST",
                            body: formData,
                        })
                        .then((response) => {
                            console.log("Raw response:", response); // Debugging
                            if (!response.ok) {
                                throw new Error("Network response was not ok");
                            }
                            return response.text(); // Use .text() for debugging
                        })
                        .then((data) => {
                            console.log("Response data:", data); // Debugging
                            try {
                                const jsonData = JSON.parse(data); // Parse the response as JSON
                                if (jsonData.success) {
                                    alert(jsonData.message);
                                    if (successCallback) successCallback();
                                } else {
                                    alert(jsonData.message);
                                }
                            } catch (error) {
                                console.error("Error parsing JSON:", error);
                                alert("An unexpected error occurred. Please try again.");
                            }
                        })
                        .catch((error) => {
                            console.error("Error:", error);
                            alert("An error occurred. Please try again.");
                        });
                });
            }

            // ========== FORM SUBMISSIONS ==========
            handleFormSubmission("loginForm", "login.php", function() {
                closePopup(loginPopup);
                toggleOverlay();
                location.reload();
            });

            handleFormSubmission("signupForm", "signUp.php", function() {
                closePopup(signupPopup);
                toggleOverlay();
                openPopup(loginPopup);
            });

            // ========== EVENT DELEGATION HANDLERS ==========
            document.addEventListener("click", function(event) {
                if (event.target.classList.contains("check-btn") && event.target.getAttribute("data-action")) {
                    event.preventDefault();
                    const button = event.target;
                    const courtID = button.getAttribute("data-court-id");
                    const action = button.getAttribute("data-action");

                    requireLogin(function() {
                        submitCheckInOut(courtID, action);
                    });
                }
            });

            document.addEventListener("click", function(event) {
                if (event.target.classList.contains("view-players-btn")) {
                    event.preventDefault();
                    const courtID = event.target.getAttribute("data-court-id");
                    fetchPlayers(courtID);
                    openPopup(document.getElementById(`playerPopup-${courtID}`));
                }
            });

            document.addEventListener("click", function(event) {
                if (event.target.classList.contains("close")) {
                    const popup = event.target.closest(".popup");
                    if (popup) {
                        closePopup(popup);
                    }
                }
            });

            // ========== ELEMENT INITIALIZATIONS ==========
            document.getElementById('calendarLoginButton')?.addEventListener('click', function() {
                openPopup(loginPopup);
            });

            document.getElementById("signupButton")?.addEventListener("click", function() {
                openPopup(signupPopup);
            });

            document.getElementById("loginButton")?.addEventListener("click", function() {
                openPopup(loginPopup);
            });

            document.getElementById('event-filter-form').addEventListener('submit', function(e) {
                e.preventDefault();
                const formData = new FormData(this);
                const params = new URLSearchParams(formData).toString();
                window.location.search = params;
            });

            // ========== UTILITY FUNCTIONS ==========
            function setElementHeight(element, height) {
                element.style.height = `${height}px`;
                console.log(`${element.className} height set to: ${height}px`);
            }

            // ========== LAYOUT MANAGEMENT ==========
            const rightColumn = document.querySelector(".right-column-events");
            if (rightColumn) {
                function updateRightColumnHeight() {
                    setElementHeight(rightColumn, window.innerHeight);
                }
                updateRightColumnHeight();
                window.addEventListener("resize", updateRightColumnHeight);
            }

            window.closePopup = function(eventID) {
                const popup = document.getElementById(`eventPopup-${eventID}`);
                popup.style.display = "none";
                popupOverlay.style.display = "none";
            };

            popupOverlay.addEventListener("click", function() {
                document.querySelectorAll(".popup").forEach(popup => {
                    popup.style.display = "none";
                });
                popupOverlay.style.display = "none";
            });

            // ========== EVENT CARD HANDLERS ==========
            document.querySelectorAll(".delete-event-button").forEach(button => {
                button.addEventListener("click", function() {
                    const eventID = this.getAttribute("data-event-id");
                    if (confirm("Are you sure you want to delete this event?")) {
                        deleteEvent(eventID);
                    }
                });
            });

            document.querySelectorAll('.user-card').forEach(card => {
                card.addEventListener('click', function(e) {
                    if (e.target.tagName !== 'A' && !e.target.classList.contains('profile-link')) {
                        const link = this.querySelector('.profile-link');
                        if (link) {
                            window.location.href = link.href;
                        }
                    }
                });
            });

            document.addEventListener('click', function(event) {
                // Handle upcoming event card clicks
                const card = event.target.closest('.upcoming-event-card');
                if (card) {
                    const eventID = card.getAttribute('data-event-id');
                    if (eventID) {
                        console.log('Event card clicked, ID:', eventID); // Debug log
                        fetchEventDetails(eventID);
                        return; // Exit after handling card click
                    }
                }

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


            // ========== EVENT DATA FUNCTIONS ==========
            function fetchRegisteredUsers(eventID) {
                fetch(`getRegisteredUsers.php?eventID=${eventID}`)
                    .then(response => response.json())
                    .then(data => {
                        const userList = document.getElementById(`userList-${eventID}`);
                        userList.innerHTML = "";

                        if (data.success) {
                            data.users.forEach(user => {
                                const userCard = document.createElement("div");
                                userCard.className = "user-card";
                                userCard.innerHTML = `
                                <p><strong>Name:</strong> ${user.firstName} ${user.lastName}</p>
                                <p><strong>Email:</strong> ${user.email}</p>
                            `;
                                userList.appendChild(userCard);
                            });
                        } else {
                            userList.innerHTML = "<p>No users registered yet.</p>";
                        }
                    })
                    .catch(error => console.error("Error fetching users:", error));
            }

            // Global variable to track the create event map
            // Global map variables
            let mainMap = null;

            function initMap(containerId, center = [39.1658, -86.5264], zoom = 13) {
                const mapContainer = document.getElementById(containerId);

                if (!mapContainer) {
                    console.error(`Map container ${containerId} not found`);
                    return null;
                }

                // Clear existing map if it exists
                if (mapContainer._leaflet_id) {
                    mapContainer._leaflet_id = null;
                    mapContainer.innerHTML = '';
                }

                // Ensure container is visible and has dimensions
                mapContainer.style.display = 'block';
                mapContainer.style.visibility = 'visible';
                mapContainer.style.height = '400px';
                mapContainer.style.width = '100%';

                // Force reflow
                void mapContainer.offsetWidth;

                try {
                    const map = L.map(mapContainer, {
                        center: center,
                        zoom: zoom,
                        fadeAnimation: false,
                        zoomAnimation: true,
                        dragging: true,
                        scrollWheelZoom: true,
                        touchZoom: true
                    });

                    // Add tile layer
                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        attribution: '&copy; OpenStreetMap contributors',
                        noWrap: true,
                        detectRetina: true
                    }).addTo(map);

                    // Store reference to map
                    mapContainer._map = map;

                    // Invalidate size after short delay
                    setTimeout(() => {
                        if (map) map.invalidateSize(true);
                        map._onResize(); // Manually trigger resize
                    }, 100);

                    return map;
                } catch (error) {
                    console.error('Map initialization failed:', error);
                    return null;
                }
            }


            function addCourtMarkers(map, courts, clickHandler = null) {
                const bounds = L.latLngBounds([]);
                const customIcon = L.icon({
                    iconUrl: "Images/Icons/basketballPingIcon.svg",
                    iconSize: [32, 32],
                    iconAnchor: [16, 32]
                });

                let hasValidMarkers = false;

                courts.forEach(court => {
                    if (court.latitude && court.longitude) {
                        const lat = parseFloat(court.latitude);
                        const lng = parseFloat(court.longitude);

                        if (!isNaN(lat) && !isNaN(lng)) {
                            const marker = L.marker([lat, lng], {
                                    icon: customIcon
                                })
                                .addTo(map)
                                .bindPopup(`<b>${court.name}</b><br>${court.full_address}`, {
                                    className: "custom-popup"
                                });

                            if (clickHandler) {
                                marker.on('click', () => clickHandler(court));
                            }

                            bounds.extend([lat, lng]);
                            hasValidMarkers = true;
                        }
                    }
                });

                // More compatible bounds check
                if (hasValidMarkers && typeof bounds.getSouthWest === 'function') {
                    map.fitBounds(bounds, {
                        padding: [50, 50]
                    });
                }

                return map;
            }

            // Initialize event creation map
            function initEventCreationMap() {
                const map = initMap('map-event-popup', [39.1658, -86.5264], 13);
                if (!map) return null;

                // Set explicit size for creation map
                const container = document.getElementById('map-event-popup');
                container.style.height = '400px';

                addCourtMarkers(map, <?php echo json_encode($courts); ?>, (court) => {
                    selectedCourt = {
                        id: court.courtID,
                        name: court.name,
                        address: court.full_address
                    };
                    document.getElementById('location-id').value = court.courtID;
                    updateSelectedCourtDisplay();
                });

                setupMapSearch(map, 'searchInput');
                return map;
            }


            function setupMapSearch(map, searchInputId) {
                const searchInput = document.getElementById(searchInputId);
                if (!searchInput) return;

                searchInput.addEventListener('input', function() {
                    const searchTerm = this.value.toLowerCase();
                    map.eachLayer(layer => {
                        if (layer instanceof L.Marker) {
                            const content = layer.getPopup()?.getContent()?.toLowerCase() || '';
                            layer.setOpacity(content.includes(searchTerm) ? 1 : 0);
                        }
                    });
                });
            }

            // Global cleanup handler
            window.addEventListener('beforeunload', function() {
                ['map-event-popup', 'eventDetailsMap'].forEach(id => {
                    const container = document.getElementById(id);
                    if (container?._map) {
                        container._map.remove();
                        container._map = null;
                    }
                });
            });

            // Popup close handler
            document.querySelectorAll('.popup .close').forEach(closeBtn => {
                closeBtn.addEventListener('click', function() {
                    const popup = this.closest('.popup');
                    const mapContainer = popup.querySelector('.event-map');

                    if (mapContainer?._map) {
                        mapContainer._map.remove();
                        mapContainer._map = null;
                    }

                    closePopup(popup);
                });
            });

            let selectedCourt = null;

            document.getElementById('addEventButton').addEventListener('click', function() {
                requireLogin(function() {
                    selectedCourt = null;
                    document.getElementById('location-id').value = '';
                    document.getElementById('selected-court-display').style.display = 'none';

                    openPopup(document.getElementById("event-popup"));

                    // Initialize map after popup is fully rendered
                    setTimeout(() => {
                        const map = initMap('map-event-popup');
                        if (map) {
                            addCourtMarkers(map, <?php echo json_encode($courts); ?>, (court) => {
                                selectedCourt = {
                                    id: court.courtID,
                                    name: court.name,
                                    address: court.full_address
                                };
                                document.getElementById('location-id').value = court.courtID;
                                updateSelectedCourtDisplay();
                            });

                            // Setup search
                            setupMapSearch(map, 'searchInput');
                            // Force resize
                            setTimeout(() => map.invalidateSize(true), 150);
                        }
                    }, 100);
                });
            });

            function handleMapResizes() {
                // Define map configurations
                const maps = [{
                        id: 'map-event-popup',
                        height: 400
                    }, // Larger map (event creation)
                    {
                        id: 'eventDetailsMap',
                        height: 250
                    } // Smaller map (event details)
                ];

                // Apply to each map
                maps.forEach(mapConfig => {
                    const container = document.getElementById(mapConfig.id);

                    // Only proceed if the map exists
                    if (container?._map) {
                        // Set explicit height (avoids CSS conflicts)
                        container.style.height = `${mapConfig.height}px`;

                        // Fix rendering after a small delay
                        setTimeout(() => {
                            container._map.invalidateSize(true); // Critical Leaflet fix
                        }, 100); // Short delay ensures DOM updates
                    }
                });
            }

            // Cleanup when popup closes
            document.querySelector('#event-popup .close').addEventListener('click', function() {
                const mapContainer = document.getElementById('map-event-popup');
                if (mapContainer._map) {
                    mapContainer._map.remove();
                    mapContainer._map = null;
                }
                closePopup(document.getElementById("event-popup"));
            });

            function initEventDetailsMap(lat, lng, eventName) {
                const mapContainer = document.getElementById('eventDetailsMap');

                // Set fixed size
                mapContainer.style.height = '250px';
                mapContainer.style.width = '100%';

                // Initialize map
                const map = L.map(mapContainer, {
                    center: [lat, lng],
                    zoom: 17,
                    dragging: false,
                    scrollWheelZoom: false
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

            function handleSearch() {
                const searchTerm = document.getElementById('searchInput').value.toLowerCase();
                if (!window.createEventMap) return;

                createEventMap.eachLayer(layer => {
                    if (layer instanceof L.Marker) {
                        try {
                            const popupContent = layer.getPopup()?.getContent()?.toLowerCase() || '';
                            const matchesSearchTerm = popupContent.includes(searchTerm);
                            layer.setOpacity(matchesSearchTerm ? 1 : 0.3);
                        } catch (e) {
                            console.warn("Error processing marker:", e);
                            layer.setOpacity(0.3);
                        }
                    }
                });
            }

            function setupSearch() {
                const searchInput = document.getElementById('searchInput');
                if (!searchInput) return;

                searchInput.addEventListener('keyup', function(event) {
                    if (event.key === 'Enter' || event.key !== 'Enter') {
                        handleSearch();
                    }
                });
            }

            // Initialize search functionality
            setupSearch();


            function updateSelectedCourtDisplay() {
                if (selectedCourt) {
                    const locationIdElement = document.getElementById('location-id');
                    const courtNameElement = document.getElementById('selected-court-name');
                    const courtAddressElement = document.getElementById('selected-court-address');
                    const selectedCourtDisplay = document.getElementById('selected-court-display');

                    // Ensure the elements exist before accessing their properties
                    if (locationIdElement && courtNameElement && courtAddressElement && selectedCourtDisplay) {
                        locationIdElement.value = selectedCourt.id;
                        courtNameElement.textContent = selectedCourt.name;
                        courtAddressElement.textContent = selectedCourt.address;
                        selectedCourtDisplay.style.display = 'block';
                    } else {
                        // Log missing elements
                        if (!locationIdElement) console.error("Missing element: location-id");
                        if (!courtNameElement) console.error("Missing element: selected-court-name");
                        if (!courtAddressElement) console.error("Missing element: selected-court-address");
                        if (!selectedCourtDisplay) console.error("Missing element: selected-court-display");
                    }
                }
            }


            document.getElementById('event-form').addEventListener('submit', function(e) {
                e.preventDefault();

                const locationField = document.getElementById('location-id');
                if (!locationField.value) {
                    alert('Please select a court from the map');
                    document.querySelector('.map-column').scrollIntoView({
                        behavior: 'smooth',
                        block: 'center'
                    });
                    document.getElementById('map-event-popup').style.boxShadow = '0 0 0 2px red';
                    setTimeout(() => {
                        document.getElementById('map-event-popup').style.boxShadow = 'none';
                    }, 2000);
                    return;
                }

                const formData = new FormData(this);

                fetch('addEvent.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            alert('Event created successfully!');
                            closePopup(document.getElementById("event-popup"));
                            location.reload(); // Refresh the page
                        } else {
                            alert('Error: ' + data.message);
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('An error occurred while creating the event.');
                    });
            });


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

                // Main details section
                document.getElementById("eventDetailsDateTime").textContent =
                    formatEventDateTime(eventData.eventDate, eventData.eventTime);
                document.getElementById("eventDetailsLocation").textContent =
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
                    document.getElementById("eventDetailsLocation").textContent += " (Exact location not available)";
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
                fetchEventAttendees(eventData.eventID);
                openPopup(eventDetailsPopup);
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
                    dragging: false,
                    scrollWheelZoom: false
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

            function formatEventDateTime(dateStr, timeStr) {
                const date = new Date(`${dateStr}T${timeStr}`);
                return date.toLocaleString('en-US', {
                    weekday: 'long',
                    month: 'long',
                    day: 'numeric',
                    year: 'numeric',
                    hour: '2-digit',
                    minute: '2-digit'
                });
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

                        // Preserve existing RSVP button functionality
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


            async function loadUpcomingEvents() {
                const userID = Number(<?php echo isset($userID) ? json_encode($userID) : 'null'; ?>);
                if (!userID || isNaN(userID)) return;

                const container = document.querySelector('.upcoming-events-list');
                if (!container) return;

                try {
                    // Show loading state
                    container.innerHTML = '<div class="loading-events">Loading your events...</div>';

                    const response = await fetch(`getUpcomingEvents.php?userID=${userID}`);

                    // Handle HTTP errors
                    if (!response.ok) {
                        const error = await response.text().catch(() => null);
                        throw new Error(error || 'Network response was not ok');
                    }

                    const data = await response.json();

                    // Handle application errors
                    if (!data?.success) {
                        throw new Error(data?.message || 'Failed to load events');
                    }

                    // Clear existing events
                    container.innerHTML = '';

                    // Populate events or show empty state
                    if (data.events?.length > 0) {
                        data.events.forEach(event => {
                            const eventDate = new Date(`${event.eventDate}T${event.eventTime}`);
                            const eventCard = document.createElement('div');
                            eventCard.className = 'upcoming-event-card';
                            eventCard.dataset.eventId = event.eventID;

                            // Calculate the registration percentage or available spots
                            const registrationText = `${event.currentRegistrations} / ${event.maxParticipants} registered`;

                            eventCard.innerHTML = `
                    <div class="event-header">
                        <h3>${event.eventName}</h3>
                        <span class="event-type-badge ${event.eventType.toLowerCase()}">
                            ${event.eventType}
                        </span>
                    </div>
                    <div class="event-details">
                        <p><i class="far fa-calendar-alt"></i> ${eventDate.toLocaleString()}</p>
                        <p><i class="fas fa-map-marker-alt"></i> ${event.courtName}</p>
                        <p><i class="fas fa-location-arrow"></i> ${event.fullAddress}</p>
                        <p><i class="fas fa-users"></i> ${registrationText}</p>
                    </div>
                `;

                            eventCard.addEventListener('click', () => fetchEventDetails(event.eventID));
                            container.appendChild(eventCard);
                        });
                    } else {
                        container.innerHTML = `
                <div class="no-events">
                    <i class="far fa-calendar-times"></i>
                    <p>No upcoming events scheduled</p>
                </div>
            `;
                    }
                } catch (error) {
                    console.error('Full error details:', error);
                    container.innerHTML = `
            <div class="error-state">
                <i class="fas fa-exclamation-triangle"></i>
                <p>Failed to load events</p>
                <p class="error-detail">${error.message}</p>
                <button class="retry-btn" onclick="loadUpcomingEvents()">
                    <i class="fas fa-sync-alt"></i> Try Again
                </button>
            </div>
        `;
                }
            }



            function deleteEvent(eventID) {
                fetch('deleteEvent.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: `eventID=${eventID}`
                    })
                    .then(response => {
                        if (!response.ok) {
                            return response.text().then(text => {
                                throw new Error(text || 'Network response was not ok');
                            });
                        }
                        return response.json();
                    })
                    .then(data => {
                        if (data.success) {
                            alert('Event deleted successfully');
                            closePopup(eventDetailsPopup);
                            location.reload();
                        } else {
                            alert('Error: ' + data.message);
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Failed to delete event: ' + error.message);
                    });
            }

            // ========== CALENDAR INITIALIZATION ==========
            const calendarEvents = <?php echo $userID ? json_encode($calendarEvents) : '[]'; ?>;
            const formattedEvents = calendarEvents.map((event) => ({
                title: event.eventName,
                start: event.eventDate + "T" + event.eventTime,
                extendedProps: {
                    description: event.courtName + " - " + event.fullAddress,
                    eventType: event.eventType,
                    isPublic: event.isPublic,
                },
                className: "fc-event-" + event.eventType.toLowerCase(),
                backgroundColor: event.isPublic ? '#1E90FF' : '#FFD700',
            }));

            const calendarEl = document.getElementById("calendar-events");
            if (calendarEl) {
                const calendar = new FullCalendar.Calendar(calendarEl, {
                    initialView: "dayGridMonth",
                    headerToolbar: {
                        left: "prev,next today",
                        center: "title",
                        right: "dayGridMonth,timeGridWeek",
                    },
                    events: formattedEvents,

                    views: {
                        timeGridWeek: {
                            allDaySlot: false,
                        },
                    },

                    eventClick: (info) => {
                        // Open the event details popup
                        const eventID = info.event.id; // Assuming eventID is passed to FullCalendar
                        openEventDetailsPopup(eventID);
                    },

                    eventMouseEnter: (info) => {
                        const tooltip = document.createElement("div");
                        tooltip.className = "event-tooltip";
                        tooltip.innerHTML = `<strong>${info.event.title}</strong><br>${info.event.extendedProps.description}`;
                        document.body.appendChild(tooltip);

                        const rect = info.el.getBoundingClientRect();
                        tooltip.style.position = "absolute";
                        tooltip.style.top = `${rect.top + window.scrollY - tooltip.offsetHeight - 10}px`;
                        tooltip.style.left = `${rect.left + window.scrollX}px`;

                        info.el.addEventListener("mouseleave", () => tooltip.remove());
                    },
                });
                calendar.render();
            }

            // ========== LOAD MORE EVENTS ==========
            const loadMoreContainer = document.getElementById("load-more-container");
            let currentPage = 1;
            const eventType = new URLSearchParams(window.location.search).get("event-type") || '';

            function loadMoreEvents() {
                currentPage++;
                const url = `loadMoreEvents.php?page=${currentPage}&event-type=${eventType}`;

                const loadingIndicator = document.createElement('div');
                loadingIndicator.className = 'loading-indicator';
                loadingIndicator.textContent = 'Loading...';
                loadMoreContainer.innerHTML = '';
                loadMoreContainer.appendChild(loadingIndicator);

                fetch(url)
                    .then(response => response.text())
                    .then(data => {
                        if (data.trim() === '') {
                            loadMoreContainer.innerHTML = '<p class="no-more-events">No more events to load</p>';
                            return;
                        }

                        const tempDiv = document.createElement('div');
                        tempDiv.innerHTML = data;

                        const eventsContainer = document.getElementById('events-container');
                        const newEvents = tempDiv.querySelectorAll('.event-card-page');
                        newEvents.forEach(event => {
                            eventsContainer.appendChild(event);
                        });

                        const responseLoadMoreBtn = tempDiv.querySelector('#load-more-button');
                        if (responseLoadMoreBtn) {
                            loadMoreContainer.innerHTML = '';
                            const loadMoreBtn = document.createElement('button');
                            loadMoreBtn.id = 'load-more-button';
                            loadMoreBtn.textContent = 'Load More';
                            loadMoreBtn.addEventListener('click', loadMoreEvents);
                            loadMoreContainer.appendChild(loadMoreBtn);
                        } else {
                            loadMoreContainer.innerHTML = '<p class="no-more-events">No more events to load</p>';
                        }
                    })
                    .catch(error => {
                        console.error('Error loading more events:', error);
                        loadMoreContainer.innerHTML = '<p class="load-error">Error loading events. Please try again.</p>';
                    });
            }

            if (document.querySelectorAll('.event-card-page').length >= 10) {
                const loadMoreBtn = document.createElement('button');
                loadMoreBtn.id = 'load-more-button';
                loadMoreBtn.textContent = 'Load More';
                loadMoreBtn.addEventListener('click', loadMoreEvents);
                loadMoreContainer.appendChild(loadMoreBtn);
            }

            // ========== EVENT POPUP AND LOCATION SEARCH ==========
            const eventPopup = document.getElementById("event-popup");
            const openPopupButton = document.getElementById("add-event-button");

            if (eventPopup && openPopupButton) {
                openPopupButton.addEventListener("click", () => {
                    const userID = <?php echo $userID ? $userID : 'null'; ?>;
                    if (!userID) {
                        requireLogin(() => {
                            eventPopup.style.display = "block";
                        });
                    } else {
                        eventPopup.style.display = "block";
                    }
                });
            }

            // ========== MAP INITIALIZATION AND MARKERS ==========
            const map = L.map("map-event-popup").setView([39.1658, -86.5260], 13);

            L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
            }).addTo(map);

            const customIcon = L.icon({
                iconUrl: "Images/Icons/basketballPingIcon.svg",
                iconSize: [32, 32],
                iconAnchor: [16, 32],
                popupAnchor: [0, -32],
            });

            const courts = <?php echo json_encode($courts); ?>;
            let markers = [];

            function addMarker(lat, lon, court) {
                const marker = L.marker([lat, lon], {
                        icon: customIcon
                    })
                    .addTo(map)
                    .bindPopup(
                        `<b>${court.name}</b><br>${court.full_address}<br>
             <a href="courtDetails.php?courtID=${court.courtID}">View Details</a>`);

                markers.push({
                    marker,
                    court
                });
            }

            function updateMarkers(searchText) {
                markers.forEach(({
                    marker
                }) => map.removeLayer(marker));

                const filteredCourts = courts.filter(
                    (court) =>
                    court.name.toLowerCase().includes(searchText.toLowerCase()) ||
                    court.full_address.toLowerCase().includes(searchText.toLowerCase())
                );

                filteredCourts.forEach((court) => addMarker(court.latitude, court.longitude, court));
            }

            courts.forEach((court) => {
                if (court.latitude && court.longitude) {
                    addMarker(court.latitude, court.longitude, court);
                }
            });

            // ========== HAMBURGER MENU FUNCTIONALITY ==========
            if (hamburger && navLinks && overlay && header) {
                function openNav() {
                    navLinks.classList.add("active");
                    overlay.style.display = "block";
                    body.classList.add("nav-open");
                }

                function closeNav() {
                    navLinks.classList.remove("active");
                    overlay.style.display = "none";
                    body.classList.remove("nav-open");
                }

                hamburger.addEventListener("click", (event) => {
                    event.stopPropagation();
                    navLinks.classList.contains("active") ? closeNav() : openNav();
                });

                overlay.addEventListener("click", closeNav);
                document.addEventListener("click", (event) => {
                    if (!navLinks.contains(event.target) && !hamburger.contains(event.target)) closeNav();
                });
            }
        });
    </script>
</body>

</html>