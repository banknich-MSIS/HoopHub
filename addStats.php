<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php"); // Redirect to login if not logged in
    exit();
}

// Ensure user session contains userID
$loggedInUserID = $_SESSION['user']['userID'] ?? null;
if (!$loggedInUserID) {
    die("Error: Invalid logged-in user ID.");
}

// Connect to the database
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die("Couldn't connect to database: " . mysqli_connect_error());
}

// Handle adding new game stats
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["addStats"])) {
    $points = $_POST['points'] ?? 0;
    $rebounds = $_POST['rebounds'] ?? 0;
    $assists = $_POST['assists'] ?? 0;
    $steals = $_POST['steals'] ?? 0;
    $blocks = $_POST['blocks'] ?? 0;
    $turnovers = $_POST['turnovers'] ?? 0;
    $minutesPlayed = $_POST['minutesPlayed'] ?? 0;

    // Insert the new game stats into the PlayerStat table
    $insertSql = "INSERT INTO PlayerStat (userID, points, rebounds, assists, steals, blocks, turnovers, minutesPlayed)
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($con, $insertSql);
    mysqli_stmt_bind_param($stmt, "iiiiiiii", $loggedInUserID, $points, $rebounds, $assists, $steals, $blocks, $turnovers, $minutesPlayed);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    // Redirect back to the profile page after adding stats
    header("Location: myProfile.php");
    exit();
}

// Close the database connection
mysqli_close($con);
?>

<main class="main-content">
    <section class="form-section">
        <h2>Add Game Stats</h2>
        <div class="add-stats-form-container"> <!-- Unique class for this page -->
            <form method="post" action="addStats.php">
                <div class="form-field">
                    <label for="points">Points Scored: <span style="color:red">*</span></label>
                    <input type="number" name="points" id="points" required min="0">
                </div>
                <div class="form-field">
                    <label for="assists">Assists: <span style="color:red">*</span></label>
                    <input type="number" name="assists" id="assists" required min="0">
                </div>
                <div class="form-field">
                    <label for="rebounds">Rebounds: <span style="color:red">*</span></label>
                    <input type="number" name="rebounds" id="rebounds" required min="0">
                </div>
                <div class="form-field">
                    <label for="turnovers">Turnovers: <span style="color:red">*</span></label>
                    <input type="number" name="turnovers" id="turnovers" required min="0">
                </div>
                <div class="form-field">
                    <label for="steals">Steals: <span style="color:red">*</span></label>
                    <input type="number" name="steals" id="steals" required min="0">
                </div>
                <div class="form-field">
                    <label for="blocks">Blocks: <span style="color:red">*</span></label>
                    <input type="number" name="blocks" id="blocks" required min="0">
                </div>
                
                <!-- Submit Button -->
                <div class="form-field">
                    <input type="submit" value="Add Stats" class="cta-button">
                </div>
            </form>
        </div>
    </section>
    <div class="banner"></div>
</main>
<footer>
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

