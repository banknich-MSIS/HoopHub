<?php
session_start(); // Start the session

// Enable error reporting
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Log the start of the script
error_log("Starting submitReview.php script.");

// Check if the user is logged in
if (!isset($_SESSION['user']['userID'])) {
    error_log("User is not logged in. Redirecting to login.php.");
    header("Location: login.php"); // Redirect to login if not logged in
    exit();
}

// Log the userID from the session
$userID = $_SESSION['user']['userID'];
error_log("User ID from session: " . $userID);

// Database connection
$conn = new mysqli('localhost', 'username', 'password', 'i494f24_team44');
if ($conn->connect_error) {
    error_log("Database connection failed: " . $conn->connect_error);
    die("Connection failed: " . $conn->connect_error);
}

// Log the database connection success
error_log("Successfully connected to the database.");

// Retrieve form data
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $type = isset($_POST['type']) ? $_POST['type'] : null; // 'court' or 'trainer'
    $entityID = isset($_POST['entityID']) ? intval($_POST['entityID']) : 0; // ID of the court or trainer
    $rating = isset($_POST['rating']) ? floatval($_POST['rating']) : 0.0; // Rating out of 5
    $description = isset($_POST['description']) ? trim($_POST['description']) : ''; // Review description

    // Log the form data
    error_log("Form data - Type: $type, Entity ID: $entityID, Rating: $rating, Description: $description");

    // Validate form data
    if (empty($type) {
        error_log("Error: Type is missing.");
        die("Error: Type is missing.");
    }
    if ($entityID <= 0) {
        error_log("Error: Invalid entity ID.");
        die("Error: Invalid entity ID.");
    }
    if ($rating < 0 || $rating > 5) {
        error_log("Error: Invalid rating value.");
        die("Error: Invalid rating value.");
    }
    if (empty($description)) {
        error_log("Error: Description is missing.");
        die("Error: Description is missing.");
    }

    // Insert the review into the database
    if ($type === 'court') {
        $sql = "INSERT INTO Review (userID, courtID, rating, description) VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            error_log("Error preparing SQL statement for court review: " . $conn->error);
            die("Error preparing SQL statement: " . $conn->error);
        }
        $stmt->bind_param("iids", $userID, $entityID, $rating, $description);
    } elseif ($type === 'trainer') {
        // Verify that the entityID belongs to a trainer (userType = 2)
        $sqlCheckTrainer = "SELECT userID FROM User WHERE userID = ? AND userTypeID = 2";
        $stmtCheckTrainer = $conn->prepare($sqlCheckTrainer);
        if (!$stmtCheckTrainer) {
            error_log("Error preparing SQL statement for trainer verification: " . $conn->error);
            die("Error preparing SQL statement: " . $conn->error);
        }
        $stmtCheckTrainer->bind_param("i", $entityID);
        $stmtCheckTrainer->execute();
        $resultCheckTrainer = $stmtCheckTrainer->get_result();

        if ($resultCheckTrainer->num_rows === 0) {
            error_log("Error: Invalid trainer ID.");
            die("Error: Invalid trainer ID.");
        }

        // Insert the review for the trainer
        $sql = "INSERT INTO Review (userID, trainerID, rating, description) VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            error_log("Error preparing SQL statement for trainer review: " . $conn->error);
            die("Error preparing SQL statement: " . $conn->error);
        }
        $stmt->bind_param("iids", $userID, $entityID, $rating, $description);
    } else {
        error_log("Error: Invalid review type.");
        die("Error: Invalid review type.");
    }

    // Execute the query
    if ($stmt->execute()) {
        error_log("Review submitted successfully.");
        echo "Review submitted successfully!";
    } else {
        error_log("Error executing SQL statement: " . $stmt->error);
        echo "Error: " . $stmt->error;
    }

    // Close the statement
    $stmt->close();
} else {
    error_log("Error: Invalid request method.");
    die("Error: Invalid request method.");
}

// Close the database connection
$conn->close();

// Log the end of the script
error_log("Finished submitReview.php script.");
?>