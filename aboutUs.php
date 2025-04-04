<?php
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us</title>
    <link rel="icon" type="image/x-icon" href="Images\Icons\hoopHubBallLogo.svg">
    <link rel="apple-touch-icon" href="Images\Icons\HoopHubBallIphoneIcon.png">
    <link rel="stylesheet" href="styles.css">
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
    <main class="main-content">
        <section class="values">
            <h2>Our Values</h2>
            <p>At Hoop Hub, we believe in the power of basketball to bring people together, foster community, and promote a healthy, active lifestyle. Our mission is to enhance the entire process of
                coordinating basketball games, making it easier for players, coaches, and enthusiasts to connect and engage in the sport they love. We value community, striving to create a platform
                where everyone, from beginners to seasoned players, can find and join games, connect with local talent, and discover the best courts and facilities. We are committed to inclusivity,
                ensuring that our platform is accessible and welcoming to all, regardless of skill level or background. Innovation drives us to continuously improve our features, providing seamless
                coordination and communication tools that simplify the logistics of organizing games. At Hoop Hub, we are passionate about empowerment, giving our users the resources and opportunities
                to grow, compete, and enjoy the game of basketball to its fullest. Join us in building a vibrant, connected basketball community where every game is just a click away.</p>
        </section>
        <section class="team-display">
            <h2>Meet the Team</h2>
            <div class="team-profiles">
                <div class="profile">
                    <img src="Images/Team/reecepfp.jpg" alt="Team Member 1">
                    <h3>Reece Denning</h3>
                    <p>Indiana University Informatics Student</p>
                    <p>Reece is a senior at Indiana University studying informatics with a cognate in business. Reece has played the role of UX designer and data analyst in the Hoop Hub project. With a background in playing basketball and a passion for using technology to foster community connections, he has been instrumental in shaping Hoop Hub's user-friendly interface and data-driven features.
                        Reece's contributions include conducting in-depth user research through surveys and interviews, analyzing patterns in basketball community behavior, and translating insights into actionable design elements. He is committed to creating a platform that empowers players to connect, compete, and thrive on and off the court.
                        Driven by a belief in the transformative power of sports to unite people, Reece is passionate about enhancing the basketball experience for everyone. He is dedicated to ensuring Hoop Hub becomes the go-to hub for players of all levels, promoting inclusivity, accessibility, and engagement within the basketball community. </p>
                </div>
                <div class="profile">
                    <img src="Images/Team/Josh_Photo.jpg" alt="Team Member 2">
                    <h3>Josh Evans</h3>
                    <p>Indiana University Informatics Student</p>
                    <p>Josh is a senior at Indiana University studying informatics. Passionate about basketball and technology,
                        Josh focuses on his user-focused design skills and technical coding skills to ensure the platform is intuitive and user-friendly.
                        With a commitment to solving real-world challenges, Josh brings a creative and collaborative mindset to the team.
                        This project represents an opportunity for him to help enhance the basketball experience while strengthening connections within the community.</p>
                </div>
                <div class="profile">
                    <img src="Images/Team/ethan_photo.png" alt="Team Member 3">
                    <h3>Ethan Butler</h3>
                    <p>Indiana University Informatics Student</p>
                    <p>Ethan Butler is a senior at Indiana University majoring in Informatics. Ethan has many passions, one of them being the sport of basketball because it instills competitiveness and helps build social ocnnections through it's players.
                        Along with this, he's passionate about technology and its potential to transform lives. Ethan focuses on blending his creative design skills with high-functioning coding to create a platform that is both intuitive and impactful for the basketball community. Ethan's strengths include creativity, collaboration, and a deep understanding of user needs.
                        This project represents an opportunity for him to address a real-world challenge for basketball players everywhere, while fostering stronger connections within the community.</p>
                </div>
                <div class="profile">
                    <img src="Images/Team/banksPhoto.jpg" alt="Team Member 4">
                    <h3>Banks Nicholson</h3>
                    <p>Indiana University Informatics Student</p>
                    <p>Banks is a Senior at the Luddy school studying Informatics with a Business minor. When given the oppourtunity to develop and create apps, sites, or other
                        projects Banks enjoys the entire process and excels at the design and organizational process. Leadership and communication are two strengths that come naturally
                        and are strengths which Banks has developed and made great use of during his years here at IU. Outside of classes Banks loves to cook all kinds of food and prioritizes
                        a healthy diet and lifestyle. A very important part of that is having a balance. Life is too short to be too absorbed in one channel of your life, enjoy each moment! Besides
                        cooking, activities like weightlifting, basketball, DJing, and cosmology are all hobbies Banks enjoys. Due to the exemplary work stadards Banks holds, Banks's unique background
                        in basketball, visionary design, and coding experience at Luddy, he makes an excellent addition to this dedicated team focused on enhacing the basketball experience.

                    </p>
                </div>
            </div>
        </section>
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