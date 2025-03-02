<?php
ini_set('upload_max_filesize', '20M');
ini_set('post_max_size', '20M');
ini_set('memory_limit', '256M');
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Check if the user is logged in and has the necessary permissions
if (!isset($_SESSION['user']['userTypeID']) || $_SESSION['user']['userTypeID'] !== 3) {
    die("Unauthorized access.");
}

// Database connection
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die("Couldn't connect to database: " . mysqli_connect_error());
}

// Get the courtID from the form
$courtID = isset($_POST['courtID']) ? intval($_POST['courtID']) : 0;

// Check if a file was uploaded
if (isset($_FILES['courtPhoto']) && $_FILES['courtPhoto']['error'] === UPLOAD_ERR_OK) {
    $uploadDir = 'Images/Courts/';
    $uploadFile = $uploadDir . basename($_FILES['courtPhoto']['name']);

    // Ensure the upload directory exists
    if (!is_dir($uploadDir)) {
        if (!mkdir($uploadDir, 0755, true)) {
            die("Failed to create upload directory.");
        }
    }

    // Check if the file is an image
    $imageFileType = strtolower(pathinfo($uploadFile, PATHINFO_EXTENSION));
    $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif'];
    if (!in_array($imageFileType, $allowedExtensions)) {
        die("Invalid file type. Only JPG, JPEG, PNG, and GIF files are allowed.");
    }

    // Move the uploaded file to the desired directory
    if (move_uploaded_file($_FILES['courtPhoto']['tmp_name'], $uploadFile)) {
        // Update the database with the new file path
        $stmt = $con->prepare("UPDATE Court SET profilePicture = ? WHERE courtID = ?");
        $stmt->bind_param("si", $uploadFile, $courtID);
        if ($stmt->execute()) {
            echo "Photo updated successfully.";
        } else {
            echo "Error updating database: " . $stmt->error;
        }
        $stmt->close();
    } else {
        echo "Error moving uploaded file. Check directory permissions.";
    }
} else {
    echo "No file uploaded or there was an error during upload. Error code: " . $_FILES['courtPhoto']['error'];
}

mysqli_close($con);
