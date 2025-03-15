<?php
// Start session and enable error reporting
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Database connection
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die("Couldn't connect to database: " . mysqli_connect_error());
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Support - HoopHub</title>
    <link rel="icon" type="image/x-icon" href="Images/Icons/hoopHubBallLogo.svg">
    <link rel="apple-touch-icon" href="Images/Icons/HoopHubBallIphoneIcon.png">
    <link rel="stylesheet" href="styles.css">
    <style>
        /* General body styling */
        body {
            background-color: #fff0bf;
            margin: 0;
            padding: 0;
            font-family: Arial, sans-serif;
        }

        /* Container for the support content */
        .support-container {
            max-width: 800px;
            margin: 60px auto;
            padding: 20px;
            background-color: #f5f5f5;
            color: rgb(23, 22, 22);
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }

        /* Headings */
        .support-container h1 {
            text-align: center;
            color: rgb(23, 22, 22);
            font-size: 2.5em;
            margin-bottom: 20px;
        }

        .support-container h2 {
            font-size: 1.8em;
            margin-top: 30px;
            margin-bottom: 10px;
        }

        .support-container h3 {
            font-size: 1.4em;
            margin-top: 20px;
            margin-bottom: 10px;
        }

        /* Paragraphs */
        .support-container p {
            font-size: 1em;
            line-height: 1.6;
            margin-bottom: 15px;
        }

        /* Lists */
        .support-container ul {
            margin-bottom: 15px;
            padding-left: 20px;
        }

        .support-container ul li {
            margin-bottom: 10px;
        }

        /* Links */
        .support-container a {
            color: #d35400;
            text-decoration: underline;
        }

        .support-container a:hover {
            color: #a84300;
        }

        /* Button styling */
        .support-container button {
            background-color: #d35400;
            color: white;
            border: none;
            padding: 10px 20px;
            font-size: 1em;
            border-radius: 5px;
            cursor: pointer;
            margin-top: 20px;
        }

        .support-container button:hover {
            background-color: #a84300;
        }

        /* Popup styling */
        .popup {
            display: none;
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background-color: #fff0bf;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
            z-index: 1000;
            width: 400px;
        }

        .popup h2 {
            margin-top: 0;
        }

        .popup textarea {
            width: 100%;
            height: 100px;
            margin-bottom: 15px;
            padding: 10px;
            border-radius: 5px;
            border: 1px solid #ccc;
        }

        .popup button {
            background-color: #aa3509;
            color: white;
            border: none;
            padding: 10px 20px;
            font-size: 1em;
            border-radius: 5px;
            cursor: pointer;
        }

        .popup button:hover {
            background-color: #a84300;
        }

        /* Overlay for popup */
        .overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 1001;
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

    <!-- ////////////////////////////// LOGIN AND SIGN UP CODE ///////////////////////////////// -->
    <!-- Login Popup -->
    <div id="loginPopup" class="popup">
        <div class="popup-content">
            <span class="close" onclick="closeLoginPopup();">&times;</span>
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
            <span class="close" onclick="closeSignupPopup();">&times;</span>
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
    <main>



        <div class="support-container">
            <h1>Support</h1>

            <h2>How to Find Support</h2>
            <p>If you need assistance with HoopHub, we're here to help! Below are the steps to get support:</p>
            <ul>
                <li><strong>Check the FAQs:</strong> Many common questions are answered in our <a href="#">FAQs section</a>.</li>
                <li><strong>Refer to the Terms & Conditions:</strong> For information on how support is handled, please review our <a target="_blank" href="termsAndConditions.php">Terms & Conditions</a>.</li>
                <li><strong>Submit a Support Ticket:</strong> If you can't find the answer you're looking for, you can submit a support ticket using the button below.</li>
            </ul>

            <h2>How Support is Handled</h2>
            <p>As outlined in our <a target="_blank" href="termsAndConditions.php">Terms & Conditions</a>, HoopHub provides support for the following:</p>
            <ul>
                <li>Account-related issues (e.g., login problems, account suspension).</li>
                <li>Payment disputes and refund requests (subject to review).</li>
                <li>Technical issues with the platform.</li>
                <li>General inquiries about HoopHub services.</li>
            </ul>
            <p>Please note that HoopHub does not handle disputes between users (e.g., game scheduling or missed sessions). For more details, refer to Section 20 of our <a target="_blank" href="termsAndConditions.php">Terms & Conditions</a>.</p>

            <h2>Submit a Support Ticket</h2>
            <p>If you need further assistance, please submit a support ticket. Our team will review your request and respond as soon as possible.</p>
            <button onclick="openSupportPopup()">Submit a Support Ticket</button>
        </div>

        <!-- Support Ticket Popup -->
        <div id="supportPopup" class="popup">
            <div class="popup-content">
                <span class="close" onclick="closeSupportPopup()">&times;</span>
                <h2>Submit a Support Ticket</h2>
                <form id="supportForm">
                    <textarea placeholder="Describe your issue here..." required></textarea>
                    <button type="submit">Submit</button>
                </form>
            </div>
        </div>

        <!-- Overlay for popups -->
        <div class="overlay" id="popupOverlay"></div>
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
                    <li><a target="_blank" href="termsAndConditions.php">Terms</a></li>
                    <li><a href="#">Privacy</a></li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; 2024 Hoop Hub. All rights reserved.</p>
        </div>
    </footer>

    <script>
        // Function to show the overlay
        function showOverlay() {
            document.getElementById("popupOverlay").style.display = "block";
        }

        // Function to hide the overlay
        function hideOverlay() {
            document.getElementById("popupOverlay").style.display = "none";
        }

        // Function to open the support ticket popup
        function openSupportPopup() {
            <?php if (isset($_SESSION['userID'])): ?>
                showOverlay();
                document.getElementById("supportPopup").style.display = "block";
            <?php else: ?>
                alert("You must be logged in to submit a support ticket.");
                openLoginPopup();
            <?php endif; ?>
        }

        // Function to close the support ticket popup
        function closeSupportPopup() {
            hideOverlay();
            document.getElementById("supportPopup").style.display = "none";
        }

        // Function to open the login popup
        function openLoginPopup() {
            showOverlay();
            document.getElementById("loginPopup").style.display = "block";
        }

        // Function to close the login popup
        function closeLoginPopup() {
            hideOverlay();
            document.getElementById("loginPopup").style.display = "none";
        }

        // Function to open the signup popup
        function openSignupPopup() {
            document.getElementById("signupPopup").style.display = "block";
            document.getElementById("loginPopup").style.display = "none"; // Hide login popup
            overlayLoginSignupVisible(); // Keep overlay visible
        }

        // Function to close the signup popup
        function closeSignupPopup() {
            document.getElementById("signupPopup").style.display = "none";
            overlayLoginSignupHidden(); // Hide overlay
        }

        // Handle support form submission
        document.getElementById("supportForm").addEventListener("submit", function(event) {
            event.preventDefault();
            const issueDescription = document.querySelector("#supportForm textarea").value;

            // Submit the support ticket (you can replace this with an AJAX call)
            alert("Support ticket submitted successfully!");
            closeSupportPopup();
        });

        // Close popups when clicking outside
        document.addEventListener("click", function(event) {
            const supportPopup = document.getElementById("supportPopup");
            const loginPopup = document.getElementById("loginPopup");
            const overlay = document.getElementById("popupOverlay");

            if (event.target === overlay) {
                closeSupportPopup();
                closeLoginPopup();
            }
        });
    </script>
</body>

</html>