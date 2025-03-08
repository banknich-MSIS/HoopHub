<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die("Couldn't connect to database: " . mysqli_connect_error());
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Home</title>
    <link rel="icon" type="image/x-icon" href="Images/Icons/hoopHubBallLogo.svg">
    <link rel="apple-touch-icon" href="Images\Icons\HoopHubBallIphoneIcon.png">
    <link href="styles2.css" rel="stylesheet">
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
    <main class="events-main-content">
        <!-- Filter Bar -->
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
                <button type="submit">Apply Filter</button>
            </form>
        </section>

        <!-- Events Display -->
        <section class="events-display">
            <?php
            // Fetch events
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
        ";

            // Apply filters if any are selected
            if (isset($_GET['event-type']) && !empty($_GET['event-type'])) {
                $eventType = mysqli_real_escape_string($con, $_GET['event-type']);
                $eventsQuery .= " WHERE e.eventType = '$eventType'";
            }

            $eventsResult = mysqli_query($con, $eventsQuery);
            $events = mysqli_fetch_all($eventsResult, MYSQLI_ASSOC);

            foreach ($events as $event):
            ?>
                <div class="event-card-page">
                    <div class="event-header">
                        <h2><?php echo htmlspecialchars($event['eventName']); ?></h2>
                        <p class="event-type"><?php echo htmlspecialchars($event['eventType']); ?></p>
                    </div>
                    <div class="event-details-page">
                        <p><strong>Date:</strong> <?php echo htmlspecialchars($event['eventDate']); ?></p>
                        <p><strong>Time:</strong> <?php echo date("h:i A", strtotime($event['eventTime'])); ?></p>
                        <p><strong>Location:</strong> <?php echo htmlspecialchars($event['street'] . ', ' . $event['city'] . ', ' . $event['state'] . ' ' . $event['zip']); ?></p>
                        <p><strong>Description:</strong> <?php echo htmlspecialchars($event['eventDescription']); ?></p>
                        <div class="event-footer">
                            <button class="rsvp-button">RSVP</button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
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
        document.getElementById('event-filter-form').addEventListener('submit', function(e) {
            e.preventDefault(); // Prevent form submission
            const eventType = document.getElementById('event-type').value;
            window.location.href = `events.php?event-type=${eventType}`; // Reload the page with the filter applied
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