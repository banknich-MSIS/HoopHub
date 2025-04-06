<?php
session_start();
header('Content-Type: application/json');

// Database connection
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    echo json_encode(['success' => false, 'message' => 'Database connection error']);
    exit;
}

// Validate input
if (!isset($_SESSION['user']['userID'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$required = ['friendID', 'action'];
foreach ($required as $field) {
    if (!isset($_POST[$field])) {
        echo json_encode(['success' => false, 'message' => "Missing $field"]);
        exit;
    }
}

$loggedInUserID = (int)$_SESSION['user']['userID'];
$friendID = (int)$_POST['friendID'];
$action = $_POST['action'];

// Validate action
if (!in_array($action, ['send', 'cancel', 'accept', 'decline'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
    exit;
}

try {
    if ($action === 'send') {
        // Check if request already exists
        $check = mysqli_prepare($con, "SELECT status FROM Friendship WHERE (userID1 = ? AND userID2 = ?) OR (userID1 = ? AND userID2 = ?)");
        mysqli_stmt_bind_param($check, "iiii", $loggedInUserID, $friendID, $friendID, $loggedInUserID);
        mysqli_stmt_execute($check);
        mysqli_stmt_store_result($check);

        if (mysqli_stmt_num_rows($check) > 0) {
            echo json_encode(['success' => false, 'message' => 'Friend request already exists']);
            exit;
        }

        $stmt = mysqli_prepare($con, "INSERT INTO Friendship (userID1, userID2, status, creationDate) VALUES (?, ?, 'pending', CURDATE())");
        mysqli_stmt_bind_param($stmt, "ii", $loggedInUserID, $friendID);
    } elseif ($action === 'cancel') {
        $stmt = mysqli_prepare($con, "DELETE FROM Friendship WHERE userID1 = ? AND userID2 = ? AND status = 'pending'");
        mysqli_stmt_bind_param($stmt, "ii", $loggedInUserID, $friendID);
    } elseif ($action === 'accept') {
        $stmt = mysqli_prepare($con, "UPDATE Friendship SET status = 'accepted' WHERE userID1 = ? AND userID2 = ? AND status = 'pending'");
        mysqli_stmt_bind_param($stmt, "ii", $friendID, $loggedInUserID);
    } elseif ($action === 'decline') {
        $stmt = mysqli_prepare($con, "DELETE FROM Friendship WHERE userID1 = ? AND userID2 = ? AND status = 'pending'");
        mysqli_stmt_bind_param($stmt, "ii", $friendID, $loggedInUserID);
    }

    $success = mysqli_stmt_execute($stmt);
    $affected = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);

    if ($success && $affected > 0) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'No changes made']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}

mysqli_close($con);
