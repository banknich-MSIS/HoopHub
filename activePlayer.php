<?php
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Database connection
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die("Couldn't connect to database: " . mysqli_connect_error());
}

// Debugging: Log received data
error_log("Received courtID: " . ($_POST['courtID'] ?? 'NULL'));
error_log("Received action: " . ($_POST['action'] ?? 'NULL'));
error_log("Session userID: " . ($_SESSION['user']['userID'] ?? 'NULL'));

if (isset($_POST['courtID']) && isset($_POST['action']) && isset($_SESSION['user']['userID'])) {
    $courtID = intval($_POST['courtID']);
    $userID = intval($_SESSION['user']['userID']);

    $action = $_POST['action'];

    error_log("Received courtID: " . ($_POST['courtID'] ?? 'NULL'));
    error_log("Received action: " . ($_POST['action'] ?? 'NULL'));
    error_log("Session userID: " . ($_SESSION['user']['userID'] ?? 'NULL'));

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
            $currentCourtID = intval($currentCourt['courtID']);

            // Remove user from the current court
            $removeUserQuery = "DELETE FROM ActivePlayers WHERE userID = ? AND courtID = ?";
            $stmt = $con->prepare($removeUserQuery);
            $stmt->bind_param("ii", $userID, $currentCourtID);
            if ($stmt->execute()) {
                error_log("User $userID checked out from court $currentCourtID.");
            } else {
                error_log("Error checking out from court $currentCourtID: " . $stmt->error);
            }
        }

        // Step 3: Insert the user into the new court
        $insertQuery = "INSERT INTO ActivePlayers (courtID, userID) VALUES (?, ?)";
        $stmt = $con->prepare($insertQuery);
        $stmt->bind_param("ii", $courtID, $userID);
        if ($stmt->execute()) {
            error_log("User $userID checked in to court $courtID.");
            echo "Checked in successfully to court $courtID!";
        } else {
            error_log("Error checking in to court $courtID: " . $stmt->error);
            echo "Error checking in: " . $stmt->error;
        }
    } elseif ($action == 'checkout') {
        // Remove from ActivePlayers table if checking out
        $deleteQuery = "DELETE FROM ActivePlayers WHERE userID = ? AND courtID = ?";
        $stmt = $con->prepare($deleteQuery);
        $stmt->bind_param("ii", $userID, $courtID);
        if ($stmt->execute()) {
            error_log("User $userID checked out from court $courtID.");
            echo "Checked out successfully!";
        } else {
            error_log("Error checking out from court $courtID: " . $stmt->error);
            echo "Error checking out: " . $stmt->error;
        }
    } else {
        error_log("Invalid action: $action");
        echo "Invalid action.";
    }
} else {
    error_log("Missing required data: courtID, action, or userID.");
    echo "Missing required data.";
}

mysqli_close($con);
