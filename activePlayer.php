<?php
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Database connection
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die(json_encode(['success' => false, 'message' => "Database connection failed"]));
}

// Initialize response array
$response = ['success' => false, 'message' => ''];

try {
    // Validate input
    if (!isset($_POST['courtID']) || !isset($_POST['action']) || !isset($_SESSION['user']['userID'])) {
        throw new Exception("Missing required parameters");
    }

    $courtID = intval($_POST['courtID']);
    $userID = intval($_SESSION['user']['userID']);
    $action = $_POST['action'] === 'checkin' ? 'checkin' : 'check-out';

    // Get court name
    $courtName = "Unknown Court";
    $stmt = $con->prepare("SELECT name FROM Court WHERE courtID = ?");
    $stmt->bind_param("i", $courtID);
    $stmt->execute();
    if ($result = $stmt->get_result()) {
        if ($row = $result->fetch_assoc()) {
            $courtName = $row['name'];
        }
    }

    if ($action == 'checkin') {
        // Check if already checked in elsewhere
        $currentCourtID = null;
        $stmt = $con->prepare("SELECT courtID FROM ActivePlayers WHERE userID = ?");
        $stmt->bind_param("i", $userID);
        $stmt->execute();
        if ($result = $stmt->get_result() && $row = $result->fetch_assoc()) {
            $currentCourtID = $row['courtID'];

            // Check out from current court
            $stmt = $con->prepare("DELETE FROM ActivePlayers WHERE userID = ? AND courtID = ?");
            $stmt->bind_param("ii", $userID, $currentCourtID);
            if (!$stmt->execute()) {
                throw new Exception("Failed to check out from current court");
            }

            // Record in lastPlayed
            $stmt = $con->prepare("INSERT INTO lastPlayed (userID, courtID, checkOutTime) VALUES (?, ?, NOW())");
            $stmt->bind_param("ii", $userID, $currentCourtID);
            $stmt->execute();
        }

        // Check in to new court
        $stmt = $con->prepare("INSERT INTO ActivePlayers (courtID, userID) VALUES (?, ?)");
        $stmt->bind_param("ii", $courtID, $userID);
        if ($stmt->execute()) {
            $response = [
                'success' => true,
                'message' => "Checked in successfully to $courtName!",
                'action' => 'check-out'
            ];
        } else {
            throw new Exception("Failed to check in to $courtName");
        }
    } else { // check-out
        // Get current court
        $stmt = $con->prepare("SELECT courtID FROM ActivePlayers WHERE userID = ?");
        $stmt->bind_param("i", $userID);
        $stmt->execute();
        if ($result = $stmt->get_result() && $row = $result->fetch_assoc()) {
            $courtID = $row['courtID'];

            // Record in lastPlayed
            $stmt = $con->prepare("INSERT INTO lastPlayed (userID, courtID, checkOutTime) VALUES (?, ?, NOW())");
            $stmt->bind_param("ii", $userID, $courtID);
            $stmt->execute();

            // Remove from ActivePlayers
            $stmt = $con->prepare("DELETE FROM ActivePlayers WHERE userID = ?");
            $stmt->bind_param("i", $userID);
            if ($stmt->execute()) {
                $response = [
                    'success' => true,
                    'message' => "Checked out successfully from $courtName!",
                    'action' => 'checkin'
                ];
            } else {
                throw new Exception("Failed to check out from $courtName");
            }
        } else {
            throw new Exception("Not currently checked in anywhere");
        }
    }
} catch (Exception $e) {
    $response = [
        'success' => false,
        'message' => $e->getMessage()
    ];
}

header('Content-Type: application/json');
echo json_encode($response);
mysqli_close($con);
