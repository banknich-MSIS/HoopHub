<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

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
        /* Popup Base Styles */
        .popup {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 1000;
        }

        .popup-content {
            width: 800px;
            max-width: 90vw;
            height: 80vh;
            background: white;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .popup-header {
            padding: 20px;
            border-bottom: 1px solid #eee;
        }

        .popup-header h2 {
            margin: 0;
            font-size: 1.5rem;
            color: #333;
        }

        .popup-header p {
            margin: 5px 0 0;
            color: #666;
            font-size: 0.9rem;
        }

        .close {
            position: absolute;
            top: 15px;
            right: 20px;
            font-size: 1.5rem;
            cursor: pointer;
            color: #777;
        }

        /* Main Layout */
        .event-creation-layout {
            display: flex;
            flex: 1;
            overflow: hidden;
        }

        .form-column {
            width: 45%;
            padding: 20px;
            border-right: 1px solid #eee;
            overflow-y: auto;
        }

        .map-column {
            width: 55%;
            display: flex;
            flex-direction: column;
        }

        /* Form Styles */
        .form-stack {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .form-item {
            display: flex;
            flex-direction: column;
        }

        .form-item label {
            font-weight: 500;
            margin-bottom: 8px;
            color: #444;
            font-size: 0.95rem;
        }

        .form-item input,
        .form-item select {
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 0.95rem;
        }

        .form-item textarea {
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 6px;
            min-height: 80px;
            resize: vertical;
            font-family: inherit;
        }

        /* Switch Toggle */
        .switch-container {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .switch {
            position: relative;
            display: inline-block;
            width: 50px;
            height: 24px;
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

        /* Map Styles */
        .map-controls {
            display: flex;
            flex-direction: column;
            height: 100%;
        }

        .search-bar {
            display: flex;
            padding: 15px;
            border-bottom: 1px solid #eee;
        }

        .search-bar input {
            flex: 1;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 6px 0 0 6px;
            border-right: none;
        }

        .search-bar button {
            width: 40px;
            background: #3498db;
            color: white;
            border: none;
            border-radius: 0 6px 6px 0;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .event-map {
            flex: 1;
            min-height: 300px;
        }

        .map-footer {
            padding: 15px;
            text-align: center;
            border-top: 1px solid #eee;
        }

        .confirm-button {
            padding: 10px 20px;
            background: #3498db;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 500;
        }

        .confirm-button:disabled {
            background: #ccc;
            cursor: not-allowed;
        }

        /* Footer Button */
        .action-footer {
            padding: 15px;
            text-align: center;
            border-top: 1px solid #eee;
        }

        .create-button {
            padding: 12px 30px;
            background: #2ecc71;
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 1rem;
            font-weight: 500;
            cursor: pointer;
            transition: background-color 0.3s;
        }

        .create-button:hover {
            background: #27ae60;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .event-creation-layout {
                flex-direction: column;
            }

            .form-column,
            .map-column {
                width: 100%;
                height: auto;
            }

            .form-column {
                border-right: none;
                border-bottom: 1px solid #eee;
            }

            .event-map {
                height: 300px;
            }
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
                    <form id="event-form" action="addEvent.php" method="POST">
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
                        </div>
                        <input type="hidden" id="location-id" name="location-id" required>
                    </form>
                </div>

                <!-- Right Column - Map -->
                <div class="map-column">
                    <div class="map-controls">
                        <div class="search-bar">
                            <input type="text" id="searchInput" placeholder="Search courts...">
                            <button type="button" id="searchBtn">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="11" cy="11" r="8"></circle>
                                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                                </svg>
                            </button>
                        </div>
                        <div id="map-event-popup" class="event-map"></div>
                        <div class="map-footer">
                            <button id="confirm-court-btn" class="confirm-button" disabled>Select This Court</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Create Event Button -->
            <div class="action-footer">
                <button type="submit" form="event-form" class="create-button">Create Event</button>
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
                        <div id="eventDetailsMap" class="event-map"></div>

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
                        <?php if (!empty($upcomingEvents)): ?>
                            <div class="upcoming-events-list">
                                <?php foreach ($upcomingEvents as $event): ?>
                                    <div class="upcoming-event-card" data-event-id="<?php echo $event['eventID']; ?>">
                                        <h3><?php echo htmlspecialchars($event['eventName']); ?></h3>
                                        <p><strong>Date & Time:</strong> <?php echo htmlspecialchars(date("F j, Y g:i A", strtotime($event['eventDate'] . ' ' . $event['eventTime']))); ?></p>
                                        <p><strong>Location:</strong> <?php echo htmlspecialchars($event['fullAddress']); ?></p>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p>No upcoming events in the next three weeks.</p>
                        <?php endif; ?>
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
    a.zip, a.city, a.street
    FROM Event e
    JOIN Location l ON e.locationID = l.locationID
    JOIN Address a ON l.addressID = a.addressID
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
                        <div class="event-card-page" data-lat="<?php echo $event['latitude']; ?>" data-lng="<?php echo $event['longitude']; ?>">
                            <div class="event-header">
                                <h2><?php echo htmlspecialchars($event['eventName']); ?></h2>
                                <p class="event-type"><?php echo htmlspecialchars($event['eventType']); ?></p>
                            </div>
                            <div class="event-details-page">
                                <p><strong>Date:</strong> <?php echo htmlspecialchars(date("F jS, Y", strtotime($event['eventDate']))); ?></p>
                                <p><strong>Time:</strong> <?php echo date("g:i A", strtotime($event['eventTime'])); ?></p>
                                <p><strong>Location:</strong> <?php echo htmlspecialchars($event['street'] . ', ' . $event['city'] . ', ' . $event['state'] . ' ' . $event['zip']); ?></p>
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
            /* ///////////////////// ALL POPUP & FORM SUBMISSION LOGIC //////////////////// */

            // Constants for DOM elements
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
                if (!popupElement) return;

                // Hide the popup
                popupElement.style.display = 'none';

                // Remove from openPopups array if using one
                openPopups = openPopups.filter(popup => popup !== popupElement);

                // Hide overlay if no more popups are open
                if (openPopups.length === 0) {
                    popupOverlay.style.display = 'none';
                    document.body.classList.remove('nav-open');
                }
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

            // Event delegation for popup close buttons
            document.addEventListener("click", function(event) {
                if (event.target.classList.contains("close")) {
                    const popup = event.target.closest(".popup");
                    if (popup) {
                        closePopup(popup);
                    }
                }
            });

            // Add this to your existing JavaScript code
            document.getElementById('calendarLoginButton')?.addEventListener('click', function() {
                openPopup(loginPopup);
            });

            document.getElementById("signupButton")?.addEventListener("click", function() {
                openPopup(signupPopup); // Does not require login
            });

            document.getElementById("loginButton")?.addEventListener("click", function() {
                openPopup(loginPopup); // Opens the login popup
            });

            document.getElementById('event-filter-form').addEventListener('submit', function(e) {
                e.preventDefault();
                const formData = new FormData(this);
                const params = new URLSearchParams(formData).toString();
                window.location.search = params;
            });

            document.getElementById('addEventButton').addEventListener('click', function() {
                openPopupAuth(document.getElementById("event-popup"), function() {
                    initCreateEventMap();

                    // Set default registration deadline to event date/time minus 1 hour
                    const now = new Date();
                    const defaultDeadline = new Date(now.getTime() + (24 * 60 * 60 * 1000)); // Tomorrow
                    document.getElementById('registration-deadline').valueAsDate = defaultDeadline;
                });
            });

            /* ///////////////////////////////////////////////////////// */

            // ==================== General Utility Functions ====================
            function setElementHeight(element, height) {
                element.style.height = `${height}px`;
                console.log(`${element.className} height set to: ${height}px`);
            }

            // ==================== Right Column Height Adjustment ====================
            const rightColumn = document.querySelector(".right-column-events");
            if (rightColumn) {
                function updateRightColumnHeight() {
                    setElementHeight(rightColumn, window.innerHeight);
                }
                updateRightColumnHeight();
                window.addEventListener("resize", updateRightColumnHeight);
            }
            // Close the popup
            window.closePopup = function(eventID) {
                const popup = document.getElementById(`eventPopup-${eventID}`);
                popup.style.display = "none";
                popupOverlay.style.display = "none";
            };

            // Close the popup when clicking outside of it
            popupOverlay.addEventListener("click", function() {
                document.querySelectorAll(".popup").forEach(popup => {
                    popup.style.display = "none";
                });
                popupOverlay.style.display = "none";
            });

            // Handle delete event button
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

            // Set up click handlers for upcoming event cards
            document.querySelectorAll(".upcoming-event-card").forEach(card => {
                card.addEventListener("click", function() {
                    const eventID = this.getAttribute("data-event-id");
                    fetchEventDetails(eventID);
                });
            });

            // Set up click handlers for RSVP buttons on event cards
            document.querySelectorAll('.details-button').forEach(button => {
                button.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    const eventID = this.getAttribute('data-event-id');
                    fetchEventDetails(eventID);
                });
            });

            // Fetch registered users for the event
            function fetchRegisteredUsers(eventID) {
                fetch(`getRegisteredUsers.php?eventID=${eventID}`)
                    .then(response => response.json())
                    .then(data => {
                        const userList = document.getElementById(`userList-${eventID}`);
                        userList.innerHTML = ""; // Clear existing content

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

            function initCreateEventMap() {
                const mapContainer = document.getElementById('map-event-popup');
                const confirmBtn = document.getElementById('confirm-court-btn');

                // Clear previous map
                if (mapContainer._map) {
                    mapContainer._map.remove();
                }
                mapContainer.innerHTML = '';

                // Create new map
                const map = L.map(mapContainer).setView([39.1658, -86.5264], 13);
                mapContainer._map = map;

                L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png").addTo(map);

                // Custom icon
                const customIcon = L.icon({
                    iconUrl: "Images/Icons/basketballPingIcon.svg",
                    iconSize: [32, 32],
                    iconAnchor: [16, 32]
                });

                // Track selected court
                let selectedCourt = null;
                let selectedMarker = null;

                // Add court markers
                <?php foreach ($courts as $court): ?>
                    <?php if ($court['latitude'] && $court['longitude']): ?>
                        const marker = L.marker(
                                [<?= $court['latitude'] ?>, <?= $court['longitude'] ?>], {
                                    icon: customIcon
                                }
                            ).addTo(map)
                            .bindPopup(`<b><?= addslashes($court['name']) ?></b><br><?= addslashes($court['full_address']) ?>`)
                            .on('click', function() {
                                // Reset previous selection
                                if (selectedMarker) {
                                    selectedMarker.setIcon(customIcon);
                                }

                                // Set new selection
                                selectedCourt = {
                                    id: <?= $court['courtID'] ?>,
                                    name: '<?= addslashes($court['name']) ?>',
                                    address: '<?= addslashes($court['full_address']) ?>'
                                };
                                selectedMarker = marker;

                                // Highlight selected marker
                                marker.setIcon(L.icon({
                                    iconUrl: "Images/Icons/basketballPingIconSelected.svg", // Create a highlighted version
                                    iconSize: [32, 32],
                                    iconAnchor: [16, 32]
                                }));

                                // Enable confirm button
                                confirmBtn.disabled = false;
                            });
                    <?php endif; ?>
                <?php endforeach; ?>

                // Confirm selection button handler
                confirmBtn.addEventListener('click', function() {
                    if (selectedCourt) {
                        document.getElementById('location-id').value = selectedCourt.id;

                        // Update selected court display
                        document.getElementById('selected-court-name').textContent = selectedCourt.name;
                        document.getElementById('selected-court-address').textContent = selectedCourt.address;
                        document.getElementById('selected-court-display').style.display = 'block';

                        // Close any open popups
                        map.closePopup();

                        // Disable button after selection
                        confirmBtn.disabled = true;
                    }
                });

                // Search functionality
                document.getElementById('searchBtn').addEventListener('click', function() {
                    const searchTerm = document.getElementById('searchInput').value.toLowerCase();
                    map.eachLayer(layer => {
                        if (layer instanceof L.Marker) {
                            const match = layer.getPopup().getContent().toLowerCase().includes(searchTerm);
                            layer.setOpacity(match ? 1 : 0.3);
                        }
                    });
                });

                // Resize map after popup is visible
                setTimeout(() => map.invalidateSize(), 50);
            }


            function updateSelectedCourtDisplay() {
                if (selectedCourt) {
                    document.getElementById('location-id').value = selectedCourt.id;
                    document.getElementById('selected-court-name').textContent = selectedCourt.name;
                    document.getElementById('selected-court-address').textContent = selectedCourt.address;
                    document.getElementById('selected-court-display').style.display = 'block';
                    document.getElementById('selectCourtButton').style.display = 'none';
                }
            }

            // Form validation
            document.getElementById('event-form').addEventListener('submit', function(e) {
                if (!document.getElementById('location-id').value) {
                    e.preventDefault();
                    alert('Please select a location from the map');
                }

                // Additional validation can be added here
            });



            function openEventDetailsPopup(eventData) {
                // Set all event details in the popup
                document.getElementById("eventDetailsTitle").textContent = eventData.eventName || "Event";
                document.getElementById("eventDetailsDateTime").textContent =
                    formatEventDateTime(eventData.eventDate, eventData.eventTime);
                document.getElementById("eventDetailsLocation").textContent =
                    eventData.fullAddress || `${eventData.street}, ${eventData.city}, ${eventData.state} ${eventData.zip}`;
                document.getElementById("eventDetailsDescription").textContent =
                    eventData.eventDescription || "No description provided";
                document.getElementById("eventDetailsType").textContent = eventData.eventType || "N/A";
                document.getElementById("eventDetailsStatus").textContent = eventData.status || "Upcoming";
                document.getElementById("eventDetailsDeadline").textContent =
                    eventData.registrationDeadline ? new Date(eventData.registrationDeadline).toLocaleString() : "N/A";

                // Open the popup FIRST (critical for map rendering)
                openPopup(eventDetailsPopup);

                // Initialize the map AFTER popup is visible
                initEventMap(
                    parseFloat(eventData.latitude) || 39.1653,
                    parseFloat(eventData.longitude) || -86.5264,
                    eventData.eventName
                );

                // Load attendees
                fetchEventAttendees(eventData.eventID);

                // Set up RSVP button
                const rsvpButton = document.getElementById("eventDetailsRsvpButton");
                if (rsvpButton) {
                    rsvpButton.onclick = function() {
                        rsvpForEvent(eventData.eventID);
                    };

                    // Update button text if already registered
                    checkUserRegistration(eventData.eventID, <?php echo $userID ?: 'null'; ?>);
                }

                // Show delete button only for event creator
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

            // Function to initialize event map
            function initEventMap(lat, lng, eventName) {
                const mapContainer = document.getElementById('eventDetailsMap');

                // Clear previous map if exists
                if (mapContainer._map) {
                    mapContainer._map.remove();
                }
                mapContainer.innerHTML = '';

                // Create new map instance
                const map = L.map(mapContainer).setView([lat, lng], 15);
                mapContainer._map = map; // Store reference for cleanup

                // Add tile layer
                L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
                    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
                }).addTo(map);

                // Add custom marker
                const customIcon = L.icon({
                    iconUrl: "Images/Icons/basketballPingIcon.svg",
                    iconSize: [32, 32],
                    iconAnchor: [16, 32],
                    popupAnchor: [0, -32]
                });

                L.marker([lat, lng], {
                    icon: customIcon
                }).addTo(map);

                // Critical: Trigger resize after slight delay
                setTimeout(() => {
                    map.invalidateSize();
                    map.setView([lat, lng], 15);
                }, 50);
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



            // Function to fetch event attendees
            function fetchEventAttendees(eventID) {
                return fetch(`getRegisteredUsers.php?eventID=${eventID}`)
                    .then(response => {
                        if (!response.ok) {
                            throw new Error(`HTTP error! status: ${response.status}`);
                        }
                        return response.text().then(text => {
                            // Debug raw response
                            console.log('Raw response:', text);

                            try {
                                const data = JSON.parse(text);
                                if (!data.success) {
                                    throw new Error(data.message || 'Request failed');
                                }
                                return data;
                            } catch (e) {
                                console.error('Failed to parse JSON:', text);
                                throw new Error('Invalid JSON response');
                            }
                        });
                    })
                    .then(data => {
                        const attendeesContainer = document.getElementById("eventDetailsAttendees");
                        const countContainer = document.getElementById("eventDetailsAttendeeCount");

                        // Clear previous content
                        attendeesContainer.innerHTML = '';

                        // Display attendees
                        if (data.users && data.users.length > 0) {
                            data.users.forEach(user => {
                                const userElement = document.createElement("div");
                                userElement.className = "user-card";
                                userElement.innerHTML = `
    <div class="user-avatar">
        <img src="Images/Icons/profileIcon.svg" alt="User">
    </div>
    <div class="user-info">
        <strong>${user.firstName} ${user.lastName}</strong>
        <span>@${user.userName}</span>
        ${user.is_creator ? '<span class="creator-badge">Creator</span>' : ''}
    </div>
    <a href="viewProfile.php?userID=${user.userID}" class="profile-link"></a>
`;
                                attendeesContainer.appendChild(userElement);
                            });
                        } else {
                            attendeesContainer.innerHTML = '<div class="no-attendees">No players registered yet</div>';
                        }

                        // Display count - just show registered count if no limit
                        const countText = data.maxParticipants > 0 ?
                            `${data.registeredCount}/${data.maxParticipants}` :
                            `${data.registeredCount}`;

                        countContainer.textContent = countText;

                        return data;
                    })
                    .catch(error => {
                        console.error("Error fetching attendees:", error);
                        document.getElementById("eventDetailsAttendeeCount").textContent = "Error";
                        throw error; // Re-throw for further handling
                    });
            }


            // Function to fetch event details
            function fetchEventDetails(eventID) {
                fetch(`getEventDetails.php?eventID=${eventID}`)
                    .then(response => {
                        if (!response.ok) {
                            throw new Error(`HTTP error! status: ${response.status}`);
                        }
                        return response.json();
                    })
                    .then(data => {
                        if (!data || !data.success) {
                            throw new Error(data?.message || "Invalid response from server");
                        }
                        openEventDetailsPopup(data.event);

                        // Update the RSVP button in the popup based on login status
                        const rsvpButton = document.getElementById("eventDetailsRsvpButton");
                        if (rsvpButton) {
                            const userID = <?php echo $userID ?: 'null'; ?>;
                            if (!userID) {
                                rsvpButton.textContent = "Login to RSVP";
                                rsvpButton.onclick = function() {
                                    openPopupAuth(document.getElementById("loginPopup"), function() {
                                        // After login, try to RSVP again
                                        rsvpForEvent(eventID);
                                    });
                                };
                            } else {
                                checkUserRegistration(eventID, userID);
                            }
                        }
                    })
                    .catch(error => {
                        console.error("Error fetching event details:", error);
                        alert("Failed to load event details. Please try again.");
                    });
            }

            // Modified rsvpForEvent to use your handleFormSubmission
            async function rsvpForEvent(eventID) {
                const userID = <?php echo $userID ?: 'null'; ?>;
                if (!userID) {
                    openPopupAuth(document.getElementById("loginPopup"), function() {
                        rsvpForEvent(eventID);
                    });
                    return;
                }

                const rsvpButton = document.getElementById("eventDetailsRsvpButton");
                const isCanceling = rsvpButton.textContent.includes("Cancel");

                try {
                    const endpoint = isCanceling ? "cancelRegistration.php" : "registerForEvent.php";
                    const response = await fetch(endpoint, {
                        method: "POST",
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            eventID: eventID,
                            userID: userID
                        })
                    });

                    const data = await response.json();

                    if (!response.ok || !data?.success) {
                        throw new Error(data?.message || 'Request failed');
                    }

                    // Toggle button text and class
                    if (isCanceling) {
                        rsvpButton.textContent = "RSVP for this Event";
                        rsvpButton.classList.remove("cancel-rsvp");
                    } else {
                        rsvpButton.textContent = "Cancel Registration";
                        rsvpButton.classList.add("cancel-rsvp");
                    }

                    // Refresh attendees list
                    fetchEventAttendees(eventID);
                    loadUpcomingEvents();

                    return data;
                } catch (error) {
                    console.error('RSVP Error:', error);
                    alert(error.message || 'An error occurred');
                    throw error;
                }
            }

            // Add this new function to refresh upcoming events
            function loadUpcomingEvents() {
                const userID = <?php echo $userID ?: 'null'; ?>;
                if (!userID) return;

                fetch(`getUpcomingEvents.php?userID=${userID}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            const container = document.querySelector('.upcoming-events-list');
                            container.innerHTML = '';

                            data.events.forEach(event => {
                                const eventCard = document.createElement('div');
                                eventCard.className = 'upcoming-event-card';
                                eventCard.setAttribute('data-event-id', event.eventID);
                                eventCard.innerHTML = `
                        <h3>${event.eventName}</h3>
                        <p><strong>Date & Time:</strong> ${new Date(event.eventDate + 'T' + event.eventTime).toLocaleString()}</p>
                        <p><strong>Location:</strong> ${event.fullAddress}</p>
                    `;
                                eventCard.addEventListener('click', () => fetchEventDetails(event.eventID));
                                container.appendChild(eventCard);
                            });
                        }
                    })
                    .catch(error => console.error('Error loading upcoming events:', error));
            }


            // Delete event
            function deleteEvent(eventID) {
                fetch(`deleteEvent.php?eventID=${eventID}`, {
                        method: "DELETE"
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            closePopup(eventDetailsPopup);
                            location.reload(); // Refresh the page
                        } else {
                            alert("Failed to delete event: " + data.message);
                        }
                    });
            }

            // ==================== FullCalendar Initialization ====================
            const calendarEvents = <?php echo $userID ? json_encode($calendarEvents) : '[]'; ?>;
            const formattedEvents = calendarEvents.map((event) => ({
                title: event.eventName,
                start: event.eventDate + "T" + event.eventTime,
                extendedProps: {
                    description: event.courtName + " - " + event.fullAddress,
                    url: "#",
                    eventType: event.eventType,
                },
                className: "fc-event-" + event.eventType.toLowerCase(),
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
                    eventClick: (info) => (window.location.href = info.event.extendedProps.url),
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

            // ==================== Load More Events ====================
            const loadMoreContainer = document.getElementById("load-more-container");
            let currentPage = 1;
            const eventType = new URLSearchParams(window.location.search).get("event-type") || '';

            function loadMoreEvents() {
                currentPage++;
                const url = `loadMoreEvents.php?page=${currentPage}&event-type=${eventType}`;

                // Create and show loading indicator
                const loadingIndicator = document.createElement('div');
                loadingIndicator.className = 'loading-indicator';
                loadingIndicator.textContent = 'Loading...';
                loadMoreContainer.innerHTML = '';
                loadMoreContainer.appendChild(loadingIndicator);

                fetch(url)
                    .then(response => response.text())
                    .then(data => {
                        if (data.trim() === '') {
                            // No more events to load
                            loadMoreContainer.innerHTML = '<p class="no-more-events">No more events to load</p>';
                            return;
                        }

                        // Create temporary container to parse the HTML
                        const tempDiv = document.createElement('div');
                        tempDiv.innerHTML = data;

                        // Append new events to the container
                        const eventsContainer = document.getElementById('events-container');
                        const newEvents = tempDiv.querySelectorAll('.event-card-page');
                        newEvents.forEach(event => {
                            eventsContainer.appendChild(event);
                        });

                        // Check if there's a load more button in the response
                        const responseLoadMoreBtn = tempDiv.querySelector('#load-more-button');
                        if (responseLoadMoreBtn) {
                            // Update the load more button
                            loadMoreContainer.innerHTML = '';
                            const loadMoreBtn = document.createElement('button');
                            loadMoreBtn.id = 'load-more-button';
                            loadMoreBtn.textContent = 'Load More';
                            loadMoreBtn.addEventListener('click', loadMoreEvents);
                            loadMoreContainer.appendChild(loadMoreBtn);
                        } else {
                            // No more events to load
                            loadMoreContainer.innerHTML = '<p class="no-more-events">No more events to load</p>';
                        }
                    })
                    .catch(error => {
                        console.error('Error loading more events:', error);
                        loadMoreContainer.innerHTML = '<p class="load-error">Error loading events. Please try again.</p>';
                    });
            }

            // Initial load more button
            if (document.querySelectorAll('.event-card-page').length >= 10) {
                const loadMoreBtn = document.createElement('button');
                loadMoreBtn.id = 'load-more-button';
                loadMoreBtn.textContent = 'Load More';
                loadMoreBtn.addEventListener('click', loadMoreEvents);
                loadMoreContainer.appendChild(loadMoreBtn);
            }


            // ==================== Event Popup and Location Search ====================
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


            // ==================== Map Initialization and Markers ====================
            const map = L.map("map-event-popup").setView([39.1658, -86.5260], 13);

            L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
            }).addTo(map);

            /*** Custom Map Marker ***/
            const customIcon = L.icon({
                iconUrl: "Images/Icons/basketballPingIcon.svg",
                iconSize: [32, 32],
                iconAnchor: [16, 32],
                popupAnchor: [0, -32],
            });

            /*** Load Court Data & Add Markers ***/
            const courts = <?php echo json_encode($courts); ?>;
            let markers = []; // Store all markers
            let selectedCourt = null; // Store the selected court

            // Function to add a marker to the map
            function addMarker(lat, lon, court) {
                const marker = L.marker([lat, lon], {
                        icon: customIcon
                    })
                    .addTo(map)
                    .bindPopup(
                        `<b>${court.name}</b><br>${court.full_address}<br>
                 <a href="courtDetails.php?courtID=${court.courtID}">View Details</a>`, {
                            className: "custom-popup"
                        }
                    );

                // Store marker with court data
                markers.push({
                    marker,
                    court
                });

                // Add click event to select the court
                marker.on("click", () => {
                    selectedCourt = court; // Set the selected court
                    document.getElementById("selectCourtButton").style.display = "block"; // Show the "Select" button
                });
            }

            // Function to update markers based on search text
            function updateMarkers(searchText) {
                // Clear all markers from the map
                markers.forEach(({
                    marker
                }) => map.removeLayer(marker));

                // Filter courts based on search text
                const filteredCourts = courts.filter(
                    (court) =>
                    court.name.toLowerCase().includes(searchText.toLowerCase()) ||
                    court.full_address.toLowerCase().includes(searchText.toLowerCase())
                );

                // Add filtered markers back to the map
                filteredCourts.forEach((court) => addMarker(court.latitude, court.longitude, court));
            }
            // Handle Search
            document.getElementById("searchBtn").addEventListener("click", function() {
                const searchText = document.getElementById("searchInput").value.trim();
                updateMarkers(searchText);
            });

            document.getElementById("searchInput").addEventListener("keyup", function(event) {
                if (event.key === "Enter") {
                    updateMarkers(event.target.value.trim());
                }
            });

            // Handle "Select Court" button click
            document.getElementById("selectCourtButton").addEventListener("click", function() {
                if (selectedCourt) {
                    alert(`Selected Court: ${selectedCourt.name}`);
                    // You can now use selectedCourt.courtID or other details for event creation
                    document.getElementById("location-id").value = selectedCourt.courtID; // Store the selected court ID
                    document.getElementById("selectCourtButton").style.display = "none"; // Hide the "Select" button
                }
            });

            // Initialize all markers at first
            courts.forEach((court) => {
                if (court.latitude && court.longitude) {
                    addMarker(court.latitude, court.longitude, court);
                }
            });

            // ==================== Hamburger Menu Functionality ====================
            const hamburger = document.querySelector(".hamburger");
            const navLinks = document.getElementById("nav-links");
            const overlay = document.getElementById("overlay");
            const body = document.body;
            const header = document.querySelector("header");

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