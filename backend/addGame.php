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

// Handle adding a new game
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["addGame"])) {
    // Collect form data
    $gameType = $_POST['gameType'];
    $gameDate = $_POST['gameDate'];
    $locationID = $_POST['locationID'];
    $teamID = $_POST['teamID'] ?? null;
    $eventID = $_POST['eventID'] ?? null;
    $invitedUsers = $_POST['invitedUsers'] ?? [];

    // Insert game into Game table
    $insertGameSql = "INSERT INTO Game (gameType, date, locationID, teamID, eventID, createdBy, createdAt)
                      VALUES (?, ?, ?, ?, ?, ?, NOW())";
    $stmt = mysqli_prepare($con, $insertGameSql);
    mysqli_stmt_bind_param($stmt, "ssiiii", $gameType, $gameDate, $locationID, $teamID, $eventID, $loggedInUserID);
    mysqli_stmt_execute($stmt);
    $gameID = mysqli_insert_id($con); // Get the auto-generated gameID
    mysqli_stmt_close($stmt);

    // Insert invitations into GamePlayers table
    foreach ($invitedUsers as $invitedUserID) {
        $insertInviteSql = "INSERT INTO GamePlayers (gameID, userID, status)
                            VALUES (?, ?, 'invited')";
        $stmt = mysqli_prepare($con, $insertInviteSql);
        mysqli_stmt_bind_param($stmt, "ii", $gameID, $invitedUserID);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }

    // Redirect to the game stats page
    header("Location: gameStats.php?gameID=$gameID");
    exit();
}

// Close the database connection
mysqli_close($con);
