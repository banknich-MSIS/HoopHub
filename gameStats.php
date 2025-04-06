<?php
session_start();

// Check if the user is logged in
if (!isset($_SESSION['user']['userID'])) {
    header('Content-Type: application/json');
    echo json_encode(["success" => false, "message" => "You must be logged in to view game stats."]);
    exit();
}

// Validate user session
$loggedInUserID = $_SESSION['user']['userID'] ?? null;
if (!$loggedInUserID || !is_numeric($loggedInUserID)) {
    die("Error: Invalid user session.");
}

// Connect to the database
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die("Couldn't connect to database: " . mysqli_connect_error());
}

// Get and validate game ID
$gameID = filter_input(INPUT_GET, 'gameID', FILTER_VALIDATE_INT);
if (!$gameID || $gameID < 1) {
    die("Error: Invalid game ID.");
}

// Fetch game details with court information
$gameQuery = "SELECT g.*, c.name AS courtName, 
              CONCAT(a.street, ', ', a.city, ', ', a.state, ' ', a.zip) AS courtAddress,
              t.teamName, e.eventName
              FROM Game g
              LEFT JOIN Court c ON g.courtID = c.courtID
              LEFT JOIN Address a ON c.addressID = a.addressID
              LEFT JOIN Team t ON g.teamID = t.teamID
              LEFT JOIN Event e ON g.eventID = e.eventID
              WHERE g.gameID = ?";
$stmt = mysqli_prepare($con, $gameQuery);
mysqli_stmt_bind_param($stmt, "i", $gameID);
mysqli_stmt_execute($stmt);
$gameResult = mysqli_stmt_get_result($stmt);
$game = mysqli_fetch_assoc($gameResult);
mysqli_stmt_close($stmt);

if (!$game) {
    die("Error: Game not found.");
}

// Fetch player stats for the game with calculated FG% and 3P%
$statsQuery = "SELECT ps.*, u.userName,
               ROUND(IFNULL(ps.fieldGoalsMade / NULLIF(ps.fieldGoalAttempts, 0), 3) AS fgPercentage,
               ROUND(IFNULL(ps.threePointsMade / NULLIF(ps.threePointAttempts, 0), 3) AS threePointPercentage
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

// Check if current user can add stats
$canAddStats = false;
$userStats = null;
foreach ($invitedPlayers as $player) {
    if ($player['userID'] == $loggedInUserID && $player['status'] === 'Accepted') {
        $canAddStats = true;
        // Check if stats already exist
        foreach ($stats as $stat) {
            if ($stat['userID'] == $loggedInUserID) {
                $userStats = $stat;
                $canAddStats = false;
                break;
            }
        }
        break;
    }
}

mysqli_close($con);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Game Stats</title>
    <link rel="icon" type="image/x-icon" href="Images/Icons/hoopHubBallLogo.svg">
    <link rel="apple-touch-icon" href="Images/Icons/HoopHubBallIphoneIcon.png">
    <link href="styles.css" rel="stylesheet">
    <style>
        .stats-table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
            font-size: 0.9em;
        }

        .stats-table th,
        .stats-table td {
            padding: 8px 12px;
            text-align: center;
            border: 1px solid #ddd;
        }

        .stats-table th {
            background-color: #f2f2f2;
            font-weight: bold;
        }

        .stats-table tr:nth-child(even) {
            background-color: #f9f9f9;
        }

        .stats-table tr:hover {
            background-color: #f1f1f1;
        }

        .highlight {
            font-weight: bold;
            color: #AA3509;
        }

        .stat-form {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin-top: 30px;
        }

        .stat-form .form-field {
            margin-bottom: 10px;
        }

        .stat-form label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
        }

        .stat-form input {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }

        .full-width {
            grid-column: 1 / -1;
        }
    </style>
</head>

<body>
    <header>
        <!-- Include your header/navigation code here -->
    </header>

    <main class="main-content-add">
        <section class="form-section">
            <h2 class="add-h2">Game Stats</h2>
            <div class="form-wrapper">
                <!-- Game Details Section -->
                <div class="game-details">
                    <h3>Game Details</h3>
                    <p><strong>Type:</strong> <?= htmlspecialchars($game['gameType']) ?></p>
                    <p><strong>Date:</strong> <?= htmlspecialchars($game['date']) ?></p>
                    <p><strong>Court:</strong> <?= htmlspecialchars($game['courtName']) ?></p>
                    <p><strong>Address:</strong> <?= htmlspecialchars($game['courtAddress']) ?></p>
                    <?php if ($game['teamName']): ?>
                        <p><strong>Team:</strong> <?= htmlspecialchars($game['teamName']) ?></p>
                    <?php endif; ?>
                    <?php if ($game['eventName']): ?>
                        <p><strong>Event:</strong> <?= htmlspecialchars($game['eventName']) ?></p>
                    <?php endif; ?>
                </div>

                <!-- Player Attendance Section -->
                <div class="attendance-section">
                    <h3>Player Attendance</h3>
                    <table class="stats-table">
                        <thead>
                            <tr>
                                <th>Player</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($invitedPlayers as $player): ?>
                                <tr>
                                    <td><?= htmlspecialchars($player['userName']) ?></td>
                                    <td><?= htmlspecialchars($player['status']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Player Stats Section -->
                <div class="stats-section">
                    <h3>Player Statistics</h3>
                    <?php if (empty($stats)): ?>
                        <p>No statistics recorded for this game yet.</p>
                    <?php else: ?>
                        <table class="stats-table">
                            <thead>
                                <tr>
                                    <th>Player</th>
                                    <th>PTS</th>
                                    <th>REB</th>
                                    <th>AST</th>
                                    <th>STL</th>
                                    <th>BLK</th>
                                    <th>TO</th>
                                    <th>MIN</th>
                                    <th>FG%</th>
                                    <th>3P%</th>
                                    <th>FGM/A</th>
                                    <th>3PM/A</th>
                                    <th>FTM/A</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($stats as $stat): ?>
                                    <tr <?= $stat['userID'] == $loggedInUserID ? 'class="highlight"' : '' ?>>
                                        <td><?= htmlspecialchars($stat['userName']) ?></td>
                                        <td><?= htmlspecialchars($stat['points']) ?></td>
                                        <td><?= htmlspecialchars($stat['rebounds']) ?></td>
                                        <td><?= htmlspecialchars($stat['assists']) ?></td>
                                        <td><?= htmlspecialchars($stat['steals']) ?></td>
                                        <td><?= htmlspecialchars($stat['blocks']) ?></td>
                                        <td><?= htmlspecialchars($stat['turnovers']) ?></td>
                                        <td><?= htmlspecialchars($stat['minutesPlayed']) ?></td>
                                        <td><?= $stat['fgPercentage'] ? (floatval($stat['fgPercentage']) * 100) . '%' : '-' ?></td>
                                        <td><?= $stat['threePointPercentage'] ? (floatval($stat['threePointPercentage']) * 100) . '%' : '-' ?></td>
                                        <td><?= htmlspecialchars($stat['fieldGoalsMade']) ?>/<?= htmlspecialchars($stat['fieldGoalAttempts']) ?></td>
                                        <td><?= htmlspecialchars($stat['threePointsMade']) ?>/<?= htmlspecialchars($stat['threePointAttempts']) ?></td>
                                        <td><?= htmlspecialchars($stat['freeThrowsMade']) ?>/<?= htmlspecialchars($stat['freeThrowAttempts']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>

                <!-- Add Stats Form (only show if user can add stats) -->
                <?php if ($canAddStats): ?>
                    <div class="add-stats-form">
                        <h3>Add Your Stats</h3>
                        <form method="post" action="/addPlayerStats.php" class="stat-form">
                            <input type="hidden" name="gameID" value="<?= $gameID ?>">
                            <input type="hidden" name="userID" value="<?= $loggedInUserID ?>">

                            <div class="form-field">
                                <label for="points">Points</label>
                                <input type="number" name="points" id="points" min="0" max="100" required>
                            </div>

                            <div class="form-field">
                                <label for="rebounds">Rebounds</label>
                                <input type="number" name="rebounds" id="rebounds" min="0" max="50" required>
                            </div>

                            <div class="form-field">
                                <label for="assists">Assists</label>
                                <input type="number" name="assists" id="assists" min="0" max="30" required>
                            </div>

                            <div class="form-field">
                                <label for="steals">Steals</label>
                                <input type="number" name="steals" id="steals" min="0" max="15" required>
                            </div>

                            <div class="form-field">
                                <label for="blocks">Blocks</label>
                                <input type="number" name="blocks" id="blocks" min="0" max="15" required>
                            </div>

                            <div class="form-field">
                                <label for="turnovers">Turnovers</label>
                                <input type="number" name="turnovers" id="turnovers" min="0" max="15" required>
                            </div>

                            <div class="form-field">
                                <label for="minutesPlayed">Minutes Played</label>
                                <input type="number" name="minutesPlayed" id="minutesPlayed" min="0" max="48" required>
                            </div>

                            <div class="form-field">
                                <label for="fieldGoalAttempts">FG Attempts</label>
                                <input type="number" name="fieldGoalAttempts" id="fieldGoalAttempts" min="0" max="50" required>
                            </div>

                            <div class="form-field">
                                <label for="fieldGoalsMade">FG Made</label>
                                <input type="number" name="fieldGoalsMade" id="fieldGoalsMade" min="0" max="50" required>
                            </div>

                            <div class="form-field">
                                <label for="threePointAttempts">3PT Attempts</label>
                                <input type="number" name="threePointAttempts" id="threePointAttempts" min="0" max="30" required>
                            </div>

                            <div class="form-field">
                                <label for="threePointsMade">3PT Made</label>
                                <input type="number" name="threePointsMade" id="threePointsMade" min="0" max="30" required>
                            </div>

                            <div class="form-field">
                                <label for="freeThrowAttempts">FT Attempts</label>
                                <input type="number" name="freeThrowAttempts" id="freeThrowAttempts" min="0" max="30" required>
                            </div>

                            <div class="form-field">
                                <label for="freeThrowsMade">FT Made</label>
                                <input type="number" name="freeThrowsMade" id="freeThrowsMade" min="0" max="30" required>
                            </div>

                            <div class="form-field full-width">
                                <input type="submit" name="addPlayerStats" value="Submit Stats" class="cta-button">
                            </div>
                        </form>
                    </div>
                <?php elseif ($userStats): ?>
                    <div class="user-stats-notice">
                        <p>You've already submitted stats for this game.</p>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <footer>
        <!-- Include your footer code here -->
    </footer>
</body>

</html>