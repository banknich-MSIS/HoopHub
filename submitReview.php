<?php
session_start(); // Start the session

// Check if the user is logged in if not terminates.
if (!isset($_SESSION['user']['userID'])) {
    // Return a JSON response instead of redirecting
    header('Content-Type: application/json');
    echo json_encode(["success" => false, "message" => "You must be logged in to submit a review."]);
    exit();
}

// Database connection
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die("Couldn't connect to database: " . mysqli_connect_error());
}

// Retrieve form data
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $type = isset($_POST['type']) ? $_POST['type'] : null; // 'court' or 'trainer'
    $entityID = isset($_POST['entityID']) ? intval($_POST['entityID']) : 0; // ID of the court or trainer
    $rating = isset($_POST['rating']) ? floatval($_POST['rating']) : 0.0; // Rating out of 5
    $description = isset($_POST['description']) ? trim($_POST['description']) : ''; // Review description

    // Validate form data
    if (empty($type)) {
        die("Error: Type is missing.");
    }
    if ($entityID <= 0) {
        die("Error: Invalid entity ID.");
    }
    if ($rating < 0 || $rating > 5) {
        die("Error: Invalid rating value.");
    }
    if (empty($description)) {
        die("Error: Description is missing.");
    }

    // Check if the user has already submitted a review for this entity
    $userID = $_SESSION['user']['userID'];
    $checkReviewQuery = "SELECT reviewID FROM Review WHERE userID = ? AND ";
    if ($type === 'court') {
        $checkReviewQuery .= "courtID = ?";
    } elseif ($type === 'trainer') {
        $checkReviewQuery .= "trainerID = ?";
    } else {
        die("Error: Invalid review type.");
    }

    $stmtCheck = $con->prepare($checkReviewQuery);
    if (!$stmtCheck) {
        die("Error preparing SQL statement: " . $con->error);
    }
    $stmtCheck->bind_param("ii", $userID, $entityID);
    $stmtCheck->execute();
    $resultCheck = $stmtCheck->get_result();

    if ($resultCheck->num_rows > 0) {
        die("Error: You have already submitted a review for this " . ($type === 'court' ? 'court' : 'trainer') . ".");
    }

    // Insert the review into the database
    if ($type === 'court') {
        $sql = "INSERT INTO Review (userID, courtID, rating, description) VALUES (?, ?, ?, ?)";
        $stmt = $con->prepare($sql);
        if (!$stmt) {
            die("Error preparing SQL statement: " . $con->error);
        }
        $stmt->bind_param("iids", $userID, $entityID, $rating, $description);
    } elseif ($type === 'trainer') {
        // Verify that the entityID belongs to a trainer (userType = 2)
        $sqlCheckTrainer = "SELECT userID FROM User WHERE userID = ? AND userTypeID = 2";
        $stmtCheckTrainer = $con->prepare($sqlCheckTrainer);
        if (!$stmtCheckTrainer) {
            die("Error preparing SQL statement: " . $con->error);
        }
        $stmtCheckTrainer->bind_param("i", $entityID);
        $stmtCheckTrainer->execute();
        $resultCheckTrainer = $stmtCheckTrainer->get_result();

        if ($resultCheckTrainer->num_rows === 0) {
            die("Error: Invalid trainer ID.");
        }

        // Insert the review for the trainer
        $sql = "INSERT INTO Review (userID, trainerID, rating, description) VALUES (?, ?, ?, ?)";
        $stmt = $con->prepare($sql);
        if (!$stmt) {
            die("Error preparing SQL statement: " . $con->error);
        }
        $stmt->bind_param("iids", $userID, $entityID, $rating, $description);
    } else {
        die("Error: Invalid review type.");
    }

    // Execute the query
    if ($stmt->execute()) {
        // Redirect back to the courtDetails page with the courtID
        if ($type === 'court') {
            header("Location: courtDetails.php?courtID=$entityID");
        } elseif ($type === 'trainer') {
            // If reviewing a trainer, redirect to the trainer's profile page
            header("Location: viewProfile.php?userID=$entityID");
        }
        exit();
    } else {
        die("Error: " . $stmt->error);
    }

    // Close the statement
    $stmt->close();
} else {
    die("Error: Invalid request method.");
}

// Close the database connection
$con->close();
