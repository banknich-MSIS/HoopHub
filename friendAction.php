<?php
session_start();

$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die("Couldn't connect to database: " . mysqli_connect_error());
}
if (!isset($_SESSION['user']['userID'])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $myID = (int)$_SESSION['user']['userID'];
    $friendID = (int)$_POST['friendID'];
    $action = $_POST['action'];

    // Validate the friendship exists
    $stmt = $con->prepare("SELECT * FROM Friendship 
                          WHERE (userID1 = ? AND userID2 = ?) OR (userID1 = ? AND userID2 = ?)");
    $stmt->bind_param("iiii", $myID, $friendID, $friendID, $myID);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        if ($action === 'accept') {
            // Update to accepted
            $update = $con->prepare("UPDATE Friendship SET status = 'accepted' 
                                    WHERE (userID1 = ? AND userID2 = ?) OR (userID1 = ? AND userID2 = ?)");
            $update->bind_param("iiii", $myID, $friendID, $friendID, $myID);
            $update->execute();
            header("Location: friendsList.php?success=accepted");
        } elseif ($action === 'decline' || $action === 'remove') {
            // Delete the friendship record
            $delete = $con->prepare("DELETE FROM Friendship 
                                    WHERE (userID1 = ? AND userID2 = ?) OR (userID1 = ? AND userID2 = ?)");
            $delete->bind_param("iiii", $myID, $friendID, $friendID, $myID);
            $delete->execute();
            header("Location: friendsList.php?success=removed");
        }
    } else {
        header("Location: friendsList.php?error=not_found");
    }
} else {
    header("Location: friendsList.php");
}
exit();
