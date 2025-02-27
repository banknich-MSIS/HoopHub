<?php

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Community</title>
    <link rel="icon" type="image/x-icon" href="Images\Icons\hoopHubBallLogo.svg">
    <link href="styles2.css" rel="stylesheet">
    <script>
      function onSignIn(googleUser) {
        var profile = googleUser.getBasicProfile();
        console.log('ID: ' + profile.getId()); // Do not send to your backend! Use an ID token instead.
        console.log('Name: ' + profile.getName());
        console.log('Image URL: ' + profile.getImageUrl());
        console.log('Email: ' + profile.getEmail()); // This is null if the 'email' scope is not present.
        
        // You can also send the ID token to your server for further processing
        var id_token = googleUser.getAuthResponse().id_token;
        console.log('ID Token: ' + id_token);
      }

      function signOut() {
        var auth2 = gapi.auth2.getAuthInstance();
        auth2.signOut().then(function () {
          console.log('User signed out.');
        });
      }
    </script>
</head>
<body>
    
<header>
    <nav>
        <!-- Mobile-Specific Elements -->
        <div class="mobile-nav">
            <!-- Hamburger Menu Icon -->
            <div class="hamburger" onclick="toggleNav()">☰</div>
            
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

<main class="main-content">
    <!-- Events Near You Section -->
    <section class="events-section">
        <h1>Events Near You</h1>
        <div class="events-container">
            <?php
            // Fetch the top 3 events near the user
            $eventsQuery = "
                SELECT e.eventID, e.eventName, e.eventDate, e.eventTime, l.name AS locationName, l.addressID
                FROM Event e
                JOIN Location l ON e.locationID = l.locationID
                ORDER BY e.eventDate ASC
                LIMIT 3;
            ";
            $eventsResult = mysqli_query($con, $eventsQuery);
            $events = mysqli_fetch_all($eventsResult, MYSQLI_ASSOC);

            foreach ($events as $event):
                $eventDate = date("F j, Y", strtotime($event['eventDate']));
                $eventTime = date("g:i A", strtotime($event['eventTime']));
            ?>
                <div class="event-card">
                    <img src="Images/Events/eventPlaceholder.jpg" alt="Event Image" class="event-image">
                    <div class="event-details">
                        <h2><?php echo htmlspecialchars($event['eventName']); ?></h2>
                        <p><?php echo htmlspecialchars("$eventDate at $eventTime"); ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <a href="events.php" class="see-more-button">See More Events</a>
    </section>

    <!-- Connect with Trainers and Teams Section -->
    <section class="trainers-section">
        <div class="trainers-text">
            <h1>Connect with Trainers and Teams</h1>
        </div>
        <div class="trainers-container">
            <?php
            // Fetch 2-3 trainers or teams
            $trainersQuery = "
                SELECT u.userID, u.firstName, u.lastName, u.profilePicture
                FROM User u
                WHERE u.userTypeID = 2 -- Assuming userTypeID 2 is for trainers
                LIMIT 3;
            ";
            $trainersResult = mysqli_query($con, $trainersQuery);
            $trainers = mysqli_fetch_all($trainersResult, MYSQLI_ASSOC);

            foreach ($trainers as $trainer):
            ?>
                <div class="trainer-card">
                    <img src="<?php echo htmlspecialchars($trainer['profilePicture'] ?? 'Images/Icons/profileIcon.svg'); ?>" alt="Profile Picture" class="trainer-image">
                    <div class="trainer-details">
                        <h2><?php echo htmlspecialchars($trainer['firstName'] . ' ' . $trainer['lastName']); ?></h2>
                    </div>
                    <a href="viewProfile.php?userID=<?php echo $trainer['userID']; ?>" class="trainer-arrow">&#8594;</a>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Busy Courts Near You Section -->
    <section class="courts-section">
        <h1>Busy Courts Near You</h1>
        <div class="courts-grid">
            <?php
            // Fetch the top 4 courts with the most players
            $courtsQuery = "
                SELECT c.courtID, c.name, a.street, a.city, a.state, a.zip, COUNT(ap.userID) AS playerCount
                FROM Court c
                JOIN Address a ON c.addressID = a.addressID
                LEFT JOIN ActivePlayers ap ON c.courtID = ap.courtID
                GROUP BY c.courtID
                ORDER BY playerCount DESC
                LIMIT 4;
            ";
            $courtsResult = mysqli_query($con, $courtsQuery);
            $courts = mysqli_fetch_all($courtsResult, MYSQLI_ASSOC);

            foreach ($courts as $court):
                $fullAddress = htmlspecialchars("{$court['street']}, {$court['city']}, {$court['state']} {$court['zip']}");
            ?>
                <div class="court-card">
                    <img src="Images/Courts/courtPlaceholder.jpg" alt="Court Image" class="court-image">
                    <div class="court-banner">
                        <h2><?php echo htmlspecialchars($court['name']); ?></h2>
                        <p><?php echo $fullAddress; ?></p>
                        <p><strong>Players:</strong> <?php echo $court['playerCount']; ?></p>
                    </div>
                </div>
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
</body>
</html>