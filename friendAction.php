<?php
header('Content-Type: application/json');
session_start();

$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die("Couldn't connect to database: " . mysqli_connect_error());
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

if (mysqli_num_rows($result) > 0) {
    if ($action === 'accept') {
        mysqli_query($con, "UPDATE Friendship SET status = 'accepted' 
                          WHERE (userID1 = $myID AND userID2 = $friendID) 
                          OR (userID1 = $friendID AND userID2 = $myID)");
        echo json_encode(['success' => true, 'message' => 'Friend request accepted']);
    } elseif ($action === 'remove') {
        mysqli_query($con, "DELETE FROM Friendship 
                          WHERE (userID1 = $myID AND userID2 = $friendID) 
                          OR (userID1 = $friendID AND userID2 = $myID)");
        echo json_encode(['success' => true, 'message' => 'Friend removed']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Friendship not found']);
}
exit();
