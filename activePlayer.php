<?php
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Set response header for JSON output
header('Content-Type: application/json');

// Database connection
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    echo json_encode(["success" => false, "message" => "Database connection failed."]);
    exit;
}

// Debugging logs
error_log("Received courtID: " . ($_POST['courtID'] ?? 'NULL'));
error_log("Received action: " . ($_POST['action'] ?? 'NULL'));
error_log("Session userID: " . ($_SESSION['user']['userID'] ?? 'NULL'));

// Validate request
if (!isset($_POST['courtID'], $_POST['action'], $_SESSION['user']['userID'])) {
    echo json_encode(["success" => false, "message" => "Missing required data."]);
    exit;
}

$courtID = intval($_POST['courtID']);
$userID = intval($_SESSION['user']['userID']);
$action = $_POST['action'];

if ($action === 'checkin') {
    // Check if user is already checked into another court
    $checkCurrentCourtQuery = "SELECT courtID FROM ActivePlayers WHERE userID = ?";
    $stmt = $con->prepare($checkCurrentCourtQuery);
    $stmt->bind_param("i", $userID);
    $stmt->execute();
    $currentCourtResult = $stmt->get_result();

    $message = "";
    if ($currentCourtResult->num_rows > 0) {
        $currentCourt = $currentCourtResult->fetch_assoc();
        $currentCourtID = intval($currentCourt['courtID']);

        // Get court name for message
        $courtNameQuery = "SELECT courtName FROM Courts WHERE courtID = ?";
        $stmt = $con->prepare($courtNameQuery);
        $stmt->bind_param("i", $currentCourtID);
        $stmt->execute();
        $courtNameResult = $stmt->get_result();
        $courtName = $courtNameResult->num_rows > 0 ? $courtNameResult->fetch_assoc()['courtName'] : "Unknown Court";

        // Remove user from the previous court
        $removeUserQuery = "DELETE FROM ActivePlayers WHERE userID = ? AND courtID = ?";
        $stmt = $con->prepare($removeUserQuery);
        $stmt->bind_param("i", $userID, $currentCourtID);
        if ($stmt->execute()) {
            error_log("User $userID checked out from court $currentCourtID.");
            $message .= "You were checked out from $courtName. ";
        } else {
            echo json_encode(["success" => false, "message" => "Error checking out from previous court."]);
            exit;
        }
    }

    // Insert user into the new court
    $insertQuery = "INSERT INTO ActivePlayers (courtID, userID) VALUES (?, ?)";
    $stmt = $con->prepare($insertQuery);
    $stmt->bind_param("ii", $courtID, $userID);
    if ($stmt->execute()) {
        error_log("User $userID checked in to court $courtID.");
        echo json_encode(["success" => true, "message" => $message . "Checked in successfully to court $courtID!"]);
    } else {
        echo json_encode(["success" => false, "message" => "Error checking in: " . $stmt->error]);
    }
} elseif ($action === 'checkout') {
    // Remove from ActivePlayers table
    $deleteQuery = "DELETE FROM ActivePlayers WHERE userID = ? AND courtID = ?";
    $stmt = $con->prepare($deleteQuery);
    $stmt->bind_param("ii", $userID, $courtID);
    if ($stmt->execute()) {
        error_log("User $userID checked out from court $courtID.");
        echo json_encode(["success" => true, "message" => "Checked out successfully!"]);
    } else {
        echo json_encode(["success" => false, "message" => "Error checking out: " . $stmt->error]);
    }
} else {
    echo json_encode(["success" => false, "message" => "Invalid action."]);
}

mysqli_close($con);
