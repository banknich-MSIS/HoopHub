<?php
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

// Fetch events for the calendar (only if a user is logged in)
if ($userID) {
    // For logged-in users: show events they're registered for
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
            e.eventType,
            e.isPublic
        FROM EventRegistration er
        JOIN Event e ON er.eventID = e.eventID
        JOIN Court c ON e.courtID = c.courtID
        JOIN Address a ON c.addressID = a.addressID
        WHERE er.userID = $userID 
        AND e.status = 'Upcoming'";
} else {
    // For non-logged-in users: show only public events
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
            e.eventType,
            e.isPublic
        FROM Event e
        JOIN Court c ON e.courtID = c.courtID
        JOIN Address a ON c.addressID = a.addressID
        WHERE e.isPublic = 1
        AND e.status = 'Upcoming'";
}

// Add common ordering
$calendarEventsQuery .= " ORDER BY e.eventDate ASC";

$calendarEventsResult = mysqli_query($con, $calendarEventsQuery);
if (!$calendarEventsResult) {
    die("Query failed: " . mysqli_error($con));
}
$calendarEvents = mysqli_fetch_all($calendarEventsResult, MYSQLI_ASSOC);

// Fetch upcoming events for the logged-in user (within the next 3 weeks)
if ($userID) {
    $upcomingEventsQuery = "
    SELECT 
        e.eventID, 
        e.eventName, 
        e.eventDate, 
        e.eventTime, 
        CONCAT(a.street, ', ', a.city, ', ', a.state, ' ', a.zip) AS fullAddress,
        e.createdByUserID, 
        e.eventType, 
        e.isPublic, 
        c.name AS courtName,
        (SELECT COUNT(*) FROM EventRegistration WHERE eventID = e.eventID) AS registeredCount,
        e.maxParticipants,
        e.eventDescription,
        e.status
    FROM EventRegistration er
    JOIN Event e ON er.eventID = e.eventID
    JOIN Court c ON e.courtID = c.courtID
    JOIN Address a ON c.addressID = a.addressID
    WHERE er.userID = $userID
        AND e.eventDate >= CURDATE()
        AND e.status = 'Upcoming'
    ORDER BY e.eventDate ASC, e.eventTime ASC
    LIMIT 10";

    $upcomingEventsResult = mysqli_query($con, $upcomingEventsQuery);
    $upcomingEvents = mysqli_fetch_all($upcomingEventsResult, MYSQLI_ASSOC);
} else {
    $upcomingEvents = [];
}

// Fetch courts from the database
$courtsQuery = "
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
$courtsResult = mysqli_query($con, $courtsQuery);

if (!$courtsResult) {
    die("Error with SQL query: " . mysqli_error($con));
}

$courts = mysqli_fetch_all($courtsResult, MYSQLI_ASSOC);

// Add needs_geocoding flag
foreach ($courts as &$court) {
    $court['needs_geocoding'] = empty($court['latitude']) || empty($court['longitude']);
}
unset($court); // Break the reference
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

        /* Left Column Styles */
        .form-column {
            width: 100%;
        }

        .map-column {
            margin: auto 0;
        }

        .form-stack {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .form-row {
            display: flex;
            gap: 15px;
        }

        .form-row .form-group {
            flex: 1;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .form-control {
            padding: 10px 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
            transition: border-color 0.3s;
            width: 100%;
            box-sizing: border-box;
        }

        .form-control:focus {
            border-color: #8A4F7D;
            outline: none;
            box-shadow: 0 0 0 2px rgba(138, 79, 125, 0.2);
        }

        label {
            font-weight: 500;
            color: #333;
            font-size: 14px;
        }

        select.form-control {
            appearance: none;
            background-color: var(--background-color);
            background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6 9 12 15 18 9'%3e%3c/polyline%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right 10px center;
            background-size: 16px;
            border: 1px solid var(--accent-color);
            padding-right: 30px;
        }


        textarea.form-control {
            min-height: 100px;
            resize: vertical;
        }

        /* Remove the switch-container styles since we're replacing it with dropdown */
    </style>

</head>

<body>
    <div class="overlay" id="overlay"></div>
    <header>
        <nav>
            <!-- Mobile-Specific Elements -->
            <div class="mobile-nav">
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
                            <div class="form-group">
                                <label for="event-name">Event Name*</label>
                                <input type="text" id="event-name" name="event-name" class="form-control" required>
                            </div>

                            <!-- Date and Time Row -->
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="event-date">Date*</label>
                                    <input type="date" id="event-date" name="event-date" class="form-control" required>
                                </div>
                                <div class="form-group">
                                    <label for="event-time">Time*</label>
                                    <input type="time" id="event-time" name="event-time" class="form-control" required>
                                </div>
                            </div>

                            <!-- Event Type -->
                            <div class="form-group">
                                <label for="event-type">Event Type*</label>
                                <select id="event-type" name="event-type" class="form-control" required>
                                    <option value="Game">Game</option>
                                    <option value="Practice">Practice</option>
                                    <option value="Tournament">Tournament</option>
                                </select>
                            </div>

                            <!-- Max Participants -->
                            <div class="form-group">
                                <label for="max-participants">Max Participants</label>
                                <input type="number" id="max-participants" name="max-participants" class="form-control" min="1">
                            </div>

                            <!-- Event Visibility -->
                            <div class="form-group">
                                <label for="event-visibility">Event Visibility*</label>
                                <select id="event-visibility" name="event-visibility" class="form-control" required>
                                    <option value="1">Public (Visible to everyone)</option>
                                    <option value="0">Private (Only invited users)</option>
                                </select>
                            </div>

                            <!-- Event Description -->
                            <div class="form-group">
                                <label for="event-description">Event Description</label>
                                <textarea id="event-description" name="event-description" class="form-control" rows="4"
                                    placeholder="Enter details about your event (format, rules, special instructions, etc.)"></textarea>
                            </div>
                        </div>
                        <input type="hidden" id="court-id" name="court-id" required>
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
        <!-- Filter Button for Mobile -->
        <button class="mobile-filter-toggle" id="filterToggleButton">Filter Events</button>

        <!-- Filter Form Container -->
        <section class="event-filter-bar" id="filterFormSection">
            <form id="event-filter-form">
                <label for="event-type">Filter by Event Type:</label>
                <select id="event-type" name="event-type">
                    <option value="" <?= empty($_GET['event-type']) ? 'selected' : '' ?>>All</option>
                    <option value="Game" <?= ($_GET['event-type'] ?? '') === 'Game' ? 'selected' : '' ?>>Game</option>
                    <option value="Practice" <?= ($_GET['event-type'] ?? '') === 'Practice' ? 'selected' : '' ?>>Practice</option>
                    <option value="Tournament" <?= ($_GET['event-type'] ?? '') === 'Tournament' ? 'selected' : '' ?>>Tournament</option>
                </select>

                <input type="text" id="court-search" name="court-search" placeholder="Enter Zip Code..." />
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
                <div class="public-events-title-mobile">Public Events Near You</div>
                <section class="events-display" id="events-container">
                    <h1 class="event-section-header">Public Events Near You</h1>
                    <?php
                    // Get the current page number from the query string
                    $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
                    $limit = 10;
                    $offset = ($page - 1) * $limit;
                    $eventType = isset($_GET['event-type']) ? mysqli_real_escape_string($con, $_GET['event-type']) : '';

                    $eventsQuery = "
                        SELECT 
                            e.eventID, 
                            e.eventName, 
                            e.eventDate, 
                            e.eventTime, 
                            e.eventType, 
                            e.eventDescription, 
                            e.status,
                            c.name AS courtName,
                            CONCAT(a.street, ', ', a.city, ', ', a.state, ' ', a.zip) AS fullAddress,
                            c.latitude, 
                            c.longitude,
                            (SELECT COUNT(*) FROM EventRegistration WHERE eventID = e.eventID) AS registeredCount,
                            e.maxParticipants
                        FROM 
                            Event e
                        JOIN 
                            Court c ON e.courtID = c.courtID
                        JOIN 
                            Address a ON c.addressID = a.addressID
                        WHERE 
                            e.eventDate >= CURDATE()
                            AND e.isPublic = 1
                            AND e.status = 'Upcoming'
                            " . (!empty($eventType) ? " AND e.eventType = '$eventType'" : "") . "
                            " . ($userID ? " AND e.eventID NOT IN (SELECT eventID FROM EventRegistration WHERE userID = $userID)" : "") . "
                        ORDER BY 
                            e.eventDate ASC, 
                            e.eventTime ASC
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
                        <div class="event-card-page" data-lat="<?php echo $event['latitude']; ?>" data-lng="<?php echo $event['longitude']; ?>">
                            <div class="event-header">
                                <h2><?php echo htmlspecialchars($event['eventName']); ?></h2>
                                <p class="event-type"><?php echo htmlspecialchars($event['eventType']); ?></p>
                            </div>
                            <div class="event-details-page">
                                <p><strong>Date:</strong> <?php echo htmlspecialchars(date("F jS, Y", strtotime($event['eventDate']))); ?></p>
                                <p><strong>Time:</strong> <?php echo date("g:i A", strtotime($event['eventTime'])); ?></p>
                                <p><strong>Court:</strong> <?php echo htmlspecialchars($event['courtName']); ?></p>
                                <p><strong>Description:</strong> <?php echo htmlspecialchars($event['eventDescription']); ?></p>
                                <button class="details-button" data-event-id="<?php echo $event['eventID']; ?>">
                                    See Details
                                </button>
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
            const eventDetailsPopup = document.getElementById("eventDetailsPopup");
            const rsvpButton = document.getElementById("eventDetailsRsvpButton");
            const deleteButton = document.getElementById("eventDetailsDeleteButton");
            const createEvent = document.getElementById("event-popup");
            const hamburger = document.querySelector(".hamburger");
            const navLinks = document.getElementByID(".nav-links");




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



            loadUpcomingEvents();

            let calendar; // Declare calendar variable globally
            let openPopups = [];
            // ========== FILTER TOGGLE FOR MOBILE ==========
            const filterToggleButton = document.getElementById("filterToggleButton");
            const filterFormSection = document.getElementById("filterFormSection");

            if (filterToggleButton && filterFormSection) {
            filterToggleButton.addEventListener("click", function () {
                filterFormSection.classList.toggle("active");
            });
            }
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

            function initMap(containerId, center = [39.1658, -86.5264], zoom = 13, draggable = true) {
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
                        dragging: draggable, // Use the draggable flag here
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

            // Initialize event creation map
            function initEventCreationMap() {
                const container = document.getElementById('map-event-popup');

                // Clear any existing map instance
                if (container._map) {
                    container._map.remove();
                }

                // Initialize the map with draggable enabled
                const map = L.map(container, {
                    center: [39.1658, -86.5264],
                    zoom: 13,
                    dragging: true, // Ensure dragging is enabled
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
                container._map = map;

                // Add court markers
                addCourtMarkers(map, <?php echo json_encode($courts); ?>, (court) => {
                    selectedCourt = {
                        id: court.courtID,
                        name: court.name,
                        address: court.full_address
                    };
                    document.getElementById('court-id').value = court.courtID;
                    updateSelectedCourtDisplay();
                });

                // Setup map search
                setupMapSearch(map, 'searchInput');

                // Force resize after a small delay
                setTimeout(() => {
                    map.invalidateSize(true);
                }, 100);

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

            function addCourtMarkers(map, courts, clickHandler = null) {
                const bounds = L.latLngBounds([]);
                let hasValidMarkers = false;

                courts.forEach(court => {
                    const lat = parseFloat(court.latitude);
                    const lon = parseFloat(court.longitude);

                    // Validate coordinates
                    if (lat === null || lon === null || isNaN(lat) || isNaN(lon)) {
                        console.error(`Invalid coordinates for court: ${court.name}`);
                        return;
                    }

                    var marker = L.marker([lat, lon], {
                            icon: customIcon
                        })
                        .addTo(map)
                        .bindPopup(
                            `<b>${court.name}</b><br>${court.full_address}<br>
                <a href="courtDetails.php?courtID=${court.courtID}">View Details</a>`, {
                                className: "custom-popup"
                            }
                        );

                    if (clickHandler) {
                        marker.on('click', () => clickHandler(court));
                    }

                    bounds.extend([lat, lon]);
                    hasValidMarkers = true;
                });

                if (hasValidMarkers && typeof bounds.getSouthWest === 'function') {
                    map.fitBounds(bounds, {
                        padding: [50, 50]
                    });
                }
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
                    document.getElementById('court-id').value = '';
                    document.getElementById('selected-court-display').style.display = 'none';

                    openPopup(document.getElementById("event-popup"));

                    // Initialize map after popup is fully rendered
                    setTimeout(() => {
                        const mapContainer = document.getElementById('map-event-popup');
                        if (!mapContainer._map) {
                            initEventCreationMap();
                        } else {
                            // If map already exists, just invalidate size
                            mapContainer._map.invalidateSize(true);
                        }
                    }, 100);
                });
            });

            // Cleanup when popup closes
            document.querySelector('#event-popup .close').addEventListener('click', function() {
                const mapContainer = document.getElementById('map-event-popup');
                // Don't remove the map, just invalidate size when reopened
                if (mapContainer._map) {
                    mapContainer._map.invalidateSize(true);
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

            function updateSelectedCourtDisplay() {
                if (selectedCourt) {
                    const courtIdElement = document.getElementById('court-id');
                    const courtNameElement = document.getElementById('selected-court-name');
                    const courtAddressElement = document.getElementById('selected-court-address');
                    const selectedCourtDisplay = document.getElementById('selected-court-display');

                    // Ensure the elements exist before accessing their properties
                    if (courtIdElement && courtNameElement && courtAddressElement && selectedCourtDisplay) {
                        courtIdElement.value = selectedCourt.id;
                        courtNameElement.textContent = selectedCourt.name;
                        courtAddressElement.textContent = selectedCourt.address;
                        selectedCourtDisplay.style.display = 'block';
                    } else {
                        // Log missing elements
                        if (!courtIdElement) console.error("Missing element: court-id");
                        if (!courtNameElement) console.error("Missing element: selected-court-name");
                        if (!courtAddressElement) console.error("Missing element: selected-court-address");
                        if (!selectedCourtDisplay) console.error("Missing element: selected-court-display");
                    }
                }
            }


            document.getElementById('event-form').addEventListener('submit', function(e) {
                e.preventDefault();

                const courtField = document.getElementById('court-id');
                if (!courtField.value) {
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
                    document.getElementById("eventDetailsAddress").textContent += " (Exact address not available)";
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
                            throw new Error(data?.message || "Invalid event data");
                        }

                        // Open popup with the event data
                        openEventDetailsPopup(data.event);

                        // Setup RSVP button functionality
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

                    // 2. Remove the event card from the right column
                    const eventCard = document.querySelector(`.event-card-page[data-event-id="${eventID}"]`);
                    if (eventCard) {
                        eventCard.remove();
                    }

                    // 3. Update UI in the popup
                    rsvpButton.textContent = isCanceling ? "RSVP for this Event" : "Cancel Registration";
                    rsvpButton.classList.toggle("cancel-rsvp", !isCanceling);

                    // 4. Update attendees list
                    await fetchEventAttendees(eventID);

                    // 5. Refresh all components
                    await refreshAllComponents();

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

            async function refreshAllComponents() {
                try {
                    // Refresh upcoming events
                    await loadUpcomingEvents();

                    // Refresh calendar
                    if (calendar) {
                        // Fetch updated events data
                        const response = await fetch('getCalendarEvents.php');
                        const data = await response.json();

                        // Remove all existing events
                        calendar.getEvents().forEach(event => event.remove());

                        // Add new events
                        if (data.success && data.events) {
                            data.events.forEach(event => {
                                calendar.addEvent({
                                    id: event.eventID,
                                    title: event.eventName,
                                    start: event.eventDate + "T" + event.eventTime,
                                    extendedProps: {
                                        description: event.courtName + " - " + event.fullAddress,
                                        eventType: event.eventType,
                                        isPublic: event.isPublic,
                                    },
                                    className: "fc-event-" + event.eventType.toLowerCase(),
                                    backgroundColor: getEventColor(event.eventType),
                                    borderColor: getEventColor(event.eventType),
                                    textColor: '#ffffff'
                                });
                            });
                        }
                    }

                    // Refresh right column events
                    await refreshRightColumnEvents();

                } catch (error) {
                    console.error("Error refreshing components:", error);
                }
            }

            // Helper function for event colors
            function getEventColor(eventType) {
                const typeColors = {
                    'Game': '#8A4F7D',
                    'Practice': '#5B9279',
                    'Tournament': '#D45D27'
                };
                return typeColors[eventType] || '#551144';
            }

            // Function to refresh right column events
            async function refreshRightColumnEvents() {
                try {
                    const userID = <?php echo $userID ?: 'null'; ?>;
                    const eventType = new URLSearchParams(window.location.search).get("event-type") || '';
                    const response = await fetch(`getPublicEvents.php?event-type=${eventType}&userID=${userID}`);
                    const data = await response.json();

                    if (data.success && data.events) {
                        const eventsContainer = document.getElementById('events-container');
                        // Clear existing events (except the header)
                        const header = eventsContainer.querySelector('h1');
                        eventsContainer.innerHTML = '';
                        if (header) eventsContainer.appendChild(header);

                        // Add new events
                        data.events.forEach(event => {
                            const eventCard = document.createElement('div');
                            eventCard.className = 'event-card-page';
                            eventCard.dataset.lat = event.latitude;
                            eventCard.dataset.lng = event.longitude;
                            eventCard.dataset.eventId = event.eventID;

                            eventCard.innerHTML = `
                    <div class="event-header">
                        <h2>${escapeHtml(event.eventName)}</h2>
                        <p class="event-type">${escapeHtml(event.eventType)}</p>
                    </div>
                    <div class="event-details-page">
                        <p><strong>Date:</strong> ${formatDate(event.eventDate)}</p>
                        <p><strong>Time:</strong> ${formatTime(event.eventTime)}</p>
                        <p><strong>Court:</strong> ${escapeHtml(event.courtName)}</p>
                        <p><strong>Description:</strong> ${escapeHtml(event.eventDescription)}</p>
                        <button class="details-button" data-event-id="${event.eventID}">
                            See Details
                        </button>
                    </div>
                `;

                            eventsContainer.appendChild(eventCard);
                        });
                    }
                } catch (error) {
                    console.error("Error refreshing right column:", error);
                }
            }


            // Helper functions for formatting and escaping
            function escapeHtml(unsafe) {
                return unsafe ? unsafe.toString()
                    .replace(/&/g, "&amp;")
                    .replace(/</g, "&lt;")
                    .replace(/>/g, "&gt;")
                    .replace(/"/g, "&quot;")
                    .replace(/'/g, "&#039;") : '';
            }

            function formatDate(dateStr) {
                const date = new Date(dateStr);
                return date.toLocaleDateString('en-US', {
                    month: 'long',
                    day: 'numeric',
                    year: 'numeric'
                });
            }

            function formatTime(timeStr) {
                const time = new Date(`2000-01-01T${timeStr}`);
                return time.toLocaleTimeString('en-US', {
                    hour: 'numeric',
                    minute: '2-digit'
                });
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

                            // Ensure currentRegistrations and maxParticipants are numbers and default to 0 if undefined
                            const currentRegistrations = event.registeredCount || 0; // use registeredCount here
                            const maxParticipants = event.maxParticipants || 0;

                            const registrationText = `${currentRegistrations} / ${maxParticipants} registered`;

                            const eventCard = document.createElement('div');
                            eventCard.className = 'upcoming-event-card';
                            eventCard.dataset.eventId = event.eventID;

                            // Format the event date and time for a better display
                            const formattedDate = eventDate.toLocaleString('en-US', {
                                weekday: 'long', // e.g., "Monday"
                                year: 'numeric',
                                month: 'short', // e.g., "Apr"
                                day: 'numeric',
                                hour: '2-digit',
                                minute: '2-digit',
                                hour12: true
                            });

                            eventCard.innerHTML = `
                    <div class="event-header">
                        <h3>${event.eventName}</h3>
                        <span class="event-type-badge ${event.eventType.toLowerCase()}">
                            ${event.eventType}
                        </span>
                    </div>
                    <div class="event-details">
                        <p><i class="far fa-calendar-alt"></i> ${formattedDate}</p>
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
            const formattedEvents = calendarEvents.map((event) => {
                // Define colors for each event type
                const typeColors = {
                    'Game': '#8A4F7D', // Muted Purple
                    'Practice': '#5B9279', // Sage Green
                    'Tournament': '#D45D27' // Vibrant Orange
                };

                return {
                    id: event.eventID,
                    title: event.eventName,
                    start: event.eventDate + "T" + event.eventTime,
                    extendedProps: {
                        description: event.courtName + " - " + event.fullAddress,
                        eventType: event.eventType,
                        isPublic: event.isPublic,
                    },
                    className: "fc-event-" + event.eventType.toLowerCase(),
                    backgroundColor: typeColors[event.eventType] || '#551144', // Fallback to primary color
                    borderColor: typeColors[event.eventType] || '#551144', // Same as background
                    textColor: '#ffffff' // White text for better contrast
                };
            });

            const calendarEl = document.getElementById("calendar-events");
            if (calendarEl) {
                calendar = new FullCalendar.Calendar(calendarEl, {
                    initialView: "dayGridMonth",
                    headerToolbar: {
                        left: "prev,next today",
                        center: "title",
                        right: "dayGridMonth,timeGridWeek",
                    },
                    events: formattedEvents,
                    eventDisplay: 'block',

                    // Simplified event display configuration
                    eventContent: function(arg) {
                        return {
                            html: `<div class="fc-event-title">${arg.event.title}</div>`
                        };
                    },

                    views: {
                        timeGridWeek: {
                            allDaySlot: false,
                            eventContent: function(arg) {
                                return {
                                    html: `<div class="fc-event-title">${arg.event.title}</div>`
                                };
                            }
                        }
                    },

                    eventClick: (info) => {
                        const eventID = info.event.id;
                        fetchEventDetails(eventID);
                        info.jsEvent.preventDefault();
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

            // ========== MAP INITIALIZATION AND MARKERS ==========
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

            courts.forEach((court) => {
                if (court.latitude && court.longitude) {
                    addMarker(court.latitude, court.longitude, court);
                }
            });

            // ========== HAMBURGER MENU FUNCTIONALITY ==========
            const hamburger = document.querySelector(".hamburger");
            const navLinks = document.getElementById("nav-links");
            const overlay = document.getElementById("overlay");
            const body = document.body;
            const header = document.querySelector("header");

            function setOverlayTop() {
                const overlay = document.getElementById("overlay");
                const header = document.querySelector("header");
                if (overlay && header) {
                    overlay.style.top = `${header.offsetHeight}px`;
                }
            }

            window.addEventListener("resize", setOverlayTop);
            setOverlayTop();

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