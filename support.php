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
        function overlayLoginSignupVisible() {
            const popupOverlay = document.getElementById("popup-overlay");
            const body = document.body;
            popupOverlay.style.display = "block"; // Show overlay
            body.classList.add("nav-open"); // Prevent scrolling
        }

        // Function to hide the overlay
        function overlayLoginSignupHidden() {
            const popupOverlay = document.getElementById("popup-overlay");
            const body = document.body;
            popupOverlay.style.display = "none"; // Hide overlay
            body.classList.remove("nav-open"); // Allow scrolling
        }

        // Function to open the login popup
        function openLoginPopup() {
            document.getElementById("loginPopup").style.display = "block";
            document.getElementById("signupPopup").style.display = "none"; // Hide signup popup
            overlayLoginSignupVisible(); // Show overlay
        }

        // Function to close the login popup
        function closeLoginPopup() {
            document.getElementById("loginPopup").style.display = "none";
            overlayLoginSignupHidden(); // Hide overlay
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

        // Add event listener to the overlay to close popups when clicking outside
        document.addEventListener("DOMContentLoaded", function() {
            const popupOverlay = document.getElementById("popup-overlay");
            const loginPopup = document.getElementById("loginPopup");
            const signupPopup = document.getElementById("signupPopup");

            // Close login popup when clicking outside
            popupOverlay.addEventListener("click", function(event) {
                if (!loginPopup.contains(event.target) && !signupPopup.contains(event.target)) {
                    closeLoginPopup();
                    closeSignupPopup();
                }
            });
        });

        // Update the "Sign Up" button in the login popup
        document.querySelector("#loginPopup .signup-prompt button").addEventListener("click", function() {
            openSignupPopup(); // Open signup popup and keep overlay visible
        });



        /* ////////////////////////////// PROCESSING CODE FOR FORMS, LOGIN REQUIRED,  ///////////////////////////////// */

        // Login Form Submission
        document.getElementById("loginForm").addEventListener("submit", function(event) {
            event.preventDefault();

            let formData = new FormData(this);

            fetch("login.php", {
                    method: "POST",
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert(data.message)
                        setTimeout(() => {
                            closeLoginPopup();
                            overlayLoginSignupHidden();
                            location.reload();
                        }, 1000);
                    } else {
                        alert(data.message)
                    }
                })
                .catch(error => console.error("Error:", error));

        });

        // Signup Form Submission
        document.getElementById("signupForm").addEventListener("submit", function(event) {
            event.preventDefault();

            let formData = new FormData(this);

            fetch("signUp.php", {
                    method: "POST",
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert(data.message)
                        setTimeout(() => {
                            closeSignupPopup();
                            overlayLoginSignupHidden();
                            openLoginPopup();
                        }, 1000);
                    } else {
                        alert(data.message)
                    }
                })
                .catch(error => console.error("Error:", error));
        });

        // Function to check if the user is logged in
        function requireLogin(callback) {
            // Check if the user is logged in (e.g., by checking a session variable or token)
            const isLoggedIn = <?php echo isset($_SESSION['user']) ? 'true' : 'false'; ?>;

            if (isLoggedIn) {
                // If logged in, execute the callback
                callback();
            } else {
                // If not logged in, show a login popup or redirect to the login page
                openLoginPopup(); // Assuming you have a function to open the login popup
            }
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
    </script>
</body>

</html>