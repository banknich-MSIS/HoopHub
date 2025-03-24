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
if ($userID) {
    $upcomingEventsQuery = "
        SELECT 
            e.eventID, 
            e.eventName, 
            e.eventDate, 
            e.eventTime, 
            CONCAT(a.street, ', ', a.city, ', ', a.state, ' ', a.zip) AS fullAddress
        FROM 
            Event e
        JOIN 
            Location l ON e.locationID = l.locationID
        JOIN 
            Address a ON l.addressID = a.addressID
        JOIN 
            EventRegistration er ON e.eventID = er.eventID
        WHERE 
            er.userID = $userID
            AND e.eventDate BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 21 DAY)
        ORDER BY 
            e.eventDate ASC;
    ";

    $upcomingEventsResult = mysqli_query($con, $upcomingEventsQuery);

    if (!$upcomingEventsResult) {
        die("Error fetching upcoming events: " . mysqli_error($con));
    }

    $upcomingEvents = mysqli_fetch_all($upcomingEventsResult, MYSQLI_ASSOC);
} else {
    $upcomingEvents = []; // No events if user is not logged in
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
        .leaflet-popup-content {
            margin: 10px 20px;
            line-height: 1.4;
            min-width: 220px;
            text-align: left;
            font-size: 14px;
            background: #f0f0f0;
            padding: 10px;
            border-radius: 5px;
        }

        .leaflet-popup-content-wrapper,
        .leaflet-popup-tip {
            background: #f0f0f0;
            color: #000;
            min-width: 260px;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.3);
            border-radius: 5px;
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

    <!-- Popup for Event Creation -->
    <div id="event-popup" class="popup">
        <div class="popup-content">
            <span class="close-popup">&times;</span>
            <h2>Create Event</h2>
            <form id="event-form" action="addEvent.php" method="POST">
                <div class="left-column">
                    <label for="event-name">Event Name:</label>
                    <input type="text" id="event-name" name="event-name" required>

                    <label for="event-date">Event Date:</label>
                    <input type="date" id="event-date" name="event-date" required>

                    <label for="event-time">Event Time:</label>
                    <input type="time" id="event-time" name="event-time" required>

                    <label for="event-type">Event Type:</label>
                    <select id="event-type-popup" name="event-type" required>
                        <option value="Game">Game</option>
                        <option value="Practice">Practice</option>
                        <option value="Tournament">Tournament</option>
                    </select>

                    <label for="event-description">Event Description:</label>
                    <textarea id="event-description" name="event-description" rows="4"></textarea>
                </div>

                <div class="right-column">
                    <!-- Add this search input for filtering markers -->
                    <div class="filter-bar">
                        <input type="text" id="searchInput" placeholder="Search courts by name or address..." />
                        <button id="searchBtn">Search</button>
                    </div>
                    <div id="map-event-popup"></div>
                    <!-- Add this "Select" button (initially hidden) -->
                    <button id="selectCourtButton" style="display: none;">Select Court</button>
                </div>

                <button type="submit" class="full-width-button">Create Event</button>
            </form>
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
                    <button onclick="openSignupPopup();" class="popup-button">Sign Up</button>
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

        <!-- ///////////////////////////////////////////////////////////////////////////////////// -->


        <!-- Filter Bar (Full Width, Above the Grid) -->
        <section class="filter-bar">
            <form id="event-filter-form">
                <label for="event-type">Filter by Event Type:</label>
                <select id="event-type" name="event-type">
                    <option value="">All</option>
                    <option value="Game">Game</option>
                    <option value="Practice">Practice</option>
                    <option value="Tournament">Tournament</option>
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
                <span class="close-popup">&times;</span>
                <h2 id="eventDetailsTitle"></h2>
                <p><strong>Date & Time:</strong> <span id="eventDetailsDateTime"></span></p>
                <p><strong>Location:</strong> <span id="eventDetailsLocation"></span></p>
                <p><strong>Description:</strong> <span id="eventDetailsDescription"></span></p>
                <p><strong>Type:</strong> <span id="eventDetailsType"></span></p>

                <!-- Map Container -->
                <div id="eventDetailsMap" style="height: 200px; margin: 20px 0;"></div>

                <!-- Users Signed Up Section -->
                <h3>Attendees</h3>
                <div id="eventDetailsAttendees" class="user-list">
                    <!-- Attendees will be loaded here -->
                </div>

                <!-- RSVP Button -->
                <button id="eventDetailsRsvpButton" class="rsvp-button">RSVP for this Event</button>

                <!-- Delete Button (only shown for event creator) -->
                <button id="eventDetailsDeleteButton" class="delete-button" style="display: none;">Delete Event</button>
            </div>
        </div>

        <!-- Grid Container (2fr 1fr Layout) -->
        <div class="grid-container-events">
            <!-- Left Column (2fr) -->
            <div class="left-column-events">
                <!-- Calendar -->
                <div id="calendar-events">
                    <?php if (!$userID): ?>
                        <p>Please log in to view your events.</p>
                    <?php endif; ?>
                </div>

                <!-- Your Upcoming Events Section -->
                <div class="upcoming-events-section">
                    <button class="create-event-button" id="add-event-button">Create Event</button>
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
                <section class="events-display">
                    <?php
                    // Get the current page number from the query string
                    $page = isset($_GET['page']) ? intval($_GET['page']) : 1;
                    $limit = 10; // Number of events per page
                    $offset = ($page - 1) * $limit; // Calculate the offset

                    // Fetch events with pagination
                    $eventsQuery = "
                        SELECT e.eventID, e.eventName, e.eventDate, e.eventTime, 
                        e.eventType, e.eventDescription, l.locationID, l.accessType, 
                        l.latitude, l.longitude, a.addressID, a.addressType, a.state, 
                        a.zip, a.city, a.street, u.userID, u.userName, u.firstName, 
                        u.lastName, u.email, u.phoneNumber, er.registrationDate
                        FROM Event e
                        JOIN Location l ON e.locationID = l.locationID
                        JOIN Address a ON l.addressID = a.addressID
                        LEFT JOIN EventRegistration er ON e.eventID = er.eventID
                        LEFT JOIN User u ON er.userID = u.userID
                        WHERE e.eventDate >= CURDATE()
                        ORDER BY e.eventDate ASC, e.eventTime ASC
                    ";

                    // Apply filters if any are selected
                    if (isset($_GET['event-type']) && !empty($_GET['event-type'])) {
                        $eventType = mysqli_real_escape_string($con, $_GET['event-type']);
                        $eventsQuery .= " WHERE e.eventType = '$eventType'";
                    }

                    // Add pagination
                    $eventsQuery .= " LIMIT $limit OFFSET $offset";

                    $eventsResult = mysqli_query($con, $eventsQuery);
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
                                <button class="rsvp-button-events-page" data-event-id="<?php echo $event['eventID']; ?>" <?php echo !$userID ? 'disabled' : ''; ?>>
                                    <?php echo $userID ? 'RSVP' : 'Log In to RSVP'; ?>
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>

                    <!-- Load More Button -->
                    <?php if (count($events) >= $limit): ?>
                        <button id="load-more-button" data-page="<?php echo $page + 1; ?>">Load More</button>
                    <?php endif; ?>
                </section>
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
            const playersPopup = document.getElementById("playerPopup");
            const addReviewPopup = document.getElementById("reviewPopup");
            const seeReviewPopup = document.getElementById("seeAllReviewsPopup");
            const alreadyReviewed = document.getElementById("alreadyReviewedPopup");
            const eventDetailsPopup = document.getElementById("eventDetailsPopup");
            const rsvpButton = document.getElementById("eventDetailsRsvpButton");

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

            handleFormSubmission("reviewForm", "addReview.php", function() {
                closePopup(addReviewPopup);
                toggleOverlay();
                location.reload();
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

            function getCourtIDFromURL() {
                const urlParams = new URLSearchParams(window.location.search);
                return urlParams.get('courtID'); // Returns the courtID as a string (or null if not found)
            }

            document.getElementById("signupButton")?.addEventListener("click", function() {
                openPopup(signupPopup); // Does not require login
            });

            document.getElementById("loginButton")?.addEventListener("click", function() {
                openPopup(loginPopup); // Opens the login popup
            });

            // Event listener for "See All Reviews" button
            document.getElementById("seeAllReviews")?.addEventListener("click", function() {
                const courtID = getCourtIDFromURL();
                if (courtID) {
                    fetchReviews(courtID);
                    openPopup(seeReviewPopup);
                } else {
                    alert("Court ID not found in the URL.");
                }
            });

            document.getElementById("addReview")?.addEventListener("click", function() {
                const courtID = getCourtIDFromURL();
                if (courtID) {
                    openPopupAuth(addReviewPopup, courtID);
                } else {
                    alert("Court ID not found in the URL.");
                }
            });



            /* ///////////////////////////////////////////////////////// */

            // ==================== General Utility Functions ====================
            function setElementHeight(element, height) {
                element.style.height = `${height}px`;
                console.log(`${element.className} height set to: ${height}px`);
            }

            function setOverlayTop(overlay, header) {
                overlay.style.top = `${header.offsetHeight}px`;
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


            // ==================== RSVP Button Functionality ====================
            const rsvpButtons = document.querySelectorAll(".rsvp-button-events-page");
            console.log("RSVP Buttons:", rsvpButtons); // Debugging

            rsvpButtons.forEach((button) => {
                button.addEventListener("click", function() {
                    const eventID = this.getAttribute("data-event-id");
                    const userID = <?php echo $userID ? $userID : 'null'; ?>;
                    console.log("RSVP Button Clicked - Event ID:", eventID, "User ID:", userID); // Debugging

                    // Check if the user is logged in
                    if (!userID) {
                        console.log("User not logged in. Opening login popup..."); // Debugging
                        requireLogin(() => {
                            console.log("User logged in. Retrying RSVP..."); // Debugging
                            rsvpForEvent(eventID);
                        });
                    } else {
                        console.log("User logged in. Proceeding with RSVP..."); // Debugging
                        rsvpForEvent(eventID);
                    }
                });
            });

            // Function to handle RSVP for an event
            function rsvpForEvent(eventID) {
                const userID = <?php echo $userID ? $userID : 'null'; ?>;

                fetch("registerForEvent.php", {
                        method: "POST",
                        headers: {
                            "Content-Type": "application/json",
                        },
                        body: JSON.stringify({
                            eventID,
                            userID,
                        }),
                    })
                    .then((response) => response.json())
                    .then((data) => {
                        if (data.success) {
                            alert("You have successfully RSVP'd for this event!");
                            location.reload();
                        } else {
                            alert("Error: " + data.message);
                        }
                    })
                    .catch((error) => console.error("Error:", error));
            }

            document.addEventListener("DOMContentLoaded", function() {
                const eventCards = document.querySelectorAll(".upcoming-event-card");
                const overlay = document.getElementById("overlay");

                eventCards.forEach(card => {
                    card.addEventListener("click", function() {
                        const eventID = this.getAttribute("data-event-id");
                        const popup = document.getElementById(`eventPopup-${eventID}`);

                        // Show the popup and overlay
                        popup.style.display = "block";
                        overlay.style.display = "block";

                        // Load registered users
                        fetchRegisteredUsers(eventID);

                        // Initialize the map
                        initializeMap(eventID, <?php echo $event['latitude']; ?>, <?php echo $event['longitude']; ?>);
                    });
                });

                // Close the popup
                window.closePopup = function(eventID) {
                    const popup = document.getElementById(`eventPopup-${eventID}`);
                    popup.style.display = "none";
                    overlay.style.display = "none";
                };

                // Close the popup when clicking outside of it
                overlay.addEventListener("click", function() {
                    document.querySelectorAll(".popup").forEach(popup => {
                        popup.style.display = "none";
                    });
                    overlay.style.display = "none";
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

                // Set up click handlers for upcoming event cards
                document.querySelectorAll(".upcoming-event-card").forEach(card => {
                    card.addEventListener("click", function() {
                        const eventID = this.getAttribute("data-event-id");
                        fetchEventDetails(eventID);
                    });
                });

                // Set up click handlers for RSVP buttons on event cards
                document.querySelectorAll(".rsvp-button-events-page").forEach(button => {
                    button.addEventListener("click", function(e) {
                        e.stopPropagation(); // Prevent card click if needed
                        const eventID = this.getAttribute("data-event-id");
                        fetchEventDetails(eventID);
                    });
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



            function openEventDetailsPopup(eventData) {
                // Set the event details in the popup
                document.getElementById("eventDetailsTitle").textContent = eventData.eventName;
                document.getElementById("eventDetailsDateTime").textContent =
                    `${new Date(eventData.eventDate + ' ' + eventData.eventTime).toLocaleString()}`;
                document.getElementById("eventDetailsLocation").textContent = eventData.fullAddress ||
                    `${eventData.street}, ${eventData.city}, ${eventData.state} ${eventData.zip}`;
                document.getElementById("eventDetailsDescription").textContent = eventData.eventDescription || "No description provided";
                document.getElementById("eventDetailsType").textContent = eventData.eventType;

                // Initialize map
                initEventMap(eventData.latitude, eventData.longitude);

                // Load attendees
                fetchEventAttendees(eventData.eventID);

                // Set up RSVP button
                rsvpButton.onclick = function() {
                    rsvpForEvent(eventData.eventID);
                };

                // Show delete button if user is the creator
                const deleteButton = document.getElementById("eventDetailsDeleteButton");
                deleteButton.style.display = (<?php echo $userID; ?> === eventData.createdByUserID) ? "block" : "none";
                deleteButton.onclick = function() {
                    if (confirm("Are you sure you want to delete this event?")) {
                        deleteEvent(eventData.eventID);
                    }
                };

                // Use your existing openPopup function
                openPopup(eventDetailsPopup);
            }


            // Function to initialize event map
            function initEventMap(lat, lng) {
                const mapContainer = document.getElementById('eventDetailsMap');
                mapContainer.innerHTML = ''; // Clear previous map

                const map = L.map(mapContainer).setView([lat, lng], 15);
                L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
                    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
                }).addTo(map);

                L.marker([lat, lng], {
                    icon: customIcon
                }).addTo(map);
            }

            // Function to fetch event attendees
            function fetchEventAttendees(eventID) {
                fetch(`getRegisteredUsers.php?eventID=${eventID}`)
                    .then(response => response.json())
                    .then(data => {
                        const attendeesContainer = document.getElementById("eventDetailsAttendees");
                        attendeesContainer.innerHTML = "";

                        if (data.success && data.users.length > 0) {
                            data.users.forEach(user => {
                                const userElement = document.createElement("div");
                                userElement.className = "attendee";
                                userElement.innerHTML = `
                            <p><strong>${user.firstName} ${user.lastName}</strong> (${user.userName})</p>
                        `;
                                attendeesContainer.appendChild(userElement);
                            });
                        } else {
                            attendeesContainer.innerHTML = "<p>No attendees yet.</p>";
                        }
                    })
                    .catch(error => console.error("Error fetching attendees:", error));
            }


            // Function to fetch event details
            function fetchEventDetails(eventID) {
                fetch(`getEventDetails.php?eventID=${eventID}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            openEventDetailsPopup(data.event);
                        } else {
                            alert("Error loading event details: " + data.message);
                        }
                    })
                    .catch(error => console.error("Error fetching event details:", error));
            }

            // Modified rsvpForEvent to use your handleFormSubmission
            function rsvpForEvent(eventID) {
                const userID = <?php echo $userID ? $userID : 'null'; ?>;

                if (!userID) {
                    openPopupAuth(document.getElementById("loginPopup"), function() {
                        rsvpForEvent(eventID); // Retry after login
                    });
                    return;
                }

                // Use your existing handleFormSubmission function
                const formData = new FormData();
                formData.append('eventID', eventID);
                formData.append('userID', userID);

                fetch("registerForEvent.php", {
                        method: "POST",
                        body: formData,
                    })
                    .then((response) => response.json())
                    .then((data) => {
                        if (data.success) {
                            alert("You have successfully RSVP'd for this event!");
                            // Refresh attendees list
                            fetchEventAttendees(eventID);
                        } else {
                            alert("Error: " + data.message);
                        }
                    })
                    .catch((error) => console.error("Error:", error));
            }


            function deleteEvent(eventID) {
                if (confirm("Are you sure you want to delete this event?")) {
                    fetch(`deleteEvent.php?eventID=${eventID}`, {
                            method: "DELETE",
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                alert("Event deleted successfully.");
                                closePopup(eventDetailsPopup);
                                location.reload();
                            } else {
                                alert("Failed to delete event: " + data.message);
                            }
                        })
                        .catch(error => console.error("Error deleting event:", error));
                }
            }


            // Initialize the map
            function initializeMap(eventID, latitude, longitude) {
                const map = L.map(`eventMap-${eventID}`).setView([latitude, longitude], 15);
                L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
                    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
                }).addTo(map);

                L.marker([latitude, longitude]).addTo(map);
            }

            // Delete event
            function deleteEvent(eventID) {
                fetch(`deleteEvent.php?eventID=${eventID}`, {
                        method: "DELETE",
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            alert("Event deleted successfully.");
                            location.reload(); // Refresh the page
                        } else {
                            alert("Failed to delete event: " + data.message);
                        }
                    })
                    .catch(error => console.error("Error deleting event:", error));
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
            const loadMoreButton = document.getElementById("load-more-button");
            if (loadMoreButton) {
                loadMoreButton.addEventListener("click", function() {
                    const nextPage = this.getAttribute("data-page");
                    const eventType = new URLSearchParams(window.location.search).get("event-type");

                    fetch(`loadMoreEvents.php?page=${nextPage}&event-type=${eventType}`)
                        .then((response) => response.text())
                        .then((data) => {
                            document.querySelector(".events-display").insertAdjacentHTML("beforeend", data);
                            const newLoadMoreButton = document.querySelector("#load-more-button");
                            if (newLoadMoreButton) {
                                newLoadMoreButton.setAttribute("data-page", parseInt(nextPage) + 1);
                            } else {
                                loadMoreButton.remove();
                            }
                        })
                        .catch((error) => console.error("Error loading more events:", error));
                });
            }

            // ==================== Event Popup and Location Search ====================
            const eventPopup = document.getElementById("event-popup");
            const openPopupButton = document.getElementById("add-event-button");
            const closePopupButton = document.querySelector(".close-popup");

            if (eventPopup && openPopupButton && closePopupButton) {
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

                closePopupButton.addEventListener("click", () => {
                    eventPopup.style.display = "none";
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
                    setOverlayTop(overlay, header);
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

                setOverlayTop(overlay, header);
                window.addEventListener("resize", () => setOverlayTop(overlay, header));
            }
        });
    </script>
</body>

</html>