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

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Game Stats</title>
    <link rel="icon" type="image/x-icon" href="Images/HoopHubLogo.PNG">
    <link href="styles.css" rel="stylesheet">
</head>
<body>

    <!-- Header with Navigation -->
    <header>
        <nav>
            <ul>
            <div class="hoopHubBtn">
                <li>
                    <a href="home.php">
                        <img src="Images/HoopHubLogo.PNG" alt="HoopHub Logo">
                    </a>
                </li>
            </div>
                <li><a href="courtSearch.php">Find Courts</a></li>
                <li><a href="home.php">Community</a></li>
                <li><a href="userSearch.php">User Search</a></li>
                <li><a href="aboutUs.php">About Us</a></li>
                <li><a href="gameInvite.php">Game Invite</a></li>
                <li><a href="friendsList.php">Friends List</a></li>
            <div class="userAccountBtn">
                <li>
                    <a href="myProfile.php">
                    <img src="Images/profileIcon.svg" alt="Profile Icon">
                    </a>
                </li>
            </div>
            </ul>
        </nav>
    </header>

    <!-- Main Content for Add Stats Form -->
    <main>
        <section class="form-section">
            <h2>Add Game Stats</h2>
            <div class="form-wrapper">
                <form method="post" action="addStats.php">
                    <!-- Game Stats Fields -->
                    <div class="form-field">
                        <label for="gameDate">Game Date: <span style="color:red">*</span></label>
                        <input type="date" name="gameDate" id="gameDate" required>
                    </div>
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
    </main>

    <!-- Footer -->
    <footer>
        <p>© 2024 Hoop Hub</p>
    </footer>

</body>
</html>

