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

                <button type="submit" id="submitLogin" class="popup-button" style="margin-top: 45px;">Login</button>
            </form>

            <div class="separator">
                <span>Don't have an account?</span>
            </div>
            <!-- New Section: Sign Up Prompt -->
            <div class="signup-prompt">
                <button id="signupButton" class="popup-button">Sign Up</button>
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

                <button type="submit" id="submitSignup" class="popup-button">Sign Up</button>
            </form>

            <div class="separator">
                <span>Already have an account?</span>
            </div>
            <div class="login-prompt">
                <button id="loginButton" class="popup-button">Login</button>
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
            <button id="openSupport">Submit a Support Ticket</button>
            <button id="openFeedback">Submit Feedback</button>
        </div>

        <!-- Support Ticket Popup -->
        <div id="supportPopup" class="popup">
            <div class="popup-content">
                <span class="close">&times;</span>
                <h2>Submit a Support Ticket</h2>
                <form id="supportForm">
                    <input type="hidden" name="type" value="support">
                    <div class="form-group">
                        <label for="supportSubject">Subject*</label>
                        <input type="text" id="supportSubject" name="subject" required>
                    </div>
                    <div class="form-group">
                        <label for="supportCategory">Category*</label>
                        <select id="supportCategory" name="category" required>
                            <option value="account">Account Issues</option>
                            <option value="technical">Technical Problems</option>
                            <option value="payment">Payment Issues</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="supportMessage">Message*</label>
                        <textarea id="supportMessage" name="message" required></textarea>
                    </div>
                    <button type="submit">Submit Ticket</button>
                </form>
            </div>
        </div>

        <!-- Feedback Popup -->
        <div id="feedbackPopup" class="popup">
            <div class="popup-content">
                <span class="close">&times;</span>
                <h2>Submit Feedback</h2>
                <form id="feedbackForm">
                    <input type="hidden" name="type" value="feedback">
                    <div class="form-group">
                        <label for="feedbackCategory">Category</label>
                        <select id="feedbackCategory" name="category">
                            <option value="suggestion">Feature Suggestion</option>
                            <option value="bug">Bug Report</option>
                            <option value="experience">User Experience</option>
                            <option value="general">General Feedback</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="feedbackMessage">Your Feedback*</label>
                        <textarea id="feedbackMessage" name="message" required></textarea>
                    </div>
                    <button type="submit">Submit Feedback</button>
                </form>
            </div>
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


    <!-- Overlay for popups -->
    <div class="overlay" id="popupOverlay"></div>
    <script>
        /* ///////////////////// ALL POPUP & FORM SUBMISSION LOGIC //////////////////// */

        document.addEventListener("DOMContentLoaded", function() {
            // Constants for DOM elements
            const popupOverlay = document.getElementById("popupOverlay");
            const loginPopup = document.getElementById("loginPopup");
            const signupPopup = document.getElementById("signupPopup");
            const supportPopup = document.getElementById("supportPopup");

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
            function openPopupAuth(popupElement) {
                requireLogin(function() {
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
                toggleOverlay(false);
                location.reload();
            });

            // Handle signup form submission
            handleFormSubmission("signupForm", "signUp.php", function() {
                closePopup(signupPopup);
                toggleOverlay(false);
                openPopup(loginPopup);
            });

            // Handle support form submission
            handleFormSubmission("supportForm", "submitRequest.php", function() {
                closePopup(supportPopup);
                toggleOverlay(false);
                alert("Support ticket submitted successfully!");
            });

            handleFormSubmission("feedbackForm", "submitRequest.php", function() {
                closePopup(feedbackPopup);
                toggleOverlay(false);
                alert("Thank you for your feedback!");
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

            // Event listeners for buttons
            document.getElementById("openSupport")?.addEventListener("click", function() {
                openPopupAuth(supportPopup); // Requires login
            });

            document.getElementById("signupButton")?.addEventListener("click", function() {
                openPopup(signupPopup); // Does not require login
            });

            document.getElementById("loginButton")?.addEventListener("click", function() {
                openPopup(loginPopup); // Opens the login popup
            });

            // Add event listener for feedback button
            document.getElementById("openFeedback")?.addEventListener("click", function() {
                openPopupAuth(feedbackPopup);
            });
        });


        /* ///////////////////////////////////////////////////////// */
    </script>
</body>

</html>