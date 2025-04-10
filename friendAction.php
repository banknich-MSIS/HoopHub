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

// Validate friendship exists
$query = "SELECT * FROM Friendship 
          WHERE (userID1 = $myID AND userID2 = $friendID) 
          OR (userID1 = $friendID AND userID2 = $myID)";
$result = mysqli_query($con, $query);

if (!$result) {
    echo json_encode(['success' => false, 'message' => 'Database query error']);
    exit();
}

if (mysqli_num_rows($result) > 0) {
    if ($action === 'accept') {
        $update = mysqli_query($con, "UPDATE Friendship SET status = 'accepted' 
                    WHERE (userID1 = $myID AND userID2 = $friendID) 
                    OR (userID1 = $friendID AND userID2 = $myID)");
        if ($update) {
            echo json_encode(['success' => true, 'message' => 'Friend request accepted']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to accept friend']);
        }
    } elseif ($action === 'remove' || $action === 'decline') {
        $delete = mysqli_query($con, "DELETE FROM Friendship 
                    WHERE (userID1 = $myID AND userID2 = $friendID) 
                    OR (userID1 = $friendID AND userID2 = $myID)");
        if ($delete) {
            echo json_encode(['success' => true, 'message' => $action === 'remove' ? 'Friend removed' : 'Request declined']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to remove friend']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Friendship not found']);
}
exit();
