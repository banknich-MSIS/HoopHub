<?php
session_start();
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die("Couldn't connect to database: " . mysqli_connect_error());
}


$courtID = $_GET['courtID'] ?? 0;

// Get all active players at this court
$query = "SELECT u.userID, u.userName, u.profilePicture, u.userTypeID, u.firstName, u.lastName, u.accountCreatedDate, 
                 t.specialty
          FROM ActivePlayers ap
          JOIN User u ON ap.userID = u.userID
          LEFT JOIN Trainer t ON u.userID = t.userID
          WHERE ap.courtID = ?";
$stmt = $con->prepare($query);
$stmt->bind_param("i", $courtID);
$stmt->execute();
$result = $stmt->get_result();

$players = [];
while ($row = $result->fetch_assoc()) {
    $players[] = $row;
}

// Add friendship status if user is logged in
if (isset($_SESSION['user']['userID'])) {
    $loggedInUserID = $_SESSION['user']['userID'];
    foreach ($players as &$player) {
        $friendID = $player['userID'];

        $query = "SELECT status, userID1 FROM Friendship 
                 WHERE (userID1 = ? AND userID2 = ?) OR (userID1 = ? AND userID2 = ?)";
        $stmt = $con->prepare($query);
        $stmt->bind_param("iiii", $loggedInUserID, $friendID, $friendID, $loggedInUserID);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $stmt->bind_result($status, $requestSender);
            $stmt->fetch();
            $player['friendshipStatus'] = $status;
            $player['requestSender'] = $requestSender;
        } else {
            $player['friendshipStatus'] = "none";
            $player['requestSender'] = null;
        }
    }
}

echo json_encode([
    'success' => true,
    'players' => $players
]);
