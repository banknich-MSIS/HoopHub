<?php
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Partnerships</title>
    <link rel="icon" type="image/x-icon" href="Images\Icons\hoopHubBallLogo.svg">
    <link rel="apple-touch-icon" href="Images\Icons\HoopHubBallIphoneIcon.png">
    <link rel="stylesheet" href="styles.css">
    <style>
        /* General body styling */
        body {
            background-color: #fff0bf;
            margin: 0;
            padding: 0;
            font-family: Arial, sans-serif;
        }

        /* Container for the partnerships content */
        .partnerships-container {
            max-width: 800px;
            margin: 60px auto;
            padding: 20px;
            background-color: #f5f5f5;
            color: rgb(23, 22, 22);
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }

        /* Headings */
        .partnerships-container h1 {
            text-align: center;
            color: rgb(23, 22, 22);
            font-size: 2.5em;
            margin-bottom: 20px;
        }

        .partnerships-container h2 {
            font-size: 1.8em;
            margin-top: 30px;
            margin-bottom: 10px;
        }

        .partnerships-container h3 {
            font-size: 1.4em;
            margin-top: 20px;
            margin-bottom: 10px;
        }

        /* Paragraphs */
        .partnerships-container p {
            font-size: 1em;
            line-height: 1.6;
            margin-bottom: 15px;
        }

        /* Lists */
        .partnerships-container ul {
            margin-bottom: 15px;
            padding-left: 20px;
        }

        .partnerships-container ul li {
            margin-bottom: 10px;
        }

        /* Links */
        .partnerships-container a {
            color: #d35400;
            text-decoration: underline;
        }

        .partnerships-container a:hover {
            color: #a84300;
        }
    </style>
</head>
<!-- //////////////////////////////////// MOBILE NAVIGATION CODE /////////////////////////////// -->
<div class="overlay" id="overlay"></div>
<header>
    <nav>
        <!-- Mobile-Specific Elements -->
        <div class="mobile-nav">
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

<body>
    <main style="flex: 1;">
        <div class="partnerships-container">
            <h1>Partnership Opportunities</h1>

            <h2>Current Partnership Opportunities</h2>
            <p>We appreciate your interest in partnering with HoopHub! At this time, we do not have any active partnership opportunities. However, we are open to exploring new collaborations in the future.</p>

            <h2>Future Partnership Opportunities</h2>
            <p>If you are interested in partnering with us in the future, we encourage you to reach out via email at [Insert Future Email]. We will post partnership opportunities here when they become available.</p>

            <h2>Get In Touch</h2>
            <p>If you have a specific partnership idea or want to discuss potential collaborations, feel free to contact us directly. We look forward to hearing from you!</p>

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

    <script>
        /* ////////////////////////////// MOBILE NAV BAR CODE///////////////////////////////// */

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