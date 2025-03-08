<?php
session_start();
require_once "db_connection.php"; // Include your database connection file

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $action = $_POST["action"];
    $loggedInUserID = $_SESSION["user"]["userID"] ?? null;
    $friendID = $_POST["friendID"] ?? null;

    if (!$loggedInUserID || !$friendID) {
        echo json_encode(["success" => false, "message" => "User not logged in or invalid friend ID"]);
        exit;
    }

    $con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
    if (!$con) {
        echo json_encode(["success" => false, "message" => "Database connection error"]);
        exit;
    }

    if ($action == "send") {
        $sql = "INSERT INTO Friendship (userID1, userID2, status, creationDate) VALUES (?, ?, 'pending', CURDATE())";
    } elseif ($action == "cancel") {
        $sql = "DELETE FROM Friendship WHERE userID1 = ? AND userID2 = ? AND status = 'pending'";
    } elseif ($action == "accept") {
        $sql = "UPDATE Friendship SET status = 'accepted' WHERE userID1 = ? AND userID2 = ? AND status = 'pending'";
    } elseif ($action == "decline") {
        $sql = "DELETE FROM Friendship WHERE userID1 = ? AND userID2 = ? AND status = 'pending'";
    }

    $stmt = mysqli_prepare($con, $sql);
    mysqli_stmt_bind_param($stmt, "ii", $loggedInUserID, $friendID);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    echo json_encode(["success" => true]);
    exit;
}
