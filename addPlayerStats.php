<?php
// Enable error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
session_start();
// Check if the user is logged in if not terminates.
if (!isset($_SESSION['user']['userID'])) {
    // Return a JSON response instead of redirecting
    header('Content-Type: application/json');
    echo json_encode(["success" => false, "message" => "You must be logged in to add player stats."]);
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
// Debugging: Check if the form is being submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    echo "<pre>POST data received:\n";
    print_r($_POST);
    echo "</pre>";
}

echo "reached this point1";
// Handle adding player stats
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["addStats.php"])) {
    // Collect form data
    $gameType = $_POST['gameType'] ?? '';
    $points = $_POST['points'] ?? 0;
    $rebounds = $_POST['rebounds'] ?? 0;
    $assists = $_POST['assists'] ?? 0;
    $steals = $_POST['steals'] ?? 0;
    $blocks = $_POST['blocks'] ?? 0;
    $turnovers = $_POST['turnovers'] ?? 0;
    $minutesPlayed = $_POST['minutesPlayed'] ?? 0;
    $fieldGoalAttempts = $_POST['fieldGoalAttempts'] ?? 0;
    $fieldGoalsMade = $_POST['fieldGoalsMade'] ?? 0;
    $threePointAttempts = $_POST['threePointAttempts'] ?? 0;
    $threePointsMade = $_POST['threePointsMade'] ?? 0;
    $freeThrowAttempts = $_POST['freeThrowAttempts'] ?? 0;
    $freeThrowsMade = $_POST['freeThrowsMade'] ?? 0;
    $statDate = $_POST['statDate'] ?? date('Y-m-d');

    // Debugging: Print collected form data
    echo "<pre>Collected form data:\n";
    print_r([
        'gameType' => $gameType,
        'points' => $points,
        'rebounds' => $rebounds,
        'assists' => $assists,
        'steals' => $steals,
        'blocks' => $blocks,
        'turnovers' => $turnovers,
        'minutesPlayed' => $minutesPlayed,
        'fieldGoalAttempts' => $fieldGoalAttempts,
        'fieldGoalsMade' => $fieldGoalsMade,
        'threePointAttempts' => $threePointAttempts,
        'threePointsMade' => $threePointsMade,
        'freeThrowAttempts' => $freeThrowAttempts,
        'freeThrowsMade' => $freeThrowsMade,
        'statDate' => $statDate,
    ]);
    echo "</pre>";

    // Insert the new game stats into the PlayerStat table
    $insertSql = "INSERT INTO PlayerStat (userID, gameType, points, rebounds, assists, steals, blocks, turnovers, minutesPlayed, fieldGoalAttempts, fieldGoalsMade, threePointAttempts, threePointsMade, freeThrowAttempts, freeThrowsMade, statDate)
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($con, $insertSql);
    if (!$stmt) {
        die("Prepare failed: " . mysqli_error($con));
    }
    // Bind parameters
    mysqli_stmt_bind_param($stmt, "isiiiiiiiiiiiiiis", $loggedInUserID, $gameType, $points, $rebounds, $assists, $steals, $blocks, $turnovers, $minutesPlayed, $fieldGoalAttempts, $fieldGoalsMade, $threePointAttempts, $threePointsMade, $freeThrowAttempts, $freeThrowsMade, $statDate);
    // Execute the statement
    if (mysqli_stmt_execute($stmt)) {
        echo "<p>Stats successfully added!</p>";
    } else {
        echo "<p>Error executing statement: " . mysqli_error($con) . "</p>";
    }
    // Close the statement
    mysqli_stmt_close($stmt);
    // Redirect back to the profile page after adding stats
    header("Location: myProfile.php");
    exit();
}
// Close the database connection
mysqli_close($con);
