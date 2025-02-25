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
    <title>Add New Stats</title>
</head>
<body>
    <h2>Add New Game Stats</h2>
    <form method="POST" action="addStats.php">
        <label for="points">Points:</label>
        <input type="number" name="points" id="points" required><br>

        <label for="rebounds">Rebounds:</label>
        <input type="number" name="rebounds" id="rebounds" required><br>

        <label for="assists">Assists:</label>
        <input type="number" name="assists" id="assists" required><br>

        <label for="steals">Steals:</label>
        <input type="number" name="steals" id="steals" required><br>

        <label for="blocks">Blocks:</label>
        <input type="number" name="blocks" id="blocks" required><br>

        <label for="turnovers">Turnovers:</label>
        <input type="number" name="turnovers" id="turnovers" required><br>

        <label for="minutesPlayed">Minutes Played:</label>
        <input type="number" name="minutesPlayed" id="minutesPlayed" required><br>

        <button type="submit" name="addStats">Add Stats</button>
    </form>
</body>
</html>
