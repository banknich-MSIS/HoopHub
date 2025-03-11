<?php
session_start();

// Check if the user is logged in if not terminates.
if (!isset($_SESSION['user']['userID'])) {
    // Return a JSON response instead of redirecting
    header('Content-Type: application/json');
    echo json_encode(["success" => false, "message" => "You must be logged in to submit a court addition."]);
    exit();
}

// Database connection
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die("Couldn't connect to database: " . mysqli_connect_error());
}

$errors = array();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Collect Address fields (all are required here)
    $street = mysqli_real_escape_string($con, $_POST['street']);
    $city   = mysqli_real_escape_string($con, $_POST['city']);
    $state  = mysqli_real_escape_string($con, $_POST['state']);
    $zip    = mysqli_real_escape_string($con, $_POST['zip']);

    // Validate Address fields
    if (!preg_match('/^[A-Za-z0-9\s\.\-#]+$/', $street)) {
        $errors[] = "Please enter a valid street address.";
    }
    if (!preg_match('/^[A-Za-z\s]+$/', $city)) {
        $errors[] = "City must contain only letters and spaces.";
    }
    if (!preg_match('/^[A-Za-z\s]+$/', $state)) {
        $errors[] = "State must contain only letters and spaces.";
    }
    if (!preg_match('/^\d{5}(-\d{4})?$/', $zip)) {
        $errors[] = "ZIP code must be 5 digits or 5+4 digits (e.g., 12345 or 12345-6789).";
    }

    // Collect Court fields
    $courtName         = mysqli_real_escape_string($con, $_POST['courtName']);
    $surfaceType       = mysqli_real_escape_string($con, $_POST['surfaceType']);       // Allowed: 'wooden', 'blacktop', 'other'
    $indoorOutdoor     = mysqli_real_escape_string($con, $_POST['indoorOutdoor']);     // Allowed: 'indoor', 'outdoor'
    $courtSize         = mysqli_real_escape_string($con, $_POST['courtSize']);         // Allowed: 'full', 'half', 'other'
    $lightingAvailable = mysqli_real_escape_string($con, $_POST['lightingAvailable']); // Allowed: 'none', 'some', 'full'
    $courtCondition    = mysqli_real_escape_string($con, $_POST['courtCondition']);    // Expected: Good, Fair, or Poor
    $courtCount        = mysqli_real_escape_string($con, $_POST['court-count']);       // Number of courts (e.g., 1, 1.5, 2, etc.)

    // Validate Court fields
    if (empty($courtName)) {
        $errors[] = "Court name is required.";
    }
    $allowedSurfaceTypes = ['wooden', 'blacktop', 'other'];
    if (!in_array($surfaceType, $allowedSurfaceTypes)) {
        $errors[] = "Invalid surface type.";
    }
    $allowedIndoorOutdoor = ['indoor', 'outdoor'];
    if (!in_array($indoorOutdoor, $allowedIndoorOutdoor)) {
        $errors[] = "Invalid indoor/outdoor value.";
    }
    $allowedCourtSizes = ['full', 'half', 'other'];
    if (!in_array($courtSize, $allowedCourtSizes)) {
        $errors[] = "Invalid court size.";
    }
    $allowedLighting = ['none', 'some', 'full'];
    if (!in_array($lightingAvailable, $allowedLighting)) {
        $errors[] = "Invalid lighting available.";
    }
    // Enforce that courtCondition must be either Good, Fair, or Poor (case-insensitive)
    if (!preg_match('/^(Good|Fair|Poor)$/i', $courtCondition)) {
        $errors[] = "Court condition must be 'Good', 'Fair', or 'Poor'.";
    }
    // Validate courtCount (must be a whole number or end with .5)
    if (!preg_match('/^\d+(\.5)?$/', $courtCount)) {
        $errors[] = "Number of courts must be a whole number or end with .5 (e.g., 1, 1.5, 2).";
    }

    // If no errors, proceed with inserting into the database.
    if (empty($errors)) {
        // --- Insert into Address table ---
        // addressType will default to 'Court' per the table definition.
        $addressQuery = "INSERT INTO Address (street, city, state, zip) VALUES (?, ?, ?, ?)";
        $stmt = mysqli_prepare($con, $addressQuery);
        if (!$stmt) {
            die("Prepare failed (Address): " . mysqli_error($con));
        }
        mysqli_stmt_bind_param($stmt, "ssss", $street, $city, $state, $zip);
        mysqli_stmt_execute($stmt);
        $addressID = mysqli_insert_id($con); // Retrieve the auto-generated addressID
        mysqli_stmt_close($stmt);

        // --- Insert into Court table ---
        $courtQuery = "INSERT INTO Court (name, addressID, surfaceType, indoorOutdoor, courtSize, lightingAvailable, courtCondition, courtCount) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($con, $courtQuery);
        if (!$stmt) {
            die("Prepare failed (Court): " . mysqli_error($con));
        }
        mysqli_stmt_bind_param($stmt, "sisssssd", $courtName, $addressID, $surfaceType, $indoorOutdoor, $courtSize, $lightingAvailable, $courtCondition, $courtCount);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        echo '<div id="success-message">Court Successfully Added!</div>';
        echo '<script>
                setTimeout(function() {
                    window.location.href = "courtSearch.php";
                }, 5000);
              </script>';
    } else {
        // Display errors if any validations failed.
        foreach ($errors as $error) {
            echo "<p style='color:red;'>$error</p>";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Court</title>
    <link rel="icon" type="image/x-icon" href="Images\Icons\hoopHubBallLogo.svg">
    <link rel="apple-touch-icon" href="Images\Icons\HoopHubBallIphoneIcon.png">
    <link href="styles.css" rel="stylesheet">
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

    <!-- Main content area: Form for adding a court -->
    <main class="main-content-add">
        <section class="form-section">
            <h2 class="add-h2">Add a Basketball Court</h2>
            <div class="form-wrapper">
                <form method="post" action="addCourt.php">
                    <!-- Address Fields -->
                    <div class="form-field">
                        <label for="street">Street Address<span style="color:red">*</span></label>
                        <input type="text" class="add-input" name="street" id="street" required
                            pattern="[A-Za-z0-9\s\.\-#]+"
                            title="Enter a valid street address.">
                    </div>
                    <div class="form-field">
                        <label for="city">City<span style="color:red">*</span></label>
                        <input type="text" class="add-input" name="city" id="city" required
                            pattern="[A-Za-z\s]+"
                            title="Enter only letters and spaces.">
                    </div>
                    <div class="form-field">
                        <label for="state">State<span style="color:red">*</span></label>
                        <input type="text" class="add-input" name="state" id="state" required
                            pattern="[A-Za-z\s]+"
                            title="Enter only letters and spaces.">
                    </div>

                    <div class="form-field">
                        <label for="zip">ZIP Code<span style="color:red">*</span></label>
                        <input type="text" class="add-input" name="zip" id="zip" required
                            pattern="\d{5}(-\d{4})?"
                            title="Enter a 5-digit ZIP or 5+4 digits (e.g., 12345 or 12345-6789).">
                    </div>

                    <div class="form-field">
                        <label for="courtName">Court/Facility Name<span style="color:red">*</span></label>
                        <input type="text" class="add-input" name="courtName" id="courtName" required
                            pattern="[A-Za-z0-9\s\.\-&,]+"
                            title="Enter a valid court name.">
                    </div>

                    <!-- Last 6 inputs in a 2-column grid -->
                    <div class="grid-container">
                        <div class="form-field">
                            <label for="surfaceType">Surface Type<span style="color:red">*</span></label>
                            <select class="add-select" name="surfaceType" id="surfaceType" required>
                                <option value="wooden">Wooden</option>
                                <option value="blacktop">Blacktop</option>
                                <option value="other">Other</option>
                            </select>
                        </div>

                        <div class="form-field">
                            <label for="indoorOutdoor">Indoor/Outdoor<span style="color:red">*</span></label>
                            <select class="add-select" name="indoorOutdoor" id="indoorOutdoor" required>
                                <option value="indoor">Indoor</option>
                                <option value="outdoor">Outdoor</option>
                            </select>
                        </div>

                        <div class="form-field">
                            <label for="courtSize">Court Size<span style="color:red">*</span></label>
                            <select class="add-select" name="courtSize" id="courtSize" required>
                                <option value="full">Full</option>
                                <option value="half">Half</option>
                                <option value="other">Other</option>
                            </select>
                        </div>

                        <div class="form-field">
                            <label for="lightingAvailable">Lighting Available<span style="color:red">*</span></label>
                            <select class="add-select" name="lightingAvailable" id="lightingAvailable" required>
                                <option value="none">None</option>
                                <option value="some">Some</option>
                                <option value="full">Full</option>
                            </select>
                        </div>

                        <div class="form-field">
                            <label for="courtCondition">Court Condition:</label>
                            <input type="text" class="add-input" name="courtCondition" id="courtCondition" placeholder="e.g., Good, Fair, Poor">
                        </div>

                        <div class="form-field">
                            <label for="court-count">Number of Courts<span style="color:red">*</span></label>
                            <input type="text" class="add-input" name="court-count" id="court-count" required
                                pattern="^\d+(\.5)?$"
                                title="Please enter a whole number (e.g., 1) or a number ending with .5 (e.g., 1.5)."
                                placeholder="e.g., 1, 1.5, 2">
                        </div>
                    </div>

                    <!-- Submit button -->
                    <div class="form-field">
                        <input type="submit" value="Add Court" class="cta-button">
                    </div>

                    <p style="text-align: center; font-weight: bold; padding-top: 10px;">A Hoop Hub team member will add a court photo after reviewing your court!</p>

                </form>
            </div>
        </section>
    </main>

    <footer>
        <div class="banner" style="background: var(--secondary-color);"></div>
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