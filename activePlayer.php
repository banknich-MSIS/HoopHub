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

    // Fetch the court name
    $courtNameQuery = "SELECT name FROM Court WHERE courtID = ?";
    $stmt = $con->prepare($courtNameQuery);
    $stmt->bind_param("i", $courtID);
    $stmt->execute();
    $courtNameResult = $stmt->get_result();

    if ($courtNameResult->num_rows > 0) {
        $court = $courtNameResult->fetch_assoc();
        $courtName = $court['name'];
    } else {
        $courtName = "Unknown Court";
    }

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

            // Fetch the current court name
            $currentCourtNameQuery = "SELECT name FROM Court WHERE courtID = ?";
            $stmt = $con->prepare($currentCourtNameQuery);
            $stmt->bind_param("i", $currentCourtID);
            $stmt->execute();
            $currentCourtNameResult = $stmt->get_result();

            if ($currentCourtNameResult->num_rows > 0) {
                $currentCourt = $currentCourtNameResult->fetch_assoc();
                $currentCourtName = $currentCourt['name'];
            } else {
                $currentCourtName = "Unknown Court";
            }

            // Remove user from the current court
            $removeUserQuery = "DELETE FROM ActivePlayers WHERE userID = ? AND courtID = ?";
            $stmt = $con->prepare($removeUserQuery);
            $stmt->bind_param("ii", $userID, $currentCourtID);
            if ($stmt->execute()) {
                // ADDED: Record in lastPlayed when switching courts
                $insertLastPlayed = "INSERT INTO lastPlayed (userID, courtID) VALUES (?, ?)";
                $stmt = $con->prepare($insertLastPlayed);
                $stmt->bind_param("ii", $userID, $currentCourtID);
                $stmt->execute();

                error_log("User $userID checked out from court $currentCourtName.");
                echo "Checked out from $currentCourtName successfully!";
            } else {
                error_log("Error checking out from court $currentCourtName: " . $stmt->error);
                echo "Error checking out from $currentCourtName: " . $stmt->error;
            }
        }

        // Step 3: Insert the user into the new court
        $insertQuery = "INSERT INTO ActivePlayers (courtID, userID) VALUES (?, ?)";
        $stmt = $con->prepare($insertQuery);
        $stmt->bind_param("ii", $courtID, $userID);
        if ($stmt->execute()) {
            error_log("User $userID checked in to court $courtName.");
            echo "Checked in successfully to $courtName!";
        } else {
            error_log("Error checking in to court $courtName: " . $stmt->error);
            echo "Error checking in to $courtName: " . $stmt->error;
        }
    } elseif ($action == 'checkout') {
        // ADDED: Record in lastPlayed when checking out
        $insertLastPlayed = "INSERT INTO lastPlayed (userID, courtID) VALUES (?, ?)";
        $stmt = $con->prepare($insertLastPlayed);
        $stmt->bind_param("ii", $userID, $courtID);
        $stmt->execute();

        // Remove from ActivePlayers table if checking out
        $deleteQuery = "DELETE FROM ActivePlayers WHERE userID = ? AND courtID = ?";
        $stmt = $con->prepare($deleteQuery);
        $stmt->bind_param("ii", $userID, $courtID);
        if ($stmt->execute()) {
            error_log("User $userID checked out from court $courtName.");
            echo "Checked out from $courtName successfully!";
        } else {
            error_log("Error checking out from court $courtName: " . $stmt->error);
            echo "Error checking out from $courtName: " . $stmt->error;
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
