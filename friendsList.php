<?php
session_start();

// Check if the user is logged in
$isLoggedIn = isset($_SESSION['user']['userID']);

$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die("Error: Could not connect to the database.");
}

$myID = $isLoggedIn ? (int)$_SESSION['user']['userID'] : 0;

// Get all friendships where this user is involved if logged in
$friends = [];
$sentRequests = [];
$incomingRequests = [];
if ($isLoggedIn) {
    $query = "
        SELECT 
            u.userID,
            u.userName,
            u.profilePicture,
            f.status,
            f.userID1,
            f.userID2,
            ap.courtID,
            ap.checkInTime,
            c.name AS courtName
        FROM Friendship f
        JOIN User u ON (u.userID = IF(f.userID1 = $myID, f.userID2, f.userID1))
        LEFT JOIN ActivePlayers ap ON ap.userID = u.userID
        LEFT JOIN Court c ON ap.courtID = c.courtID
        WHERE f.userID1 = $myID OR f.userID2 = $myID
    ";

    $result = mysqli_query($con, $query);

    while ($row = mysqli_fetch_assoc($result)) {
        $friendID = $row['userID'];
        $isSender = $row['userID1'] == $myID;

        switch ($row['status']) {
            case 'accepted':
                $friends[] = $row;
                break;
            case 'pending':
                if ($isSender) {
                    $sentRequests[] = $row;
                } else {
                    $incomingRequests[] = $row;
                }
                break;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Friends List</title>
    <link rel="icon" type="image/x-icon" href="Images/Icons/hoopHubBallLogo.svg">
    <link rel="apple-touch-icon" href="Images\Icons\HoopHubBallIphoneIcon.png">
    <link href="styles.css" rel="stylesheet">
</head>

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

<body>
    <header>
        <nav>
            <!-- Mobile-Specific Elements -->
            <div class="mobile-nav">
                <div class="overlay" id="overlay"></div>
                <!-- Hamburger Menu Icon -->
                <div class="hamburger">☰</div>

                <div class="hoop-hub-text">
                    <a href="home.php"><img src="Images/Icons/hoopHubBallLogo.svg" alt="HoopHub Logo">Hoop Hub</a>
                </div>
                <div class="user-icon">
                    <a href="myProfile.php"><img src="Images/Icons/profileIcon.svg" alt="User Icon"></a>
                </div>
            </div>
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
        <h1>Friends List</h1>

        <?php if (!$isLoggedIn): ?>
            <p>You need to <a href="#" id="loginPrompt">log in</a> to view your friends and requests.</p>
        <?php else: ?>
            <div class="sidebar">
                <h3>Pending Requests</h3>
                <strong>Sent:</strong>
                <ul>
                    <?php foreach ($sentRequests as $req): ?>
                        <li><?= htmlspecialchars($req['userName']) ?> - Pending</li>
                    <?php endforeach; ?>
                </ul>

                <strong>Incoming:</strong>
                <ul>
                    <?php foreach ($incomingRequests as $req): ?>
                        <li>
                            <?= htmlspecialchars($req['userName']) ?>
                            <form action="friendAction.php" method="POST" style="display:inline;">
                                <input type="hidden" name="friendID" value="<?= $req['userID'] ?>">
                                <button type="submit" name="action" value="accept">Accept</button>
                                <button type="submit" name="action" value="decline">Decline</button>
                            </form>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <div class="main">
                <h2>Your Friends</h2>
                <div class="friend-container">
                    <?php foreach ($friends as $friend): ?>
                        <div class="card">
                            <img src="<?= htmlspecialchars($friend['profilePicture']) ?>" width="80"><br>
                            <strong><?= htmlspecialchars($friend['userName']) ?></strong><br>
                            <?php if ($friend['courtID']): ?>
                                Playing at <a href="courtDetails.php?courtID=<?= $friend['courtID'] ?>">
                                    <?= htmlspecialchars($friend['courtName']) ?>
                                </a>
                            <?php else: ?>
                                <?php
                                $lastSeen = strtotime($friend['checkInTime']);
                                if ($lastSeen) {
                                    $hoursAgo = floor((time() - $lastSeen) / 3600);
                                    echo "Last seen playing at court {$friend['courtName']} {$hoursAgo} hour(s) ago";
                                } else {
                                    echo "Offline";
                                }
                                ?>
                            <?php endif; ?>
                            <br><br>
                            <a href="viewProfile.php?userID=<?= $friend['userID'] ?>"><button>Message</button></a>
                            <form action="friendAction.php" method="POST" style="display:inline;">
                                <input type="hidden" name="friendID" value="<?= $friend['userID'] ?>">
                                <input type="hidden" name="action" value="remove">
                                <button type="submit">Remove</button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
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
            // ========== ELEMENT REFERENCES ==========
            const popupOverlay = document.getElementById("popupOverlay");
            const loginPopup = document.getElementById("loginPopup");
            const signupPopup = document.getElementById("signupPopup");
            const hamburger = document.querySelector(".hamburger");
            const navLinks = document.getElementById("nav-links");
            const navOverlay = document.getElementById("overlay");
            const header = document.querySelector("header");

            let openPopups = [];

            // ========== POPUP MANAGEMENT FUNCTIONS ==========
            function toggleOverlay() {
                popupOverlay.style.display = openPopups.length > 0 ? "block" : "none";
                document.body.classList.toggle("nav-open", openPopups.length > 0);
            }

            function openPopup(popupElement) {
                // Close all other popups first
                openPopups.forEach(popup => {
                    if (popup !== popupElement) {
                        popup.style.display = "none";
                    }
                });

                // Open the requested popup
                popupElement.style.display = "block";
                openPopups = [popupElement];
                toggleOverlay();
            }

            function closePopup(popupElement) {
                if (!popupElement) return;
                popupElement.style.display = 'none';
                openPopups = openPopups.filter(popup => popup !== popupElement);
                toggleOverlay();
            }

            function closeAllPopups() {
                document.querySelectorAll(".popup").forEach(popup => {
                    popup.style.display = "none";
                });
                openPopups = [];
                toggleOverlay();
            }

            // ========== FRIEND ACTIONS HANDLER ==========
            function handleFriendAction(event) {
                if (event.target.name !== 'action') return;

                event.preventDefault();
                const button = event.target;
                const form = button.closest('form');
                const action = button.value;

                // Debug logging
                console.log('Initiating friend action:', {
                    action: action,
                    formData: Object.fromEntries(new FormData(form))
                });

                if ((action === 'remove' || action === 'decline') &&
                    !confirm(`Are you sure you want to ${action} this friend?`)) {
                    console.log('User canceled action');
                    return;
                }

                const formData = new FormData(form);

                fetch('friendAction.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.text()) // Get response as text first
                    .then(text => {
                        console.log('Raw response:', text);
                        let data;
                        try {
                            data = JSON.parse(text); // Try to parse as JSON
                        } catch (e) {
                            throw new Error('Invalid JSON response: ' + e.message);
                        }

                        // Continue with processing the JSON data
                        if (data.success) {
                            alert(data.message);
                            if (data.debug) console.debug('Success details:', data.debug);
                            location.reload();
                        } else {
                            let errorMsg = data.message || 'Action failed';
                            if (data.debug) {
                                errorMsg += '\n\nDebug info available in console';
                                console.error('Action failed with details:', data.debug);
                            }
                            throw new Error(errorMsg);
                        }
                    })
                    .catch(error => {
                        console.error('Error processing request:', {
                            error: error,
                            stack: error.stack
                        });
                        alert(`Error: ${error.message}\nCheck console for details`);
                    });
            }

            // Initialize with debug info
            document.addEventListener('DOMContentLoaded', function() {
                console.log('Friend actions handler initialized');
                document.addEventListener('click', function(event) {
                    if (event.target.name === 'action') {
                        handleFriendAction(event);
                    }
                });
            });


            // ========== AUTH FORM HANDLER ==========
            function handleFormSubmission(formId, url, successCallback) {
                const form = document.getElementById(formId);
                if (!form) return;

                form.addEventListener("submit", function(event) {
                    event.preventDefault();
                    const formData = new FormData(form);

                    fetch(url, {
                            method: "POST",
                            body: formData,
                        })
                        .then(response => {
                            if (!response.ok) throw new Error("Network response was not ok");
                            return response.json();
                        })
                        .then(data => {
                            if (data.success) {
                                if (successCallback) successCallback(data);
                            } else {
                                throw new Error(data.message || "Action failed");
                            }
                        })
                        .catch(error => {
                            console.error("Error:", error);
                            alert(error.message || "An error occurred");
                        });
                });
            }

            // ========== NAVIGATION MENU ==========
            function setOverlayTop() {
                const headerHeight = header.offsetHeight;
                navOverlay.style.top = `${headerHeight}px`;
            }

            function toggleNav() {
                navLinks.classList.toggle("active");
                navOverlay.style.display = navLinks.classList.contains("active") ? "block" : "none";
                document.body.classList.toggle("nav-open", navLinks.classList.contains("active"));
            }

            // ========== EVENT LISTENERS ==========
            // Friend action buttons
            document.addEventListener('click', function(event) {
                if (event.target.name === 'action') {
                    handleFriendAction(event);
                }
            });

            // Navigation menu
            hamburger.addEventListener("click", function(event) {
                event.stopPropagation();
                toggleNav();
            });

            navOverlay.addEventListener("click", toggleNav);

            // Close nav when clicking outside
            document.addEventListener("click", function(event) {
                if (!navLinks.contains(event.target) && !hamburger.contains(event.target)) {
                    if (navLinks.classList.contains("active")) {
                        toggleNav();
                    }
                }
            });

            // Popup close handlers
            popupOverlay.addEventListener("click", closeAllPopups);

            document.addEventListener("click", function(event) {
                if (event.target.classList.contains("close")) {
                    const popup = event.target.closest(".popup");
                    closePopup(popup);
                }
            });

            // Auth popup triggers
            document.getElementById("signupButton")?.addEventListener("click", function() {
                openPopup(signupPopup);
            });

            document.getElementById("loginButton")?.addEventListener("click", function() {
                openPopup(loginPopup);
            });

            document.getElementById("loginPrompt")?.addEventListener("click", function(e) {
                e.preventDefault();
                openPopup(loginPopup);
            });

            // Initialize auth forms
            handleFormSubmission("loginForm", "login.php", function() {
                closePopup(loginPopup);
                location.reload();
            });

            handleFormSubmission("signupForm", "signUp.php", function() {
                closePopup(signupPopup);
                openPopup(loginPopup);
            });

            // ========== INITIAL SETUP ==========
            setOverlayTop();
            window.addEventListener("resize", setOverlayTop);
        });
    </script>
</body>

</html>