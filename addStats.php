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
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $points = filter_var($_POST['points'], FILTER_VALIDATE_INT) ?? 0;
    $rebounds = filter_var($_POST['rebounds'], FILTER_VALIDATE_INT) ?? 0;
    $assists = filter_var($_POST['assists'], FILTER_VALIDATE_INT) ?? 0;
    $steals = filter_var($_POST['steals'], FILTER_VALIDATE_INT) ?? 0;
    $blocks = filter_var($_POST['blocks'], FILTER_VALIDATE_INT) ?? 0;
    $turnovers = filter_var($_POST['turnovers'], FILTER_VALIDATE_INT) ?? 0;
    $minutesPlayed = filter_var($_POST['minutesPlayed'], FILTER_VALIDATE_INT) ?? 0;

    // Insert the new game stats into the PlayerStat table
    $insertSql = "INSERT INTO PlayerStat (userID, points, rebounds, assists, steals, blocks, turnovers, minutesPlayed)
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($con, $insertSql);
    mysqli_stmt_bind_param($stmt, "iiiiiiii", $loggedInUserID, $points, $rebounds, $assists, $steals, $blocks, $turnovers, $minutesPlayed);
    
    if (!mysqli_stmt_execute($stmt)) {
        die('Error executing query: ' . mysqli_error($con));
    }

    mysqli_stmt_close($stmt);

    // Redirect back to the profile page after adding stats
    header("Location: myProfile.php");
    exit();
}

// Close the database connection
mysqli_close($con);
?>

<main>
    <section class="form-section">
        <h2>Add Game Stats</h2>
        <div class="add-stats-form-container">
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
</main>
