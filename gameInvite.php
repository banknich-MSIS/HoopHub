<?php
session_start();


// Check if the user is logged in if not terminates.
if (!isset($_SESSION['user']['userID'])) {
    // Return a JSON response instead of redirecting
    header('Content-Type: application/json');
    echo json_encode(["success" => false, "message" => "You must be logged in to submit a game invite."]);
    exit();
}
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Ensure user session contains userID
$senderID = null;

if (is_array($_SESSION['user']) && isset($_SESSION['user']['userID'])) {
    $senderID = intval($_SESSION['user']['userID']);
} elseif (is_numeric($_SESSION['user'])) {
    $senderID = intval($_SESSION['user']);
} elseif (is_string($_SESSION['user']) && filter_var($_SESSION['user'], FILTER_VALIDATE_EMAIL)) {
    // Getting userID using email if only email is stored
    $con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
    if (!$con) {
        die("Database Connection Error: " . mysqli_connect_error());
    }

    $sql = "SELECT userID FROM User WHERE email = ?";
    $stmt = mysqli_prepare($con, $sql);
    mysqli_stmt_bind_param($stmt, "s", $_SESSION['user']);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $userData = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    if ($userData) {
        $senderID = intval($userData['userID']);
        $_SESSION['user'] = ['userID' => $senderID];
    } else {
        die("Error: No user found with this email.");
    }
} else {
    die("Session error: Invalid session format.");
}

if (!$senderID) {
    die("Error: Invalid user session.");
}

// Database connection
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die("Couldn't connect to database: " . mysqli_connect_error());
}

// Initialize message variable
$message = "";

// Handle game invite form submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['sendInvite'])) {
    $receiverID = isset($_POST['receiverID']) ? intval($_POST['receiverID']) : 0;
    $note = isset($_POST['note']) ? trim($_POST['note']) : "";
    $inviteDate = isset($_POST['inviteDate']) ? $_POST['inviteDate'] : null;
    $inviteTime = isset($_POST['inviteTime']) ? $_POST['inviteTime'] : null;

    if ($receiverID == 0 || empty($note) || empty($inviteDate) || empty($inviteTime)) {
        $message = "<p class='error'>Please select a friend, enter game details, and choose a date & time.</p>";
    } else {
        $sql = "INSERT INTO Invite (senderID, receiverID, type, inviteDate, inviteTime, sent, status, note) 
                VALUES (?, ?, 'Game', ?, ?, NOW(), 'pending', ?)";
        $stmt = mysqli_prepare($con, $sql);
        mysqli_stmt_bind_param($stmt, "iisss", $senderID, $receiverID, $inviteDate, $inviteTime, $note);
        if (mysqli_stmt_execute($stmt)) {
            $message = "<p class='success'>Game invite sent successfully!</p>";
        } else {
            $message = "<p class='error'>Error sending invite. Try again.</p>";
        }
        mysqli_stmt_close($stmt);
    }
}

// Fetch friends list
$friends = [];
$friendQuery = "SELECT u.userID, u.userName, u.profilePicture 
                FROM User u
                JOIN Friendship f ON (f.userID1 = u.userID OR f.userID2 = u.userID)
                WHERE (f.userID1 = ? OR f.userID2 = ?) AND f.status = 'accepted' AND u.userID != ?";
$stmt = mysqli_prepare($con, $friendQuery);
mysqli_stmt_bind_param($stmt, "iii", $senderID, $senderID, $senderID);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
while ($row = mysqli_fetch_assoc($result)) {
    $friends[] = $row;
}
mysqli_stmt_close($stmt);

// Fetch received invites
$invites = [];
$inviteQuery = "SELECT i.inviteID, u.userName, u.profilePicture, i.note, i.inviteDate, i.inviteTime, i.status
                FROM Invite i
                JOIN User u ON i.senderID = u.userID
                WHERE i.receiverID = ? AND i.type = 'Game'";
$stmt = mysqli_prepare($con, $inviteQuery);
mysqli_stmt_bind_param($stmt, "i", $senderID);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
while ($row = mysqli_fetch_assoc($result)) {
    $invites[] = $row;
}
mysqli_stmt_close($stmt);

// Fetch sent invites
$sentInvites = [];
$sentInviteQuery = "SELECT i.inviteID, u.userName, u.profilePicture, i.note, i.inviteDate, i.inviteTime, i.status 
                    FROM Invite i
                    JOIN User u ON i.receiverID = u.userID
                    WHERE i.senderID = ?";
$stmt = mysqli_prepare($con, $sentInviteQuery);
mysqli_stmt_bind_param($stmt, "i", $senderID);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
while ($row = mysqli_fetch_assoc($result)) {
    $sentInvites[] = $row;
}
mysqli_stmt_close($stmt);

// Handle accept/decline/delete actions
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action'], $_POST['inviteID'])) {
    $inviteID = intval($_POST['inviteID']);
    $action = $_POST['action'];

    if ($action === "accept") {
        $updateQuery = "UPDATE Invite SET status = 'accepted' WHERE inviteID = ?";
    } elseif ($action === "decline") {
        $updateQuery = "UPDATE Invite SET status = 'declined' WHERE inviteID = ?";
    } elseif ($action === "delete") {
        $updateQuery = "DELETE FROM Invite WHERE inviteID = ?";
    }

    $stmt = mysqli_prepare($con, $updateQuery);
    mysqli_stmt_bind_param($stmt, "i", $inviteID);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    // Redirect to refresh the page instead of using auto-reload
    header("Location: gameInvite.php");
    exit();
}

// Closing the database connection
mysqli_close($con);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hoop Hub - Game Invite</title>
    <link rel="icon" type="image/x-icon" href="Images\Icons\hoopHubBallLogo.svg">
    <link rel="apple-touch-icon" href="Images\Icons\HoopHubBallIphoneIcon.png">
    <link href="styles2.css" rel="stylesheet">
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
        <div class="game-invite-page">
            <h1>Game Invites</h1>
            <?php echo $message; ?>
            <!-- Game Invite Form -->
            <div class="invite-form">
                <h2>Create a Game Invite</h2>
                <form method="POST">
                    <label for="receiverID">Select a Friend:</label>
                    <div class="friend-list">
                        <?php if (!empty($friends)): ?>
                            <?php foreach ($friends as $friend): ?>
                                <label class="friend-row">
                                    <input type="radio" name="receiverID" value="<?php echo $friend['userID']; ?>" required>
                                    <span><?php echo htmlspecialchars($friend['userName']); ?></span>
                                </label>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p>No friends available.</p>
                        <?php endif; ?>
                    </div>

                    <label for="inviteDate">Game Date:</label>
                    <input type="date" name="inviteDate" required>

                    <label for="inviteTime">Game Time:</label>
                    <input type="time" name="inviteTime" required>

                    <label for="note">Game Details:</label>
                    <textarea name="note" required></textarea>

                    <button type="submit" name="sendInvite">Send Invite</button>
                </form>
            </div>

            <!-- Received Invites -->
            <div class="invite-list">
                <h2>Received Invites</h2>
                <?php if (!empty($invites)): ?>
                    <?php foreach ($invites as $invite): ?>
                        <div class="invite-ribbon">
                            <div class="invite-info">
                                <p><strong>Invite from:</strong> <?php echo htmlspecialchars($invite['userName']); ?></p>
                                <p><strong>Game Date:</strong> <?php echo htmlspecialchars($invite['inviteDate']); ?></p>
                                <p><strong>Game Time:</strong> <?php echo htmlspecialchars($invite['inviteTime']); ?></p>
                                <p><strong>Description:</strong> <?php echo htmlspecialchars($invite['note']); ?></p>
                            </div>

                            <div class="invite-actions">
                                <form method="POST">
                                    <input type="hidden" name="inviteID" value="<?php echo $invite['inviteID']; ?>">
                                    <?php if ($invite['status'] === 'pending'): ?>
                                        <button type="submit" name="action" value="accept" class="accept-btn">Accept</button>
                                        <button type="submit" name="action" value="decline" class="decline-btn">Decline</button>
                                    <?php else: ?>
                                        <button type="button" onclick="confirmDelete(<?php echo $invite['inviteID']; ?>)" class="delete-btn">Delete</button>
                                    <?php endif; ?>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>No pending invites.</p>
                <?php endif; ?>
            </div>

            <!-- Your Game Invites Section -->
            <div class="invite-list">
                <h2>Your Game Invites</h2>
                <?php if (!empty($sentInvites)): ?>
                    <?php foreach ($sentInvites as $invite): ?>
                        <div class="invite-ribbon">
                            <div class="invite-info">
                                <p><strong>Invite to:</strong> <?php echo htmlspecialchars($invite['userName']); ?></p>
                                <p><strong>Game Date:</strong> <?php echo htmlspecialchars($invite['inviteDate']); ?></p>
                                <p><strong>Game Time:</strong> <?php echo htmlspecialchars($invite['inviteTime']); ?></p>
                                <p><strong>Description:</strong> <?php echo htmlspecialchars($invite['note']); ?></p>
                                <p><strong>Status:</strong>
                                    <span class="invite-status <?php echo strtolower($invite['status']); ?>">
                                        <?php echo ucfirst($invite['status']); ?>
                                    </span>
                                </p>
                            </div>

                            <div class="invite-actions">
                                <form method="POST">
                                    <input type="hidden" name="inviteID" value="<?php echo $invite['inviteID']; ?>">
                                    <button type="button" onclick="confirmDelete(<?php echo $invite['inviteID']; ?>)" class="delete-btn">Delete</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>No sent invites.</p>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Confirmation Popup for Deleting Game Invites -->
    <div id="deleteInvitePopup" class="popup">
        <p>Are you sure you want to delete this game invite?</p>
        <div class="popup-buttons">
            <button id="confirmDeleteBtn" class="popup-btn">Yes, Delete</button>
            <button onclick="closePopup()" class="popup-btn cancel-btn">Cancel</button>
        </div>
    </div>

    <script>
        let inviteIDToDelete = 0;

        function confirmDelete(inviteID) {
            inviteIDToDelete = inviteID;
            document.getElementById("deleteInvitePopup").style.display = "block";
        }

        function closePopup() {
            document.getElementById("deleteInvitePopup").style.display = "none";
        }

        document.getElementById("confirmDeleteBtn").addEventListener("click", function() {
            window.location.href = "gameInvite.php?deleteInvite=" + inviteIDToDelete;
        });
    </script>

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