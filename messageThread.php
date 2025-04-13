<?php
session_start();
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die("Error: Could not connect to the database.");
}

// Check if users are actually friends
$stmt = $con->prepare("SELECT 1 FROM Friendship 
                      WHERE ((userID1 = ? AND userID2 = ?) OR (userID1 = ? AND userID2 = ?))
                      AND status = 'accepted'");
$stmt->bind_param("iiii", $current_user_id, $recipient_id, $recipient_id, $current_user_id);
$stmt->execute();

if ($stmt->get_result()->num_rows === 0) {
    die("You can only message friends.");
}

// Get recipient ID from URL
$recipient_id = isset($_GET['recipient_id']) ? (int)$_GET['recipient_id'] : 0;

// Fetch recipient info
$recipient = [];
if ($recipient_id > 0) {
    $stmt = $con->prepare("SELECT userID, userName, profilePicture FROM User WHERE userID = ?");
    $stmt->bind_param("i", $recipient_id);
    $stmt->execute();
    $recipient = $stmt->get_result()->fetch_assoc();
    $recipient['profilePicture'] = $recipient['profilePicture'] ?? 'Images/Icons/blackpfp.svg';
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Message Thread | Hoop Hub</title>
    <link rel="icon" type="image/x-icon" href="Images/Icons/hoopHubBallLogo.svg">
    <link rel="apple-touch-icon" href="Images\Icons\HoopHubBallIphoneIcon.png">
    <link href="styles.css" rel="stylesheet">
    <style>
        .message-thread {
            max-width: 800px;
            margin: 20px auto;
            border: 1px solid #ddd;
            border-radius: 10px;
            overflow: hidden;
        }

        .thread-header {
            padding: 15px;
            background: #f8f9fa;
            border-bottom: 1px solid #eee;
            display: flex;
            align-items: center;
        }

        .thread-header img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            margin-right: 10px;
        }

        .messages-container {
            height: 60vh;
            overflow-y: auto;
            padding: 15px;
            background: #fafafa;
        }

        .message {
            margin-bottom: 15px;
            max-width: 70%;
            padding: 10px 15px;
            border-radius: 18px;
            position: relative;
        }

        .sent {
            background: #007bff;
            color: white;
            margin-left: auto;
            border-bottom-right-radius: 0;
        }

        .received {
            background: #e9ecef;
            margin-right: auto;
            border-bottom-left-radius: 0;
        }

        .message-input {
            display: flex;
            padding: 15px;
            background: #fff;
            border-top: 1px solid #eee;
        }

        #messageText {
            flex: 1;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 20px;
            resize: none;
        }

        #sendButton {
            margin-left: 10px;
            padding: 0 20px;
            border-radius: 20px;
        }
    </style>
</head>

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

    <div class="message-thread">
        <div class="thread-header">
            <img src="<?= htmlspecialchars($recipient['profilePicture']) ?>" alt="<?= htmlspecialchars($recipient['userName']) ?>">
            <h3><?= htmlspecialchars($recipient['userName'] ?? 'Unknown User') ?></h3>
        </div>

        <div class="messages-container" id="messagesContainer">
            <!-- Messages load here via AJAX -->
            <?php include 'fetchMessages.php'; ?>
        </div>

        <div class="message-input">
            <textarea id="messageText" placeholder="Type your message..."></textarea>
            <button id="sendButton" onclick="sendMessage()">Send</button>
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
        // Auto-refresh messages every 2 seconds
        setInterval(loadMessages, 2000);

        function loadMessages() {
            fetch(`fetchMessages.php?recipient_id=<?= $recipient_id ?>`)
                .then(response => response.text())
                .then(html => {
                    document.getElementById('messagesContainer').innerHTML = html;
                    scrollToBottom();
                });
        }

        function sendMessage() {
            const message = document.getElementById('messageText').value.trim();
            if (message === '') return;

            fetch('sendMessage.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `recipient_id=<?= $recipient_id ?>&message=${encodeURIComponent(message)}`
                })
                .then(() => {
                    document.getElementById('messageText').value = '';
                    loadMessages();
                });
        }

        function scrollToBottom() {
            const container = document.getElementById('messagesContainer');
            container.scrollTop = container.scrollHeight;
        }

        // Initial load
        document.addEventListener('DOMContentLoaded', () => {
            loadMessages();
            scrollToBottom();
        });
    </script>
</body>

</html>