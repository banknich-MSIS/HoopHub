<?php
session_start();

$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die("Error: Could not connect to the database.");
}

if (!isset($_SESSION['user']['userID'])) {
    header("Location: login.php");
    exit();
}

$response = ['success' => false, 'message' => 'Action failed'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $myID = (int)$_SESSION['user']['userID'];
    $friendID = (int)$_POST['friendID'];
    $action = $_POST['action'];

    // Validate the friendship exists and is pending
    $stmt = $con->prepare("SELECT * FROM Friendship 
                          WHERE ((userID1 = ? AND userID2 = ?) OR (userID1 = ? AND userID2 = ?)) 
                          AND status = 'pending'");
    $stmt->bind_param("iiii", $myID, $friendID, $friendID, $myID);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        if ($action === 'accept') {
            // Update to accepted
            $update = $con->prepare("UPDATE Friendship SET status = 'accepted' 
                                    WHERE ((userID1 = ? AND userID2 = ?) OR (userID1 = ? AND userID2 = ?))");
            $update->bind_param("iiii", $myID, $friendID, $friendID, $myID);
            $update->execute();

            $response = ['success' => true, 'message' => 'Friend request accepted'];
        } elseif ($action === 'decline' || $action === 'cancel') {
            // Delete the friendship record
            $delete = $con->prepare("DELETE FROM Friendship 
                                    WHERE ((userID1 = ? AND userID2 = ?) OR (userID1 = ? AND userID2 = ?))");
            $delete->bind_param("iiii", $myID, $friendID, $friendID, $myID);
            $delete->execute();

            $response = ['success' => true, 'message' => 'Friend request declined'];
        }
    }

    // Return JSON response
    header('Content-Type: application/json');
    echo json_encode($response);
    exit();
}
