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
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Home</title>
    <link rel="icon" type="image/x-icon" href="Images/Icons/hoopHubBallLogo.svg">
    <link rel="apple-touch-icon" href="Images\Icons\HoopHubBallIphoneIcon.png">
    <link href="styles.css" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
    <script src="https://unpkg.com/leaflet-control-geocoder/dist/Control.Geocoder.js"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.css">
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.js"></script>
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
                    <label for="location-search">Location:</label>
                    <input type="text" id="location-search" name="location-search" placeholder="Search for a location..." required>
                    <div id="location-results"></div>
                    <input type="hidden" id="location-id" name="location-id"> <!-- Hidden field to store selected location ID -->

                    <div id="map" style="height: 300px; width: 100%; border-radius: 10px; border: 2px solid #AA3509;"></div>
                </div>

                <button type="submit" class="full-width-button">Create Event</button>
            </form>
        </div>
    </div>

    <main class="events-main-content">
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
                                    <div class="upcoming-event-card">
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
    SELECT 
        e.eventID,
        e.eventName,
        e.eventDate,
        e.eventTime,
        e.eventType,
        e.eventDescription,
        l.locationID,
        l.accessType,
        l.latitude,
        l.longitude,
        a.addressID,
        a.addressType,
        a.state,
        a.zip,
        a.city,
        a.street,
        u.userID,
        u.userName,
        u.firstName,
        u.lastName,
        u.email,
        u.phoneNumber,
        er.registrationDate
    FROM 
        Event e
    JOIN 
        Location l ON e.locationID = l.locationID
    JOIN 
        Address a ON l.addressID = a.addressID
    LEFT JOIN 
        EventRegistration er ON e.eventID = er.eventID
    LEFT JOIN 
        User u ON er.userID = u.userID
    WHERE 
        e.eventDate >= CURDATE()
    ORDER BY
        e.eventDate ASC, e.eventTime ASC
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
            const rightColumn = document.querySelector(".right-column-events");

            function setRightColumnHeight() {
                // Get the viewport height
                const viewportHeight = window.innerHeight;

                // Set the height of the right column to match the viewport height
                rightColumn.style.height = `${viewportHeight}px`;

                // Debugging: Log the applied height
                console.log("Right column height set to:", rightColumn.style.height);
            }

            // Set the height initially
            setRightColumnHeight();

            // Update the height on window resize
            window.addEventListener("resize", setRightColumnHeight);
        });

        document.addEventListener("DOMContentLoaded", function() {
            const rsvpButtons = document.querySelectorAll(".rsvp-button-events-page");

            rsvpButtons.forEach(button => {
                button.addEventListener("click", function() {
                    const eventID = this.getAttribute("data-event-id");
                    const userID = <?php echo $userID ? $userID : 'null'; ?>; // Get the signed-in user's ID from PHP

                    if (!userID) {
                        alert("Please log in to RSVP for events.");
                        return;
                    }

                    // Send an AJAX request to register the user for the event
                    fetch("registerForEvent.php", {
                            method: "POST",
                            headers: {
                                "Content-Type": "application/json"
                            },
                            body: JSON.stringify({
                                eventID: eventID,
                                userID: userID
                            })
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                alert("You have successfully RSVP'd for this event!");
                                location.reload(); // Refresh the page to update the event list
                            } else {
                                alert("Error: " + data.message);
                            }
                        })
                        .catch(error => console.error("Error:", error));
                });
            });
        });

        document.addEventListener("DOMContentLoaded", function() {
            // Fetch events from PHP for the calendar
            var calendarEvents = <?php echo $userID ? json_encode($calendarEvents) : '[]'; ?>;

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

            // Initialize FullCalendar
            var calendarEl = document.getElementById('calendar-events');
            var calendar = new FullCalendar.Calendar(calendarEl, {
                initialView: 'dayGridMonth',
                headerToolbar: {
                    left: 'prev,next today',
                    center: 'title',
                    right: 'dayGridMonth,timeGridWeek'
                },
                events: formattedEvents,
                views: {
                    timeGridWeek: {
                        allDaySlot: false
                    }
                },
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

        document.addEventListener('DOMContentLoaded', function() {
            const loadMoreButton = document.getElementById('load-more-button');

            if (loadMoreButton) {
                loadMoreButton.addEventListener('click', function() {
                    const nextPage = this.getAttribute('data-page'); // Get the next page number
                    const eventType = new URLSearchParams(window.location.search).get('event-type'); // Get the event type filter

                    // Fetch the next set of events
                    fetch(`loadMoreEvents.php?page=${nextPage}&event-type=${eventType}`)
                        .then(response => response.text())
                        .then(data => {
                            // Append the new events to the events container
                            document.querySelector('.events-display').insertAdjacentHTML('beforeend', data);

                            // Update the "Load More" button
                            const newLoadMoreButton = document.querySelector('#load-more-button');
                            if (newLoadMoreButton) {
                                newLoadMoreButton.setAttribute('data-page', parseInt(nextPage) + 1);
                            } else {
                                loadMoreButton.remove(); // Remove the button if there are no more events
                            }
                        })
                        .catch(error => console.error('Error loading more events:', error));
                });
            }
        });

        document.addEventListener("DOMContentLoaded", function() {
            const eventPopup = document.getElementById("event-popup");
            const openPopupButton = document.getElementById("add-event-button");
            const closePopupButton = document.querySelector(".close-popup");
            const locationSearch = document.getElementById("location-search");
            const locationResults = document.getElementById("location-results");
            const cantFindLocationButton = document.getElementById("cant-find-location");

            // Open the popup
            openPopupButton.addEventListener("click", function() {
                eventPopup.style.display = "block";
            });

            // Close the popup
            closePopupButton.addEventListener("click", function() {
                eventPopup.style.display = "none";
            });

            // Redirect to addCourt.php if the user can't find a location
            cantFindLocationButton.addEventListener("click", function() {
                window.location.href = "addCourt.php";
            });

            // Handle location search input
            locationSearch.addEventListener("input", function() {
                const query = locationSearch.value.trim();
                if (query.length >= 2) {
                    fetchLocations(query);
                } else {
                    locationResults.innerHTML = ""; // Clear results if the query is too short
                }
            });

            // Fetch locations from the backend
            function fetchLocations(query) {
                fetch(`searchLocations.php?query=${encodeURIComponent(query)}`)
                    .then(response => response.json())
                    .then(data => {
                        locationResults.innerHTML = ""; // Clear previous results
                        data.forEach(location => {
                            const locationItem = document.createElement("div");
                            locationItem.className = "location-item";
                            locationItem.textContent = `${location.street}, ${location.city}, ${location.state} ${location.zip}`;
                            locationItem.addEventListener("click", function() {
                                locationSearch.value = `${location.street}, ${location.city}, ${location.state} ${location.zip}`;
                                document.getElementById("location-id").value = location.locationID; // Store locationID
                                locationResults.innerHTML = ""; // Clear results after selection
                            });
                            locationResults.appendChild(locationItem);
                        });
                    })
                    .catch(error => console.error("Error fetching locations:", error));
            }
        });

        document.getElementById("event-form").addEventListener("submit", function(event) {
            event.preventDefault(); // Prevent default form submission

            const formData = new FormData(this);

            fetch("addEvent.php", {
                    method: "POST",
                    body: formData
                })
                .then(response => response.text())
                .then(data => {
                    console.log("Server Response:", data); // Debugging
                    if (data.startsWith("Error")) {
                        alert(data); // Show error message
                    } else {
                        window.location.href = "events.php"; // Redirect on success
                    }
                })
                .catch(error => console.error("Fetch Error:", error));
        });


        document.addEventListener("DOMContentLoaded", function() {
            const addEvent = document.getElementById("add-event-button");
            const footer = document.querySelector("footer");

            function updateButtonPosition() {
                const footerRect = footer.getBoundingClientRect();
                const buttonRect = addEvent.getBoundingClientRect();

                if (buttonRect.bottom > footerRect.top) {
                    addEvent.style.bottom = `${footerRect.top - buttonRect.height - 20}px`;
                } else {
                    addEvent.style.bottom = "20px";
                }
            }

            window.addEventListener("scroll", updateButtonPosition);
            window.addEventListener("resize", updateButtonPosition);

            updateButtonPosition();
        });


        document.addEventListener("DOMContentLoaded", function() {
            const map = L.map('map').setView([39.8283, -98.5795], 4); // Default view (center of the US)
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '© OpenStreetMap contributors'
            }).addTo(map);

            var customIcon = L.icon({
                iconUrl: "Images/Icons/basketballPingIcon.svg",
                iconSize: [32, 32],
                iconAnchor: [16, 32],
                popupAnchor: [0, -32]
            });

            const geocoder = L.Control.Geocoder.nominatim();
            const locations = <?php echo json_encode($locations); ?>;

            locations.forEach(location => {
                if (location.latitude && location.longitude) {
                    const marker = L.marker([location.latitude, location.longitude]).addTo(map);
                    marker.bindPopup(`<b>${location.name}</b><br>${location.full_address}`);
                }
            });

            async function getCoordinates(zipCode) {
                return new Promise((resolve, reject) => {
                    geocoder.geocode(zipCode, (results) => {
                        console.log('Geocoding results:', results); // Debugging
                        if (results.length > 0) {
                            resolve(results[0].center); // { lat, lng }
                        } else {
                            reject(new Error('Invalid zip code.'));
                        }
                    });
                });
            }

            const locationSearch = document.getElementById("location-search");
            const locationResults = document.getElementById("location-results");

            locationSearch.addEventListener("input", function() {
                const query = locationSearch.value.trim();
                if (query.length >= 2) {
                    fetchLocations(query);
                } else {
                    locationResults.innerHTML = ""; // Clear results if the query is too short
                }
            });

            function fetchLocations(query) {
                fetch(`searchLocations.php?query=${encodeURIComponent(query)}`)
                    .then(response => response.json())
                    .then(data => {
                        locationResults.innerHTML = ""; // Clear previous results
                        data.forEach(location => {
                            const locationItem = document.createElement("div");
                            locationItem.className = "location-item";
                            locationItem.textContent = `${location.street}, ${location.city}, ${location.state} ${location.zip}`;
                            locationItem.addEventListener("click", function() {
                                locationSearch.value = `${location.street}, ${location.city}, ${location.state} ${location.zip}`;
                                document.getElementById("location-id").value = location.locationID; // Store locationID
                                locationResults.innerHTML = ""; // Clear results after selection
                            });
                            locationResults.appendChild(locationItem);
                        });
                    })
                    .catch(error => console.error("Error fetching locations:", error));
            }

            function haversineDistance(lat1, lon1, lat2, lon2) {
                const toRadians = (degrees) => degrees * (Math.PI / 180);
                const R = 3958.8; // Radius of the Earth in miles
                const dLat = toRadians(lat2 - lat1);
                const dLon = toRadians(lon2 - lon1);
                const a =
                    Math.sin(dLat / 2) * Math.sin(dLat / 2) +
                    Math.cos(toRadians(lat1)) * Math.cos(toRadians(lat2)) *
                    Math.sin(dLon / 2) * Math.sin(dLon / 2);
                const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
                return R * c; // Distance in miles
            }

            async function filterEventsByLocation(zipCode, radius) {
                try {
                    const userLocation = await getCoordinates(zipCode);
                    console.log('User location:', userLocation); // Debugging

                    const eventCards = document.querySelectorAll('.event-card-page');
                    eventCards.forEach(card => {
                        const eventLat = parseFloat(card.dataset.lat);
                        const eventLng = parseFloat(card.dataset.lng);
                        const distance = haversineDistance(userLocation.lat, userLocation.lng, eventLat, eventLng);

                        console.log(`Event: ${card.querySelector('h2').textContent}, Distance: ${distance} miles`); // Debugging

                        if (distance <= radius) {
                            card.style.display = 'block'; // Show event within radius
                        } else {
                            card.style.display = 'none'; // Hide event outside radius
                        }
                    });
                } catch (error) {
                    alert(error.message); // Show error if zip code is invalid
                }
            }

            document.getElementById('event-filter-form').addEventListener('submit', async function(e) {
                e.preventDefault(); // Prevent form submission

                const zipCode = document.getElementById('location-search').value;
                const radius = parseFloat(document.getElementById('radius').value); // Get selected radius

                if (zipCode) {
                    await filterEventsByLocation(zipCode, radius);
                }
            });
        });

        document.addEventListener("DOMContentLoaded", function() {
            const eventSearch = document.getElementById("event-search");
            const eventCards = document.querySelectorAll(".event-card-page");

            eventSearch.addEventListener("input", function() {
                const searchTerm = eventSearch.value.toLowerCase();

                eventCards.forEach(card => {
                    const cardText = card.textContent.toLowerCase();
                    if (cardText.includes(searchTerm)) {
                        card.style.display = "block"; // Show matching cards
                    } else {
                        card.style.display = "none"; // Hide non-matching cards
                    }
                });
            });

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