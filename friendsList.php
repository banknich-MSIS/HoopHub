<?php
session_start();

if (isset($_GET['success'])) {
    $message = match ($_GET['success']) {
        'accepted' => 'Friend request accepted!',
        'declined' => 'Friend request declined.',
        'removed' => 'Friend removed.',
        default => 'Action completed successfully.'
    };
    echo "<div class='success-message'>$message</div>";
}

if (isset($_GET['error'])) {
    echo "<div class='error-message'>Error processing your request.</div>";
}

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
                                <button name="action" value="accept">Accept</button>
                                <button name="action" value="decline">Decline</button>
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
                                <button name="action" value="cancel">Remove</button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </main>


    <div id="removeFriendPopup" class="popup">
        <div class="popup-content">
            <span class="close">&times;</span>
            <p>Are you sure you want to remove this user as a friend?</p>
            <div class="popup-buttons">
                <button id="confirmRemoveBtn">Yes</button>
                <button onclick="closePopup(document.getElementById('removeFriendPopup'))">Cancel</button>
            </div>
        </div>
    </div>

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
            const popupOverlay = document.getElementById("popupOverlay");
            const loginPopup = document.getElementById("loginPopup");
            const signupPopup = document.getElementById("signupPopup");
            let userIDToRemove = 0;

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

            document.addEventListener("click", function(event) {
                console.log("Click detected on:", event.target); // Debugging

                if (event.target.classList.contains("close")) {
                    const popup = event.target.closest(".popup");
                    console.log("Closing popup:", popupElement);
                    console.log("Overlay is:", popupOverlay);

                    console.log("Close clicked, found popup:", popup); // Debugging

                    if (popup) {
                        closePopup(popup);
                    } else {
                        console.warn("No .popup parent found for this .close element!");
                    }
                }
            });



            document.getElementById("signupButton")?.addEventListener("click", function() {
                openPopup(signupPopup);
            });

            document.getElementById("loginButton")?.addEventListener("click", function() {
                openPopup(loginPopup);
            });

            document.getElementById("loginPrompt")?.addEventListener("click", function() {
                openPopup(loginPopup);
            });

            popupOverlay.addEventListener("click", function() {
                document.querySelectorAll(".popup").forEach(popup => {
                    popup.style.display = "none";
                });
                popupOverlay.style.display = "none";
            });

            function confirmRemove(userID) {
                userIDToRemove = userID;
                document.getElementById("removeFriendPopup").style.display = "block";
            }

            function closePopup() {
                document.getElementById("removeFriendPopup").style.display = "none";
            }

            document.getElementById("confirmRemoveBtn").addEventListener("click", function() {
                window.location.href = "friendsList.php?removeFriend=" + userIDToRemove;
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
        });
    </script>
</body>

</html>