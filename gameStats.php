<?php
session_start();

// Check if the user is logged in if not terminates.
if (!isset($_SESSION['user']['userID'])) {
    // Return a JSON response instead of redirecting
    header('Content-Type: application/json');
    echo json_encode(["success" => false, "message" => "You must be logged in to view game stats."]);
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

// Get game ID from the URL
$gameID = $_GET['gameID'] ?? null;
if (!$gameID) {
    die("Error: Invalid game ID.");
}

// Fetch game details
$gameQuery = "SELECT g.*, c.name AS courtName, t.teamName, e.eventName
              FROM Game g
              LEFT JOIN Court c ON g.locationID = c.courtID
              LEFT JOIN Team t ON g.teamID = t.teamID
              LEFT JOIN Event e ON g.eventID = e.eventID
              WHERE g.gameID = ?";
$stmt = mysqli_prepare($con, $gameQuery);
mysqli_stmt_bind_param($stmt, "i", $gameID);
mysqli_stmt_execute($stmt);
$gameResult = mysqli_stmt_get_result($stmt);
$game = mysqli_fetch_assoc($gameResult);
mysqli_stmt_close($stmt);

// Fetch player stats for the game
$statsQuery = "SELECT ps.*, u.userName
               FROM PlayerStat ps
               JOIN User u ON ps.userID = u.userID
               WHERE ps.gameID = ?";
$stmt = mysqli_prepare($con, $statsQuery);
mysqli_stmt_bind_param($stmt, "i", $gameID);
mysqli_stmt_execute($stmt);
$statsResult = mysqli_stmt_get_result($stmt);
$stats = mysqli_fetch_all($statsResult, MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

// Fetch invited players and their status
$invitedPlayersQuery = "SELECT gp.*, u.userName
                        FROM GamePlayers gp
                        JOIN User u ON gp.userID = u.userID
                        WHERE gp.gameID = ?";
$stmt = mysqli_prepare($con, $invitedPlayersQuery);
mysqli_stmt_bind_param($stmt, "i", $gameID);
mysqli_stmt_execute($stmt);
$invitedPlayersResult = mysqli_stmt_get_result($stmt);
$invitedPlayers = mysqli_fetch_all($invitedPlayersResult, MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

// Close the database connection
mysqli_close($con);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Game Stats</title>
    <link rel="icon" type="image/x-icon" href="Images\Icons\hoopHubBallLogo.svg">
    <link rel="apple-touch-icon" href="Images\Icons\HoopHubBallIphoneIcon.png">
    <link href="styles2.css" rel="stylesheet">
</head>

<body>
    <header>
        <!-- Include your header/navigation code here -->
    </header>

    <main class="main-content-add">
        <section class="form-section">
            <h2 class="add-h2">Game Stats</h2>
            <div class="form-wrapper">
                <!-- Display Game Details -->
                <div>
                    <h3>Game Details</h3>
                    <p><strong>Type:</strong> <?php echo htmlspecialchars($game['gameType']); ?></p>
                    <p><strong>Date:</strong> <?php echo htmlspecialchars($game['date']); ?></p>
                    <p><strong>Location:</strong> <?php echo htmlspecialchars($game['courtName']); ?></p>
                    <?php if ($game['teamName']): ?>
                        <p><strong>Team:</strong> <?php echo htmlspecialchars($game['teamName']); ?></p>
                    <?php endif; ?>
                    <?php if ($game['eventName']): ?>
                        <p><strong>Event:</strong> <?php echo htmlspecialchars($game['eventName']); ?></p>
                    <?php endif; ?>
                </div>

                <!-- Display Invited Players -->
                <div>
                    <h3>Invited Players</h3>
                    <table>
                        <thead>
                            <tr>
                                <th>Player</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($invitedPlayers as $player): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($player['userName']); ?></td>
                                    <td><?php echo htmlspecialchars($player['status']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Display Player Stats -->
                <div>
                    <h3>Player Stats</h3>
                    <table>
                        <thead>
                            <tr>
                                <th>Player</th>
                                <th>Points</th>
                                <th>Rebounds</th>
                                <th>Assists</th>
                                <th>Steals</th>
                                <th>Blocks</th>
                                <th>Turnovers</th>
                                <th>Minutes Played</th>
                                <th>FG Attempts</th>
                                <th>FG Made</th>
                                <th>3P Attempts</th>
                                <th>3P Made</th>
                                <th>FT Attempts</th>
                                <th>FT Made</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($stats as $stat): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($stat['userName']); ?></td>
                                    <td><?php echo htmlspecialchars($stat['points']); ?></td>
                                    <td><?php echo htmlspecialchars($stat['rebounds']); ?></td>
                                    <td><?php echo htmlspecialchars($stat['assists']); ?></td>
                                    <td><?php echo htmlspecialchars($stat['steals']); ?></td>
                                    <td><?php echo htmlspecialchars($stat['blocks']); ?></td>
                                    <td><?php echo htmlspecialchars($stat['turnovers']); ?></td>
                                    <td><?php echo htmlspecialchars($stat['minutesPlayed']); ?></td>
                                    <td><?php echo htmlspecialchars($stat['fieldGoalAttempts']); ?></td>
                                    <td><?php echo htmlspecialchars($stat['fieldGoalsMade']); ?></td>
                                    <td><?php echo htmlspecialchars($stat['threePointAttempts']); ?></td>
                                    <td><?php echo htmlspecialchars($stat['threePointsMade']); ?></td>
                                    <td><?php echo htmlspecialchars($stat['freeThrowAttempts']); ?></td>
                                    <td><?php echo htmlspecialchars($stat['freeThrowsMade']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Form for Adding Player Stats -->
                <?php
                // Check if the logged-in user is invited and hasn't added stats yet
                $isInvited = false;
                $hasAddedStats = false;
                foreach ($invitedPlayers as $player) {
                    if ($player['userID'] == $loggedInUserID) {
                        $isInvited = true;
                        foreach ($stats as $stat) {
                            if ($stat['userID'] == $loggedInUserID) {
                                $hasAddedStats = true;
                                break;
                            }
                        }
                        break;
                    }
                }

                if ($isInvited && !$hasAddedStats): ?>
                    <form method="post" action="/addPlayerStats.php">
                        <input type="hidden" name="gameID" value="<?php echo $gameID; ?>">
                        <input type="hidden" name="userID" value="<?php echo $loggedInUserID; ?>">

                        <div class="form-field">
                            <label for="points">Points:</label>
                            <input type="number" name="points" id="points" min="0">
                        </div>
                        <div class="form-field">
                            <label for="rebounds">Rebounds:</label>
                            <input type="number" name="rebounds" id="rebounds" min="0">
                        </div>
                        <div class="form-field">
                            <label for="assists">Assists:</label>
                            <input type="number" name="assists" id="assists" min="0">
                        </div>
                        <div class="form-field">
                            <label for="steals">Steals:</label>
                            <input type="number" name="steals" id="steals" min="0">
                        </div>
                        <div class="form-field">
                            <label for="blocks">Blocks:</label>
                            <input type="number" name="blocks" id="blocks" min="0">
                        </div>
                        <div class="form-field">
                            <label for="turnovers">Turnovers:</label>
                            <input type="number" name="turnovers" id="turnovers" min="0">
                        </div>
                        <div class="form-field">
                            <label for="minutesPlayed">Minutes Played:</label>
                            <input type="number" name="minutesPlayed" id="minutesPlayed" min="0">
                        </div>
                        <div class="form-field">
                            <label for="fieldGoalAttempts">Field Goal Attempts:</label>
                            <input type="number" name="fieldGoalAttempts" id="fieldGoalAttempts" min="0">
                        </div>
                        <div class="form-field">
                            <label for="fieldGoalsMade">Field Goals Made:</label>
                            <input type="number" name="fieldGoalsMade" id="fieldGoalsMade" min="0">
                        </div>
                        <div class="form-field">
                            <label for="threePointAttempts">3-Point Attempts:</label>
                            <input type="number" name="threePointAttempts" id="threePointAttempts" min="0">
                        </div>
                        <div class="form-field">
                            <label for="threePointsMade">3-Points Made:</label>
                            <input type="number" name="threePointsMade" id="threePointsMade" min="0">
                        </div>
                        <div class="form-field">
                            <label for="freeThrowAttempts">Free Throw Attempts:</label>
                            <input type="number" name="freeThrowAttempts" id="freeThrowAttempts" min="0">
                        </div>
                        <div class="form-field">
                            <label for="freeThrowsMade">Free Throws Made:</label>
                            <input type="number" name="freeThrowsMade" id="freeThrowsMade" min="0">
                        </div>

                        <!-- Submit Button -->
                        <div class="form-field">
                            <input type="submit" name="addPlayerStats" value="Add Stats" class="cta-button">
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <footer>
        <!-- Include your footer code here -->
    </footer>
</body>

</html>