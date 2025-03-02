<?php
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Check if the user is an admin
if (!isset($_SESSION['user']['userType']) || $_SESSION['user']['userType'] !== 3) {
    die("You do not have permission to perform this action.");
}

// Database connection
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die("Couldn't connect to database: " . mysqli_connect_error());
}

// Get the courtID from the form
$courtID = isset($_POST['courtID']) ? intval($_POST['courtID']) : 0;

if ($courtID == 0) {
    die("Invalid court ID.");
}

// Handle file upload
if (isset($_FILES['courtPhoto']) && $_FILES['courtPhoto']['error'] === UPLOAD_ERR_OK) {
    $targetDir = "Images/Courts/"; // Directory to store uploaded photos
    $targetFile = $targetDir . basename($_FILES['courtPhoto']['name']);
    $imageFileType = strtolower(pathinfo($targetFile, PATHINFO_EXTENSION));

    // Check if the file is an image
    $check = getimagesize($_FILES['courtPhoto']['tmp_name']);
    if ($check === false) {
        die("File is not an image.");
    }

    // Check file size (e.g., 5MB limit)
    if ($_FILES['courtPhoto']['size'] > 5000000) {
        die("File is too large.");
    }

    // Allow only certain file formats
    if (!in_array($imageFileType, ['jpg', 'jpeg', 'png', 'gif'])) {
        die("Only JPG, JPEG, PNG, and GIF files are allowed.");
    }

    // Move the uploaded file to the target directory
    if (move_uploaded_file($_FILES['courtPhoto']['tmp_name'], $targetFile)) {
        // Update the court's photo in the database
        $sql = "UPDATE Court SET profilePicture = ? WHERE courtID = ?";
        $stmt = $con->prepare($sql);
        $stmt->bind_param("si", $targetFile, $courtID);
        $stmt->execute();

        echo "Photo updated successfully!";
    } else {
        die("Error uploading file.");
    }
} else {
    die("No file uploaded or file upload error.");
}

mysqli_close($con);
