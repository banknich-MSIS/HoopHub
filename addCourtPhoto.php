<?php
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

// Define the upload directory (relative to the web root)
$uploadDir = 'Images/Courts/';

// Ensure the upload directory exists
if (!is_dir($uploadDir)) {
    if (!mkdir($uploadDir, 0755, true)) {
        die("Failed to create upload directory.");
    }
}

// Check if a file was uploaded
if (isset($_FILES['courtPhoto']) && $_FILES['courtPhoto']['error'] === UPLOAD_ERR_OK) {
    // Generate a unique filename
    $fileName = uniqid() . '_' . basename($_FILES['courtPhoto']['name']);
    $uploadFile = $uploadDir . $fileName;

    // Move the uploaded file to the desired directory
    if (move_uploaded_file($_FILES['courtPhoto']['tmp_name'], $uploadFile)) {
        // Update the database with the new file path (relative path)
        $relativePath = 'Images/Courts/' . $fileName; // Relative path for web access
        $stmt = $con->prepare("UPDATE Court SET profilePicture = ? WHERE courtID = ?");
        $stmt->bind_param("si", $relativePath, $courtID);
        if ($stmt->execute()) {
            echo json_encode(["success" => true, "message" => "Photo updated successfully.", "filePath" => $relativePath]);
        } else {
            echo json_encode(["success" => false, "message" => "Error updating database: " . $stmt->error]);
        }
        $stmt->close();
    } else {
        echo json_encode(["success" => false, "message" => "Error moving uploaded file. Check directory permissions."]);
    }
} else {
    echo json_encode(["success" => false, "message" => "No file uploaded or there was an error during upload. Error code: " . $_FILES['courtPhoto']['error']]);
}

mysqli_close($con);
