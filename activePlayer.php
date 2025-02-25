<?php
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Database connection
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die("Couldn't connect to database: " . mysqli_connect_error());
}

$courtID = isset($_POST['courtID']) ? intval($_POST['courtID']) : 0;
$action = isset($_POST['action']) ? $_POST['action'] : "";

// Ensure courtID and action are provided
if ($courtID > 0 && !empty($action)) {
    $stmt = null;  // Initialize stmt to avoid undefined variable issue
    if ($action === "checkin") {
        // Check if user is logged in
        if (isset($_SESSION['userID'])) {
            $userID = $_SESSION['userID'];
            // Check if user is already checked in
            $checkQuery = "SELECT * FROM ActivePlayers WHERE userID = ? AND courtID = ?";
            $stmt = $con->prepare($checkQuery);
            $stmt->bind_param("ii", $userID, $courtID);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows === 0) {
                // Insert new check-in
                $insertQuery = "INSERT INTO ActivePlayers (userID, courtID) VALUES (?, ?)";
                $stmt = $con->prepare($insertQuery);
                $stmt->bind_param("ii", $userID, $courtID);
                if ($stmt->execute()) {
                    echo "User has been checked in successfully.";
                } else {
                    echo "Error checking in user.";
                }
            }
        }
    } elseif ($action === "checkout") {
        // Remove user from ActivePlayers if user is logged in
        if (isset($_SESSION['userID'])) {
            $userID = $_SESSION['userID'];
            $deleteQuery = "DELETE FROM ActivePlayers WHERE userID = ? AND courtID = ?";
            $stmt = $con->prepare($deleteQuery);
            $stmt->bind_param("ii", $userID, $courtID);
            if ($stmt->execute()) {
                echo "User has been checked out successfully.";
            } else {
                echo "Error checking out user.";
            }
        }
    }

    // Close the statement if it's initialized
    if ($stmt) {
        $stmt->close();
    }
}

mysqli_close($con);

// Redirect back to court details page
header("Location: courtDetails.php?courtID=" . $courtID);
exit();
?>
