<?php
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Database connection
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die("Couldn't connect to database: " . mysqli_connect_error());
}

if (isset($_POST['courtID']) && isset($_POST['action']) && isset($_SESSION['userID'])) {
    $courtID = $_POST['courtID'];
    $userID = $_SESSION['userID'];
    $action = $_POST['action'];

    if ($action == 'checkin') {
        // Step 1: Check if the user is already checked in to another court
        $checkCurrentCourtQuery = "SELECT courtID FROM ActivePlayers WHERE userID = ?";
        $stmt = $con->prepare($checkCurrentCourtQuery);
        $stmt->bind_param("i", $userID);
        $stmt->execute();
        $currentCourtResult = $stmt->get_result();

        if ($currentCourtResult->num_rows > 0) {
            // Step 2: If the user is already checked in to another court, check them out
            $currentCourt = $currentCourtResult->fetch_assoc();
            $currentCourtID = $currentCourt['courtID'];

            // Remove user from the current court
            $removeUserQuery = "DELETE FROM ActivePlayers WHERE userID = ? AND courtID = ?";
            $stmt = $con->prepare($removeUserQuery);
            $stmt->bind_param("ii", $userID, $currentCourtID);
            $stmt->execute();
        }

        // Step 3: Insert the user into the new court
        $insertQuery = "INSERT INTO ActivePlayers (courtID, userID) VALUES (?, ?)";
        $stmt = $con->prepare($insertQuery);
        $stmt->bind_param("ii", $courtID, $userID);
        $stmt->execute();

        echo "Checked in successfully to court $courtID!";
    } elseif ($action == 'checkout') {
        // Remove from ActivePlayers table if checking out
        $deleteQuery = "DELETE FROM ActivePlayers WHERE userID = ? AND courtID = ?";
        $stmt = $con->prepare($deleteQuery);
        $stmt->bind_param("ii", $userID, $courtID);
        $stmt->execute();

        echo "Checked out successfully!";
    }
}

mysqli_close($con);
