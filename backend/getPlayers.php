<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Database connection
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die("Couldn't connect to database: " . mysqli_connect_error());
}

// Check if courtID is set
if (isset($_GET['courtID'])) {
    $courtID = $_GET['courtID'];

    // Fetch players checked in to the court
    $sql = "
        SELECT u.firstName, u.lastName 
        FROM ActivePlayers ap
        JOIN User u ON ap.userID = u.userID
        WHERE ap.courtID = $courtID;
    ";
    $result = mysqli_query($con, $sql);

    $players = [];
    while ($player = mysqli_fetch_assoc($result)) {
        $players[] = [
            'name' => $player['firstName'] . ' ' . $player['lastName']
        ];
    }

    // Return players as JSON
    echo json_encode($players);
}

mysqli_close($con);
