<?php
session_start(); // Start the session

// Check if the user is logged in
if (!isset($_SESSION['user']['userID'])) {
    header("Location: login.php"); // Redirect to login if not logged in
    exit();
}

// Database connection
$conn = new mysqli('localhost', 'username', 'password', 'i494f24_team44');
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Retrieve form data
$type = $_POST['type']; // 'court' or 'trainer'
$entityID = $_POST['entityID']; // ID of the court or trainer
$rating = $_POST['rating']; // Rating out of 5
$description = $_POST['description']; // Review description
$userID = $_SESSION['userID']; // User ID of the reviewer

// Insert the review into the database
if ($type === 'court') {
    $sql = "INSERT INTO Review (userID, courtID, rating, description) VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iids", $userID, $entityID, $rating, $description);
} elseif ($type === 'trainer') {
    // Verify that the entityID belongs to a trainer (userType = 2)
    $sqlCheckTrainer = "SELECT userID FROM User WHERE userID = ? AND userTypeID = 2";
    $stmtCheckTrainer = $conn->prepare($sqlCheckTrainer);
    $stmtCheckTrainer->bind_param("i", $entityID);
    $stmtCheckTrainer->execute();
    $resultCheckTrainer = $stmtCheckTrainer->get_result();

    if ($resultCheckTrainer->num_rows === 0) {
        die("Invalid trainer ID.");
    }

    // Insert the review for the trainer
    $sql = "INSERT INTO Review (userID, trainerID, rating, description) VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iids", $userID, $entityID, $rating, $description);
} else {
    die("Invalid review type.");
}

// Execute the query
if ($stmt->execute()) {
    echo "Review submitted successfully!";
} else {
    echo "Error: " . $stmt->error;
}

$stmt->close();
$conn->close();
