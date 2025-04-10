<?php
header('Content-Type: application/json');
session_start();

$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    echo json_encode(['success' => false, 'message' => 'Database connection error']);
    exit();
}

if (!isset($_SESSION['user']['userID'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

$myID = (int)$_SESSION['user']['userID'];
$friendID = (int)$_POST['friendID'];
$action = $_POST['action'];

// Different queries based on action
if ($action === 'accept') {
    // For accept, check if pending request exists where user is recipient
    $query = "SELECT * FROM Friendship 
              WHERE ((userID1 = $friendID AND userID2 = $myID) 
              OR (userID1 = $myID AND userID2 = $friendID))
              AND status = 'pending'";

    $result = mysqli_query($con, $query);

    if (mysqli_num_rows($result) > 0) {
        $update = mysqli_query($con, "UPDATE Friendship SET status = 'accepted' 
                  WHERE (userID1 = $friendID AND userID2 = $myID) 
                  OR (userID1 = $myID AND userID2 = $friendID)");

        if ($update) {
            echo json_encode(['success' => true, 'message' => 'Friend request accepted']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to accept friend']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'No pending friend request found']);
    }
} elseif ($action === 'remove' || $action === 'decline') {
    // For remove/decline, check if any friendship exists
    $query = "SELECT * FROM Friendship 
              WHERE (userID1 = $myID AND userID2 = $friendID) 
              OR (userID1 = $friendID AND userID2 = $myID)";

    $result = mysqli_query($con, $query);

    if (mysqli_num_rows($result) > 0) {
        $delete = mysqli_query($con, "DELETE FROM Friendship 
                  WHERE (userID1 = $myID AND userID2 = $friendID) 
                  OR (userID1 = $friendID AND userID2 = $myID)");

        if ($delete) {
            $message = $action === 'remove' ? 'Friend removed' : 'Request declined';
            echo json_encode(['success' => true, 'message' => $message]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to process request']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Friendship not found']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
}
exit();
