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

// Handle adding player stats
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["addPlayerStats"])) {
    $gameID = $_POST['gameID'];
    $userID = $_POST['userID'];
    $points = $_POST['points'] ?? 0;
    $rebounds = $_POST['rebounds'] ?? 0;
    $assists = $_POST['assists'] ?? 0;
    $steals = $_POST['steals'] ?? 0;
    $blocks = $_POST['blocks'] ?? 0;
    $turnovers = $_POST['turnovers'] ?? 0;
    $minutesPlayed = $_POST['minutesPlayed'] ?? 0;

    // Insert stats into PlayerStat table
    $insertStatsSql = "INSERT INTO PlayerStat (gameID, userID, points, rebounds, assists, steals, blocks, turnovers, minutesPlayed)
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($con, $insertStatsSql);
    mysqli_stmt_bind_param($stmt, "iiiiiiiii", $gameID, $userID, $points, $rebounds, $assists, $steals, $blocks, $turnovers, $minutesPlayed);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    // Redirect back to the game stats page
    header("Location: gameStats.php?gameID=$gameID");
    exit();
}

// Close the database connection
mysqli_close($con);
